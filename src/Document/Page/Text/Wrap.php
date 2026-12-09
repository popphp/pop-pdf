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

use Pop\Pdf\Document\Page;
use Pop\Pdf\Document\Font;
use InvalidArgumentException;

/**
 * Pdf page text wrap class
 *
 * @category   Pop
 * @package    Pop\Pdf
 * @author     Nick Sagona, III <nick@popphp.org>
 * @copyright  Copyright (c) 2009-2026 Nick Sagona, III
 * @license    https://www.popphp.org/license     New BSD License
 * @version    6.2.0
 */
class Wrap extends AbstractAlignment
{

   /**
     * Wrap box boundary
     * @var array
     */
    protected array $box = [
        'left'   => 0,
        'right'  => 0,
        'top'    => 0,
        'bottom' => 0
    ];

    /**
     * Constructor
     *
     * Instantiate a PDF text wrap object.
     *
     * @param string $alignment
     * @param int    $leftX
     * @param int    $rightX
     * @param array  $box
     * @param int    $leading
     */
    public function __construct(string $alignment = self::LEFT, int $leftX = 0, int $rightX = 0, array $box = [], int $leading = 0)
    {
        parent::__construct($alignment, $leftX, $rightX, $leading);
        if (!empty($box)) {
            $this->setBox($box);
        }
    }

    /**
     * Create LEFT alignment object
     *
     * @param int    $leftX
     * @param int    $rightX
     * @param array  $box
     * @param int    $leading
     * @return Wrap
     */
    public static function createLeft(int $leftX = 0, int $rightX = 0, array $box = [], int $leading = 0): Wrap
    {
        return new self(self::LEFT, $leftX, $rightX, $box, $leading);
    }

    /**
     * Create RIGHT alignment object
     *
     * @param int    $leftX
     * @param int    $rightX
     * @param array  $box
     * @param int    $leading
     * @return Wrap
     */
    public static function createRight(int $leftX = 0, int $rightX = 0, array $box = [], int $leading = 0): Wrap
    {
        return new self(self::RIGHT, $leftX, $rightX, $box, $leading);
    }

    /**
     * Set the wrap box boundary
     *
     * @param  array $box
     * @throws InvalidArgumentException
     * @return Wrap
     */
    public function setBox(array $box): Wrap
    {
        if ((count($box) != 4) || !isset($box['left']) || !isset($box['right']) || !isset($box['top']) || !isset($box['bottom'])) {
            throw new InvalidArgumentException(
                "Error: The box array must contain the four coordinates 'left', 'right', 'top' and 'bottom'."
            );
        }

        $this->box['left']   = $box['left'];
        $this->box['right']  = $box['right'];
        $this->box['top']    = $box['top'];
        $this->box['bottom'] = $box['bottom'];

        return $this;
    }

    /**
     * Set the wrap box boundary by coordinates
     *
     * @param  int $left
     * @param  int $right
     * @param  int $top
     * @param  int $bottom
     * @return Wrap
     */
    public function setBoxCoordinates(int $left, int $right, int $top, int $bottom): Wrap
    {
        $this->box['left']   = $left;
        $this->box['right']  = $right;
        $this->box['top']    = $top;
        $this->box['bottom'] = $bottom;

        return $this;
    }

    /**
     * Get the wrap box boundary
     *
     * @return array
     */
    public function getBox(): array
    {
        return $this->box;
    }

    /**
     * Get strings
     *
     * @param  Page\Text $text
     * @param  Font      $font
     * @param  int       $startY
     * @return array
     */
    public function getStrings(Page\Text $text, Font $font, int $startY): array
    {
        // Use the raw (unescaped) string, not getString() - the fragments
        // are handed back to fresh Text objects that escape them again on
        // their own, so starting from an already-escaped string would
        // double-escape backslashes/parens.
        $stringAry  = ($text->hasStrings()) ? $text->getStrings() : [$text->getRawString()];
        $strings    = [];
        $append     = false;
        $size       = $text->getSize();
        $spaceWidth = $font->getStringWidth(' ', $size);

        foreach ($stringAry as $key => $string) {
            $stringValue = ($string instanceof Page\Text) ? $string->getRawString() : $string;
            // $append is only set when the previous entry left text in $curString
            if ($append) {
                $stringValue = $curString . ' ' . $stringValue;
                $append      = false;
            }
            $curString  = '';
            $curWidth   = 0;
            $words      = explode(' ', $stringValue);
            $startX     = $this->leftX;

            if ($this->leading == 0) {
                $this->leading = $size;
            }

            foreach ($words as $word) {
                if ($this->isRight()) {
                    if (($startY <= $this->box['top']) && ($startY >= $this->box['bottom'])) {
                        $wrapLength = abs($this->rightX - $this->box['right']);
                        $x          = $this->box['right'];
                    } else {
                        $wrapLength = abs($this->rightX - $this->leftX);
                        $x          = $startX;
                    }
                } else {
                    $x          = $startX;
                    $wrapLength = (($startY <= $this->box['top']) && ($startY >= $this->box['bottom'])) ?
                        abs($this->box['left'] - $this->leftX) : abs($this->rightX - $this->leftX);
                }

                $newString = ($curString != '') ? $curString . ' ' . $word : $word;
                $wordWidth = $font->getStringWidth($word, $size);
                $newWidth  = ($curString != '') ? ($curWidth + $spaceWidth + $wordWidth) : $wordWidth;

                if ($newWidth <= $wrapLength) {
                    $curString = $newString;
                    $curWidth  = $newWidth;
                } else {
                    $strings[] = [
                        'string' => $curString,
                        'x'      => $x,
                        'y'      => $startY
                    ];
                    $curString = $word;
                    $curWidth  = $wordWidth;
                    $startY   -= $this->leading;
                }
            }

            if (!empty($curString)) {
                if ($key == (count($stringAry) - 1)) {
                    if ($this->isRight()) {
                        $x = (($startY <= $this->box['top']) && ($startY >= $this->box['bottom'])) ?
                            $this->box['right'] : $startX;
                    } else {
                        $x = $startX;
                    }

                    $strings[] = [
                        'string' => $curString,
                        'x'      => $x,
                        'y'      => $startY
                    ];
                } else {
                    $append = true;
                }
            }
        }

        return $strings;
    }

}
