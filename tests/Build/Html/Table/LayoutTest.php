<?php

namespace Pop\Pdf\Test\Build\Html\Table;

use Pop\Dom\Child;
use Pop\Pdf\Build\Html\Parser;
use Pop\Pdf\Build\Html\Table\Grid;
use Pop\Pdf\Build\Html\Table\Layout;
use Pop\Pdf\Document;
use PHPUnit\Framework\TestCase;

class LayoutTest extends TestCase
{

    /**
     * Child::parseString() returns an array of top-level nodes when the
     * given string doesn't contain <html>/<body> wrapper tags (as is the
     * case for every bare <table>...</table> fixture below), rather than a
     * single Child. Unwrap it here so Layout::render(), which is correctly
     * typed to accept only a Child, gets a Child. (Same fact discovered
     * during Task 3's GridTest - see that file's identical helper.)
     */
    protected function parseTable(string $html): Child
    {
        $parsed = Child::parseString($html);
        return is_array($parsed) ? $parsed[0] : $parsed;
    }

    protected function makeParser(): Parser
    {
        $doc = new Document();
        return new Parser($doc);
    }

    protected function baseStyles(Parser $parser): array
    {
        return $parser->prepareNodeStyles('table');
    }

    /**
     * Invoke one of Layout's protected static helpers directly - used only
     * for the couple of guard clauses (an empty-grid short-circuit, a
     * blank/percentage width parse) that Grid's own invariants make
     * unreachable through Layout::render()'s public entry point.
     */
    protected function callLayoutStatic(string $method, array $args): mixed
    {
        $ref = new \ReflectionMethod(Layout::class, $method);
        return $ref->invokeArgs(null, $args);
    }

    public function testRendersATextCellOnThePage()
    {
        $parser = $this->makeParser();
        $table  = $this->parseTable('<table><tr><td>Hello</td></tr></table>');
        $styles = $this->baseStyles($parser);

        Layout::render($parser, $table, $styles, 60, 400, $parser->getCurrentY());

        $page = $parser->getDocument()->getPage(1);
        $this->assertTrue($page->hasTextStreams());
    }

    public function testColumnWidthsRespectExplicitCssWidth()
    {
        $parser = $this->makeParser();
        $parser->parseCss('.wide { width: 300px; }');
        $table  = $this->parseTable(
            '<table><tr><td class="wide">A</td><td>B</td></tr></table>'
        );
        $styles = $this->baseStyles($parser);

        // Rendering must not throw and must produce two distinctly-x-positioned
        // text runs (the exact widths are covered by ColumnWidth-focused
        // assertions in the integration test in Task 6 - this test's job is
        // just to confirm the explicit-width path doesn't crash and DOES
        // differentiate column 1 from column 0 meaningfully).
        Layout::render($parser, $table, $styles, 60, 400, $parser->getCurrentY());

        $page  = $parser->getDocument()->getPage(1);
        $texts = $this->cellTexts($page);
        $this->assertCount(2, $texts);
        $this->assertNotEquals($texts[0]['x'], $texts[1]['x']);
    }

    public function testLongTableSpansMultiplePagesWithRepeatedHeader()
    {
        $parser = $this->makeParser();

        $rows = '<tr><th>Col</th></tr>';
        for ($i = 0; $i < 80; $i++) {
            $rows .= '<tr><td>Row ' . $i . '</td></tr>';
        }
        $table  = $this->parseTable('<table>' . $rows . '</table>');
        $styles = $this->baseStyles($parser);

        Layout::render($parser, $table, $styles, 60, 400, $parser->getCurrentY());

        $doc = $parser->getDocument();
        $this->assertGreaterThan(1, $doc->getNumberOfPages());

        // The header text ("Col") must appear on more than one page.
        $pagesWithHeader = 0;
        for ($p = 1; $p <= $doc->getNumberOfPages(); $p++) {
            foreach ($this->cellTexts($doc->getPage($p)) as $entry) {
                if ($entry['string'] === 'Col') {
                    $pagesWithHeader++;
                    break;
                }
            }
        }
        $this->assertGreaterThan(1, $pagesWithHeader);
    }

    public function testEmptyTableRendersNothingWithoutError()
    {
        $parser = $this->makeParser();
        $table  = $this->parseTable('<table></table>');
        $styles = $this->baseStyles($parser);

        // A dummy $startY is fine here - render() returns early for an
        // empty grid, before $startY (or getCurrentY(), which would create
        // a page as a side effect) is ever touched. Calling getCurrentY()
        // here instead would defeat the assertion below.
        Layout::render($parser, $table, $styles, 60, 400, 0.0);

        $this->assertFalse($parser->getDocument()->hasPages());
    }

    public function testColumnWidthsRespectHtmlWidthAttribute()
    {
        $parser = $this->makeParser();
        $table  = $this->parseTable(
            '<table><tr><td width="300">A</td><td>bb</td></tr></table>'
        );
        $styles = $this->baseStyles($parser);

        // No CSS width is set anywhere here - only the HTML `width` attribute
        // on the first <td>. Column 0 should get ~300pt (of the 400pt table
        // width), so the second cell's text should land at x ~= 360
        // (startX 60 + 300), not at the ~210 it would land at if the
        // attribute were ignored and the width were split naturally.
        Layout::render($parser, $table, $styles, 60, 400, $parser->getCurrentY());

        $page  = $parser->getDocument()->getPage(1);
        $texts = $this->cellTexts($page);
        $this->assertCount(2, $texts);
        $this->assertEquals(60, $texts[0]['x']);
        $this->assertEquals(360, $texts[1]['x']);
    }

    public function testRowspanCellDrawnBoxSpansCombinedRowHeight()
    {
        $parser = $this->makeParser();
        $parser->parseCss('td { border-width: 1px; border-color: #000000; }');
        $table  = $this->parseTable(
            '<table><tr><td rowspan="2">Tall</td><td>B1</td></tr><tr><td>B2</td></tr></table>'
        );
        $styles = $this->baseStyles($parser);

        Layout::render($parser, $table, $styles, 60, 400, $parser->getCurrentY());

        $page = $parser->getDocument()->getPage(1);

        $heights = [];
        foreach ($page->getPaths() as $path) {
            foreach ($path->getStreams() as $stream) {
                if (preg_match('/\{x\}\]\s*\[\{y\}\]\s*([\d.]+)\s+([\d.]+)\s+re/', $stream['stream'], $matches)) {
                    $heights[] = (float) $matches[2];
                }
            }
        }

        // Three cells drawn (rowspan "Tall", "B1", "B2"). The rowspan cell's
        // rectangle height must be double a non-spanning cell's height.
        $this->assertCount(3, $heights);
        $this->assertEquals($heights[1], $heights[2]);
        $this->assertEquals($heights[1] * 2, $heights[0]);
    }

    public function testDecimalNumberInCellDoesNotGetSpuriousSpaceAfterDecimalPoint()
    {
        $parser = $this->makeParser();
        $table  = $this->parseTable('<table><tr><td>$19.99</td></tr></table>');
        $styles = $this->baseStyles($parser);

        Layout::render($parser, $table, $styles, 60, 400, $parser->getCurrentY());

        $page  = $parser->getDocument()->getPage(1);
        $texts = $this->cellTexts($page);
        $this->assertCount(1, $texts);
        $this->assertEquals('$19.99', $texts[0]['string']);
    }

    public function testRendersWhenNoPageHasBeenCreatedYet()
    {
        // The parser's own getCurrentY() creates a page as a side effect, so
        // for this test $startY is passed in raw (0.0) without calling it -
        // meaning Parser::getPage() is still null when render() starts.
        // That makes the page-height lookup in render() null too, which
        // exercises the "no usable-row-height cap" branch: a row that
        // wouldn't fit is still allowed to trigger a fresh page rather than
        // being compared against a real page height.
        $parser = $this->makeParser();
        $table  = $this->parseTable('<table><tr><td>Hello</td></tr></table>');
        $styles = $this->baseStyles($parser);

        $this->assertFalse($parser->getDocument()->hasPages());

        Layout::render($parser, $table, $styles, 60, 400, 0.0);

        $page = $parser->getDocument()->getPage(1);
        $this->assertNotNull($page);
        $this->assertTrue($page->hasTextStreams());
    }

    public function testOversizedRowIsDrawnBestEffortAndHandsBackAFreshPage()
    {
        // A single row whose wrapped content is taller than any page's
        // usable height can never be made to fit by breaking - render()'s
        // own comment documents this as an accepted limitation, drawing it
        // in place instead. That pushes $currentY deep past the bottom
        // margin, so once the (only) row is done, render() must still hand
        // back a fresh page for whatever content comes after the table.
        $parser = $this->makeParser();
        $startY = $parser->getCurrentY();
        $table  = $this->parseTable('<table><tr><td>' . str_repeat('word ', 2000) . '</td></tr></table>');
        $styles = $this->baseStyles($parser);

        $pagesBefore = $parser->getDocument()->getNumberOfPages();

        Layout::render($parser, $table, $styles, 60, 400, $startY);

        $this->assertGreaterThan($pagesBefore, $parser->getDocument()->getNumberOfPages());
    }

    public function testEmptyCellGetsFullTableWidthAndDrawsNoText()
    {
        // A single column whose only cell is empty has zero natural width
        // (no text, no padding) - calculateColumnWidths()'s proportional
        // split divides zero by zero, so it must fall back to splitting the
        // remaining width evenly across the auto columns instead. drawRow()
        // must also skip creating a Text object for the empty cell (while
        // still drawing its box).
        $parser = $this->makeParser();
        $parser->parseCss('td { border-width: 1px; border-color: #000000; }');
        $table  = $this->parseTable('<table><tr><td></td></tr></table>');
        $styles = $this->baseStyles($parser);

        Layout::render($parser, $table, $styles, 60, 400, $parser->getCurrentY());

        $page = $parser->getDocument()->getPage(1);
        $this->assertFalse($page->hasText());

        $widths = [];
        foreach ($page->getPaths() as $path) {
            foreach ($path->getStreams() as $stream) {
                if (preg_match('/\{x\}\]\s*\[\{y\}\]\s*([\d.]+)\s+([\d.]+)\s+re/', $stream['stream'], $matches)) {
                    $widths[] = (float) $matches[1];
                }
            }
        }
        $this->assertCount(1, $widths);
        $this->assertEquals(400.0, $widths[0]);
    }

    public function testBlankWidthAttributeIsTreatedAsNoExplicitWidth()
    {
        // A width="   " attribute is non-empty as a raw string, so it still
        // reaches resolveExplicitWidth(), but trims down to '' there - that
        // must resolve to null (no explicit width) rather than being parsed
        // as a numeric 0, so the column falls back to the natural/auto
        // split, landing "B" at the same x as if width had been omitted
        // entirely.
        $parser    = $this->makeParser();
        $table     = $this->parseTable('<table><tr><td width="   ">A</td><td>B</td></tr></table>');
        $styles    = $this->baseStyles($parser);
        Layout::render($parser, $table, $styles, 60, 400, $parser->getCurrentY());
        $texts = $this->cellTexts($parser->getDocument()->getPage(1));

        $parser2 = $this->makeParser();
        $table2  = $this->parseTable('<table><tr><td>A</td><td>B</td></tr></table>');
        $styles2 = $this->baseStyles($parser2);
        Layout::render($parser2, $table2, $styles2, 60, 400, $parser2->getCurrentY());
        $texts2 = $this->cellTexts($parser2->getDocument()->getPage(1));

        $this->assertEquals($texts2[1]['x'], $texts[1]['x']);
    }

    public function testPercentageWidthAttributeIsResolvedAgainstTableWidth()
    {
        $parser = $this->makeParser();
        $table  = $this->parseTable('<table><tr><td width="50%">A</td><td>B</td></tr></table>');
        $styles = $this->baseStyles($parser);

        Layout::render($parser, $table, $styles, 60, 400, $parser->getCurrentY());

        $texts = $this->cellTexts($parser->getDocument()->getPage(1));
        // 50% of a 400pt table is 200pt, so the second cell's text starts
        // at startX (60) + 200 = 260.
        $this->assertEquals(260, $texts[1]['x']);
    }

    public function testResolveExplicitWidthReturnsNullForBlankValue()
    {
        $result = $this->callLayoutStatic('resolveExplicitWidth', ['   ', 400]);
        $this->assertNull($result);
    }

    public function testResolveExplicitWidthResolvesPercentage()
    {
        $result = $this->callLayoutStatic('resolveExplicitWidth', ['50%', 400]);
        $this->assertEquals(200.0, $result);
    }

    public function testCalculateColumnWidthsReturnsEmptyArrayForAZeroColumnGrid()
    {
        // Grid's own invariants mean a real, parsed grid never has rows
        // without columns - this exercises calculateColumnWidths()'s own
        // guard clause directly, for the one grid shape (no rows at all)
        // where columnCount is genuinely 0.
        $parser = $this->makeParser();
        $table  = $this->parseTable('<table></table>');
        $grid   = Grid::build($table);

        $result = $this->callLayoutStatic('calculateColumnWidths', [$parser, $grid, 400, []]);
        $this->assertEquals([], $result);
    }

    /**
     * Each cell's text as the page draws it - a text stream per cell, from its first line's start
     */
    protected function cellTexts(\Pop\Pdf\Document\Page $page): array
    {
        $texts = [];
        foreach ($page->getTextStreams() as $stream) {
            $texts[] = [
                'string' => implode(' ', array_column($stream->getTextStreams(), 'string')),
                'x'      => $stream->getStartX(),
                'y'      => $stream->getStartY()
            ];
        }
        return $texts;
    }

    /**
     * Each cell background's rectangle on a page, as ['x', 'bottom', 'right', 'top']
     */
    protected function cellBoxes(\Pop\Pdf\Document\Page $page): array
    {
        $boxes = [];
        foreach (array_merge($page->getBackgroundPaths(), $page->getPaths()) as $path) {
            foreach ($path->getStreams() as $stream) {
                // The rectangle's corner is in its points; its width and height are in the stream
                if (isset($stream['points'][0]) && preg_match('/\] (\S+) (\S+) re/', $stream['stream'], $m)) {
                    $x = (float)$stream['points'][0]['x'];
                    $y = (float)$stream['points'][0]['y'];
                    $boxes[] = ['x' => $x, 'bottom' => $y, 'right' => $x + (float)$m[1], 'top' => $y + (float)$m[2]];
                }
            }
        }
        return $boxes;
    }

    public function testCellTextIsCentredInItsLine()
    {
        $doc   = Parser::parseString('<table><tr><td style="font-size: 10px; line-height: 20px; padding: 4px; background-color: #cccccc;">x</td></tr></table>')->process();
        $boxes = $this->cellBoxes($doc->getPage(1));
        $this->assertCount(1, $boxes);
        $this->assertEqualsWithDelta(20 + 8, $boxes[0]['top'] - $boxes[0]['bottom'], 0.01);
        $this->assertEqualsWithDelta($boxes[0]['top'] - 4 - 5 - 10, $this->cellTexts($doc->getPage(1))[0]['y'], 0.01);
    }

    public function testRepeatedHeaderAndMixedSizesStayInRow()
    {
        $rows = '';
        for ($i = 1; $i <= 50; $i++) {
            $rows .= '<tr><td style="font-size: 20px;">Big ' . $i . '</td><td>small ' . $i . '</td></tr>';
        }
        $doc = Parser::parseString('<style>td, th { background-color: #eeeeee; padding: 2px; }</style>' .
            '<table><thead><tr><th>Head</th><th>Other</th></tr></thead><tbody>' . $rows . '</tbody></table>')->process();
        $this->assertGreaterThan(1, $doc->getNumberOfPages());

        for ($p = 1; $p <= $doc->getNumberOfPages(); $p++) {
            $page  = $doc->getPage($p);
            $boxes = $this->cellBoxes($page);
            $this->assertContains('Head', array_column($this->cellTexts($page), 'string'), "header on page {$p}");
            foreach ($this->cellTexts($page) as $text) {
                $inside = array_filter($boxes, fn($b) => ($text['x'] >= $b['x']) && ($text['x'] < $b['right']) &&
                    ($text['y'] > $b['bottom']) && ($text['y'] < $b['top']));
                $this->assertNotEmpty($inside, "'{$text['string']}' on page {$p} sits in its cell");
            }
        }
    }

    public function testListMarkerSitsOnTheFirstCellsBaseline()
    {
        foreach (['', 'td { padding: 6px; line-height: 20px; }'] as $css) {
            $doc     = Parser::parseString('<style>' . $css . '</style><ol><li><table><tr><td>Cell</td><td>Other</td></tr></table></li></ol>')->process();
            $markers = $doc->getPage(1)->getText();
            $this->assertCount(1, $markers);
            $this->assertEqualsWithDelta($this->cellTexts($doc->getPage(1))[0]['y'], $markers[0]['y'], 0.01, $css);
        }
    }

    /**
     * Each cell's first baseline - from where its first word is drawn
     */
    protected function firstBaselines(\Pop\Pdf\Document $doc): array
    {
        $baselines = [];
        foreach ($doc->getPage(1)->getTextStreams() as $stream) {
            $boxes       = $stream->getRunBoxes(array_keys($stream->getTextStreams()), $doc->getFonts());
            $baselines[] = round($boxes[0]['y'] + 0.2 * $boxes[0]['height'], 3);
        }
        return $baselines;
    }

    public function testColumnIsNeverNarrowerThanItsLongestWord()
    {
        $parser = new Parser();
        $parser->parseCss('body { font-size: 10px; } td, th { border-width: 1px; padding: 4px; }');
        $parser->parseHtml('<html><body><table><tr><th>Term</th><th>Required</th><th>What it means</th></tr>'
            . '<tr><td><strong>Resource</strong></td><td>yes</td><td>' . str_repeat('An area of the API that permissions are given for. ', 4) . '</td></tr>'
            . '<tr><td>Short</td><td>no</td><td>A cell.</td></tr></table></body></html>');
        $doc   = $parser->process();
        $bold  = new \Pop\Pdf\Document\Font('Arial,Bold');
        $texts = $this->cellTexts($doc->getPage(1));
        // Column 1 holds bold 'Resource', column 2 the bold 'Required' header - each plus its padding
        $this->assertGreaterThanOrEqual($bold->getStringWidth('Resource', 10) + 8 - 0.001, $texts[1]['x'] - $texts[0]['x']);
        $this->assertGreaterThanOrEqual($bold->getStringWidth('Required', 10) + 8 - 0.001, $texts[2]['x'] - $texts[1]['x']);

        // Every cell in a row starts on the same line
        $baselines = $this->firstBaselines($doc);
        foreach ([[0, 1, 2], [3, 4, 5], [6, 7, 8]] as $row) {
            $this->assertCount(1, array_unique(array_map(fn($i) => $baselines[$i], $row)));
        }
    }

    public function testColumnsThatFitShareTheWidthInProportion()
    {
        // Nothing needs to wrap: each column gets the same share of its unwrapped width as before
        $doc   = Parser::parseString('<table><tr><td>aa</td><td>aaaa</td></tr></table>')->process();
        $texts = $this->cellTexts($doc->getPage(1));
        $font  = new \Pop\Pdf\Document\Font('Arial');
        $a     = $font->getStringWidth('aa', 12);
        $b     = $font->getStringWidth('aaaa', 12);
        $this->assertEqualsWithDelta(492 * $a / ($a + $b), $texts[1]['x'] - $texts[0]['x'], 0.5);
    }

    public function testColumnsTooWideForTheTableShareItByTheirLongestWords()
    {
        // Each column's longest word alone overflows the table: they're scaled down together
        $doc   = Parser::parseString('<table><tr><td>' . str_repeat('w', 90) . ' w</td><td>' . str_repeat('w', 30) . ' w</td></tr></table>')->process();
        $texts = $this->cellTexts($doc->getPage(1));
        $font  = new \Pop\Pdf\Document\Font('Arial');
        $a     = $font->getStringWidth(str_repeat('w', 90), 12);
        $b     = $font->getStringWidth(str_repeat('w', 30), 12);
        $this->assertEqualsWithDelta(492 * $a / ($a + $b), $texts[1]['x'] - $texts[0]['x'], 0.5);
    }

    public function testCellWithAChipIsSizedForIt()
    {
        $doc   = Parser::parseString('<table><tr><td style="background-color: #fafafa;"><span style="padding: 0 10px; background-color: #dff9f1;">GET</span></td><td>'
            . str_repeat('A long description that has to wrap in its cell. ', 6) . '</td></tr></table>')->process();
        $font  = new \Pop\Pdf\Document\Font('Arial');
        $texts = $this->cellTexts($doc->getPage(1));
        $this->assertGreaterThanOrEqual($font->getStringWidth('GET', 10) + 20 - 0.001, $texts[1]['x'] - $texts[0]['x']);
        // The chip is painted after (on top of) its cell's background
        $boxes = $this->cellBoxes($doc->getPage(1));
        $chip  = null;
        foreach ($boxes as $i => $box) {
            if (abs(($box['right'] - $box['x']) - ($font->getStringWidth('GET', 10) + 20)) < 0.01) {
                $chip = $i;
            }
        }
        $this->assertNotNull($chip);
        $this->assertGreaterThan(0, $chip);
    }

}
