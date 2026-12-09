<?php

namespace Pop\Pdf\Test\Document;

use Pop\Pdf\Document\Bookmark;
use Pop\Pdf\Document\Exception;
use PHPUnit\Framework\TestCase;

class BookmarkTest extends TestCase
{

    public function testConstructorAndChildren()
    {
        $section = new Bookmark('Getting started', 2, 500);
        $child   = new Bookmark('Install', 3);
        $this->assertSame($section, $section->addChild($child));
        $this->assertEquals('Getting started', $section->getTitle());
        $this->assertEquals(2, $section->getPage());
        $this->assertEquals(500, $section->getY());
        $this->assertNull($child->getY());
        $this->assertTrue($section->hasChildren());
        $this->assertSame([$child], $section->getChildren());
        $this->assertFalse($child->hasChildren());
    }

    public function testEmptyTitleThrows()
    {
        $this->expectException(Exception::class);
        new Bookmark('   ', 1);
    }

    public function testPageBelowOneThrows()
    {
        $this->expectException(Exception::class);
        new Bookmark('Title', 0);
    }

}
