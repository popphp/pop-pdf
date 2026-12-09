<?php

namespace Pop\Pdf\Test\Build\Html;

use Pop\Pdf\Build\Html\Parser;
use Pop\Pdf\Document;
use PHPUnit\Framework\TestCase;

class ParserTest extends TestCase
{

    public function testConstructor()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = new Parser($doc);
        $this->assertInstanceOf('Pop\Pdf\Build\Html\Parser', $html);
    }

    public function testConstructorDefaultsPageSizeToLetter()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = new Parser($doc);
        $this->assertEquals('LETTER', $html->getPageSize());
    }

    public function testConstructorAcceptsPageSizeString()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = Parser::parseString('<h1>Hello World</h1>', $doc, 'A4');
        $html->process();

        $this->assertEquals('A4', $html->getPageSize());
        $page = $html->getDocument()->getPage(1);
        $this->assertEquals(595, $page->getWidth());
        $this->assertEquals(842, $page->getHeight());
    }

    public function testConstructorAcceptsPageSizeArrayOfWidthAndHeight()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = Parser::parseString('<h1>Hello World</h1>', $doc, [400, 600]);
        $html->process();

        $this->assertEquals(['width' => 400, 'height' => 600], $html->getPageSize());
        $page = $html->getDocument()->getPage(1);
        $this->assertEquals(400, $page->getWidth());
        $this->assertEquals(600, $page->getHeight());
    }

    public function testParseString()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = Parser::parseString('<h1>Hello World</h1>', $doc);
        $this->assertNotNull($html->getHtml());
    }

    public function testParseFile()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = Parser::parseFile(__DIR__ . '/../../tmp/test.html', $doc);
        $this->assertNotNull($html->getHtml());
    }

    public function testParseFileException()
    {
        $this->expectException('Pop\Pdf\Build\Html\Exception');
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = Parser::parseFile(__DIR__ . '/../../tmp/bad.html', $doc);
    }

    public function testDefaultStyles()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = Parser::parseFile(__DIR__ . '/../../tmp/test.html', $doc);
        $html->setDefaultStyle('font-family', 'Times');
        $this->assertEquals('Times', $html->getDefaultStyle('font-family'));
        $this->assertIsArray($html->getDefaultStyles());
    }

    public function testSetDefaultStyleFontSizeIsCoercedToInt()
    {
        // Regression test: setDefaultStyle() stored the raw string it was
        // given, but defaultStyles['font-size'] is expected to be an int
        // everywhere else it's read - the raw string either got silently
        // overruled (on tags with their own pre-registered font-size, e.g.
        // <p>/<h1>-<h6>) or reached the renderer several layers down and
        // threw a TypeError there (on any other tag, e.g. <div>/<span>).
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = new Parser($doc);
        $html->setDefaultStyle('font-size', '26');

        $this->assertSame(26, $html->getDefaultStyle('font-size'));
        $this->assertSame(26, $html->prepareNodeStyles('div', [])['fontSize']);
    }

    public function testSetDefaultStyleFontSizeThrowsOnNonNumericValue()
    {
        $this->expectException('Pop\Pdf\Build\Html\Exception');

        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = new Parser($doc);
        $html->setDefaultStyle('font-size', 'not-a-number');
    }

    public function testSetDefaultStyleLineHeightInPoints()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = new Parser($doc);
        $html->setDefaultStyle('line-height', '30px');

        $this->assertSame('30px', $html->getDefaultStyle('line-height'));
        $this->assertEqualsWithDelta(30, $html->prepareNodeStyles('div', [])['lineHeight'], 0.001);
    }

    public function testSetDefaultStyleLineHeightThrowsOnNonNumericValue()
    {
        $this->expectException('Pop\Pdf\Build\Html\Exception');

        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = new Parser($doc);
        $html->setDefaultStyle('line-height', 'garbage');
    }

    public function testSetDefaultStyleColorIsParsedToRgbArray()
    {
        // Regression test: setDefaultStyle('color', ...) stored the raw
        // string, which was never run through parseCssColorToRgbArray() -
        // it was later indexed character-by-character (e.g. '#cc0000'[0])
        // when building a Color\Rgb, silently producing black or garbage.
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = new Parser($doc);
        $html->setDefaultStyle('color', '#cc0000');

        $this->assertSame([204, 0, 0], $html->getDefaultStyle('color'));
        $this->assertSame([204, 0, 0], $html->prepareNodeStyles('div', [])['color']);
    }

    public function testSetDefaultStyleColorThrowsOnUnparseableValue()
    {
        $this->expectException('Pop\Pdf\Build\Html\Exception');

        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = new Parser($doc);
        $html->setDefaultStyle('color', '204,0,0');
    }

    public function testCssString()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = Parser::parseString('<h1>Hello World</h1>', $doc);
        $html->parseCss('p {margin: 0; padding: 0;}');
        $this->assertNotNull($html->getCss());
    }

    public function testCssFile()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = Parser::parseFile(__DIR__ . '/../../tmp/test.html', $doc);
        $html->parseCssFile(__DIR__ . '/../../tmp/test.css');
        $this->assertNotNull($html->getCss());
    }

    public function testParseUri()
    {
        // file_get_contents() doesn't distinguish a URI scheme from a plain
        // local path, so a local file path exercises parseUri()/
        // parseHtmlUri() without any real network I/O.
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = Parser::parseUri(__DIR__ . '/../../tmp/test.html', $doc);
        $this->assertNotNull($html->getHtml());
    }

    public function testParseHtmlUri()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = new Parser($doc);
        $html->parseHtmlUri(__DIR__ . '/../../tmp/test.html');
        $this->assertNotNull($html->getHtml());
    }

    public function testParseFileAcceptsPageSize()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = Parser::parseFile(__DIR__ . '/../../tmp/test.html', $doc, 'A4');
        $this->assertEquals('A4', $html->getPageSize());
    }

    public function testParseUriAcceptsPageSize()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = Parser::parseUri(__DIR__ . '/../../tmp/test.html', $doc, 'A4');
        $this->assertEquals('A4', $html->getPageSize());
    }

    public function testParseCssCalledTwiceAccumulatesOnTheSameCssObject()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = Parser::parseString('<h1>Hello World</h1>', $doc);
        $html->parseCss('p { margin: 0; }');
        $html->parseCss('h1 { color: red; }');
        $this->assertNotNull($html->getCss());
        $this->assertTrue($html->getCss()->hasSelector('p'));
        $this->assertTrue($html->getCss()->hasSelector('h1'));
    }

    public function testParseCssFileCalledTwiceUsesExistingCssObject()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = Parser::parseFile(__DIR__ . '/../../tmp/test.html', $doc);
        $html->parseCssFile(__DIR__ . '/../../tmp/test.css');
        $html->parseCssFile(__DIR__ . '/../../tmp/test.css');
        $this->assertNotNull($html->getCss());
    }

    public function testParseCssUri()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = Parser::parseFile(__DIR__ . '/../../tmp/test.html', $doc);
        $html->parseCssUri(__DIR__ . '/../../tmp/test.css');
        $this->assertNotNull($html->getCss());
    }

    public function testParseCssUriCalledTwiceUsesExistingCssObject()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = Parser::parseFile(__DIR__ . '/../../tmp/test.html', $doc);
        $html->parseCssUri(__DIR__ . '/../../tmp/test.css');
        $html->parseCssUri(__DIR__ . '/../../tmp/test.css');
        $this->assertNotNull($html->getCss());
    }

    public function testGetDocument()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = new Parser($doc);
        $this->assertInstanceOf('Pop\Pdf\Document', $html->getDocument());
        $this->assertInstanceOf('Pop\Pdf\Document', $html->document());
    }

    /**
     * The constructor's Document parameter defaults to a fresh new Document()
     * instance rather than null, so the parser is always immediately usable
     * without the caller having to construct and pass one.
     */
    public function testConstructorWithoutDocumentDefaultsToNewDocument()
    {
        $html = new Parser();
        $this->assertInstanceOf('Pop\Pdf\Document', $html->getDocument());

        $html->parseHtml('<h1>Hello World</h1>');
        $doc = $html->process();

        $this->assertInstanceOf('Pop\Pdf\Document', $doc);
        $this->assertTrue($doc->hasPages());
    }

    public function testParseStringWithoutDocumentDefaultsToNewDocument()
    {
        $html = Parser::parseString('<h1>Hello World</h1>');
        $doc  = $html->process();

        $this->assertInstanceOf('Pop\Pdf\Document', $doc);
        $this->assertTrue($doc->hasPages());
    }

    public function testParseFileWithoutDocumentDefaultsToNewDocument()
    {
        $html = Parser::parseFile(__DIR__ . '/../../tmp/test.html');
        $doc  = $html->process();

        $this->assertInstanceOf('Pop\Pdf\Document', $doc);
        $this->assertTrue($doc->hasPages());
    }

    public function testParseUriWithoutDocumentDefaultsToNewDocument()
    {
        $html = Parser::parseUri(__DIR__ . '/../../tmp/test.html');
        $doc  = $html->process();

        $this->assertInstanceOf('Pop\Pdf\Document', $doc);
        $this->assertTrue($doc->hasPages());
    }

    public function testSetAndGetPageSize()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = new Parser($doc);
        $html->setPageSize('LETTER');
        $this->assertEquals('LETTER', $html->getPageSize());
    }

    public function testSetAndGetPageMargins()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = new Parser($doc);
        $html->setPageMargins(0, 0, 0, 0);
        $html->setPageTopMargin(10);
        $html->setPageRightMargin(15);
        $html->setPageBottomMargin(20);
        $html->setPageLeftMargin(25);

        $this->assertEquals(10, $html->getPageTopMargin());
        $this->assertEquals(15, $html->getPageRightMargin());
        $this->assertEquals(20, $html->getPageBottomMargin());
        $this->assertEquals(25, $html->getPageLeftMargin());
        $this->assertEquals(4, count($html->getPageMargins()));
    }

    public function testSetAndGetXandY()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = new Parser($doc);
        $html->setX(50);
        $html->setY(75);

        $this->assertEquals(50, $html->getX());
        $this->assertEquals(75, $html->getY());
    }

    public function testProcess()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = Parser::parseFile(__DIR__ . '/../../tmp/test.html', $doc);
        $html->process();
        $this->assertInstanceOf('Pop\Pdf\Build\Html\Parser', $html);
    }

    public function testDivWithBorderAndBackgroundRendersAPath()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = Parser::parseString('<div class="boxed">Hello</div>', $doc);
        $html->parseCss('.boxed { border-width: 2px; border-color: #ff0000; background-color: #eeeeee; }');
        $html->process();

        $page = $doc->getPage(1);
        $this->assertTrue($page->hasBackgroundPaths());
        $this->assertGreaterThanOrEqual(2, count($page->getBackgroundPaths())); // background fill + border stroke
    }

    public function testDivWithRgbFunctionColorsRendersAPath()
    {
        // Color::parse() resolves an rgb(...) string directly to a Color\Rgb
        // instance, which has no toRgb() method to convert from itself -
        // this must not fatal when resolving border/background/text color.
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = Parser::parseString('<div class="boxed">Hello</div>', $doc);
        $html->parseCss(
            '.boxed { border-width: 2px; border-color: rgb(255, 0, 0); ' .
            'background-color: rgb(238, 238, 238); color: rgb(0, 0, 255); }'
        );
        $html->process();

        $page = $doc->getPage(1);
        $this->assertTrue($page->hasBackgroundPaths());
        $this->assertGreaterThanOrEqual(2, count($page->getBackgroundPaths())); // background fill + border stroke
    }

    public function testDrawBoxSkipsPathsWhenNoBorderOrBackgroundSet()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = new Parser($doc);

        $html->drawBox(10, 700, 100, 20, [
            'borderWidth'     => 0,
            'borderColor'     => [0, 0, 0],
            'backgroundColor' => null,
        ]);

        // drawBox() with no border/background must not touch the document's
        // page at all - confirmed by there being no page yet (drawBox()
        // itself must not lazily create one when it has nothing to draw).
        $this->assertFalse($doc->hasPages());
    }

    public function testProcessRendersATableWithBordersAndAdvancesTheCursor()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = Parser::parseString(
            '<table><tr><th>Name</th><th>Value</th></tr><tr><td>Widgets</td><td>42</td></tr></table>' .
            '<p>After the table</p>',
            $doc
        );
        $html->parseCss('table { border-width: 1px; border-color: #000000; }');
        $html->parseCss('th { border-width: 1px; border-color: #000000; }');
        $html->parseCss('td { border-width: 1px; border-color: #000000; }');
        $html->process();

        $page = $doc->getPage(1);
        $this->assertTrue($page->hasTextStreams());
        $this->assertTrue($page->hasPaths());

        // Each cell, and the <p> after the table, is a text stream
        $texts   = $this->cellTexts($page);
        $strings = array_column($texts, 'string');
        $this->assertContains('Name', $strings);
        $this->assertContains('Widgets', $strings);
        $this->assertContains('After the table', $strings);

        // "After the table" must not visually collide with the table - i.e. the
        // parser's cursor was actually advanced by the table's height, closing the
        // pre-existing bug where the old table code never touched $this->y at all.
        $after           = $texts[array_search('After the table', $strings)];
        $tableYPositions = array_column(array_filter($texts, fn($t) => $t['string'] !== 'After the table'), 'y');
        $this->assertLessThan(min($tableYPositions), $after['y']);
    }

    public function testColspanAndRowspanRenderWithoutError()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = Parser::parseString(
            '<table>' .
            '<tr><td colspan="2">Header spans two</td></tr>' .
            '<tr><td rowspan="2">Tall</td><td>B1</td></tr>' .
            '<tr><td>B2</td></tr>' .
            '</table>',
            $doc
        );
        $html->process();

        $page    = $doc->getPage(1);
        $strings = array_column($this->cellTexts($page), 'string');
        $this->assertContains('Header spans two', $strings);
        $this->assertContains('Tall', $strings);
        $this->assertContains('B1', $strings);
        $this->assertContains('B2', $strings);
    }

    public function testRealPdfOutputExtractsTableTextInRowOrder()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = Parser::parseFile(__DIR__ . '/../../tmp/test-table.html', $doc);
        $html->process();

        // The fixture's CSS lives in a linked test-table.css file rather
        // than an inline <style> block, because Parser::prepare() only
        // reads <link type="text/css"> in <head> - inline <style> content
        // is silently dropped by pop-dom's own HTML parsing before it ever
        // reaches this library. An inline <style> block here would make
        // this assertion pass vacuously (0 paths, no exception) without
        // actually exercising border/background rendering at all.
        $page = $doc->getPage(1);
        $this->assertGreaterThan(0, count($page->getPaths()));

        $outputFile = __DIR__ . '/../../tmp/test-table-output.pdf';
        \Pop\Pdf\Pdf::writeToFile($doc, $outputFile);

        $this->assertFileExists($outputFile);

        if (trim((string) shell_exec('which pdftotext')) !== '') {
            $text = shell_exec('pdftotext ' . escapeshellarg($outputFile) . ' - 2>/dev/null');
            $this->assertStringContainsString('Item', $text);
            $this->assertStringContainsString('Quantity', $text);
            $this->assertStringContainsString('Widgets', $text);
            $this->assertStringContainsString('Bulk Order', $text);

            $pdfinfo = shell_exec('pdfinfo ' . escapeshellarg($outputFile) . ' 2>&1');
            $this->assertStringNotContainsString('Error', $pdfinfo);
        }

        unlink($outputFile);
    }

    public function testOrdinaryMultiParagraphDocumentDoesNotLoseContent()
    {
        $html = '';
        for ($i = 1; $i <= 14; $i++) {
            $words = [];
            for ($w = 1; $w <= 40; $w++) {
                $words[] = "w{$i}_{$w}";
            }
            $html .= '<p>PARA' . $i . ' ' . implode(' ', $words) . ' end' . $i . '</p>';
        }

        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $parser = Parser::parseString($html, $doc);
        $parser->process();

        $outputFile = __DIR__ . '/../../tmp/multipara-output.pdf';
        \Pop\Pdf\Pdf::writeToFile($doc, $outputFile);
        $this->assertFileExists($outputFile);

        if (trim((string) shell_exec('which pdftotext')) !== '') {
            $text = shell_exec('pdftotext ' . escapeshellarg($outputFile) . ' - 2>/dev/null');
            for ($i = 1; $i <= 14; $i++) {
                $this->assertMatchesRegularExpression('/\bPARA' . $i . '\b/', $text, "PARA{$i} should survive extraction");
                $this->assertMatchesRegularExpression('/\bend' . $i . '\b/', $text, "end{$i} should survive extraction");
            }

            $pageCount = (int) trim((string) shell_exec('pdfinfo ' . escapeshellarg($outputFile) . ' 2>/dev/null | grep Pages | awk \'{print $2}\''));
            $this->assertEquals(2, $pageCount, 'Should be exactly 2 pages, not inflated by a page-break cascade');

            for ($i = 1; $i <= 14; $i++) {
                // Word-boundary regex, not substr_count: "end1" is a substring of "end10".."end14",
                // so a plain substr_count would over-count end1 as 6 instead of 1.
                $paraCount = preg_match_all('/\bPARA' . $i . '\b/', $text);
                $endCount  = preg_match_all('/\bend' . $i . '\b/', $text);
                $this->assertEquals(1, $paraCount, "PARA{$i} should appear exactly once, not duplicated");
                $this->assertEquals(1, $endCount, "end{$i} should appear exactly once, not duplicated");
            }
        }

        unlink($outputFile);
    }

    public function testFloatedImageFollowedByMultipleParagraphsDoesNotOverlap()
    {
        $imagePath = sys_get_temp_dir() . '/parser-float-test-' . uniqid() . '.jpg';
        $image = imagecreatetruecolor(100, 100);
        imagejpeg($image, $imagePath);

        $html = '<img src="' . basename($imagePath) . '" align="left" width="100" />';
        for ($i = 1; $i <= 5; $i++) {
            $html .= "<p>FLOATPARA{$i} some text here</p>";
        }

        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $parser = new Parser($doc);
        $parser->parseHtml($html, dirname($imagePath));
        $parser->process();

        unlink($imagePath);

        $page = $doc->getPage(1);
        $startYs = [];
        foreach ($page->getTextStreams() as $stream) {
            $startYs[] = $stream->getStartY();
        }

        $this->assertCount(5, $startYs);
        // Every paragraph must land at a distinct, strictly descending Y -
        // before this fix, all 5 rendered at the exact same startY.
        for ($i = 1; $i < count($startYs); $i++) {
            $this->assertLessThan($startYs[$i - 1], $startYs[$i], "Paragraph {$i} should render below the previous one, not overlapping it");
        }
    }

    public function testContentAfterAPageSpanningParagraphDoesNotOverlapItself()
    {
        $words = [];
        for ($i = 1; $i <= 900; $i++) {
            $words[] = "w{$i}";
        }
        $html = '<p>' . implode(' ', $words) . '</p><p>AFTER1 text here</p><p>AFTER2 text here</p>';

        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $parser = Parser::parseString($html, $doc);
        $parser->process();

        $lastPage = $doc->getPage($doc->getNumberOfPages());
        $after1Y = null;
        $after2Y = null;
        foreach ($lastPage->getTextStreams() as $stream) {
            $first = $stream->getTextStreams()[0]['string'] ?? '';
            if (str_starts_with($first, 'AFTER1')) {
                $after1Y = $stream->getStartY();
            } elseif (str_starts_with($first, 'AFTER2')) {
                $after2Y = $stream->getStartY();
            }
        }

        $this->assertNotNull($after1Y);
        $this->assertNotNull($after2Y);
        $this->assertLessThan($after1Y, $after2Y, 'AFTER2 should render below AFTER1, not above/overlapping it');
    }

    public function testAnchorElementDoesNotThrow()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = Parser::parseString('<p>Hi <a href="http://example.com">link</a> there</p>', $doc);
        $html->process();

        $page = $doc->getPage(1);
        $strings = [];
        foreach ($page->getTextStreams() as $stream) {
            foreach ($stream->getTextStreams() as $entry) {
                $strings[] = $entry['string'];
            }
        }
        $this->assertContains('link', $strings);
    }

    public function testDoublyNestedInlineTagTextIsNotDropped()
    {
        // Regression test: a text node three levels below the block element
        // (e.g. <p><b><i>text</i></b></p>) attaches to the <i> element, not
        // its <p> or <b> ancestors - a walk that only visits the immediate
        // child and grandchild silently drops it.
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = Parser::parseString('<p>Hi <b><i>nested</i></b> there</p>', $doc);
        $html->process();

        $page = $doc->getPage(1);
        $strings = [];
        foreach ($page->getTextStreams() as $stream) {
            foreach ($stream->getTextStreams() as $entry) {
                $strings[] = $entry['string'];
            }
        }
        $this->assertContains('nested', $strings);
    }

    public function testInlineStyleAttributeSetsColorWithNoMatchingSelector()
    {
        // Regression test: an inline style="" attribute was never read by
        // prepareNodeStyles() - only tag/#id/.class selectors were - so a
        // color set purely inline had no effect at all.
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = Parser::parseString('<p>Hello</p>', $doc);

        $styles = $html->prepareNodeStyles('p', ['style' => 'color: #ff0000;']);

        $this->assertEquals([255, 0, 0], $styles['color']);
    }

    public function testInlineStyleAttributeOverridesClassSelector()
    {
        // Inline style must win over a conflicting class rule, matching
        // normal CSS cascade/specificity expectations.
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = Parser::parseString('<p class="red">Hello</p>', $doc);
        $html->parseCss('.red { color: #ff0000; }');

        $styles = $html->prepareNodeStyles('p', ['class' => 'red', 'style' => 'color: #0000ff;']);

        $this->assertEquals([0, 0, 255], $styles['color']);
    }

    public function testStrongAndEmInheritParentFontSizeWhenNoExplicitCssSet()
    {
        // Regression test: enabling tag-level font-size application (needed
        // so user-authored tag CSS like "div { font-size: ... }" actually
        // works) reactivated a long-dormant hardcoded font-size: 10px on the
        // default 'strong'/'em' selectors (createDefaultStyles()) that had
        // never taken effect before, since tag-level font-size application
        // used to be a no-op. <strong>/<em> must inherit the surrounding
        // element's font size, not force 10px regardless of context.
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = new Parser($doc);

        $paragraphStyles = $html->prepareNodeStyles('p', []);
        $headingStyles   = $html->prepareNodeStyles('h2', []);

        $this->assertEquals($paragraphStyles['fontSize'], $html->prepareNodeStyles('strong', [], $paragraphStyles)['fontSize']);
        $this->assertEquals($paragraphStyles['fontSize'], $html->prepareNodeStyles('em', [], $paragraphStyles)['fontSize']);
        $this->assertEquals($headingStyles['fontSize'], $html->prepareNodeStyles('strong', [], $headingStyles)['fontSize']);
    }

    public function testCssRuleNotSettingFontSizeDoesNotResetHeadingFontSize()
    {
        // Regression test: Pop\Css\AbstractCss::addSelector() used to replace
        // a same-name selector wholesale instead of merging into it, so any
        // user CSS rule for a tag with a pre-registered default (h1-h6, p)
        // silently discarded that default's font-size/margin-bottom unless
        // the new rule also restated them - e.g. "h1 { color: #cc0000; }"
        // alone shrank h1 from 32pt to 27pt. Fixed in pop-css; this locks
        // down the user-facing behavior at the pop-pdf layer too.
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));

        foreach (['h1' => 32, 'h2' => 28, 'h3' => 24, 'p' => 12] as $tag => $expectedFontSize) {
            $html = new Parser($doc);
            $html->parseCss($tag . ' { color: #cc0000; }');
            $this->assertSame($expectedFontSize, $html->prepareNodeStyles($tag, [])['fontSize'], "for <$tag>");
        }
    }

    public function testStyleBlockInHeadIsParsedAsCss()
    {
        // Regression test: <style> blocks were never read at all - prepare()
        // only special-cased <link type="text/css"> inside <head>.
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = Parser::parseString(
            '<html><head><style>.boxed { color: #00ff00; }</style></head><body><p class="boxed">Hi</p></body></html>',
            $doc
        );

        $this->assertTrue($html->getCss()->hasSelector('.boxed'));
    }

    public function testStyleBlockInBodyIsNotRenderedAsText()
    {
        // Regression test: a <style> block placed directly in <body> (not
        // guarded against by node name) fell through to the generic text
        // node branch and its raw CSS text was rendered as visible PDF text.
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = Parser::parseString(
            '<body><style>.boxed { color: #00ff00; }</style><p class="boxed">Hi</p></body>',
            $doc
        );
        $html->process();

        $page = $doc->getPage(1);
        $strings = [];
        foreach ($page->getTextStreams() as $stream) {
            foreach ($stream->getTextStreams() as $entry) {
                $strings[] = $entry['string'];
            }
        }
        foreach ($strings as $string) {
            $this->assertStringNotContainsString('boxed', $string);
        }
        $this->assertTrue($html->getCss()->hasSelector('.boxed'));
    }

    public function testUnescapedPunctuationDoesNotCorruptOutput()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = Parser::parseString('<p>Smiley :) and more text after it that should appear.</p>', $doc);
        $html->process();

        $outputFile = __DIR__ . '/../../tmp/escape-output.pdf';
        \Pop\Pdf\Pdf::writeToFile($doc, $outputFile);

        if (trim((string) shell_exec('which pdftotext')) === '') {
            unlink($outputFile);
            $this->markTestSkipped('pdftotext is not available.');
        }

        $text = shell_exec('pdftotext ' . escapeshellarg($outputFile) . ' - 2>&1');
        $this->assertStringNotContainsString('Syntax Error', $text);
        $this->assertStringContainsString(':)', $text);
        $this->assertStringContainsString('and more text after it that should appear.', $text);

        unlink($outputFile);
    }

    public function testBackslashSequencesSurviveOutputUnchanged()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = Parser::parseString('<p>Path is C:\Users\name and 50% off</p><p>Ratio 3\4 done</p>', $doc);
        $html->process();

        $outputFile = __DIR__ . '/../../tmp/backslash-output.pdf';
        \Pop\Pdf\Pdf::writeToFile($doc, $outputFile);

        if (trim((string) shell_exec('which pdftotext')) === '') {
            unlink($outputFile);
            $this->markTestSkipped('pdftotext is not available.');
        }

        $text = shell_exec('pdftotext ' . escapeshellarg($outputFile) . ' - 2>/dev/null');
        $this->assertStringContainsString('C:\Users\name', $text);
        $this->assertStringContainsString('Ratio 3\4 done', $text);

        unlink($outputFile);
    }

    public function testNonLatinHtmlTextDoesNotDoubleEncode()
    {
        // Regression test: DOMDocument::loadHTML() (used internally by
        // Pop\Dom\Child::parseString()) assumes ISO-8859-1 for markup with
        // no declared charset, corrupting multi-byte UTF-8 (e.g. Cyrillic)
        // into mojibake before it ever reaches the PDF content stream.
        $doc = new Document();
        $doc->embedFont(new Document\Font(__DIR__ . '/../../tmp/fonts/DejaVuSans.ttf'));

        $cyrillic = "\u{041F}\u{0440}\u{0438}\u{0432}\u{0456}\u{0442}"; // "Привіт"
        $html = Parser::parseString('<p>' . $cyrillic . '</p>', $doc);
        $html->setDefaultStyle('font-family', 'DejaVuSans');
        $html->process();

        $outputFile = __DIR__ . '/../../tmp/non-latin-output.pdf';
        \Pop\Pdf\Pdf::writeToFile($doc, $outputFile);

        if (trim((string) shell_exec('which pdftotext')) === '') {
            unlink($outputFile);
            $this->markTestSkipped('pdftotext is not available.');
        }

        $text = shell_exec('pdftotext -enc UTF-8 ' . escapeshellarg($outputFile) . ' - 2>&1');
        $this->assertStringContainsString($cyrillic, $text);

        unlink($outputFile);
    }

    public function testFloatedImageWithFollowingContentDoesNotHangOrLoseContent()
    {
        $imagePath = sys_get_temp_dir() . '/parser-float-orphan-test-' . uniqid() . '.jpg';
        $image = imagecreatetruecolor(900, 40);
        imagejpeg($image, $imagePath);

        // 60 divs (not the more modest count that might first come to mind) -
        // this needs to push $this->y down far enough that the paragraph
        // below the float starts close enough to the bottom margin that its
        // *very first* orphan-loop iteration needs a new page while still
        // under the float's narrow/short box. That's the exact state that
        // exposes the missing startX/edgeX/edgeY reset: too little content
        // above the image and the loop never enters that branch while the
        // float box is still in effect, masking the bug.
        $html = '';
        for ($i = 1; $i <= 60; $i++) {
            $html .= "<div>Line {$i}</div>";
        }
        $html .= '<img src="' . basename($imagePath) . '" align="left" width="450" />';
        $html .= '<p>' . implode(' ', array_map(fn($i) => "word{$i}", range(1, 200))) . '</p>';

        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $parser = new Parser($doc);
        $parser->parseHtml($html, dirname($imagePath));

        $start = microtime(true);
        $parser->process();
        $elapsed = microtime(true) - $start;

        $this->assertLessThan(5.0, $elapsed, 'Processing should complete quickly, not hang');

        $outputFile = __DIR__ . '/../../tmp/float-orphan-output.pdf';
        \Pop\Pdf\Pdf::writeToFile($doc, $outputFile);

        // Unlink only after writeToFile(): the compiled image is re-read from
        // disk at compile time (Document\Page\Image just stores the path;
        // Build\Image\Parser::loadImageFromFile() reads it during
        // Pdf::writeToFile()), not eagerly during parse()/process().
        unlink($imagePath);

        if (trim((string) shell_exec('which pdftotext')) !== '') {
            $text = shell_exec('pdftotext ' . escapeshellarg($outputFile) . ' - 2>/dev/null');
            for ($i = 1; $i <= 200; $i++) {
                // Word-boundary regex, not substr_count: "word1" is a substring
                // of "word10".."word19", "word100".."word199", etc.
                $this->assertMatchesRegularExpression('/\bword' . $i . '\b/', $text, "word{$i} should survive extraction");
                // Exactly once, not just present: the stale float geometry bug
                // doesn't just garble wrapping, it duplicates a run of words
                // onto the page that follows (the loop re-emits the tail of
                // the still-narrow-constrained segment once the geometry
                // self-corrects), so a presence-only check would pass even
                // with the bug still there.
                $count = preg_match_all('/\bword' . $i . '\b/', $text);
                $this->assertEquals(1, $count, "word{$i} should appear exactly once, not duplicated");
            }
        }

        unlink($outputFile);
    }

    public function testOversizedLineHeightDoesNotHang()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $parser = Parser::parseString('<p class="tall">' . str_repeat('A', 150) . ' then some words</p>', $doc);
        $parser->parseCss('.tall { line-height: 900px; }');

        $start = microtime(true);
        $parser->process();
        $elapsed = microtime(true) - $start;

        $this->assertLessThan(5.0, $elapsed, 'Processing should complete quickly, not hang');
        $this->assertGreaterThan(0, $doc->getNumberOfPages());
    }

    protected function makeTestImage(): string
    {
        $imagePath = sys_get_temp_dir() . '/parser-img-test-' . uniqid() . '.jpg';
        $image = imagecreatetruecolor(200, 100);
        imagefill($image, 0, 0, imagecolorallocate($image, 100, 150, 200));
        imagejpeg($image, $imagePath, 85);
        return $imagePath;
    }

    public function testPlainInlineImageWithNoAlignIsNotTreatedAsAFloat()
    {
        $imagePath = $this->makeTestImage();

        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $parser = new Parser($doc);
        $parser->parseHtml('<img src="' . basename($imagePath) . '" width="100" />', dirname($imagePath));
        $parser->process();

        unlink($imagePath);

        $this->assertCount(1, $doc->getPage(1)->getImages());
    }

    public function testImageSizedByHeightAttributeOnly()
    {
        $imagePath = $this->makeTestImage();

        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $parser = new Parser($doc);
        $parser->parseHtml('<img src="' . basename($imagePath) . '" height="50" />', dirname($imagePath));
        $parser->process();

        unlink($imagePath);

        $this->assertCount(1, $doc->getPage(1)->getImages());
    }

    public function testImageSizedByCssWidthClass()
    {
        $imagePath = $this->makeTestImage();

        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $parser = new Parser($doc);
        $parser->parseHtml('<img src="' . basename($imagePath) . '" class="w" />', dirname($imagePath));
        $parser->parseCss('.w { width: 80px; }');
        $parser->process();

        unlink($imagePath);

        $this->assertCount(1, $doc->getPage(1)->getImages());
    }

    public function testImageSizedByCssHeightClass()
    {
        $imagePath = $this->makeTestImage();

        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $parser = new Parser($doc);
        $parser->parseHtml('<img src="' . basename($imagePath) . '" class="h" />', dirname($imagePath));
        $parser->parseCss('.h { height: 40px; }');
        $parser->process();

        unlink($imagePath);

        $this->assertCount(1, $doc->getPage(1)->getImages());
    }

    public function testImageAlignRightFloatsTextToTheLeft()
    {
        $imagePath = $this->makeTestImage();

        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $parser = new Parser($doc);
        $parser->parseHtml(
            '<img src="' . basename($imagePath) . '" align="right" width="80" /><p>text beside the image</p>',
            dirname($imagePath)
        );
        $parser->process();

        unlink($imagePath);

        $this->assertCount(1, $doc->getPage(1)->getImages());
        $this->assertTrue($doc->getPage(1)->hasTextStreams());
    }

    public function testAllHeadingLevelsRenderWithoutError()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $parser = Parser::parseString('<h1>1</h1><h2>2</h2><h3>3</h3><h4>4</h4><h5>5</h5><h6>6</h6>', $doc);
        $parser->process();

        $this->assertTrue($doc->getPage(1)->hasTextStreams());
    }

    public function testConstructorSkipsReRegisteringFontsAlreadyOnTheDocument()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $doc->addFont(new Document\Font('Arial,Bold'));
        $doc->addFont(new Document\Font('Arial,Italic'));
        $doc->addFont(new Document\Font('Arial,BoldItalic'));
        $doc->addFont(new Document\Font('TimesNewRoman'));
        $doc->addFont(new Document\Font('TimesNewRoman,Bold'));
        $doc->addFont(new Document\Font('TimesNewRoman,Italic'));
        $doc->addFont(new Document\Font('TimesNewRoman,BoldItalic'));

        // The constructor's createDefaultStyles() checks hasFont() before
        // adding each default font - with all 8 already present, every
        // check takes the "already registered" branch.
        $html = new Parser($doc);
        $this->assertInstanceOf(Parser::class, $html);
    }

    public function testEmptyBorderedElementStillDrawsABox()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $parser = Parser::parseString('<div class="empty-box"></div>', $doc);
        $parser->parseCss('.empty-box { border-width: 1px; border-color: #000000; }');
        $parser->process();

        $this->assertTrue($doc->getPage(1)->hasBackgroundPaths());
    }

    public function testImageFloatsViaCssFloatPropertyNotJustTheAlignAttribute()
    {
        $imagePath = $this->makeTestImage();

        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $parser = new Parser($doc);
        $parser->parseHtml(
            '<img src="' . basename($imagePath) . '" class="f" width="80" /><p>text beside the image</p>',
            dirname($imagePath)
        );
        $parser->parseCss('.f { float: left; }');
        $parser->process();

        unlink($imagePath);

        $this->assertCount(1, $doc->getPage(1)->getImages());
        $this->assertTrue($doc->getPage(1)->hasTextStreams());
    }

    public function testSetXPastLeftMarginNarrowsTheWrapLength()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $parser = Parser::parseString('<p>hello world this is a longer line of text to wrap</p>', $doc);
        $parser->setX(100);
        $parser->process();

        $this->assertTrue($doc->getPage(1)->hasTextStreams());
    }

    public function testIdSelectorAppliesFullStyleCascade()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $parser = Parser::parseString('<div id="box">text</div>', $doc);
        $parser->parseCss(
            '#box { font-family: Arial; font-size: 14px; font-weight: bold; color: #ff0000; ' .
            'float: left; width: 100px; height: 50px; line-height: 20px; margin-top: 5px; ' .
            'padding-top: 5px; margin-right: 5px; padding-right: 5px; margin-bottom: 5px; ' .
            'padding-bottom: 5px; margin-left: 5px; padding-left: 5px; text-align: center; ' .
            'border-width: 2px; border-color: #000000; background-color: #cccccc; }'
        );
        $parser->process();

        $this->assertTrue($doc->getPage(1)->hasBackgroundPaths());
        $this->assertTrue($doc->getPage(1)->hasTextStreams());
    }

    public function testClassSelectorAppliesFullStyleCascade()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $parser = Parser::parseString('<div class="box2">text</div>', $doc);
        $parser->parseCss(
            '.box2 { font-family: Arial; font-size: 14px; font-weight: bold; color: #ff0000; ' .
            'float: left; width: 100px; height: 50px; line-height: 20px; margin-top: 5px; ' .
            'padding-top: 5px; margin-right: 5px; padding-right: 5px; margin-bottom: 5px; ' .
            'padding-bottom: 5px; margin-left: 5px; padding-left: 5px; text-align: center; ' .
            'border-width: 2px; border-color: #000000; background-color: #cccccc; }'
        );
        $parser->process();

        $this->assertTrue($doc->getPage(1)->hasBackgroundPaths());
        $this->assertTrue($doc->getPage(1)->hasTextStreams());
    }

    public function testFontFamilyListFallsBackToALaterAvailableFont()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $parser = Parser::parseString('<p class="ff">text</p>', $doc);
        $parser->parseCss('.ff { font-family: "NotAFont", Arial; }');
        $parser->process();

        $this->assertTrue($doc->getPage(1)->hasTextStreams());
    }

    public function testSansSerifAndSerifFontFamilyKeywordsResolveToDefaultFonts()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $doc->addFont(new Document\Font('TimesNewRoman'));
        $parser = Parser::parseString('<p class="ss">a</p><p class="sr">b</p>', $doc);
        $parser->parseCss('.ss { font-family: sans-serif; } .sr { font-family: serif; }');
        $parser->process();

        $this->assertTrue($doc->getPage(1)->hasTextStreams());
    }

    public function testUnresolvableFontFamilyThrowsException()
    {
        $this->expectException('Pop\Pdf\Build\Html\Exception');

        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $parser = Parser::parseString('<p class="missing">a</p>', $doc);
        $parser->parseCss('.missing { font-family: TotallyMissingFont; }');
        $parser->process();
    }

    public function testFontFamilyListWhereNoEntryMatchesAnyVariantThrowsException()
    {
        // Distinct from testUnresolvableFontFamilyThrowsException: a COMMA-separated
        // list where every entry fails all 4 match variants (plain/hyphen/comma/
        // space-stripped) leaves $styles['currentFont'] at its initial null,
        // hitting the earlier "No available font has been detected" branch -
        // not the later "not added to the document" branch a single bare name hits.
        $this->expectExceptionMessage('Error: No available font has been detected.');

        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $parser = Parser::parseString('<p class="none">a</p>', $doc);
        $parser->parseCss('.none { font-family: "Nope One", "Nope Two"; }');
        $parser->process();
    }

    public function testFontFamilyListFallsBackAfterFirstEntryMatchesNoVariant()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $doc->addFont(new Document\Font('TimesNewRoman'));
        $parser = Parser::parseString('<p class="mix">text</p>', $doc);
        $parser->parseCss('.mix { font-family: "Nope Font", "Times New Roman"; }');
        $parser->process();

        $this->assertTrue($doc->getPage(1)->hasTextStreams());
    }

    public function testUnregisteredFontMatchesStandardFontsOnlyAfterHyphenSubstitution()
    {
        // "Times Roman" (space) isn't itself a registered font or a plain
        // standardFonts entry - it only resolves once spaces are replaced
        // with hyphens, matching the standard font "Times-Roman".
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $parser = Parser::parseString('<p class="tr">text</p>', $doc);
        $parser->parseCss('.tr { font-family: "Times Roman"; }');
        $parser->process();

        $this->assertTrue($doc->hasFont('Times-Roman'));
    }

    public function testUnregisteredFontMatchesStandardFontsOnlyAfterCommaSubstitution()
    {
        // "TimesNewRoman Bold" (space) only resolves once the space is
        // replaced with a comma, matching the standard font "TimesNewRoman,Bold".
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $parser = Parser::parseString('<p class="tnrb">text</p>', $doc);
        $parser->parseCss('.tnrb { font-family: "TimesNewRoman Bold"; }');
        $parser->process();

        $this->assertTrue($doc->hasFont('TimesNewRoman,Bold'));
    }

    public function testBoldResolvesToHyphenSuffixWhenFontIsAlreadyRegistered()
    {
        // Distinct from testUnregisteredStandardFontIsAutoAddedAndBoldVariantResolvesToHyphenSuffix:
        // pre-registering both "Courier" and "Courier-Bold" up front means bold
        // resolution succeeds in the FIRST resolution block (font already on the
        // document), never reaching the second block's auto-add fallback.
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $doc->addFont(new Document\Font('Courier'));
        $doc->addFont(new Document\Font('Courier-Bold'));
        $parser = Parser::parseString('<p class="cb">text</p>', $doc);
        $parser->parseCss('.cb { font-family: Courier; font-weight: bold; }');
        $parser->process();

        $this->assertTrue($doc->getPage(1)->hasTextStreams());
    }

    public function testTagNameSelectorAppliesFullStyleCascade()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $parser = Parser::parseString('<p>text</p>', $doc);
        $parser->parseCss(
            'p { font-family: Arial; color: #ff0000; float: left; width: 100px; height: 50px; ' .
            'line-height: 20px; margin-top: 5px; padding-top: 5px; margin-right: 5px; padding-right: 5px; ' .
            'margin-bottom: 5px; padding-bottom: 5px; margin-left: 5px; padding-left: 5px; text-align: center; ' .
            'border-width: 2px; border-color: #000000; background-color: #cccccc; }'
        );
        $parser->process();

        $this->assertCount(2, $doc->getPage(1)->getBackgroundPaths());
    }

    public function testFontFamilyWithSpacesMatchesRegisteredFontOnlyAfterStrippingSpaces()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $doc->addFont(new Document\Font('TimesNewRoman'));
        $parser = Parser::parseString('<p class="tnr">text</p>', $doc);
        $parser->parseCss('.tnr { font-family: "Times New Roman"; }');
        $parser->process();

        $this->assertTrue($doc->getPage(1)->hasTextStreams());
    }

    public function testUnregisteredStandardFontIsAutoAddedAndBoldVariantResolvesToHyphenSuffix()
    {
        // 'Courier' isn't in createDefaultStyles()'s auto-registered set (only
        // Arial/TimesNewRoman are), so requesting it exercises the fallback
        // that adds a standard font on demand - and PDF's standard fonts
        // register bold as "Courier-Bold" (hyphen), not "CourierBold" or
        // "Courier,Bold", so this also exercises that specific suffix match.
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $parser = Parser::parseString('<p class="c">text</p>', $doc);
        $parser->parseCss('.c { font-family: Courier; font-weight: bold; }');
        $parser->process();

        $this->assertTrue($doc->hasFont('Courier'));
        $this->assertTrue($doc->hasFont('Courier-Bold'));
    }

    public function testCourierNewFontFamilyCompilesEndToEnd()
    {
        // CourierNew is a valid Document\Font::standardFonts() entry, but
        // until Build\Font\Standard\CourierNew* existed this crashed with
        // "That standard font class was not found" the moment the compiler
        // tried to measure the text width - not at font registration, at
        // compile time. Compile all the way to bytes to prove the whole
        // pipeline works, not just font resolution.
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $parser = Parser::parseString('<p class="cn">text</p>', $doc);
        $parser->parseCss('.cn { font-family: CourierNew; font-weight: bold; }');
        $parser->process();

        $this->assertTrue($doc->hasFont('CourierNew,Bold'));

        $compiler = new \Pop\Pdf\Build\Compiler();
        $compiler->finalize($doc);
        $bytes = $compiler->getOutput();

        $this->assertStringContainsString('/BaseFont /CourierNew,Bold', $bytes);
    }

    public function testBackgroundColorWithoutBorderOnMultiLineTextDrawsAFilledBox()
    {
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $longText = str_repeat('word ', 60);
        $parser = Parser::parseString('<div class="bg">' . $longText . '</div>', $doc);
        $parser->parseCss('.bg { background-color: #eeeeee; }');
        $parser->process();

        $this->assertCount(1, $doc->getPage(1)->getBackgroundPaths());
    }

    public function testManySiblingParagraphsOverflowOntoNewPagesBetweenNodes()
    {
        // Distinct from the single-node orphan-splitting tests: this overflows
        // BETWEEN separate top-level nodes (each paragraph fits on its own),
        // so the new page is created by getCurrentY()'s own overflow check
        // and resetY() - not by addNodeToDocument()'s orphan while-loop.
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $html = str_repeat('<p>short paragraph of text</p>', 10);
        $parser = Parser::parseString($html, $doc);
        $parser->setPageSize(200, 200);
        $parser->process();

        $this->assertGreaterThan(1, $doc->getNumberOfPages());
    }

    public function testSetPageSizeWithWidthAndHeightUsesACustomArrayPageSize()
    {
        // setPageSize($width, $height) stores ['width' => ..., 'height' => ...]
        // on $this->pageSize - previously typed as plain `string`, so this
        // 2-argument form fatally errored (TypeError: Cannot assign array to
        // property of type string) the instant it was called.
        $doc = new Document();
        $doc->addFont(new Document\Font('Arial'));
        $longText = str_repeat('word ', 400);
        $parser = Parser::parseString('<p>' . $longText . '</p>', $doc);
        $parser->setPageSize(300, 300);
        $parser->process();

        $this->assertEquals(['width' => 300, 'height' => 300], $parser->getPageSize());
        $this->assertGreaterThan(1, $doc->getNumberOfPages());
    }

    public function testFullFormHtmlCompilesToPdfWithAcroFormAndRadioGroup()
    {
        $html = '<html><body>' .
            '<form id="signup">' .
            '<label>Name:</label><input type="text" name="name" style="border-width:1px;border-color:#999;">' .
            '<input type="radio" name="plan" value="a" checked>' .
            '<input type="radio" name="plan" value="b">' .
            '<input type="checkbox" name="agree" checked>' .
            '<select name="country"><option value="us">United States</option></select>' .
            '<button type="submit">Send</button>' .
            '</form>' .
            '</body></html>';

        $parser = Parser::parseString($html);
        $document = $parser->process();

        $compiler = new \Pop\Pdf\Build\Compiler();
        $compiler->finalize($document);
        $output = $compiler->getOutput();

        $this->assertStringContainsString('/AcroForm', $output);
        $this->assertStringContainsString('/FT /Tx', $output);
        $this->assertStringContainsString('/FT /Ch', $output);
        $this->assertStringContainsString('/FT /Btn', $output);
        $this->assertMatchesRegularExpression('/\/Parent \d+ 0 R/', $output);
        $this->assertStringContainsString('/BC [', $output);
    }

    // Final whole-branch review, finding I2: Form\Layout::buildField()'s
    // radio branch used to default a valueless HTML radio's value to the
    // literal 'Yes', bypassing Compiler::prepareRadioGroup()'s per-index
    // fallback naming ('Option' . ($index + 1)) - that fallback only
    // engages when getValue() === null. Every valueless radio in the group
    // collapsed onto the same on-state name, so a real viewer would render
    // ALL of them checked at once, not just the one HTML marked `checked`.
    // Three plain, valueless <input type=radio> elements (ordinary,
    // hand-written HTML) with only the middle one checked must compile to
    // exactly one non-'Off' /AS state.
    public function testValuelessHtmlRadioGroupOnlyCheckedOptionIsNonOff()
    {
        $html = '<html><body><form id="survey">' .
            '<input type="radio" name="plan">' .
            '<input type="radio" name="plan" checked>' .
            '<input type="radio" name="plan">' .
            '</form></body></html>';

        $parser = Parser::parseString($html);
        $document = $parser->process();

        $compiler = new \Pop\Pdf\Build\Compiler();
        $compiler->finalize($document);
        $output = $compiler->getOutput();

        preg_match_all('/\/AS \/(\w+)\n/', $output, $asMatches);
        $this->assertCount(3, $asMatches[1], 'Expected exactly three /AS entries, one per radio kid.');

        $nonOff = array_filter($asMatches[1], fn ($v) => $v !== 'Off');
        $this->assertCount(1, $nonOff, 'Exactly one of the three valueless HTML radios must be checked.');
    }

    // Final whole-branch review, finding I4: groupRadioFields() only ever
    // sees one page's worth of fields at a time, so a radio group whose
    // options straddle a page break used to produce TWO same-named
    // top-level AcroForm fields (invalid PDF field naming, and it breaks
    // radio exclusivity across the split) - one grouped parent field for
    // whichever options landed on the first page, plus one lone ungrouped
    // field for whatever spilled onto the next page. Form\Layout now looks
    // ahead and keeps an entire radio group together on one page when it
    // fits, forcing a page break before the group's first option instead of
    // letting it split mid-group.
    //
    // A filler text field is sized to leave just enough room on the current
    // page for two of a 3-option radio group's options but not all three -
    // exactly the vertical budget the OLD per-node page-break check would
    // split under.
    public function testRadioGroupSpanningPageBreakStaysAsOneParentFieldOnOnePage()
    {
        $html = '<html><body><form id="survey">' .
            '<input type="text" name="filler" height="316">' .
            '<input type="radio" name="plan" value="a">' .
            '<input type="radio" name="plan" value="b" checked>' .
            '<input type="radio" name="plan" value="c">' .
            '</form></body></html>';

        $parser = Parser::parseString($html);
        $parser->setPageSize(200, 400);
        $parser->setPageMargins(20, 20, 20, 20);
        $document = $parser->process();

        $this->assertEquals(
            2, $document->getNumberOfPages(),
            'The filler plus the full group must land on two pages, not overflow further.'
        );

        $compiler = new \Pop\Pdf\Build\Compiler();
        $compiler->finalize($document);
        $output = $compiler->getOutput();

        // Exactly one top-level "plan" field - the shared parent - not two
        // (one grouped-on-page-1 parent plus one lone ungrouped field on
        // page 2, which is what the OLD per-node page-break logic produced).
        $this->assertEquals(1, substr_count($output, '/T(plan)'));

        // All three kid widgets must reference the SAME page.
        preg_match_all('/\/FT \/Btn\n\s*\/Rect \[[^\]]*\][\s\S]*?\/P (\d+) 0 R/', $output, $matches);
        $this->assertCount(3, $matches[1], 'Expected all three radio kid widgets.');
        $this->assertCount(1, array_unique($matches[1]), 'All three kids must land on the same page.');
    }

    // Follow-up fix to the look-ahead above: it measured a radio group's
    // needed height as the SUM OF EACH RADIO OPTION'S OWN HEIGHT ONLY,
    // ignoring any <label> (or other text) rendered between/around the
    // options - which is how radio-button HTML is almost always actually
    // written. That under-measurement meant the group could still straddle
    // a page break whenever labels were present, reproducing the exact
    // "two top-level fields sharing one name" bug the look-ahead exists to
    // prevent. Form\Layout now measures a group's real footprint as
    // everything rendered from its first option through its last option,
    // inclusive - not just the radio entries.
    //
    // Same page geometry as the test above (200x400 page, 20pt margins),
    // but the filler is sized so the OLD (radio-only) sum of the group's
    // three 18pt (14 height + 4 gap) options - 54pts - still appears to
    // fit in the space left on page one, while the REAL sequence (which
    // also includes the two labels sitting between the first and last
    // radio, 14pts of line-height each) does not. Under the old logic this
    // let two of the three radios render on page one and the third spill
    // onto page two - the split this whole look-ahead is meant to prevent.
    public function testRadioGroupWithLabelsBetweenOptionsStaysAsOneParentFieldOnOnePage()
    {
        $html = '<html><body><form id="survey">' .
            '<input type="text" name="filler" height="272">' .
            '<label>Alpha</label><input type="radio" name="plan" value="a">' .
            '<label>Beta</label><input type="radio" name="plan" value="b" checked>' .
            '<label>Gamma</label><input type="radio" name="plan" value="c">' .
            '</form></body></html>';

        $parser = Parser::parseString($html);
        $parser->setPageSize(200, 400);
        $parser->setPageMargins(20, 20, 20, 20);
        $document = $parser->process();

        $this->assertEquals(
            2, $document->getNumberOfPages(),
            'The filler plus the full labeled group must land on two pages, not overflow further.'
        );

        $compiler = new \Pop\Pdf\Build\Compiler();
        $compiler->finalize($document);
        $output = $compiler->getOutput();

        $this->assertEquals(1, substr_count($output, '/T(plan)'));

        preg_match_all('/\/FT \/Btn\n\s*\/Rect \[[^\]]*\][\s\S]*?\/P (\d+) 0 R/', $output, $matches);
        $this->assertCount(3, $matches[1], 'Expected all three radio kid widgets.');
        $this->assertCount(1, array_unique($matches[1]), 'All three kids must land on the same page.');
    }

    // Same bug, the other canonical way radio-button markup wraps a label -
    // the <label> wraps its <input> instead of preceding it. Form\Layout's
    // traversal renders a <label>'s own leaf text and then recurses into
    // its children, so this produces the same node sequence (label text,
    // then its radio) as the sibling-markup case above and must be
    // measured identically.
    public function testRadioGroupWithLabelsWrappingOptionsStaysAsOneParentFieldOnOnePage()
    {
        $html = '<html><body><form id="survey">' .
            '<input type="text" name="filler" height="272">' .
            '<label>Alpha<input type="radio" name="plan" value="a"></label>' .
            '<label>Beta<input type="radio" name="plan" value="b" checked></label>' .
            '<label>Gamma<input type="radio" name="plan" value="c"></label>' .
            '</form></body></html>';

        $parser = Parser::parseString($html);
        $parser->setPageSize(200, 400);
        $parser->setPageMargins(20, 20, 20, 20);
        $document = $parser->process();

        $this->assertEquals(
            2, $document->getNumberOfPages(),
            'The filler plus the full labeled group must land on two pages, not overflow further.'
        );

        $compiler = new \Pop\Pdf\Build\Compiler();
        $compiler->finalize($document);
        $output = $compiler->getOutput();

        $this->assertEquals(1, substr_count($output, '/T(plan)'));

        preg_match_all('/\/FT \/Btn\n\s*\/Rect \[[^\]]*\][\s\S]*?\/P (\d+) 0 R/', $output, $matches);
        $this->assertCount(3, $matches[1], 'Expected all three radio kid widgets.');
        $this->assertCount(1, array_unique($matches[1]), 'All three kids must land on the same page.');
    }

    // Reviewer finding (Critical, follow-up to the two fixes above):
    // Parser::prepareNodeStyles() is NOT read-only - for a comma-separated
    // font-family stack, it resolves to whichever stack entry is ALREADY
    // registered on the document at the moment it runs, and registers
    // (addFont()) any standard font it resolves to that isn't registered
    // yet. Form\Layout::linearizeForm() (the dry-run measurement pass built
    // in the fix above) calls prepareNodeStyles() for every node it visits,
    // so by the time it finishes it has already registered every font any
    // node in the form will ever need - permanently, on the shared document.
    // Two passes (the dry run, then the real render loop), two different
    // points in time to resolve the SAME stack: a label styled
    // "font-family:Courier, Arial" can measure as Arial (Courier not
    // registered yet, at that point in the dry run) but render as Courier
    // (some OTHER node, visited later in the SAME dry run, already
    // registered Courier by the time the dry run finished - and that
    // registration persists into the real render pass, which starts fresh
    // from the beginning of the form). Different font -> different
    // character widths -> different wrapped-line count -> a real rendered
    // height bigger than what was measured -> the group's real footprint is
    // under-measured all over again, through a brand-new mechanism -
    // reproducing the exact "two top-level fields sharing one name" bug
    // Form\Layout's page-break look-ahead exists to prevent.
    //
    // This test's node order is deliberate: the font-stack labels are the
    // group's own between-option content, and the plain (non-stack)
    // "Courier" trigger node sits AFTER the whole group, so it never
    // registers Courier during the dry run until the group's own labels
    // have already been measured against Arial - but it HAS registered
    // Courier by the time the dry run completes, before the real render
    // loop (which starts over from the top) reaches those same labels.
    //
    // Geometry: 140x400 page, 20pt margins (giving a 100pt text wrap width),
    // each label's text ("iiii iiii iiii iiii") measures as a single 43.86pt
    // line under Arial but wraps to two lines under Courier - a real, 14pt
    // per-label height difference between what the dry run measured and
    // what the real render pass actually draws. The filler's height (232)
    // was found by sweeping a small range against the pre-fix code: it is
    // NOT close enough to a page boundary to trip the look-ahead using the
    // (buggy) Arial-measured span, but the Courier-actual span pushes the
    // group past the bottom margin mid-render, splitting it across pages.
    public function testFontStackOrderDependencyNoLongerUnderMeasuresARadioGroupsSpan()
    {
        $html = '<html><body><form id="survey">' .
            '<input type="text" name="filler" height="232">' .
            '<label style="font-family:Courier, Arial;">iiii iiii iiii iiii</label><input type="radio" name="plan" value="a">' .
            '<label style="font-family:Courier, Arial;">iiii iiii iiii iiii</label><input type="radio" name="plan" value="b" checked>' .
            '<label style="font-family:Courier, Arial;">iiii iiii iiii iiii</label><input type="radio" name="plan" value="c">' .
            '<p style="font-family:Courier;">Trigger</p>' .
            '</form></body></html>';

        $parser = Parser::parseString($html);
        $parser->setPageSize(140, 400);
        $parser->setPageMargins(20, 20, 20, 20);
        $document = $parser->process();

        $compiler = new \Pop\Pdf\Build\Compiler();
        $compiler->finalize($document);
        $output = $compiler->getOutput();

        // Exactly one top-level "plan" field - not two (one grouped parent
        // on whichever page the split landed on, plus one lone ungrouped
        // field for whatever spilled onto the other page).
        $this->assertEquals(1, substr_count($output, '/T(plan)'));

        preg_match_all('/\/FT \/Btn\n\s*\/Rect \[[^\]]*\][\s\S]*?\/P (\d+) 0 R/', $output, $matches);
        $this->assertCount(3, $matches[1], 'Expected all three radio kid widgets.');
        $this->assertCount(1, array_unique($matches[1]), 'All three kids must land on the same page.');
    }

    // Second, independent trigger for the same Critical finding: a CONTROL
    // node with an explicit `height` HTML attribute. Form\Layout::
    // resolveHeight() returns early for a control with an explicit height
    // (skipping its own prepareNodeStyles() call) during the dry-run
    // measurement pass, but the REAL render pass's applyAppearance() calls
    // prepareNodeStyles() UNCONDITIONALLY for every control regardless of
    // whether it has an explicit height - so a height-attribute control can
    // register a font during render that it never registered during
    // measurement, independent of (and via a different code path than) the
    // font-stack-ordering trigger above: here, both passes visit the form's
    // nodes in the SAME order every time (nothing spans two separate passes
    // the way the test above does) - the mismatch is entirely that
    // buildField()/resolveControlHeight() (measurement AND render) skip
    // styling a height-attribute control, while applyAppearance() (render
    // only) does not.
    //
    // Same page geometry as the test above. The "courierctrl" text input
    // carries both an explicit height="20" (so resolveHeight() never
    // consults CSS for it) and style="font-family:Courier;" (so its
    // applyAppearance() call, during the real render pass only, registers
    // Courier right before the group's own font-stack labels render) - the
    // filler height (208) was found by sweeping a small range against the
    // pre-fix code.
    public function testHeightAttributeControlNoLongerUnderMeasuresARadioGroupsSpan()
    {
        $html = '<html><body><form id="survey">' .
            '<input type="text" name="filler" height="208">' .
            '<input type="text" name="courierctrl" height="20" style="font-family:Courier;">' .
            '<label style="font-family:Courier, Arial;">iiii iiii iiii iiii</label><input type="radio" name="plan" value="a">' .
            '<label style="font-family:Courier, Arial;">iiii iiii iiii iiii</label><input type="radio" name="plan" value="b" checked>' .
            '<label style="font-family:Courier, Arial;">iiii iiii iiii iiii</label><input type="radio" name="plan" value="c">' .
            '</form></body></html>';

        $parser = Parser::parseString($html);
        $parser->setPageSize(140, 400);
        $parser->setPageMargins(20, 20, 20, 20);
        $document = $parser->process();

        $compiler = new \Pop\Pdf\Build\Compiler();
        $compiler->finalize($document);
        $output = $compiler->getOutput();

        $this->assertEquals(1, substr_count($output, '/T(plan)'));

        preg_match_all('/\/FT \/Btn\n\s*\/Rect \[[^\]]*\][\s\S]*?\/P (\d+) 0 R/', $output, $matches);
        $this->assertCount(3, $matches[1], 'Expected all three radio kid widgets.');
        $this->assertCount(1, array_unique($matches[1]), 'All three kids must land on the same page.');
    }

    // The reviewer also confirmed the same underlying side effect silently
    // changes which font a label renders in for ANY form using a font
    // stack, whether or not it has radio groups - an undisclosed
    // rendering-behavior change, not just a pagination bug. This proves it
    // is resolved: two labels sharing the IDENTICAL "font-family:Courier,
    // Arial" style, with a plain (non-stack) "font-family:Courier" control
    // sitting between them, must render in the SAME font as each other -
    // not one in the fallback (Arial) and the other in the stack's
    // preferred font (Courier), which is what the pre-fix ordering
    // accident produced (the first label rendered before anything had
    // registered Courier; the second rendered after the between-them
    // control's applyAppearance() had already registered it).
    public function testFontStackLabelsResolveToTheSameFontRegardlessOfPosition()
    {
        $html = '<html><body><form id="survey">' .
            '<label style="font-family:Courier, Arial;">FirstLabel</label>' .
            '<input type="text" name="ctrl" height="20" style="font-family:Courier;">' .
            '<label style="font-family:Courier, Arial;">SecondLabel</label>' .
            '</form></body></html>';

        $parser = Parser::parseString($html);
        $document = $parser->process();

        $compiler = new \Pop\Pdf\Build\Compiler();
        $compiler->finalize($document);
        $output = $compiler->getOutput();

        // Map each /MFn font resource name compiled into this document to
        // its /BaseFont, then resolve which resource each label's /Tf
        // operator selected - both must resolve to the same /BaseFont.
        preg_match_all('/(\d+) 0 obj\s*<<\s*\/Type \/Font.*?\/Name \/(MF\d+).*?\/BaseFont \/([A-Za-z,]+)/s', $output, $fontMatches, PREG_SET_ORDER);
        $baseFontByResource = [];
        foreach ($fontMatches as $fontMatch) {
            $baseFontByResource[$fontMatch[2]] = $fontMatch[3];
        }
        $this->assertNotEmpty($baseFontByResource, 'Expected at least one named font resource in the compiled output.');

        preg_match('/\/(MF\d+) [\d.]+ Tf\s*\n[^\n]*\n[^\n]*\n\s*\(FirstLabel\)/', $output, $firstMatch);
        preg_match('/\/(MF\d+) [\d.]+ Tf\s*\n[^\n]*\n[^\n]*\n\s*\(SecondLabel\)/', $output, $secondMatch);

        $this->assertNotEmpty($firstMatch, 'Expected to find the font resource used to draw FirstLabel.');
        $this->assertNotEmpty($secondMatch, 'Expected to find the font resource used to draw SecondLabel.');

        $firstFont  = $baseFontByResource[$firstMatch[1]];
        $secondFont = $baseFontByResource[$secondMatch[1]];

        $this->assertEquals(
            $firstFont, $secondFont,
            'Both labels share the identical font-family style and must resolve to the same font, ' .
            'regardless of what registered fonts in between them during rendering.'
        );
    }

    // Round 2 re-review: warmUpFonts() (added above to fix the font-ordering
    // Critical finding) calls prepareNodeStyles() UNCONDITIONALLY on every
    // node in the <form> subtree - including wrapper nodes like this <div>
    // that neither render leaf text nor are a form control, and were
    // therefore NEVER visited for styling purposes by either the old
    // measurement pass or the real render pass. Before warmUpFonts()
    // existed, a wrapper node with an unresolvable font-family was simply
    // never styled, so the bad declaration was silently ignored and this
    // ordinary markup compiled fine. warmUpFonts() must not be the thing
    // that turns a style declaration on a node nothing ever draws into a
    // whole-document failure.
    public function testWrapperNodeWithUnresolvableFontDoesNotBreakFormCompilation()
    {
        $html = '<html><body><form id="signup">' .
            '<div style="font-family:Roboto;"><input type="text" name="a"></div>' .
            '</form></body></html>';

        $parser = Parser::parseString($html);
        $document = $parser->process();

        $compiler = new \Pop\Pdf\Build\Compiler();
        $compiler->finalize($document);
        $output = $compiler->getOutput();

        $this->assertStringContainsString('/T(a)', $output);
    }

    // Counterpart to the wrapper-node test above: a node that genuinely
    // renders text with an unresolvable font must still throw, exactly as
    // it did before round 1's warmUpFonts() existed - the label's own
    // leaf-text rendering pass hits the same unresolvable font for real,
    // independent of warmUpFonts()'s now-swallowed warm-up call.
    public function testLabelWithUnresolvableFontStillThrowsException()
    {
        $this->expectException('Pop\Pdf\Build\Html\Exception');

        $html = '<html><body><form id="signup">' .
            '<label style="font-family:Roboto;">Some text</label>' .
            '</form></body></html>';

        $parser = Parser::parseString($html);
        $parser->process();
    }

    // Final whole-branch review, finding I5: push buttons rendered as
    // invisible, captionless widgets - contradicting the spec's "renders but
    // performs no action" (it didn't render at all). A <button> gets its
    // caption from its own text content; an <input type=submit> gets it
    // from its value attribute.
    public function testPushButtonsCompileWithCaptionsInMkDict()
    {
        $html = '<html><body><form id="signup">' .
            '<button type="submit">Send</button>' .
            '<input type="submit" value="Go">' .
            '</form></body></html>';

        $parser = Parser::parseString($html);
        $document = $parser->process();

        $compiler = new \Pop\Pdf\Build\Compiler();
        $compiler->finalize($document);
        $output = $compiler->getOutput();

        $this->assertStringContainsString('/CA (Send)', $output);
        $this->assertStringContainsString('/CA (Go)', $output);
    }

    public function testFullFormHtmlProducesStructurallyValidPdf()
    {
        // Robust qpdf availability check: not just 'which qpdf', but actually
        // run 'qpdf --version' to confirm it works (catches broken wrapper
        // scripts that exist but fail at runtime).
        $versionOutput = shell_exec('qpdf --version 2>&1');
        if ($versionOutput === null || strpos($versionOutput, 'No such file or directory') !== false ||
            !preg_match('/qpdf\s+version\s+\d/i', $versionOutput)) {
            $this->markTestSkipped('qpdf is required for this test.');
        }

        $html = '<html><body><form id="signup">' .
            '<input type="text" name="name">' .
            '<input type="radio" name="plan" value="a" checked>' .
            '<input type="radio" name="plan" value="b">' .
            '</form></body></html>';

        $parser = Parser::parseString($html);
        $document = $parser->process();

        $compiler = new \Pop\Pdf\Build\Compiler();
        $compiler->finalize($document);

        $tmpFile = tempnam(sys_get_temp_dir(), 'pop_pdf_form_test_') . '.pdf';
        file_put_contents($tmpFile, $compiler->getOutput());

        $checkOutput = shell_exec('qpdf --check ' . escapeshellarg($tmpFile) . ' 2>&1');
        unlink($tmpFile);

        $this->assertStringContainsString('No syntax or stream encoding errors found', (string) $checkOutput);
    }

    public function testFullFormHtmlTextIsExtractableByPoppler()
    {
        if ((shell_exec('which pdftotext') === null)) {
            $this->markTestSkipped('poppler-utils (pdftotext) is required for this test.');
        }

        $html = '<html><body><form id="signup"><label>Full Name</label><input type="text" name="name"></form></body></html>';

        $parser = Parser::parseString($html);
        $document = $parser->process();

        $compiler = new \Pop\Pdf\Build\Compiler();
        $compiler->finalize($document);

        $tmpFile = tempnam(sys_get_temp_dir(), 'pop_pdf_form_test_') . '.pdf';
        file_put_contents($tmpFile, $compiler->getOutput());

        $textOutput = [];
        exec('pdftotext ' . escapeshellarg($tmpFile) . ' - 2>&1', $textOutput, $status);
        unlink($tmpFile);

        $this->assertEquals(0, $status);
        $this->assertStringContainsString('Full Name', implode("\n", $textOutput));
        foreach ($textOutput as $line) {
            $this->assertStringNotContainsString('Syntax Error', $line);
        }
    }

    public function testTextWrapsAtRightMargin()
    {
        $html   = Parser::parseString('<p>Short paragraph</p>');
        $stream = $html->process()->getPage(1)->getTextStreams()[0];
        $this->assertEquals(552, $stream->getEdgeX());
    }

    public function testPageBreakContinuationWrapsAtRightMargin()
    {
        $html = Parser::parseString('<p>' . str_repeat('Lorem ipsum dolor sit amet. ', 400) . '</p>');
        $doc  = $html->process();
        $this->assertGreaterThan(1, $doc->getNumberOfPages());
        foreach ($doc->getPage(2)->getTextStreams() as $stream) {
            $this->assertEquals(552, $stream->getEdgeX());
        }
    }

    public function testMarginAndPaddingLeftIndentText()
    {
        $html   = Parser::parseString('<p style="margin-left: 20px; padding-left: 10px;">Indented</p>');
        $stream = $html->process()->getPage(1)->getTextStreams()[0];
        $this->assertEquals(90, $stream->getStartX());
        $this->assertEquals(552, $stream->getEdgeX());
    }

    public function testIndentedBackgroundBoxStartsAfterMargin()
    {
        $html  = Parser::parseString('<p style="margin-left: 20px; padding-left: 10px; background-color: #eeeeee;">Boxed</p>');
        $path  = $html->process()->getPage(1)->getBackgroundPaths()[0];
        // The fill color is the path's first stream - the rectangle is the last
        $streams = $path->getStreams();
        $rect    = end($streams);
        $this->assertEquals(80, $rect['points'][0]['x']);
        $this->assertStringContainsString(' 472 ', $rect['stream']); // 552 - 80
    }

    public function testIndentSurvivesPageBreak()
    {
        $html = Parser::parseString('<p style="padding-left: 30px;">' . str_repeat('Lorem ipsum dolor sit amet. ', 400) . '</p>');
        $doc  = $html->process();
        $this->assertGreaterThan(1, $doc->getNumberOfPages());
        foreach ($doc->getPage(2)->getTextStreams() as $stream) {
            $this->assertEquals(90, $stream->getStartX());
        }
    }

    public function testNestedBlocksRenderAsSeparateBlocks()
    {
        $streams = Parser::parseString('<div><p>First</p><p>Second</p></div>')
            ->process()->getPage(1)->getTextStreams();
        $this->assertCount(2, $streams);
        $this->assertLessThan($streams[0]->getStartY(), $streams[1]->getStartY());
    }

    public function testMixedContentSplitsIntoRunsInOrder()
    {
        $streams = Parser::parseString('<div>Lead <b>bold</b><p>Para</p>tail</div>')
            ->process()->getPage(1)->getTextStreams();
        $strings = array_map(fn($s) => array_column($s->getTextStreams(), 'string'), $streams);
        $this->assertEquals([['Lead ', 'bold'], ['Para'], ['tail']], $strings);
    }

    public function testContainerPaddingIndentsChildren()
    {
        $streams = Parser::parseString('<div style="padding-left: 20px;"><div style="margin-left: 10px;"><p>A</p></div></div>')
            ->process()->getPage(1)->getTextStreams();
        $this->assertEquals(90, $streams[0]->getStartX());
    }

    public function testIndentReturnsAfterContainer()
    {
        $streams = Parser::parseString('<div style="padding-left: 20px;"><p>In</p></div><p>Out</p>')
            ->process()->getPage(1)->getTextStreams();
        $this->assertEquals(80, $streams[0]->getStartX());
        $this->assertEquals(60, $streams[1]->getStartX());
    }

    public function testContainerLeadingTextIsNotDoubleIndented()
    {
        $streams = Parser::parseString('<div style="padding-left: 20px;">Lead<p>Para</p></div>')
            ->process()->getPage(1)->getTextStreams();
        $this->assertEquals(80, $streams[0]->getStartX());
        $this->assertEquals(80, $streams[1]->getStartX());
    }

    public function testChildrenInheritContainerTextStyles()
    {
        $stream = Parser::parseString('<div style="color: #ff0000;"><p>Red</p></div>')
            ->process()->getPage(1)->getTextStreams()[0];
        $this->assertEquals(255, $stream->getTextStreams()[0]['color']->getR());
    }

    public function testImageInsideContainerRenders()
    {
        $html = new Parser();
        $html->parseHtml('<div style="padding-left: 20px;"><img src="logo-gray.jpg"></div>', __DIR__ . '/../../tmp/images');
        $images = $html->process()->getPage(1)->getImages();
        $this->assertCount(1, $images);
        $this->assertEquals(80, $images[0]['x']);
    }

    public function testTableInsideIndentedContainerIsIndented()
    {
        $page = Parser::parseString('<div style="padding-left: 20px;"><table><tr><td>Cell</td></tr></table></div>')
            ->process()->getPage(1);
        $this->assertNotEmpty($this->cellTexts($page));
        $this->assertGreaterThanOrEqual(80, min(array_column($this->cellTexts($page), 'x')));
    }

    public function testContainerMarginBottomSpacesFollowingBlock()
    {
        $with    = Parser::parseString('<div style="margin-bottom: 40px;"><p>A</p></div><p>B</p>')->process()->getPage(1)->getTextStreams();
        $without = Parser::parseString('<div><p>A</p></div><p>B</p>')->process()->getPage(1)->getTextStreams();
        // The div's 40 collapses with the inner <p>'s 24 - the larger wins
        $this->assertEquals(40 - 24, $without[1]->getStartY() - $with[1]->getStartY());
    }

    public function testContainerMarginBottomAppliesAfterPageBreak()
    {
        $long    = str_repeat('Lorem ipsum dolor sit amet. ', 400);
        $with    = Parser::parseString('<div style="margin-bottom: 40px;"><p>' . $long . '</p></div><p>B</p>')->process();
        $without = Parser::parseString('<div><p>' . $long . '</p></div><p>B</p>')->process();
        $last    = function ($doc) {
            $streams = $doc->getPage($doc->getNumberOfPages())->getTextStreams();
            return end($streams);
        };
        // The div's 40 collapses with the inner <p>'s 24 - the larger wins
        $this->assertEquals(40 - 24, $last($without)->getStartY() - $last($with)->getStartY());
    }

    public function testOrderedListItemsAreSeparateNumberedBlocks()
    {
        $page    = Parser::parseString('<ol><li>Alpha</li><li>Beta</li><li>Gamma</li></ol>')->process()->getPage(1);
        $streams = $page->getTextStreams();
        $this->assertCount(3, $streams);
        $markers = $page->getText();
        $this->assertEquals(['1.', '2.', '3.'], array_map(fn($t) => $t['text']->getString(), $markers));
        $arial = new Document\Font('Arial');
        foreach ($streams as $i => $stream) {
            $this->assertEquals(90, $stream->getStartX()); // 60 + 30
            $this->assertEquals($stream->getStartY(), $markers[$i]['y']);
            $this->assertEqualsWithDelta(85 - $arial->getStringWidth(($i + 1) . '.', 10), $markers[$i]['x'], 0.01);
        }
    }

    public function testOrderedListStartAttribute()
    {
        $markers = Parser::parseString('<ol start="4"><li>A</li><li>B</li></ol>')->process()->getPage(1)->getText();
        $this->assertEquals(['4.', '5.'], array_map(fn($t) => $t['text']->getString(), $markers));
    }

    public function testUnorderedListDrawsDiscMarkers()
    {
        $page  = Parser::parseString('<ul><li>A</li><li>B</li></ul>')->process()->getPage(1);
        $paths = $page->getPaths();
        $this->assertCount(2, $paths);
        $this->assertEquals(Document\Page\Path::FILL, $paths[0]->getStyle());
        // drawEllipse's first point is (centreX + r, centreY): (83 + 2, baseline + 3)
        $streams = $paths[0]->getStreams();
        $point   = end($streams)['points'][0];
        $this->assertEquals(85, $point['x1']);
        $this->assertEquals($page->getTextStreams()[0]->getStartY() + 3, $point['y1']);
        $this->assertCount(0, $page->getText());
    }

    public function testNestedListsIndentAndChangeBullet()
    {
        $page = Parser::parseString('<ul><li>One<ul><li>Two<ul><li>Three</li></ul></li></ul></li></ul>')
            ->process()->getPage(1);
        $this->assertEquals([90, 120, 150], array_map(fn($s) => $s->getStartX(), $page->getTextStreams()));
        $styles = array_map(fn($p) => $p->getStyle(), $page->getPaths());
        $this->assertEquals([Document\Page\Path::FILL, Document\Page\Path::STROKE, Document\Page\Path::FILL], $styles);
    }

    public function testListStyleTypeNoneDrawsNoMarker()
    {
        $page = Parser::parseString('<ul style="list-style-type: none;"><li>A</li></ul>')->process()->getPage(1);
        $this->assertCount(0, $page->getPaths());
        $this->assertCount(0, $page->getText());
    }

    public function testListStyleTypeOnItemOverridesList()
    {
        $page = Parser::parseString('<ul style="list-style-type: decimal;"><li>A</li><li style="list-style-type: square;">B</li></ul>')
            ->process()->getPage(1);
        $this->assertEquals(['1.'], array_map(fn($t) => $t['text']->getString(), $page->getText()));
        $this->assertCount(1, $page->getPaths());
    }

    public function testListItemWithParagraphPutsMarkerOnFirstLine()
    {
        $page = Parser::parseString('<ol><li><p>Step</p></li></ol>')->process()->getPage(1);
        $this->assertEquals($page->getTextStreams()[0]->getStartY(), $page->getText()[0]['y']);
    }

    public function testMarkerUsesItemColor()
    {
        $marker = Parser::parseString('<ol style="color: #0000ff;"><li>A</li></ol>')->process()->getPage(1)->getText()[0];
        $this->assertEquals(255, $marker['text']->getFillColor()->getB());
    }

    public function testEmptyListItemUsesNumberWithoutLeakingMarker()
    {
        $page    = Parser::parseString('<ol><li></li><li>B</li></ol>')->process()->getPage(1);
        $markers = $page->getText();
        $this->assertEquals(['2.'], array_map(fn($t) => $t['text']->getString(), $markers));
        $this->assertEquals($page->getTextStreams()[0]->getStartY(), $markers[0]['y']);
    }

    public function testListItemInlineCodeStaysInline()
    {
        $streams = Parser::parseString('<ol><li>Run <code>make</code> now</li></ol>')->process()->getPage(1)->getTextStreams();
        $this->assertCount(1, $streams);
        $this->assertEquals(['Run ', 'make', ' now'], array_column($streams[0]->getTextStreams(), 'string'));
    }

    public function testListAcrossPageBreakKeepsIndentAndNumbering()
    {
        $doc  = Parser::parseString('<ol>' . str_repeat('<li>Item text</li>', 80) . '</ol>')->process();
        $this->assertGreaterThan(1, $doc->getNumberOfPages());
        $last = $doc->getPage($doc->getNumberOfPages());
        foreach ($last->getTextStreams() as $stream) {
            $this->assertEquals(90, $stream->getStartX());
        }
        $this->assertContains('80.', array_map(fn($t) => $t['text']->getString(), $last->getText()));
    }

    public function testContainerMarginAfterPageBreakNeverPushesNextBlockOffPage()
    {
        $long = str_repeat('Lorem ipsum dolor sit amet. ', 292);
        $doc  = Parser::parseString('<div style="margin-bottom: 120px;"><p>' . $long . '</p></div><ul><li>NEXT</li></ul>')->process();
        $page = $doc->getPage($doc->getNumberOfPages());
        $streams = $page->getTextStreams();
        $next    = end($streams);
        $this->assertEquals('NEXT', $next->getTextStreams()[0]['string']);
        $this->assertGreaterThan(60, $next->getStartY());
    }

    public function testMarkerFollowsTableToItsPage()
    {
        // The filler leaves too little room for the table's first row, so
        // the table moves to the next page - its marker must go with it
        foreach ([36, 54, 72] as $n) {
            $doc = Parser::parseString(str_repeat('<p>x</p>', $n) . '<ol><li><table><tr><td>CELL</td></tr><tr><td>CELL2</td></tr></table></li></ol>')->process();
            $markerPage = null;
            $cellPage   = null;
            for ($i = 1; $i <= $doc->getNumberOfPages(); $i++) {
                // The marker is page text; the cell is a text stream
                foreach ($doc->getPage($i)->getText() as $text) {
                    if ($text['text']->getString() == '1.') {
                        $markerPage = $i;
                        $this->assertGreaterThan(60, $text['y']);
                    }
                }
                foreach ($this->cellTexts($doc->getPage($i)) as $text) {
                    if (($text['string'] == 'CELL') && ($cellPage === null)) {
                        $cellPage = $i;
                    }
                }
            }
            $this->assertNotNull($cellPage);
            $this->assertEquals($cellPage, $markerPage, 'filler ' . $n);
        }
    }

    public function testMarkerFollowsFormControlToItsPage()
    {
        foreach ([36, 54, 72] as $n) {
            $doc = Parser::parseString(str_repeat('<p>x</p>', $n) . '<ol><li><form><input type="text" name="field' . $n . '"></form></li></ol>')->process();
            $markerPage = null;
            $fieldPage  = null;
            for ($i = 1; $i <= $doc->getNumberOfPages(); $i++) {
                $page = $doc->getPage($i);
                foreach ($page->getText() as $text) {
                    if ($text['text']->getString() == '1.') {
                        $markerPage = $i;
                    }
                }
                if (!empty($page->getFields()) && ($fieldPage === null)) {
                    $fieldPage = $i;
                }
            }
            $this->assertNotNull($fieldPage);
            $this->assertEquals($fieldPage, $markerPage, 'filler ' . $n);
        }
    }

    public function testListAfterParagraphSitsBelowParagraphMargin()
    {
        $streams = Parser::parseString('<h1>Title</h1><p>Para</p><ol><li>One</li></ol>')->process()->getPage(1)->getTextStreams();
        // The paragraph's line (14), its margin-bottom (24), and the item's half leading and font size (1 + 10),
        // less the paragraph's own (1.2 + 12)
        $this->assertEqualsWithDelta(14 + 24 + (1 + 10) - (1.2 + 12), $streams[1]->getStartY() - $streams[2]->getStartY(), 0.01);
    }

    public function testFirstListHasNoSpaceAboveIt()
    {
        $streams = Parser::parseString('<ol><li>One</li></ol>')->process()->getPage(1)->getTextStreams();
        $this->assertEqualsWithDelta(712 - 1 - 10, $streams[0]->getStartY(), 0.01);
    }

    public function testContainerMarginBottomIsBelowItNotAbove()
    {
        $with    = Parser::parseString('<p>A</p><div style="margin-bottom: 40px;"><p>B</p></div><p>C</p>')->process()->getPage(1)->getTextStreams();
        $without = Parser::parseString('<p>A</p><div><p>B</p></div><p>C</p>')->process()->getPage(1)->getTextStreams();
        $this->assertEquals(0, $without[1]->getStartY() - $with[1]->getStartY());
        // The div's 40 collapses with the inner <p>'s 24 - the larger wins
        $this->assertEquals(40 - 24, $without[2]->getStartY() - $with[2]->getStartY());
    }

    public function testNestedListSiblingStaysInOuterList()
    {
        $page = Parser::parseString('<ul><li>One<ul><li>Two</li></ul></li><li>Three</li></ul>')->process()->getPage(1);
        $this->assertEquals([90, 120, 90], array_map(fn($s) => $s->getStartX(), $page->getTextStreams()));
        $styles = array_map(fn($p) => $p->getStyle(), $page->getPaths());
        $this->assertEquals([Document\Page\Path::FILL, Document\Page\Path::STROKE, Document\Page\Path::FILL], $styles);
    }

    public function testTextAfterInlineImageIsKept()
    {
        $html = new Parser();
        $html->parseHtml('<p>Text before <img src="logo-gray.jpg" width="50"> after</p>', __DIR__ . '/../../tmp/images');
        $page    = $html->process()->getPage(1);
        $strings = array_map(fn($s) => $s->getTextStreams()[0]['string'], $page->getTextStreams());
        $this->assertEquals(['Text before ', ' after'], $strings);
        $this->assertCount(1, $page->getImages());
    }

    public function testNestedListHasNoMarginAboveOrBelow()
    {
        $flat   = Parser::parseString('<ul><li>A</li><li>B</li></ul>')->process()->getPage(1)->getTextStreams();
        $nested = Parser::parseString('<ul><li>One<ul><li>Two</li></ul></li><li>Three</li></ul>')->process()->getPage(1)->getTextStreams();
        $itemGap = $flat[0]->getStartY() - $flat[1]->getStartY();
        $this->assertEquals($itemGap, $nested[0]->getStartY() - $nested[1]->getStartY());
        $this->assertEquals($itemGap, $nested[1]->getStartY() - $nested[2]->getStartY());
    }

    public function testFirstLineSitsItsOwnFontSizeBelowTheTopMargin()
    {
        $stream = Parser::parseString('<div style="font-size: 24px;">Big</div>')->process()->getPage(1)->getTextStreams()[0];
        $this->assertEqualsWithDelta(712 - 2.4 - 24, $stream->getStartY(), 0.01);   // half leading of a 28.8 line
    }

    public function testLargerTextAfterSmallerTextDoesNotOverlap()
    {
        $streams = Parser::parseString('<div style="font-size: 8px;">small</div><div style="font-size: 24px;">Big</div>')
            ->process()->getPage(1)->getTextStreams();
        $this->assertEqualsWithDelta(712 - 0.8 - 8, $streams[0]->getStartY(), 0.01);
        // The next block starts at the bottom of the small line (9.6, on the whole-point
        // cursor 10), and its own first line sits its half leading and font size below that
        $this->assertEqualsWithDelta(712 - 10 - 2.4 - 24, $streams[1]->getStartY(), 0.01);
    }

    public function testContinuationPageStartsItsOwnFontSizeBelowTheTopMargin()
    {
        $doc    = Parser::parseString('<p>' . str_repeat('Lorem ipsum dolor sit amet. ', 400) . '</p>')->process();
        $stream = $doc->getPage(2)->getTextStreams()[0];
        $this->assertEqualsWithDelta(712 - 1.2 - 12, $stream->getStartY(), 0.01); // <p> is 12px on a 14.4 line
    }

    public function testMarginBottomIsTheSameSpaceBelowEveryBlock()
    {
        $streams = Parser::parseString('<p>A</p><p>B</p><p>C</p>')->process()->getPage(1)->getTextStreams();
        // A's line (14.4, on the whole-point cursor 14) plus margin-bottom (24)
        $this->assertEquals(14 + 24, $streams[0]->getStartY() - $streams[1]->getStartY());
        $this->assertEquals(14 + 24, $streams[1]->getStartY() - $streams[2]->getStartY());
    }

    public function testFirstBlockInListItemKeepsItsMarginBelow()
    {
        $streams = Parser::parseString('<ol><li><p>Step</p><ul><li>Note</li></ul></li></ol>')->process()->getPage(1)->getTextStreams();
        // The <p>'s line (14) and margin-bottom (24), and the note's half leading and font size (1 + 10),
        // less the <p>'s own (1.2 + 12)
        $this->assertEqualsWithDelta(14 + 24 + (1 + 10) - (1.2 + 12), $streams[0]->getStartY() - $streams[1]->getStartY(), 0.01);
    }

    public function testMarginBelowAppliesAfterPageBrokenParagraph()
    {
        $long    = str_repeat('Lorem ipsum dolor sit amet. ', 300);
        $default = Parser::parseString('<p>' . $long . '</p><p>NEXT</p>')->process();
        $wider   = Parser::parseString('<p style="margin-bottom: 60px;">' . $long . '</p><p>NEXT</p>')->process();
        $last    = function ($doc) {
            $streams = $doc->getPage($doc->getNumberOfPages())->getTextStreams();
            return end($streams);
        };
        $this->assertEquals('NEXT', $last($default)->getTextStreams()[0]['string']);
        $this->assertEquals(36, $last($default)->getStartY() - $last($wider)->getStartY());
    }

    public function testMarginsCollapseToTheLarger()
    {
        $a = Parser::parseString('<p style="margin-bottom: 10px;">A</p><p style="margin-top: 30px;">B</p>')->process()->getPage(1)->getTextStreams();
        $b = Parser::parseString('<p style="margin-bottom: 30px;">A</p><p style="margin-top: 10px;">B</p>')->process()->getPage(1)->getTextStreams();
        $this->assertEquals(30 + 14, $a[0]->getStartY() - $a[1]->getStartY());
        $this->assertEquals(30 + 14, $b[0]->getStartY() - $b[1]->getStartY());
    }

    public function testMarginTopDroppedAtTopOfPage()
    {
        $stream = Parser::parseString('<p style="margin-top: 40px;">A</p>')->process()->getPage(1)->getTextStreams()[0];
        $this->assertEqualsWithDelta(712 - 1.2 - 12, $stream->getStartY(), 0.01);
    }

    public function testMarginTopCollapsesThroughContainer()
    {
        // max(p margin-bottom 24, div margin-top 10, inner p margin-top 30) = 30
        $s = Parser::parseString('<p>A</p><div style="margin-top: 10px;"><p style="margin-top: 30px;">B</p></div>')->process()->getPage(1)->getTextStreams();
        $this->assertEquals(30 + 14, $s[0]->getStartY() - $s[1]->getStartY());
    }

    public function testContainerMarginBottomCollapsesWithLastChild()
    {
        // max(inner p margin-bottom 24, div margin-bottom 10) = 24
        $s = Parser::parseString('<div style="margin-bottom: 10px;"><p>A</p></div><p>B</p>')->process()->getPage(1)->getTextStreams();
        $this->assertEquals(24 + 14, $s[0]->getStartY() - $s[1]->getStartY());
    }

    public function testMarginTopAfterPageBrokenParagraph()
    {
        $long    = str_repeat('Lorem ipsum dolor sit amet. ', 300);
        $default = Parser::parseString('<p>' . $long . '</p><p>NEXT</p>')->process();
        $wider   = Parser::parseString('<p>' . $long . '</p><p style="margin-top: 60px;">NEXT</p>')->process();
        $last    = function ($doc) {
            $streams = $doc->getPage($doc->getNumberOfPages())->getTextStreams();
            return end($streams);
        };
        $this->assertEquals(60 - 24, $last($default)->getStartY() - $last($wider)->getStartY());
    }

    public function testMarginReachingBottomMarginStartsNewPage()
    {
        $long    = str_repeat('Lorem ipsum dolor sit amet. ', 292);
        $doc     = Parser::parseString('<p>' . $long . '</p><p style="margin-top: 200px;">NEXT</p>')->process();
        $page    = $doc->getPage($doc->getNumberOfPages());
        $streams = $page->getTextStreams();
        $next    = end($streams);
        $this->assertEquals('NEXT', $next->getTextStreams()[0]['string']);
        $this->assertGreaterThan(60, $next->getStartY());
    }

    public function testTableAfterParagraphGetsCollapsedMargin()
    {
        $with    = Parser::parseString('<p>A</p><table style="margin-top: 50px;"><tr><td>Cell</td></tr></table>')->process()->getPage(1);
        $without = Parser::parseString('<p>A</p><table><tr><td>Cell</td></tr></table>')->process()->getPage(1);
        $y = fn($page) => $this->cellTexts($page)[array_search('Cell', array_column($this->cellTexts($page), 'string'))]['y'];
        $this->assertEquals(50 - 24, $y($without) - $y($with));
    }

    public function testMarkerFollowsFirstBlockMarginTop()
    {
        $page = Parser::parseString('<p>A</p><ol><li><p style="margin-top: 40px;">Step</p></li></ol>')->process()->getPage(1);
        $this->assertEquals($page->getTextStreams()[1]->getStartY(), $page->getText()[0]['y']);
    }

    public function testListItemParagraphsHaveEqualSpaceAboveAndBelow()
    {
        $s = Parser::parseString('<ol><li><p>Step 1</p><ul><li>Note</li></ul></li><li><p>Step 2</p></li></ol>')
            ->process()->getPage(1)->getTextStreams();
        // Step 1 -> Note: its line (14) and margin (24), then each baseline's half leading and font size
        $this->assertEqualsWithDelta(14 + 24 + (1 + 10) - (1.2 + 12), $s[0]->getStartY() - $s[1]->getStartY(), 0.01);
        $this->assertEqualsWithDelta(12 + 24 + (1.2 + 12) - (1 + 10), $s[1]->getStartY() - $s[2]->getStartY(), 0.01); // Note -> Step 2
    }

    public function testHeadingThenParagraphUsesTheLargerMargin()
    {
        $s = Parser::parseString('<h2>Title</h2><p>Text</p>')->process()->getPage(1)->getTextStreams();
        // max(18, 24), after the 28px heading's 33.6 line (34 on the whole-point cursor)
        $this->assertEqualsWithDelta(34 + 24 + (1.2 + 12) - (2.8 + 28), $s[0]->getStartY() - $s[1]->getStartY(), 0.01);
    }

    public function testExplicitZeroMarginOverridesDefault()
    {
        $s = Parser::parseString('<p>A</p><p style="margin: 0;">B</p><p style="margin-top: 0;">C</p>')
            ->process()->getPage(1)->getTextStreams();
        $this->assertEquals(24 + 14, $s[0]->getStartY() - $s[1]->getStartY()); // A's bottom 24 vs B's top 0
        $this->assertEquals(0 + 14,  $s[1]->getStartY() - $s[2]->getStartY()); // B's bottom 0 vs C's top 0
    }

    public function testParagraphGapIsUnchangedByDefaultMarginTop()
    {
        $s = Parser::parseString('<p>A</p><p>B</p>')->process()->getPage(1)->getTextStreams();
        $this->assertEquals(24 + 14, $s[0]->getStartY() - $s[1]->getStartY());
    }

    public function testParagraphWhosePageBreakFallsInItsLastRunCompiles()
    {
        $doc = Parser::parseString('<p>Lead <b>bold</b> ' . str_repeat('tail words here ', 700) . '</p>')->process();
        $this->assertGreaterThan(1, $doc->getNumberOfPages());
        $compiler = new \Pop\Pdf\Build\Compiler();
        $compiler->finalize($doc);
        $this->assertStringStartsWith('%PDF', $compiler->getOutput());
    }

    public function testStylesheetMarginShorthandOverridesDefaults()
    {
        $s = Parser::parseString('<style>p { margin: 0; }</style><p>A</p><p>B</p>')->process()->getPage(1)->getTextStreams();
        $this->assertEquals(14, $s[0]->getStartY() - $s[1]->getStartY());
    }

    public function testHeadingThatWouldSitInBottomMarginMovesToNextPage()
    {
        $doc  = Parser::parseString(str_repeat('<p>para</p>', 17) . '<h1>Heading</h1>')->process();
        $last = $doc->getPage($doc->getNumberOfPages())->getTextStreams();
        $h1   = end($last);
        $this->assertEquals('Heading', $h1->getTextStreams()[0]['string']);
        $this->assertEqualsWithDelta(712 - 3.2 - 32, $h1->getStartY(), 0.01);   // half leading of a 38.4 line
    }

    public function testNoFirstLineSitsInBottomMargin()
    {
        foreach ([20, 21, 22, 23] as $n) {
            $doc = Parser::parseString(str_repeat('<p>x</p>', $n) . '<h2>Next</h2>')->process();
            for ($i = 1; $i <= $doc->getNumberOfPages(); $i++) {
                foreach ($doc->getPage($i)->getTextStreams() as $stream) {
                    $this->assertGreaterThan(60, $stream->getStartY(), 'n=' . $n);
                }
            }
        }
    }

    public function testTextBesideFloatStartsLevelWithIt()
    {
        $images  = __DIR__ . '/../../tmp/images';
        $default = new Parser();
        $default->parseHtml('<img src="logo-gray.jpg" width="60" align="left"><p>Beside the image</p>', $images);
        $noMargin = new Parser();
        $noMargin->parseHtml('<img src="logo-gray.jpg" width="60" align="left"><p style="margin-top: 0;">Beside the image</p>', $images);
        $this->assertEquals(
            $noMargin->process()->getPage(1)->getTextStreams()[0]->getStartY(),
            $default->process()->getPage(1)->getTextStreams()[0]->getStartY()
        );
    }

    public function testMarginsApplyBelowFloat()
    {
        $html = new Parser();
        $html->parseHtml('<img src="logo-gray.jpg" width="60" align="left"><p>A</p><p>B</p><p>C</p>', __DIR__ . '/../../tmp/images');
        $s = $html->process()->getPage(1)->getTextStreams();
        $this->assertEquals(24 + 14, $s[0]->getStartY() - $s[1]->getStartY());
        $this->assertEquals(24 + 14, $s[1]->getStartY() - $s[2]->getStartY());
    }

    public function testFloatOnEarlierPageDoesNotDropMargins()
    {
        $html = new Parser();
        $html->parseHtml('<img src="logo-gray.jpg" width="60" align="left">' . str_repeat('<p>x</p>', 60), __DIR__ . '/../../tmp/images');
        $doc = $html->process();
        $this->assertGreaterThan(1, $doc->getNumberOfPages());
        $s = $doc->getPage(2)->getTextStreams();
        $this->assertEquals(24 + 14, $s[0]->getStartY() - $s[1]->getStartY());
        $this->assertEquals(24 + 14, $s[1]->getStartY() - $s[2]->getStartY());
    }

    public function testTextBelowFloatReturnsToFullWidth()
    {
        $html = new Parser();
        $html->parseHtml('<img src="logo-gray.jpg" width="60" align="left"><p>' . str_repeat('Text beside the floated logo. ', 12) . '</p><p>Next paragraph.</p>', __DIR__ . '/../../tmp/images');
        $s = $html->process()->getPage(1)->getTextStreams();
        $next = end($s);
        $this->assertEquals('Next paragraph.', $next->getTextStreams()[0]['string']);
        $this->assertEquals(60, $next->getStartX());
    }

    public function testBlocksStillBesideTallFloatStayWrapped()
    {
        $html = new Parser();
        $html->parseHtml('<img src="logo-gray.jpg" width="240" align="left"><p>A</p><p>B</p>', __DIR__ . '/../../tmp/images');
        $s = $html->process()->getPage(1)->getTextStreams();
        $this->assertGreaterThan(60, $s[0]->getStartX());
        $this->assertEquals($s[0]->getStartX(), $s[1]->getStartX());
    }

    public function testFloatDoesNotWrapTextOnLaterPages()
    {
        $html = new Parser();
        $html->parseHtml('<img src="logo-gray.jpg" width="240" align="left">' . str_repeat('<p>x</p>', 60), __DIR__ . '/../../tmp/images');
        $doc = $html->process();
        foreach ($doc->getPage(2)->getTextStreams() as $stream) {
            $this->assertEquals(60, $stream->getStartX());
        }
    }

    public function testHeightOnlyLeftFloatWrapsTextBesideIt()
    {
        $html = new Parser();
        $html->parseHtml('<img src="logo-gray.jpg" height="100" align="left"><p>Beside</p>', __DIR__ . '/../../tmp/images');
        $stream = $html->process()->getPage(1)->getTextStreams()[0];
        // logo-gray.jpg is 240 x 100 at a height of 100: text starts at its right edge
        $this->assertEquals(60 + 240, $stream->getStartX());
    }

    public function testHeightOnlyRightFloatSitsAtRightMargin()
    {
        $html = new Parser();
        $html->parseHtml('<img src="logo-gray.jpg" height="100" align="right"><p>Beside</p>', __DIR__ . '/../../tmp/images');
        $page  = $html->process()->getPage(1);
        $this->assertEquals(552 - 240, $page->getImages()[0]['x']);
        $this->assertEquals(552 - 240 - 40, $page->getTextStreams()[0]->getEdgeX());
    }

    public function testUnsizedLeftFloatWrapsTextBesideIt()
    {
        $html = new Parser();
        $html->parseHtml('<img src="logo-gray.jpg" align="left"><p>Beside</p>', __DIR__ . '/../../tmp/images');
        $page   = $html->process()->getPage(1);
        $image  = $page->getImages()[0]['image'];
        $this->assertEquals(60 + $image->getWidth(), $page->getTextStreams()[0]->getStartX());
    }

    public function testFirstFullWidthLineClearsFloatBottom()
    {
        foreach (['right', 'left'] as $align) {
            $html = new Parser();
            $html->parseHtml('<img src="logo-gray.jpg" height="60" align="' . $align . '"><p>' . str_repeat('Text beside the float. ', 30) . '</p>', __DIR__ . '/../../tmp/images');
            $page        = $html->process()->getPage(1);
            $imageBottom = $page->getImages()[0]['y'];
            $streams     = $page->getTextStreams();
            $this->assertGreaterThan(1, count($streams), $align);
            // The full-width continuation's first line, with its 12pt text above
            // the baseline, must sit below the image
            $this->assertLessThanOrEqual($imageBottom, $streams[1]->getStartY() + 12, $align);
        }
    }

    public function testDescendantSelectorApplies()
    {
        $s = Parser::parseString('<style>.note p { color: #ff0000; }</style><div class="note"><p>In</p></div><p>Out</p>')
            ->process()->getPage(1)->getTextStreams();
        $this->assertEquals(255, $s[0]->getTextStreams()[0]['color']->getR());
        $this->assertEquals(0,   $s[1]->getTextStreams()[0]['color']->getR());
    }

    public function testOneOfSeveralClassesMatches()
    {
        $s = Parser::parseString('<style>.tip { color: #0000ff; }</style><p class="callout tip">Tip</p>')
            ->process()->getPage(1)->getTextStreams();
        $this->assertEquals(255, $s[0]->getTextStreams()[0]['color']->getB());
    }

    public function testDescendantSelectorReachesInlineElements()
    {
        $s = Parser::parseString('<style>.note code { color: #ff0000; }</style><div class="note"><p>Run <code>x</code></p></div>')
            ->process()->getPage(1)->getTextStreams();
        $this->assertEquals(255, $s[0]->getTextStreams()[1]['color']->getR());
    }

    public function testMoreSpecificSelectorWins()
    {
        $s = Parser::parseString('<style>.note p { color: #ff0000; } p { color: #00ff00; }</style><div class="note"><p>In</p></div>')
            ->process()->getPage(1)->getTextStreams();
        $this->assertEquals(255, $s[0]->getTextStreams()[0]['color']->getR());
    }

    public function testInlineStyleBeatsDescendantSelector()
    {
        $s = Parser::parseString('<style>.note p { color: #ff0000; }</style><div class="note"><p style="color: #0000ff;">In</p></div>')
            ->process()->getPage(1)->getTextStreams();
        $this->assertEquals(255, $s[0]->getTextStreams()[0]['color']->getB());
    }

    public function testSimpleSelectorsStillApply()
    {
        $s = Parser::parseString('<style>p { color: #ff0000; } #x { color: #00ff00; } .y { color: #0000ff; }</style><p>A</p><p id="x">B</p><p class="y">C</p>')
            ->process()->getPage(1)->getTextStreams();
        $this->assertEquals(255, $s[0]->getTextStreams()[0]['color']->getR());
        $this->assertEquals(255, $s[1]->getTextStreams()[0]['color']->getG());
        $this->assertEquals(255, $s[2]->getTextStreams()[0]['color']->getB());
    }

    public function testTableCellDescendantSelectorApplies()
    {
        $page = Parser::parseString('<style>tr td { color: #ff0000; }</style><table><tr><td>Cell</td></tr></table>')->process()->getPage(1);
        $cell = $this->cellTexts($page)[0];
        $this->assertEquals('Cell', $cell['string']);
        $this->assertEquals(255, $cell['color']->getR());
    }

    public function testMultiLineSourceParagraphWrites()
    {
        $doc = Parser::parseString("<p>\n    First line of the source\n    second   line\n</p>")->process();
        $this->assertEquals([' First line of the source second line '], array_column($doc->getPage(1)->getTextStreams()[0]->getTextStreams(), 'string'));
        $compiler = new \Pop\Pdf\Build\Compiler();
        $compiler->finalize($doc);
        $this->assertStringStartsWith('%PDF', $compiler->getOutput());
    }

    public function testPreKeepsLinesAndIndentation()
    {
        $runs = Parser::parseString("<pre><code>if (x) {\n    y();\n}</code></pre>")->process()->getPage(1)->getTextStreams()[0]->getTextStreams();
        $this->assertEquals(['if (x) {', '    y();', '}'], array_column($runs, 'string'));
        $this->assertEquals([false, true, true], array_column($runs, 'newLine'));
        $this->assertEquals('Courier', $runs[0]['font']);
    }

    public function testPreExpandsTabsToFourColumns()
    {
        $runs = Parser::parseString("<pre>a\n\tb\nab\tc</pre>")->process()->getPage(1)->getTextStreams()[0]->getTextStreams();
        $this->assertEquals(['a', '    b', 'ab  c'], array_column($runs, 'string'));
    }

    public function testPreKeepsFirstLineIndentation()
    {
        $runs = Parser::parseString("<pre>\n    first\nsecond</pre>")->process()->getPage(1)->getTextStreams()[0]->getTextStreams();
        $this->assertEquals(['    first', 'second'], array_column($runs, 'string'));
    }

    public function testPreInsideListItemKeepsLines()
    {
        $streams = Parser::parseString("<ol><li><pre>a\nb</pre></li></ol>")->process()->getPage(1)->getTextStreams();
        $this->assertEquals(['a', 'b'], array_column($streams[0]->getTextStreams(), 'string'));
    }

    public function testLongPreLineWrapsInsideTheBox()
    {
        // One long source line of words (a single unbroken word can't wrap - it stays on its line)
        $doc = Parser::parseString('<pre>' . str_repeat('xxxx ', 60) . '</pre>')->process();
        $stream = $doc->getPage(1)->getTextStreams()[0];
        $this->assertEquals(552, $stream->getEdgeX());
        $this->assertGreaterThan(13, $stream->measureHeight($doc->getFonts())); // more than one line
    }

    public function testGenericFamilyInFontList()
    {
        $runs = Parser::parseString('<p style="font-family: Menlo, monospace;">Mono</p>')->process()->getPage(1)->getTextStreams()[0]->getTextStreams();
        $this->assertEquals('Courier', $runs[0]['font']);
    }

    public function testCalloutBoxEnclosesAllItsParagraphs()
    {
        $page  = Parser::parseString('<p>Before</p><div style="background-color: #eeeeee; padding-top: 10px; padding-bottom: 10px;"><p>One</p><p>Two</p></div>')
            ->process()->getPage(1);
        $streams = $page->getTextStreams();
        $paths   = $page->getBackgroundPaths();
        $this->assertCount(1, $paths);
        [$bottom, $top] = $this->rectSpan($paths[0]);
        // Top: above "One"'s text by its padding; bottom: below "Two"'s baseline by its padding
        $this->assertGreaterThanOrEqual($streams[1]->getStartY() + 12 + 10, $top);
        $this->assertLessThanOrEqual($streams[2]->getStartY() - 10, $bottom);
        $this->assertLessThan($streams[0]->getStartY(), $top); // "Before" is outside the box
    }

    public function testPaddingRightNarrowsTextInsideBox()
    {
        $s = Parser::parseString('<div style="border-width: 1px; padding-left: 10px; padding-right: 10px;"><p>Text</p></div>')
            ->process()->getPage(1)->getTextStreams();
        $this->assertEquals(70, $s[0]->getStartX());
        $this->assertEquals(542, $s[0]->getEdgeX());
    }

    public function testMarginsDoNotCollapseThroughBorderedBox()
    {
        // The inner <p>'s 24 margin-top stays inside the border, below its 5px padding
        $s = Parser::parseString('<p style="margin-bottom: 0;">A</p><div style="border-width: 1px; padding-top: 5px;"><p>B</p></div>')
            ->process()->getPage(1)->getTextStreams();
        $this->assertEquals(5 + 24 + 14, $s[0]->getStartY() - $s[1]->getStartY());
    }

    public function testBoxSplitsAcrossPages()
    {
        $doc = Parser::parseString('<div style="background-color: #eeeeee;">' . str_repeat('<p>Line</p>', 40) . '</div>')->process();
        $this->assertGreaterThan(1, $doc->getNumberOfPages());
        for ($i = 1; $i <= $doc->getNumberOfPages(); $i++) {
            $paths = $doc->getPage($i)->getBackgroundPaths();
            $this->assertCount(1, $paths, 'page ' . $i);
            [$bottom, $top] = $this->rectSpan($paths[0]);
            $this->assertGreaterThanOrEqual(60, $bottom, 'page ' . $i);
            $this->assertLessThanOrEqual(712, $top, 'page ' . $i);
        }
    }

    public function testTextBlockBoxFitsInlineFormattedText()
    {
        $doc    = Parser::parseString('<p style="background-color: #eeeeee;">' . str_repeat('Word <b>bold</b> ', 60) . '</p>')->process();
        $page   = $doc->getPage(1);
        $stream = $page->getTextStreams()[0];
        [$bottom, $top] = $this->rectSpan($page->getBackgroundPaths()[0]);
        // The box covers every line: from the first line's text top to the last line's baseline
        $this->assertGreaterThanOrEqual($stream->getStartY() + 12, $top);
        $this->assertLessThanOrEqual($stream->getStartY() + 12 - $stream->measureHeight($doc->getFonts()), $bottom);
    }

    /**
     * Get the [bottom, top] of a path's rectangle - its last stream, after any colour
     */
    private function rectSpan(\Pop\Pdf\Document\Page\Path $path): array
    {
        $streams = $path->getStreams();
        $rect    = end($streams);
        preg_match('/\] (\S+) (\S+) re/', $rect['stream'], $matches);
        return [(float)$rect['points'][0]['y'], (float)$rect['points'][0]['y'] + (float)$matches[2]];
    }

    public function testBlockquoteIsIndentedBothSides()
    {
        $s = Parser::parseString('<blockquote><p>Quote</p></blockquote>')->process()->getPage(1)->getTextStreams();
        $this->assertEquals(90, $s[0]->getStartX());
        $this->assertEquals(522, $s[0]->getEdgeX());
    }

    public function testChildSelectorAppliesOnlyToDirectChildren()
    {
        $s = Parser::parseString('<style>.note > p { color: #ff0000; }</style><div class="note"><p>Child</p><div><p>Grandchild</p></div></div>')
            ->process()->getPage(1)->getTextStreams();
        $this->assertEquals(255, $s[0]->getTextStreams()[0]['color']->getR());
        $this->assertEquals(0,   $s[1]->getTextStreams()[0]['color']->getR());
    }

    public function testEarlierFontInListBeatsLaterGenericFamily()
    {
        $runs = Parser::parseString('<p style="font-family: Times New Roman, monospace;">Serif</p>')->process()->getPage(1)->getTextStreams()[0]->getTextStreams();
        $this->assertEquals('TimesNewRoman', $runs[0]['font']);
    }

    public function testPreTableCellKeepsLines()
    {
        $page  = Parser::parseString("<table><tr><td style=\"white-space: pre;\">line one\n    line two</td><td>a\n   b</td></tr></table>")->process()->getPage(1);
        $cells = $page->getTextStreams();
        $this->assertEquals(['line one', '    line two'], array_column($cells[0]->getTextStreams(), 'string'));
        $this->assertEquals([false, true], array_column($cells[0]->getTextStreams(), 'newLine'));
        $this->assertEquals(['a b'], array_column($cells[1]->getTextStreams(), 'string'));
    }

    public function testMultiLineSourceTextInFormWrites()
    {
        $doc   = Parser::parseString("<form><label>\n    Your\n    name\n</label><input type=\"text\" name=\"n\"></form>")->process();
        $texts = array_map(fn($t) => $t['text']->getString(), $doc->getPage(1)->getText());
        $this->assertEquals(['Your name'], $texts);
        $compiler = new \Pop\Pdf\Build\Compiler();
        $compiler->finalize($doc);
        $this->assertStringStartsWith('%PDF', $compiler->getOutput());
    }

    public function testBoxPaintsUnderNestedBoxes()
    {
        $page = Parser::parseString('<div style="background-color: #dddddd;"><p>Outer</p><div style="background-color: #00ff00;"><p>Inner</p></div></div>')
            ->process()->getPage(1);
        $this->assertFalse($page->hasPaths());
        $fills = array_map(fn($p) => trim($p->getStreams()[0]['stream']), $page->getBackgroundPaths());
        // The outer (grey) box is under the inner (green) one
        $this->assertCount(2, $fills);
        $this->assertStringStartsWith('0.87 0.87 0.87', $fills[0]);
        $this->assertStringStartsWith('0 1 0', $fills[1]);
    }

    public function testBoxPaintsUnderCellsBulletsAndImages()
    {
        $html = new Parser();
        $html->parseHtml('<div style="background-color: #dddddd;"><ul><li>Item</li></ul><table><tr><td style="background-color: #ff0000;">Cell</td></tr></table><img src="logo-rgb.jpg" width="100"></div>', __DIR__ . '/../../tmp/images');
        $page = $html->process()->getPage(1);
        $this->assertCount(1, $page->getBackgroundPaths());
        // The cell's box and the bullet stay in the page's paths, painted over the background
        $this->assertGreaterThanOrEqual(2, count($page->getPaths()));
        $this->assertCount(1, $page->getImages());
    }

    public function testPreKeepsLinesAcrossInlineTags()
    {
        $runs = Parser::parseString("<pre><code><span>if</span> (x) {\n    <span>y</span>();\n}</code></pre>")->process()->getPage(1)->getTextStreams()[0]->getTextStreams();
        $lines = [];
        foreach ($runs as $run) {
            if ($run['newLine'] || empty($lines)) {
                $lines[] = '';
            }
            $lines[count($lines) - 1] .= $run['string'];
        }
        $this->assertEquals(['if (x) {', '    y();', '}'], $lines);
    }

    public function testPreRunsAreAddedPreformatted()
    {
        $runs = Parser::parseString('<pre>foo<b>bar</b></pre><p>a <b>b</b></p>')->process()->getPage(1)->getTextStreams();
        $this->assertEquals([true, true], array_column($runs[0]->getTextStreams(), 'preformatted'));
        $this->assertEquals([false, false], array_column($runs[1]->getTextStreams(), 'preformatted'));
    }

    public function testHeadingBookmarksAreOffByDefault()
    {
        $doc = Parser::parseString('<h1>Title</h1><p>Text</p>')->process();
        $this->assertFalse($doc->hasBookmarks());
    }

    public function testHeadingBookmarksNestByLevel()
    {
        $html = new Parser();
        $html->setBookmarkHeadings(2)->parseHtml('<h2>Before</h2><h1>One</h1><h2>One A</h2><h3>Deep</h3><h2>One B</h2><h1>Two</h1>');
        $marks = $html->process()->getBookmarks();
        $this->assertEquals(['Before', 'One', 'Two'], array_map(fn($b) => $b->getTitle(), $marks));
        $this->assertEquals(['One A', 'One B'], array_map(fn($b) => $b->getTitle(), $marks[1]->getChildren()));
        $this->assertFalse($marks[1]->getChildren()[0]->hasChildren()); // h3 is past the level setting
    }

    public function testHeadingBookmarkWithSkippedLevel()
    {
        $html = new Parser();
        $html->setBookmarkHeadings(3)->parseHtml('<h1>Top</h1><h3>Skipped to three</h3>');
        $marks = $html->process()->getBookmarks();
        $this->assertCount(1, $marks);
        $this->assertEquals('Skipped to three', $marks[0]->getChildren()[0]->getTitle());
    }

    public function testHeadingBookmarkTitleAndTarget()
    {
        $html = new Parser();
        $html->setBookmarkHeadings(1)->parseHtml("<h1>\n  Install <code>pop</code>\n</h1>");
        $mark = $html->process()->getBookmarks()[0];
        $this->assertEquals('Install pop', $mark->getTitle());
        $this->assertEquals(1, $mark->getPage());
        $this->assertEquals(712, $mark->getY()); // the top of the text area; a page-top margin is dropped
    }

    public function testHeadingBookmarkFollowsHeadingToNextPage()
    {
        $html = new Parser();
        $html->setBookmarkHeadings(1)->parseHtml(str_repeat('<p>para</p>', 17) . '<h1>Late</h1>');
        $doc  = $html->process();
        $mark = $doc->getBookmarks()[0];
        $this->assertEquals(2, $mark->getPage());
        $this->assertEquals(712, $mark->getY());
    }

    public function testEmptyHeadingGetsNoBookmark()
    {
        $html = new Parser();
        $html->setBookmarkHeadings(6)->parseHtml('<h2> </h2><h2>Real</h2>');
        $this->assertEquals(['Real'], array_map(fn($b) => $b->getTitle(), $html->process()->getBookmarks()));
    }

    public function testBadBookmarkHeadingLevelThrows()
    {
        $this->expectException(\Pop\Pdf\Build\Html\Exception::class);
        (new Parser())->setBookmarkHeadings(7);
    }

    public function testGetBookmarkHeadings()
    {
        $html = new Parser();
        $this->assertEquals(0, $html->getBookmarkHeadings());
        $this->assertEquals(3, $html->setBookmarkHeadings(3)->getBookmarkHeadings());
    }

    public function testExternalLinkIsClickable()
    {
        $page = Parser::parseString('<p>Read the <a href="https://www.popphp.org/">guide</a> now.</p>')->process()->getPage(1);
        $annotations = $page->getAnnotations();
        $this->assertCount(1, $annotations);
        $url = $annotations[0]['annotation'];
        $this->assertInstanceOf(\Pop\Pdf\Document\Page\Annotation\Url::class, $url);
        $this->assertEquals('https://www.popphp.org/', $url->getUrl());
        $this->assertEquals(0, $url->getBorderWidth());
        $lead = (new \Pop\Pdf\Document\Font('Arial'))->getStringWidth('Read the ', 12);
        $this->assertEqualsWithDelta(60 + $lead, $annotations[0]['x'], 0.01);
    }

    public function testMailtoLinkIsExternal()
    {
        $page = Parser::parseString('<p><a href="mailto:team@example.com">Email</a></p>')->process()->getPage(1);
        $this->assertEquals('mailto:team@example.com', $page->getAnnotations()[0]['annotation']->getUrl());
    }

    public function testWrappedLinkGetsABoxPerLine()
    {
        $page = Parser::parseString('<p>' . str_repeat('Lead text. ', 9) . '<a href="https://example.com/">' . str_repeat('link words ', 10) . '</a></p>')
            ->process()->getPage(1);
        $this->assertGreaterThan(1, count($page->getAnnotations()));
    }

    public function testLinkAcrossPageBreakGetsBoxOnEachPage()
    {
        $doc = Parser::parseString(str_repeat('<p>Filler</p>', 16) . '<p><a href="https://example.com/">' . str_repeat('link words ', 60) . '</a></p>')->process();
        $this->assertNotEmpty($doc->getPage(1)->getAnnotations());
        $this->assertNotEmpty($doc->getPage(2)->getAnnotations());
    }

    public function testLinkWithFormattingInsideIsOneLink()
    {
        $page = Parser::parseString('<p><a href="https://example.com/">plain <b>bold</b></a></p>')->process()->getPage(1);
        $this->assertCount(1, $page->getAnnotations());   // one line, one box spanning both runs
    }

    public function testEmptyHrefIsNotALink()
    {
        $page = Parser::parseString('<p><a href="">x</a> <a href="#">y</a> <a>z</a></p>')->process()->getPage(1);
        $this->assertEmpty($page->getAnnotations());
    }

    public function testIdLinkJumpsToElement()
    {
        $doc  = Parser::parseString('<p><a href="#later">Jump</a></p>' . str_repeat('<p>Filler</p>', 20) . '<h2 id="later">Later</h2>')->process();
        $link = $doc->getPage(1)->getAnnotations()[0]['annotation'];
        $this->assertInstanceOf(\Pop\Pdf\Document\Page\Annotation\Link::class, $link);
        $this->assertEquals(2, $link->getPageTarget());
        $this->assertEquals(0, $link->getBorderWidth());
    }

    public function testForwardIdLinkResolves()
    {
        $doc  = Parser::parseString('<p><a href="#end">To the end</a></p><p id="end">End</p>')->process();
        $link = $doc->getPage(1)->getAnnotations()[0]['annotation'];
        $this->assertEquals(1, $link->getPageTarget());
        $this->assertEquals(712 - 14 - 24, $link->getYTarget());   // below the first paragraph's line and its margin
    }

    public function testIdOnContainerTargetsFirstContent()
    {
        $doc    = Parser::parseString('<p><a href="#box">Box</a></p><div id="box"><p>Inside</p></div>')->process();
        $link   = $doc->getPage(1)->getAnnotations()[0]['annotation'];
        $inside = $doc->getPage(1)->getTextStreams()[1];
        $this->assertEqualsWithDelta($inside->getStartY() + 1.2 + 12, $link->getYTarget(), 0.01);
    }

    public function testIdOnInlineElementTargetsItsBlock()
    {
        $doc    = Parser::parseString('<p><a href="#word">Go</a></p><p>Some <span id="word">word</span></p>')->process();
        $link   = $doc->getPage(1)->getAnnotations()[0]['annotation'];
        $block  = $doc->getPage(1)->getTextStreams()[1];
        $this->assertEqualsWithDelta($block->getStartY() + 1.2 + 12, $link->getYTarget(), 0.01);
    }

    public function testNamedAnchorIsATarget()
    {
        $doc = Parser::parseString('<p><a href="#n">Go</a></p><p><a name="n"></a>Here</p>')->process();
        $this->assertCount(1, $doc->getPage(1)->getAnnotations());
    }

    public function testMissingTargetLeavesPlainText()
    {
        $doc = Parser::parseString('<p><a href="#nowhere">Broken</a> <a href="other.html">Other</a></p>')->process();
        $this->assertEmpty($doc->getPage(1)->getAnnotations());
        $this->assertEquals('Broken', $doc->getPage(1)->getTextStreams()[0]->getTextStreams()[0]['string']);
    }

    public function testLinkToLaterParsedFileResolves()
    {
        $dir  = __DIR__ . '/../../tmp/html/links';
        $html = new Parser();
        $html->parseHtmlFile($dir . '/one.html');
        $html->process();
        $html->parseHtmlFile($dir . '/two.html');
        $doc   = $html->process();
        $links = array_map(fn($a) => $a['annotation'], $doc->getPage(1)->getAnnotations());
        $this->assertCount(2, $links);
        $this->assertGreaterThan(1, $links[0]->getPageTarget());   // the h2, a page or more into two.html
        // two.html's start: it continues on page 1, below one.html's paragraph and its margin
        $this->assertEquals(1, $links[1]->getPageTarget());
        $this->assertEquals(712 - 14 - 24, $links[1]->getYTarget());
    }

    public function testStringHtmlLinkToFileStaysPlain()
    {
        $html = new Parser();
        $html->parseHtml('<p><a href="two.html">Two</a></p>');
        $html->process();
        $html->parseHtmlFile(__DIR__ . '/../../tmp/html/links/two.html');
        $this->assertEmpty($html->process()->getPage(1)->getAnnotations());
    }

    public function testIdOnTableThatMovesToNextPageTargetsItsPage()
    {
        $doc  = Parser::parseString('<p><a href="#tbl">to table</a></p>' . str_repeat('<p>Filler</p>', 17) .
            '<table id="tbl"><tr><td>cell a</td><td>cell b</td></tr></table>')->process();
        $link = $doc->getPage(1)->getAnnotations()[0]['annotation'];
        $this->assertEquals(2, $link->getPageTarget());
        $this->assertGreaterThan(60, $link->getYTarget());
    }

    public function testIdOnFormThatMovesToNextPageTargetsItsPage()
    {
        $doc  = Parser::parseString('<p><a href="#frm">to form</a></p>' . str_repeat('<p>Filler</p>', 17) .
            '<form id="frm"><input type="text" name="name"></form>')->process();
        $link = $doc->getPage(1)->getAnnotations()[0]['annotation'];
        $this->assertEquals(2, $link->getPageTarget());
        $this->assertGreaterThan(60, $link->getYTarget());
    }

    public function testJavascriptLinkStaysPlainText()
    {
        $page = Parser::parseString('<p><a href="javascript:alert(1)">x</a> <a href="JavaScript:void(0)">y</a></p>')->process()->getPage(1);
        $this->assertEmpty($page->getAnnotations());
    }

    public function testEmIsItalic()
    {
        $doc = Parser::parseString('<p>Plain <em>slanted</em></p>')->process();
        $this->assertEquals('Arial,Italic', $this->runFont($doc, 'slanted'));
        $this->assertEquals('Arial', $this->runFont($doc, 'Plain'));
    }

    public function testStrongEmIsBoldItalic()
    {
        $doc = Parser::parseString('<p><strong>Both <em>styles</em></strong></p>')->process();
        $this->assertEquals('Arial,BoldItalic', $this->runFont($doc, 'styles'));
    }

    public function testNumberWeightPicksBold()
    {
        $doc = Parser::parseString('<p style="font-weight: 600">Heavy</p><p style="font-weight: 500">Medium</p>')->process();
        $this->assertEquals('Arial,Bold', $this->runFont($doc, 'Heavy'));
        $this->assertEquals('Arial', $this->runFont($doc, 'Medium'));
    }

    public function testFontStyleNormalTurnsItalicOff()
    {
        $doc = Parser::parseString('<p><em>a <span style="font-style: normal">upright</span></em></p>')->process();
        $this->assertEquals('Arial', $this->runFont($doc, 'upright'));
    }

    public function testNamedWeightFaceFromCss()
    {
        $parser = new Parser(FontFaceTest::docWithFaces(['Brand-Regular', 'Brand-SemiBold']));
        $parser->parseCss('p { font-family: Brand-Regular; } strong { font-weight: 600; }');
        $parser->parseHtml('<p>Text <strong>semi</strong></p>');
        $doc = $parser->process();
        $this->assertEquals('Brand-SemiBold', $this->runFont($doc, 'semi'));
        $this->assertEquals('Brand-Regular', $this->runFont($doc, 'Text'));
    }

    public function testItalicInheritsThroughWeights()
    {
        $parser = new Parser(FontFaceTest::docWithFaces(['Brand-Regular', 'Brand-SemiBold', 'Brand-Bold', 'Brand-BoldItalic']));
        $parser->parseCss('p { font-family: Brand-Regular; font-weight: 600; }');
        $parser->parseHtml('<p>Semi <strong>bold <em>both</em></strong></p>');
        $doc = $parser->process();
        $this->assertEquals('Brand-SemiBold', $this->runFont($doc, 'Semi'));
        $this->assertEquals('Brand-BoldItalic', $this->runFont($doc, 'both'));
    }

    /**
     * The font of the first text-stream run whose string contains a word
     */
    protected function runFont(Document $doc, string $word): ?string
    {
        for ($p = 1; $p <= $doc->getNumberOfPages(); $p++) {
            foreach ($doc->getPage($p)->getTextStreams() as $stream) {
                foreach ($stream->getTextStreams() as $run) {
                    if (str_contains($run['string'], $word)) {
                        return $run['font'];
                    }
                }
            }
        }
        return null;
    }

    public function testBolderIsRelativeToTheInheritedWeight()
    {
        // 300 inherited: bolder is 400, however many rules say bolder - not 700 from stacking them
        $parser = Parser::parseString(
            '<style>.a { font-weight: bolder; }</style>' .
            '<p style="font-weight: 300">Light <span class="a" style="font-weight: bolder">once</span></p>'
        );
        $this->assertEquals('Arial', $this->runFont($parser->process(), 'once'));
    }

    public function testBAndIAreBoldAndItalic()
    {
        $doc = Parser::parseString('<p><b>heavy</b> and <i>slanted</i></p>')->process();
        $this->assertEquals('Arial,Bold', $this->runFont($doc, 'heavy'));
        $this->assertEquals('Arial,Italic', $this->runFont($doc, 'slanted'));
    }

    public function testBodyFontIsInherited()
    {
        $parser = new Parser();
        $parser->parseCss('body { font-family: Courier; } h2 { font-weight: 500; }');
        $parser->parseHtml('<html><body><h1>Title</h1><h2>Sub</h2><p>Text</p><ul><li>Item</li></ul></body></html>');
        $doc = $parser->process();
        $this->assertEquals('Courier', $this->runFont($doc, 'Text'));
        $this->assertEquals('Courier', $this->runFont($doc, 'Item'));
        $this->assertEquals('Courier-Bold', $this->runFont($doc, 'Title'));
        $this->assertEquals('Courier', $this->runFont($doc, 'Sub'));
    }

    public function testHtmlFontIsInheritedThroughBody()
    {
        $parser = new Parser();
        $parser->parseCss('html { font-family: Courier; } body { color: #ff0000; }');
        $parser->parseHtml('<html><body><p>Text</p></body></html>');
        $this->assertEquals('Courier', $this->runFont($parser->process(), 'Text'));
    }

    public function testSelectorsMatchHtmlAndBodyAsAncestors()
    {
        $parser = new Parser();
        $parser->parseCss('body p { font-family: Courier; } body > h2 { font-family: TimesNewRoman; } html .x { font-weight: bold; }');
        $parser->parseHtml('<html><body><h2>Head</h2><p>Text <span class="x">x-word</span></p><div><h2>Nested</h2></div></body></html>');
        $doc = $parser->process();
        $this->assertEquals('Courier', $this->runFont($doc, 'Text'));
        $this->assertEquals('TimesNewRoman,Bold', $this->runFont($doc, 'Head'));
        $this->assertEquals('Arial,Bold', $this->runFont($doc, 'Nested'));   // not a child of body
        $this->assertEquals('Courier-Bold', $this->runFont($doc, 'x-word'));
    }

    public function testPercentWidthIsOfTheContainingBlock()
    {
        $html = new Parser();
        $html->parseHtml('<img src="logo-rgb.jpg" width="50%">', __DIR__ . '/../../tmp/images');
        $image = $html->process()->getPage(1)->getImages()[0]['image'];
        $this->assertEqualsWithDelta(246, $image->getResizedWidth(), 0.5);   // half of 492, not of 612
    }

    public function testMaxWidthShrinksAWideImage()
    {
        $html = new Parser();
        $html->parseCss('img { max-width: 100%; }');
        $html->parseHtml('<img src="logo-rgb.jpg" width="700">', __DIR__ . '/../../tmp/images');
        $image = $html->process()->getPage(1)->getImages()[0]['image'];
        $this->assertEqualsWithDelta(492, $image->getResizedWidth(), 0.5);
        $this->assertEqualsWithDelta(205, $image->getResizedHeight(), 0.5);   // proportions kept
    }

    public function testMaxWidthInPixelsAndANarrowImage()
    {
        $html = new Parser();
        $html->parseCss('.a { max-width: 100px; } .b { max-width: 100%; }');
        $html->parseHtml('<img class="a" src="logo-rgb.jpg"><img class="b" src="logo-rgb.jpg">', __DIR__ . '/../../tmp/images');
        $images = $html->process()->getPage(1)->getImages();
        $this->assertEqualsWithDelta(100, $images[0]['image']->getResizedWidth(), 0.5);
        $this->assertNull($images[1]['image']->getResizedWidth());   // 240 fits: left as it is
    }

    public function testMaxWidthInAListItemUsesItsNarrowerBlock()
    {
        $html = new Parser();
        $html->parseCss('img { max-width: 100%; }');
        $html->parseHtml('<ul><li><img src="logo-rgb.jpg" width="700"></li></ul>', __DIR__ . '/../../tmp/images');
        $image = $html->process()->getPage(1)->getImages()[0]['image'];
        $this->assertEqualsWithDelta(462, $image->getResizedWidth(), 0.5);   // 492 less the list's 30 indent
    }

    public function testImageThatDoesNotFitMovesToNextPage()
    {
        $html = new Parser();
        $html->parseHtml(str_repeat('<p>Filler</p>', 16) . '<img src="logo-rgb.jpg">', __DIR__ . '/../../tmp/images');
        $doc = $html->process();
        $this->assertEmpty($doc->getPage(1)->getImages());
        $this->assertEquals(712 - 100, $doc->getPage(2)->getImages()[0]['y']);
    }

    public function testImageTallerThanAPageShrinksToFit()
    {
        $html = new Parser();
        $html->parseHtml('<img src="logo-rgb.jpg" style="height: 1000px">', __DIR__ . '/../../tmp/images');
        $doc   = $html->process();
        $entry = $doc->getPage(1)->getImages()[0];
        $this->assertEqualsWithDelta(652, $entry['image']->getResizedHeight(), 0.5);
        $this->assertEqualsWithDelta(60, $entry['y'], 0.5);
    }

    public function testImageMovedToNextPageTakesItsTarget()
    {
        $html = new Parser();
        $html->parseHtml('<p><a href="#pic">pic</a></p>' . str_repeat('<p>Filler</p>', 15) . '<img id="pic" src="logo-rgb.jpg">', __DIR__ . '/../../tmp/images');
        $doc  = $html->process();
        $link = $doc->getPage(1)->getAnnotations()[0]['annotation'];
        $this->assertEquals(2, $link->getPageTarget());
        $this->assertEquals(712, $link->getYTarget());
    }

    public function testNamedPagesLinkBySiteAddress()
    {
        $html = new Parser();
        $html->parseHtml('<p><a href="/orders/creating-orders#totals">Totals</a> <a href="/orders/creating-orders">Page</a></p>', null, '/index');
        $html->process();
        $html->parseHtml(str_repeat('<p>Filler</p>', 30) . '<h2 id="totals">Totals</h2>', null, '/orders/creating-orders');
        $doc   = $html->process();
        $links = array_map(fn($a) => $a['annotation'], $doc->getPage(1)->getAnnotations());
        $this->assertCount(2, $links);
        $this->assertGreaterThan(1, $links[0]->getPageTarget());
        $this->assertEquals(1, $links[1]->getPageTarget());
        $this->assertEquals(712 - 14 - 24, $links[1]->getYTarget());   // the page starts below /index's paragraph
    }

    public function testNamedPageLinksBackToAnEarlierPage()
    {
        $html = new Parser();
        $html->parseHtml('<h2 id="top">Top</h2>', null, '/a');
        $html->process();
        $html->parseHtml('<p><a href="/a#top">Back</a></p>', null, '/b');
        $doc  = $html->process();
        $link = $doc->getPage(1)->getAnnotations()[0]['annotation'];
        $this->assertEquals(1, $link->getPageTarget());
        $this->assertEquals(712, $link->getYTarget());
    }

    public function testPageNameWinsOverFile()
    {
        $dir  = __DIR__ . '/../../tmp/html/links';
        $html = new Parser();
        $html->parseHtmlFile($dir . '/one.html');   // links to two.html#setup and two.html
        $html->process();
        $html->parseHtml('<p id="setup">Named</p>', null, 'two.html');
        $html->process();
        $html->parseHtmlFile($dir . '/two.html');
        $doc   = $html->process();
        $links = array_map(fn($a) => $a['annotation'], $doc->getPage(1)->getAnnotations());
        $this->assertCount(2, $links);
        foreach ($links as $link) {
            $this->assertEquals(1, $link->getPageTarget());
            $this->assertEquals(712 - 14 - 24, $link->getYTarget());   // the named page, not the file further on
        }
    }

    public function testUnnamedStringLinkToSiteAddressStaysPlain()
    {
        $html = new Parser();
        $html->parseHtml('<p><a href="/nowhere">Nowhere</a></p>');
        $this->assertEmpty($html->process()->getPage(1)->getAnnotations());
    }

    public function testPlainCellGeometryIsUnchanged()
    {
        $long = str_repeat('A much longer cell that wraps onto more lines ', 3);
        $doc  = Parser::parseString('<table><tr><td>Short label here</td><td>' . $long . '</td></tr>' .
            '<tr><td>Beta</td><td>Row</td></tr></table><p>After</p>')->process();
        // Each baseline sits a cell line's half leading (1) and font size (10) below its row's top
        $this->assertEqualsWithDelta([60, 701], $this->textStart($doc, 'Short'), 0.01);
        // The long column can't fit unwrapped, so the first gets its longest word and a share of the
        // rest by how much more each could use: 56.46 of the 492 (worked out by hand from the widths)
        $this->assertEqualsWithDelta([116.461571686518, 701], $this->textStart($doc, 'A much'), 0.01);
        // Rows are two of a cell's 12pt lines (1.2 x 10) tall
        $this->assertEqualsWithDelta([60, 677], $this->textStart($doc, 'Beta'), 0.01);
        $this->assertEqualsWithDelta([116.461571686518, 677], $this->textStart($doc, 'Row'), 0.01);
        $this->assertEqualsWithDelta([60, 630.8], $this->textStart($doc, 'After'), 0.01);
    }

    public function testLinkInCellIsClickable()
    {
        $page = Parser::parseString('<table><tr><td>See <a href="https://example.com/">the site</a></td><td>Other</td></tr></table>')
            ->process()->getPage(1);
        $this->assertCount(1, $page->getAnnotations());
        $this->assertEquals('https://example.com/', $page->getAnnotations()[0]['annotation']->getUrl());
    }

    public function testLinkInCellIsBlue()
    {
        $doc   = Parser::parseString('<table><tr><td>See <a href="https://example.com/">the site</a></td></tr></table>')->process();
        $color = $this->runColor($doc, 'the site');
        $this->assertEquals([0, 0, 255], [$color->getR(), $color->getG(), $color->getB()]);
    }

    public function testBoldAndCodeInCell()
    {
        $doc = Parser::parseString('<table><tr><td><b>Heavy</b> and <code>mono</code></td></tr></table>')->process();
        $this->assertEquals('Arial,Bold', $this->runFont($doc, 'Heavy'));
        $this->assertEquals('Courier', $this->runFont($doc, 'mono'));
    }

    public function testWrappedLinkInCellGetsABoxPerLine()
    {
        $doc  = Parser::parseString('<table><tr><td><a href="https://example.com/">' . str_repeat('link words ', 8) . '</a></td>' .
            '<td>' . str_repeat('Other text that fills the rest of the table. ', 3) . '</td></tr></table>')->process();
        $page  = $doc->getPage(1);
        $boxes = $page->getAnnotations();
        $right = $this->textStart($doc, 'Other')[0];
        $this->assertGreaterThan(1, count($boxes));
        foreach ($boxes as $box) {
            $this->assertGreaterThanOrEqual(60, $box['x']);
            $this->assertLessThanOrEqual($right, $box['x'] + $box['annotation']->getWidth());
        }
    }

    public function testIdInCellTargetsItsRow()
    {
        $doc  = Parser::parseString('<p><a href="#cell">to cell</a></p>' . str_repeat('<p>Filler</p>', 16) .
            '<table><tr><td>Row <span id="cell">c</span></td></tr></table>')->process();
        $link = $doc->getPage(1)->getAnnotations()[0]['annotation'];
        $this->assertEquals(2, $link->getPageTarget());
        $this->assertEquals(712, $link->getYTarget());
    }

    /**
     * Where the text that starts with a word starts - as page text, or as a text stream's first run
     */
    protected function textStart(Document $doc, string $word): ?array
    {
        for ($p = 1; $p <= $doc->getNumberOfPages(); $p++) {
            foreach ($doc->getPage($p)->getText() as $text) {
                if (str_starts_with($text['text']->getString(), $word)) {
                    return [$text['x'], $text['y']];
                }
            }
            foreach ($doc->getPage($p)->getTextStreams() as $stream) {
                if (str_starts_with($stream->getTextStreams()[0]['string'] ?? '', $word)) {
                    return [$stream->getStartX(), $stream->getStartY()];
                }
            }
        }
        return null;
    }

    /**
     * The colour of the first text-stream run whose string contains a word
     */
    protected function runColor(Document $doc, string $word): mixed
    {
        for ($p = 1; $p <= $doc->getNumberOfPages(); $p++) {
            foreach ($doc->getPage($p)->getTextStreams() as $stream) {
                foreach ($stream->getTextStreams() as $run) {
                    if (str_contains($run['string'], $word)) {
                        return $run['color'];
                    }
                }
            }
        }
        return null;
    }

    /**
     * Each text stream on a page - a table cell, or a block of text - with its first line's start
     * and its first run's colour
     */
    protected function cellTexts(\Pop\Pdf\Document\Page $page): array
    {
        $texts = [];
        foreach ($page->getTextStreams() as $stream) {
            $runs    = $stream->getTextStreams();
            $texts[] = [
                'string' => implode(' ', array_column($runs, 'string')),
                'x'      => $stream->getStartX(),
                'y'      => $stream->getStartY(),
                'color'  => $runs[0]['color'] ?? null
            ];
        }
        return $texts;
    }

    public function testCellTextNeverRunsIntoTheNextRow()
    {
        // A table where a line fills a cell to its edge: the row is measured with the same layout it's drawn with
        $html = '<style>td{padding:3px;font-size:8px}</style><table border="1"><tr><td width="62">$19.99 dolor lorem $19.99</td><td width="129">WWW iii W iii x.y $19.99</td><td width="123">WWW lorem lorem a ipsum iii lorem WWW dolor ipsum W the x.y</td></tr><tr><td>W iii mmmm x.y mmmm sit to the WWW Hello</td><td>dolor a a x.y lorem W $19.99 WWW x.y</td><td>$19.99 to W x.y a dolor longerword W lorem</td></tr><tr><td>lorem lorem lorem W $19.99 to amet, lorem sit Hello a Hello dolor</td><td>lorem x.y longerword W x.y WWW WWW amet,</td><td>a amet, $19.99 a iii the to lorem Hello $19.99 amet,</td></tr><tr><td>iii Hello W lorem ipsum iii W lorem iii to amet, sit mmmm lorem</td><td>sit sit iii to sit WWW WWW ipsum amet, ipsum</td><td>amet, W</td></tr><tr><td>x.y lorem sit</td><td>to a Hello mmmm W</td><td>W sit ipsum dolor Hello W to mmmm $19.99 $19.99 lorem lorem</td></tr><tr><td>a WWW ipsum</td><td>lorem the dolor WWW mmmm iii a longerword mmmm sit W lorem</td><td>Hello ipsum W the dolor dolor</td></tr><tr><td></td><td>a $19.99 longerword longerword</td><td>a lorem sit sit</td></tr><tr><td>iii the WWW</td><td>longerword lorem a a sit mmmm dolor sit x.y dolor ipsum the amet, mmmm</td><td>dolor ipsum longerword ipsum x.y amet, dolor amet, WWW iii</td></tr><tr><td>WWW the sit W $19.99 lorem WWW amet,</td><td>x.y amet, Hello mmmm longerword dolor to a x.y Hello lorem x.y</td><td>ipsum dolor dolor dolor</td></tr><tr><td>dolor iii to lorem lorem</td><td>Hello dolor Hello iii mmmm longerword W to the the x.y ipsum ipsum</td><td>sit ipsum the lorem x.y WWW the the WWW longerword</td></tr><tr><td>W ipsum x.y sit longerword iii ipsum amet, x.y amet, W x.y mmmm W</td><td>mmmm x.y a to a</td><td>longerword</td></tr><tr><td>longerword sit to mmmm lorem W a amet,</td><td>lorem a</td><td>$19.99 WWW to a</td></tr></table>';
        $doc  = Parser::parseString($html)->process();
        $fonts   = $doc->getFonts();
        $columns = [];
        foreach ($doc->getPage(1)->getTextStreams() as $stream) {
            $boxes = $stream->getRunBoxes(array_keys($stream->getTextStreams()), $fonts);
            $columns[(string)round($stream->getStartX(), 2)][] = [
                'top'    => max(array_map(fn($b) => $b['y'] + $b['height'], $boxes)),
                'bottom' => min(array_column($boxes, 'y'))
            ];
        }
        foreach ($columns as $cells) {
            usort($cells, fn($a, $b) => $b['top'] <=> $a['top']);
            for ($i = 1; $i < count($cells); $i++) {
                // The cell's last line ends above the first line of the cell below it
                $this->assertGreaterThanOrEqual($cells[$i]['top'], $cells[$i - 1]['bottom']);
            }
        }
    }

    public function testCellLineThatExactlyFillsItsWidthStaysOnOneLine()
    {
        // 11 Courier characters at 10pt are exactly 66 wide - the old cell layout kept them on one line
        $doc    = Parser::parseString('<table><tr><td style="width: 66px; font-family: Courier;">aaaaa bbbbb</td>' .
            '<td>Other</td></tr></table>')->process();
        $stream = $doc->getPage(1)->getTextStreams()[0];
        $boxes  = $stream->getRunBoxes(array_keys($stream->getTextStreams()), $doc->getFonts());
        $this->assertCount(1, array_unique(array_column($boxes, 'y')));
    }

    public function testImageMovedToNextPageTakesItsBoxWithIt()
    {
        $html = new Parser();
        $html->parseHtml(str_repeat('<p>Filler</p>', 16) . '<div style="background-color: #cccccc;"><img src="logo-rgb.jpg"></div>',
            __DIR__ . '/../../tmp/images');
        $doc = $html->process();
        $this->assertFalse($doc->getPage(1)->hasBackgroundPaths());   // no empty slice left behind
        $this->assertTrue($doc->getPage(2)->hasBackgroundPaths());
    }

    public function testSizedImagesKeepTheirPixels()
    {
        // A width attribute, CSS width and height, max-width, and shrinking to fit a page all change only the size on the page
        $html = new Parser();
        $html->parseCss('.w { width: 120px; } .h { height: 50px; } .m { max-width: 100px; }');
        $html->parseHtml('<img src="logo-rgb.jpg" width="100"><img class="w" src="logo-rgb.jpg"><img class="h" src="logo-rgb.jpg">' .
            '<img class="m" src="logo-rgb.jpg"><img src="logo-rgb.jpg" style="height: 1000px">', __DIR__ . '/../../tmp/images');
        $doc    = $html->process();
        $images = [];
        for ($p = 1; $p <= $doc->getNumberOfPages(); $p++) {
            $images = array_merge($images, array_column($doc->getPage($p)->getImages(), 'image'));
        }
        $this->assertCount(5, $images);
        foreach ($images as $image) {
            $this->assertTrue($image->isPreserveResolution());
        }
    }

    public function testSizedImageIsEmbeddedAtItsOwnResolution()
    {
        $html = new Parser();
        $html->parseHtml('<img src="logo-rgb.jpg" width="100">', __DIR__ . '/../../tmp/images');
        $doc = $html->process();
        $doc->setCompression(false);
        $pdf = (string)$doc;
        $this->assertMatchesRegularExpression('/\/Subtype \/Image\s+\/Width 240\s+\/Height 100/', $pdf);
    }

    /**
     * The text a one-page document prints, its drawn strings joined as drawn (standard fonts)
     */
    protected function printedText(Document $doc): string
    {
        $doc->setCompression(false);
        preg_match_all('/\(((?:[^()\\\\]|\\\\.)*)\)Tj/s', (string)$doc, $matches);
        return mb_convert_encoding(stripcslashes(implode('', $matches[1])), 'UTF-8', 'Windows-1252');
    }

    public function testSpaceBeforePunctuationAfterInlineElementIsKept()
    {
        foreach (['strong', 'em'] as $tag) {
            foreach (['(', '[', '"', "\u{201C}", '-', "\u{2014}", '&amp;', '$', '/', '#', '*'] as $char) {
                $doc     = Parser::parseString("<p>X <{$tag}>B</{$tag}> {$char}z</p>")->process();
                $printed = html_entity_decode($char);
                $this->assertSame("X B {$printed}z", $this->printedText($doc), "<{$tag}> then {$printed}");
            }
        }
    }

    public function testNoSpaceIsAddedWhereTheHtmlHasNone()
    {
        $this->assertSame('see (B)', $this->printedText(Parser::parseString('<p>see (<b>B</b>)</p>')->process()));
        $this->assertSame('foobarbaz', $this->printedText(Parser::parseString('<p>foo<b>bar</b>baz</p>')->process()));
    }

    public function testSpaceBetweenInlineElementsIsKept()
    {
        $this->assertSame('A B', $this->printedText(Parser::parseString('<p><b>A</b> <b>B</b></p>')->process()));
    }

    public function testWhitespaceBetweenBlocksAddsNothing()
    {
        $spaced = Parser::parseString("<div>\n  <p>A</p>\n  <p>B</p>\n</div>\n<p>C</p>")->process();
        $tight  = Parser::parseString('<div><p>A</p><p>B</p></div><p>C</p>')->process();
        $this->assertCount(count($tight->getPage(1)->getTextStreams()), $spaced->getPage(1)->getTextStreams());
        $this->assertEquals($this->textStart($tight, 'B'), $this->textStart($spaced, 'B'));
        $this->assertEquals($this->textStart($tight, 'C'), $this->textStart($spaced, 'C'));
    }

    public function testCentredTextIgnoresSourceWhitespace()
    {
        $spaced = Parser::parseString("<p style=\"text-align: center\">\n  Title\n</p>")->process();
        $tight  = Parser::parseString('<p style="text-align: center">Title</p>')->process();
        $this->assertSame($this->printedText($tight), $this->printedText($spaced));
        // Drawn at the same place
        $spaced->setCompression(false);
        $tight->setCompression(false);
        preg_match_all('/[\d.]+ [\d.]+ Tm/', (string)$spaced, $spacedAt);
        preg_match_all('/[\d.]+ [\d.]+ Tm/', (string)$tight, $tightAt);
        $this->assertNotEmpty($tightAt[0]);
        $this->assertSame($tightAt[0], $spacedAt[0]);
    }

    public function testWhitespaceBetweenListAndTableTagsAddsNothing()
    {
        $html   = "<ul>\n  <li>One</li>\n  <li>Two</li>\n</ul>\n<table>\n  <tr>\n    <td>a</td>\n    <td>b</td>\n  </tr>\n" .
            "  <tr>\n    <td>c</td>\n    <td>d</td>\n  </tr>\n</table>\n<p>End</p>";
        $spaced = Parser::parseString($html)->process();
        $tight  = Parser::parseString((string)preg_replace('/>\s+</', '><', $html))->process();
        $this->assertCount(count($tight->getPage(1)->getTextStreams()), $spaced->getPage(1)->getTextStreams());
        $this->assertCount(count($tight->getPage(1)->getPaths()), $spaced->getPage(1)->getPaths());
        foreach (['One', 'Two', 'a', 'b', 'c', 'd', 'End'] as $word) {
            $this->assertEquals($this->textStart($tight, $word), $this->textStart($spaced, $word), $word);
        }
    }

    public function testListItemWithOnlyWhitespaceDrawsNothing()
    {
        $spaced = Parser::parseString("<ol><li> </li><li>\n</li><li>B</li></ol>")->process();
        $tight  = Parser::parseString('<ol><li></li><li></li><li>B</li></ol>')->process();
        $this->assertCount(count($tight->getPage(1)->getTextStreams()), $spaced->getPage(1)->getTextStreams());
        $this->assertCount(count($tight->getPage(1)->getText()), $spaced->getPage(1)->getText());
        $this->assertEquals($this->textStart($tight, 'B'), $this->textStart($spaced, 'B'));
    }

    public function testCssPreTextHasNoSpaceAddedAtItsEdges()
    {
        $runs = Parser::parseString("<p style=\"white-space: pre\">\n  a\n  b\n</p>")->process()->getPage(1)->getTextStreams()[0]->getTextStreams();
        $this->assertEquals(['a', '  b'], array_column($runs, 'string'));

        // Spaces around inline elements inside it are kept
        $this->assertSame('x B y', $this->printedText(Parser::parseString('<p style="white-space: pre">x <b>B</b> y</p>')->process()));

        // A <pre> keeps its text exactly as written
        $runs = Parser::parseString('<pre> x </pre>')->process()->getPage(1)->getTextStreams()[0]->getTextStreams();
        $this->assertEquals([' x '], array_column($runs, 'string'));
    }

    public function testCentredHeadingWithTrailingCommentStaysCentred()
    {
        $at = [];
        foreach (["<h1 style=\"text-align: center\">\n Title\n</h1>", "<h1 style=\"text-align: center\">\n Title\n <!-- note -->\n</h1>"] as $html) {
            $doc = Parser::parseString($html)->process();
            $doc->setCompression(false);
            preg_match_all('/[\d.]+ [\d.]+ Tm/', (string)$doc, $matches);
            $at[] = $matches[0];
        }
        $this->assertNotEmpty($at[0]);
        $this->assertSame($at[0], $at[1]);
    }

    public function testThIsBoldByDefault()
    {
        $doc = Parser::parseString('<table><tr><th>Head</th></tr><tr><td>Body</td></tr></table>')->process();
        $this->assertSame('Arial,Bold', $this->runFont($doc, 'Head'));
        $this->assertSame('Arial', $this->runFont($doc, 'Body'));

        // Stylesheet rules still win
        $html = new Parser();
        $html->parseCss('th { font-weight: normal; }');
        $html->parseHtml('<table><tr><th>Head</th></tr></table>');
        $this->assertSame('Arial', $this->runFont($html->process(), 'Head'));
    }

    public function testLineHeightUnits()
    {
        $expected = ['20px' => 20, '15pt' => 15, '1.5' => 15, '1.5em' => 15, '150%' => 15, 'normal' => 12];
        foreach ($expected as $value => $points) {
            $html = new Parser();
            $html->parseCss('p { font-size: 10px; line-height: ' . $value . '; }');
            $this->assertEqualsWithDelta($points, $html->prepareNodeStyles('p')['lineHeight'], 0.001, $value);
        }
    }

    public function testLineHeightDefaultsToNormal()
    {
        $html = new Parser();
        $this->assertEqualsWithDelta(14.4, $html->prepareNodeStyles('p')['lineHeight'], 0.001);
        $this->assertEqualsWithDelta(38.4, $html->prepareNodeStyles('h1')['lineHeight'], 0.001);
    }

    public function testUnitlessLineHeightIsInheritedAsAFactor()
    {
        $html = new Parser();
        $html->parseCss('div { font-size: 10px; line-height: 2; } span { font-size: 20px; }');
        $div = $html->prepareNodeStyles('div');
        $this->assertEqualsWithDelta(20, $div['lineHeight'], 0.001);
        $this->assertEqualsWithDelta(40, $html->prepareNodeStyles('span', [], $div)['lineHeight'], 0.001);
    }

    public function testEmLineHeightIsInheritedAsPoints()
    {
        $html = new Parser();
        $html->parseCss('div { font-size: 10px; line-height: 2em; } span { font-size: 20px; }');
        $div = $html->prepareNodeStyles('div');
        $this->assertEqualsWithDelta(20, $div['lineHeight'], 0.001);
        $this->assertEqualsWithDelta(20, $html->prepareNodeStyles('span', [], $div)['lineHeight'], 0.001);
    }

    public function testFontSizeAfterLineHeightInTheSameRule()
    {
        $html = new Parser();
        $html->parseCss('p { line-height: 1.5; font-size: 20px; }');
        $this->assertEqualsWithDelta(30, $html->prepareNodeStyles('p')['lineHeight'], 0.001);
    }

    public function testSetDefaultLineHeight()
    {
        $html = new Parser();
        $html->setDefaultStyle('line-height', '1.5');
        $this->assertSame('1.5', $html->getDefaultStyle('line-height'));
        $this->assertEqualsWithDelta(18, $html->prepareNodeStyles('p')['lineHeight'], 0.001);

        $html = new Parser();
        $html->setDefaultStyle('line-height', '20px');
        $this->assertEqualsWithDelta(20, $html->prepareNodeStyles('p')['lineHeight'], 0.001);
    }

    /**
     * Parse HTML with a stylesheet and process it
     */
    protected function cssDoc(string $css, string $html): Document
    {
        $parser = new Parser();
        $parser->parseCss($css);
        $parser->parseHtml($html);
        return $parser->process();
    }

    /**
     * The baselines of a stream's lines, top first
     */
    protected function lineBaselines(Document $doc, \Pop\Pdf\Document\Page\Text\Stream $stream): array
    {
        $boxes = $stream->getRunBoxes(array_keys($stream->getTextStreams()), $doc->getFonts());
        $lines = array_values(array_unique(array_map(fn($b) => round($b['y'] + 0.2 * $b['height'], 3), $boxes)));
        rsort($lines);
        return $lines;
    }

    public function testSingleLineListItemsAreALineHeightApart()
    {
        $doc = $this->cssDoc('li { font-size: 10px; line-height: 20px; } ul { margin: 0; }', '<ul><li>S1</li><li>S2</li></ul>');
        $this->assertEqualsWithDelta(20, $this->textStart($doc, 'S1')[1] - $this->textStart($doc, 'S2')[1], 0.5);
    }

    public function testParagraphsAreLinesTimesLineHeightTall()
    {
        $doc = $this->cssDoc('p { font-size: 10px; line-height: 20px; margin: 0; }',
            '<p>One</p><p>' . str_repeat('Second paragraph words ', 40) . '</p><p>End</p>');
        $streams = $doc->getPage(1)->getTextStreams();
        $lines   = count($this->lineBaselines($doc, $streams[1]));
        $this->assertGreaterThan(1, $lines);
        $this->assertEqualsWithDelta(20 * (1 + $lines), $this->textStart($doc, 'One')[1] - $this->textStart($doc, 'End')[1], 0.5);
    }

    public function testTextIsCentredInItsLine()
    {
        $tall  = $this->cssDoc('p { font-size: 10px; line-height: 20px; margin: 0; }', '<p>Text</p>');
        $tight = $this->cssDoc('p { font-size: 10px; line-height: 10px; margin: 0; }', '<p>Text</p>');
        $this->assertEqualsWithDelta(5, $this->textStart($tight, 'Text')[1] - $this->textStart($tall, 'Text')[1], 0.5);
    }

    public function testParagraphAcrossPagesEndsAtItsLastLine()
    {
        $words = [];
        for ($i = 1; $i <= 900; $i++) {
            $words[] = "w{$i}";
        }
        $doc = $this->cssDoc('p { font-size: 10px; line-height: 20px; margin: 0; }', '<p>' . implode(' ', $words) . '</p><p>After</p>');
        $this->assertGreaterThan(1, $doc->getNumberOfPages());

        $last    = $doc->getPage($doc->getNumberOfPages());
        $streams = $last->getTextStreams();
        $lines   = $this->lineBaselines($doc, $streams[0]);
        $this->assertEqualsWithDelta(end($lines) - 20, $this->textStart($doc, 'After')[1], 0.5);

        // No word lost or doubled across the break
        $this->assertSame(implode('', $words) . 'After', str_replace(' ', '', $this->printedText($doc)));
    }

    public function testBoxEnclosesHalfLeading()
    {
        $doc  = Parser::parseString('<p style="background-color: #cccccc; line-height: 30px; font-size: 10px; margin: 0;">x</p>')->process();
        [$bottom, $top] = $this->rectSpan($doc->getPage(1)->getBackgroundPaths()[0]);
        $this->assertEqualsWithDelta(30, $top - $bottom, 0.5);
        $this->assertEqualsWithDelta($top - 20, $this->textStart($doc, 'x')[1], 0.5);
    }

    public function testListMarkerSitsOnItsItemsFirstBaseline()
    {
        $doc = $this->cssDoc('li { line-height: 24px; }',
            '<ol><li>One</li><li>Two<ol><li>Inner</li></ol></li><li><p>Para</p></li></ol>');
        $baselines = array_map(fn($s) => round($s->getStartY(), 3), $doc->getPage(1)->getTextStreams());
        $markers   = $doc->getPage(1)->getText();
        $this->assertCount(4, $markers);
        foreach ($markers as $marker) {
            $this->assertContains(round($marker['y'], 3), $baselines);
        }
    }

    public function testSmallLineHeightOverlapsWithoutBreaking()
    {
        $doc = $this->cssDoc('p { font-size: 20px; line-height: 0.8; margin: 0; }', '<p>First</p><p>Second</p>');
        $first  = $this->textStart($doc, 'First')[1];
        $second = $this->textStart($doc, 'Second')[1];
        $this->assertEqualsWithDelta(16, $first - $second, 0.5);
    }

    public function testBlockStartingWithADifferentSizeIsLinesTimesLineHeightTall()
    {
        foreach (['<span style="font-size: 24px;">Big</span> tail', '<span style="font-size: 6px;">small</span> tail', 'tail <span style="font-size: 24px;">Big</span>'] as $inner) {
            $doc = $this->cssDoc('p { font-size: 10px; line-height: 20px; margin: 0; }', '<p>' . $inner . '</p><p>After</p>');
            $streams = $doc->getPage(1)->getTextStreams();
            $this->assertEqualsWithDelta(20, $streams[0]->getStartY() - $streams[1]->getStartY(), 0.5, $inner);
        }
    }

    public function testCellStartingWithADifferentSizeIsLinesTimesLineHeightTall()
    {
        $doc = $this->cssDoc('td { font-size: 10px; line-height: 20px; padding: 0; }',
            '<table><tr><td><span style="font-size: 24px;">Big</span> tail</td></tr><tr><td>Next</td></tr></table>');
        $this->assertEqualsWithDelta(20, $this->textStart($doc, 'Big')[1] - $this->textStart($doc, 'Next')[1], 0.5);
    }

    public function testLineHeightInAnUnsupportedUnitIsIgnored()
    {
        // Not read as points - the line height stays what it would be without the rule ('normal', 1.2 x 10)
        foreach (['2vh', '1in', '2ex', '150 %', '1,5'] as $value) {
            $html = new Parser();
            $html->parseCss('p { font-size: 10px; line-height: ' . $value . '; }');
            $this->assertEqualsWithDelta(12, $html->prepareNodeStyles('p')['lineHeight'], 0.001, $value);
        }
    }

    public function testBrStartsANewLine()
    {
        $doc   = $this->cssDoc('p { font-size: 10px; line-height: 20px; margin: 0; }', '<p>a <b>x</b><br>b<br><br>c</p><p>After</p>');
        $first = $doc->getPage(1)->getTextStreams()[0];
        // a x / b / (empty) / c - each break is one line height down
        $boxes = $first->getRunBoxes(array_keys($first->getTextStreams()), $doc->getFonts());
        $ys    = array_values(array_unique(array_map(fn($b) => round($b['y'] + 2, 3), $boxes)));
        $this->assertEqualsWithDelta([$ys[0], $ys[0] - 20, $ys[0] - 60], $ys, 0.01);
        // The block is four lines tall
        $this->assertEqualsWithDelta($ys[0] - 80, $this->textStart($doc, 'After')[1], 0.5);
    }

    public function testBrInATableCellStartsANewLine()
    {
        $doc    = Parser::parseString('<table><tr><td>one<br>two</td></tr></table>')->process();
        $stream = $doc->getPage(1)->getTextStreams()[0];
        $boxes  = $stream->getRunBoxes(array_keys($stream->getTextStreams()), $doc->getFonts());
        $this->assertCount(2, array_unique(array_column($boxes, 'y')));
    }

    /**
     * Every string drawn on each page, as [page, baseline, text], in drawing order - from the text streams'
     * own operators, so a line drawn below the page or twice shows up
     */
    protected function drawnStrings(Document $doc): array
    {
        $refs = [];
        foreach (array_keys($doc->getFonts()) as $i => $name) {
            $refs[$name] = 'F' . ($i + 1) . ' 0 R';
        }
        $drawn = [];
        for ($p = 1; $p <= $doc->getNumberOfPages(); $p++) {
            foreach ($doc->getPage($p)->getTextStreams() as $stream) {
                $y = null;
                foreach (explode("\n", (clone $stream)->getStream($doc->getFonts(), $refs)) as $op) {
                    if (preg_match('/ (\S+) Tm$/', $op, $m)) {
                        $y = (float)$m[1];
                    } else if (preg_match('/^\s*\S+ (\S+) Td$/', $op, $m)) {
                        $y += (float)$m[1];
                    } else if (preg_match('/^\s*\((.*)\)Tj$/', $op, $m)) {
                        $drawn[] = [$p, round($y, 3), stripslashes($m[1])];
                    }
                }
            }
        }
        return $drawn;
    }

    /**
     * Each drawn line as [page, baseline, text], strings on one baseline joined
     */
    protected function drawnLines(Document $doc): array
    {
        $lines = [];
        foreach ($this->drawnStrings($doc) as [$page, $y, $text]) {
            $key = $page . '|' . $y;
            if (!isset($lines[$key])) {
                $lines[$key] = [$page, $y, ''];
            }
            $lines[$key][2] .= $text;
        }
        return array_map(fn($l) => [$l[0], $l[1], trim($l[2])], array_values($lines));
    }

    protected static function numberedLines(int $count, string $prefix = 'line '): array
    {
        return array_map(fn($i) => $prefix . $i, range(1, $count));
    }

    public function testLongPreContinuesOnTheNextPage()
    {
        $doc   = Parser::parseString('<pre>' . implode("\n", self::numberedLines(80)) . '</pre><p>After</p>')->process();
        $lines = $this->drawnLines($doc);
        $text  = array_column($lines, 2);
        $this->assertGreaterThan(1, $doc->getNumberOfPages());
        $this->assertSame([...self::numberedLines(80), 'After'], $text);
        foreach ($lines as [$page, $y, $line]) {
            $this->assertGreaterThan(60, $y, $line . ' on page ' . $page);
        }
        // Each continuation page starts at the top: 712 - half leading (1.5) - font size (10)
        for ($i = 1; $i < count($lines); $i++) {
            if ($lines[$i][0] != $lines[$i - 1][0]) {
                $this->assertEqualsWithDelta(700.5, $lines[$i][1], 0.01, $lines[$i][2]);
            } else {
                $this->assertLessThan($lines[$i - 1][1], $lines[$i][1], $lines[$i][2]);
            }
        }
    }

    public function testPreBoxContinuesAcrossPages()
    {
        $doc = $this->cssDoc('pre { background-color: #eeeeee; padding: 6px; }',
            '<pre>' . implode("\n", self::numberedLines(80)) . '</pre>');
        $this->assertSame(self::numberedLines(80), array_column($this->drawnLines($doc), 2));
        $pages = array_unique(array_column($this->drawnLines($doc), 0));
        $this->assertGreaterThan(1, count($pages));
        foreach ($pages as $page) {
            $paths = $doc->getPage($page)->getBackgroundPaths();
            $this->assertCount(1, $paths, 'page ' . $page);
            [$bottom, $top] = $this->rectSpan($paths[0]);
            $this->assertGreaterThanOrEqual(60, $bottom, 'page ' . $page);
            $this->assertLessThanOrEqual(712, $top, 'page ' . $page);
            // The text sets its own colour, so it isn't drawn in the box's
            $refs = array_combine(array_keys($doc->getFonts()), array_map(fn($i) => 'F' . ($i + 1) . ' 0 R', array_keys(array_keys($doc->getFonts()))));
            $this->assertStringContainsString('0 0 0 rg', (clone $doc->getPage($page)->getTextStreams()[0])->getStream($doc->getFonts(), $refs), 'page ' . $page);
        }
    }

    public function testPreWithBlankLinesAndALongLineAcrossPages()
    {
        // Blank lines and a long wrapping line spread around where the page breaks (about line 50)
        $source = self::numberedLines(80);
        foreach ([44, 47, 49, 50, 51, 53] as $i) {
            $source[$i] = '';
        }
        $source[48] = 'long ' . implode(' ', self::numberedLines(40, 'word'));
        $doc   = Parser::parseString('<pre>' . implode("\n", $source) . '</pre>')->process();
        $lines = $this->drawnLines($doc);
        $this->assertGreaterThan(1, $doc->getNumberOfPages());
        // Every non-blank line's words come out once, in order
        $words = array_values(array_filter(explode(' ', implode(' ', array_column($lines, 2)))));
        $this->assertSame(array_values(array_filter(explode(' ', implode(' ', $source)))), $words);
        // Nothing below the margin, and each new page starts at its top
        foreach ($lines as $i => [$page, $y]) {
            $this->assertGreaterThan(60, $y);
            if (($i > 0) && ($page != $lines[$i - 1][0])) {
                $this->assertEqualsWithDelta(700.5, $y, 0.01);
            }
        }
    }

    public function testBrParagraphContinuesOnTheNextPage()
    {
        $source = self::numberedLines(80);
        // 14.4pt lines: the page breaks after about line 45
        $source[42] = '<a href="https://example.com/">' . $source[42];
        $source[48] = $source[48] . '</a>';
        $doc   = Parser::parseString('<p>' . implode('<br>', $source) . '</p>')->process();
        $lines = $this->drawnLines($doc);
        $this->assertSame(self::numberedLines(80), array_column($lines, 2));
        $this->assertGreaterThan(1, $doc->getNumberOfPages());
        foreach ($lines as [$page, $y, $line]) {
            $this->assertGreaterThan(60, $y, $line);
        }
        // The link's lines straddle the break, and each page gets its own boxes
        $linkPages = array_unique(array_map(fn($l) => $l[0], array_slice($lines, 42, 7)));
        $this->assertCount(2, $linkPages);
        foreach ($linkPages as $page) {
            $this->assertNotEmpty($doc->getPage($page)->getAnnotations(), 'page ' . $page);
        }
    }

    public function testNewLineTallerThanThePageDoesNotLoop()
    {
        $doc = Parser::parseString('<pre style="line-height: 1000px;">a' . "\n" . 'b</pre><p>After</p>')->process();
        $this->assertGreaterThanOrEqual(1, $doc->getNumberOfPages());
        $this->assertContains('After', array_column($this->drawnLines($doc), 2));
    }

    public function testImportantDeclarationsAreRead()
    {
        $html = new Parser();
        $html->parseCss('p { font-size: 10px !important; line-height: 1.5 !important; color: #cc0000 !important; }');
        $styles = $html->prepareNodeStyles('p');
        $this->assertEquals(10, $styles['fontSize']);
        $this->assertEqualsWithDelta(15, $styles['lineHeight'], 0.001);
        $this->assertEquals([204, 0, 0], $styles['color']);
    }

    public function testRemLineHeightIsRelativeToTheDefaultFontSize()
    {
        // 1rem is the parser's default font size - 10 out of the box - whatever the element's own size
        $html = new Parser();
        $html->parseCss('p { font-size: 20px; line-height: 1.75rem; }');
        $this->assertEqualsWithDelta(17.5, $html->prepareNodeStyles('p')['lineHeight'], 0.001);

        $html = new Parser();
        $html->setDefaultStyle('font-size', 16);
        $html->parseCss('p { font-size: 20px; line-height: 1.75REM; }');
        $this->assertEqualsWithDelta(28, $html->prepareNodeStyles('p')['lineHeight'], 0.001);
        // Inherited as points, like em
        $this->assertEqualsWithDelta(28, $html->prepareNodeStyles('span', [], $html->prepareNodeStyles('p'))['lineHeight'], 0.001);
    }

    public function testSetDefaultLineHeightInRem()
    {
        $html = new Parser();
        $html->setDefaultStyle('font-size', 16);
        $html->setDefaultStyle('line-height', '1.5rem');
        $this->assertEqualsWithDelta(24, $html->prepareNodeStyles('span')['lineHeight'], 0.001);
    }

    public function testNewPageAfterATableStartsAtTheTop()
    {
        $headingY = function (string $first) {
            $parser = new Parser();
            $parser->newPage();
            $parser->parseHtml('<html><body>' . $first . '</body></html>');
            $parser->process();
            $parser->newPage();
            $parser->parseHtml('<html><body><h1>Second page</h1></body></html>');
            $doc = $parser->process();
            $this->assertEquals(2, $doc->getNumberOfPages());
            return $doc->getPage(2)->getTextStreams()[0]->getStartY();
        };
        $table = '<p>Intro</p><table><tr><th>A</th></tr><tr><td>b</td></tr></table>';
        // Where a heading starts on a fresh page: the top, whatever ended the page before
        $this->assertEquals($headingY('<p>Intro</p>'), $headingY($table));
        $this->assertEquals($headingY('<p>Intro</p>'), $headingY($table . '<p>After</p>'));
    }

    public function testTextThatIsZeroIsKept()
    {
        $cases = [
            '<p>A <strong>0</strong> | <em>0</em> | <code>0</code> | <a href="https://example.com/">0</a> end.</p>' => 'A 0 | 0 | 0 | 0 end.',
            '<p><code>0</code> if not</p>' => '0 if not',
            '<p>0<b>x</b></p>'             => '0x',
            '<p>0</p>'                     => '0',
            '<table><tr><td><b>0</b> or <b>1</b></td></tr></table>' => '0 or 1',
            '<ul><li><code>0</code> or 1</li></ul>' => '0 or 1',
        ];
        foreach ($cases as $html => $expected) {
            $doc = Parser::parseString($html)->process();
            $this->assertSame($expected, implode(' ', array_column($this->drawnLines($doc), 2)), $html);
        }
    }

    public function testGetStringLinesKeepsAZero()
    {
        $this->assertSame(['0'], (new Parser())->getStringLines('0', 10, 40, new \Pop\Pdf\Document\Font('Arial')));
    }

    public function testFinalNewlineInPreAddsNoLine()
    {
        $afterY = fn(string $pre) => $this->textStart(Parser::parseString($pre . '<p>After</p>')->process(), 'After')[1];
        $plain  = $afterY("<pre>a\nb</pre>");
        foreach (["<pre>a\nb\n</pre>", "<pre><code>a\nb\n</code></pre>", "<pre>a <b>x\nb\n</b></pre>", "<pre>a\r\nb\r\n</pre>"] as $pre) {
            $this->assertEquals($plain, $afterY($pre), json_encode($pre));
        }
        // Only the one final line break goes - a blank line before it stays
        $this->assertEquals($plain - 13, $afterY("<pre>a\nb\n\n</pre>"));
        // The <pre>'s source isn't changed
        $doc = Parser::parseString("<pre>a\nb\n</pre><pre>a\nb\n</pre>")->process();
        $this->assertCount(2, $doc->getPage(1)->getTextStreams()[1]->getTextStreams());
    }

    /**
     * Every rectangle on a page, in drawing order (background paths, then paths), as
     * ['x', 'bottom', 'right', 'top', 'width', 'height', 'type' => 'F' or 'S']
     */
    protected function pageRects(\Pop\Pdf\Document\Page $page): array
    {
        $rects = [];
        foreach (array_merge($page->getBackgroundPaths(), $page->getPaths()) as $path) {
            foreach ($path->getStreams() as $stream) {
                if (isset($stream['points'][0]) && preg_match('/\] (\S+) (\S+) re\n(\S)/', $stream['stream'], $m)) {
                    $x = (float)$stream['points'][0]['x'];
                    $y = (float)$stream['points'][0]['y'];
                    $rects[] = ['x' => $x, 'bottom' => $y, 'right' => $x + (float)$m[1], 'top' => $y + (float)$m[2],
                        'width' => (float)$m[1], 'height' => (float)$m[2], 'type' => $m[3]];
                }
            }
        }
        return $rects;
    }

    /**
     * The run boxes of the first run in a page's text streams whose string is a word
     */
    protected function wordBoxes(Document $doc, string $word, int $page = 1): array
    {
        foreach ($doc->getPage($page)->getTextStreams() as $stream) {
            foreach ($stream->getTextStreams() as $key => $run) {
                if (trim($run['string']) === $word) {
                    return $stream->getRunBoxes([$key], $doc->getFonts());
                }
            }
        }
        return [];
    }

    protected static function arialWidth(string $text, int|float $size = 12): float
    {
        return (new \Pop\Pdf\Document\Font('Arial'))->getStringWidth($text, $size);
    }

    public function testInlineBackgroundPaintsABoxAroundItsText()
    {
        $doc   = Parser::parseString('<p>x <span style="background-color: #dff9f1; padding: 2px 4px;">GET</span> y</p>')->process();
        $fills = array_values(array_filter($this->pageRects($doc->getPage(1)), fn($r) => $r['type'] == 'F'));
        $this->assertCount(1, $fills);
        $left = 60 + self::arialWidth('x ');
        $this->assertEqualsWithDelta($left, $fills[0]['x'], 0.01);
        $this->assertEqualsWithDelta(4 + self::arialWidth('GET') + 4, $fills[0]['width'], 0.01);
        $this->assertEqualsWithDelta($left + 4, $this->wordBoxes($doc, 'GET')[0]['x'], 0.01);
        // The text's run box, grown by the vertical padding
        $text = $this->wordBoxes($doc, 'GET')[0];
        $this->assertEqualsWithDelta($text['y'] - 2, $fills[0]['bottom'], 0.01);
        $this->assertEqualsWithDelta($text['y'] + $text['height'] + 2, $fills[0]['top'], 0.01);
    }

    public function testInlineMarginSeparatesElements()
    {
        $doc = Parser::parseString('<p><span style="margin-right: 8px;">Request</span><span>bash</span></p>')->process();
        $this->assertEqualsWithDelta(60 + self::arialWidth('Request') + 8, $this->wordBoxes($doc, 'bash')[0]['x'], 0.01);
        $this->assertEmpty($this->pageRects($doc->getPage(1)));
    }

    public function testInlinePaddingWithoutBackgroundStillSpaces()
    {
        $doc = Parser::parseString('<p><span style="padding-left: 5px;">x</span></p>')->process();
        $this->assertEqualsWithDelta(65, $this->wordBoxes($doc, 'x')[0]['x'], 0.01);
        $this->assertEmpty($this->pageRects($doc->getPage(1)));
    }

    public function testInlineBorderIsStroked()
    {
        $doc   = Parser::parseString('<p><span style="border-width: 1px; border-color: #d8dfec; padding: 0 3px;">ab</span></p>')->process();
        $rects = $this->pageRects($doc->getPage(1));
        $this->assertCount(1, $rects);
        $this->assertSame('S', $rects[0]['type']);
        $this->assertEqualsWithDelta(1 + 3 + self::arialWidth('ab') + 3 + 1, $rects[0]['width'], 0.01);
        $this->assertEqualsWithDelta(64, $this->wordBoxes($doc, 'ab')[0]['x'], 0.01);
    }

    public function testInlineBoxDoesNotChangeLineHeight()
    {
        $plain = $this->textStart(Parser::parseString('<p>a <span>b</span></p><p>After</p>')->process(), 'After')[1];
        $boxed = $this->textStart(Parser::parseString('<p>a <span style="padding: 10px; background-color: #eeeeee;">b</span></p><p>After</p>')->process(), 'After')[1];
        $this->assertEquals($plain, $boxed);
    }

    public function testWrappedInlineBoxGetsAPiecePerLine()
    {
        $doc   = Parser::parseString('<p>' . str_repeat('word ', 14) . '<span style="background-color: #eeeeee; padding: 0 6px;">'
            . implode(' ', self::numberedLines(30, 'chip')) . '</span> end</p>')->process();
        $fills = array_values(array_filter($this->pageRects($doc->getPage(1)), fn($r) => $r['type'] == 'F'));
        $this->assertGreaterThanOrEqual(2, count($fills));
        $text  = $this->wordBoxes($doc, implode(' ', self::numberedLines(30, 'chip')));
        $this->assertCount(count($fills), $text);
        // Padding-left before the first piece's text, padding-right after the last piece's; pieces between start at the line start
        $this->assertEqualsWithDelta($text[0]['x'] - 6, $fills[0]['x'], 0.01);
        $this->assertEqualsWithDelta(60, $fills[1]['x'], 0.01);
        $last = count($fills) - 1;
        $this->assertEqualsWithDelta($text[$last]['x'] + $text[$last]['width'] + 6, $fills[$last]['right'], 0.01);
    }

    public function testInlineBoxAcrossAPageBreak()
    {
        $doc = Parser::parseString(str_repeat('<p>Filler</p>', 16) . '<p><span style="background-color: #eeeeee; padding: 2px;">'
            . str_repeat('boxed words ', 120) . '</span></p>')->process();
        $this->assertGreaterThan(1, $doc->getNumberOfPages());
        foreach ([1, 2] as $page) {
            $fills = array_filter($this->pageRects($doc->getPage($page)), fn($r) => $r['type'] == 'F');
            $this->assertNotEmpty($fills, 'page ' . $page);
            foreach ($fills as $fill) {
                $this->assertGreaterThan(55, $fill['bottom'], 'page ' . $page);
                $this->assertLessThan(714, $fill['top'], 'page ' . $page);
            }
        }
    }

    public function testNestedInlineBoxes()
    {
        $doc   = Parser::parseString('<p><span style="background-color: #eeeeee; padding: 0 4px;">x <code style="background-color: #dddddd; padding: 0 2px;">y</code></span></p>')->process();
        $fills = array_values(array_filter($this->pageRects($doc->getPage(1)), fn($r) => $r['type'] == 'F'));
        $this->assertCount(2, $fills);
        // The outer box is painted first, and holds the inner one
        $this->assertGreaterThan($fills[1]['width'], $fills[0]['width']);
        $this->assertGreaterThanOrEqual($fills[0]['x'], $fills[1]['x']);
        $this->assertLessThanOrEqual($fills[0]['right'] + 0.01, $fills[1]['right']);
    }

    public function testBoxedLinkAnnotationCoversItsPadding()
    {
        $doc   = Parser::parseString('<p><a href="https://example.com/" style="padding: 0 5px; background-color: #eeeeee;">go</a></p>')->process();
        $fills = array_values(array_filter($this->pageRects($doc->getPage(1)), fn($r) => $r['type'] == 'F'));
        $link  = $doc->getPage(1)->getAnnotations()[0];
        $this->assertCount(1, $doc->getPage(1)->getAnnotations());
        $this->assertEqualsWithDelta($fills[0]['x'], $link['x'], 0.01);
        $this->assertEqualsWithDelta(5 + self::arialWidth('go') + 5, $link['annotation']->getWidth(), 0.01);
    }

    public function testSpacersKeepOneSpace()
    {
        $doc = Parser::parseString('<p><span style="margin-right: 8px;">Request</span> <span>bash</span></p>')->process();
        $this->assertSame('Request bash', implode(' ', array_column($this->drawnLines($doc), 2)));
        $this->assertEqualsWithDelta(60 + self::arialWidth('Request') + 8 + self::arialWidth(' '), $this->wordBoxes($doc, 'bash')[0]['x'], 0.01);
    }

    public function testSpacerBetweenTwoSpacesKeepsOneSpace()
    {
        foreach (['<p><span style="margin-right: 8px;">Request </span> bash</p>', '<p>Request <span style="margin-left: 8px;"> bash</span></p>'] as $html) {
            $doc = Parser::parseString($html)->process();
            $this->assertEqualsWithDelta(60 + self::arialWidth('Request ') + 8, $this->wordBoxes($doc, 'bash')[0]['x'], 0.01, $html);
        }
    }

    public function testBlockElementsInAnInlineStreamGetNoInlineBox()
    {
        $doc = Parser::parseString('<table><tr><td>a<ul><li>b</li></ul><div style="background-color: #dddddd; padding: 10px;">c</div></td></tr></table>')->process();
        foreach ($doc->getPage(1)->getTextStreams() as $stream) {
            foreach ($stream->getTextStreams() as $run) {
                $this->assertArrayNotHasKey('space', $run);
            }
        }
    }

}
