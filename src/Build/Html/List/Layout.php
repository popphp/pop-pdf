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
namespace Pop\Pdf\Build\Html\List;

use Pop\Color\Color;
use Pop\Dom\Child;
use Pop\Pdf\Build\Html\Parser;
use Pop\Pdf\Document;

/**
 * Pdf HTML list layout class
 *
 * Lays out the items of a <ul> or <ol> one block at a time through the parser,
 * leaving each item's marker pending so that the first block the item draws
 * places the marker on its first baseline. Bullets are drawn as shapes rather
 * than glyphs, so they don't depend on the font having them.
 *
 * @category   Pop
 * @package    Pop\Pdf
 * @author     Nick Sagona, III <nick@popphp.org>
 * @copyright  Copyright (c) 2009-2026 Nick Sagona, III
 * @license    https://www.popphp.org/license     New BSD License
 * @version    6.2.0
 */
class Layout
{

    /**
     * Supported marker types
     */
    public const MARKER_TYPES = ['disc', 'circle', 'square', 'decimal', 'none'];

    /**
     * Render a list's items
     *
     * @param  Parser $parser
     * @param  Child  $listNode
     * @param  array  $styles
     * @param  int    $depth
     * @return void
     */
    public static function render(Parser $parser, Child $listNode, array $styles, int $depth): void
    {
        $listTag = $listNode->getNodeName();
        $number  = ($listNode->hasAttribute('start')) ? (int)$listNode->getAttribute('start') : 1;
        $k       = 0;

        foreach ($listNode->getChildNodes() as $node) {
            if ($node->getNodeName() == 'li') {
                // An empty item - or one with only whitespace in it - draws nothing,
                // not even its marker, but still uses up its number
                if ((trim((string)$node->getNodeValue()) === '') && !$node->hasChildNodes()) {
                    $number++;
                    continue;
                }

                $itemStyles = $parser->prepareNodeStyles('li', $node->getAttributes(), $styles);
                $type       = self::markerType($listTag, $depth, $itemStyles['listStyleType']);

                if ($type != 'none') {
                    $text = self::markerText($type, $number);
                    $parser->setPendingMarker([
                        'type'     => $type,
                        'number'   => $number,
                        'contentX' => $parser->getBlockLeft() + $itemStyles['marginLeft'] + $itemStyles['paddingLeft'],
                        'font'     => $itemStyles['currentFont'],
                        'fontSize' => $itemStyles['fontSize'],
                        'color'    => $itemStyles['color'],
                        'width'    => ($text !== null) ?
                            $parser->getDocument()->getFont($itemStyles['currentFont'])->getStringWidth($text, $itemStyles['fontSize']) : 0
                    ]);
                }

                $parser->addNodeToDocument($node, $k++, $styles);

                // An item that drew nothing must not hand its marker to the next one
                $parser->setPendingMarker(null);
                $number++;
            } else {
                $parser->addNodeToDocument($node, $k++, $styles);
            }
        }
    }

    /**
     * Get the marker type for a list item
     *
     * @param  string  $listTag
     * @param  int     $depth
     * @param  ?string $cssType
     * @return string
     */
    public static function markerType(string $listTag, int $depth, ?string $cssType): string
    {
        if (($cssType !== null) && in_array($cssType, self::MARKER_TYPES)) {
            return $cssType;
        }

        if ($listTag == 'ol') {
            return 'decimal';
        }

        return match ($depth) {
            1       => 'disc',
            2       => 'circle',
            default => 'square'
        };
    }

    /**
     * Get the marker text for a list item - null for a marker drawn as a shape
     *
     * @param  string $type
     * @param  int    $number
     * @return ?string
     */
    public static function markerText(string $type, int $number): ?string
    {
        return ($type == 'decimal') ? $number . '.' : null;
    }

    /**
     * Draw a list item's marker, to the left of the item's content, on its first baseline
     *
     * @param  Document\Page $page
     * @param  array         $marker
     * @param  float         $baselineY
     * @return void
     */
    public static function drawMarker(Document\Page $page, array $marker, float $baselineY): void
    {
        $size  = $marker['fontSize'];
        $gap   = $size * 0.5;
        $r     = $size * 0.2;
        $color = new Color\Rgb($marker['color'][0], $marker['color'][1], $marker['color'][2]);

        // Bullets sit centred on the x-height, not on the baseline
        $centreY = $baselineY + ($size * 0.3);

        switch ($marker['type']) {
            case 'decimal':
                $text = new Document\Page\Text(self::markerText('decimal', $marker['number']), $size);
                $text->setFillColor($color);
                $page->addText($text, $marker['font'], $marker['contentX'] - $gap - $marker['width'], $baselineY);
                break;
            case 'disc':
                $path = new Document\Page\Path(Document\Page\Path::FILL);
                $path->setFillColor($color);
                $path->drawCircle($marker['contentX'] - $gap - $r, $centreY, $r);
                $page->addPath($path);
                break;
            case 'circle':
                $path = new Document\Page\Path(Document\Page\Path::STROKE);
                $path->setStrokeColor($color);
                $path->setStroke(0.75);
                $path->drawCircle($marker['contentX'] - $gap - $r, $centreY, $r);
                $page->addPath($path);
                break;
            case 'square':
                $path = new Document\Page\Path(Document\Page\Path::FILL);
                $path->setFillColor($color);
                $path->drawSquare($marker['contentX'] - $gap - (2 * $r), $centreY - $r, 2 * $r);
                $page->addPath($path);
                break;
        }
    }

}
