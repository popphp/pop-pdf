<?php

namespace Pop\Pdf\Test\Build\Font\TrueType\Table\Cmap;

use Pop\Pdf\Build\Font\TrueType\Table\Cmap\SegmentToDelta;
use PHPUnit\Framework\TestCase;

class SegmentToDeltaTest extends TestCase
{

    /**
     * Internally, SegmentToDelta::parseData() only ever calls shiftToSigned()
     * with a scalar. The array branch is public API surface reachable by
     * calling it directly with a batch of values.
     */
    public function testShiftToSignedArrayBranch()
    {
        $result = SegmentToDelta::shiftToSigned([30000, 40000, 1000]);

        $this->assertEquals([
            30000,
            40000 - 65536,
            1000,
        ], $result);
    }

    public function testShiftToSignedScalarBranch()
    {
        $this->assertEquals(40000 - 65536, SegmentToDelta::shiftToSigned(40000));
        $this->assertEquals(1000, SegmentToDelta::shiftToSigned(1000));
    }

    public function testCarltonMapsAsciiCorrectly()
    {
        $map = (new \Pop\Pdf\Build\Font\TrueType(__DIR__ . '/../../../../../tmp/fonts/carltonn.ttf'))->cmap['glyphNumbers'];
        $this->assertSame(3, $map[0x20]);     // space: dropped before the fix
        $this->assertSame(4, $map[0x21]);     // '!': 3 before the fix
        $this->assertSame(37, $map[0x41]);    // 'A': 36 before the fix
        $this->assertSame(69, $map[0x61]);    // 'a': 99 before the fix (idDelta missing)
        $this->assertSame(170, $map[0xE9]);
    }

    public function testTimesMapsNonAsciiCorrectly()
    {
        $map = (new \Pop\Pdf\Build\Font\TrueType(__DIR__ . '/../../../../../tmp/fonts/times.ttf'))->cmap['glyphNumbers'];
        $this->assertSame(112, $map[0xE9]);     // 'é': 113 before the fix
        $this->assertSame(178, $map[0x2014]);   // em dash: 259 before the fix
        $this->assertSame(36, $map[0x41]);
    }

    public function testZeroGlyphInArrayIgnoresIdDelta()
    {
        // segCount 2: segment 0 maps 'A'..'B' through the glyph array with idDelta 5; segment 1 is the 0xFFFF end
        $data = pack('nnnn', 4, 4, 1, 0)       // segCountX2, searchRange, entrySelector, rangeShift
              . pack('nn', 0x42, 0xFFFF)       // endCount
              . pack('n', 0)                   // reservedPad
              . pack('nn', 0x41, 0xFFFF)       // startCount
              . pack('nn', 5, 1)               // idDelta
              . pack('nn', 4, 0)               // idRangeOffset: segment 0 points 4 bytes on, at the array
              . pack('nn', 0, 10);             // glyphIndexArray
        $map = SegmentToDelta::parseData($data)['glyphNumbers'];
        $this->assertSame(0, $map[0x41]);
        $this->assertSame(15, $map[0x42]);
    }

}
