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
namespace Pop\Pdf\Document;

/**
 * Pdf bookmark class - an entry in the bookmark list (the PDF "outline") a viewer shows in its sidebar
 *
 * @category   Pop
 * @package    Pop\Pdf
 * @author     Nick Sagona, III <nick@popphp.org>
 * @copyright  Copyright (c) 2009-2026 Nick Sagona, III
 * @license    https://www.popphp.org/license     New BSD License
 * @version    6.2.0
 */
class Bookmark
{

    /**
     * Bookmark title
     * @var string
     */
    protected string $title;

    /**
     * Target page number, 1-based
     * @var int
     */
    protected int $page;

    /**
     * Target height on the page to show at the top of the viewer - null for the top of the page
     * @var int|float|null
     */
    protected int|float|null $y = null;

    /**
     * Child bookmarks
     * @var array
     */
    protected array $children = [];

    /**
     * Constructor
     *
     * Instantiate a PDF bookmark object
     *
     * @param  string         $title
     * @param  int            $page
     * @param  int|float|null $y
     * @throws Exception
     */
    public function __construct(string $title, int $page, int|float|null $y = null)
    {
        if (trim($title) === '') {
            throw new Exception('Error: A bookmark must have a title.');
        }
        if ($page < 1) {
            throw new Exception("Error: The bookmark '" . $title . "' must target a page number of 1 or more.");
        }

        $this->title = $title;
        $this->page  = $page;
        $this->y     = $y;
    }

    /**
     * Add a child bookmark
     *
     * @param  Bookmark $child
     * @return Bookmark
     */
    public function addChild(Bookmark $child): Bookmark
    {
        $this->children[] = $child;
        return $this;
    }

    /**
     * Get the title
     *
     * @return string
     */
    public function getTitle(): string
    {
        return $this->title;
    }

    /**
     * Get the target page number
     *
     * @return int
     */
    public function getPage(): int
    {
        return $this->page;
    }

    /**
     * Get the target height on the page
     *
     * @return int|float|null
     */
    public function getY(): int|float|null
    {
        return $this->y;
    }

    /**
     * Get the child bookmarks
     *
     * @return array
     */
    public function getChildren(): array
    {
        return $this->children;
    }

    /**
     * Determine if the bookmark has child bookmarks
     *
     * @return bool
     */
    public function hasChildren(): bool
    {
        return (count($this->children) > 0);
    }

}
