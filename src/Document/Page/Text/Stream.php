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
namespace Pop\Pdf\Document\Page\Text;

use Pop\Color\Color;
use Pop\Pdf\Build\Font\Exception as FontException;
use Pop\Pdf\Document\Font;
use Pop\Pdf\Document\Page\Text;

/**
 * Pdf page text stream class
 *
 * @category   Pop
 * @package    Pop\Pdf
 * @author     Nick Sagona, III <nick@popphp.org>
 * @copyright  Copyright (c) 2009-2026 Nick Sagona, III
 * @license    https://www.popphp.org/license     New BSD License
 * @version    6.2.0
 */
class Stream
{

    /**
     * Start X
     * @var int|float|null
     */
    protected int|float|null $startX = null;

    /**
     * Start Y
     * @var int|float|null
     */
    protected int|float|null $startY = null;

    /**
     * Edge X boundary
     * @var ?int
     */
    protected int|float|null $edgeX = null;

    /**
     * Edge Y boundary
     * @var int|float|null
     */
    protected int|float|null $edgeY = null;
    /**
     * Current X
     * @var int|float|null
     */
    protected int|float|null $currentX = null;

    /**
     * Current Y
     * @var int|float|null
     */
    protected int|float|null $currentY = null;

    /**
    * Text streams
     * @var array
     */
    protected array $streams = [];

    /**
     * Text styles
     * @var array
     */
    protected array $styles = [];

    /**
     * Orphan index
     * @var array
     */
    protected array $orphanIndex = [];

    /**
     * Exact spacing - runs are joined exactly as given, with no space added between them
     * @var bool
     */
    protected bool $exactSpacing = false;

    /**
     * Constructor
     *
     * Instantiate a PDF text stream object.
     *
     * @param int|float      $startX
     * @param int|float      $startY
     * @param int|float      $edgeX
     * @param int|float|null $edgeY
     */
    public function __construct(int|float $startX, int|float $startY, int|float $edgeX, int|float|null $edgeY = null)
    {
        $this->setStartX($startX);
        $this->setStartY($startY);
        $this->setEdgeX($edgeX);
        $this->setEdgeY($edgeY);
    }

    /**
     * Set start X
     *
     * @param  int|float $startX
     * @return Stream
     */
    public function setStartX(int|float $startX): Stream
    {
        $this->startX = $startX;
        return $this;
    }

    /**
     * Set start Y
     *
     * @param  int|float $startY
     * @return Stream
     */
    public function setStartY(int|float $startY): Stream
    {
        $this->startY = $startY;
        return $this;
    }

    /**
     * Set edge X boundary
     *
     * @param  int|float $edgeX
     * @return Stream
     */
    public function setEdgeX(int|float $edgeX): Stream
    {
        $this->edgeX = $edgeX;
        return $this;
    }

    /**
     * Set edge Y boundary
     *
     * @param  int|float|null $edgeY
     * @return Stream
     */
    public function setEdgeY(int|float|null $edgeY): Stream
    {
        $this->edgeY = $edgeY;
        return $this;
    }

    /**
     * Set exact spacing
     *
     * By default, a space is added after a run when the next run starts with a letter or a
     * digit. With exact spacing, runs are joined exactly as given: a space is drawn only where
     * the text has one, and one space where both runs have one ('X ' and ' B' draw 'X B')
     *
     * @param  bool $exactSpacing
     * @return Stream
     */
    public function setExactSpacing(bool $exactSpacing = true): Stream
    {
        $this->exactSpacing = $exactSpacing;
        return $this;
    }

    /**
     * Is exact spacing
     *
     * @return bool
     */
    public function isExactSpacing(): bool
    {
        return $this->exactSpacing;
    }

    /**
     * Set current X
     *
     * @param  int|float $currentX
     * @return Stream
     */
    public function setCurrentX(int|float $currentX): Stream
    {
        $this->currentX = $currentX;
        return $this;
    }

    /**
     * Set current Y
     *
     * @param  int|float $currentY
     * @return Stream
     */
    public function setCurrentY(int|float $currentY): Stream
    {
        $this->currentY = $currentY;
        return $this;
    }

    /**
     * Get start X
     *
     * @return int|float|null
     */
    public function getStartX(): int|float|null
    {
        return $this->startX;
    }

    /**
     * Get start Y
     *
     * @return int|float|null
     */
    public function getStartY(): int|float|null
    {
        return $this->startY;
    }

    /**
     * Get edge X boundary
     *
     * @return int|float|null
     */
    public function getEdgeX(): int|float|null
    {
        return $this->edgeX;
    }

    /**
     * Get edge Y boundary
     *
     * @return int|float|null
     */
    public function getEdgeY(): int|float|null
    {
        return $this->edgeY;
    }

    /**
     * Get current X
     *
     * @return int|float|null
     */
    public function getCurrentX(): int|float|null
    {
        return $this->currentX;
    }

    /**
     * Get current Y
     *
     * @return int|float|null
     */
    public function getCurrentY(): int|float|null
    {
        return $this->currentY;
    }

    /**
     * Add text to the stream
     *
     * A preformatted run (e.g. 'white-space: pre' text) is drawn exactly as it is - no
     * space is added between it and the run after it
     *
     * @param  string         $string
     * @param  int|float|null $y
     * @param  bool           $newLine
     * @param  bool           $preformatted
     * @return Stream
     */
    public function addText(string $string, int|float|null $y = null, bool $newLine = false, bool $preformatted = false): Stream
    {
        $this->streams[] = [
            'string'       => $string,
            'y'            => $y,
            'newLine'      => $newLine,
            'preformatted' => $preformatted,
        ];

        return $this;
    }

    /**
     * Add horizontal space with no text - a spacer run, such as an inline element's padding or margin
     *
     * A spacer that goes with the next word ($withNext) moves to the next line with it if that word
     * wraps, and counts in its wrap check; one that goes with the previous word never starts a line.
     *
     * @param  float $width
     * @param  bool  $withNext
     * @return Stream
     */
    public function addSpace(float $width, bool $withNext = true): Stream
    {
        if ($width > 0) {
            $this->streams[] = [
                'string'       => '',
                'y'            => null,
                'newLine'      => false,
                'preformatted' => false,
                'space'        => $width,
                'withNext'     => $withNext,
            ];
        }

        return $this;
    }

    /**
     * Set the current style
     *
     * @param  string                $font
     * @param  int|float             $size
     * @param  ?Color\ColorInterface $color
     * @param  ?string               $align
     * @return Stream
     */
    public function setCurrentStyle(string $font, int|float $size, ?Color\ColorInterface $color = null, ?string $align = null): Stream
    {
        $key = (!empty($this->streams)) ? count($this->streams) : 0;
        $this->styles[$key] = [
            'font'  => $font,
            'size'  => $size,
            'color' => $color,
            'align' => $align,
        ];

        return $this;
    }

    /**
     * Has text streams
     *
     * @return bool
     */
    public function hasTextStreams(): bool
    {
        return !empty($this->streams);
    }

    /**
     * Get text stream
     *
     * @return array
     */
    public function getTextStreams(): array
    {
        $streams      = $this->streams;
        $currentFont  = 'Arial';
        $currentSize  = 10;
        $currentColor = new Color\Rgb(0, 0, 0);
        $currentAlign = null;

        if (isset($this->styles[0])) {
            $currentFont  = $this->styles[0]['font'] ?? 'Arial';
            $currentSize  = $this->styles[0]['size'] ?? 10;
            $currentColor = $this->styles[0]['color'] ?? new Color\Rgb(0, 0, 0);
            $currentAlign = $this->styles[0]['align'] ?? null;
        }

        foreach ($streams as $i => $stream) {
            if (isset($this->styles[$i])) {
                $currentFont  = $this->styles[$i]['font'] ?? $currentFont;
                $currentSize  = $this->styles[$i]['size'] ?? $currentSize;
                $currentColor = $this->styles[$i]['color'] ?? $currentColor;
                $currentAlign = $this->styles[$i]['align'] ?? $currentAlign;
            }
            $streams[$i]['font']  = $currentFont;
            $streams[$i]['size']  = $currentSize;
            $streams[$i]['color'] = $currentColor;
            $streams[$i]['align'] = $currentAlign;
        }

        return $streams;
    }

    /**
     * Get stream
     *
     * @param  array $fonts
     * @param  array $fontReferences
     * @return string
     */
    public function getStream(array $fonts, array $fontReferences): string
    {
        if ($this->currentX === null) {
            $this->currentX = $this->startX;
        }
        if ($this->currentY === null) {
            $this->currentY = $this->startY;
        }
        $fontName       = null;
        $fontReference  = null;
        $fontSize       = null;
        $curFont        = null;

        foreach ($this->styles as $style) {
            if (($fontReference === null) && !empty($style['font']) && isset($fontReferences[$style['font']])) {
                $fontName      = $style['font'];
                $fontReference = substr($fontReferences[$fontName], 0, strpos($fontReferences[$fontName], ' '));
                $curFont       = $fonts[$fontName] ?? null;
            }
            if (($fontSize === null) && !empty($style['size'])) {
                $fontSize = $style['size'];
            }
        }

        $firstString      = null;
        $firstStringWidth = null;
        if (count($this->streams) == 1) {
            // A continuation stream (getOrphanStream()) keeps its runs' original
            // keys, so its one run isn't always at key 0 - and its style is the
            // last one set at or before that key
            $key = array_key_first($this->streams);
            foreach ($this->styles as $i => $keyStyle) {
                if ($i > $key) {
                    break;
                }
                if (!empty($keyStyle['font'])) {
                    $fontName = $keyStyle['font'];
                }
                if (!empty($keyStyle['size'])) {
                    $fontSize = $keyStyle['size'];
                }
            }
            $fontReference    = substr($fontReferences[$fontName], 0, strpos($fontReferences[$fontName], ' '));
            $curFont          = $fonts[$fontName] ?? null;
            $firstString      = $this->streams[$key]['string'];
            // With exact spacing, a lone run's leading and trailing spaces draw nothing
            if ($this->exactSpacing && empty($this->streams[$key]['preformatted'])) {
                $firstString = trim($firstString, ' ');
            }
            $firstStringWidth = $curFont->getStringWidth($firstString, $fontSize);
        }

        // A lone run on a new line goes through the loop below, which moves down and stops at edgeY as hasOrphans() does
        if (($firstStringWidth !== null) && isset($style['align']) && ($style['align'] == 'center') && ($firstStringWidth <= $this->edgeX - $this->startX)
            && empty($this->streams[array_key_first($this->streams)]['newLine'])) {
            $centerX = ($this->currentX + $this->edgeX - $this->startX - $firstStringWidth) / 2;
            $stream  = "\nBT\n    {$fontReference} {$fontSize} Tf\n    1 0 0 1 {$centerX} {$this->currentY} Tm\n    0 Tc 0 Tw 0 Tr\n";
            $stream .= "    {$fontReference} {$fontSize} Tf\n";
            if (($curFont instanceof Font) && $curFont->isCid()) {
                $stream .= "    <" . $curFont->stringToGidHex($firstString) . ">Tj\n";
            } else if (($curFont instanceof Font) && $curFont->isStandard()) {
                $curFont->requireGlyphCoverage($firstString);
                $stream .= "    (" . $this->encodeStandard($firstString, $curFont) . ")Tj\n";
            } else {
                $stream .= "    (" . Text::escape($firstString) . ")Tj\n";
            }
        } else {
            $stream  = "\nBT\n    {$fontReference} {$fontSize} Tf\n    1 0 0 1 {$this->currentX} {$this->currentY} Tm\n    0 Tc 0 Tw 0 Tr\n";
            // Spacers waiting for the next word, as [key, width] (see addSpace())
            $pending = [];

            foreach ($this->streams as $i => $str) {
                if (isset($this->styles[$i]) && !empty($this->styles[$i]['font']) && isset($fontReferences[$this->styles[$i]['font']])) {
                    $fontName      = $this->styles[$i]['font'];
                    $fontReference = substr($fontReferences[$fontName], 0, strpos($fontReferences[$fontName], ' '));
                    $fontSize      = (!empty($this->styles[$i]['size'])) ? $this->styles[$i]['size'] : $fontSize;
                    $curFont       = $fonts[$fontName] ?? null;
                    $stream       .= "    {$fontReference} {$fontSize} Tf\n";
                }
                if (isset($this->styles[$i]) && !empty($this->styles[$i]['color'])) {
                    $stream .= $this->getColorStream($this->styles[$i]['color']);
                }

                if ($str['newLine']) {
                    $stream           .= $this->spaceOperator($this->pendingWidth($pending), $fontSize);
                    $pending           = [];
                    $nextY             = ($str['y'] !== null) ? $str['y'] : $fontSize;
                    $this->currentX    = $this->startX;
                    $this->currentY   -= $nextY;
                    // A new line at or past the bottom edge isn't drawn - the stream stops before it, as at a wrap
                    if (($this->edgeY !== null) && ($this->currentY <= $this->edgeY)) {
                        $this->orphanIndex = [$i, 0];
                        break;
                    }
                    $stream           .= "    0 -" . $nextY . " Td\n";
                }

                // A spacer: held for the next word, or (going with the previous word) moved past now
                if (isset($str['space'])) {
                    if ($str['withNext']) {
                        $pending[] = [$i, $str['space']];
                    } else {
                        $width           = $this->pendingWidth($pending) + $str['space'];
                        $pending         = [];
                        $stream         .= $this->spaceOperator($width, $fontSize);
                        $this->currentX += $width;
                    }
                    continue;
                }

                $curString = explode(' ', $str['string']);

                foreach ($curString as $j => $string) {
                    // With exact spacing, an empty word (a run's leading or trailing space) draws nothing - except a
                    // run's leading space between words, drawn in the run's own font (see isDrawnLeadingSpace())
                    if ($this->exactSpacing && ($string === '') && empty($str['preformatted'])) {
                        if ($this->isDrawnLeadingSpace($i, $j, $str, $this->currentX)) {
                            $width           = $this->pendingWidth($pending);
                            $pending         = [];
                            $stream         .= $this->spaceOperator($width, $fontSize) . $this->showText(' ', $curFont);
                            $this->currentX += $width + (($curFont !== null) ? $curFont->getStringWidth(' ', $fontSize) : 0);
                        }
                        continue;
                    }
                    $newX = $this->currentX + $this->pendingWidth($pending) + $curFont->getStringWidth($string, $fontSize);
                    if ($this->overflowsEdgeX($this->currentX, $newX)) {
                        $nextY             = ($str['y'] !== null) ? $str['y'] : $fontSize;
                        $stream           .= "    0 -" . $nextY . " Td\n";
                        $this->currentX    = $this->startX;
                        $this->currentY   -= $nextY;
                        if (($this->edgeY !== null) && ($this->currentY <= $this->edgeY) && ($this->currentX == $this->startX)) {
                            break;
                        }
                    }
                    // Spacers held for this word go where it does
                    $width           = $this->pendingWidth($pending);
                    $pending         = [];
                    $stream         .= $this->spaceOperator($width, $fontSize);
                    $this->currentX += $width;

                    if (!isset($curString[$j + 1])) {
                        // With exact spacing, the next run's leading space is its own - drawn in that run's font
                        if (!$this->exactSpacing && isset($this->streams[$i + 1]) && empty($str['preformatted']) &&
                            preg_match('/[a-zA-Z0-9]/', substr($this->streams[$i + 1]['string'], 0, 1))) {
                            $string .= ' ';
                        }
                    } else {
                        $string .= ' ';
                    }

                    $stream .= $this->showText($string, $curFont);
                    if ($curFont !== null) {
                        $this->currentX += $curFont->getStringWidth($string, $fontSize);
                    }
                }
                if (($this->edgeY !== null) && ($this->currentY <= $this->edgeY) && ($this->currentX == $this->startX)) {
                    // Spacers held for the word that didn't fit go to the next page with it
                    $this->orphanIndex = !empty($pending) ? [$pending[0][0], 0] : [$i, $j];
                    break;
                }
            }
            if (empty($this->orphanIndex)) {
                $stream .= $this->spaceOperator($this->pendingWidth($pending), $fontSize);
            }
        }




        $stream .= "ET\n";

        return $stream;
    }

    /**
     * Measure the total rendered height of this stream's content
     *
     * Ignores edgeY/page boundaries entirely - it answers "how tall is this
     * content" (all wrapped lines, unpaginated), not "does this fit on one
     * page". Reuses the same word-wrap-at-edgeX decision (overflowsEdgeX())
     * that getStream() and hasOrphans() use, so the height this reports can
     * never disagree with where getStream() actually breaks a line. Used by
     * the parser to advance its page cursor by the real rendered height of
     * a text node instead of a flat, guessed amount.
     *
     * @param  array $fonts
     * @return float
     */
    public function measureHeight(array $fonts): float
    {
        $currentX = $this->startX;
        $fontName = null;
        $fontSize = null;
        $curFont  = null;

        foreach ($this->styles as $style) {
            if (!empty($style['font'])) {
                $fontName = $style['font'];
                $curFont  = $fonts[$fontName] ?? null;
            }
            if (($fontSize === null) && !empty($style['size'])) {
                $fontSize = $style['size'];
            }
        }

        $totalHeight = (float) $fontSize;
        $pending     = [];

        foreach ($this->streams as $i => $str) {
            if (isset($this->styles[$i]) && !empty($this->styles[$i]['font'])) {
                $fontName = $this->styles[$i]['font'];
                $fontSize = (!empty($this->styles[$i]['size'])) ? $this->styles[$i]['size'] : $fontSize;
                $curFont  = $fonts[$fontName] ?? null;
            }

            if ($str['newLine']) {
                $pending      = [];
                $totalHeight += ($str['y'] !== null) ? $str['y'] : $fontSize;
                $currentX     = $this->startX;
            }

            // A spacer: held for the next word, or (going with the previous word) moved past now
            if (isset($str['space'])) {
                if ($str['withNext']) {
                    $pending[] = [$i, $str['space']];
                } else {
                    $currentX += $this->pendingWidth($pending) + $str['space'];
                    $pending   = [];
                }
                continue;
            }

            $curString = explode(' ', $str['string']);

            foreach ($curString as $j => $string) {
                // With exact spacing, an empty word (a run's leading or trailing space) draws nothing - except a
                // run's leading space between words, drawn in the run's own font (see isDrawnLeadingSpace())
                if ($this->exactSpacing && ($string === '') && empty($str['preformatted'])) {
                    if ($this->isDrawnLeadingSpace($i, $j, $str, $currentX)) {
                        $currentX += $this->pendingWidth($pending) + (($curFont !== null) ? $curFont->getStringWidth(' ', $fontSize) : 0);
                        $pending   = [];
                    }
                    continue;
                }
                $newX = $currentX + $this->pendingWidth($pending) +
                    (($curFont !== null) ? $curFont->getStringWidth($string, $fontSize) : 0);

                if ($this->overflowsEdgeX($currentX, $newX)) {
                    $totalHeight += ($str['y'] !== null) ? $str['y'] : $fontSize;
                    $currentX     = $this->startX;
                }
                $currentX += $this->pendingWidth($pending);
                $pending   = [];

                if (!isset($curString[$j + 1])) {
                    // With exact spacing, the next run's leading space is its own - drawn in that run's font
                    if (!$this->exactSpacing && isset($this->streams[$i + 1]) && empty($str['preformatted']) &&
                        preg_match('/[a-zA-Z0-9]/', substr($this->streams[$i + 1]['string'], 0, 1))) {
                        $string .= ' ';
                    }
                } else {
                    $string .= ' ';
                }

                if ($curFont !== null) {
                    $currentX += $curFont->getStringWidth($string, $fontSize);
                }
            }
        }

        return $totalHeight;
    }

    /**
     * Get where the given runs land on the page, line by line - one box per line segment
     * they occupy, in order, as ['x', 'y', 'width', 'height'] with 'y' the box's bottom
     *
     * The runs are laid out as getStream() draws them: wrapped at edgeX, on a new line for
     * a 'newLine' run, joined with a space unless preformatted, and stopping where the
     * stream stops at edgeY. Each box runs from 20% of the font size below the baseline
     * to 80% above it. Alignment isn't applied - the layout is left-aligned.
     *
     * @param  array $keys   run keys, as in getTextStreams()
     * @param  array $fonts
     * @return array
     */
    public function getRunBoxes(array $keys, array $fonts): array
    {
        $currentX = $this->startX;
        $currentY = $this->startY;
        $fontSize = null;
        $curFont  = null;
        $boxes    = [];
        $box      = null;
        $pending  = [];

        foreach ($this->styles as $style) {
            if (!empty($style['font'])) {
                $curFont = $fonts[$style['font']] ?? null;
            }
            if (($fontSize === null) && !empty($style['size'])) {
                $fontSize = $style['size'];
            }
        }

        foreach ($this->streams as $i => $str) {
            if (isset($this->styles[$i]) && !empty($this->styles[$i]['font'])) {
                $fontSize = (!empty($this->styles[$i]['size'])) ? $this->styles[$i]['size'] : $fontSize;
                $curFont  = $fonts[$this->styles[$i]['font']] ?? null;
            }

            if ($str['newLine']) {
                $box       = $this->placeSpacers($pending, $keys, $boxes, $box, $currentX, $currentY, $fontSize);
                $pending   = [];
                $box       = $this->closeRunBox($boxes, $box);
                $currentX  = $this->startX;
                $currentY -= ($str['y'] !== null) ? $str['y'] : $fontSize;
                // The stream stops before a new line at or past edgeY, as getStream() does
                if (($this->edgeY !== null) && ($currentY <= $this->edgeY)) {
                    break;
                }
            }

            // A spacer: held for the next word, or (going with the previous word) moved past now
            if (isset($str['space'])) {
                $pending[] = [$i, $str['space']];
                if (!$str['withNext']) {
                    $box     = $this->placeSpacers($pending, $keys, $boxes, $box, $currentX, $currentY, $fontSize);
                    $pending = [];
                }
                continue;
            }

            $inRun     = in_array($i, $keys, true);
            $curString = explode(' ', $str['string']);

            if (!$inRun) {
                $box = $this->closeRunBox($boxes, $box);
            }

            foreach ($curString as $j => $string) {
                // With exact spacing, an empty word (a run's leading or trailing space) draws nothing - except a
                // run's leading space between words, drawn in the run's own font (see isDrawnLeadingSpace())
                if ($this->exactSpacing && ($string === '') && empty($str['preformatted'])) {
                    if ($this->isDrawnLeadingSpace($i, $j, $str, $currentX)) {
                        $box       = $this->placeSpacers($pending, $keys, $boxes, $box, $currentX, $currentY, $fontSize);
                        $pending   = [];
                        if (!$inRun) {
                            $box = $this->closeRunBox($boxes, $box);
                        }
                        $currentX += ($curFont !== null) ? $curFont->getStringWidth(' ', $fontSize) : 0;
                    }
                    continue;
                }
                $width = ($curFont !== null) ? $curFont->getStringWidth($string, $fontSize) : 0;

                if ($this->overflowsEdgeX($currentX, $currentX + $this->pendingWidth($pending) + $width)) {
                    $box       = $this->closeRunBox($boxes, $box);
                    $currentX  = $this->startX;
                    $currentY -= ($str['y'] !== null) ? $str['y'] : $fontSize;
                    if (($this->edgeY !== null) && ($currentY <= $this->edgeY)) {
                        return $boxes;
                    }
                }
                // Spacers held for this word go where it does
                $box     = $this->placeSpacers($pending, $keys, $boxes, $box, $currentX, $currentY, $fontSize);
                $pending = [];
                if (!$inRun) {
                    $box = $this->closeRunBox($boxes, $box);
                }

                if ($inRun && ($string !== '')) {
                    if ($box === null) {
                        $box = ['x' => $currentX, 'right' => $currentX + $width, 'baseline' => $currentY, 'size' => $fontSize];
                    } else {
                        $box['right'] = $currentX + $width;
                        $box['size']  = max($box['size'], $fontSize);
                    }
                }

                if (!isset($curString[$j + 1])) {
                    // With exact spacing, the next run's leading space is its own - drawn in that run's font
                    if (!$this->exactSpacing && isset($this->streams[$i + 1]) && empty($str['preformatted']) &&
                        preg_match('/[a-zA-Z0-9]/', substr($this->streams[$i + 1]['string'], 0, 1))) {
                        $string .= ' ';
                    }
                } else {
                    $string .= ' ';
                }

                if ($curFont !== null) {
                    $currentX += $curFont->getStringWidth($string, $fontSize);
                }
            }
            // The stream stops drawing at a line start past edgeY, as getStream() does
            if (($this->edgeY !== null) && ($currentY <= $this->edgeY) && ($currentX == $this->startX)) {
                $pending = [];
                break;
            }
        }

        $box = $this->placeSpacers($pending, $keys, $boxes, $box, $currentX, $currentY, $fontSize);
        $this->closeRunBox($boxes, $box);

        return $boxes;
    }

    /**
     * Close an open run box, adding it to the boxes - returns null, the box that's open next
     *
     * @param  array  $boxes
     * @param  ?array $box
     * @return null
     */
    protected function closeRunBox(array &$boxes, ?array $box): null
    {
        if ($box !== null) {
            $boxes[] = [
                'x'      => $box['x'],
                'y'      => $box['baseline'] - (0.2 * $box['size']),
                'width'  => $box['right'] - $box['x'],
                'height' => $box['size']
            ];
        }
        return null;
    }

    /**
     * Resume stream from orphaned index
     *
     * @return Stream
     */
    public function getOrphanStream(): Stream
    {
        $offset        = array_search($this->orphanIndex[0], array_keys($this->streams));
        $this->streams = array_slice($this->streams, $offset, null, true);

        if ($this->orphanIndex[1] > 0) {
            $strings = array_slice(explode(' ', $this->streams[$this->orphanIndex[0]]['string']), $this->orphanIndex[1], null, true);
            $this->streams[$this->orphanIndex[0]]['string'] = implode(' ', $strings);
        }

        // The line break the resumed run stood for happened on the previous page
        $this->streams[$this->orphanIndex[0]]['newLine'] = false;

        // The resumed run carries the style in effect there, so the continuation sets its own font and colour
        $style = [];
        foreach ($this->styles as $i => $keyStyle) {
            if ($i > $this->orphanIndex[0]) {
                break;
            }
            $style = array_merge($style, array_filter($keyStyle, fn($value) => !empty($value)));
        }
        if (!empty($style)) {
            $this->styles[$this->orphanIndex[0]] = $style;
        }

        $this->orphanIndex = [];
        return $this;
    }

    /**
     * Prepare stream
     *
     * @param  array $fonts
     * @return bool
     */
    public function hasOrphans(array $fonts): bool
    {
        $this->currentX = $this->startX;
        $this->currentY = $this->startY;
        $pending        = [];
        $fontName       = null;
        $fontSize       = null;
        $curFont        = null;

        foreach ($this->styles as $style) {
            if (!empty($style['font'])) {
                $fontName = $style['font'];
                $curFont  = $fonts[$fontName] ?? null;
            }
            if (($fontSize === null) && !empty($style['size'])) {
                $fontSize = $style['size'];
            }
        }

        foreach ($this->streams as $i => $str) {
            if (isset($this->styles[$i]) && !empty($this->styles[$i]['font'])) {
                $fontName = $this->styles[$i]['font'];
                $fontSize = (!empty($this->styles[$i]['size'])) ? $this->styles[$i]['size'] : $fontSize;
                $curFont  = $fonts[$fontName] ?? null;
            }

            // A run on a new line moves down a line - at or past edgeY, the stream stops before it
            if ($str['newLine']) {
                $pending         = [];
                $this->currentX  = $this->startX;
                $this->currentY -= ($str['y'] !== null) ? $str['y'] : $fontSize;
                if (($this->edgeY !== null) && ($this->currentY <= $this->edgeY)) {
                    $this->orphanIndex = [$i, 0];
                    break;
                }
            }

            // A spacer: held for the next word, or (going with the previous word) moved past now
            if (isset($str['space'])) {
                if ($str['withNext']) {
                    $pending[] = [$i, $str['space']];
                } else {
                    $this->currentX += $this->pendingWidth($pending) + $str['space'];
                    $pending         = [];
                }
                continue;
            }

            $curString = explode(' ', $str['string']);

            foreach ($curString as $j => $string) {
                // With exact spacing, an empty word (a run's leading or trailing space) draws nothing - except a
                // run's leading space between words, drawn in the run's own font (see isDrawnLeadingSpace())
                if ($this->exactSpacing && ($string === '') && empty($str['preformatted'])) {
                    if ($this->isDrawnLeadingSpace($i, $j, $str, $this->currentX)) {
                        $this->currentX += $this->pendingWidth($pending) + (($curFont !== null) ? $curFont->getStringWidth(' ', $fontSize) : 0);
                        $pending         = [];
                    }
                    continue;
                }
                $newX = $this->currentX + $this->pendingWidth($pending) +
                    (($curFont !== null) ? $curFont->getStringWidth($string, $fontSize) : 0);

                if ($this->overflowsEdgeX($this->currentX, $newX)) {
                    $nextY             = ($str['y'] !== null) ? $str['y'] : $fontSize;
                    $this->currentX    = $this->startX;
                    $this->currentY   -= $nextY;
                    if (($this->edgeY !== null) && ($this->currentY <= $this->edgeY) && ($this->currentX == $this->startX)) {
                        break;
                    }
                }
                $this->currentX += $this->pendingWidth($pending);
                $pending         = [];

                if (!isset($curString[$j + 1])) {
                    // With exact spacing, the next run's leading space is its own - drawn in that run's font
                    if (!$this->exactSpacing && isset($this->streams[$i + 1]) && empty($str['preformatted']) &&
                        preg_match('/[a-zA-Z0-9]/', substr($this->streams[$i + 1]['string'], 0, 1))) {
                        $string .= ' ';
                    }
                } else {
                    $string .= ' ';
                }

                if ($curFont !== null) {
                    $this->currentX += $curFont->getStringWidth($string, $fontSize);
                }
            }
            if (($this->edgeY !== null) && ($this->currentY <= $this->edgeY) && ($this->currentX == $this->startX)) {
                // Spacers held for the word that didn't fit go to the next page with it
                $this->orphanIndex = !empty($pending) ? [$pending[0][0], 0] : [$i, $j];
                break;
            }
        }

        return (!empty($this->orphanIndex));
    }

    /**
     * The total width of held spacers, as [key, width] pairs
     *
     * @param  array $pending
     * @return float
     */
    protected function pendingWidth(array $pending): float
    {
        return (float)array_sum(array_column($pending, 1));
    }

    /**
     * The operator that moves the text position right by a width without drawing - '' for none
     *
     * @param  float     $width
     * @param  int|float $fontSize
     * @return string
     */
    protected function spaceOperator(float $width, int|float $fontSize): string
    {
        if (($width <= 0) || ($fontSize <= 0)) {
            return '';
        }
        $adjust = rtrim(rtrim(sprintf('%.3F', -$width * 1000 / $fontSize), '0'), '.');
        return "    [{$adjust}] TJ\n";
    }

    /**
     * Move past spacers in getRunBoxes() - a spacer in the requested keys is part of the box
     * (starting one if none is open), one outside closes it
     *
     * @param  array     $pending
     * @param  array     $keys
     * @param  array     $boxes
     * @param  ?array    $box
     * @param  float     $currentX
     * @param  float     $currentY
     * @param  int|float $fontSize
     * @return ?array
     */
    protected function placeSpacers(
        array $pending, array $keys, array &$boxes, ?array $box, float &$currentX, float $currentY, int|float $fontSize
    ): ?array
    {
        foreach ($pending as [$key, $width]) {
            if (in_array($key, $keys, true)) {
                if ($box === null) {
                    $box = ['x' => $currentX, 'right' => $currentX + $width, 'baseline' => $currentY, 'size' => $fontSize];
                } else {
                    $box['right'] = $currentX + $width;
                }
            } else {
                $box = $this->closeRunBox($boxes, $box);
            }
            $currentX += $width;
        }
        return $box;
    }

    /**
     * Whether a run's leading space is drawn, in the run's own font - with exact spacing, a space
     * that starts a run belongs to that run's text, as in a browser. It isn't drawn at the start of
     * a line, nor when the run before already ends with a space.
     *
     * @param  int   $i
     * @param  int   $j
     * @param  array $str
     * @param  float $currentX
     * @return bool
     */
    protected function isDrawnLeadingSpace(int $i, int $j, array $str, float $currentX): bool
    {
        // A spacer has no text - the space before it is in the run before that
        $prev = $i - 1;
        while (isset($this->streams[$prev]['space'])) {
            $prev--;
        }
        return ($j === 0) && str_starts_with($str['string'], ' ') && ($currentX > $this->startX) &&
            isset($this->streams[$prev]) && !str_ends_with($this->streams[$prev]['string'], ' ');
    }

    /**
     * The operator that shows a string in the current font
     *
     * @param  string     $string
     * @param  ?Font      $curFont
     * @return string
     */
    protected function showText(string $string, ?Font $curFont): string
    {
        if (($curFont instanceof Font) && $curFont->isCid()) {
            return "    <" . $curFont->stringToGidHex($string) . ">Tj\n";
        } else if (($curFont instanceof Font) && $curFont->isStandard()) {
            $curFont->requireGlyphCoverage($string);
            return "    (" . $this->encodeStandard($string, $curFont) . ")Tj\n";
        }
        return "    (" . Text::escape($string) . ")Tj\n";
    }

    /**
     * Determine whether placing this word would overflow the horizontal edge
     *
     * Shared by hasOrphans(), getStream(), and measureHeight() so all three
     * agree on exactly where a line wraps - they previously used two
     * different, disagreeing conditions (one checked only the position
     * after the previous word; the other also looked ahead to the word
     * about to be placed), which caused hasOrphans() to disagree with
     * getStream() about where a page-spanning paragraph actually overflows,
     * silently dropping a block of words at the page boundary.
     *
     * A word at the start of a line never wraps: wrapping it would only leave an empty line above it.
     *
     * @param  float $currentX
     * @param  float $newX
     * @return bool
     */
    protected function overflowsEdgeX(float $currentX, float $newX): bool
    {
        // A word at the start of a line stays on it, however wide - a new line has no more room
        if ($currentX <= $this->startX) {
            return false;
        }
        return ($this->edgeX !== null) && (($currentX >= $this->edgeX) || ($newX >= $this->edgeX));
    }

    /**
     * Encode a raw UTF-8 string for a standard font and escape it for a literal PDF string
     *
     * WinAnsiEncoding (Windows-1252) for most standard fonts, the built-in encoding for the
     * symbolic ones (Symbol, ZapfDingbats). Escaping runs on the encoded bytes.
     *
     * @param  string $string
     * @param  Font   $font
     * @throws FontException
     * @return string
     */
    protected function encodeStandard(string $string, Font $font): string
    {
        return Text::escape($font->encodeStandardString($string));
    }

    /**
     * Get the partial color stream
     *
     * @param  Color\ColorInterface $color
     * @return string
     */
    public function getColorStream(Color\ColorInterface $color): string
    {
        $stream = '';

        if ($color instanceof Color\Rgb) {
            $stream .= '    ' . $color->render(Color\Rgb::PERCENT) . " rg\n";
        } else if ($color instanceof Color\Cmyk) {
            $stream .= '    ' . $color->render(Color\Cmyk::PERCENT) . " k\n";
        } else if ($color instanceof Color\Grayscale) {
            $stream .= '    ' . $color->render(Color\Grayscale::PERCENT) . " g\n";
        }

        return $stream;
    }

    /**
     * Check if the text stream has orphan streams due to the page bottom
     *
     * @return bool
     */
    public function hasOrphanIndex(): bool
    {
        return (!empty($this->orphanIndex));
    }

}
