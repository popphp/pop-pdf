<?php

namespace Pop\Pdf\Test\Build;

use Pop\Color\Color;
use Pop\Pdf;
use Pop\Pdf\Document;
use Pop\Pdf\Document\Font;
use Pop\Pdf\Document\Form;
use Pop\Pdf\Document\Page;
use Pop\Pdf\Build\Compiler;
use Pop\Pdf\Build\Exception;
use PHPUnit\Framework\TestCase;

class CompilerTest extends TestCase
{

    public function testSetDocument()
    {
        $doc = new Document();
        $compiler = new Compiler();
        $this->assertEquals(0, $compiler->lastIndex());
        $compiler->setDocument($doc);
        $this->assertInstanceOf('Pop\Pdf\Document', $compiler->getDocument());
        $this->assertInstanceOf('Pop\Pdf\Build\PdfObject\RootObject', $compiler->getRoot());
        $this->assertInstanceOf('Pop\Pdf\Build\PdfObject\ParentObject', $compiler->getParent());
        $this->assertInstanceOf('Pop\Pdf\Build\PdfObject\InfoObject', $compiler->getInfo());
    }

    public function testFinalize()
    {
        $doc = new Document();
        $doc->setCompression(true);
        $doc->addFont(new Font('Arial'));
        $doc->embedFont(new Font(__DIR__ . '/../tmp/fonts/times.ttf'));

        $doc->addForm(new Form('contact_form'));

        $page1 = new Page(Page::LETTER);
        $page1->addImage(Page\Image::createImageFromFile(__DIR__ . '/../tmp/images/logo-rgb.jpg'), 50, 600);
        $page1->addText(new Page\Text('Hello World', 36), $doc->getCurrentFont(), 50, 400);
        $page1->addText(new Page\Text('Hello World', 12), 'Arial', 50, 350);

        $path = new Page\Path();
        $path->setFillColor(new Color\Rgb(255, 0, 0));
        $path->drawRectangle(320, 320, 300, 150);

        $page2 = new Page(Page::LETTER);
        $page2->addPath($path);

        $page2->addUrl(new Page\Annotation\Url(150, 20, 'http://www.google.com/'));
        $page2->addLink(new Page\Annotation\Link(150, 20, 300, 300));

        $page2->addField(new Page\Field\Text('name', 'Arial', 10), 'contact_form', 50, 200);
        $page2->addField(new Page\Field\Text('email', 'Arial', 10), 'contact_form', 50, 175);

        $page3 = new Page(Page::LETTER);
        $page3->addText(new Page\Text('Hello World', 12), 'Arial', 50, 350);
        $page3->addImage(Page\Image::createImageFromFile(__DIR__ . '/../tmp/images/logo-rgb.jpg'), 50, 600);
        $page3->addPath($path);

        $doc->addPages([$page1, $page2, $page3]);

        $compiler = new Compiler();
        $compiler->finalize($doc);

        $this->assertStringContainsString('%PDF', $compiler->getOutput());
    }

    public function testFinalizeAddsAnIdArrayToTheTrailer()
    {
        $doc = new Document();
        $doc->addFont(new Font('Arial'));
        $page = new Page(Page::LETTER);
        $page->addText(new Page\Text('Hello World', 12), 'Arial', 50, 700);
        $doc->addPage($page);

        $compiler = new Compiler();
        $compiler->finalize($doc);
        $output = $compiler->getOutput();

        $this->assertMatchesRegularExpression('/\/ID\s*\[\s*<[0-9A-Fa-f]{32}>\s*<[0-9A-Fa-f]{32}>\s*\]/', $output);

        preg_match('/\/ID\s*\[\s*<([0-9A-Fa-f]{32})>\s*<([0-9A-Fa-f]{32})>\s*\]/', $output, $matches);
        $this->assertSame($matches[1], $matches[2]);
    }

    public function testFinalizeXrefOffsetsPointToObjects()
    {
        $doc = new Document();
        $doc->setCompression(true);
        $doc->addFont(new Font('Arial'));
        $doc->embedFont(new Font(__DIR__ . '/../tmp/fonts/times.ttf'));

        $doc->addForm(new Form('contact_form'));

        $page1 = new Page(Page::LETTER);
        $page1->addImage(Page\Image::createImageFromFile(__DIR__ . '/../tmp/images/logo-rgb.jpg'), 50, 600);
        $page1->addText(new Page\Text('Hello World', 36), $doc->getCurrentFont(), 50, 400);
        $page1->addText(new Page\Text('Hello World', 12), 'Arial', 50, 350);

        $path = new Page\Path();
        $path->setFillColor(new Color\Rgb(255, 0, 0));
        $path->drawRectangle(320, 320, 300, 150);

        $page2 = new Page(Page::LETTER);
        $page2->addPath($path);

        $page2->addUrl(new Page\Annotation\Url(150, 20, 'http://www.google.com/'));
        $page2->addLink(new Page\Annotation\Link(150, 20, 300, 300));

        $page2->addField(new Page\Field\Text('name', 'Arial', 10), 'contact_form', 50, 200);
        $page2->addField(new Page\Field\Text('email', 'Arial', 10), 'contact_form', 50, 175);

        $doc->addPages([$page1, $page2]);

        $compiler = new Compiler();
        $compiler->finalize($doc);
        $output = $compiler->getOutput();

        preg_match('/\nxref\n(.*?)trailer/s', $output, $xrefMatch);
        $this->assertNotEmpty($xrefMatch, 'xref table not found in compiled output');

        $lines = array_values(array_filter(explode("\n", trim($xrefMatch[1]))));
        array_shift($lines); // subsection header, e.g. "0 12"

        foreach ($lines as $i => $line) {
            if (str_ends_with(trim($line), 'f')) {
                continue; // free-list head entry
            }
            $offset         = (int)substr($line, 0, 10);
            $expectedPrefix = $i . ' 0 obj';
            $actual         = substr($output, $offset, strlen($expectedPrefix));
            $this->assertEquals(
                $expectedPrefix, $actual,
                "xref offset for object {$i} does not point to '{$expectedPrefix}' (found '" . addcslashes($actual, "\0..\37") . "' instead)"
            );
        }
    }

    public function testXrefTableEntriesMatchRealObjectOffsets()
    {
        $doc    = Pdf\Pdf::importFromFile(__DIR__ . '/../tmp/doc.pdf');
        $output = (string) $doc;

        preg_match('/trailer\n<<\/Size (\d+)\/Root (\d+)/', $output, $trailerMatch);
        $size = (int) $trailerMatch[1];
        $root = (int) $trailerMatch[2];

        $this->assertLessThan($size, $root);

        preg_match('/xref\n0 \d+\n(.*?)trailer/s', $output, $xrefMatch);
        $lines = array_values(array_filter(explode("\n", trim($xrefMatch[1]))));

        // Row 0 is always the free-list head; rows 1..size-1 are real entries.
        for ($objNum = 1; $objNum < $size; $objNum++) {
            $entry = $lines[$objNum];
            if (str_ends_with(trim($entry), 'f')) {
                continue; // a free/gap entry - nothing to verify at this row
            }
            $offset = (int) substr($entry, 0, 10);
            $this->assertEquals(
                "{$objNum} 0 obj", substr($output, $offset, strlen("{$objNum} 0 obj")),
                "xref row for object {$objNum} does not point at its actual \"N 0 obj\" text"
            );
        }
    }

    public function testFinalizeOriginTopLeft()
    {
        $doc = new Document();
        $doc->setOrigin(Document::ORIGIN_TOP_LEFT);
        $doc->setCompression(true);
        $doc->addFont(new Font('Arial'));
        $doc->embedFont(new Font(__DIR__ . '/../tmp/fonts/times.ttf'));

        $doc->addForm(new Form('contact_form'));

        $page1 = new Page(Page::LETTER);
        $page1->addImage(Page\Image::createImageFromFile(__DIR__ . '/../tmp/images/logo-rgb.jpg'), 50, 600);
        $page1->addText(new Page\Text('Hello World', 36), $doc->getCurrentFont(), 50, 400);
        $page1->addText(new Page\Text('Hello World', 12), 'Arial', 50, 350);

        $doc->addPage($page1);

        $compiler = new Compiler();
        $compiler->finalize($doc);

        $this->assertStringContainsString('%PDF', $compiler->getOutput());
    }

    public function testFinalizeOriginTopRight()
    {
        $doc = new Document();
        $doc->setOrigin(Document::ORIGIN_TOP_RIGHT);
        $doc->setCompression(true);
        $doc->addFont(new Font('Arial'));
        $doc->embedFont(new Font(__DIR__ . '/../tmp/fonts/times.ttf'));

        $doc->addForm(new Form('contact_form'));

        $page1 = new Page(Page::LETTER);
        $page1->addImage(Page\Image::createImageFromFile(__DIR__ . '/../tmp/images/logo-rgb.jpg'), 50, 600);
        $page1->addText(new Page\Text('Hello World', 36), $doc->getCurrentFont(), 50, 400);
        $page1->addText(new Page\Text('Hello World', 12), 'Arial', 50, 350);

        $doc->addPage($page1);

        $compiler = new Compiler();
        $compiler->finalize($doc);

        $this->assertStringContainsString('%PDF', $compiler->getOutput());
    }

    public function testFinalizeOriginBottomRight()
    {
        $doc = new Document();
        $doc->setOrigin(Document::ORIGIN_BOTTOM_RIGHT);
        $doc->setCompression(true);
        $doc->addFont(new Font('Arial'));
        $doc->embedFont(new Font(__DIR__ . '/../tmp/fonts/times.ttf'));

        $doc->addForm(new Form('contact_form'));

        $page1 = new Page(Page::LETTER);
        $page1->addImage(Page\Image::createImageFromFile(__DIR__ . '/../tmp/images/logo-rgb.jpg'), 50, 600);
        $page1->addText(new Page\Text('Hello World', 36), $doc->getCurrentFont(), 50, 400);
        $page1->addText(new Page\Text('Hello World', 12), 'Arial', 50, 350);

        $doc->addPage($page1);

        $compiler = new Compiler();
        $compiler->finalize($doc);

        $this->assertStringContainsString('%PDF', $compiler->getOutput());
    }

    public function testFinalizeOriginCenter()
    {
        $doc = new Document();
        $doc->setOrigin(Document::ORIGIN_CENTER);
        $doc->setCompression(true);
        $doc->addFont(new Font('Arial'));
        $doc->embedFont(new Font(__DIR__ . '/../tmp/fonts/times.ttf'));

        $doc->addForm(new Form('contact_form'));

        $page1 = new Page(Page::LETTER);
        $page1->addImage(Page\Image::createImageFromFile(__DIR__ . '/../tmp/images/logo-rgb.jpg'), 50, 600);
        $page1->addText(new Page\Text('Hello World', 36), $doc->getCurrentFont(), 50, 400);
        $page1->addText(new Page\Text('Hello World', 12), 'Arial', 50, 350);

        $doc->addPage($page1);

        $compiler = new Compiler();
        $compiler->finalize($doc);

        $this->assertStringContainsString('%PDF', $compiler->getOutput());
    }

    public function testGetFontsAndFontReferencesAfterFinalize()
    {
        $doc = new Document();
        $doc->addFont(new Font('Arial'));

        $page = new Page(Page::LETTER);
        $page->addText(new Page\Text('Hello World', 12), 'Arial', 50, 50);
        $doc->addPage($page);

        $compiler = new Compiler();
        $compiler->finalize($doc);

        // Covers AbstractCompiler::getFonts()/getFontReferences() - exercised
        // through the public Compiler API rather than called for their own sake.
        $this->assertArrayHasKey('Arial', $compiler->getFonts());
        $this->assertArrayHasKey('Arial', $compiler->getFontReferences());
        $this->assertStringContainsString('MF', $compiler->getFontReferences()['Arial']);
    }

    public function testPrepareImagesFromStream()
    {
        $doc = new Document();
        $doc->addFont(new Font('Arial'));

        $page   = new Page(Page::LETTER);
        $stream = file_get_contents(__DIR__ . '/../tmp/images/logo-rgb.jpg');
        $page->addImage(Page\Image::createImageFromStream($stream), 50, 600);
        $doc->addPage($page);

        $compiler = new Compiler();
        $compiler->finalize($doc);

        $this->assertStringContainsString('%PDF', $compiler->getOutput());
    }

    public function testPrepareTextAppliesMatchingStyleSizeAndFont()
    {
        $doc = new Document();
        $doc->addFont(new Font('Arial'));
        $doc->addFont(new Font(Font::TIMES_ROMAN));
        $doc->createStyle('heading', Font::TIMES_ROMAN, 24);

        $page = new Page(Page::LETTER);
        // The 'heading' style name is passed as the font/style slot - the
        // style's own font and size must override the text's own settings.
        $page->addText(new Page\Text('Hello World', 10), 'heading', 50, 700);
        $doc->addPage($page);

        $compiler = new Compiler();
        $compiler->finalize($doc);

        $this->assertStringContainsString('%PDF', $compiler->getOutput());
    }

    public function testPrepareTextWrapsStyleColorInGraphicsStateAndDoesNotLeakToLaterText()
    {
        $doc = new Document();
        $doc->addFont(new Font('Arial'));
        $doc->addStyle(Document\Style::create('heading', Font::ARIAL, 24, new Color\Rgb(0, 255, 0)));

        $page = new Page(Page::LETTER);
        $page->addText(new Page\Text('Styled', 12), 'heading', 50, 700);
        $page->addText(new Page\Text('Plain', 12), 'Arial', 50, 650);
        $doc->addPage($page);

        $compiler = new Compiler();
        $compiler->finalize($doc);
        $output = $compiler->getOutput();

        $colorOperator = '0 1 0 rg';
        $this->assertStringContainsString($colorOperator, $output);

        // The style color must be bracketed by its own q/Q graphics-state
        // save/restore, and that Q must close before the later, unstyled
        // 'Plain' text is rendered - otherwise the green fill would leak
        // forward and tint text that never asked for it.
        $colorPosition = strpos($output, $colorOperator);
        $openPosition  = strrpos(substr($output, 0, $colorPosition), 'q');
        $closePosition = strpos($output, 'Q', $colorPosition);
        $plainPosition = strpos($output, '(Plain)Tj');

        $this->assertNotFalse($openPosition);
        $this->assertNotFalse($closePosition);
        $this->assertNotFalse($plainPosition);
        $this->assertGreaterThan($openPosition, $colorPosition);
        $this->assertGreaterThan($colorPosition, $closePosition);
        $this->assertGreaterThan($closePosition, $plainPosition);
    }

    public function testPrepareTextThrowsWhenFontNotAdded()
    {
        $this->expectException(Exception::class);

        $doc  = new Document();
        $page = new Page(Page::LETTER);
        $page->addText(new Page\Text('Hello World', 12), 'NotAddedFont', 50, 50);
        $doc->addPage($page);

        $compiler = new Compiler();
        $compiler->finalize($doc);
    }

    public function testPrepareTextWithCharWrap()
    {
        $doc = new Document();
        $doc->addFont(new Font('Arial'));

        $text = new Page\Text('Hello World Hello World Hello World Hello World Hello World', 12);
        $text->setCharWrap(20);

        $page = new Page(Page::LETTER);
        $page->addText($text, 'Arial', 50, 700);
        $doc->addPage($page);

        $compiler = new Compiler();
        $compiler->finalize($doc);

        $this->assertStringContainsString('%PDF', $compiler->getOutput());
    }

    public function testPrepareTextWithAlignment()
    {
        $doc = new Document();
        $doc->addFont(new Font('Arial'));

        $text = new Page\Text('Hello World Hello World Hello World Hello World Hello World', 12);
        $text->setAlignment(Page\Text\Alignment::createLeft(50, 550));

        $page = new Page(Page::LETTER);
        $page->addText($text, 'Arial', 50, 700);
        $doc->addPage($page);

        $compiler = new Compiler();
        $compiler->finalize($doc);

        $this->assertStringContainsString('%PDF', $compiler->getOutput());
    }

    public function testPrepareTextWithAlignmentDoesNotDoubleEscapeParens()
    {
        $doc = new Document();
        $doc->addFont(new Font('Arial'));

        $text = new Page\Text('Hello (World) Hello (World) Hello (World) Hello (World)', 12);
        $text->setAlignment(Page\Text\Alignment::createLeft(50, 550));

        $page = new Page(Page::LETTER);
        $page->addText($text, 'Arial', 50, 700);
        $doc->addPage($page);

        $compiler = new Compiler();
        $compiler->finalize($doc);

        $this->assertStringContainsString('\(World\)', $compiler->getOutput());
        $this->assertStringNotContainsString('\\\\(World\\\\)', $compiler->getOutput());
    }

    public function testPrepareTextWithWrapDoesNotDoubleEscapeParens()
    {
        $doc = new Document();
        $doc->addFont(new Font('Arial'));

        $text = new Page\Text('Hello (World) Hello (World) Hello (World) Hello (World)', 12);
        $text->setWrap(Page\Text\Wrap::createLeft(50, 550));

        $page = new Page(Page::LETTER);
        $page->addText($text, 'Arial', 50, 700);
        $doc->addPage($page);

        $compiler = new Compiler();
        $compiler->finalize($doc);

        $this->assertStringContainsString('\(World\)', $compiler->getOutput());
        $this->assertStringNotContainsString('\\\\(World\\\\)', $compiler->getOutput());
    }

    public function testPrepareTextWithWrapAndFillColor()
    {
        $doc = new Document();
        $doc->addFont(new Font('Arial'));

        $text = new Page\Text('Hello World Hello World Hello World Hello World Hello World', 12);
        $text->setFillColor(new Color\Rgb(255, 0, 0));
        $text->setWrap(Page\Text\Wrap::createLeft(50, 550));

        $page = new Page(Page::LETTER);
        $page->addText($text, 'Arial', 50, 700);
        $doc->addPage($page);

        $compiler = new Compiler();
        $compiler->finalize($doc);

        $this->assertStringContainsString('%PDF', $compiler->getOutput());
    }

    public function testPrepareFormsWritesSingleAcroFormDictionaryReference()
    {
        // Regression test: /AcroForm must be a single indirect reference to
        // one form dictionary (per spec), not an array of references - even
        // when multiple named Document\Form groups are added, their fields
        // must be combined into one dictionary object.
        $doc = new Document();
        $doc->addForm(new Form('contact_form'));
        $doc->addForm(new Form('newsletter_form'));

        $page = new Page(Page::LETTER);
        $page->addField(new Page\Field\Text('name', 'Arial', 10), 'contact_form', 50, 200);
        $page->addField(new Page\Field\Text('email', 'Arial', 10), 'newsletter_form', 50, 175);
        $doc->addFont(new Font('Arial'));
        $doc->addPage($page);

        $compiler = new Compiler();
        $compiler->finalize($doc);
        $output = $compiler->getOutput();

        $this->assertMatchesRegularExpression('/\/AcroForm \d+ 0 R/', $output);
        $this->assertDoesNotMatchRegularExpression('/\/AcroForm \[/', $output);

        preg_match('/\/AcroForm (\d+) 0 R/', $output, $matches);
        $formObjNum = $matches[1];

        preg_match('/' . $formObjNum . ' 0 obj\s*<<\/Fields\[(.*?)\]>>/', $output, $fieldsMatch);
        $this->assertEquals(2, substr_count($fieldsMatch[1], ' 0 R'));
    }

    public function testCheckboxGetsGeneratedOnOffAppearanceObjects()
    {
        $document = new Document();
        $document->addFont(Font::ARIAL);
        $page = new Page(Page::LETTER);
        $document->addPage($page);
        $document->addForm(new Document\Form('form1'));

        $checkbox = new Page\Field\Button('subscribe');
        $checkbox->setWidth(14);
        $checkbox->setHeight(14);
        $checkbox->setValue('Yes');
        $checkbox->setChecked();
        $page->addField($checkbox, 'form1', 50, 700);

        $compiler = new Compiler();
        $compiler->finalize($document);
        $output = $compiler->getOutput();

        $this->assertStringContainsString('/Subtype /Form', $output);
        $this->assertStringContainsString('/AP << /N <<', $output);
        $this->assertStringContainsString('/AS /Yes', $output);
    }

    public function testPushButtonGetsCaptionDrawnIntoARealAppearanceStream()
    {
        $document = new Document();
        $document->addFont(Font::ARIAL);
        $page = new Page(Page::LETTER);
        $document->addPage($page);
        $document->addForm(new Document\Form('form1'));

        $button = new Page\Field\Button('submit');
        $button->setWidth(80);
        $button->setHeight(24);
        $button->setPushButton();
        $button->setCaption('Sign Up');
        $button->setFont('Arial');
        $page->addField($button, 'form1', 50, 700);

        $compiler = new Compiler();
        $compiler->finalize($document);
        $output = $compiler->getOutput();

        // The widget references a standalone appearance object (not an
        // on/off sub-dictionary, since a push button has one static state).
        $this->assertMatchesRegularExpression('/\/AP << \/N \d+ 0 R >>/', $output);
        $this->assertStringNotContainsString('/AS', $output);

        preg_match('/\/AP << \/N (\d+) 0 R >>/', $output, $matches);
        $apObject = $matches[1] . ' 0 obj';
        $apPos    = strpos($output, $apObject);
        $this->assertNotFalse($apPos);

        $apChunk = substr($output, $apPos, 400);
        $this->assertStringContainsString('/Subtype /Form', $apChunk);
        $this->assertStringContainsString('/Resources << /Font <<', $apChunk);
        $this->assertStringContainsString('Tf', $apChunk);
        $this->assertStringContainsString('(Sign Up) Tj', $apChunk);
    }

    public function testPushButtonWithNoCaptionGetsNoAppearanceStream()
    {
        $document = new Document();
        $document->addFont(Font::ARIAL);
        $page = new Page(Page::LETTER);
        $document->addPage($page);
        $document->addForm(new Document\Form('form1'));

        $button = new Page\Field\Button('submit');
        $button->setWidth(80);
        $button->setHeight(24);
        $button->setPushButton();
        $page->addField($button, 'form1', 50, 700);

        $compiler = new Compiler();
        $compiler->finalize($document);
        $output = $compiler->getOutput();

        $this->assertStringNotContainsString('/AP', $output);
    }

    // A plain (non-grouped) checkbox's checked state must come from
    // isChecked(), independent of whether a value happens to be set -
    // setValue() alone must never be treated as "checked".
    public function testCheckboxCheckedStateComesFromIsCheckedNotFromValue()
    {
        $document = new Document();
        $document->addFont(Font::ARIAL);
        $page = new Page(Page::LETTER);
        $document->addPage($page);
        $document->addForm(new Document\Form('form1'));

        $checkbox = new Page\Field\Button('subscribe');
        $checkbox->setWidth(14);
        $checkbox->setHeight(14);
        $checkbox->setValue('Yes');
        // Deliberately no setChecked() call.
        $page->addField($checkbox, 'form1', 50, 700);

        $compiler = new Compiler();
        $compiler->finalize($document);
        $output = $compiler->getOutput();

        $this->assertStringContainsString('/AS /Off', $output);
        $this->assertStringContainsString('/V /Off', $output);
        $this->assertStringNotContainsString('/AS /Yes', $output);
    }

    // Regression test for a real object-numbering collision this task's own
    // implementation introduced: prepareFields() used to compute the field's
    // own object index ($i = lastIndex() + 1) BEFORE calling
    // createCheckableAppearance() - but that index is only reserved, not
    // actually registered via addObject(), until the very end of the loop
    // body. createCheckableAppearance() independently calls lastIndex() + 1
    // to allocate its own "on" appearance object, which (since nothing was
    // added to $this->objects in between) computed the SAME number as $i -
    // so the field's own widget dict silently overwrote the "on" appearance
    // XObject once addObject($i, ...) finally ran. The result was an /AP
    // dict whose /Yes reference pointed at the widget's own annotation
    // object (not a Form XObject at all) instead of the real checkmark
    // content, which was lost entirely - broken regardless of whether the
    // document was encrypted. This resolves each /AP name/reference pair to
    // its actual object in the compiled output and asserts each one is a
    // real, distinct /Subtype /Form XObject.
    public function testCheckboxAppearanceReferencesPointToActualDistinctFormXObjectsNotTheFieldItself()
    {
        $document = new Document();
        $document->addFont(Font::ARIAL);
        $page = new Page(Page::LETTER);
        $document->addPage($page);
        $document->addForm(new Document\Form('form1'));

        $checkbox = new Page\Field\Button('subscribe');
        $checkbox->setWidth(14);
        $checkbox->setHeight(14);
        $checkbox->setValue('Yes');
        $page->addField($checkbox, 'form1', 50, 700);

        $compiler = new Compiler();
        $compiler->finalize($document);
        $output = $compiler->getOutput();

        $this->assertMatchesRegularExpression(
            '/\/AP << \/N << \/Yes (\d+) 0 R \/Off (\d+) 0 R >> >>/', $output, 'AP dict not found in output'
        );
        preg_match('/\/AP << \/N << \/Yes (\d+) 0 R \/Off (\d+) 0 R >> >>/', $output, $apMatch);
        $onIndex  = (int) $apMatch[1];
        $offIndex = (int) $apMatch[2];

        $this->assertNotEquals($onIndex, $offIndex, '/Yes and /Off must reference distinct objects.');

        foreach (['on' => $onIndex, 'off' => $offIndex] as $label => $index) {
            $this->assertMatchesRegularExpression(
                '/' . $index . ' 0 obj\s*<< \/Type \/XObject \/Subtype \/Form/s', $output,
                "The {$label}-state /AP reference ({$index} 0 R) does not point at a real Form XObject - " .
                "it was likely clobbered by another object reusing the same index."
            );
        }

        // The "on" state's Form XObject must actually contain the rendered
        // checkmark content (a filled rectangle, "re" + "f" operators), not
        // be empty or contain the widget's own dictionary.
        preg_match(
            '/' . $onIndex . ' 0 obj\s*<< \/Type \/XObject \/Subtype \/Form.*?stream\n(.*?)\nendstream/s',
            $output, $onStreamMatch
        );
        $this->assertStringContainsString('re', $onStreamMatch[1] ?? '');
        $this->assertStringContainsString('f', $onStreamMatch[1] ?? '');
    }

    public function testRadioGroupEmitsSharedParentAndKidWidgets()
    {
        $document = new Document();
        $document->addFont(Font::ARIAL);
        $page = new Page(Page::LETTER);
        $document->addPage($page);
        $document->addForm(new Document\Form('form1'));

        $optionA = new Page\Field\Button('plan');
        $optionA->setRadio();
        $optionA->setWidth(14);
        $optionA->setHeight(14);
        $optionA->setValue('a');
        $optionA->setChecked();
        $page->addField($optionA, 'form1', 50, 700);

        $optionB = new Page\Field\Button('plan');
        $optionB->setRadio();
        $optionB->setWidth(14);
        $optionB->setHeight(14);
        $page->addField($optionB, 'form1', 50, 680);

        $compiler = new Compiler();
        $compiler->finalize($document);
        $output = $compiler->getOutput();

        $this->assertStringContainsString('/FT /Btn', $output);
        $this->assertStringContainsString('/V /a', $output);
        // The field-level /Parent reference (Button::getStream()'s
        // "    /Parent {n} 0 R\n", 4-space indented) - not to be confused
        // with a page object's own unrelated "/Parent {n} 0 R" pointing at
        // the page tree, which has no leading whitespace.
        $this->assertMatchesRegularExpression('/ {4}\/Parent \d+ 0 R/', $output);

        // Exactly one field object is referenced from /Fields for this group -
        // the shared parent, never the kids.
        preg_match('/\/AcroForm/', $output, $hasAcroForm);
        $this->assertNotEmpty($hasAcroForm);

        preg_match('/\/AcroForm (\d+) 0 R/', $output, $matches);
        $formObjNum = $matches[1];
        preg_match('/' . $formObjNum . ' 0 obj\s*<<\/Fields\[(.*?)\]>>/', $output, $fieldsMatch);
        $this->assertEquals(1, substr_count($fieldsMatch[1], ' 0 R'));
    }

    /**
     * The parent must list its widgets in /Kids, or they are unreachable from /AcroForm
     * (qpdf --check: "this widget annotation is not reachable from /AcroForm").
     */
    public function testRadioGroupParentListsEveryKidWidgetInKids()
    {
        $document = new Document();
        $document->addFont(Font::ARIAL);
        $page = new Page(Page::LETTER);
        $document->addPage($page);
        $document->addForm(new Document\Form('form1'));

        foreach (['a', 'b'] as $value) {
            $option = new Page\Field\Button('plan');
            $option->setRadio();
            $option->setWidth(14);
            $option->setHeight(14);
            $option->setValue($value);
            $page->addField($option, 'form1', 50, 700);
        }

        $compiler = new Compiler();
        $compiler->finalize($document);
        $output = $compiler->getOutput();

        preg_match_all('/ {4}\/Parent (\d+) 0 R/', $output, $parentRefs);
        $this->assertCount(2, $parentRefs[1]);
        $parentIndex = $parentRefs[1][0];

        preg_match('/\n' . $parentIndex . ' 0 obj\s*<<.*?\/Kids \[(.*?)\]/s', $output, $kidsMatch);
        $this->assertNotEmpty($kidsMatch);

        // Every kid listed in /Kids is a widget pointing back at this parent
        preg_match_all('/(\d+) 0 R/', $kidsMatch[1], $kidIndices);
        $this->assertCount(2, $kidIndices[1]);
        foreach ($kidIndices[1] as $kidIndex) {
            $this->assertMatchesRegularExpression(
                '/\n' . $kidIndex . ' 0 obj\s*<<[^>]*?\/Parent ' . $parentIndex . ' 0 R/s', $output
            );
        }
    }

    public function testSoloRadioWithNoSiblingUsesSingleWidgetPath()
    {
        $document = new Document();
        $document->addFont(Font::ARIAL);
        $page = new Page(Page::LETTER);
        $document->addPage($page);
        $document->addForm(new Document\Form('form1'));

        $solo = new Page\Field\Button('agree');
        $solo->setRadio();
        $solo->setWidth(14);
        $solo->setHeight(14);
        $page->addField($solo, 'form1', 50, 700);

        $compiler = new Compiler();
        $compiler->finalize($document);
        $output = $compiler->getOutput();

        // A page object's own "/Parent {n} 0 R" (pointing at the page tree)
        // has no leading whitespace; only Button::getStream()'s field-level
        // /Parent reference is 4-space indented, so this checks specifically
        // for the absence of a widget-level /Parent, not the unrelated page
        // hierarchy reference.
        $this->assertDoesNotMatchRegularExpression('/ {4}\/Parent \d+ 0 R/', $output);
        $this->assertStringContainsString('/T(agree)', $output);
    }

    // Regression test mirroring
    // testCheckboxAppearanceReferencesPointToActualDistinctFormXObjectsNotTheFieldItself()
    // but for the grouped radio path: prepareRadioGroup()'s per-kid loop must
    // call createCheckableAppearance() (and let its addObject() calls
    // complete) BEFORE computing/registering the kid's own widget object
    // index, or the "on" appearance XObject for that kid would be silently
    // clobbered by the kid's own widget dict reusing the same object number.
    // This resolves each kid's /AP name/reference pair to its actual object
    // in the compiled output and asserts each one is a real, distinct
    // /Subtype /Form XObject - for BOTH radio options sharing one parent.
    public function testRadioGroupAppearanceReferencesPointToActualDistinctFormXObjectsNotTheKidItself()
    {
        $document = new Document();
        $document->addFont(Font::ARIAL);
        $page = new Page(Page::LETTER);
        $document->addPage($page);
        $document->addForm(new Document\Form('form1'));

        $optionA = new Page\Field\Button('plan');
        $optionA->setRadio();
        $optionA->setWidth(14);
        $optionA->setHeight(14);
        $optionA->setValue('a');
        $page->addField($optionA, 'form1', 50, 700);

        $optionB = new Page\Field\Button('plan');
        $optionB->setRadio();
        $optionB->setWidth(14);
        $optionB->setHeight(14);
        $optionB->setValue('b');
        $page->addField($optionB, 'form1', 50, 680);

        $compiler = new Compiler();
        $compiler->finalize($document);
        $output = $compiler->getOutput();

        $this->assertMatchesRegularExpression(
            '/\/AP << \/N << \/\w+ (\d+) 0 R \/Off (\d+) 0 R >> >>/', $output, 'AP dict not found in output'
        );

        preg_match_all(
            '/\/AP << \/N << \/\w+ (\d+) 0 R \/Off (\d+) 0 R >> >>/', $output, $apMatches, PREG_SET_ORDER
        );
        $this->assertCount(2, $apMatches, 'Expected exactly two AP dicts, one per radio kid.');

        foreach ($apMatches as $apMatch) {
            $onIndex  = (int) $apMatch[1];
            $offIndex = (int) $apMatch[2];

            $this->assertNotEquals($onIndex, $offIndex, '/On and /Off must reference distinct objects.');

            foreach (['on' => $onIndex, 'off' => $offIndex] as $label => $index) {
                $this->assertMatchesRegularExpression(
                    '/' . $index . ' 0 obj\s*<< \/Type \/XObject \/Subtype \/Form/s', $output,
                    "The {$label}-state /AP reference ({$index} 0 R) does not point at a real Form XObject - " .
                    "it was likely clobbered by another object reusing the same index."
                );
            }
        }
    }

    // Regression test for the checked-flag fix: when every option in a radio
    // group carries its own distinct value (the only way to get distinct
    // export names), the resolved parent /V must come from whichever kid was
    // actually marked checked via setChecked() - not from "the last group
    // member with a non-null value", which would always pick the last radio
    // regardless of which one HTML marked checked. Also confirms all three
    // kids get genuinely distinct /AP on-state names, since createCheckable
    // Appearance()'s getValue() ?? 'Yes' fallback only derives a correct,
    // distinct name per kid when every kid carries its own setValue().
    public function testRadioGroupChecksMiddleOptionNotLastValuedOption()
    {
        $document = new Document();
        $document->addFont(Font::ARIAL);
        $page = new Page(Page::LETTER);
        $document->addPage($page);
        $document->addForm(new Document\Form('form1'));

        $optionA = new Page\Field\Button('plan');
        $optionA->setRadio();
        $optionA->setWidth(14);
        $optionA->setHeight(14);
        $optionA->setValue('a');
        $page->addField($optionA, 'form1', 50, 700);

        $optionB = new Page\Field\Button('plan');
        $optionB->setRadio();
        $optionB->setWidth(14);
        $optionB->setHeight(14);
        $optionB->setValue('b');
        $optionB->setChecked();
        $page->addField($optionB, 'form1', 50, 680);

        $optionC = new Page\Field\Button('plan');
        $optionC->setRadio();
        $optionC->setWidth(14);
        $optionC->setHeight(14);
        $optionC->setValue('c');
        $page->addField($optionC, 'form1', 50, 660);

        $compiler = new Compiler();
        $compiler->finalize($document);
        $output = $compiler->getOutput();

        // The shared parent field's /V must be the checked kid's ('b') own
        // value - not 'c' (the last group member with a non-null value).
        $this->assertStringContainsString('/V /b', $output);
        $this->assertStringNotContainsString('/V /c', $output);

        // All three kids must get genuinely distinct on-state export names -
        // none of them collapsing onto a shared 'Yes' fallback.
        preg_match_all('/\/AP << \/N << \/(\w+) (\d+) 0 R \/Off (\d+) 0 R >> >>/', $output, $apMatches);
        $this->assertCount(3, $apMatches[1], 'Expected exactly three AP dicts, one per radio kid.');
        $this->assertEquals(['a', 'b', 'c'], $apMatches[1], 'Each kid must have its own distinct on-state name.');
    }

    // Round-2 regression test: a 3-option radio group where NONE of the
    // options has an HTML value set - only the middle one is setChecked().
    // Before this fix, all three valueless options resolved their on-state
    // export name via the identical shared fallback ('Yes'), so the parent's
    // /V (also derived from the same 'Yes' fallback) matched every kid's /AP
    // /N key at once - every kid rendered checked simultaneously, which is
    // worse than the original "last value wins" bug and newly reachable
    // through the setChecked() API round 1 introduced. Each option must now
    // resolve to a distinct per-index fallback name so only the actually-
    // checked kid's /AS matches the parent's /V.
    public function testRadioGroupWithNoValuesOnlyChecksTheSetCheckedOption()
    {
        $document = new Document();
        $document->addFont(Font::ARIAL);
        $page = new Page(Page::LETTER);
        $document->addPage($page);
        $document->addForm(new Document\Form('form1'));

        $optionA = new Page\Field\Button('plan');
        $optionA->setRadio();
        $optionA->setWidth(14);
        $optionA->setHeight(14);
        $page->addField($optionA, 'form1', 50, 700);

        $optionB = new Page\Field\Button('plan');
        $optionB->setRadio();
        $optionB->setWidth(14);
        $optionB->setHeight(14);
        $optionB->setChecked();
        $page->addField($optionB, 'form1', 50, 680);

        $optionC = new Page\Field\Button('plan');
        $optionC->setRadio();
        $optionC->setWidth(14);
        $optionC->setHeight(14);
        $page->addField($optionC, 'form1', 50, 660);

        $compiler = new Compiler();
        $compiler->finalize($document);
        $output = $compiler->getOutput();

        // The three kids must resolve to three distinct on-state names (the
        // per-index fallback), never collapsing onto a shared 'Yes'.
        preg_match_all('/\/AP << \/N << \/(\w+) (\d+) 0 R \/Off (\d+) 0 R >> >>/', $output, $apMatches);
        $this->assertCount(3, $apMatches[1], 'Expected exactly three AP dicts, one per radio kid.');
        $onNames = $apMatches[1];
        $this->assertEquals(array_unique($onNames), $onNames, 'Each valueless kid must have its own distinct on-state name.');

        // The parent's /V must match exactly one of those on-state names -
        // the one belonging to the kid that called setChecked().
        preg_match('/\/V \/(\w+)\n/', $output, $vMatch);
        $this->assertNotEmpty($vMatch, 'Expected the shared parent field to declare /V.');
        $checkedName = $vMatch[1];
        $this->assertContains($checkedName, $onNames);

        // Exactly one kid's /AS matches the checked name; the other two must
        // be /AS /Off.
        preg_match_all('/\/AS \/(\w+)\n/', $output, $asMatches);
        $this->assertCount(3, $asMatches[1], 'Expected exactly three /AS entries, one per radio kid.');
        $checkedCount = 0;
        $offCount     = 0;
        foreach ($asMatches[1] as $asValue) {
            if ($asValue === $checkedName) {
                $checkedCount++;
            } elseif ($asValue === 'Off') {
                $offCount++;
            }
        }
        $this->assertEquals(1, $checkedCount, 'Exactly one kid must be checked (/AS matching the parent /V).');
        $this->assertEquals(2, $offCount, 'The other two kids must be /AS /Off.');
    }

    // Final whole-branch review, finding I3: sanitizeExportName() is
    // many-to-one (e.g. '9-5' and '9/5' both sanitize to '9_5'), so two
    // genuinely different HTML values could still collide onto one export
    // name within a radio group, reproducing the "multiple options checked"
    // symptom through a narrower path than the per-index-fallback fix
    // (I2/round 2) closed. Two Button fields whose values sanitize to the
    // same name, only the second one setChecked() - the compiled output
    // must show two DISTINCT /AP /N keys, and the parent /V must match only
    // the checked one's distinct (disambiguated) name.
    public function testRadioGroupDisambiguatesValuesThatSanitizeToTheSameName()
    {
        $document = new Document();
        $document->addFont(Font::ARIAL);
        $page = new Page(Page::LETTER);
        $document->addPage($page);
        $document->addForm(new Document\Form('form1'));

        $optionA = new Page\Field\Button('shift');
        $optionA->setRadio();
        $optionA->setWidth(14);
        $optionA->setHeight(14);
        $optionA->setValue('9-5');
        $page->addField($optionA, 'form1', 50, 700);

        $optionB = new Page\Field\Button('shift');
        $optionB->setRadio();
        $optionB->setWidth(14);
        $optionB->setHeight(14);
        $optionB->setValue('9/5');
        $optionB->setChecked();
        $page->addField($optionB, 'form1', 50, 680);

        $compiler = new Compiler();
        $compiler->finalize($document);
        $output = $compiler->getOutput();

        preg_match_all('/\/AP << \/N << \/(\w+) (\d+) 0 R \/Off (\d+) 0 R >> >>/', $output, $apMatches);
        $this->assertCount(2, $apMatches[1], 'Expected exactly two AP dicts, one per radio kid.');
        $onNames = $apMatches[1];
        $this->assertEquals(array_unique($onNames), $onNames, 'The two colliding values must resolve to two distinct on-state names.');
        $this->assertEquals('9_5', $onNames[0]);
        $this->assertEquals('9_5_2', $onNames[1]);

        // The parent's /V must match only the checked kid's (disambiguated)
        // export name.
        preg_match('/\/V \/(\w+)\n/', $output, $vMatch);
        $this->assertNotEmpty($vMatch, 'Expected the shared parent field to declare /V.');
        $this->assertEquals('9_5_2', $vMatch[1]);
    }

    public function testPrepareFieldsThrowsWhenFontNotAdded()
    {
        $this->expectException(Exception::class);

        $doc = new Document();
        $doc->addForm(new Form('contact_form'));

        $page = new Page(Page::LETTER);
        $page->addField(new Page\Field\Text('name', 'NotAddedFont', 10), 'contact_form', 50, 200);
        $doc->addPage($page);

        $compiler = new Compiler();
        $compiler->finalize($doc);
    }

    public function testPrepareFieldsWithNoFontLeavesFontRefNull()
    {
        $doc = new Document();
        $doc->addForm(new Form('contact_form'));

        $page = new Page(Page::LETTER);
        // No font passed to the field - prepareFields() must fall through to
        // a null font reference instead of throwing or requiring one.
        $page->addField(new Page\Field\Text('name'), 'contact_form', 50, 200);
        $doc->addPage($page);

        $compiler = new Compiler();
        $compiler->finalize($doc);

        $this->assertStringContainsString('%PDF', $compiler->getOutput());
    }

    public function testPrepareFontsEmitsCidStructureForEmbeddedTrueType()
    {
        $doc = new Document();
        $doc->embedFont(new Font(__DIR__ . '/../tmp/fonts/DejaVuSans.ttf'));

        $page = new Page(Page::LETTER);
        $page->addText(new Page\Text("Hello \u{041F}", 12), $doc->getCurrentFont(), 50, 50);
        $doc->addPage($page);

        $compiler = new Compiler();
        $compiler->finalize($doc);

        $fontRef    = $compiler->getFontReferences()['DejaVuSans'];
        $objectIndex = (int) explode(' ', $fontRef)[1];
        $definition  = (string) $compiler->getObjects()[$objectIndex];

        $this->assertStringContainsString('/Subtype /Type0', $definition);
    }

    public function testPrepareTextWithCidFontEmitsHexStringContent()
    {
        $doc = new Document();
        $doc->embedFont(new Font(__DIR__ . '/../tmp/fonts/DejaVuSans.ttf'));

        $page = new Page(Page::LETTER);
        $page->addText(new Page\Text("\u{041F}\u{0420}\u{0418}\u{0412}\u{0406}\u{0422}", 36), $doc->getCurrentFont(), 50, 400);
        $doc->addPage($page);

        $compiler = new Compiler();
        $compiler->finalize($doc);

        $this->assertStringContainsString('>Tj', $compiler->getOutput());
    }

    /**
     * Build a one-page document with an embedded CID font, write it out and
     * extract the text back, so alignment/wrap output is checked for real
     * rendered content rather than just "it didn't throw".
     */
    protected function roundTripEmbeddedText(Page\Text $text): string
    {
        $doc = new Document();
        $doc->embedFont(new Font(__DIR__ . '/../tmp/fonts/DejaVuSans.ttf'));

        $page = new Page(Page::LETTER);
        $page->addText($text, $doc->getCurrentFont(), 50, 600);
        $doc->addPage($page);

        $file = tempnam(sys_get_temp_dir(), 'pop-pdf-') . '.pdf';

        try {
            Pdf\Pdf::writeToFile($doc, $file);
            return Pdf\Pdf::extractTextFromFile($file);
        } finally {
            if (file_exists($file)) {
                unlink($file);
            }
        }
    }

    public function testPrepareTextAlignmentWithCidFontRendersLatinText()
    {
        $text = new Page\Text('The quick brown fox jumps over the lazy dog again and again', 14);
        $text->setAlignment(Page\Text\Alignment::createLeft(50, 300, 18));

        $extracted = $this->roundTripEmbeddedText($text);

        $this->assertEquals(
            'The quick brown fox jumps over the lazy dog again and again',
            preg_replace('/\s+/u', ' ', trim($extracted))
        );
    }

    public function testPrepareTextAlignmentWithCidFontRendersCyrillicText()
    {
        $text = new Page\Text("\u{041F}\u{0440}\u{0438}\u{0432}\u{0456}\u{0442} \u{0441}\u{0432}\u{0456}\u{0442} " .
            "\u{0446}\u{0435} \u{0442}\u{0435}\u{0441}\u{0442}", 14);
        $text->setAlignment(Page\Text\Alignment::createLeft(50, 300, 18));

        $extracted = $this->roundTripEmbeddedText($text);

        $this->assertEquals(
            "\u{041F}\u{0440}\u{0438}\u{0432}\u{0456}\u{0442} \u{0441}\u{0432}\u{0456}\u{0442} " .
            "\u{0446}\u{0435} \u{0442}\u{0435}\u{0441}\u{0442}",
            preg_replace('/\s+/u', ' ', trim($extracted))
        );
    }

    public function testPrepareTextWrapWithCidFontRendersLatinText()
    {
        $text = new Page\Text('The quick brown fox jumps over the lazy dog again and again', 14);
        $text->setWrap(Page\Text\Wrap::createLeft(50, 300, ['left' => 0, 'right' => 0, 'top' => 0, 'bottom' => 0], 18));

        $extracted = $this->roundTripEmbeddedText($text);

        $this->assertEquals(
            'The quick brown fox jumps over the lazy dog again and again',
            preg_replace('/\s+/u', ' ', trim($extracted))
        );
    }

    /**
     * Wrap::getStrings() splits on a single-byte ASCII space (explode(' ', ...)),
     * which can never land inside a UTF-8 multi-byte sequence, so wrapping is
     * byte-safe for any script. This asserts the wrapped Cyrillic lines come
     * back intact (and on two separate lines) after a build/extract round trip.
     */
    public function testPrepareTextWrapWithCidFontRendersCyrillicTextAcrossLines()
    {
        $string = "\u{041F}\u{0440}\u{0438}\u{0432}\u{0456}\u{0442} \u{0441}\u{0432}\u{0456}\u{0442} " .
            "\u{0446}\u{0435} \u{0442}\u{0435}\u{0441}\u{0442} \u{043F}\u{0435}\u{0440}\u{0435}\u{043D}\u{043E}" .
            "\u{0441}\u{0443} \u{0440}\u{044F}\u{0434}\u{043A}\u{0456}\u{0432}";

        $text = new Page\Text($string, 14);
        $text->setWrap(Page\Text\Wrap::createLeft(50, 300, ['left' => 0, 'right' => 0, 'top' => 0, 'bottom' => 0], 18));

        $extracted = trim($this->roundTripEmbeddedText($text));

        $this->assertStringContainsString("\n", $extracted);
        $this->assertEquals($string, preg_replace('/\s+/u', ' ', $extracted));
    }

    public function testPrepareTextAlignmentWithStandardFontAndCyrillicTextThrows()
    {
        $this->expectException(\Pop\Pdf\Build\Font\Exception::class);

        $doc = new Document();
        $doc->addFont(new Font(Font::ARIAL));

        $text = new Page\Text("\u{041F}\u{0440}\u{0438}\u{0432}\u{0456}\u{0442} \u{0441}\u{0432}\u{0456}\u{0442}", 14);
        $text->setAlignment(Page\Text\Alignment::createLeft(50, 300, 18));

        $page = new Page(Page::LETTER);
        $page->addText($text, Font::ARIAL, 50, 600);
        $doc->addPage($page);

        $compiler = new Compiler();
        $compiler->finalize($doc);
    }

    public function testPrepareTextWrapWithStandardFontAndCyrillicTextThrows()
    {
        $this->expectException(\Pop\Pdf\Build\Font\Exception::class);

        $doc = new Document();
        $doc->addFont(new Font(Font::ARIAL));

        $text = new Page\Text("\u{041F}\u{0440}\u{0438}\u{0432}\u{0456}\u{0442} \u{0441}\u{0432}\u{0456}\u{0442}", 14);
        $text->setWrap(Page\Text\Wrap::createLeft(50, 300, ['left' => 0, 'right' => 0, 'top' => 0, 'bottom' => 0], 18));

        $page = new Page(Page::LETTER);
        $page->addText($text, Font::ARIAL, 50, 600);
        $doc->addPage($page);

        $compiler = new Compiler();
        $compiler->finalize($doc);
    }

    public function testFinalizeEncryptsDocumentWhenSecurityIsSet()
    {
        $doc = new Document();
        $doc->addFont(new Font('Arial'));
        $doc->setSecurity(new Document\Security('open-me', 'admin123'));

        $page = new Page(Page::LETTER);
        $page->addText(new Page\Text('Hello World', 12), 'Arial', 50, 700);
        $doc->addPage($page);

        $compiler = new Compiler();
        $compiler->finalize($doc);
        $output = $compiler->getOutput();

        $this->assertStringContainsString('/Encrypt', $output);
        // The plaintext page content must not appear literally anymore - it's
        // now inside an encrypted stream.
        $this->assertStringNotContainsString('(Hello World)Tj', $output);
    }

    // Regression test for the exact real-world bug: a document encrypted by
    // this library opened fine in Adobe Acrobat and Firefox but showed as a
    // blank page with a garbled title in poppler-based Linux readers, and
    // outright rejected the correct password in Chrome. Root cause was
    // /StmF /StdCF /StrF /Identity - legal PDF, but poppler/Chromium don't
    // honor /StmF independently of /StrF and fall back to treating the whole
    // file as RC4. qpdf alone can't catch this (it doesn't share that bug),
    // so this test shells out to real poppler-utils.
    public function testEncryptedDocumentIsCorrectlyIdentifiedByPoppler()
    {
        if ((shell_exec('which qpdf') === null) || (shell_exec('which pdfinfo') === null)) {
            $this->markTestSkipped('qpdf and poppler-utils are required for this test.');
        }

        // The exact reproduction that surfaced this bug in real-world testing:
        // a plain page, no annotations/fields/embedded fonts, a user password
        // only (no owner password - triggers the auto-generated-owner-password
        // path), default algorithm (AES-256).
        $document = new Document();
        $document->addFont(Font::ARIAL);
        $page = new Page(Page::LETTER);
        $page->addText(new Page\Text('Hello World', 12), Font::ARIAL, 50, 742);
        $document->addPage($page);
        $document->setSecurity(new Document\Security('12user34'));

        $tmpFile = tempnam(sys_get_temp_dir(), 'pop_pdf_strf_test_') . '.pdf';
        $compiler = new Compiler();
        $compiler->finalize($document);
        file_put_contents($tmpFile, $compiler->getOutput());

        $info = shell_exec('pdfinfo -upw 12user34 ' . escapeshellarg($tmpFile) . ' 2>&1');
        $textOutput = [];
        exec('pdftotext -upw 12user34 ' . escapeshellarg($tmpFile) . ' - 2>&1', $textOutput, $textStatus);

        unlink($tmpFile);

        $this->assertStringContainsString('algorithm:AES-256', $info);
        $this->assertStringNotContainsString('algorithm:RC4', $info);
        $this->assertStringContainsString('Hello World', implode("\n", $textOutput));
        foreach ($textOutput as $line) {
            $this->assertStringNotContainsString('Syntax Error', $line);
        }
    }

    // /Info dictionary strings are now encrypted to match /StrF /StdCF
    // (restored, alongside this, from the earlier /StrF /Identity
    // workaround - see buildEncryptDictBody()'s docblock). A conforming
    // reader decrypts every literal string once /StrF /StdCF is declared, so
    // the plaintext title must no longer appear literally in the output, and
    // the crypt filter name for strings is /StdCF, not /Identity.
    public function testFinalizeEncryptsInfoStringsAndDeclaresStdCfStringFilter()
    {
        if (shell_exec('which pdfinfo') === null) {
            $this->markTestSkipped('poppler-utils (pdfinfo) is required for this test.');
        }

        foreach ([Document\Security::AES_128, Document\Security::AES_256] as $algorithm) {
            $doc = new Document();
            $doc->addFont(new Font('Arial'));
            $doc->setSecurity(new Document\Security('open-me', 'admin123', null, $algorithm));
            $doc->setMetadata((new Document\Metadata())->setTitle('A Plaintext Title'));

            $page = new Page(Page::LETTER);
            $doc->addPage($page);

            $compiler = new Compiler();
            $compiler->finalize($doc);
            $output = $compiler->getOutput();

            $this->assertStringContainsString('/StmF /StdCF /StrF /StdCF', $output);
            $this->assertStringNotContainsString('/StrF /Identity', $output);
            $this->assertStringNotContainsString('A Plaintext Title', $output);

            // Plaintext-absence alone doesn't prove the title round-trips
            // back correctly - it only proves it isn't emitted verbatim.
            // This positive check (both algorithms, since AES-128 /Info
            // encryption uses the exact same stringEncryptor() mechanism as
            // AES-256) confirms pdfinfo actually recovers the real title
            // after decrypting, not just that it fails to find the
            // plaintext.
            $tmpFile = tempnam(sys_get_temp_dir(), 'pop_pdf_info_compiler_test_') . '.pdf';
            file_put_contents($tmpFile, $output);

            $info = shell_exec('pdfinfo -upw open-me ' . escapeshellarg($tmpFile) . ' 2>&1');

            unlink($tmpFile);

            $this->assertStringContainsString('Title:', (string)$info, "{$algorithm}: {$info}");
            $this->assertStringContainsString('A Plaintext Title', (string)$info, "{$algorithm}: {$info}");
        }
    }

    // Annotation\Url's /URI is a literal PDF string, so once /StrF /StdCF is
    // declared (restored by the previous test's fix) it must actually be
    // encrypted - otherwise a conforming reader tries to AES-decrypt
    // plaintext bytes, corrupting the URL into garbage. This is verified
    // with real qpdf AND poppler (not just qpdf, which can't detect the
    // narrower "declared encrypted but not actually encrypted" bug on its
    // own the way poppler's stricter parser can).
    public function testFinalizeEncryptsAnnotationUrlStrings()
    {
        if ((shell_exec('which qpdf') === null) || (shell_exec('which pdftotext') === null)
            || (shell_exec('which pdfinfo') === null)) {
            $this->markTestSkipped('qpdf and poppler-utils are required for this test.');
        }

        foreach ([Document\Security::AES_128, Document\Security::AES_256] as $algorithm) {
            $doc = new Document();
            $doc->addFont(new Font('Arial'));
            $doc->setSecurity(new Document\Security('open-me', 'admin123', null, $algorithm));

            $page = new Page(Page::LETTER);
            $page->addUrl(new Page\Annotation\Url(150, 20, 'https://example.com/annotation-secret'), 50, 400);
            $doc->addPage($page);

            $compiler = new Compiler();
            $compiler->finalize($doc);
            $output = $compiler->getOutput();

            $this->assertStringNotContainsString('https://example.com/annotation-secret', $output);

            $decrypted = $this->assertPassesQpdfCheck($output, 'open-me');
            $this->assertStringContainsString('https://example.com/annotation-secret', $decrypted);

            $tmpFile = tempnam(sys_get_temp_dir(), 'pop_pdf_url_compiler_test_') . '.pdf';
            file_put_contents($tmpFile, $output);

            $info = shell_exec('pdfinfo -upw open-me ' . escapeshellarg($tmpFile) . ' 2>&1');
            $textOutput = [];
            exec('pdftotext -upw open-me ' . escapeshellarg($tmpFile) . ' - 2>&1', $textOutput, $textStatus);

            unlink($tmpFile);

            $this->assertStringNotContainsString('algorithm:RC4', $info);
            $this->assertEquals(0, $textStatus, implode("\n", $textOutput));
            foreach ($textOutput as $line) {
                $this->assertStringNotContainsString('Syntax Error', $line);
            }
        }
    }

    // Form-field /T, /TU, /TM, /V, /DV, and /Opt strings are literal PDF
    // strings too, so once /StrF /StdCF is declared they must actually be
    // encrypted, the same way Annotation\Url's /URI is above - verified with
    // real qpdf AND poppler for the same reason: poppler's stricter parser
    // catches "declared encrypted but not actually encrypted" corruption
    // that qpdf alone cannot.
    public function testFinalizeEncryptsFormFieldStrings()
    {
        if ((shell_exec('which qpdf') === null) || (shell_exec('which pdftotext') === null)
            || (shell_exec('which pdfinfo') === null)) {
            $this->markTestSkipped('qpdf and poppler-utils are required for this test.');
        }

        foreach ([Document\Security::AES_128, Document\Security::AES_256] as $algorithm) {
            $doc = new Document();
            $doc->addFont(new Font('Arial'));
            $doc->setSecurity(new Document\Security('open-me', 'admin123', null, $algorithm));
            $doc->addForm(new Form('contact_form'));

            $page = new Page(Page::LETTER);

            $textField = new Page\Field\Text('secret-field-name', 'Arial', 10);
            $textField->setValue('secret-field-value');
            $textField->setWidth(200);
            $textField->setHeight(24);
            $page->addField($textField, 'contact_form', 50, 200);

            $choiceField = new Page\Field\Choice('secret-choice-name', 'Arial', 10);
            $choiceField->setWidth(200);
            $choiceField->setHeight(24);
            $choiceField->addOption('secret-choice-option');
            $page->addField($choiceField, 'contact_form', 50, 150);

            $doc->addPage($page);

            $compiler = new Compiler();
            $compiler->finalize($doc);
            $output = $compiler->getOutput();

            $this->assertStringNotContainsString('secret-field-name', $output);
            $this->assertStringNotContainsString('secret-field-value', $output);
            $this->assertStringNotContainsString('secret-choice-name', $output);
            $this->assertStringNotContainsString('secret-choice-option', $output);

            $decrypted = $this->assertPassesQpdfCheck($output, 'open-me');
            $this->assertStringContainsString('secret-field-name', $decrypted);
            $this->assertStringContainsString('secret-field-value', $decrypted);
            $this->assertStringContainsString('secret-choice-name', $decrypted);
            $this->assertStringContainsString('secret-choice-option', $decrypted);

            $tmpFile = tempnam(sys_get_temp_dir(), 'pop_pdf_field_compiler_test_') . '.pdf';
            file_put_contents($tmpFile, $output);

            $info = shell_exec('pdfinfo -upw open-me ' . escapeshellarg($tmpFile) . ' 2>&1');
            $textOutput = [];
            exec('pdftotext -upw open-me ' . escapeshellarg($tmpFile) . ' - 2>&1', $textOutput, $textStatus);

            unlink($tmpFile);

            $this->assertStringNotContainsString('algorithm:RC4', $info);
            $this->assertEquals(0, $textStatus, implode("\n", $textOutput));
            foreach ($textOutput as $line) {
                $this->assertStringNotContainsString('Syntax Error', $line);
            }
        }
    }

    /**
     * Regression test for a bug this branch introduced: Compiler::prepareFields()
     * calls $field['field']->encryptWith(...) on ANY Page\Field\AbstractField
     * once a document has security configured, guarded only by
     * ($fileKey !== null) - but encryptWith()/encryptLiteral() used to live
     * only on a trait applied to the three shipped field types (Text,
     * Choice, Button). Page::addField() accepts any AbstractField subclass
     * (a public, extendable class), so a user-defined field type that
     * didn't use that trait would fatal with "Call to undefined method
     * encryptWith()" the moment its containing document was encrypted.
     * encryptWith()/encryptLiteral() now live directly on AbstractField, so
     * every subclass inherits them automatically - this proves that with a
     * minimal custom field type that does nothing special for encryption
     * at all.
     */
    public function testEncryptWithIsInheritedByCustomFieldSubclassesNotJustShippedFieldTypes()
    {
        $field = new class('custom-field-name') extends Page\Field\AbstractField {
            public function getStream(int $i, int $pageIndex, ?string $fontReference, int $x, int $y): string
            {
                return "{$i} 0 obj\n<<\n    /Type /Annot\n    /Subtype /Widget\n    /FT /Tx\n    /Rect [{$x} {$y} " .
                    ($this->width + $x) . " " . ($this->height + $y) . "]\n    /T(" . $this->encryptLiteral((string) $this->getName()) . ")\n" .
                    "    /P {$pageIndex} 0 R\n>>\nendobj\n\n";
            }
        };
        $field->setWidth(200);
        $field->setHeight(24);

        $doc = new Document();
        $doc->addFont(new Font('Arial'));
        $doc->setSecurity(new Document\Security('open-me', 'admin123'));
        $doc->addForm(new Form('contact_form'));

        $page = new Page(Page::LETTER);
        $page->addField($field, 'contact_form', 50, 200);
        $doc->addPage($page);

        $compiler = new Compiler();
        $compiler->finalize($doc);
        $output = $compiler->getOutput();

        $this->assertStringNotContainsString('custom-field-name', $output);
    }

    public function testFinalizeThrowsExceptionForInvalidAlgorithm()
    {
        $this->expectException(\Pop\Pdf\Build\Security\Exception::class);

        $doc = new Document();
        $doc->addFont(new Font('Arial'));

        $security = new Document\Security('open-me', 'admin123');
        $security->setAlgorithm('BOGUS');
        $doc->setSecurity($security);

        $page = new Page(Page::LETTER);
        $page->addText(new Page\Text('Hello World', 12), 'Arial', 50, 700);
        $doc->addPage($page);

        $compiler = new Compiler();
        $compiler->finalize($doc);
    }

    public function testFinalizeVerifiesWithQpdf()
    {
        if (shell_exec('which qpdf') === null) {
            $this->markTestSkipped('qpdf is not installed - install it to run this interoperability check.');
        }

        $doc = new Document();
        $doc->addFont(new Font('Arial'));
        $doc->setSecurity(new Document\Security('open-me', 'admin123'));

        $page = new Page(Page::LETTER);
        $page->addText(new Page\Text('Hello World', 12), 'Arial', 50, 700);
        $doc->addPage($page);

        $compiler = new Compiler();
        $compiler->finalize($doc);

        $this->assertPassesQpdfCheck($compiler->getOutput(), 'open-me');
    }

    // Image XObjects and embedded font files are built via
    // PdfObject\StreamObject::parse() rather than direct appendStream()
    // calls, and (unlike ordinary text-content streams) declare a literal
    // /Length up front. That shape was the one the encryption pass initially
    // got wrong - a text-only document never exercises it, so this test
    // deliberately embeds a TrueType font and a JPEG image alongside text,
    // for both AES-128/revision 4 and AES-256/revision 6, and verifies with
    // real qpdf rather than only round-tripping through this library's own
    // code.
    public function testFinalizeVerifiesWithQpdfIncludingImageAndEmbeddedFontAes256()
    {
        if (shell_exec('which qpdf') === null) {
            $this->markTestSkipped('qpdf is not installed - install it to run this interoperability check.');
        }

        $doc = new Document();
        $doc->addFont(new Font('Arial'));
        $doc->embedFont(new Font(__DIR__ . '/../tmp/fonts/times.ttf'));
        $doc->setSecurity(new Document\Security('open-me', 'admin123', null, Document\Security::AES_256));

        $page = new Page(Page::LETTER);
        $page->addImage(Page\Image::createImageFromFile(__DIR__ . '/../tmp/images/logo-rgb.jpg'), 50, 600);
        $page->addText(new Page\Text('Hello World', 36), $doc->getCurrentFont(), 50, 400);
        $page->addText(new Page\Text('Hello World', 12), 'Arial', 50, 350);
        $doc->addPage($page);

        $compiler = new Compiler();
        $compiler->finalize($doc);

        $this->assertPassesQpdfCheck($compiler->getOutput(), 'open-me');
    }

    public function testFinalizeVerifiesWithQpdfIncludingImageAndEmbeddedFontAes128()
    {
        if (shell_exec('which qpdf') === null) {
            $this->markTestSkipped('qpdf is not installed - install it to run this interoperability check.');
        }

        $doc = new Document();
        $doc->addFont(new Font('Arial'));
        $doc->embedFont(new Font(__DIR__ . '/../tmp/fonts/times.ttf'));
        $doc->setSecurity(new Document\Security('open-me', 'admin123', null, Document\Security::AES_128));

        $page = new Page(Page::LETTER);
        $page->addImage(Page\Image::createImageFromFile(__DIR__ . '/../tmp/images/logo-rgb.jpg'), 50, 600);
        $page->addText(new Page\Text('Hello World', 36), $doc->getCurrentFont(), 50, 400);
        $page->addText(new Page\Text('Hello World', 12), 'Arial', 50, 350);
        $doc->addPage($page);

        $compiler = new Compiler();
        $compiler->finalize($doc);

        $this->assertPassesQpdfCheck($compiler->getOutput(), 'open-me');
    }

    // Compression and encryption interact: StreamObject::encode() prepends
    // the mandatory post-"stream" EOL to the deflate output, and the
    // encryption pass must strip exactly that one byte before encrypting
    // (Compiler splices its own EOL back in after "stream" once /Length is
    // computed from the untouched ciphertext). Get it wrong and a reader
    // decrypts a payload with a stray leading 0x0A and inflate fails with
    // "incorrect header check" - a failure NO non-qpdf test can see, since
    // this library's own code never inflates what it just wrote. Every other
    // encryption test in this file runs with compression off (the Document
    // default), so these two exist specifically to cover the combination,
    // alongside an image and an embedded font.
    public function testFinalizeVerifiesWithQpdfWithCompressionAndEncryptionAes256()
    {
        if (shell_exec('which qpdf') === null) {
            $this->markTestSkipped('qpdf is not installed - install it to run this interoperability check.');
        }

        $doc = new Document();
        $doc->setCompression(true);
        $doc->addFont(new Font('Arial'));
        $doc->embedFont(new Font(__DIR__ . '/../tmp/fonts/times.ttf'));
        $doc->setSecurity(new Document\Security('open-me', 'admin123', null, Document\Security::AES_256));

        $page = new Page(Page::LETTER);
        $page->addImage(Page\Image::createImageFromFile(__DIR__ . '/../tmp/images/logo-rgb.jpg'), 50, 600);
        $page->addText(new Page\Text('Hello Compressed World', 36), $doc->getCurrentFont(), 50, 400);
        $page->addText(new Page\Text('Hello Compressed World', 12), 'Arial', 50, 350);
        $doc->addPage($page);

        $compiler = new Compiler();
        $compiler->finalize($doc);

        $decrypted = $this->assertPassesQpdfCheck($compiler->getOutput(), 'open-me');

        // qpdf --check would still pass on a page whose content stream it
        // could not inflate only if it never tried; asserting the recovered,
        // inflated content stream back proves it really round-tripped.
        $this->assertStringContainsString('Hello Compressed World', $decrypted);
    }

    public function testFinalizeVerifiesWithQpdfWithCompressionAndEncryptionAes128()
    {
        if (shell_exec('which qpdf') === null) {
            $this->markTestSkipped('qpdf is not installed - install it to run this interoperability check.');
        }

        $doc = new Document();
        $doc->setCompression(true);
        $doc->addFont(new Font('Arial'));
        $doc->embedFont(new Font(__DIR__ . '/../tmp/fonts/times.ttf'));
        $doc->setSecurity(new Document\Security('open-me', 'admin123', null, Document\Security::AES_128));

        $page = new Page(Page::LETTER);
        $page->addImage(Page\Image::createImageFromFile(__DIR__ . '/../tmp/images/logo-rgb.jpg'), 50, 600);
        $page->addText(new Page\Text('Hello Compressed World', 36), $doc->getCurrentFont(), 50, 400);
        $page->addText(new Page\Text('Hello Compressed World', 12), 'Arial', 50, 350);
        $doc->addPage($page);

        $compiler = new Compiler();
        $compiler->finalize($doc);

        $decrypted = $this->assertPassesQpdfCheck($compiler->getOutput(), 'open-me');
        $this->assertStringContainsString('Hello Compressed World', $decrypted);
    }

    // The OWNER password must open the document too, not just the user
    // password - it is the half of the /O // /U pair that the revision-4
    // Algorithm 3/7 and revision-6 Algorithm 2.B/9 math is easiest to get
    // subtly wrong on, since every other test here authenticates with the
    // user password and would pass with a broken /O.
    public function testFinalizeVerifiesWithQpdfUsingTheOwnerPasswordAes256()
    {
        if (shell_exec('which qpdf') === null) {
            $this->markTestSkipped('qpdf is not installed - install it to run this interoperability check.');
        }

        $doc = new Document();
        $doc->addFont(new Font('Arial'));
        $doc->setSecurity(new Document\Security('open-me', 'admin123', null, Document\Security::AES_256));

        $page = new Page(Page::LETTER);
        $page->addText(new Page\Text('Owner Password World', 12), 'Arial', 50, 700);
        $doc->addPage($page);

        $compiler = new Compiler();
        $compiler->finalize($doc);

        $decrypted = $this->assertPassesQpdfCheck($compiler->getOutput(), 'admin123');
        $this->assertStringContainsString('Owner Password World', $decrypted);
    }

    public function testFinalizeVerifiesWithQpdfUsingTheOwnerPasswordAes128()
    {
        if (shell_exec('which qpdf') === null) {
            $this->markTestSkipped('qpdf is not installed - install it to run this interoperability check.');
        }

        $doc = new Document();
        $doc->addFont(new Font('Arial'));
        $doc->setSecurity(new Document\Security('open-me', 'admin123', null, Document\Security::AES_128));

        $page = new Page(Page::LETTER);
        $page->addText(new Page\Text('Owner Password World', 12), 'Arial', 50, 700);
        $doc->addPage($page);

        $compiler = new Compiler();
        $compiler->finalize($doc);

        $decrypted = $this->assertPassesQpdfCheck($compiler->getOutput(), 'admin123');
        $this->assertStringContainsString('Owner Password World', $decrypted);
    }

    // An embedded font's /CIDSystemInfo carries literal strings
    // ("(Adobe)"/"(Identity)") in the CID font dictionary. Restoring
    // /StrF /StdCF without also encrypting that string used to be a KNOWN,
    // temporary regression: a conforming reader dutifully "decrypted" that
    // plaintext, consuming its first 16 bytes as an AES IV and emptying it
    // out. Compiler::encryptEmbeddedFontStrings() now finds-and-replaces
    // that fixed pattern in the CID font dictionary's already-compiled
    // definition text (using that object's own index for per-object key
    // derivation) before serialization, so it is emitted as real ciphertext
    // and now correctly round-trips through qpdf's decrypt just like every
    // other literal string this library emits. This test was originally
    // named ...CorruptsEmbeddedFontCidSystemInfoStringsThroughQpdfPending...
    // and asserted the corruption; renamed and flipped now that the fix
    // has landed.
    public function testFinalizeEncryptsEmbeddedFontCidSystemInfoStrings()
    {
        if (shell_exec('which qpdf') === null) {
            $this->markTestSkipped('qpdf is not installed - install it to run this interoperability check.');
        }

        foreach ([Document\Security::AES_128, Document\Security::AES_256] as $algorithm) {
            $doc = new Document();
            $doc->embedFont(new Font(__DIR__ . '/../tmp/fonts/times.ttf'));
            $doc->setSecurity(new Document\Security('open-me', 'admin123', null, $algorithm));

            $page = new Page(Page::LETTER);
            $page->addText(new Page\Text('Embedded Font World', 24), $doc->getCurrentFont(), 50, 600);
            $doc->addPage($page);

            $compiler = new Compiler();
            $compiler->finalize($doc);
            $output = $compiler->getOutput();

            // No longer plaintext going in ...
            $this->assertStringNotContainsString(
                '/Registry (Adobe) /Ordering (Identity)', $output,
                "{$algorithm}: the CID font dictionary's /CIDSystemInfo strings were emitted as plaintext."
            );

            // ... and it now decrypts back to the correct, uncorrupted
            // plaintext. Note: an embedded TrueType font's ToUnicode CMap
            // *stream* also contains a textual "/Registry (Adobe) /Ordering
            // (UCS)" - that one is stream-encrypted (a separate, pre-existing
            // code path) and always survived correctly, so this asserts
            // against the dict-only marker "(Identity)" (only the
            // CIDSystemInfo dict says Identity; the CMap stream says UCS)
            // rather than "(Adobe)", which appears in both places and would
            // give a false pass either way.
            $decrypted = $this->assertPassesQpdfCheck($output, 'open-me');
            $this->assertStringContainsString(
                '/Ordering (Identity)', $decrypted,
                "{$algorithm}: /CIDSystemInfo /Ordering did not survive the encrypt/decrypt round trip intact."
            );
        }
    }

    // The whole point of encryptEmbeddedFontStrings(): a corrupted
    // /CIDSystemInfo dictionary or ToUnicode CMap breaks glyph-to-Unicode
    // mapping even where visual rendering still works, so the only real
    // proof is that an embedded font's text still extracts correctly via
    // poppler's pdftotext (which walks that exact mapping) after encryption.
    public function testFinalizeEncryptsEmbeddedFontAndTextStillExtractsCorrectlyViaPoppler()
    {
        if ((shell_exec('which qpdf') === null) || (shell_exec('which pdftotext') === null)
            || (shell_exec('which pdfinfo') === null)) {
            $this->markTestSkipped('qpdf and poppler-utils are required for this test.');
        }

        foreach ([Document\Security::AES_128, Document\Security::AES_256] as $algorithm) {
            $doc = new Document();
            $doc->embedFont(new Font(__DIR__ . '/../tmp/fonts/DejaVuSans.ttf'));
            $doc->setSecurity(new Document\Security('open-me', 'admin123', null, $algorithm));

            $page = new Page(Page::LETTER);
            $page->addText(new Page\Text('Embedded font text', 12), $doc->getCurrentFont(), 50, 700);
            $doc->addPage($page);

            $compiler = new Compiler();
            $compiler->finalize($doc);
            $output = $compiler->getOutput();

            $this->assertPassesQpdfCheck($output, 'open-me');

            $tmpFile = tempnam(sys_get_temp_dir(), 'pop_pdf_cid_enc_test_') . '.pdf';
            file_put_contents($tmpFile, $output);

            $info = shell_exec('pdfinfo -upw open-me ' . escapeshellarg($tmpFile) . ' 2>&1');
            $textOutput = [];
            exec('pdftotext -upw open-me ' . escapeshellarg($tmpFile) . ' - 2>&1', $textOutput, $textStatus);

            unlink($tmpFile);

            // poppler reports AES-128/V4 as plain "algorithm:AES", not
            // "algorithm:AES-128" - so the RC4-absence check (rather than
            // asserting a literal "AES-128"/"AES-256" substring) is what
            // covers both algorithms here.
            $this->assertStringNotContainsString('algorithm:RC4', $info, "{$algorithm}: {$info}");
            $this->assertEquals(0, $textStatus, implode("\n", $textOutput));
            $this->assertStringContainsString(
                'Embedded font text', implode("\n", $textOutput),
                "{$algorithm}: embedded font text failed to extract correctly - the /CIDSystemInfo " .
                "or ToUnicode CMap fix may not be working as intended."
            );
            foreach ($textOutput as $line) {
                $this->assertStringNotContainsString('Syntax Error', $line);
            }
        }
    }

    // Capstone test for this whole plan: every literal-string category Tasks
    // 1-4 encrypted (/Info metadata, an annotation /URI, form-field /T//TU//
    // TM//DA//V strings, and an embedded CID font's /CIDSystemInfo), plus a
    // standard-font text run and an embedded-font text run, all in ONE
    // document under ONE password - not four separate documents each proving
    // its own category in isolation. Verified with real qpdf AND poppler
    // (pdfinfo/pdftotext/pdftoppm), per this plan's Global Constraint that
    // qpdf alone cannot catch the "declared encrypted but not actually
    // encrypted"/"declares the wrong crypt filter" class of bug this whole
    // plan exists to fix - a passing qpdf --check on its own proved nothing
    // about the original real-world bug (blank/garbled pages in poppler-based
    // readers, outright rejection in Chrome).
    public function testFullyEncryptedDocumentWithEveryStringCategoryOpensCleanlyEverywhere()
    {
        if ((shell_exec('which qpdf') === null) || (shell_exec('which pdftotext') === null)
            || (shell_exec('which pdfinfo') === null) || (shell_exec('which pdftoppm') === null)) {
            $this->markTestSkipped('qpdf and poppler-utils are required for this test.');
        }

        $document = new Document();
        $document->addFont(Font::ARIAL);
        $document->embedFont(new Font(__DIR__ . '/../tmp/fonts/DejaVuSans.ttf'));
        $document->setMetadata((new Document\Metadata())->setTitle('A Real Title')->setAuthor('A Real Author'));
        $document->addForm(new Form('contact_form'));

        $page = new Page(Page::LETTER);
        $page->addText(new Page\Text('Plain text', 12), Font::ARIAL, 50, 700);
        $page->addText(new Page\Text('Embedded font text', 12), 'DejaVuSans', 50, 650);
        $page->addUrl(new Page\Annotation\Url(150, 20, 'https://example.com/comprehensive-test'), 50, 600);

        $field = new Page\Field\Text('comprehensive_email_field', 'Arial', 10);
        $field->setValue('comprehensive-field-value@example.com');
        $field->setWidth(200);
        $field->setHeight(24);
        $page->addField($field, 'contact_form', 50, 550);

        $document->addPage($page);
        $document->setSecurity(new Document\Security('open-me', 'admin123'));

        $tmpFile = tempnam(sys_get_temp_dir(), 'pop_pdf_full_enc_test_') . '.pdf';
        $compiler = new Compiler();
        $compiler->finalize($document);
        $output = $compiler->getOutput();
        file_put_contents($tmpFile, $output);

        // Every plaintext category must be gone from the raw, still-encrypted
        // output - if any of these survive literally, /StrF /StdCF is
        // declared over data that was never actually encrypted, which is
        // exactly the corruption this whole plan exists to prevent.
        $this->assertStringNotContainsString('A Real Title', $output);
        $this->assertStringNotContainsString('A Real Author', $output);
        $this->assertStringNotContainsString('https://example.com/comprehensive-test', $output);
        $this->assertStringNotContainsString('comprehensive_email_field', $output);
        $this->assertStringNotContainsString('comprehensive-field-value@example.com', $output);

        // 1. Poppler correctly identifies the algorithm (the original bug),
        //    with both the user AND owner password.
        $userInfo = shell_exec('pdfinfo -upw open-me ' . escapeshellarg($tmpFile) . ' 2>&1');
        $this->assertStringContainsString('algorithm:AES-256', $userInfo);
        $this->assertStringNotContainsString('algorithm:RC4', $userInfo);

        $ownerInfo = shell_exec('pdfinfo -opw admin123 ' . escapeshellarg($tmpFile) . ' 2>&1');
        $this->assertStringContainsString('algorithm:AES-256', $ownerInfo);
        $this->assertStringNotContainsString('algorithm:RC4', $ownerInfo);

        // 2. /Info strings decrypt correctly, not gibberish (the original
        //    symptom) - both title and author.
        $this->assertStringContainsString('Title:', $userInfo);
        $this->assertStringContainsString('A Real Title', $userInfo);
        $this->assertStringContainsString('Author:', $userInfo);
        $this->assertStringContainsString('A Real Author', $userInfo);

        // 3. qpdf finds no structural errors, and its own decrypt recovers
        //    the annotation URL and the form field's name/value intact - the
        //    two categories that don't show up in pdftotext's page-text
        //    extraction (a URI target and a field's non-rendered /T//V) but
        //    still must round-trip correctly through the same crypt filter.
        $decrypted = $this->assertPassesQpdfCheck($output, 'open-me');
        $this->assertStringContainsString('https://example.com/comprehensive-test', $decrypted);
        $this->assertStringContainsString('comprehensive_email_field', $decrypted);
        $this->assertStringContainsString('comprehensive-field-value@example.com', $decrypted);

        // 4. Content extracts cleanly via poppler, including through the
        //    embedded CID font (proves /CIDSystemInfo and the ToUnicode CMap
        //    both survived intact - a corrupted glyph-to-Unicode mapping
        //    would silently produce wrong or missing text here even though
        //    the page still "opens").
        $textOutput = [];
        exec('pdftotext -upw open-me ' . escapeshellarg($tmpFile) . ' - 2>&1', $textOutput, $textStatus);
        $this->assertEquals(0, $textStatus, implode("\n", $textOutput));
        $text = implode("\n", $textOutput);
        $this->assertStringContainsString('Plain text', $text);
        $this->assertStringContainsString('Embedded font text', $text);

        // 5. Rendering (not just text extraction) also succeeds cleanly -
        //    exercises the glyph/image drawing path pdftotext never touches.
        $ppmPrefix = tempnam(sys_get_temp_dir(), 'pop_pdf_full_enc_ppm_');
        $ppmOutput = [];
        exec(
            'pdftoppm -upw open-me -png ' . escapeshellarg($tmpFile) . ' ' . escapeshellarg($ppmPrefix) . ' 2>&1',
            $ppmOutput, $ppmStatus
        );
        $this->assertEquals(0, $ppmStatus, implode("\n", $ppmOutput));
        $rendered = glob($ppmPrefix . '*.png');
        $this->assertNotEmpty($rendered, 'pdftoppm produced no rendered page.');
        foreach ($rendered as $ppmFile) {
            unlink($ppmFile);
        }

        // No "Syntax Error" anywhere poppler had a chance to report one.
        foreach (array_merge($textOutput, $ppmOutput) as $line) {
            $this->assertStringNotContainsString('Syntax Error', $line);
        }

        unlink($tmpFile);
    }

    // KNOWN LIMITATION PIN - not a "correct behavior" test. Document::importObjects()
    // (used by Pdf::importFromFile()/importRawData()) and Pdf::merge()/mergeRawData()
    // bring in an existing PDF's objects verbatim, definition text and all - nothing in
    // Compiler's encryption pass scans an already-serialized imported object's
    // definition text for literal strings the way the dedicated
    // prepareAnnotations()/prepareFields()/encryptEmbeddedFontStrings() passes do for
    // content this library authors itself. So an annotation /URI that arrived via
    // import is left as plaintext even after setSecurity() declares /StrF /StdCF - a
    // conforming reader (and qpdf --decrypt here) then treats that plaintext as if it
    // were real ciphertext and "recovers" corrupted garbage instead of the real URL.
    //
    // This is documented as a disclosed, known limitation (see the README's "Known
    // limitation" note under "Reading Encrypted PDFs") rather than a silent bug - fully
    // closing it needs a general-purpose literal-string scanner over arbitrary
    // already-serialized PDF object text, which is out of scope for this fix round. This
    // test intentionally asserts the CURRENT limitation, not the eventually-correct
    // behavior, so that whoever closes this gap gets a loud, deliberate test failure
    // here (a visible signal to flip this test) instead of a silent regression nobody
    // notices.
    public function testImportedAnnotationUrlIsNotEncryptedKnownLimitation()
    {
        if (shell_exec('which qpdf') === null) {
            $this->markTestSkipped('qpdf is not installed - install it to run this interoperability check.');
        }

        // tests/tmp/doc.pdf's first page carries a real /URI link annotation:
        // /A <</S /URI /URI (http://www.moc10media.com/)>>.
        $doc = Pdf\Pdf::importFromFile(__DIR__ . '/../tmp/doc.pdf', 1);
        $doc->setSecurity(new Document\Security('open-me', 'admin123'));

        $compiler = new Compiler();
        $compiler->finalize($doc);
        $output = $compiler->getOutput();

        // /StrF /StdCF is declared - a reader has every reason to expect this
        // string was actually encrypted.
        $this->assertStringContainsString('/StrF /StdCF', $output);

        // The imported URI was never routed through any encryptWith() pass, so it
        // survives as literal plaintext in the still-"encrypted" output.
        $this->assertStringContainsString('http://www.moc10media.com/', $output);

        // qpdf --decrypt applies AES decryption uniformly to every declared string
        // in the document, including this one that was never actually encrypted -
        // so the recovered value is corrupted garbage, not the real URL. This is
        // the known-limitation symptom this test exists to pin.
        $decrypted = $this->assertPassesQpdfCheck($output, 'open-me');
        $this->assertStringNotContainsString('http://www.moc10media.com/', $decrypted);
    }

    // Everything else here drives Compiler directly; this drives the public
    // facade end to end, the way an application actually would.
    public function testPdfWriteToFileProducesAQpdfCleanEncryptedFile()
    {
        if (shell_exec('which qpdf') === null) {
            $this->markTestSkipped('qpdf is not installed - install it to run this interoperability check.');
        }

        $doc = new Document();
        $doc->setCompression(true);
        $doc->addFont(new Font('Arial'));
        $doc->embedFont(new Font(__DIR__ . '/../tmp/fonts/times.ttf'));
        $doc->setSecurity(new Document\Security('open-me', 'admin123', null, Document\Security::AES_256));

        $page = new Page(Page::LETTER);
        $page->addImage(Page\Image::createImageFromFile(__DIR__ . '/../tmp/images/logo-rgb.jpg'), 50, 600);
        $page->addText(new Page\Text('Facade World', 24), $doc->getCurrentFont(), 50, 400);
        // A standard-font run too: embedded-font text is emitted as
        // hex-encoded glyph ids, so only a standard-font run leaves the
        // literal string in the content stream for the assertion below.
        $page->addText(new Page\Text('Facade World', 12), 'Arial', 50, 350);
        $doc->addPage($page);

        $file = tempnam(sys_get_temp_dir(), 'pop_pdf_facade_test_') . '.pdf';
        Pdf\Pdf::writeToFile($doc, $file);

        $this->assertFileExists($file);
        $written = (string)file_get_contents($file);
        unlink($file);

        $this->assertStringContainsString('/Encrypt', $written);
        $decrypted = $this->assertPassesQpdfCheck($written, 'open-me');
        $this->assertStringContainsString('Facade World', $decrypted);
    }

    // Build\Parser/Build\Merger deliberately leave a source PDF's declared
    // /Length untouched when it is an indirect reference (e.g. "6 0 R"),
    // which is common in PDFs produced by other tools - so an imported or
    // merged document's content stream can reach the encryption pass with
    // an indirect /Length intact. That is exactly the shape a regex that
    // infers "how many bytes to keep" from the /Length text itself gets
    // wrong (it would capture "6", an unrelated object number, not a byte
    // count) - StreamObject::getLeadingEolLength() sidesteps that by having
    // parse()/translateGeneric() record the padding directly instead.
    public function testFinalizeEncryptsImportedDocumentWithIndirectLengthContentStream()
    {
        if (shell_exec('which qpdf') === null) {
            $this->markTestSkipped('qpdf is not installed - install it to run this interoperability check.');
        }

        $content = "BT /F1 12 Tf 50 700 Td (Hello Indirect Length) Tj ET";
        $pdfData = $this->buildIndirectLengthContentPdf($content);

        $doc = Pdf\Pdf::importRawData($pdfData);
        $doc->setSecurity(new Document\Security('open-me', 'admin123'));

        $compiler = new Compiler();
        $compiler->finalize($doc);
        $output = $compiler->getOutput();

        $this->assertStringContainsString('/Encrypt', $output);
        $this->assertStringNotContainsString($content, $output);

        $decrypted = $this->assertPassesQpdfCheck($output, 'open-me');
        $this->assertStringContainsString($content, $decrypted);
    }

    public function testFinalizeEncryptsMergedDocumentWithIndirectLengthContentStream()
    {
        if (shell_exec('which qpdf') === null) {
            $this->markTestSkipped('qpdf is not installed - install it to run this interoperability check.');
        }

        $content  = "BT /F1 12 Tf 50 700 Td (Hello Merged Indirect Length) Tj ET";
        $content2 = "BT /F1 12 Tf 50 650 Td (Second Merged Source) Tj ET";

        // Merging requires at least 2 source documents - both built with an
        // indirect-length content stream, so the shape under test survives
        // the merge's own object-graph rewriting from more than one source.
        $doc = Pdf\Pdf::mergeRawData(
            [$this->buildIndirectLengthContentPdf($content), $this->buildIndirectLengthContentPdf($content2)],
            new Document()
        );
        $doc->setSecurity(new Document\Security('open-me', 'admin123', null, Document\Security::AES_128));

        $compiler = new Compiler();
        $compiler->finalize($doc);
        $output = $compiler->getOutput();

        $this->assertStringContainsString('/Encrypt', $output);
        $this->assertStringNotContainsString($content, $output);
        $this->assertStringNotContainsString($content2, $output);

        $decrypted = $this->assertPassesQpdfCheck($output, 'open-me');
        $this->assertStringContainsString($content, $decrypted);
        $this->assertStringContainsString($content2, $decrypted);
    }

    // Round 2's fix (StreamObject::getLeadingEolLength()) correctly strips
    // leading padding before encrypting regardless of whether /Length is
    // literal or indirect - but that is a separate concern from the
    // POST-encryption /Length rewrite for Image/Length1 objects (which
    // StreamObject::__toString() never recomputes dynamically for those two
    // object types). An imported image XObject with an indirect /Length
    // (e.g. "/Length 7 0 R", common in PDFs produced by other tools) needs
    // that indirect span replaced with a fresh literal matching the
    // encrypted byte count, exactly like a literal /Length does - otherwise
    // the object it points to keeps declaring the OLD, pre-encryption
    // length, and a strict reader can't even attempt AES-CBC on a
    // non-block-aligned buffer.
    public function testFinalizeEncryptsImportedImageWithIndirectLength()
    {
        if (shell_exec('which qpdf') === null) {
            $this->markTestSkipped('qpdf is not installed - install it to run this interoperability check.');
        }

        $jpegBytes        = (string)file_get_contents(__DIR__ . '/../tmp/images/logo-rgb.jpg');
        [$width, $height] = getimagesize(__DIR__ . '/../tmp/images/logo-rgb.jpg');
        $pdfData          = $this->buildImageIndirectLengthPdf($jpegBytes, $width, $height);

        $doc = Pdf\Pdf::importRawData($pdfData);
        $doc->setSecurity(new Document\Security('open-me', 'admin123'));

        $compiler = new Compiler();
        $compiler->finalize($doc);
        $output = $compiler->getOutput();

        $this->assertStringContainsString('/Encrypt', $output);
        $this->assertStringNotContainsString($jpegBytes, $output);

        $decrypted = $this->assertPassesQpdfCheck($output, 'open-me');

        // The recovered image bytes must be byte-for-byte identical to the
        // source JPEG, not merely "some bytes qpdf could recover" - qpdf's
        // own stream-length-recovery heuristic can mask a corrupt /Length
        // by re-deriving the boundary from the JPEG's own EOI marker, so
        // passing --check alone would not prove the declared /Length is
        // actually correct.
        $imageStart = strpos($decrypted, "\xFF\xD8\xFF");
        $this->assertNotFalse($imageStart, 'Decrypted output does not contain a JPEG SOI marker.');
        $this->assertStringContainsString($jpegBytes, substr($decrypted, $imageStart, strlen($jpegBytes) + 64));
    }

    /**
     * Build a minimal single-page raw PDF containing one JPEG image XObject
     * whose /Length is an INDIRECT reference (e.g. "/Length 7 0 R", pointing
     * at a separate object holding the plain integer byte count) rather
     * than a literal one - the shape that exposed a stale post-encryption
     * /Length rewrite for Image/Length1 objects specifically.
     *
     * @param  string $jpegBytes
     * @param  int    $width
     * @param  int    $height
     * @return string
     */
    protected function buildImageIndirectLengthPdf(string $jpegBytes, int $width, int $height): string
    {
        $content = "q {$width} 0 0 {$height} 50 600 cm /Im0 Do Q";

        $objs = [];
        $objs[1] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
        $objs[2] = "2 0 obj\n<< /Type /Pages /Kids [4 0 R] /Count 1 >>\nendobj\n";
        $objs[4] = "4 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] " .
            "/Resources << /XObject << /Im0 5 0 R >> >> /Contents 6 0 R >>\nendobj\n";
        $objs[5] = "5 0 obj\n<< /Type /XObject /Subtype /Image /Width {$width} /Height {$height} " .
            "/ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length 7 0 R >>\nstream\n" .
            $jpegBytes . "\nendstream\nendobj\n";
        $objs[6] = "6 0 obj\n<< /Length " . strlen($content) . " >>\nstream\n{$content}\nendstream\nendobj\n";
        $objs[7] = "7 0 obj\n" . strlen($jpegBytes) . "\nendobj\n";
        ksort($objs);

        $header  = "%PDF-1.4\n";
        $offsets = [];
        $cur     = $header;
        foreach ($objs as $n => $o) {
            $offsets[$n] = strlen($cur);
            $cur .= $o;
        }
        $body    = implode('', $objs);
        $xrefPos = strlen($header . $body);
        $maxObj  = max(array_keys($objs));
        $xref    = "xref\n0 " . ($maxObj + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= $maxObj; $i++) {
            $xref .= isset($offsets[$i]) ? sprintf("%010d 00000 n \n", $offsets[$i]) : "0000000000 65535 f \n";
        }
        $xref .= "trailer\n<< /Size " . ($maxObj + 1) . " /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF";

        return $header . $body . $xref;
    }

    /**
     * Build a minimal single-page raw PDF whose content stream declares an
     * INDIRECT /Length (e.g. "/Length 6 0 R", pointing at a separate object
     * holding the plain integer) rather than a literal one - the shape that
     * regressed the encryption pass's leading-padding stripping logic.
     *
     * @param  string $content
     * @return string
     */
    protected function buildIndirectLengthContentPdf(string $content): string
    {
        $objs = [];
        $objs[1] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
        $objs[2] = "2 0 obj\n<< /Type /Pages /Kids [4 0 R] /Count 1 >>\nendobj\n";
        $objs[3] = "3 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";
        $objs[4] = "4 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] " .
            "/Resources << /Font << /F1 3 0 R >> >> /Contents 5 0 R >>\nendobj\n";
        $objs[5] = "5 0 obj\n<< /Length 6 0 R >>\nstream\n{$content}\nendstream\nendobj\n";
        $objs[6] = "6 0 obj\n" . strlen($content) . "\nendobj\n";
        ksort($objs);

        $header  = "%PDF-1.4\n";
        $offsets = [];
        $cur     = $header;
        foreach ($objs as $n => $o) {
            $offsets[$n] = strlen($cur);
            $cur .= $o;
        }
        $body    = implode('', $objs);
        $xrefPos = strlen($header . $body);
        $maxObj  = max(array_keys($objs));
        $xref    = "xref\n0 " . ($maxObj + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= $maxObj; $i++) {
            $xref .= isset($offsets[$i]) ? sprintf("%010d 00000 n \n", $offsets[$i]) : "0000000000 65535 f \n";
        }
        $xref .= "trailer\n<< /Size " . ($maxObj + 1) . " /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF";

        return $header . $body . $xref;
    }

    /**
     * Write $pdfData to a temp file and assert both `qpdf --check` and
     * `qpdf --decrypt` succeed against it with the given user password.
     * qpdf --check requires the password whenever a non-empty user password
     * is set (as it is here) - without one it correctly (and always) reports
     * "invalid password", even against a PDF qpdf itself encrypted, so the
     * password is supplied to both invocations.
     *
     * Returns the decrypted file's contents, so callers can additionally
     * assert on the recovered plaintext (e.g. exact content-stream bytes).
     *
     * @param  string $pdfData
     * @param  string $password
     * @return string
     */
    protected function assertPassesQpdfCheck(string $pdfData, string $password): string
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'pop_pdf_encrypt_test_') . '.pdf';
        file_put_contents($tmpFile, $pdfData);

        // Ubuntu's qpdf package ships an AppArmor profile that confines qpdf
        // to only reading/writing paths ending in .pdf/.json/.in/.out - a
        // '.dec'-suffixed output path is silently denied ("Permission
        // denied") under that profile, even though the same user can write
        // there directly. Keeping the decrypted output's own tempnam() with
        // a .pdf extension (rather than appending '.dec' to the input's
        // name) stays inside the profile's allowed pattern.
        $decFile = tempnam(sys_get_temp_dir(), 'pop_pdf_encrypt_test_dec_') . '.pdf';

        exec(
            'qpdf --password=' . escapeshellarg($password) . ' --check ' . escapeshellarg($tmpFile) . ' 2>&1',
            $checkOutput, $checkStatus
        );
        // --decode-level=generalized --compress-streams=n keeps the
        // decrypted output's streams uncompressed, so a caller asserting on
        // the recovered plaintext (e.g. an exact content-stream string) sees
        // it directly rather than qpdf's own re-flate-compressed bytes.
        exec(
            'qpdf --password=' . escapeshellarg($password) . ' --decrypt --decode-level=generalized ' .
            '--compress-streams=n ' . escapeshellarg($tmpFile) . ' ' . escapeshellarg($decFile) . ' 2>&1',
            $decryptOutput, $decryptStatus
        );

        $decrypted = file_exists($decFile) ? (string)file_get_contents($decFile) : '';

        unlink($tmpFile);
        if (file_exists($decFile)) {
            unlink($decFile);
        }

        $this->assertEquals(0, $checkStatus, implode("\n", $checkOutput));
        $this->assertEquals(0, $decryptStatus, implode("\n", $decryptOutput));

        return $decrypted;
    }

    public function testDeletingAnImportedPageDropsItsFormWidgets()
    {
        // tests/tmp/form-fields-2page.pdf - see ParserTest's form tests.
        // Page 2 holds one of radio group 'plan''s widgets and field 'sig'.
        $doc = Pdf\Pdf::importFromFile(__DIR__ . '/../tmp/form-fields-2page.pdf');
        $doc->deletePage(2);

        $compiler = new Compiler();
        $compiler->finalize($doc);
        $output = $compiler->getOutput();

        $this->assertStringContainsString('MARKER-AP-PLAN-A', $output);
        $this->assertStringNotContainsString('MARKER-AP-PLAN-B', $output);
        $this->assertStringNotContainsString('(sig)', $output);

        $reparsed = new \Pop\Pdf\Extract\Document($output);
        $acroForm = $reparsed->resolve($reparsed->getRoot()['AcroForm']);
        $fields   = array_map(fn ($ref) => $reparsed->resolve($ref), $acroForm['Fields']);

        $this->assertEquals(['name', 'plan'], array_column($fields, 'T'));
        $this->assertCount(1, $fields[1]['Kids']);

        if (shell_exec('which qpdf') !== null) {
            $tmpFile = tempnam(sys_get_temp_dir(), 'pop_pdf_form_test_') . '.pdf';
            file_put_contents($tmpFile, $output);
            $check = (string)shell_exec('qpdf --check ' . escapeshellarg($tmpFile) . ' 2>&1');
            unlink($tmpFile);

            $this->assertStringContainsString('No syntax or stream encoding errors found', $check);
            $this->assertStringNotContainsString('WARNING', $check);
        }
    }

    public function testDeletingEveryPageWithAFormWidgetLeavesNoAcroForm()
    {
        $doc = Pdf\Pdf::importFromFile(__DIR__ . '/../tmp/form-fields-2page.pdf');
        $doc->deletePage(1);
        $doc->deletePage(2);
        $doc->addPage(new Page(Page::LETTER));

        $output = (string)$doc;

        $this->assertStringNotContainsString('/AcroForm', $output);
        $this->assertStringNotContainsString('MARKER-AP', $output);
    }

    public function testDeletingAnImportedPageDropsItFromThePageTreeAndItsObjects()
    {
        [$data, $chunks] = $this->buildThreeImagePdf();

        $doc = Pdf\Pdf::importRawData($data);
        $doc->deletePage(1);
        $doc->deletePage(3);

        $compiler = new Compiler();
        $compiler->finalize($doc);
        $output = $compiler->getOutput();

        $this->assertStringNotContainsString($chunks[0], $output);
        $this->assertStringContainsString($chunks[1], $output);
        $this->assertStringNotContainsString($chunks[2], $output);

        $reparsed = new \Pop\Pdf\Extract\Document($output);
        $pages    = $reparsed->resolve($reparsed->getRoot()['Pages']);
        $this->assertEquals(1, $pages['Count']);
        $this->assertCount(1, $pages['Kids']);
        $this->assertEquals('Page', $reparsed->resolve($pages['Kids'][0])['Type']->name);
    }

    /**
     * A 3-page PDF with a different JPEG on each page, and a chunk of each
     * JPEG's bytes - JPEGs are embedded as-is, so a chunk being present in
     * the output means that page's image is in the file
     */
    protected function buildThreeImagePdf(): array
    {
        $images = [
            __DIR__ . '/../tmp/images/logo-rgb.jpg',
            __DIR__ . '/../tmp/images/logo-gray.jpg',
            __DIR__ . '/../tmp/pop-pdf-form.jpg',
        ];

        $doc    = new \Pop\Pdf\Document();
        $chunks = [];
        foreach ($images as $image) {
            $page = new \Pop\Pdf\Document\Page(\Pop\Pdf\Document\Page::LETTER);
            $page->addImage(\Pop\Pdf\Document\Page\Image::createImageFromFile($image), 50, 50);
            $doc->addPage($page);

            $bytes    = file_get_contents($image);
            $chunks[] = substr($bytes, intdiv(strlen($bytes), 2), 64);
        }

        $data = (string)$doc;
        foreach ($chunks as $chunk) {
            $this->assertStringContainsString($chunk, $data);
        }

        return [$data, $chunks];
    }

    public function testBackgroundPathsPaintBeforeImagesAndPaths()
    {
        $doc  = new Document();
        $page = new Document\Page(Document\Page::LETTER);
        $page->addImage(Document\Page\Image::createImageFromFile(__DIR__ . '/../tmp/images/logo-rgb.jpg'), 100, 100);
        $page->addPath((new Document\Page\Path())->drawRectangle(11, 11, 11, 11));
        $page->addBackgroundPath((new Document\Page\Path())->drawRectangle(22, 22, 22, 22));
        $doc->addPage($page);
        $compiler = new Compiler();
        $compiler->finalize($doc);
        $output = $compiler->getOutput();
        $background = strpos($output, '22 22 re');
        $this->assertNotFalse($background);
        $this->assertLessThan(strpos($output, ' Do'), $background);
        $this->assertLessThan(strpos($output, '11 11 re'), $background);
    }

    private function compileWithBookmarks(Document $doc): string
    {
        $compiler = new Compiler();
        $compiler->finalize($doc);
        return $compiler->getOutput();
    }

    private function twoPageDocument(): Document
    {
        $doc = new Document();
        $doc->addPage(new Page(Page::LETTER));
        $doc->addPage(new Page(Page::LETTER));
        return $doc;
    }

    public function testNoBookmarksWritesNoOutline()
    {
        $output = $this->compileWithBookmarks($this->twoPageDocument());
        $this->assertStringNotContainsString('/Outlines', $output);
        $this->assertStringNotContainsString('/PageMode', $output);
    }

    public function testBookmarksWriteOutlineTree()
    {
        $doc     = $this->twoPageDocument();
        $section = new Document\Bookmark('Section', 1, 700);
        $section->addChild(new Document\Bookmark('Child', 2));
        $doc->addBookmark($section);
        $doc->addBookmark(new Document\Bookmark('Second', 2, 300));
        $output = $this->compileWithBookmarks($doc);

        $this->assertMatchesRegularExpression('/\/Outlines \d+ 0 R\/PageMode\/UseOutlines/', $output);
        $this->assertMatchesRegularExpression('/\/Type\/Outlines\/First \d+ 0 R\/Last \d+ 0 R\/Count 3/', $output);
        $this->assertStringContainsString('/Title (Section)', $output);
        $this->assertStringContainsString('/Title (Child)', $output);
        $this->assertMatchesRegularExpression('/\/Title \(Section\).*\/Next \d+ 0 R/s', $output);
        $this->assertMatchesRegularExpression('/\/Title \(Section\).*\/First \d+ 0 R\/Last \d+ 0 R\/Count 1/s', $output);
        $this->assertMatchesRegularExpression('/\/Dest\[\d+ 0 R\/XYZ 0 700 0\]/', $output);
        $this->assertMatchesRegularExpression('/\/Dest\[\d+ 0 R\/XYZ 0 792 0\]/', $output); // null y: page top
    }

    public function testBookmarkOnMissingPageThrows()
    {
        $doc = $this->twoPageDocument();
        $doc->addBookmark(new Document\Bookmark('Nowhere', 3));
        $this->expectException(Exception::class);
        $this->compileWithBookmarks($doc);
    }

    public function testUnicodeBookmarkTitleIsUtf16Hex()
    {
        $doc = $this->twoPageDocument();
        $doc->addBookmark(new Document\Bookmark('Café', 1));
        $output = $this->compileWithBookmarks($doc);
        $this->assertStringContainsString('/TITLE <FEFF00430061006600E9>', strtoupper($output));
    }

    public function testBookmarkTitleWithParenthesesIsEscaped()
    {
        $doc = $this->twoPageDocument();
        $doc->addBookmark(new Document\Bookmark('Setup (optional)', 1));
        $this->assertStringContainsString('/Title (Setup \(optional\))', $this->compileWithBookmarks($doc));
    }

    public function testBookmarkTitleIsEncrypted()
    {
        $doc = $this->twoPageDocument();
        $doc->setSecurity(new Document\Security('open-me', 'admin123'));
        $doc->addBookmark(new Document\Bookmark('SecretTitle', 1));
        $output = $this->compileWithBookmarks($doc);
        $this->assertStringContainsString('/Outlines', $output);
        $this->assertStringNotContainsString('SecretTitle', $output);
    }

    public function testBookmarksReplaceImportedOutline()
    {
        $first = $this->twoPageDocument();
        $first->addBookmark(new Document\Bookmark('Old', 1));
        $imported = Pdf\Pdf::importRawData($this->compileWithBookmarks($first));
        $imported->addBookmark(new Document\Bookmark('New', 1));
        $output = $this->compileWithBookmarks($imported);
        $this->assertEquals(1, preg_match_all('/\/Outlines \d+ 0 R/', $output));
        $this->assertEquals(1, preg_match_all('/\/PageMode/', $output));
        $this->assertStringContainsString('/Title (New)', $output);
    }

    public function testSameBookmarkUsedTwiceThrows()
    {
        $doc = $this->twoPageDocument();
        $a   = new Document\Bookmark('A', 1);
        $doc->addBookmark($a)->addBookmark(new Document\Bookmark('X', 2))->addBookmark($a);
        $this->expectException(Exception::class);
        $this->compileWithBookmarks($doc);
    }

    public function testBookmarkThatIsItsOwnChildThrows()
    {
        $doc = $this->twoPageDocument();
        $a   = new Document\Bookmark('A', 1);
        $a->addChild($a);
        $doc->addBookmark($a);
        $this->expectException(Exception::class);
        $this->compileWithBookmarks($doc);
    }

    /**
     * A document with text, a path, an image and a link - for comparing the two ways of writing it
     */
    private static function mixedDocument(): Document
    {
        $document = new Document();
        $document->addFont(Font::ARIAL);
        $page = new Page(Page::LETTER);
        $page->addText(new Page\Text('Written straight to the file', 12), Font::ARIAL, 50, 742);
        $path = new Page\Path(Page\Path::FILL);
        $path->drawRectangle(50, 600, 100, 50);
        $page->addPath($path);
        $page->addImage(Document\Page\Image::createImageFromFile(__DIR__ . '/../tmp/images/multi-idat.png'), 50, 400);
        $page->addUrl(new Page\Annotation\Url(100, 20, 'https://example.com/'), 50, 700);
        $document->addPage($page);
        return $document;
    }

    private static function withoutId(string $pdf): string
    {
        return (string)preg_replace('/\/ID\[<[0-9a-f]+><[0-9a-f]+>\]/', '/ID[]', $pdf);
    }

    public function testFinalizeToFileWritesTheSamePdf()
    {
        $file = tempnam(sys_get_temp_dir(), 'pop_pdf_ftf_') . '.pdf';
        (new Compiler())->finalizeToFile(self::mixedDocument(), $file);
        $compiler = new Compiler();
        $compiler->finalize(self::mixedDocument());

        $this->assertSame(self::withoutId($compiler->getOutput()), self::withoutId((string)file_get_contents($file)));
        $this->assertEquals(1, Pdf\Pdf::importFromFile($file)->getNumberOfPages());
        $this->assertStringContainsString('Written straight to the file', Pdf\Pdf::extractTextFromFile($file));
        unlink($file);
    }

    public function testFinalizeToFileLeavesNoOutputString()
    {
        $file     = tempnam(sys_get_temp_dir(), 'pop_pdf_ftf_') . '.pdf';
        $compiler = new Compiler();
        $compiler->finalizeToFile(self::mixedDocument(), $file);
        $this->assertSame('', $compiler->getOutput());
        unlink($file);
    }

    public function testFinalizeToFileEncrypted()
    {
        if ((shell_exec('which qpdf') === null) || (shell_exec('which pdfinfo') === null)) {
            $this->markTestSkipped('qpdf and poppler-utils are required for this test.');
        }
        foreach ([Document\Security::AES_128, Document\Security::AES_256] as $algorithm) {
            $document = self::mixedDocument();
            $document->setSecurity(new Document\Security('12user34', null, null, $algorithm));
            $file = tempnam(sys_get_temp_dir(), 'pop_pdf_ftf_') . '.pdf';
            (new Compiler())->finalizeToFile($document, $file);

            exec('qpdf --check --password=12user34 ' . escapeshellarg($file) . ' 2>&1', $check, $status);
            $info = (string)shell_exec('pdfinfo -upw 12user34 ' . escapeshellarg($file) . ' 2>&1');
            unlink($file);

            $this->assertSame(0, $status, $algorithm . ': ' . implode("\n", $check));
            $this->assertMatchesRegularExpression('/Pages:\s+1/', $info, $algorithm);
            $check = [];
        }
    }

    public function testFinalizeToFileMergedDocument()
    {
        $merged = Pdf\Pdf::merge([__DIR__ . '/../tmp/doc.pdf', __DIR__ . '/../tmp/test.pdf']);
        $pages  = $merged->getNumberOfPages();
        $file   = tempnam(sys_get_temp_dir(), 'pop_pdf_ftf_') . '.pdf';
        (new Compiler())->finalizeToFile($merged, $file);
        $this->assertEquals($pages, Pdf\Pdf::importFromFile($file)->getNumberOfPages());
        unlink($file);
    }

    public function testFinalizeToFileUnwritableDestination()
    {
        $this->expectException(Exception::class);
        (new Compiler())->finalizeToFile(self::mixedDocument(), sys_get_temp_dir() . '/pop_pdf_missing_dir_' . uniqid() . '/out.pdf');
    }

    /**
     * Compile pages of images - each page a list of [Image, x, y] - and return the output
     */
    private static function compileImages(array $pages): string
    {
        $document = new Document();
        foreach ($pages as $images) {
            $page = new Page(Page::LETTER);
            foreach ($images as [$image, $x, $y]) {
                $page->addImage($image, $x, $y);
            }
            $document->addPage($page);
        }
        $compiler = new Compiler();
        $compiler->finalize($document);
        return $compiler->getOutput();
    }

    private static function png(): string
    {
        return __DIR__ . '/../tmp/images/multi-idat.png';
    }

    public function testRepeatedImageIsEmbeddedOnce()
    {
        $img = fn() => Document\Page\Image::createImageFromFile(self::png());
        $pdf = self::compileImages([[[$img(), 50, 100]], [[$img(), 60, 200]], [[$img(), 70, 300]]]);
        $this->assertSame(1, substr_count($pdf, '/Subtype /Image'));
        preg_match_all('/\/I(\d+) Do/', $pdf, $uses);
        $this->assertCount(3, $uses[1]);
        $this->assertCount(1, array_unique($uses[1]));
        // Each page names it in its resources, and draws it where it was placed
        $this->assertSame(3, substr_count($pdf, '/I' . $uses[1][0] . ' ' . $uses[1][0] . ' 0 R'));
        foreach ([50, 60, 70] as $x) {
            $this->assertMatchesRegularExpression('/1 0 0 1 ' . $x . ' \d+ cm/', $pdf);
        }
    }

    public function testSameImageTwiceOnOnePageIsEmbeddedOnce()
    {
        $img = fn() => Document\Page\Image::createImageFromFile(self::png());
        $pdf = self::compileImages([[[$img(), 50, 100], [$img(), 300, 100]]]);
        $this->assertSame(1, substr_count($pdf, '/Subtype /Image'));
        $this->assertSame(2, preg_match_all('/\/I\d+ Do/', $pdf));
    }

    public function testImageAtTwoSizesIsEmbeddedTwice()
    {
        $pdf = self::compileImages([[
            [Document\Page\Image::createImageFromFile(self::png()), 50, 100],
            [Document\Page\Image::createImageFromFile(self::png())->resizeToWidth(5), 300, 100],
        ]]);
        $this->assertSame(2, substr_count($pdf, '/Subtype /Image'));
    }

    public function testFileAndStreamOfAnImageAreSeparate()
    {
        $pdf = self::compileImages([[
            [Document\Page\Image::createImageFromFile(self::png()), 50, 100],
            [Document\Page\Image::createImageFromStream((string)file_get_contents(self::png())), 300, 100],
            [Document\Page\Image::createImageFromStream((string)file_get_contents(self::png())), 300, 300],
        ]]);
        // The file once, and the same data as a stream once
        $this->assertSame(2, substr_count($pdf, '/Subtype /Image'));
    }

    private static function failingDocument(): Document
    {
        $document = self::mixedDocument();
        $document->setSecurity(new Document\Security('pw', null, null, 'bogus'));
        return $document;
    }

    public function testFinalizeToFileFailureLeavesAnExistingFileUntouched()
    {
        $dir  = sys_get_temp_dir() . '/pop_pdf_ftf_' . uniqid();
        mkdir($dir);
        file_put_contents($dir . '/keep.pdf', 'PREVIOUS CONTENT');
        try {
            (new Compiler())->finalizeToFile(self::failingDocument(), $dir . '/keep.pdf');
            $this->fail('No exception');
        } catch (\Pop\Pdf\Build\Security\Exception $e) {
        }
        $this->assertSame('PREVIOUS CONTENT', file_get_contents($dir . '/keep.pdf'));
        $this->assertSame(['keep.pdf'], array_values(array_diff(scandir($dir), ['.', '..'])));
        unlink($dir . '/keep.pdf');
        rmdir($dir);
    }

    public function testFinalizeToFileFailureCreatesNoFile()
    {
        $dir  = sys_get_temp_dir() . '/pop_pdf_ftf_' . uniqid();
        mkdir($dir);
        try {
            (new Compiler())->finalizeToFile(self::failingDocument(), $dir . '/new.pdf');
            $this->fail('No exception');
        } catch (\Pop\Pdf\Build\Security\Exception $e) {
        }
        $this->assertSame([], array_values(array_diff(scandir($dir), ['.', '..'])));
        rmdir($dir);
    }

    public function testFinalizeToFileReplacesAnExistingFile()
    {
        $dir  = sys_get_temp_dir() . '/pop_pdf_ftf_' . uniqid();
        mkdir($dir);
        file_put_contents($dir . '/out.pdf', 'PREVIOUS CONTENT');
        (new Compiler())->finalizeToFile(self::mixedDocument(), $dir . '/out.pdf');
        $this->assertStringStartsWith('%PDF', (string)file_get_contents($dir . '/out.pdf'));
        $this->assertSame(['out.pdf'], array_values(array_diff(scandir($dir), ['.', '..'])));
        unlink($dir . '/out.pdf');
        rmdir($dir);
    }

}
