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
namespace Pop\Pdf\Build\Html\Table;

use Pop\Color\Color;
use Pop\Dom\Child;
use Pop\Pdf\Build\Html\Parser;
use Pop\Pdf\Document;

/**
 * Pdf HTML table layout class
 *
 * Two-pass table rendering: measures natural column widths from cell
 * content, distributes the available table width across columns, then lays
 * out rows top to bottom with per-row page-break checks and header-row
 * repeat on page break.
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
     * Minimum row height
     */
    protected const MIN_ROW_HEIGHT = 20;

    /**
     * Render a <table> node onto the document
     *
     * @param  Parser $parser
     * @param  Child  $tableNode
     * @param  array  $styles
     * @param  int    $startX
     * @param  int    $tableWidth
     * @param  float  $startY
     * @return void
     */
    public static function render(Parser $parser, Child $tableNode, array $styles, int $startX, int $tableWidth, float $startY): void
    {
        $grid = Grid::build($tableNode);

        if ($grid->getRowCount() === 0) {
            return;
        }

        $columnWidths = self::calculateColumnWidths($parser, $grid, $tableWidth, $styles);
        $rows         = $grid->getRows();

        $rowHeights = [];
        foreach ($rows as $rowIndex => $row) {
            $rowHeights[$rowIndex] = self::measureRowHeight($parser, $row['cells'], $columnWidths, $styles, $startX);
        }

        $headerRows = [];
        foreach ($rows as $rowIndex => $row) {
            if ($row['isHeader']) {
                $headerRows[$rowIndex] = $row;
            }
        }

        $currentY   = $startY;
        $pageHeight = $parser->getPage()?->getHeight();
        $usableRowHeight = ($pageHeight !== null)
            ? ($pageHeight - $parser->getPageTopMargin() - $parser->getPageBottomMargin())
            : null;

        foreach ($rows as $rowIndex => $row) {
            $rowHeight = $rowHeights[$rowIndex];

            // A row taller than a full page's usable height can never fit
            // no matter how many times we break - breaking anyway would
            // just leave an empty page in front of it, so it's drawn
            // best-effort where we are instead (matches this project's
            // accepted no-cell/row-splitting-across-pages limitation).
            $fitsOnFreshPage = ($usableRowHeight === null) || ($rowHeight <= $usableRowHeight);

            if ((($currentY - $rowHeight) < $parser->getPageBottomMargin()) && $fitsOnFreshPage) {
                $currentY = $parser->newPage();

                if (!$row['isHeader']) {
                    foreach ($headerRows as $headerRowIndex => $headerRow) {
                        $headerHeight = $rowHeights[$headerRowIndex];
                        self::drawRow($parser, $headerRow['cells'], $columnWidths, $styles, $startX, $currentY, $rowHeights);
                        $currentY -= $headerHeight;
                    }
                }
            }

            self::drawRow($parser, $row['cells'], $columnWidths, $styles, $startX, $currentY, $rowHeights);
            $currentY -= $rowHeight;
        }

        $page = $parser->getPage();
        if ($page !== null) {
            // A best-effort oversized row above may have pushed $currentY
            // past the bottom margin - hand the next node a fresh page
            // rather than a Y position that would render it off-page and
            // effectively lose it.
            if ($currentY < $parser->getPageBottomMargin()) {
                $currentY = $parser->newPage();
                $page     = $parser->getPage();
            }

            $consumedY = ($page->getHeight() - $parser->getPageTopMargin()) - $currentY;
            $parser->setY((int) $consumedY);
            $parser->setYOverride((int) $currentY);
        }
    }

    /**
     * Calculate each column's width, distributing the table's available width
     *
     * @param  Parser $parser
     * @param  Grid   $grid
     * @param  int    $tableWidth
     * @param  array  $styles
     * @return array
     */
    protected static function calculateColumnWidths(Parser $parser, Grid $grid, int $tableWidth, array $styles): array
    {
        $columnCount = $grid->getColumnCount();
        if ($columnCount === 0) {
            return [];
        }

        // Each column's widest unwrapped line (its max-content width) and its longest word
        // (its min-content width), padding included
        $natural  = array_fill(0, $columnCount, 0.0);
        $minimum  = array_fill(0, $columnCount, 0.0);
        $explicit = array_fill(0, $columnCount, null);

        foreach ($grid->getRows() as $row) {
            foreach ($row['cells'] as $cell) {
                $cellStyles     = self::cellStyles($parser, $cell, $styles);
                [$word, $line]  = self::contentWidths($parser, $cell, $cellStyles);
                $padding        = $cellStyles['paddingLeft'] + $cellStyles['paddingRight'];

                $perColumn = ($line + $padding) / $cell->getColSpan();
                $minPerCol = ($word + $padding) / $cell->getColSpan();
                for ($c = $cell->getCol(); $c < ($cell->getCol() + $cell->getColSpan()); $c++) {
                    if ($c < $columnCount) {
                        $natural[$c] = max($natural[$c], $perColumn);
                        $minimum[$c] = max($minimum[$c], $minPerCol);
                    }
                }

                if ($cell->getColSpan() === 1) {
                    $widthValue = !empty($cellStyles['width']) ? (string) $cellStyles['width'] : $cell->getNode()->getAttribute('width');
                    if (!empty($widthValue)) {
                        $resolved = self::resolveExplicitWidth((string) $widthValue, $tableWidth);
                        if ($resolved !== null) {
                            $explicit[$cell->getCol()] = max($explicit[$cell->getCol()] ?? 0.0, $resolved);
                        }
                    }
                }
            }
        }

        $explicitTotal    = 0.0;
        $naturalRemaining = 0.0;
        $minimumRemaining = 0.0;
        $autoColumnCount  = 0;

        foreach ($natural as $i => $w) {
            if ($explicit[$i] !== null) {
                $explicitTotal += $explicit[$i];
            } else {
                $naturalRemaining += $w;
                $minimumRemaining += $minimum[$i];
                $autoColumnCount++;
            }
        }

        // If the explicit-width columns alone already exceed the table's
        // available width, scale them all down proportionally to fit -
        // otherwise a column renders past the page's right edge, and every
        // auto column collapses to 0 width.
        $explicitScale = (($explicitTotal > $tableWidth) && ($explicitTotal > 0))
            ? ($tableWidth / $explicitTotal) : 1.0;

        $remainingWidth = max(0.0, $tableWidth - min($explicitTotal, $tableWidth));

        // Auto columns, as a browser lays them out: if everything fits unwrapped, each gets its
        // share of the width in proportion to its unwrapped width. Otherwise each gets at least its
        // longest word, and the rest is shared in proportion to how much more each could use. If
        // even the longest words don't fit, they're scaled down together.
        $widths = [];
        foreach ($natural as $i => $w) {
            if ($explicit[$i] !== null) {
                $widths[$i] = $explicit[$i] * $explicitScale;
            } else if (($naturalRemaining > 0) && ($naturalRemaining <= $remainingWidth)) {
                $widths[$i] = ($w / $naturalRemaining) * $remainingWidth;
            } else if (($minimumRemaining > 0) && ($minimumRemaining >= $remainingWidth)) {
                $widths[$i] = ($minimum[$i] / $minimumRemaining) * $remainingWidth;
            } else if ($naturalRemaining > 0) {
                $growth     = $naturalRemaining - $minimumRemaining;
                $widths[$i] = $minimum[$i] + (($growth > 0) ? (($w - $minimum[$i]) / $growth) * ($remainingWidth - $minimumRemaining) : 0);
            } else {
                $widths[$i] = $remainingWidth / max(1, $autoColumnCount);
            }
        }

        return $widths;
    }

    /**
     * A cell's longest word and widest unwrapped line, without padding - measured from the runs
     * it's drawn as, so each word is measured in its own font (a <strong> in bold, say)
     *
     * @param  Parser $parser
     * @param  Cell   $cell
     * @param  array  $cellStyles
     * @return array  [word, line]
     */
    protected static function contentWidths(Parser $parser, Cell $cell, array $cellStyles): array
    {
        $stream  = self::cellStream($parser, $cell, $cellStyles, 0.0, 0.0, PHP_INT_MAX, false);
        $longest = 0.0;
        $widest  = 0.0;
        $word    = 0.0;
        $line    = 0.0;
        $space   = 0.0;

        foreach ($stream->getTextStreams() as $run) {
            if ($run['newLine']) {
                $longest = max($longest, $word);
                $widest  = max($widest, $line);
                $word    = 0.0;
                $line    = 0.0;
                $space   = 0.0;
            }
            // A spacer (an inline element's padding or margin) is width beside the word it goes with
            if (isset($run['space'])) {
                $line  += $space + $run['space'];
                $space  = 0.0;
                $word  += $run['space'];
                continue;
            }
            $font = $parser->getDocument()->getFont($run['font']);
            foreach (explode(' ', $run['string']) as $k => $piece) {
                // A space ends a word; it's only counted between words (a preformatted one always is)
                if ($k > 0) {
                    $longest = max($longest, $word);
                    $word    = 0.0;
                    if (!empty($run['preformatted'])) {
                        $line += $font->getStringWidth(' ', $run['size']);
                    } else if ($line > 0) {
                        $space = $font->getStringWidth(' ', $run['size']);
                    }
                }
                if ($piece !== '') {
                    $width  = $font->getStringWidth($piece, $run['size']);
                    $line  += $space + $width;
                    $space  = 0.0;
                    $word  += $width;
                }
            }
        }

        return [max($longest, $word), max($widest, $line)];
    }

    /**
     * Resolve a CSS width value (px or %) against the table's available width
     *
     * @param  string $value
     * @param  int    $tableWidth
     * @return ?float
     */
    protected static function resolveExplicitWidth(string $value, int $tableWidth): ?float
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        if (str_ends_with($value, '%')) {
            return $tableWidth * ((float) rtrim($value, '%') / 100);
        }

        $numeric = (float) $value;
        return ($numeric > 0) ? $numeric : null;
    }

    /**
     * Measure a row's height as the max wrapped height across its cells
     *
     * @param  Parser $parser
     * @param  array  $cells
     * @param  array  $columnWidths
     * @param  array  $styles
     * @param  int    $startX
     * @return float
     */
    protected static function measureRowHeight(Parser $parser, array $cells, array $columnWidths, array $styles, int $startX): float
    {
        $maxHeight = 0.0;

        foreach ($cells as $cell) {
            $cellStyles = self::cellStyles($parser, $cell, $styles);
            $textWidth  = max(1.0, self::spanWidth($columnWidths, $cell) - $cellStyles['paddingLeft'] - $cellStyles['paddingRight']);
            $textX      = $startX + self::widthBeforeColumn($columnWidths, $cell->getCol()) + $cellStyles['paddingLeft'];

            // Laid out at the x it's drawn at, so it wraps exactly as it's drawn - without recording link targets
            $stream     = self::cellStream($parser, $cell, $cellStyles, $textX, 0.0, self::cellTextEdge($textX, $textWidth), false);
            // measureHeight() counts the first line as the first run's font size - that line is a line height instead
            $runs       = $stream->getTextStreams();
            $firstSize  = !empty($runs) ? $runs[array_key_first($runs)]['size'] : $cellStyles['fontSize'];
            $textHeight = $stream->measureHeight($parser->getDocument()->getFonts()) - $firstSize + $cellStyles['lineHeight'];

            $height    = $textHeight + $cellStyles['paddingTop'] + $cellStyles['paddingBottom'];
            $maxHeight = max($maxHeight, $height);
        }

        return max($maxHeight, self::MIN_ROW_HEIGHT);
    }

    /**
     * Draw one row: each cell's box, then its wrapped text
     *
     * @param  Parser $parser
     * @param  array  $cells
     * @param  array  $columnWidths
     * @param  array  $styles
     * @param  int    $startX
     * @param  float  $rowTopY
     * @param  array  $rowHeights
     * @return void
     */
    protected static function drawRow(Parser $parser, array $cells, array $columnWidths, array $styles, int $startX, float $rowTopY, array $rowHeights): void
    {
        // A link target on the table, or before it, lands on that row too
        $parser->recordPendingTargets((int) $rowTopY);

        foreach ($cells as $cell) {
            $cellX      = $startX + self::widthBeforeColumn($columnWidths, $cell->getCol());
            $cellWidth  = self::spanWidth($columnWidths, $cell);
            $cellHeight = self::spanHeight($rowHeights, $cell);
            $cellStyles = self::cellStyles($parser, $cell, $styles);

            $parser->drawBox($cellX, $rowTopY, $cellWidth, $cellHeight, $cellStyles);

            // The cell's text is laid out as a paragraph's is - formatting, and links that work
            $textWidth = max(1.0, $cellWidth - $cellStyles['paddingLeft'] - $cellStyles['paddingRight']);
            $textX     = $cellX + $cellStyles['paddingLeft'];
            // Each line is a line-height tall with the text centred in it, as in a paragraph
            $textY     = $rowTopY - $cellStyles['paddingTop'] - (($cellStyles['lineHeight'] - $cellStyles['fontSize']) / 2)
                - $cellStyles['fontSize'];

            // A list item's marker goes on the first cell's baseline in the table's first row, on
            // whichever page that row landed - it's drawn once, so later cells and rows leave it
            $parser->drawPendingMarker($textY);
            $stream    = self::cellStream($parser, $cell, $cellStyles, $textX, $textY, self::cellTextEdge($textX, $textWidth), true);

            if ($stream->hasTextStreams()) {
                $page = $parser->getPage();
                $page->addTextStream($stream);
                $parser->addBlockInlineBoxes([[$page, $stream]]);
                $parser->addBlockLinks([[$page, $stream]]);
            }
        }
    }

    /**
     * Resolve one cell's styles from its own tag/attributes, inheriting the table's styles
     *
     * @param  Parser $parser
     * @param  Cell   $cell
     * @param  array  $parentStyles
     * @return array
     */
    protected static function cellStyles(Parser $parser, Cell $cell, array $parentStyles): array
    {
        $node      = $cell->getNode();
        $ancestors = self::cellAncestors($cell);
        foreach (array_reverse($ancestors) as $ancestor) {
            $parser->pushElement($ancestor->getNodeName(), $ancestor->getAttributes());
        }

        $styles = $parser->prepareNodeStyles($node->getNodeName(), $node->getAttributes(), $parentStyles);

        foreach ($ancestors as $ancestor) {
            $parser->popElement();
        }

        return $styles;
    }

    /**
     * A cell's <tr>, and its <thead>/<tbody>/<tfoot> when it has one - the elements between it and
     * the <table> the parser already pushed, nearest first
     *
     * @param  Cell $cell
     * @return array
     */
    protected static function cellAncestors(Cell $cell): array
    {
        $ancestors = [];
        $parent    = $cell->getNode()->getParent();
        while (($parent instanceof Child) && ($parent->getNodeName() !== 'table')) {
            $ancestors[] = $parent;
            $parent      = $parent->getParent();
        }
        return $ancestors;
    }

    /**
     * The x a cell's text wraps at - a line fits when its width is at most the whole points of the
     * text width, as cell text has always wrapped; a text stream wraps at or past its edge
     *
     * @param  float $textX
     * @param  float $textWidth
     * @return float
     */
    protected static function cellTextEdge(float $textX, float $textWidth): float
    {
        return $textX + floor($textWidth) + 0.001;
    }

    /**
     * Lay out a cell's text in a stream, with the cell and its ancestors as the context its
     * inline elements' styles are matched in
     *
     * @param  Parser $parser
     * @param  Cell   $cell
     * @param  array  $cellStyles
     * @param  float  $x
     * @param  float  $y
     * @param  float  $edgeX
     * @param  bool   $record
     * @return Document\Page\Text\Stream
     */
    protected static function cellStream(
        Parser $parser, Cell $cell, array $cellStyles, float $x, float $y, float $edgeX, bool $record
    ): Document\Page\Text\Stream
    {
        $node      = $cell->getNode();
        $ancestors = self::cellAncestors($cell);
        foreach (array_reverse($ancestors) as $ancestor) {
            $parser->pushElement($ancestor->getNodeName(), $ancestor->getAttributes());
        }
        $parser->pushElement($node->getNodeName(), $node->getAttributes());

        $stream = $parser->createInlineStream($node, $cellStyles, $x, $y, $edgeX, $record);

        $parser->popElement();
        foreach ($ancestors as $ancestor) {
            $parser->popElement();
        }

        return $stream;
    }

    /**
     * Resolve a cell's trimmed, whitespace-collapsed text content
     *
     * Uses getTextContent(false) rather than pop-dom's ignoreWhiteSpace=true
     * mode, which normalizes every '.' into '. ' (sentence-punctuation
     * spacing) - correct for prose, but it mangles decimal numbers like
     * "$19.99" into "$19. 99". Whitespace/newlines from HTML source
     * formatting are collapsed here instead, without that side effect -
     * unless the cell is 'white-space: pre', which keeps them.
     *
     * @param  Cell  $cell
     * @param  array $cellStyles
     * @return string
     */
    protected static function cellText(Cell $cell, array $cellStyles): string
    {
        $text = $cell->getNode()->getTextContent(false);
        if ($cellStyles['whiteSpace'] == 'pre') {
            return rtrim($text);
        }
        return trim(preg_replace('/\s+/', ' ', $text));
    }

    /**
     * Sum the widths of every column a cell spans
     *
     * @param  array $columnWidths
     * @param  Cell  $cell
     * @return float
     */
    protected static function spanWidth(array $columnWidths, Cell $cell): float
    {
        $width = 0.0;
        for ($c = $cell->getCol(); $c < ($cell->getCol() + $cell->getColSpan()); $c++) {
            $width += $columnWidths[$c] ?? 0.0;
        }
        return $width;
    }

    /**
     * Sum the heights of every row a cell spans
     *
     * @param  array $rowHeights
     * @param  Cell  $cell
     * @return float
     */
    protected static function spanHeight(array $rowHeights, Cell $cell): float
    {
        $height = 0.0;
        for ($r = $cell->getRow(); $r < ($cell->getRow() + $cell->getRowSpan()); $r++) {
            $height += $rowHeights[$r] ?? 0.0;
        }
        return $height;
    }

    /**
     * Sum the widths of every column before a given column index
     *
     * @param  array $columnWidths
     * @param  int   $col
     * @return float
     */
    protected static function widthBeforeColumn(array $columnWidths, int $col): float
    {
        $width = 0.0;
        for ($c = 0; $c < $col; $c++) {
            $width += $columnWidths[$c] ?? 0.0;
        }
        return $width;
    }

}
