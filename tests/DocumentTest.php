<?php

namespace Pop\Pdf\Test;

use Pop\Pdf\Document;
use Pop\Pdf\Document\Page;
use Pop\Pdf\Document\Font;
use Pop\Pdf\Document\Style;
use Pop\Pdf\Document\Form;
use Pop\Pdf\Document\Security;
use PHPUnit\Framework\TestCase;

class DocumentTest extends TestCase
{

    public function testConstructor1()
    {
        $doc = new Document(new Page(Page::LETTER), null, new Style('normal'));
        $this->assertInstanceOf('Pop\Pdf\Document', $doc);
        $this->assertTrue($doc->hasStyles());
    }

    public function testConstructor2()
    {
        $doc = new Document(new Page(Page::LETTER), null, [new Style('normal')]);
        $this->assertInstanceOf('Pop\Pdf\Document', $doc);
        $this->assertTrue($doc->hasStyles());
    }

    public function testSetOrigin()
    {
        $doc = new Document();
        $doc->setOrigin(Document::ORIGIN_TOP_RIGHT);
        $this->assertEquals(Document::ORIGIN_TOP_RIGHT, $doc->getOrigin());
    }

    public function testSetCompression()
    {
        $doc = new Document();
        $doc->setCompression(true);
        $this->assertTrue($doc->isCompressed());
    }

    public function testAddPages()
    {
        $doc = new Document();
        $doc->addPages([new Page(Page::LETTER), new Page(Page::LETTER)]);
        $doc->createPage(Page::LEGAL);
        $doc->copyPage(1);
        $this->assertEquals(4, $doc->getNumberOfPages());
        $this->assertTrue($doc->hasPages());
        $this->assertInstanceOf('Pop\Pdf\Document\Page', $doc->getPage(1));
        $this->assertEquals(1008, $doc->getPage(3)->getHeight());
    }

    public function testGetPageException()
    {
        $this->expectException('Pop\Pdf\Exception');
        $doc  = new Document();
        $page = $doc->getPage(1);
    }

    public function testCopyPageException()
    {
        $this->expectException('Pop\Pdf\Document\Exception');
        $doc = new Document();
        $doc->createPage(Page::LEGAL);
        $doc->copyPage(3);
    }

    public function testOrderPages()
    {
        $doc = new Document();
        $doc->addPages([new Page(Page::LETTER), new Page(Page::LETTER)]);
        $doc->createPage(Page::LEGAL);
        $doc->copyPage(1, false);
        $doc->orderPages([4, 3, 2, 1]);
        $this->assertEquals(4, $doc->getNumberOfPages());
    }

    public function testOrderPagesBadCountException()
    {
        $this->expectException('Pop\Pdf\Document\Exception');
        $doc = new Document();
        $doc->addPages([new Page(Page::LETTER), new Page(Page::LETTER)]);
        $doc->createPage(Page::LEGAL);
        $doc->copyPage(1);
        $doc->orderPages([4, 2, 1]);
    }

    public function testOrderPagesPageNotExistException()
    {
        $this->expectException('Pop\Pdf\Document\Exception');
        $doc = new Document();
        $doc->addPages([new Page(Page::LETTER), new Page(Page::LETTER)]);
        $doc->createPage(Page::LEGAL);
        $doc->copyPage(1);
        $doc->orderPages([4, 8, 3, 1]);
    }

    public function testDeletePage()
    {
        $doc = new Document();
        $doc->addPages([new Page(Page::LETTER), new Page(Page::LETTER)]);
        $doc->createPage(Page::LEGAL);
        $this->assertEquals(3, $doc->getNumberOfPages());
        $doc->deletePage(3);
    }

    public function testDeletePageException()
    {
        $this->expectException('Pop\Pdf\Document\Exception');
        $doc = new Document();
        $doc->addPages([new Page(Page::LETTER), new Page(Page::LETTER)]);
        $doc->createPage(Page::LEGAL);
        $this->assertEquals(3, $doc->getNumberOfPages());
        $doc->deletePage(8);
    }

    public function testAddFont1()
    {
        $doc = new Document();
        $doc->addFont(new Font('Arial'));
        $this->assertEquals(1, $doc->getNumberOfFonts());
    }

    public function testAddFont2()
    {
        $doc = new Document();
        $doc->addFont(Font::ARIAL);
        $this->assertEquals(1, $doc->getNumberOfFonts());
    }

    public function testAddFonts()
    {
        $doc = new Document();
        $doc->addFonts([new Font('Arial')]);
        $this->assertEquals(1, $doc->getNumberOfFonts());
    }

    public function testAddFontWithEmbedFont()
    {
        $doc = new Document();
        $doc->addFont(new Font(__DIR__ . '/tmp/fonts/times.ttf'));
        $this->assertInstanceOf('Pop\Pdf\Build\Font\AbstractFont', $doc->getFont('Times-Bold')->getParsedFont());
    }

    public function testEmbedFont()
    {
        $doc = new Document();
        $doc->embedFont(new Font(__DIR__ . '/tmp/fonts/times.ttf'));
        $this->assertInstanceOf('Pop\Pdf\Build\Font\AbstractFont', $doc->getFont('Times-Bold')->getParsedFont());
        $this->assertEquals(2, count($doc->getFont('Times-Bold')->getParsedFont()->getWidthsForGlyphs([0, 1])));
        $this->assertEquals(64.0, ceil($doc->getFont('Times-Bold')->getParsedFont()->getStringWidth('Hello World', 12)));
        $this->assertEquals(1, $doc->getNumberOfFonts());
    }

    public function testEmbedFonts()
    {
        $doc = new Document();
        $doc->embedFonts([new Font(__DIR__ . '/tmp/fonts/times.ttf')]);
        $this->assertInstanceOf('Pop\Pdf\Build\Font\AbstractFont', $doc->getFont('Times-Bold')->getParsedFont());
        $this->assertEquals(2, count($doc->getFont('Times-Bold')->getParsedFont()->getWidthsForGlyphs([0, 1])));
        $this->assertEquals(64.0, ceil($doc->getFont('Times-Bold')->getParsedFont()->getStringWidth('Hello World', 12)));
        $this->assertEquals(1, $doc->getNumberOfFonts());
    }

    public function testEmbedFontWithStandardFont()
    {
        $doc = new Document();
        $doc->embedFont(new Font('Arial'));
        $this->assertEquals(1, $doc->getNumberOfFonts());
    }

    public function testGetFont()
    {
        $doc = new Document();
        $doc->addFont(new Font('Arial'));
        $this->assertTrue($doc->hasFonts());
        $this->assertInstanceOf('Pop\Pdf\Document\Font', $doc->getFont('Arial'));
        $this->assertContains('Arial', $doc->getAvailableFonts());
        $this->assertTrue($doc->isFontAvailable('Arial'));
        $this->assertTrue($doc->hasFont('Arial'));
    }

    public function testGetFontException()
    {
        $this->expectException('Pop\Pdf\Exception');
        $doc = new Document();
        $this->assertInstanceOf('Pop\Pdf\Document\Font', $doc->getFont('Arial'));
    }

    public function testCreateStyle()
    {
        $doc = new Document();
        $doc->createStyle('normal', 'Arial', 12);
        $this->assertCount(1, $doc->getStyles());
        $this->assertTrue($doc->hasStyle('normal'));
    }

    public function testAddStyle1()
    {
        $doc = new Document();
        $doc->addStyle(new Style('normal', 'Arial', 12));
        $this->assertCount(1, $doc->getStyles());
        $this->assertTrue($doc->hasStyle('normal'));
    }

    public function testAddStyle2()
    {
        $doc = new Document();
        $doc->addStyle('normal');
        $this->assertCount(1, $doc->getStyles());
        $this->assertTrue($doc->hasStyle('normal'));
    }

    public function testAddStyles()
    {
        $doc = new Document();
        $doc->addStyles([new Style('normal', 'Arial', 12)]);
        $this->assertCount(1, $doc->getStyles());
        $this->assertTrue($doc->hasStyle('normal'));
    }

    public function testSetCurrentPage()
    {
        $doc = new Document();
        $doc->addPages([new Page(Page::LETTER), new Page(Page::LETTER)]);
        $doc->setCurrentPage(1);
        $this->assertEquals(2, $doc->getNumberOfPages());
        $this->assertEquals(1, $doc->getCurrentPage());
    }

    public function testSetCurrentPageException()
    {
        $this->expectException('Pop\Pdf\Document\Exception');
        $doc = new Document();
        $doc->addPages([new Page(Page::LETTER), new Page(Page::LETTER)]);
        $doc->setCurrentPage(8);
    }

    public function testSetCurrentFont()
    {
        $doc = new Document();
        $doc->addFont(new Font('Arial'));
        $doc->setCurrentFont('Arial');
        $this->assertEquals('Arial', $doc->getCurrentFont());
    }

    public function testSetCurrentFontException()
    {
        $this->expectException('Pop\Pdf\Document\Exception');
        $doc = new Document();
        $doc->setCurrentFont('Arial');
    }

    public function testAddForm()
    {
        $doc = new Document();
        $doc->addForm(new Form('contact'));
        $this->assertTrue($doc->hasForms());
        $this->assertEquals(1, count($doc->getForms()));
        $this->assertInstanceOf('Pop\Pdf\Document\Form', $doc->getForm('contact'));
    }

    public function testSetAndGetVersion()
    {
        $doc = new Document();
        $doc->setVersion(1.4);
        $this->assertEquals(1.4, $doc->getVersion());
    }

    public function testGetStyle()
    {
        $doc = new Document();
        $doc->createStyle('normal', 'Arial', 12);
        $this->assertInstanceOf('Pop\Pdf\Document\Style', $doc->getStyle('normal'));
        $this->assertEquals('normal', $doc->getStyle('normal')->getName());
    }

    public function testGetStyleException()
    {
        $this->expectException('Pop\Pdf\Exception');
        $doc = new Document();
        $doc->getStyle('does-not-exist');
    }

    public function testGetAvailableStyles()
    {
        $doc = new Document();
        $doc->createStyle('normal', 'Arial', 12);
        $this->assertContains('normal', $doc->getAvailableStyles());
    }

    public function testIsStyleAvailable()
    {
        $doc = new Document();
        $doc->createStyle('normal', 'Arial', 12);
        $this->assertTrue($doc->isStyleAvailable('normal'));
        $this->assertFalse($doc->isStyleAvailable('does-not-exist'));
    }

    public function testEmbedFontThrowsExceptionForNonEmbeddableFontLicense()
    {
        // Every font fixture under tests/tmp/fonts genuinely is embeddable
        // (unrestricted OS/2.fsType), so this stubs a Font/Parser pair
        // instead of sourcing a real font file with restricted-embedding
        // licensing - Document::embedFont()'s license-check throw only cares
        // about what isEmbedded()/parser()->isEmbeddable() report, not how
        // a real font file would produce those values.
        $parser = $this->createStub(\Pop\Pdf\Build\Font\Parser::class);
        $parser->method('isEmbeddable')->willReturn(false);

        $font = $this->createStub(Font::class);
        $font->method('isEmbedded')->willReturn(true);
        $font->method('parser')->willReturn($parser);

        $this->expectException('Pop\Pdf\Document\Exception');
        $this->expectExceptionMessage('does not allow for it to be embedded');

        $doc = new Document();
        $doc->embedFont($font);
    }

    public function testEmbedFontThrowsForARealTtfWithRestrictedLicenseFsType()
    {
        // Now that Build\Font\TrueType::parseTtfTable()'s off-by-one is fixed
        // (OS/2 used to be silently dropped from tableInfo, so its fsType
        // license flag was never actually read), a real font file with a
        // patched fsType can reach this exception end-to-end, not just via
        // stubs.
        $data      = file_get_contents(__DIR__ . '/tmp/fonts/times.ttf');
        $probeFont = new \Pop\Pdf\Build\Font\TrueType(__DIR__ . '/tmp/fonts/times.ttf');
        $os2Offset = $probeFont->tableInfo['OS/2']->offset;
        $patched   = substr_replace($data, pack('n', 2), $os2Offset + 8, 2);

        $fontFile = __DIR__ . '/tmp/fonts/restricted-license-test.ttf';
        file_put_contents($fontFile, $patched);

        try {
            $this->expectException('Pop\Pdf\Document\Exception');
            $this->expectExceptionMessage('does not allow for it to be embedded');

            $doc = new Document();
            $doc->embedFont(new Font($fontFile));
        } finally {
            unlink($fontFile);
        }
    }

    public function testSetAndGetSecurity()
    {
        $doc      = new Document();
        $security = new Security('open-me');

        $this->assertFalse($doc->hasSecurity());
        $this->assertNull($doc->getSecurity());

        $result = $doc->setSecurity($security);

        $this->assertSame($doc, $result);
        $this->assertTrue($doc->hasSecurity());
        $this->assertSame($security, $doc->getSecurity());
    }

    public function testImportForms()
    {
        $doc = new Document();
        $this->assertFalse($doc->hasImportedForms());
        $this->assertEquals([], $doc->getImportedForms());

        $form = new \Pop\Pdf\Build\Import\ImportedForm();
        $doc->importForms([$form]);
        $this->assertTrue($doc->hasImportedForms());
        $this->assertSame([$form], $doc->getImportedForms());
    }

    public function testAddBookmark()
    {
        $doc = new Document();
        $this->assertFalse($doc->hasBookmarks());
        $bookmark = new Document\Bookmark('Intro', 1);
        $this->assertSame($doc, $doc->addBookmark($bookmark));
        $this->assertTrue($doc->hasBookmarks());
        $this->assertSame([$bookmark], $doc->getBookmarks());
    }

}
