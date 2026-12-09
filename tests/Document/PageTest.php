<?php

namespace Pop\Pdf\Test\Document;

use Pop\Pdf\Document\Page;
use PHPUnit\Framework\TestCase;

class PageTest extends TestCase
{

    public function testConstructor()
    {
        $page = new Page(Page::LETTER);
        $this->assertInstanceOf('Pop\Pdf\Document\Page', $page);
    }

    public function testConstructorBadSize()
    {
        $this->expectException('Pop\Pdf\Document\Exception');
        $page = new Page('BAD_SIZE');
    }

    public function testConstructorNoArgsThrowsExceptionWithoutWarning()
    {
        // Regression test: a zero-arg call must go straight to the intended
        // Exception, not first trigger an undefined-array-key warning from
        // indexing func_get_args() before the arg count is checked.
        $this->expectException('Pop\Pdf\Document\Exception');
        $page = new Page();
    }

    public function testGetWidth()
    {
        $page = new Page(Page::LETTER, 1);
        $this->assertEquals(612, $page->getWidth());
        $this->assertEquals(1, $page->getIndex());
    }

    public function testGetIndex()
    {
        $page = new Page(Page::LETTER);
        $this->assertNull($page->getIndex());
    }

    public function testGetTextStreams()
    {
        $page = new Page(Page::LETTER);
        $this->assertTrue(is_array($page->getTextStreams()));
    }

    public function testAddImage()
    {
        $page = new Page(Page::LETTER);
        $page->addImage(new Page\Image(__DIR__ . '/../tmp/images/logo-rgb.jpg'));
        $this->assertEquals(1, count($page->getImages()));
    }

    public function testAddImageFromFilePath()
    {
        $page = new Page(Page::LETTER);
        $page->addImage(__DIR__ . '/../tmp/images/logo-rgb.jpg');
        $images = $page->getImages();
        $this->assertEquals(1, count($images));
        $this->assertInstanceOf('Pop\Pdf\Document\Page\Image', $images[0]['image']);
    }

    public function testAddImageFromFilePathThrowsOnMissingFile()
    {
        $this->expectException('Pop\Pdf\Document\Page\Exception');
        $page = new Page(Page::LETTER);
        $page->addImage(__DIR__ . '/../tmp/images/does-not-exist.jpg');
    }

    public function testAddText()
    {
        $page = new Page(Page::LETTER);
        $page->addText(new Page\Text('Hello World', 12), 'Arial');
        $this->assertEquals(1, count($page->getText()));
    }

    public function testAddAnnotation()
    {
        $page = new Page(Page::LETTER);
        $page->addAnnotation(new Page\Annotation\Url(120, 20, 'http://www.google.com'));
        $this->assertEquals(1, count($page->getAnnotations()));
    }

    public function testAddUrl()
    {
        $page = new Page(Page::LETTER);
        $page->addUrl(new Page\Annotation\Url(120, 20, 'http://www.google.com'));
        $this->assertEquals(1, count($page->getAnnotations()));
    }

    public function testAddLink()
    {
        $page = new Page(Page::LETTER);
        $page->addLink(new Page\Annotation\Link(120, 20, 400, 300));
        $this->assertEquals(1, count($page->getAnnotations()));
    }

    public function testAddPath()
    {
        $page = new Page(Page::LETTER);
        $page->addPath(new Page\Path());
        $this->assertEquals(1, count($page->getPaths()));
    }

    public function testAddField()
    {
        $page = new Page(Page::LETTER);
        $page->addField(new Page\Field\Text('name'), 'contact');
        $this->assertEquals(1, count($page->getFields()));
    }

    public function testAddBackgroundPathAppendsOrInsertsAtPosition()
    {
        $page   = new Page(Page::LETTER);
        $first  = new Page\Path();
        $second = new Page\Path();
        $under  = new Page\Path();
        $this->assertFalse($page->hasBackgroundPaths());
        $page->addBackgroundPath($first);
        $page->addBackgroundPath($second);
        $page->addBackgroundPath($under, 1);
        $this->assertTrue($page->hasBackgroundPaths());
        $this->assertSame([$first, $under, $second], $page->getBackgroundPaths());
        $this->assertFalse($page->hasPaths());
    }

}
