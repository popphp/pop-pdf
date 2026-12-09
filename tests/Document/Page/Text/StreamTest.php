<?php

namespace Pop\Pdf\Test\Document\Page\Text;

use Pop\Pdf\Document\Font;
use Pop\Pdf\Document\Page;
use Pop\Color\Color;
use PHPUnit\Framework\TestCase;

class StreamTest extends TestCase
{

    public function testConstructor()
    {
        $stream = new Page\Text\Stream(10, 15, 20, 25);
        $this->assertInstanceOf('Pop\Pdf\Document\Page\Text\Stream', $stream);
        $this->assertEquals(10, $stream->getStartX());
        $this->assertEquals(15, $stream->getStartY());
        $this->assertEquals(20, $stream->getEdgeX());
        $this->assertEquals(25, $stream->getEdgeY());
    }

    public function testSetAndGetCurrent()
    {
        $stream = new Page\Text\Stream(10, 15, 20, 25);

        $stream->setCurrentX(50);
        $stream->setCurrentY(100);
        $this->assertEquals(50, $stream->getCurrentX());
        $this->assertEquals(100, $stream->getCurrentY());
    }

    public function testSetAndGetStreams()
    {
        $stream = new Page\Text\Stream(10, 15, 20, 25);
        $stream->addText('Hello World');
        $this->assertTrue($stream->hasTextStreams());
        $this->assertCount(1, $stream->getTextStreams());
    }

    public function testHasOrphansAndGetStreamAgreeOnLineBreaks()
    {
        // 900 short numbered words at a width that wraps well before 900
        // words fit on one line. Before this fix, hasOrphans() (which
        // decides *whether* content overflows a box) and getStream() (which
        // actually renders it) used two different, disagreeing overflow
        // conditions - off by one line from each other - so a paragraph
        // spanning a page break lost a contiguous block of words right at
        // the boundary. This test pins that they now agree by checking that
        // hasOrphans()'s orphan cut point, once resumed via
        // getOrphanStream(), produces a stream whose own getStream() output
        // contains no gap: every word from the resumed point on must appear.
        $words = [];
        for ($i = 1; $i <= 60; $i++) {
            $words[] = "w{$i}";
        }

        $stream = new Page\Text\Stream(60, 200, 300, 190);
        $stream->setCurrentStyle('Arial', 10);
        $stream->addText(implode(' ', $words));

        $fonts = ['Arial' => new \Pop\Pdf\Document\Font('Arial')];

        $this->assertTrue($stream->hasOrphans($fonts));
        $orphan = $stream->getOrphanStream();

        // Resume the SAME original stream fresh, to compare against what
        // was actually rendered up to the orphan point.
        $full = new Page\Text\Stream(60, 200, 300, 190);
        $full->setCurrentStyle('Arial', 10);
        $full->addText(implode(' ', $words));
        $fontReferences = ['Arial' => 'F1 0 R'];
        $rendered = $full->getStream($fonts, $fontReferences);

        // Every word up to (not including) the orphan cut must appear in
        // what was actually rendered - if hasOrphans() and getStream()
        // disagreed, some word right before the cut would be missing here.
        $orphanFirstWord = explode(' ', $orphan->getTextStreams()[0]['string'])[0];
        $orphanFirstIndex = (int) str_replace('w', '', $orphanFirstWord);
        for ($i = 1; $i < $orphanFirstIndex; $i++) {
            $this->assertStringContainsString("(w{$i} )Tj", $rendered, "w{$i} should have been rendered before the orphan cut");
        }
    }

    public function testMeasureHeightForASingleShortLine()
    {
        $stream = new Page\Text\Stream(60, 700, 500, 60);
        $stream->setCurrentStyle('Arial', 10);
        $stream->addText('Hello World', 14);

        $fonts = ['Arial' => new \Pop\Pdf\Document\Font('Arial')];
        $this->assertEquals(10.0, $stream->measureHeight($fonts));
    }

    public function testMeasureHeightForContentThatWrapsMultipleLines()
    {
        $words = [];
        for ($i = 1; $i <= 40; $i++) {
            $words[] = "word{$i}";
        }
        $stream = new Page\Text\Stream(60, 700, 200, 60);
        $stream->setCurrentStyle('Arial', 10);
        $stream->addText(implode(' ', $words), 14);

        $fonts = ['Arial' => new \Pop\Pdf\Document\Font('Arial')];
        $height = $stream->measureHeight($fonts);

        // A narrow 200pt-wide box with 40 words must wrap to several lines,
        // each 14pt tall (the passed $y), plus the initial 10pt font-size line.
        $this->assertEquals(136.0, $height);
    }

    public function testGetStreamCentersASingleShortLine()
    {
        // getStream()'s single-stream "center" branch only fires when there
        // is exactly one addText() call, the current style's align is
        // 'center', and the string is narrow enough to fit the box - none of
        // which the other Stream tests set up (they all use left/default
        // alignment or multiple addText() calls).
        $stream = new Page\Text\Stream(60, 700, 500, 60);
        $stream->setCurrentStyle('Arial', 10, null, 'center');
        $stream->addText('Hi');

        $fonts          = ['Arial' => new \Pop\Pdf\Document\Font('Arial')];
        $fontReferences = ['Arial' => 'F1 0 R'];

        $rendered = $stream->getStream($fonts, $fontReferences);
        $this->assertStringContainsString('Tm', $rendered);
        $this->assertStringContainsString('(Hi)Tj', $rendered);
    }

    public function testGetStreamWithCidFontEmitsHexString()
    {
        $font = new Font(__DIR__ . '/../../../tmp/fonts/DejaVuSans.ttf');

        $stream = new Page\Text\Stream(50, 700, 500);
        $stream->setCurrentStyle('DejaVuSans', 12);
        $stream->addText("\u{041F}\u{0420}\u{0418}");

        $output = $stream->getStream(
            ['DejaVuSans' => $font],
            ['DejaVuSans' => 'TT1 1 0 R']
        );

        $this->assertStringContainsString('>Tj', $output);
        $this->assertStringNotContainsString('(', $output);
    }

    public function testGetStreamCentersASingleShortLineWithCidFont()
    {
        // Mirrors testGetStreamCentersASingleShortLine() but through the
        // centered-align branch's own separate Text::escape() call site,
        // with a CID font instead of a standard one.
        $font = new Font(__DIR__ . '/../../../tmp/fonts/DejaVuSans.ttf');

        $stream = new Page\Text\Stream(60, 700, 500, 60);
        $stream->setCurrentStyle('DejaVuSans', 10, null, 'center');
        $stream->addText("\u{041F}\u{0420}");

        $rendered = $stream->getStream(
            ['DejaVuSans' => $font],
            ['DejaVuSans' => 'TT1 1 0 R']
        );

        $this->assertStringContainsString('Tm', $rendered);
        $this->assertStringContainsString('>Tj', $rendered);
        $this->assertStringNotContainsString('(', $rendered);
    }

    public function testGetStreamWithStandardFontAndUnsupportedCharacterThrows()
    {
        $this->expectException('Pop\Pdf\Build\Font\Exception');

        $font = new Font('Arial');

        $stream = new Page\Text\Stream(50, 700, 500);
        $stream->setCurrentStyle('Arial', 12);
        $stream->addText("\u{041F}\u{0420}\u{0418}");

        $stream->getStream(['Arial' => $font], ['Arial' => 'F1 0 R']);
    }

    public function testGetStreamWithStandardFontTranscodesToWinAnsi()
    {
        $font = new Font('Arial');

        $stream = new Page\Text\Stream(50, 700, 500);
        $stream->setCurrentStyle('Arial', 12);
        $stream->addText('café');

        $output = $stream->getStream(['Arial' => $font], ['Arial' => 'F1 0 R']);

        // 'é' (U+00E9) must appear as the single WinAnsi byte 0xE9, not the
        // 2-byte UTF-8 sequence C3 A9.
        $this->assertStringContainsString("caf\xE9", $output);
        $this->assertStringNotContainsString("\xC3\xA9", $output);
    }

    public function testGetStreamCentersASingleShortLineWithStandardFontTranscodesToWinAnsi()
    {
        $font = new Font('Arial');

        $stream = new Page\Text\Stream(60, 700, 500, 60);
        $stream->setCurrentStyle('Arial', 10, null, 'center');
        $stream->addText('café');

        $rendered = $stream->getStream(['Arial' => $font], ['Arial' => 'F1 0 R']);

        $this->assertStringContainsString("caf\xE9", $rendered);
        $this->assertStringNotContainsString("\xC3\xA9", $rendered);
    }

    public function testGetStreamHandlesAnExplicitNewLineBetweenStreamEntries()
    {
        // Two addText() calls, the second with newLine=true, exercise:
        // (a) getStream()'s per-entry "newLine" branch (the "0 -Y Td" line
        // break), and (b) the cross-entry space-joining branch - at the last
        // word of stream 0 ("Hello"), it looks ahead at stream 1's first
        // character ("W") to decide whether to append a trailing space.
        $stream = new Page\Text\Stream(60, 700, 500, 60);
        $stream->setCurrentStyle('Arial', 10);
        $stream->addText('Hello');
        $stream->addText('World', 14, true);

        $fonts          = ['Arial' => new \Pop\Pdf\Document\Font('Arial')];
        $fontReferences = ['Arial' => 'F1 0 R'];

        $rendered = $stream->getStream($fonts, $fontReferences);
        $this->assertStringContainsString('0 -14 Td', $rendered);
        $this->assertStringContainsString('(Hello )Tj', $rendered);
        $this->assertStringContainsString('(World)Tj', $rendered);
    }

    public function testMeasureHeightAccountsForAnExplicitNewLine()
    {
        // measureHeight()'s own newLine branch mirrors getStream()'s, but is
        // a separate code path - a stream with one explicit newLine must add
        // that offset on top of the initial font-size line.
        $stream = new Page\Text\Stream(60, 700, 500, 60);
        $stream->setCurrentStyle('Arial', 10);
        $stream->addText('Hello');
        $stream->addText('World', 14, true);

        $fonts = ['Arial' => new \Pop\Pdf\Document\Font('Arial')];
        // Initial line is the 10pt font size, plus the explicit 14pt newLine
        // offset from the second addText() call.
        $this->assertEquals(24.0, $stream->measureHeight($fonts));
    }

    public function testGetColorStreamForCmykAndGrayscale()
    {
        $stream = new Page\Text\Stream(0, 0, 100, 0);

        $cmyk = $stream->getColorStream(new \Pop\Color\Color\Cmyk(10, 20, 30, 5));
        $this->assertStringContainsString(' k', $cmyk);

        $gray = $stream->getColorStream(new \Pop\Color\Color\Grayscale(50));
        $this->assertStringContainsString(' g', $gray);
    }

    public function testHasOrphanIndexIsTrueAfterHasOrphansFindsAnOrphan()
    {
        $stream = new Page\Text\Stream(60, 200, 300, 190);
        $stream->setCurrentStyle('Arial', 10);
        $words = [];
        for ($i = 1; $i <= 60; $i++) {
            $words[] = "w{$i}";
        }
        $stream->addText(implode(' ', $words));

        $fonts = ['Arial' => new \Pop\Pdf\Document\Font('Arial')];
        $this->assertTrue($stream->hasOrphans($fonts));
        $this->assertTrue($stream->hasOrphanIndex());
    }

    public function testHasOrphanIndexIsFalseWhenHasOrphansFindsNone()
    {
        // A short stream with a tall edgeY margin fits entirely on one page,
        // so hasOrphans() never populates $orphanIndex.
        $stream = new Page\Text\Stream(60, 700, 300, 0);
        $stream->setCurrentStyle('Arial', 10);
        $stream->addText('short line');

        $fonts = ['Arial' => new \Pop\Pdf\Document\Font('Arial')];
        $this->assertFalse($stream->hasOrphans($fonts));
        $this->assertFalse($stream->hasOrphanIndex());
    }

    public function testGetStreamWithZapfDingbatsWritesBuiltInEncodingBytes()
    {
        $font = new Font(Font::ZAPF_DINGBATS);

        $stream = new Page\Text\Stream(50, 700, 500);
        $stream->setCurrentStyle('ZapfDingbats', 12);
        $stream->addText("\u{2713} \u{2605}");

        $output = $stream->getStream(['ZapfDingbats' => $font], ['ZapfDingbats' => 'F1 0 R']);

        // Stream writes one Tj per word; U+2713 is byte 0x33 '3' and U+2605 is byte 0x48 'H'
        $this->assertStringContainsString('(3 )Tj', $output);
        $this->assertStringContainsString('(H)Tj', $output);
    }

    public function testGetStreamForContinuationLeftWithOneRunAtALaterKey()
    {
        // A continuation stream keeps its runs' original keys - here only the
        // tail (key 2) is left, and its style is the bold one set at key 1
        $words = [];
        for ($i = 1; $i <= 60; $i++) {
            $words[] = "w{$i}";
        }

        $stream = new Page\Text\Stream(60, 200, 300, 190);
        $stream->setCurrentStyle('Arial', 10);
        $stream->addText('Lead');
        $stream->setCurrentStyle('Arial,Bold', 10);
        $stream->addText('bold');
        $stream->addText(implode(' ', $words));

        $fonts = ['Arial' => new Font('Arial'), 'Arial,Bold' => new Font('Arial,Bold')];
        $this->assertTrue($stream->hasOrphans($fonts));
        $orphan = $stream->getOrphanStream();
        $this->assertEquals([2], array_keys($orphan->getTextStreams()));

        $firstWord = explode(' ', $orphan->getTextStreams()[2]['string'])[0];
        $rendered  = $orphan->getStream($fonts, ['Arial' => 'F1 0 R', 'Arial,Bold' => 'F2 0 R']);
        $this->assertStringContainsString('F2 10 Tf', $rendered);
        $this->assertStringNotContainsString('F1 10 Tf', $rendered);
        $this->assertStringContainsString('(' . $firstWord . ' )Tj', $rendered);
    }

    public function testPreformattedRunsGetNoSpaceBetweenThem()
    {
        $fonts = ['Courier' => new Font('Courier')];
        $refs  = ['Courier' => 'F1 0 R'];

        $pre = new Page\Text\Stream(60, 700, 552, 60);
        $pre->setCurrentStyle('Courier', 10);
        $pre->addText('    ', null, false, true);
        $pre->addText('run', null, false, true);
        $pre->addText('(x);', null, false, true);
        // The indent is drawn as its four spaces, with no fifth one before 'run'
        $this->assertEquals(4, substr_count($pre->getStream($fonts, $refs), '( )Tj'));

        // Measured the same way it's drawn: four spaces and 'run(x);', nothing between
        $pre->hasOrphans($fonts);
        $this->assertEquals(60 + $fonts['Courier']->getStringWidth('    run(x);', 10), $pre->getCurrentX());

        // Normal runs still get a space before a word
        $normal = new Page\Text\Stream(60, 700, 552, 60);
        $normal->setCurrentStyle('Courier', 10);
        $normal->addText('foo');
        $normal->addText('bar');
        $this->assertStringContainsString('(foo )Tj', $normal->getStream($fonts, $refs));
    }

    public function testRunBoxesForOneLine()
    {
        $fonts  = ['Arial' => new Font('Arial')];
        $stream = new Page\Text\Stream(60, 700, 552, 60);
        $stream->setCurrentStyle('Arial', 10);
        $stream->addText('Read the');
        $stream->addText('guide');      // key 1: the link
        $stream->addText('now.');
        $boxes = $stream->getRunBoxes([1], $fonts);
        $lead  = $fonts['Arial']->getStringWidth('Read the ', 10);
        $this->assertCount(1, $boxes);
        $this->assertEqualsWithDelta(60 + $lead, $boxes[0]['x'], 0.01);
        $this->assertEqualsWithDelta($fonts['Arial']->getStringWidth('guide', 10), $boxes[0]['width'], 0.01);
        $this->assertEqualsWithDelta(700 - 2, $boxes[0]['y'], 0.01);
        $this->assertEqualsWithDelta(10, $boxes[0]['height'], 0.01);
    }

    public function testWrappedRunGetsABoxPerLine()
    {
        $fonts  = ['Arial' => new Font('Arial')];
        $stream = new Page\Text\Stream(60, 700, 200, 60);
        $stream->setCurrentStyle('Arial', 10);
        $stream->addText(str_repeat('word ', 5));
        $stream->addText(str_repeat('link ', 12), 12);   // key 1 wraps
        $boxes = $stream->getRunBoxes([1], $fonts);
        $this->assertGreaterThan(1, count($boxes));
        $this->assertEquals(60, $boxes[1]['x']);              // the second segment starts a line
        $this->assertEqualsWithDelta($boxes[0]['y'] - 12, $boxes[1]['y'], 0.01);
    }

    public function testLinkBoxFollowsMixedFontRuns()
    {
        $fonts  = ['Arial' => new Font('Arial'), 'Arial,Bold' => new Font('Arial,Bold')];
        $stream = new Page\Text\Stream(60, 700, 552, 60);
        $stream->setCurrentStyle('Arial,Bold', 10);
        $stream->addText('Bold');
        $stream->setCurrentStyle('Arial', 10);
        $stream->addText('link');
        $boxes = $stream->getRunBoxes([1], $fonts);
        $this->assertEqualsWithDelta(60 + $fonts['Arial,Bold']->getStringWidth('Bold ', 10), $boxes[0]['x'], 0.01);
    }

    public function testRunBoxesStopAtEdgeY()
    {
        $fonts  = ['Arial' => new Font('Arial')];
        $stream = new Page\Text\Stream(60, 100, 200, 80);
        $stream->setCurrentStyle('Arial', 10);
        $stream->addText(str_repeat('link ', 40), 12);
        $boxes = $stream->getRunBoxes([0], $fonts);
        $this->assertNotEmpty($boxes);
        foreach ($boxes as $box) {
            $this->assertGreaterThan(80, $box['y'] + 2);   // every box is on a line above edgeY
        }
    }

    public function testRunBoxesFollowNewLines()
    {
        $fonts  = ['Courier' => new Font('Courier')];
        $stream = new Page\Text\Stream(60, 700, 552, 60);
        $stream->setCurrentStyle('Courier', 10);
        $stream->addText('first', 13, false, true);
        $stream->addText('second', 13, true, true);   // key 1, on its own line
        $boxes = $stream->getRunBoxes([1], $fonts);
        $this->assertEquals(60, $boxes[0]['x']);
        $this->assertEqualsWithDelta(700 - 13 - 2, $boxes[0]['y'], 0.01);
    }

    public function testRunBoxesStopWhereStreamStopsAfterBlankLine()
    {
        $fonts  = ['Courier' => new Font('Courier')];
        $stream = new Page\Text\Stream(60, 100, 552, 80);
        $stream->setCurrentStyle('Courier', 10);
        $stream->addText('first', 13, false, true);
        $stream->addText('', 13, true, true);
        $stream->addText('', 13, true, true);       // a blank line that crosses edgeY - drawing stops here
        $stream->addText('LINK', 13, true, true);   // key 3, never drawn in this stream
        $this->assertStringNotContainsString('LINK', $stream->getStream($fonts, ['Courier' => 'F1 0 R']));
        $this->assertEmpty($stream->getRunBoxes([3], $fonts));
    }

    /**
     * The text a stream draws, its Tj strings joined as drawn
     */
    private static function drawnText(Page\Text\Stream $stream, array $fonts): string
    {
        $refs = [];
        foreach (array_keys($fonts) as $i => $name) {
            $refs[$name] = 'F' . ($i + 1) . ' 0 R';
        }
        preg_match_all('/\((.*?)\)Tj/', $stream->getStream($fonts, $refs), $matches);
        return stripslashes(implode('', $matches[1]));
    }

    private static function exactStream(array $runs, int|float|null $edgeY = 60, int|float $edgeX = 552): Page\Text\Stream
    {
        $stream = (new Page\Text\Stream(60, 700, $edgeX, $edgeY))->setExactSpacing();
        foreach ($runs as [$font, $text]) {
            $stream->setCurrentStyle($font, 10);
            $stream->addText($text);
        }
        return $stream;
    }

    public function testExactSpacingKeepsSpaceBeforePunctuation()
    {
        $fonts  = ['Arial' => new Font('Arial'), 'Arial,Bold' => new Font('Arial,Bold')];
        $runs   = [['Arial', 'X '], ['Arial,Bold', 'B'], ['Arial', ' (z']];
        $this->assertTrue(self::exactStream($runs)->isExactSpacing());
        $this->assertSame('X B (z', self::drawnText(self::exactStream($runs), $fonts));

        // Measured and boxed the way it's drawn
        $lead   = $fonts['Arial']->getStringWidth('X ', 10) + $fonts['Arial,Bold']->getStringWidth('B ', 10);
        $stream = self::exactStream($runs);
        $stream->hasOrphans($fonts);
        $this->assertEqualsWithDelta(60 + $lead + $fonts['Arial']->getStringWidth('(z', 10), $stream->getCurrentX(), 0.01);
        $boxes = self::exactStream($runs)->getRunBoxes([2], $fonts);
        $this->assertEqualsWithDelta(60 + $lead, $boxes[0]['x'], 0.01);
        $this->assertEqualsWithDelta(10.0, self::exactStream($runs)->measureHeight($fonts), 0.01);
    }

    public function testExactSpacingAddsNoSpaceWhereThereIsNone()
    {
        $fonts = ['Arial' => new Font('Arial'), 'Arial,Bold' => new Font('Arial,Bold')];
        $this->assertSame('foobarbaz', self::drawnText(self::exactStream([['Arial', 'foo'], ['Arial,Bold', 'bar'], ['Arial', 'baz']]), $fonts));
        $this->assertSame('see (B)', self::drawnText(self::exactStream([['Arial', 'see ('], ['Arial,Bold', 'B'], ['Arial', ')']]), $fonts));
    }

    public function testExactSpacingDoesNotDoubleSpaces()
    {
        $fonts = ['Arial' => new Font('Arial')];
        $this->assertSame('X B', self::drawnText(self::exactStream([['Arial', 'X '], ['Arial', ' B']]), $fonts));
        $this->assertSame('A B', self::drawnText(self::exactStream([['Arial', 'A'], ['Arial', ' '], ['Arial', 'B']]), $fonts));
    }

    public function testExactSpacingSkipsLeadingSpace()
    {
        $fonts  = ['Arial' => new Font('Arial')];
        $boxes  = self::exactStream([['Arial', ' Hello']])->getRunBoxes([0], $fonts);
        $this->assertEqualsWithDelta(60, $boxes[0]['x'], 0.01);
        $this->assertSame('Hello', self::drawnText(self::exactStream([['Arial', ' Hello']]), $fonts));
    }

    public function testExactSpacingResumesAfterPageBreak()
    {
        // Two runs, the second starting with a space - broken across the stream's bottom edge
        $fonts = ['Arial' => new Font('Arial')];
        $words = [];
        for ($i = 1; $i <= 60; $i++) {
            $words[] = "w{$i}";
        }
        $runs  = [['Arial', 'Lead '], ['Arial', ' ' . implode(' ', $words)]];
        $drawn = self::drawnText(self::exactStream($runs, 680, 300), $fonts);

        $stream = self::exactStream($runs, 680, 300);
        $this->assertTrue($stream->hasOrphans($fonts));
        $rest = self::drawnText($stream->getOrphanStream()->setEdgeY(null), $fonts);

        // Every word drawn exactly once, in order, one space between each
        $this->assertSame('Lead ' . implode(' ', $words), rtrim($drawn) . ' ' . $rest);
    }

    public function testDefaultSpacingIsUnchanged()
    {
        $fonts  = ['Arial' => new Font('Arial'), 'Arial,Bold' => new Font('Arial,Bold')];
        $stream = new Page\Text\Stream(60, 700, 552, 60);
        $this->assertFalse($stream->isExactSpacing());
        foreach ([['Arial', 'X'], ['Arial,Bold', 'B'], ['Arial', '(z']] as [$font, $text]) {
            $stream->setCurrentStyle($font, 10);
            $stream->addText($text);
        }
        $this->assertSame('X B(z', self::drawnText($stream, $fonts));
    }

    public function testExactSpacingCentresALoneRunWithoutItsEdgeSpaces()
    {
        $fonts  = ['Arial' => new Font('Arial')];
        $spaced = (new Page\Text\Stream(60, 700, 552))->setExactSpacing();
        $spaced->setCurrentStyle('Arial', 10, null, 'center');
        $spaced->addText(' Title ');
        $tight  = new Page\Text\Stream(60, 700, 552);
        $tight->setCurrentStyle('Arial', 10, null, 'center');
        $tight->addText('Title');
        $this->assertSame($tight->getStream($fonts, ['Arial' => 'F1 0 R']), $spaced->getStream($fonts, ['Arial' => 'F1 0 R']));
    }

    /**
     * Ten preformatted lines, 13 apart, from y 700 with the stream's bottom edge at 650
     */
    private static function newLineStream(): Page\Text\Stream
    {
        $stream = new Page\Text\Stream(60, 700, 552, 650);
        $stream->setCurrentStyle('Courier', 10);
        for ($i = 1; $i <= 10; $i++) {
            $stream->addText('line ' . $i, 13, ($i > 1), true);
        }
        return $stream;
    }

    public function testNewLineRunsStopAtEdgeY()
    {
        $fonts  = ['Courier' => new Font('Courier')];
        $stream = self::newLineStream();
        $this->assertTrue($stream->hasOrphans($fonts));

        // Baselines 700, 687, 674 and 661 are above the edge; line 5 would be at 648
        $this->assertSame('line 1line 2line 3line 4', self::drawnText(self::newLineStream(), $fonts));

        $orphan = $stream->getOrphanStream();
        $first  = $orphan->getTextStreams()[array_key_first($orphan->getTextStreams())];
        $this->assertSame('line 5', $first['string']);
        $this->assertFalse($first['newLine']);
    }

    public function testOrphanStreamResumesWithoutANewLine()
    {
        // A new-line run that wraps, cut by the edge partway through
        $fonts = ['Arial' => new Font('Arial')];
        $words = [];
        for ($i = 1; $i <= 30; $i++) {
            $words[] = "w{$i}";
        }
        $make = function () use ($words) {
            $stream = new Page\Text\Stream(60, 700, 160, 670);
            $stream->setCurrentStyle('Arial', 10);
            $stream->addText('Lead', 13);
            $stream->addText(implode(' ', $words), 13, true);
            return $stream;
        };

        // The words of the wrapping run that were drawn, after 'Lead' on the first line
        $drawn = array_slice(explode(' ', trim(self::drawnText($make(), $fonts))), 1);
        $stream = $make();
        $this->assertTrue($stream->hasOrphans($fonts));
        $orphan = $stream->getOrphanStream();
        $first  = $orphan->getTextStreams()[array_key_first($orphan->getTextStreams())];
        $this->assertFalse($first['newLine']);
        $this->assertGreaterThan(1, count($drawn));
        $this->assertSame('w' . count($drawn), $drawn[count($drawn) - 1]);
        // The continuation starts at the first word not drawn
        $this->assertStringStartsWith('w' . (count($drawn) + 1) . ' ', $first['string'] . ' ');
    }

    public function testRunBoxesStopAtANewLinePastEdgeY()
    {
        $fonts  = ['Courier' => new Font('Courier')];
        $stream = self::newLineStream();
        $boxes  = $stream->getRunBoxes(array_keys($stream->getTextStreams()), $fonts);
        $this->assertCount(4, array_unique(array_column($boxes, 'y')));
    }

    public function testNewLineRunsAndWrapsAgreeOnTheCut()
    {
        $fonts = ['Arial' => new Font('Arial')];
        $make  = function () {
            $stream = new Page\Text\Stream(60, 700, 200, 600);
            $stream->setCurrentStyle('Arial', 10);
            $stream->addText(str_repeat('wrapping words here ', 6), 12);
            for ($i = 1; $i <= 10; $i++) {
                $stream->addText('next ' . $i, 12, true);
            }
            return $stream;
        };
        $checked = $make();
        $this->assertTrue($checked->hasOrphans($fonts));
        $drawn = $make();
        $drawn->getStream($fonts, ['Arial' => 'F1 0 R']);
        $this->assertTrue($drawn->hasOrphanIndex());
        $this->assertEquals($checked->getOrphanStream()->getTextStreams(), $drawn->getOrphanStream()->getTextStreams());
    }

    public function testOrphanStreamKeepsTheStyleInEffectWhereItResumes()
    {
        $fonts = ['Courier' => new Font('Courier'), 'Arial' => new Font('Arial')];
        $refs  = ['Courier' => 'F1 0 R', 'Arial' => 'F2 0 R'];
        // Red Courier from line 1, blue Arial from line 3 - the stream stops before line 5
        $stream = new Page\Text\Stream(60, 700, 552, 650);
        $stream->setCurrentStyle('Courier', 10, new Color\Rgb(204, 0, 0));
        $stream->addText('line 1', 13, false, true);
        $stream->addText('line 2', 13, true, true);
        $stream->setCurrentStyle('Arial', 11, new Color\Rgb(0, 0, 204));
        for ($i = 3; $i <= 10; $i++) {
            $stream->addText('line ' . $i, 13, true, true);
        }
        $this->assertTrue($stream->hasOrphans($fonts));
        $orphan = $stream->getOrphanStream();

        $out = $orphan->getStream($fonts, $refs);
        $this->assertStringContainsString("F2 11 Tf\n    0 0 0.8 rg\n    (line )Tj\n    (5)Tj", $out);
        $first = $orphan->getTextStreams()[array_key_first($orphan->getTextStreams())];
        $this->assertSame('Arial', $first['font']);
        $this->assertSame(11, $first['size']);
    }

    public function testCentredLoneNewLineRunPastEdgeYIsNotDrawnTwice()
    {
        $fonts = ['Arial' => new Font('Arial')];
        $make  = function () {
            $stream = new Page\Text\Stream(60, 70, 552, 60);
            $stream->setCurrentStyle('Arial', 10, null, 'center');
            $stream->addText('x', 12, true);
            return $stream;
        };
        // Its new line lands at 58, past the edge: the stream stops before it, as hasOrphans() says
        $this->assertTrue($make()->hasOrphans($fonts));
        $this->assertSame('', self::drawnText($make(), $fonts));
    }

    public function testWordWiderThanTheLineIsNotMovedDownALine()
    {
        $fonts = ['Arial' => new Font('Arial')];
        $make  = function () {
            // 40pt wide - 'Resourcefulness' alone is wider
            $stream = new Page\Text\Stream(60, 700, 100, 60);
            $stream->setCurrentStyle('Arial', 10);
            $stream->addText('Resourcefulness is ok');
            return $stream;
        };
        $out = $make()->getStream($fonts, ['Arial' => 'F1 0 R']);
        // Drawn on the first line - no line break before it
        $this->assertMatchesRegularExpression('/Tr\n    F1 10 Tf\n(    [^\n]*rg\n)?    \(Resourcefulness \)Tj/', $out);
        // Two lines: the wide word, then 'is ok' - and measured as drawn
        $this->assertSame(1, substr_count($out, ' Td'));
        $this->assertEquals(20, $make()->measureHeight($fonts));
        $boxes = $make()->getRunBoxes([0], $fonts);
        $this->assertEqualsWithDelta(700 - 2, $boxes[0]['y'], 0.01);
    }

    public function testLeadingSpaceIsDrawnInItsOwnRunsFont()
    {
        $fonts = ['Arial' => new Font('Arial'), 'Courier' => new Font('Courier')];
        $refs  = ['Arial' => 'F1 0 R', 'Courier' => 'F2 0 R'];
        $make  = function () {
            $stream = (new Page\Text\Stream(60, 700, 552, 60))->setExactSpacing();
            foreach ([['Arial', 'the '], ['Courier', '404'], ['Arial', ' each, the '], ['Courier', '404'], ['Arial', ', end.']] as [$font, $text]) {
                $stream->setCurrentStyle($font, 10);
                $stream->addText($text);
            }
            return $stream;
        };
        $out = $make()->getStream($fonts, $refs);
        // The code is drawn without a space; the space before 'each' is drawn in Arial, after the switch back
        $this->assertStringContainsString("(404)Tj\n    F1 10 Tf\n    ( )Tj\n    (each, )Tj", $out);
        $this->assertStringContainsString("(404)Tj\n    F1 10 Tf\n    (, )Tj", $out);
        $this->assertSame('the 404 each, the 404, end.', self::drawnText($make(), $fonts));

        // Measured the same way: 'each' starts one Arial space after the code
        $boxes = $make()->getRunBoxes([1, 2], $fonts);
        $codeRight = 60 + $fonts['Arial']->getStringWidth('the ', 10) + $fonts['Courier']->getStringWidth('404', 10);
        $this->assertEqualsWithDelta($codeRight, $boxes[0]['x'] + $boxes[0]['width'] - $fonts['Arial']->getStringWidth(' each, the', 10), 0.01);
    }

    public function testLeadingSpaceIsNotDoubledOrDrawnAtALineStart()
    {
        $fonts = ['Arial' => new Font('Arial'), 'Courier' => new Font('Courier')];
        // The run before already ends with a space
        $stream = (new Page\Text\Stream(60, 700, 552, 60))->setExactSpacing();
        $stream->setCurrentStyle('Arial', 10);
        $stream->addText('a ');
        $stream->setCurrentStyle('Courier', 10);
        $stream->addText(' b');
        $this->assertSame('a b', self::drawnText($stream, $fonts));

        // A run that starts a line after a wrap draws no space at the line start
        $make = function () {
            $stream = (new Page\Text\Stream(60, 700, 100, 60))->setExactSpacing();
            $stream->setCurrentStyle('Courier', 10);
            $stream->addText('abcdef');
            $stream->setCurrentStyle('Arial', 10);
            $stream->addText(' word');
            return $stream;
        };
        $out = $make()->getStream($fonts, ['Arial' => 'F1 0 R', 'Courier' => 'F2 0 R']);
        $this->assertStringNotContainsString("Td\n    ( )Tj", $out);
        $this->assertEquals(20, $make()->measureHeight($fonts));
    }

    public function testSpacerMovesTheNextWordRight()
    {
        $fonts  = ['Arial' => new Font('Arial')];
        $make   = function () {
            $stream = (new Page\Text\Stream(60, 700, 552, 60))->setExactSpacing();
            $stream->setCurrentStyle('Arial', 10);
            $stream->addText('a');
            $stream->addSpace(8, false);
            $stream->addText('b');
            return $stream;
        };
        $this->assertStringContainsString("(a)Tj\n    [-800] TJ\n    (b)Tj", $make()->getStream($fonts, ['Arial' => 'F1 0 R']));
        $this->assertEqualsWithDelta(60 + $fonts['Arial']->getStringWidth('a', 10) + 8, $make()->getRunBoxes([2], $fonts)[0]['x'], 0.001);
    }

    public function testBeforeSpacerWrapsWithItsWord()
    {
        $fonts = ['Arial' => new Font('Arial')];
        $make  = function () use ($fonts) {
            // 'xxxx' fits, but 'xxxx' + 20 + 'yy' doesn't
            $stream = (new Page\Text\Stream(60, 700, 60 + $fonts['Arial']->getStringWidth('xxxx', 10) + 25, 60))->setExactSpacing();
            $stream->setCurrentStyle('Arial', 10);
            $stream->addText('xxxx');
            $stream->addSpace(20);
            $stream->addText('yy');
            return $stream;
        };
        $out = $make()->getStream($fonts, ['Arial' => 'F1 0 R']);
        $this->assertStringContainsString("(xxxx)Tj\n    0 -10 Td\n    [-2000] TJ\n    (yy)Tj", $out);
        $box = $make()->getRunBoxes([2], $fonts)[0];
        $this->assertEqualsWithDelta(80, $box['x'], 0.001);
        $this->assertEqualsWithDelta(690 - 2, $box['y'], 0.001);
        $this->assertEquals(20, $make()->measureHeight($fonts));
    }

    public function testAfterSpacerNeverStartsALine()
    {
        $fonts = ['Arial' => new Font('Arial')];
        $make  = function () use ($fonts) {
            $stream = (new Page\Text\Stream(60, 700, 60 + $fonts['Arial']->getStringWidth('xxxx', 10) + 5, 60))->setExactSpacing();
            $stream->setCurrentStyle('Arial', 10);
            $stream->addText('xxxx');
            $stream->addSpace(20, false);
            $stream->addText('yy');
            return $stream;
        };
        $out = $make()->getStream($fonts, ['Arial' => 'F1 0 R']);
        // The spacer stays on the first line; only 'yy' moves down
        $this->assertStringContainsString("(xxxx)Tj\n    [-2000] TJ\n    0 -10 Td\n    (yy)Tj", $out);
        $this->assertEquals(20, $make()->measureHeight($fonts));
        $this->assertEqualsWithDelta(60, $make()->getRunBoxes([2], $fonts)[0]['x'], 0.001);
    }

    public function testSpacerInRangeExtendsTheBox()
    {
        $fonts  = ['Arial' => new Font('Arial')];
        $stream = (new Page\Text\Stream(60, 700, 552, 60))->setExactSpacing();
        $stream->setCurrentStyle('Arial', 10);
        $stream->addText('a ');
        $stream->addSpace(4);
        $stream->addText('x');
        $stream->addSpace(4, false);
        $x = $fonts['Arial']->getStringWidth('x', 10);
        $all = $stream->getRunBoxes([1, 2, 3], $fonts);
        $this->assertCount(1, $all);
        $this->assertEqualsWithDelta(4 + $x + 4, $all[0]['width'], 0.001);
        $this->assertEqualsWithDelta(60 + $fonts['Arial']->getStringWidth('a ', 10), $all[0]['x'], 0.001);
        $this->assertEqualsWithDelta($x, $stream->getRunBoxes([2], $fonts)[0]['width'], 0.001);
    }

    public function testSpacersAgreeAcrossLayoutMethods()
    {
        $fonts = ['Arial' => new Font('Arial')];
        $make  = function () {
            $stream = (new Page\Text\Stream(60, 700, 160, 640))->setExactSpacing();
            $stream->setCurrentStyle('Arial', 10);
            for ($i = 1; $i <= 12; $i++) {
                $stream->addText('word' . $i . ' ');
                $stream->addSpace(6);
                $stream->addText('chip' . $i);
                $stream->addSpace(6, false);
                $stream->addText(' ');
            }
            return $stream;
        };
        $checked = $make();
        $this->assertTrue($checked->hasOrphans($fonts));
        $drawn = $make();
        $drawn->getStream($fonts, ['Arial' => 'F1 0 R']);
        $this->assertTrue($drawn->hasOrphanIndex());
        $this->assertEquals($checked->getOrphanStream()->getTextStreams(), $drawn->getOrphanStream()->getTextStreams());
        // A chip that moves to the next page takes its before spacer with it
        $first = $make();
        $first->hasOrphans($fonts);
        $runs  = $first->getOrphanStream()->getTextStreams();
        $lead  = $runs[array_key_first($runs)];
        $this->assertTrue(isset($lead['space']) || !str_starts_with($lead['string'], 'chip'));
    }

}
