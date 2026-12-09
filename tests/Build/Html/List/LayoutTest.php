<?php

namespace Pop\Pdf\Test\Build\Html\List;

use Pop\Pdf\Build\Html\List\Layout;
use PHPUnit\Framework\TestCase;

class LayoutTest extends TestCase
{

    public function testMarkerTypeDefaults()
    {
        $this->assertEquals('disc',    Layout::markerType('ul', 1, null));
        $this->assertEquals('circle',  Layout::markerType('ul', 2, null));
        $this->assertEquals('square',  Layout::markerType('ul', 3, null));
        $this->assertEquals('square',  Layout::markerType('ul', 5, null));
        $this->assertEquals('decimal', Layout::markerType('ol', 1, null));
    }

    public function testMarkerTypeFromCss()
    {
        $this->assertEquals('decimal', Layout::markerType('ul', 1, 'decimal'));
        $this->assertEquals('none',    Layout::markerType('ol', 1, 'none'));
        $this->assertEquals('decimal', Layout::markerType('ol', 1, 'lower-roman'));
        $this->assertEquals('disc',    Layout::markerType('ul', 1, 'lower-alpha'));
    }

    public function testMarkerText()
    {
        $this->assertEquals('3.', Layout::markerText('decimal', 3));
        $this->assertNull(Layout::markerText('disc', 1));
    }

}
