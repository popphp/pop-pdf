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
namespace Pop\Pdf\Build\Html;

use Pop\Pdf\Document;

/**
 * Pdf HTML font face class
 *
 * Turns a CSS font-weight into a number, and finds the face of a font's family for a
 * weight and style by name - 'Brand-SemiBold', 'Arial,BoldItalic', 'Courier-BoldOblique' -
 * falling back to the nearest weight as CSS font matching does.
 *
 * @category   Pop
 * @package    Pop\Pdf
 * @author     Nick Sagona, III <nick@popphp.org>
 * @copyright  Copyright (c) 2009-2026 Nick Sagona, III
 * @license    https://www.popphp.org/license     New BSD License
 * @version    6.2.0
 */
class FontFace
{

    /**
     * The names a face of each weight goes by - '' is the family's own name, for 400
     */
    public const WEIGHT_NAMES = [
        100 => ['Thin', 'Hairline'],
        200 => ['ExtraLight', 'UltraLight'],
        300 => ['Light'],
        400 => ['', 'Regular', 'Normal', 'Book', 'Roman'],
        500 => ['Medium'],
        600 => ['SemiBold', 'DemiBold'],
        700 => ['Bold'],
        800 => ['ExtraBold', 'UltraBold'],
        900 => ['Black', 'Heavy']
    ];

    /**
     * The separators between a family and a face's name
     */
    public const SEPARATORS = ['-', ',', ''];

    /**
     * Get a CSS font-weight as a number from 100 to 900 - 'bolder' and 'lighter' are relative
     * to the inherited weight, and an unknown value keeps it
     *
     * @param  string|int $value
     * @param  int        $inherited
     * @return int
     */
    public static function weight(string|int $value, int $inherited = 400): int
    {
        $value = strtolower(trim((string)$value));

        if (is_numeric($value)) {
            return (int)max(100, min(900, round((float)$value / 100) * 100));
        }

        return match ($value) {
            'normal'  => 400,
            'bold'    => 700,
            'bolder'  => ($inherited < 350) ? 400 : (($inherited < 550) ? 700 : 900),
            'lighter' => ($inherited < 550) ? 100 : (($inherited < 750) ? 400 : 700),
            default   => $inherited
        };
    }

    /**
     * Get the name of the face of a font's family for a weight and style - one the document has,
     * or a standard font, which is added to the document. An embedded font picks from the faces
     * embedded with it first. Without an italic face, the upright one is used; without any face
     * of the family, the font itself
     *
     * @param  Document\AbstractDocument $document
     * @param  string                    $font
     * @param  int                       $weight
     * @param  bool                      $italic
     * @return string
     */
    public static function resolve(Document\AbstractDocument $document, string $font, int $weight, bool $italic): string
    {
        $family   = self::family($font);
        $styles   = ($italic) ? [true, false] : [false];
        $standard = Document\Font::standardFonts();

        // An embedded font keeps to the faces embedded with it - a standard font of the same family
        // name (Arial-Black and Arial) is a different design, with fewer characters
        if ($document->hasFont($font) && !in_array($font, $standard)) {
            foreach ($styles as $style) {
                foreach (self::fallbackWeights($weight) as $w) {
                    foreach (self::faceNames($family, $w, $style) as $face) {
                        if ($document->hasFont($face) && !in_array($face, $standard)) {
                            return $face;
                        }
                    }
                }
            }
        }

        foreach ($styles as $style) {
            foreach (self::fallbackWeights($weight) as $w) {
                foreach (self::faceNames($family, $w, $style) as $face) {
                    if ($document->hasFont($face)) {
                        return $face;
                    }
                    if (in_array($face, $standard)) {
                        $document->addFont(new Document\Font($face));
                        return $face;
                    }
                }
            }
        }

        return $font;
    }

    /**
     * Get a font's family - its name without a weight or style after a '-' or ','
     *
     * @param  string $font
     * @return string
     */
    public static function family(string $font): string
    {
        $names = [];
        foreach (self::WEIGHT_NAMES as $weightNames) {
            foreach ($weightNames as $name) {
                if ($name !== '') {
                    $names[] = $name;
                }
            }
        }
        // Longest first, so 'SemiBold' isn't read as 'Bold'
        usort($names, fn($a, $b) => strlen($b) - strlen($a));

        $pattern = '/^(.+?)[-,](?:' . implode('|', $names) . ')?(?:Italic|Oblique)?$/';
        // Something must follow the separator - 'Brand-' is a name, not a family
        if (preg_match($pattern, $font, $matches) && (strlen($font) > strlen($matches[1]) + 1)) {
            return $matches[1];
        }

        return $font;
    }

    /**
     * Get the weights to try for a wanted weight, in CSS font-matching order
     *
     * @param  int $weight
     * @return array
     */
    protected static function fallbackWeights(int $weight): array
    {
        $lighter = ($weight > 100) ? range($weight - 100, 100, 100) : [];
        $heavier = ($weight < 900) ? range($weight + 100, 900, 100) : [];

        if ($weight == 400) {
            return array_merge([400, 500], range(300, 100, 100), range(600, 900, 100));
        } else if ($weight == 500) {
            return array_merge([500, 400], range(300, 100, 100), range(600, 900, 100));
        } else if ($weight < 400) {
            return array_merge([$weight], $lighter, $heavier);
        } else {
            return array_merge([$weight], $heavier, $lighter);
        }
    }

    /**
     * Get the names a face of a family, weight and style could have
     *
     * @param  string $family
     * @param  int    $weight
     * @param  bool   $italic
     * @return array
     */
    protected static function faceNames(string $family, int $weight, bool $italic): array
    {
        $faces = [];

        foreach (self::WEIGHT_NAMES[$weight] as $name) {
            $suffixes = ($italic) ? [$name . 'Italic', $name . 'Oblique'] : [$name];
            foreach ($suffixes as $suffix) {
                if ($suffix === '') {
                    $faces[] = $family;
                } else {
                    foreach (self::SEPARATORS as $separator) {
                        $faces[] = $family . $separator . $suffix;
                    }
                }
            }
        }

        return $faces;
    }

}
