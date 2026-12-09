<?php
declare(strict_types=1);
/**
 * Pop PHP Framework (https://www.popphp.org/)
 *
 * @link       https://github.com/popphp/popphp-framework
 * @author     Nick Sagona, III <nick@popphp.org>
 * @copyright  Copyright (c) 2009-2026 Nick Sagona, III
 * @license    https://www.popphp.org/license     New BSD License
 */

/**
 * @namespace
 */
namespace Pop\Pdf\Build\Font\TrueType\Table\Cmap;

/**
 * CMAP segment-to-delta table class
 *
 * @category   Pop
 * @package    Pop\Pdf
 * @author     Nick Sagona, III <nick@popphp.org>
 * @copyright  Copyright (c) 2009-2026 Nick Sagona, III
 * @license    https://www.popphp.org/license     New BSD License
 * @version    6.2.0
 */
class SegmentToDelta
{

    /**
     * Method to parse the Segment to Delta (Format 4) CMAP data
     *
     * @param  string $data
     * @return array
     */
    public static function parseData(string $data): array
    {
        $ary = unpack(
            'nsegCountx2/' .
            'nsearchRange/' .
            'nentrySelector/' .
            'nrangeShift', substr($data, 0, 8)
        );

        $ary['segCount'] = $ary['segCountx2'] / 2;
        $ary['endCount'] = array();

        $bytePos = 8;
        for ($i = 0; $i < $ary['segCount']; $i++) {
            $ar = unpack('nendCount', substr($data, $bytePos, 2));
            $ary['endCount'][$i] = $ar['endCount'];
            $bytePos += 2;
        }

        $ar = unpack('nreservedPad', substr($data, $bytePos, 2));
        $bytePos += 2;

        $ary['reservedPad'] = $ar['reservedPad'];

        $ary['startCount'] = array();

        for ($i = 0; $i < $ary['segCount']; $i++) {
            $ar = unpack('nstartCount', substr($data, $bytePos, 2));
            $ary['startCount'][$i] = $ar['startCount'];
            $bytePos += 2;
        }

        $ary['idDelta'] = array();

        for ($i = 0; $i < $ary['segCount']; $i++) {
            $ar = unpack('nidDelta', substr($data, $bytePos, 2));
            $ary['idDelta'][$i] = self::shiftToSigned($ar['idDelta']);
            $bytePos += 2;
        }

        $ary['idRangeOffset'] = array();

        for ($i = 0; $i < $ary['segCount']; $i++) {
            $ar = unpack('nidRangeOffset', substr($data, $bytePos, 2));
            $ary['idRangeOffset'][$i] = $ar['idRangeOffset'] >> 1;
            $bytePos += 2;
        }

        $ary['glyphIndexArray'] = array();

        for (; $bytePos < strlen($data); $bytePos += 2) {
            $ar = unpack('nglyphIndex', substr($data, $bytePos, 2));
            $ary['glyphIndexArray'][] = $ar['glyphIndex'];
        }

        $ary['glyphNumbers'] = array();

        for ($segmentNum = 0; $segmentNum < $ary['segCount']; $segmentNum++) {
            if ($ary['idRangeOffset'][$segmentNum] == 0) {
                $delta = $ary['idDelta'][$segmentNum];

                for ($code = $ary['startCount'][$segmentNum];
                     $code <= $ary['endCount'][$segmentNum];
                     $code++) {
                    $ary['glyphNumbers'][$code] = ($code + $delta) % 65536;
                }
            } else {
                // idRangeOffset (in words) counts from its own slot, and the glyph array starts
                // straight after the last slot - so the segment's first entry is this far into the array
                $code       = $ary['startCount'][$segmentNum];
                $delta      = $ary['idDelta'][$segmentNum];
                $glyphIndex = $ary['idRangeOffset'][$segmentNum] - ($ary['segCount'] - $segmentNum);

                while ($code <= $ary['endCount'][$segmentNum]) {
                    if (isset($ary['glyphIndexArray'][$glyphIndex])) {
                        // A glyph from the array takes idDelta too - except 0, the missing glyph
                        $glyph = $ary['glyphIndexArray'][$glyphIndex];
                        $ary['glyphNumbers'][$code] = ($glyph != 0) ? (($glyph + $delta) % 65536 + 65536) % 65536 : 0;
                    }

                    $code++;
                    $glyphIndex++;
                }
            }
        }

        $ary['mapData'] = str_repeat("\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00", 8192);
        // Fill the index
        foreach ($ary['glyphNumbers'] as $charCode => $glyph) {
            $ary['mapData'][$charCode * 2] = chr($glyph >> 8);
            $ary['mapData'][$charCode * 2 + 1] = chr($glyph & 0xFF);
        }

        return $ary;
    }

    /**
     * Method to shift an unpacked signed short from big endian to little endian
     *
     * @param  int|array $values
     * @return int|array
     */
    public static function shiftToSigned(int|array $values): int|array
    {
        if (is_array($values)) {
            foreach ($values as $key => $value) {
                if ($value >= pow(2, 15)) {
                    $values[$key] -= pow(2, 16);
                }
            }
        } else {
            if ($values >= pow(2, 15)) {
                $values -= pow(2, 16);
            }
        }

        return $values;
    }

}
