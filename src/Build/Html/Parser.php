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

use Pop\Css;
use Pop\Color\Color;
use Pop\Dom\Child;
use Pop\Pdf\Build\Html\Form;
use Pop\Pdf\Build\Html\Table;
use Pop\Pdf\Document;

/**
 * Pdf HTML parser class
 *
 * @category   Pop
 * @package    Pop\Pdf
 * @author     Nick Sagona, III <nick@popphp.org>
 * @copyright  Copyright (c) 2009-2026 Nick Sagona, III
 * @license    https://www.popphp.org/license     New BSD License
 * @version    6.2.0
 */
class Parser
{

    /**
     * PDF document
     * @var Document
     */
    protected Document $document;

    /**
     * HTML object or array of HTML objects
     * @var Child|array|null
     */
    protected Child|array|null $html = null;

    /**
     * CSS object
     * @var ?Css\Css
     */
    protected ?Css\Css $css = null;

    /**
     * Page size
     * @var string|array
     */
    protected string|array $pageSize = 'LETTER';

    /**
     * Elements laid out as blocks - a node with any of these as a child
     * is a container, and its children are laid out block by block
     * @var array
     */
    public const array BLOCK_ELEMENTS = [
        'address', 'article', 'aside', 'blockquote', 'div', 'dd', 'dl', 'dt', 'figcaption', 'figure',
        'footer', 'form', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'header', 'li', 'main', 'nav', 'ol', 'p',
        'pre', 'section', 'table', 'ul', 'img', 'input', 'select', 'textarea', 'button'
    ];

    /**
     * Generic CSS font families, and the standard font each resolves to
     * @var array
     */
    public const array GENERIC_FONTS = [
        'sans-serif' => 'Arial',
        'serif'      => 'TimesNewRoman',
        'monospace'  => 'Courier'
    ];

    /**
     * Page margins
     * @var array
     */
    protected array $pageMargins = [
        'top'    => 80,
        'right'  => 60,
        'bottom' => 60,
        'left'   => 60
    ];

    /**
     * Default styles
     * @var array
     */
    protected array $defaultStyles = [
        'font-family' => 'Arial',
        'font-size'   => 10,
        'font-weight' => 'normal',
        'color'       => [0, 0, 0],
        'line-height' => 'normal'
    ];

    /**
     * Current x-position
     * @var int
     */
    protected int $x = 0;

    /**
     * Current y-position
     * @var int
     */
    protected int $y = 0;

    /**
     * Current page object
     * @var ?Document\Page
     */
    protected ?Document\Page $page = null;

    /**
     * HTML file directory
     * @var ?string
     */
    protected ?string $fileDir = null;

    /**
     * Text wrap object
     * @var ?Document\Page\Text\Wrap
     */
    protected ?Document\Page\Text\Wrap $textWrap = null;

    /**
     * Left indent added by the enclosing container blocks
     * @var int
     */
    protected int $indent = 0;

    /**
     * Right indent added by the enclosing container blocks
     * @var int
     */
    protected int $rightIndent = 0;

    /**
     * The open block boxes, innermost last - each drawn once its block is done
     * @var array
     */
    protected array $boxes = [];

    /**
     * The deepest heading level that gets a bookmark - 0 for none
     * @var int
     */
    protected int $bookmarkHeadings = 0;

    /**
     * The bookmark the next text block makes, once its top is known, as ['level' => int, 'title' => string]
     * @var ?array
     */
    protected ?array $pendingBookmark = null;

    /**
     * The last bookmark made at each heading level, for nesting the next one
     * @var array
     */
    protected array $bookmarkLevels = [];

    /**
     * The current text block's links, each as ['href' => string, 'keys' => array] - the
     * keys of the stream runs the link's text was added as
     * @var array
     */
    protected array $blockLinks = [];

    /**
     * The current text block's boxed inline elements, each as ['styles' => array, 'keys' => array] -
     * the keys of the stream runs inside the element's box (its padding, border and text)
     * @var array
     */
    protected array $blockInlineBoxes = [];

    /**
     * The file the current HTML was read from - its real path, or null for HTML from a string or a URI
     * @var ?string
     */
    protected ?string $source = null;

    /**
     * The key the current HTML's targets are recorded under - its real path, or a key of its own
     * @var string
     */
    protected string $sourceKey = '';

    /**
     * Number of HTML strings parsed, for their source keys
     * @var int
     */
    protected int $stringSources = 0;

    /**
     * Where each link target landed, as [sourceKey][id] => ['page' => int, 'y' => int] - id '' is a file's start
     * @var array
     */
    protected array $targets = [];

    /**
     * Targets waiting for the next content to land, each as [sourceKey, id]
     * @var array
     */
    protected array $pendingTargets = [];

    /**
     * Where the current text block landed, as ['page' => int, 'y' => int] - for the ids inside it
     * @var ?array
     */
    protected ?array $blockTarget = null;

    /**
     * Internal link boxes waiting for their target, each as ['page' => Document\Page, 'box' => array,
     * 'candidates' => array] - the [sourceKey, id] targets the link could mean, first match wins
     * @var array
     */
    protected array $pendingLinks = [];

    /**
     * Number of lists the current node is nested in
     * @var int
     */
    protected int $listDepth = 0;

    /**
     * The elements the current node is nested in, nearest first, each as
     * ['tag' => string, 'id' => ?string, 'classes' => array] - for selector matching
     * @var array
     */
    protected array $elements = [];

    /**
     * A list item's marker, waiting for the first block the item draws
     * @var ?array
     */
    protected ?array $pendingMarker = null;

    /**
     * The margin waiting to be placed above the next block - the larger of the
     * margins met since the last block, as adjacent margins collapse in CSS
     * @var int
     */
    protected int $pendingMargin = 0;

    /**
     * The page the text wrap's float was placed on
     * @var ?Document\Page
     */
    protected ?Document\Page $textWrapPage = null;

    /**
     * Y-override
     * @var ?int
     */
    protected ?int $yOverride = null;

    /**
     * Constructor
     *
     * Instantiate the HTML parser object
     *
     * @param Document          $document
     * @param string|array|null $pageSize
     */
    public function __construct(Document $document = new Document(), string|array|null $pageSize = null)
    {
        $this->setDocument($document);
        $this->createDefaultStyles();
        if ($pageSize !== null) {
            if (is_array($pageSize) && (count($pageSize) == 2)) {
                $this->setPageSize($pageSize[0], $pageSize[1]);
            } else {
                $this->setPageSize($pageSize);
            }
        }
    }

    /**
     * Parse HTML string
     *
     * @param  string            $htmlString
     * @param  Document          $document
     * @param  string|array|null $pageSize
     * @return Parser
     */
    public static function parseString(
        string $htmlString, Document $document = new Document(), string|array|null $pageSize = null
    ): Parser
    {
        $html = new self($document, $pageSize);
        $html->parseHtml($htmlString);

        return $html;
    }

    /**
     * Parse $html from file
     *
     * @param  string            $htmlFile
     * @param  Document          $document
     * @param  string|array|null $pageSize
     * @throws Exception
     * @return Parser
     */
    public static function parseFile(
        string $htmlFile, Document $document = new Document(), string|array|null $pageSize = null
    ): Parser
    {
        $html = new self($document, $pageSize);
        $html->parseHtmlFile($htmlFile);

        return $html;
    }

    /**
     * Parse $html from URI
     *
     * @param string            $htmlUri
     * @param Document          $document
     * @param string|array|null $pageSize
     * @return Parser
     */
    public static function parseUri(
        string $htmlUri, Document $document = new Document(), string|array|null $pageSize = null
    ): Parser
    {
        $html = new self($document, $pageSize);
        $html->parseHtmlUri($htmlUri);

        return $html;
    }

    /**
     * Set document
     *
     * @param  Document $document
     * @return Parser
     */
    public function setDocument(Document $document): Parser
    {
        $this->document = $document;
        return $this;
    }

    /**
     * Parse HTML string - a page name, such as '/orders/creating-orders', lets links in other
     * pages parsed into the same document target it by that name
     *
     * @param  string  $htmlString
     * @param  ?string $basePath
     * @param  ?string $name
     * @return Parser
     */
    public function parseHtml(string $htmlString, ?string $basePath = null, ?string $name = null): Parser
    {
        if ($basePath !== null) {
            $this->fileDir = $basePath;
        }
        $htmlString  = $this->extractStyleBlocks($htmlString);
        // Spaces around inline elements are kept, so the text prints with the spaces the HTML has
        $this->html  = Child::parseString($this->normalizeHtmlEncoding($htmlString), true);

        // HTML from a string has no file to link to - its own #id links still work, and a named
        // page is a link target by its name
        $this->source    = null;
        $this->sourceKey = $name ?? '#' . (++$this->stringSources);

        return $this;
    }

    /**
     * Extract <style> blocks from raw HTML and feed them into the CSS engine
     *
     * Pop\Dom\Child::parseString() builds its tree from a DOMDocument, and
     * libxml's HTML parser stores <style>/<script> content as a CDATA
     * section rather than a text node - a node type Child::parseString()
     * doesn't walk, so a <style> block's CSS text is unreachable once the
     * string has been handed off to the DOM. Pulling it out of the raw
     * string first (and removing the tag so it never reaches the DOM, where
     * it would otherwise render as literal text) sidesteps that entirely.
     *
     * @param  string $htmlString
     * @return string
     */
    protected function extractStyleBlocks(string $htmlString): string
    {
        return (string)preg_replace_callback('/<style\b[^>]*>(.*?)<\/style>/is', function ($matches) {
            $this->css->parseCss($matches[1]);
            return '';
        }, $htmlString);
    }

    /**
     * Normalize HTML string encoding
     *
     * Pop\Dom\Child::parseString() loads the string into a DOMDocument with
     * no charset hint, and DOMDocument::loadHTML() assumes ISO-8859-1 for
     * any markup that doesn't declare its own charset - misinterpreting
     * multi-byte UTF-8 (e.g. non-Latin scripts) and corrupting it into
     * mojibake. Converting non-ASCII characters to numeric HTML entities
     * beforehand sidesteps that assumption, since entities are plain ASCII
     * and decode correctly regardless of which encoding libxml assumes.
     *
     * @param  string $htmlString
     * @return string
     */
    protected function normalizeHtmlEncoding(string $htmlString): string
    {
        return mb_encode_numericentity($htmlString, [0x80, 0x10FFFF, 0, 0x10FFFF], 'UTF-8');
    }

    /**
     * Parse HTML string from file
     *
     * @param  string $htmlFile
     * @throws Exception
     * @return Parser
     */
    public function parseHtmlFile(string $htmlFile): Parser
    {
        if (!file_exists($htmlFile)) {
            throw new Exception('Error: That file does not exist.');
        }
        $this->parseHtml(file_get_contents($htmlFile), dirname(realpath($htmlFile)));

        // A file is a link target in its own right, by its real path
        $this->source    = realpath($htmlFile);
        $this->sourceKey = $this->source;

        return $this;
    }

    /**
     * Parse HTML string from URI
     *
     * @param  string $htmlUri
     * @return Parser
     */
    public function parseHtmlUri(string $htmlUri): Parser
    {
        return $this->parseHtml(file_get_contents($htmlUri));
    }

    /**
     * Parse CSS string
     *
     * @param  string $cssString
     * @return Parser
     */
    public function parseCss(string $cssString): Parser
    {
        // $this->css is never null at this point - the constructor always
        // calls createDefaultStyles(), which unconditionally initializes it.
        $this->css->parseCss($cssString);
        return $this;
    }

    /**
     * Parse CSS file
     *
     * @param  string $cssFile
     * @throws \Pop\Css\Exception
     * @return Parser
     */
    public function parseCssFile(string $cssFile): Parser
    {
        // $this->css is never null here - see parseCss()'s comment.
        $this->css->parseCssFile($cssFile);
        return $this;
    }

    /**
     * Parse CSS URI
     *
     * @param  string $cssUri
     * @return Parser
     */
    public function parseCssUri(string $cssUri): Parser
    {
        // $this->css is never null here - see parseCss()'s comment.
        $this->css->parseCssUri($cssUri);
        return $this;
    }

    /**
     * Get document
     *
     * @return Document
     */
    public function getDocument(): Document
    {
        return $this->document;
    }

    /**
     * Get document (alias)
     *
     * @return Document
     */
    public function document(): Document
    {
        return $this->document;
    }

    /**
     * Get the current page
     *
     * @return ?Document\Page
     */
    public function getPage(): ?Document\Page
    {
        return $this->page;
    }

    /**
     * Set the deepest heading level that gets a bookmark - h1 through h{$level} each
     * become a bookmark, nested by level; 0 turns heading bookmarks off
     *
     * @param  int $level
     * @throws Exception
     * @return Parser
     */
    public function setBookmarkHeadings(int $level): Parser
    {
        if (($level < 0) || ($level > 6)) {
            throw new Exception('Error: The bookmark heading level must be from 0 to 6.');
        }
        $this->bookmarkHeadings = $level;
        return $this;
    }

    /**
     * Get the deepest heading level that gets a bookmark - 0 for none
     *
     * @return int
     */
    public function getBookmarkHeadings(): int
    {
        return $this->bookmarkHeadings;
    }

    /**
     * Set page size
     *
     * @param  mixed $size
     * @param  mixed $height
     * @return Parser
     */
    public function setPageSize(mixed $size, mixed $height = null): Parser
    {
        $this->pageSize = ($height !== null) ? ['width' => $size, 'height' => $height] : $size;

        return $this;
    }

    /**
     * Get page size
     *
     * @return string|array
     */
    public function getPageSize(): string|array
    {
        return $this->pageSize;
    }

    /**
     * Set page margins
     *
     * @param  int $top
     * @param  int $right
     * @param  int $bottom
     * @param  int $left
     * @return Parser
     */
    public function setPageMargins(int $top, int $right, int $bottom, int $left): Parser
    {
        $this->pageMargins['top']    = $top;
        $this->pageMargins['right']  = $right;
        $this->pageMargins['bottom'] = $bottom;
        $this->pageMargins['left']   = $left;
        return $this;
    }

    /**
     * Set page top margin
     *
     * @param  int $margin
     * @return Parser
     */
    public function setPageTopMargin(int $margin): Parser
    {
        $this->pageMargins['top'] = $margin;
        return $this;
    }

    /**
     * Set page right margin
     *
     * @param  int $margin
     * @return Parser
     */
    public function setPageRightMargin(int $margin): Parser
    {
        $this->pageMargins['right'] = $margin;
        return $this;
    }

    /**
     * Set page bottom margin
     *
     * @param  int $margin
     * @return Parser
     */
    public function setPageBottomMargin(int $margin): Parser
    {
        $this->pageMargins['bottom'] = $margin;
        return $this;
    }

    /**
     * Set page left margin
     *
     * @param  int $margin
     * @return Parser
     */
    public function setPageLeftMargin(int $margin): Parser
    {
        $this->pageMargins['left'] = $margin;
        return $this;
    }

    /**
     * Set a default style
     *
     * @param  string $property
     * @param  string $value
     * @throws Exception
     * @return Parser
     */
    public function setDefaultStyle(string $property, string $value): Parser
    {
        if (($property == 'line-height') && ($this->parseLineHeight($value) === null)) {
            throw new Exception("Error: The value for 'line-height' must be numeric or 'normal'.");
        }

        $this->defaultStyles[$property] = match ($property) {
            'font-size'   => $this->parseCssSizeToInt($property, $value),
            'line-height' => trim($value),
            'color'       => $this->parseCssColorToRgbArray($value),
            default       => $value,
        };

        return $this;
    }

    /**
     * Parse a CSS size string (e.g. "26" or "26px") into an int
     *
     * @param  string $property
     * @param  string $value
     * @throws Exception
     * @return int
     */
    protected function parseCssSizeToInt(string $property, string $value): int
    {
        if (!preg_match('/^-?\d+(\.\d+)?/', trim($value))) {
            throw new Exception("Error: The value for '" . $property . "' must be numeric.");
        }

        return (int)$value;
    }

    /**
     * Parse a CSS line-height value: 'normal' and a unitless number are a factor of the font size,
     * 'em' and '%' are relative to the font size, 'rem' to the default font size, and 'px' and 'pt' are points - returns
     * ['points', 'factor', 'em'] with one of them set, or null for any other value or unit
     *
     * @param  string $value
     * @return ?array
     */
    protected function parseLineHeight(string $value): ?array
    {
        $value  = strtolower(trim($value));
        $result = ['points' => null, 'factor' => null, 'em' => null];

        if ($value == 'normal') {
            $result['factor'] = 1.2;
        } else if (preg_match('/^(\d*\.?\d+)$/', $value, $matches)) {
            $result['factor'] = (float)$matches[1];
        } else if (preg_match('/^(\d*\.?\d+)em$/', $value, $matches)) {
            $result['em'] = (float)$matches[1];
        } else if (preg_match('/^(\d*\.?\d+)%$/', $value, $matches)) {
            $result['em'] = (float)$matches[1] / 100;
        } else if (preg_match('/^(\d*\.?\d+)(px|pt)$/', $value, $matches)) {
            $result['points'] = (float)$matches[1];
        } else if (preg_match('/^(\d*\.?\d+)rem$/', $value, $matches)) {
            // The root font size is the parser's default font size
            $result['points'] = (float)$matches[1] * $this->defaultStyles['font-size'];
        } else {
            return null;
        }

        return $result;
    }

    /**
     * Set x-position
     *
     * @param  int $x
     * @return Parser
     */
    public function setX(int $x): Parser
    {
        $this->x = $x;
        return $this;
    }

    /**
     * Set y-position
     *
     * @param  int $y
     * @return Parser
     */
    public function setY(int $y): Parser
    {
        $this->y = $y;
        return $this;
    }

    /**
     * Set the y-position override for the next node (mirrors the mechanism
     * already used internally for multi-page paragraph overflow)
     *
     * @param  ?int $y
     * @return Parser
     */
    public function setYOverride(?int $y): Parser
    {
        $this->yOverride = $y;
        return $this;
    }

    /**
     * Get page margins
     *
     * @return array
     */
    public function getPageMargins(): array
    {
        return $this->pageMargins;
    }

    /**
     * Get page top margin
     *
     * @return int
     */
    public function getPageTopMargin(): int
    {
        return $this->pageMargins['top'];
    }

    /**
     * Get page right margin
     *
     * @return int
     */
    public function getPageRightMargin(): int
    {
        return $this->pageMargins['right'];
    }

    /**
     * Get page bottom margin
     *
     * @return int
     */
    public function getPageBottomMargin(): int
    {
        return $this->pageMargins['bottom'];
    }

    /**
     * Get page left margin
     *
     * @return int
     */
    public function getPageLeftMargin(): int
    {
        return $this->pageMargins['left'];
    }

    /**
     * Get x-position
     *
     * @return int
     */
    public function getX(): int
    {
        return $this->x;
    }

    /**
     * Get y-position
     *
     * @return int
     */
    public function getY(): int
    {
        return $this->y;
    }

    /**
     * Draw a background-filled and/or bordered box
     *
     * @param  float          $x
     * @param  float          $topY
     * @param  float          $width
     * @param  float          $height
     * @param  array          $styles
     * @param  ?Document\Page $page                the page to draw on - null for the current page
     * @param  ?int           $backgroundPosition  draw it in the page's background paths, at this
     *                                             position - null to draw it in the page's paths
     * @return void
     */
    public function drawBox(
        float $x, float $topY, float $width, float $height, array $styles, ?Document\Page $page = null, ?int $backgroundPosition = null
    ): void
    {
        if (empty($styles['backgroundColor']) && empty($styles['borderWidth'])) {
            return;
        }

        $page ??= $this->page;

        if (!empty($styles['backgroundColor'])) {
            $path = new Document\Page\Path(Document\Page\Path::FILL);
            $path->setFillColor(new Color\Rgb($styles['backgroundColor'][0], $styles['backgroundColor'][1], $styles['backgroundColor'][2]));
            $path->drawRectangle($x, $topY - $height, $width, $height);
            if ($backgroundPosition !== null) {
                $page->addBackgroundPath($path, $backgroundPosition++);
            } else {
                $page->addPath($path);
            }
        }

        if (!empty($styles['borderWidth'])) {
            $borderColor = $styles['borderColor'] ?? [0, 0, 0];
            $path = new Document\Page\Path(Document\Page\Path::STROKE);
            $path->setStrokeColor(new Color\Rgb($borderColor[0], $borderColor[1], $borderColor[2]));
            $path->setStroke($styles['borderWidth']);
            $path->drawRectangle($x, $topY - $height, $width, $height);
            if ($backgroundPosition !== null) {
                $page->addBackgroundPath($path, $backgroundPosition);
            } else {
                $page->addPath($path);
            }
        }
    }

    /**
     * Get a default style
     *
     * font-size is stored as int, line-height as the CSS value given (e.g. '1.5', '20px'),
     * and color as an [r, g, b] array (see setDefaultStyle()), so this can't be narrowed to ?string.
     *
     * @param  string $property
     * @return string|int|array|null
     */
    public function getDefaultStyle(string $property): string|int|array|null
    {
        return $this->defaultStyles[$property] ?? null;
    }

    /**
     * Get default styles
     *
     * @return array
     */
    public function getDefaultStyles(): array
    {
        return $this->defaultStyles;
    }

    /**
     * Get styles
     *
     * @return ?Css\Css
     */
    public function getCss(): ?Css\Css
    {
        return $this->css;
    }

    /**
     * Get HTML nodes
     *
     * @return array|Child|null
     */
    public function getHtml(): array|Child|null
    {
        return $this->html;
    }

    /**
     * Prepare for conversion of HTML into PDF objects
     *
     * @return array|Child|null
     */
    public function prepare(): array|Child|null
    {
        $htmlNodes = null;
        if ($this->html instanceof Child) {
            foreach ($this->html->getChildNodes() as $child) {
                if ($child->getNodeName() == 'head') {
                    foreach ($child->getChildNodes() as $c) {
                        if (($c->getNodeName() == 'link') && ($c->hasAttribute('href')) &&
                            ($c->hasAttribute('type')) && ($c->getAttribute('type') == 'text/css')) {
                            // $this->css is never null here - see
                            // parseCss()'s comment.
                            $this->css->parseCssFile($this->fileDir . '/' . $c->getAttribute('href'));
                        }
                    }
                } else if ($child->getNodeName() == 'body') {
                    $htmlNodes = $child;
                }
            }
        }

        if ($htmlNodes === null) {
            $htmlNodes = $this->html;
        }

        return $htmlNodes;
    }

    /**
     * Process conversion of HTML into PDF objects
     *
     * @throws Exception
     * @return Document
     */
    public function process(): Document
    {
        $htmlNodes = $this->prepare();

        // Styles set on <html> and <body> (font-family, color, ...) are inherited by everything in the page,
        // and both are ancestors to selectors such as 'body p'
        $parentStyles = [];
        $ancestors    = 0;
        if (($htmlNodes instanceof Child) && ($htmlNodes->getNodeName() == 'body')) {
            if (($this->html instanceof Child) && ($this->html->getNodeName() == 'html')) {
                $parentStyles = $this->prepareNodeStyles('html', $this->html->getAttributes());
                $this->pushElement('html', $this->html->getAttributes());
                $ancestors++;
            }
            $parentStyles = $this->prepareNodeStyles('body', $htmlNodes->getAttributes(), $parentStyles);
            $this->pushElement('body', $htmlNodes->getAttributes());
            $ancestors++;
        }

        // A page's start is the first content laid out from it
        $this->pendingTargets[] = [$this->sourceKey, ''];

        if ($htmlNodes instanceof Child) {
            foreach ($htmlNodes->getChildNodes() as $i => $child) {
                $this->addNodeToDocument($child, $i, $parentStyles);
            }
        } else {
            foreach ($htmlNodes as $i => $child) {
                $this->addNodeToDocument($child, $i);
            }
        }

        for ($a = 0; $a < $ancestors; $a++) {
            $this->popElement();
        }

        $this->addResolvedLinks();

        return $this->document;
    }

    /**
     * Add node to document
     *
     * @param  Child $child
     * @param  int   $i
     * @param  array $parentStyles
     * @throws Exception|\Pop\Pdf\Exception
     * @return void
     */
    public function addNodeToDocument(Child $child, int $i = 0, array $parentStyles = []): void
    {
        // Whitespace between blocks isn't a text block of its own
        if (($child->getNodeName() == '#text') && $this->isBlankRun($child->getNodeValue(), [])) {
            return;
        }

        $styles = $this->prepareNodeStyles($child->getNodeName(), $child->getAttributes(), $parentStyles);
        $name   = $child->getNodeName();

        // An element with an id is a link target, at the first content laid out from it
        if ($child->hasAttribute('id') && (trim((string)$child->getAttribute('id')) !== '')) {
            $this->pendingTargets[] = [$this->sourceKey, trim((string)$child->getAttribute('id'))];
        }

        if (($name == 'ul') || ($name == 'ol')) {
            // A list nested in another list has no margin above or below it,
            // as in a browser's default stylesheet
            if ($this->listDepth > 0) {
                $styles['marginTop']    = 0;
                $styles['marginBottom'] = 0;
            }
            $this->collapseMargin($styles['marginTop']);

            $indent        = $this->indent;
            $this->indent += $styles['marginLeft'] + $styles['paddingLeft'];
            $this->listDepth++;

            $this->pushElement($name, $child->getAttributes());
            List\Layout::render($this, $child, $styles, $this->listDepth);
            $this->popElement();

            $this->listDepth--;
            $this->indent = $indent;
            $this->collapseMargin($styles['marginBottom']);
            return;
        }

        if (!in_array($name, ['img', 'table', 'form', 'input', 'select', 'textarea', 'button'])) {
            $this->pushElement($name, $child->getAttributes());
            if ($this->hasBlockChildren($child)) {
                $this->addContainerChildren($child, $styles);
            } else {
                // A heading up to the bookmark level gets a bookmark at its top
                if (preg_match('/^h([1-6])$/', $name, $matches) && ((int)$matches[1] <= $this->bookmarkHeadings)) {
                    $title = trim((string)preg_replace('/[ \t\r\n\f]+/', ' ', $child->getTextContent()));
                    if ($title !== '') {
                        $this->pendingBookmark = ['level' => (int)$matches[1], 'title' => $title];
                    }
                }
                $this->addTextBlock($child->getNodeValue(), $child->getChildNodes(), $styles);
            }
            $this->popElement();
            return;
        }

        $currentX = $this->getBlockLeft();
        $currentY = $this->resolveBlockY($styles['marginTop']);

        // Image node
        if ($child->getNodeName() == 'img') {
            $image = Document\Page\Image::createImageFromFile($this->fileDir . '/' . $child->getAttribute('src'));
            $width = null;
            $height = null;
            $align = null;

            // A % width is of the containing block - the width where the image sits
            $blockWidth = $this->getRightEdge() - $currentX;

            if ($child->hasAttribute('width')) {
                $width = (strpos($child->getAttribute('width'), '%')) ?
                    $blockWidth * ((int)$child->getAttribute('width') / 100) : (int)$child->getAttribute('width');
            } else if ($child->hasAttribute('height')) {
                $height = (strpos($child->getAttribute('height'), '%')) ?
                    $this->page->getHeight() * ((int)$child->getAttribute('height') / 100) : (int)$child->getAttribute('height');
            } else if ($styles['width'] !== null) {
                $width = (strpos($styles['width'], '%')) ?
                    $blockWidth * ((int)$styles['width'] / 100) : (int)$styles['width'];
            } else if ($styles['height'] !== null) {
                $height = (strpos($styles['height'], '%')) ?
                    $this->page->getHeight() * ((int)$styles['height'] / 100) : (int)$styles['height'];
            }

            if ($width !== null) {
                $image->resizeToWidth($width, true);
            } else if ($height !== null) {
                $image->resizeToHeight($height, true);
            }

            // max-width shrinks a wider image, keeping its proportions
            if ($styles['maxWidth'] !== null) {
                $maxWidth = (strpos($styles['maxWidth'], '%')) ?
                    $blockWidth * ((int)$styles['maxWidth'] / 100) : (int)$styles['maxWidth'];
                $imageWidth = ($image->getResizedWidth() !== null) ? $image->getResizedWidth() : $image->getWidth();
                if (($maxWidth > 0) && ($imageWidth > $maxWidth)) {
                    $image->resizeToWidth($maxWidth, true);
                    $width  = $maxWidth;
                    $height = null;
                }
            }

            // An image taller than a whole page's content shrinks to fit it; one taller than the
            // space left on this page moves to the next
            $contentHeight = $this->page->getHeight() - $this->pageMargins['top'] - $this->pageMargins['bottom'];
            $imageHeight   = ($image->getResizedHeight() !== null) ? $image->getResizedHeight() : $image->getHeight();
            if ($imageHeight > $contentHeight) {
                $image->resizeToHeight($contentHeight, true);
                $width       = null;
                $height      = null;
                $imageHeight = $contentHeight;
            }
            if (($currentY - $imageHeight) < $this->pageMargins['bottom']) {
                $currentY = $this->newPageWithBoxes($currentY);
            }

            // Its list marker and link targets go with it, on its page
            $this->drawPendingMarker($currentY - $styles['fontSize']);
            $this->recordPendingTargets($currentY);

            if ($height === null) {
                $height = ($image->getResizedHeight() !== null) ? $image->getResizedHeight() : $image->getHeight();
            }
            // A float's box needs the width too - sized by height, or not sized at all
            if ($width === null) {
                $width = ($image->getResizedWidth() !== null) ? $image->getResizedWidth() : $image->getWidth();
            }

            if ($child->hasAttribute('align')) {
                $align = strtoupper($child->getAttribute('align'));
            } else if (isset($styles['float'])) {
                $align = strtoupper($styles['float']);
            }

            if ($align == 'LEFT') {
                $box = [
                    'left' => $currentX,
                    'right' => $currentX + $width + ($styles['marginRight'] ?? 0),
                    'top' => $currentY,
                    'bottom' => $currentY - $height - ($styles['marginBottom'] ?? 0)
                ];
                $this->textWrap     = new Document\Page\Text\Wrap('RIGHT', $this->pageMargins['left'], $this->page->getWidth() - $this->pageMargins['right'], $box);
                $this->textWrapPage = $this->page;
            } else if ($align == 'RIGHT') {
                $box = [
                    'left' => $this->page->getWidth() - $this->pageMargins['right'] - $width - ($styles['marginLeft'] ?? 0),
                    'right' => $this->page->getWidth() - $this->pageMargins['right'],
                    'top' => $currentY,
                    'bottom' => $currentY - $height - ($styles['marginBottom'] ?? 0)
                ];
                $this->textWrap     = new Document\Page\Text\Wrap('LEFT', $this->pageMargins['left'], $this->page->getWidth() - $this->pageMargins['right'], $box);
                $this->textWrapPage = $this->page;
            }

            if ($this->textWrap !== null) {
                $newY = $currentY - (($image->getResizedHeight() !== null) ? $image->getResizedHeight() : $image->getHeight());
                if ($align == 'RIGHT') {
                    $this->page->addImage($image, ($this->page->getWidth() - $this->pageMargins['right'] - $width), $newY);
                } else {
                    $this->page->addImage($image, $currentX, $newY);
                }
                $currentY -= $styles['lineHeight'];
                $this->y += (int)round($styles['lineHeight']);
            } else {
                $currentY -= ($image->getResizedHeight() !== null) ? $image->getResizedHeight() : $image->getHeight();
                $this->y += (int)round(($image->getResizedHeight() !== null) ? $image->getResizedHeight() : $image->getHeight());
                $this->page->addImage($image, $currentX, $currentY);
                $currentY -= $styles['lineHeight'];
                $this->y += (int)round($styles['lineHeight']);
            }
        // Table node
        } else if ($child->getNodeName() == 'table') {
            $tableWidth = $this->getRightEdge() - $currentX;
            $this->pushElement($name, $child->getAttributes());
            Table\Layout::render($this, $child, $styles, $currentX, (int) $tableWidth, (float) $currentY);
            $this->popElement();

        // Form node
        } else if ($child->getNodeName() == 'form') {
            $this->pushElement($name, $child->getAttributes());
            Form\Layout::render($this, $child, $styles, $currentX, (float) $currentY);
            $this->popElement();

        // Bare form control node (no <form> ancestor)
        } else if (in_array($child->getNodeName(), ['input', 'select', 'textarea', 'button'])) {
            Form\Layout::renderBareControl($this, $child, $currentX, (float) $currentY);
        }

        $this->collapseMargin($styles['marginBottom']);
    }

    /**
     * Determine if a node has any block-level child nodes
     *
     * @param  Child $child
     * @return bool
     */
    protected function hasBlockChildren(Child $child): bool
    {
        foreach ($child->getChildNodes() as $node) {
            if (in_array($node->getNodeName(), self::BLOCK_ELEMENTS)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Whether a run of inline content is only whitespace - nothing, or text nodes with
     * nothing but whitespace in them - and so isn't a text block of its own
     *
     * @param  ?string $leadingText
     * @param  array   $inlineNodes
     * @return bool
     */
    protected function isBlankRun(?string $leadingText, array $inlineNodes): bool
    {
        if (trim((string)$leadingText) !== '') {
            return false;
        }
        foreach ($inlineNodes as $node) {
            if (($node->getNodeName() != '#text') || (trim((string)$node->getNodeValue()) !== '')) {
                return false;
            }
        }
        return true;
    }

    /**
     * Add a container's content to the document - its block children as blocks, and
     * each run of inline content between them as a text block of its own
     *
     * @param  Child $container
     * @param  array $styles
     * @return void
     */
    protected function addContainerChildren(Child $container, array $styles): void
    {
        $hasBox = $this->hasBox($styles);
        if ($hasBox) {
            $this->openBox($styles);
        } else {
            $this->collapseMargin($styles['marginTop']);
        }

        $indent             = $this->indent;
        $rightIndent        = $this->rightIndent;
        $this->indent      += $styles['marginLeft'] + $styles['paddingLeft'];
        $this->rightIndent += $styles['marginRight'] + $styles['paddingRight'];

        // An inline run is drawn in the container's text styles - its indent
        // is already applied above, and the container's own box and spacing
        // are not the run's
        $runStyles = array_merge($styles, [
            'marginLeft'      => 0,
            'paddingLeft'     => 0,
            'marginRight'     => 0,
            'paddingRight'    => 0,
            'marginTop'       => 0,
            'paddingTop'      => 0,
            'marginBottom'    => 0,
            'paddingBottom'   => 0,
            'backgroundColor' => null,
            'borderWidth'     => 0,
        ]);

        $k           = 0;
        $leadingText = $container->getNodeValue();
        $inlineNodes = [];

        foreach ($container->getChildNodes() as $node) {
            if (in_array($node->getNodeName(), self::BLOCK_ELEMENTS)) {
                if (!$this->isBlankRun($leadingText, $inlineNodes)) {
                    $this->addTextBlock($leadingText, $inlineNodes, $runStyles);
                }
                $leadingText = null;
                $inlineNodes = [];
                $this->addNodeToDocument($node, $k++, $styles);
            } else {
                $inlineNodes[] = $node;
            }
        }

        if (!$this->isBlankRun($leadingText, $inlineNodes)) {
            $this->addTextBlock($leadingText, $inlineNodes, $runStyles);
        }

        $this->indent      = $indent;
        $this->rightIndent = $rightIndent;
        if ($hasBox) {
            $this->closeBox();
        }
        $this->collapseMargin($styles['marginBottom']);
    }

    /**
     * Add the pending heading bookmark, targeting its block's top on the current page,
     * nested under the nearest earlier heading of a higher level
     *
     * @param  int $topY
     * @return void
     */
    protected function addPendingBookmark(int $topY): void
    {
        if ($this->pendingBookmark === null) {
            return;
        }

        $level    = $this->pendingBookmark['level'];
        $bookmark = new Document\Bookmark($this->pendingBookmark['title'], (int)$this->document->getCurrentPage(), $topY);

        $parent = null;
        for ($l = $level - 1; $l >= 1; $l--) {
            if (isset($this->bookmarkLevels[$l])) {
                $parent = $this->bookmarkLevels[$l];
                break;
            }
        }
        if ($parent !== null) {
            $parent->addChild($bookmark);
        } else {
            $this->document->addBookmark($bookmark);
        }

        // A heading ends every deeper heading's section
        $this->bookmarkLevels[$level] = $bookmark;
        foreach (array_keys($this->bookmarkLevels) as $l) {
            if ($l > $level) {
                unset($this->bookmarkLevels[$l]);
            }
        }

        $this->pendingBookmark = null;
    }

    /**
     * Determine if a block has a box - a background, a border, or top or bottom padding
     *
     * @param  array $styles
     * @return bool
     */
    protected function hasBox(array $styles): bool
    {
        return (!empty($styles['backgroundColor']) || !empty($styles['borderWidth']) ||
            ($styles['paddingTop'] > 0) || ($styles['paddingBottom'] > 0));
    }

    /**
     * Open a block's box, before its content
     *
     * With top padding or a border, the box starts here, below its margin, and the
     * margins inside it stay inside it. Without, its top is wherever its first content
     * lands, so the first child's margin collapses through it, as in CSS.
     *
     * @param  array $styles
     * @return void
     */
    protected function openBox(array $styles): void
    {
        // The box's edges are read from the page, so the first block makes it
        if ($this->page === null) {
            $this->getCurrentY();
        }

        $this->boxes[] = [
            'styles' => $styles,
            'left'   => $this->getBlockLeft() + $styles['marginLeft'],
            'right'  => $this->getRightEdge() - $styles['marginRight'],
            'page'   => null,
            'topY'   => null,
            'layer'  => null
        ];

        $this->collapseMargin($styles['marginTop']);

        if (($styles['paddingTop'] > 0) || !empty($styles['borderWidth'])) {
            $this->resolveBlockY(0);
            $this->y += $styles['paddingTop'];
        }
    }

    /**
     * Close the innermost box, after its content, and draw it - in one piece per
     * page it spans, as a browser splits a box when printing
     *
     * @return void
     */
    protected function closeBox(): void
    {
        $box    = array_pop($this->boxes);
        $styles = $box['styles'];

        // With bottom padding or a border, the last child's margin stays inside the box
        if (($styles['paddingBottom'] > 0) || !empty($styles['borderWidth'])) {
            $this->resolveBlockY(0);
            $this->y += $styles['paddingBottom'];
        }

        // A box whose block drew nothing has no top
        if ($box['topY'] === null) {
            return;
        }

        $bottomY   = $this->yOverride ?? ($this->page->getHeight() - $this->pageMargins['top'] - $this->y);
        $firstPage = $box['page'];
        $lastPage  = $this->document->getCurrentPage();

        for ($p = $firstPage; $p <= $lastPage; $p++) {
            $page   = $this->document->getPage($p);
            $top    = ($p == $firstPage) ? $box['topY'] : $page->getHeight() - $this->pageMargins['top'];
            $bottom = ($p == $lastPage) ? max($bottomY, $this->pageMargins['bottom']) : $this->pageMargins['bottom'];
            // Each piece goes in the page's background paths where the box started - its
            // own page's, at its start, or the start of a later page's - so it's painted
            // under everything inside it, including the boxes opened after it
            if ($top > $bottom) {
                $this->drawBox(
                    $box['left'], $top, $box['right'] - $box['left'], $top - $bottom, $styles, $page,
                    ($p == $firstPage) ? $box['layer'] : 0
                );
            }
        }
    }

    /**
     * Start every open box that has no top yet at the given position on the current page
     *
     * @param  int $y
     * @return void
     */
    protected function startOpenBoxes(int $y): void
    {
        foreach ($this->boxes as $i => $box) {
            if ($box['topY'] === null) {
                $this->boxes[$i]['topY']  = $y;
                $this->boxes[$i]['page']  = $this->document->getCurrentPage();
                $this->boxes[$i]['layer'] = count($this->page->getBackgroundPaths());
            }
        }
    }

    /**
     * Collapse a margin into the pending margin - adjacent margins don't add
     * up, the larger one wins
     *
     * @param  int $margin
     * @return void
     */
    protected function collapseMargin(int $margin): void
    {
        $this->pendingMargin = max($this->pendingMargin, $margin);
    }

    /**
     * Determine if the next block would start at the top of a page
     *
     * @return bool
     */
    protected function isAtPageTop(): bool
    {
        if ($this->page === null) {
            return true;
        }
        if ($this->yOverride !== null) {
            return ($this->yOverride >= ($this->page->getHeight() - $this->pageMargins['top']));
        }
        return ($this->y == 0);
    }

    /**
     * Determine if the next block would start beside a float, on the float's own page
     *
     * @return bool
     */
    protected function isBesideFloat(): bool
    {
        if (($this->textWrap === null) || ($this->page === null) || ($this->page !== $this->textWrapPage)) {
            return false;
        }
        $position = $this->yOverride ?? ($this->page->getHeight() - $this->pageMargins['top'] - $this->y);
        return ($position > $this->textWrap->getBox()['bottom']);
    }

    /**
     * Resolve the y-position the next block starts at - the bottom of the block
     * above it, plus the collapsed margin between them
     *
     * @param  int $marginTop
     * @return int
     */
    protected function resolveBlockY(int $marginTop): int
    {
        $this->collapseMargin($marginTop);
        $margin              = $this->pendingMargin;
        $this->pendingMargin = 0;

        // A margin is dropped at the top of a page, as when a browser prints, and
        // beside a float - the float is out of the flow, so the text starts level with it
        if (($margin > 0) && !$this->isAtPageTop() && !$this->isBesideFloat()) {
            // After a page break, the position is held in the y-override
            // (a page y), not in $this->y
            if ($this->yOverride !== null) {
                // A margin that reaches the bottom margin starts the block on a
                // new page instead, as getCurrentY() does when $this->y gets there
                if (($this->yOverride - $margin) <= $this->pageMargins['bottom']) {
                    $this->yOverride = null;
                    $this->newPage();
                } else {
                    $this->yOverride -= $margin;
                }
            } else {
                $this->y += $margin;
            }
        }

        if ($this->yOverride !== null) {
            $currentY        = $this->yOverride;
            $this->yOverride = null;
            // $this->y was left at whatever the last newPage() inside the
            // orphan loop set it to (0) - not where $currentY (the override)
            // actually is on the page. Resync it now, so the NODE AFTER this
            // one (which reads $this->y, not $currentY) advances from the
            // real position instead of an assumed-zero baseline.
            if ($this->page !== null) {
                $this->y = (int)round($this->page->getHeight() - $this->pageMargins['top'] - $currentY);
            }
        } else {
            $currentY = $this->getCurrentY();
        }

        $this->startOpenBoxes($currentY);

        return $currentY;
    }

    /**
     * Add a block of inline text to the document - a text node's own value
     * followed by its inline descendants
     *
     * @param  ?string $leadingText
     * @param  array   $inlineNodes
     * @param  array   $styles
     * @return void
     */
    protected function addTextBlock(?string $leadingText, array $inlineNodes, array $styles): void
    {
        // Whitespace-only text at the end of a block draws nothing - it isn't made a run of its own
        while (!empty($inlineNodes) && (end($inlineNodes)->getNodeName() == '#text') &&
            (trim((string)end($inlineNodes)->getNodeValue()) === '')) {
            array_pop($inlineNodes);
        }

        // Under white-space: pre, the one space kept where the source had whitespace at the
        // block's outer edges isn't the text's own - a <pre> or <textarea> keeps its text as written
        if (($styles['whiteSpace'] == 'pre') &&
            empty(array_intersect(array_column($this->elements, 'tag'), Child::PREFORMATTED))) {
            if (($leadingText !== null) && str_starts_with($leadingText, ' ')) {
                $leadingText = substr($leadingText, 1);
            }
            $last = end($inlineNodes);
            if ($last === false) {
                if (($leadingText !== null) && str_ends_with($leadingText, ' ')) {
                    $leadingText = substr($leadingText, 0, -1);
                }
            } else if (($last->getNodeName() == '#text') && str_ends_with((string)$last->getNodeValue(), ' ')) {
                $last = clone $last;
                $last->setNodeValue(substr((string)$last->getNodeValue(), 0, -1));
                $inlineNodes[array_key_last($inlineNodes)] = $last;
            }
        }

        // A line break at the very end of preformatted text doesn't start another line, as in a browser
        if ($styles['whiteSpace'] == 'pre') {
            $last = end($inlineNodes);
            if ($last === false) {
                if ($leadingText !== null) {
                    $leadingText = (string)preg_replace('/(\r\n|\r|\n)\z/', '', $leadingText);
                }
            } else {
                $inlineNodes[array_key_last($inlineNodes)] = $this->withoutFinalNewline($last) ?? $last;
            }
        }

        $hasBox = $this->hasBox($styles);
        if ($hasBox) {
            $this->openBox($styles);
        }

        // A box already applied the block's margin
        $currentY = $this->resolveBlockY($hasBox ? 0 : $styles['marginTop']);
        $currentX = $this->getBlockLeft();

        // Each line is a line-height tall, with the text centred in it: half the
        // leading above the text, half below. If the first baseline is at or past
        // the bottom margin, the block starts on a new page instead, and so does
        // any box that was to start with it
        $halfLeading = ($styles['lineHeight'] - $styles['fontSize']) / 2;
        if (($currentY - $halfLeading - $styles['fontSize']) <= $this->pageMargins['bottom']) {
            $currentY = $this->newPageWithBoxes($currentY);
        }

        $this->addPendingBookmark($currentY);
        $this->recordPendingTargets($currentY);

        // CSS box model: margin moves the box, padding moves the text inside it
        $boxX      = $this->getBlockLeft() + $styles['marginLeft'];
        $textX     = $boxX + $styles['paddingLeft'];
        $textRight = $this->getRightEdge() - $styles['marginRight'] - $styles['paddingRight'];

        // $currentY is the top of the block - the bottom of whatever came before
        // it. Its first baseline sits half the leading and its own font size below
        // that, so larger text never overlaps smaller text above it
        $firstBaselineY = $currentY - $halfLeading - $styles['fontSize'];

        // A float only wraps the text beside it - once a block starts at or below
        // the float's bottom, or on a later page, the text is full width again
        if (($this->textWrap !== null) &&
            (($this->page !== $this->textWrapPage) || ($currentY <= $this->textWrap->getBox()['bottom']))) {
            $this->textWrap     = null;
            $this->textWrapPage = null;
        }

        if ($this->textWrap !== null) {
            $box = $this->textWrap->getBox();
            // Lines stay wrapped until their text - not just their baseline -
            // clears the float's bottom
            $floatEdgeY = $box['bottom'] - $styles['fontSize'];
            if ($this->textWrap->isRight()) {
                $startX = $box['right'];
                $startY = $firstBaselineY;
                $edgeX  = $textRight;
                $edgeY  = $floatEdgeY;
            } else {
                $startX = $currentX;
                $startY = $firstBaselineY;
                $edgeX  = $box['left'] - 40;
                $edgeY  = $floatEdgeY;
            }
        } else {
            $startX = $textX;
            $startY = $firstBaselineY;
            // Text\Stream's edgeX is an absolute x position, not a width
            $edgeX  = $textRight;
            $edgeY  = $this->pageMargins['bottom'];
        }

        $this->drawPendingMarker($startY);

        $this->blockLinks       = [];
        $this->blockInlineBoxes = [];
        $textStream = new Document\Page\Text\Stream($startX, $startY, $edgeX, $edgeY);
        $textStream->setExactSpacing();
        $textStream->setCurrentStyle(
            $styles['currentFont'],
            $styles['fontSize'],
            new Color\Rgb($styles['color'][0], $styles['color'][1], $styles['color'][2]),
            $styles['textAlign']
        );
        if ((string)$leadingText !== '') {
            $this->addRunText($textStream, $leadingText, $styles);
        }

        if (!empty($inlineNodes)) {
            $this->addNestedInlineText($textStream, $inlineNodes, $styles);
        }

        $this->page->addTextStream($textStream);
        $drawn = [[$this->page, $textStream]];

        $orphanStream = clone $textStream;
        $hasOrphans   = false;
        $previousOrphanContent = null;

        while ($orphanStream->hasOrphans($this->document->getFonts())) {
            $orphanStream = $orphanStream->getOrphanStream();

            // A single line whose own height (e.g. an oversized CSS
            // line-height) or a single word wider than the page can
            // never fit no matter how many fresh pages we try - detected
            // here as two consecutive iterations producing identical
            // remaining content (getOrphanStream() trimmed nothing both
            // times). Stop retrying rather than looping forever creating
            // empty pages: the previous iteration's best-effort draw
            // already happened, matching this project's established
            // no-splitting-when-it-can't-fit approach.
            $currentOrphanContent = implode('|', array_column($orphanStream->getTextStreams(), 'string'));
            if ($currentOrphanContent === $previousOrphanContent) {
                break;
            }
            $previousOrphanContent = $currentOrphanContent;

            if ($orphanStream->getCurrentY() <= $this->pageMargins['bottom']) {
                $currentY = $this->newPage();
                $orphanStream->setCurrentY($currentY - $halfLeading - $styles['fontSize']);
            }
            // A float's box (if any) doesn't carry across a page break -
            // once we've moved to a fresh page, the continuation always
            // gets the full page width/height, matching what happens
            // when no new page was needed above. Without this reset,
            // the OLD float-derived edgeX/edgeY/startX kept constraining
            // the stream on every subsequent page too.
            $orphanStream->setStartX($textX);
            $orphanStream->setEdgeX($textRight);
            $orphanStream->setEdgeY($this->pageMargins['bottom']);
            $orphanStream->setStartY($orphanStream->getCurrentY());

            $orphanStream->setCurrentX($textX);
            $this->page->addTextStream($orphanStream);
            $drawn[] = [$this->page, $orphanStream];

            $orphanStream = clone $orphanStream;
            $hasOrphans = true;
        }

        // The block ends at the bottom of its last line: a block on one page is
        // its lines times the line height tall
        if ($hasOrphans) {
            $this->yOverride = (int)round(
                $orphanStream->getCurrentY() + $styles['fontSize'] + $halfLeading - $styles['lineHeight']
            );
        } else {
            // measureHeight() counts the first line as the first run's font size - that line is a line height instead
            $runs      = $textStream->getTextStreams();
            $firstSize = !empty($runs) ? $runs[array_key_first($runs)]['size'] : $styles['fontSize'];
            $this->yOverride = null;
            $this->y += (int)round(
                $textStream->measureHeight($this->document->getFonts()) - $firstSize + $styles['lineHeight']
            );
        }

        $this->addBlockInlineBoxes($drawn);
        $this->addBlockLinks($drawn);

        if ($hasBox) {
            $this->closeBox();
        }

        $this->collapseMargin($styles['marginBottom']);
    }

    /**
     * Resolve an internal href to the [sourceKey, id] targets it could mean, in order - '#id' in the
     * current page; for a path, a page named exactly that path, then the file at that path relative to
     * the current file - or none if it can't target anything
     *
     * @param  string $href
     * @return array
     */
    protected function resolveHref(string $href): array
    {
        $parts = explode('#', $href, 2);
        $path  = (string)preg_replace('/\?.*$/', '', $parts[0]);
        $id    = $parts[1] ?? '';

        if ($path === '') {
            return ($id !== '') ? [[$this->sourceKey, $id]] : [];
        }

        $candidates = [[$path, $id]];

        // A file is only a target from a file - a string's HTML has no folder to resolve it from
        if ($this->source !== null) {
            $file = realpath(dirname($this->source) . DIRECTORY_SEPARATOR . rawurldecode($path));
            if ($file !== false) {
                $candidates[] = [$file, $id];
            }
        }

        return $candidates;
    }

    /**
     * Record the targets waiting for content at where it landed, on the current page - the table
     * and form layouts call this just before drawing their first row or line, once its page is known
     *
     * @param  int $y
     * @return void
     */
    public function recordPendingTargets(int $y): void
    {
        $this->blockTarget = ['page' => (int)$this->document->getCurrentPage(), 'y' => $y];

        foreach ($this->pendingTargets as [$sourceKey, $id]) {
            // The first element with an id wins, as in a browser
            if (!isset($this->targets[$sourceKey][$id])) {
                $this->targets[$sourceKey][$id] = $this->blockTarget;
            }
        }
        $this->pendingTargets = [];
    }

    /**
     * Add each waiting internal link whose target has landed, jumping to the target's page with
     * its top at the top of the viewer; the rest keep waiting for later process() calls
     *
     * @return void
     */
    protected function addResolvedLinks(): void
    {
        foreach ($this->pendingLinks as $k => $link) {
            // The first of its targets that has landed
            $target = null;
            foreach ($link['candidates'] as [$sourceKey, $id]) {
                if (isset($this->targets[$sourceKey][$id])) {
                    $target = $this->targets[$sourceKey][$id];
                    break;
                }
            }
            if ($target !== null) {
                $box    = $link['box'];
                $annot  = new Document\Page\Annotation\Link($box['width'], $box['height'], 0, $target['y']);
                $annot->setPageTarget($target['page'])
                    ->setBorderWidth(0);
                $link['page']->addLink($annot, $box['x'], $box['y']);
                unset($this->pendingLinks[$k]);
            }
        }
    }

    /**
     * Build a left-aligned text stream of a node's own text and its inline children, laid out as a
     * paragraph's text is - for a table cell. Its links are kept for addBlockLinks(); without
     * $record, inline ids aren't recorded as link targets (for measuring, before it's drawn)
     *
     * @param  Child $node
     * @param  array $styles
     * @param  float $startX
     * @param  float $startY
     * @param  float $edgeX
     * @param  bool  $record
     * @return Document\Page\Text\Stream
     */
    public function createInlineStream(
        Child $node, array $styles, float $startX, float $startY, float $edgeX, bool $record
    ): Document\Page\Text\Stream
    {
        $blockTarget = $this->blockTarget;
        if (!$record) {
            $this->blockTarget = null;
        }

        $this->blockLinks       = [];
        $this->blockInlineBoxes = [];
        $textStream = new Document\Page\Text\Stream($startX, $startY, $edgeX);
        $textStream->setExactSpacing();
        $textStream->setCurrentStyle(
            $styles['currentFont'],
            $styles['fontSize'],
            new Color\Rgb($styles['color'][0], $styles['color'][1], $styles['color'][2])
        );
        // Compared as a string - empty() would drop text that is exactly '0'
        if ((string)$node->getNodeValue() !== '') {
            $this->addRunText($textStream, $node->getNodeValue(), $styles);
        }
        if ($node->hasChildNodes()) {
            $this->addNestedInlineText($textStream, $node->getChildNodes(), $styles);
        }

        $this->blockTarget = $blockTarget;

        return $textStream;
    }

    /**
     * Make the current text block's links clickable, in every stream the block was drawn in -
     * one annotation per line segment of each link's text
     *
     * @param  array $drawn  each as [Document\Page $page, Document\Page\Text\Stream $stream]
     * @return void
     */
    /**
     * Paint the boxes of the current text block's inline elements (background, border), one per line
     * piece, on the page each piece was drawn on - above the block's own box, under the text
     *
     * @param  array $drawn [[page, stream], ...] - each page and the stream drawn on it
     * @return void
     */
    public function addBlockInlineBoxes(array $drawn): void
    {
        // An element with nothing in it has no box
        foreach (array_filter($this->blockInlineBoxes) as $inline) {
            $styles = $inline['styles'];
            $border = (!empty($styles['borderWidth'])) ? $styles['borderWidth'] : 0;
            foreach ($drawn as [$page, $stream]) {
                // A box per line piece: the text's run box, grown by the vertical padding and border
                foreach ($stream->getRunBoxes($inline['keys'], $this->document->getFonts()) as $box) {
                    $top    = $box['y'] + $box['height'] + $styles['paddingTop'] + $border;
                    $height = $box['height'] + $styles['paddingTop'] + $styles['paddingBottom'] + (2 * $border);
                    $this->drawBox($box['x'], $top, $box['width'], $height, $styles, $page);
                }
            }
        }

        $this->blockInlineBoxes = [];
    }

    public function addBlockLinks(array $drawn): void
    {
        foreach ($this->blockLinks as $link) {
            // A script has nothing for a PDF viewer to run - its text stays plain
            if (stripos($link['href'], 'javascript:') === 0) {
                continue;
            }
            // A URL scheme (https:, mailto:, ...) makes a link external
            $external = (bool)preg_match('/^[a-zA-Z][a-zA-Z0-9+.\-]*:/', $link['href']);
            $targets  = ($external) ? [] : $this->resolveHref($link['href']);
            if (!$external && empty($targets)) {
                continue;
            }
            foreach ($drawn as [$page, $stream]) {
                foreach ($stream->getRunBoxes($link['keys'], $this->document->getFonts()) as $box) {
                    if ($external) {
                        $url = new Document\Page\Annotation\Url($box['width'], $box['height'], $link['href']);
                        $url->setBorderWidth(0);
                        $page->addUrl($url, $box['x'], $box['y']);
                    } else {
                        $this->pendingLinks[] = ['page' => $page, 'box' => $box, 'candidates' => $targets];
                    }
                }
            }
        }

        $this->blockLinks = [];
    }

    /**
     * Recursively walk a node's descendants, adding each one's own text to the stream
     *
     * A text node's value attaches only to its immediate parent element, which can sit
     * arbitrarily deep below the block element addNodeToDocument() is rendering (e.g.
     * <p><b><i>text</i></b></p> - the text belongs to <i>, two levels below <b>). Only
     * descending into the immediate child, as opposed to recursing all the way down,
     * would silently drop that text.
     *
     * @param  Document\Page\Text\Stream $textStream
     * @param  array                     $nodes
     * @param  array                     $parentStyles
     * @return void
     */
    protected function addNestedInlineText(Document\Page\Text\Stream $textStream, array $nodes, array $parentStyles): void
    {
        foreach ($nodes as $node) {
            $href = (($node->getNodeName() == 'a') && $node->hasAttribute('href')) ? trim((string)$node->getAttribute('href')) : '';

            // An inline id, or an <a name>, targets the text block it's in
            $id = trim((string)($node->getAttribute('id') ?? ''));
            if (($id === '') && ($node->getNodeName() == 'a')) {
                $id = trim((string)($node->getAttribute('name') ?? ''));
            }
            if (($id !== '') && ($this->blockTarget !== null) && !isset($this->targets[$this->sourceKey][$id])) {
                $this->targets[$this->sourceKey][$id] = $this->blockTarget;
            }

            $styles = $this->prepareNodeStyles($node->getNodeName(), $node->getAttributes(), $parentStyles);
            $textStream->setCurrentStyle(
                $styles['currentFont'],
                $styles['fontSize'],
                new Color\Rgb($styles['color'][0], $styles['color'][1], $styles['color'][2])
            );

            // An inline element's box, as in a browser: its margin outside, then its border and padding
            // around its text. Each is space beside the text; none of it changes the line's height
            // (A block element flattened into the line - in a table cell, say - has no inline box)
            $isText = in_array($node->getNodeName(), array_merge(['#text', 'br'], self::BLOCK_ELEMENTS), true);
            $border = (!$isText && !empty($styles['borderWidth'])) ? $styles['borderWidth'] : 0;
            if (!$isText) {
                $textStream->addSpace($styles['marginLeft']);
            }
            // A link's and a box's runs are every run added from here to the end of the element
            $boxStart = count($textStream->getTextStreams());
            if (!$isText) {
                $textStream->addSpace($styles['paddingLeft'] + $border);
            }
            // Its place among the block's boxes is taken now, so it's painted before (under) the boxes inside it
            $boxIndex = null;
            if (!$isText && (!empty($styles['backgroundColor']) || !empty($styles['borderWidth']))) {
                $boxIndex = count($this->blockInlineBoxes);
                $this->blockInlineBoxes[$boxIndex] = null;
            }

            // A <br> has no text of its own - it's a line break, and the text after it is the next node
            if ($node->getNodeName() == 'br') {
                $this->addRunText($textStream, (string)$node->getNodeValue(), $styles, true);
            } else if ((string)$node->getNodeValue() !== '') {
                $this->addRunText($textStream, $node->getNodeValue(), $styles);
            }

            if ($node->hasChildNodes()) {
                $this->pushElement($node->getNodeName(), $node->getAttributes());
                $this->addNestedInlineText($textStream, $node->getChildNodes(), $styles);
                $this->popElement();
            }

            if (!$isText) {
                $textStream->addSpace($styles['paddingRight'] + $border, false);
            }
            $boxEnd = count($textStream->getTextStreams());
            if (!$isText) {
                $textStream->addSpace($styles['marginRight'], false);
            }

            if ($boxEnd > $boxStart) {
                $keys = range($boxStart, $boxEnd - 1);
                if (($href !== '') && ($href !== '#')) {
                    $this->blockLinks[] = ['href' => $href, 'keys' => $keys];
                }
                if ($boxIndex !== null) {
                    $this->blockInlineBoxes[$boxIndex] = ['styles' => $styles, 'keys' => $keys];
                }
            }
        }
    }

    /**
     * Add a run of text to a stream, as its CSS white-space says: under 'normal', every
     * run of whitespace (newlines included) is one space; under 'pre', each newline
     * starts a new line, spaces are kept, and a tab moves to the next multiple of 4 columns
     *
     * @param  Document\Page\Text\Stream $stream
     * @param  string                    $text
     * @param  array                     $styles
     * @param  bool                      $newLine
     * @return void
     */
    protected function addRunText(Document\Page\Text\Stream $stream, string $text, array $styles, bool $newLine = false): void
    {
        $lineHeight = $styles['lineHeight'] ?? null;

        if ($styles['whiteSpace'] != 'pre') {
            $stream->addText((string)preg_replace('/[ \t\r\n\f]+/', ' ', $text), $lineHeight, $newLine);
            return;
        }

        foreach ($this->splitPreLines($text) as $i => $line) {
            $stream->addText($line, $lineHeight, (($i > 0) || $newLine), true);
        }
    }

    /**
     * A copy of a node with one line break taken off the end of its last text (nested in its last
     * child, if it has children) - or null if its text doesn't end with one. The node itself, and
     * the document it's in, are left as they are.
     *
     * @param  Child $node
     * @return ?Child
     */
    protected function withoutFinalNewline(Child $node): ?Child
    {
        $children = $node->getChildNodes();
        if (!empty($children)) {
            $lastKey = array_key_last($children);
            $last    = $this->withoutFinalNewline($children[$lastKey]);
            if ($last === null) {
                return null;
            }
            // Copies of the other children too - adding a child to the copy makes the copy its parent
            $copy = clone $node;
            $copy->removeChildren();
            foreach ($children as $key => $child) {
                $copy->addChild(($key === $lastKey) ? $last : clone $child);
            }
            return $copy;
        }

        $value = (string)$node->getNodeValue();
        if (!preg_match('/(\r\n|\r|\n)\z/', $value)) {
            return null;
        }
        $copy = clone $node;
        $copy->setNodeValue((string)preg_replace('/(\r\n|\r|\n)\z/', '', $value));
        return $copy;
    }

    /**
     * Split 'white-space: pre' text into its lines, with each tab expanded to the
     * next multiple of 4 columns
     *
     * @param  string $text
     * @return array
     */
    public function splitPreLines(string $text): array
    {
        $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $text));
        foreach ($lines as $i => $line) {
            while (($tab = strpos($line, "\t")) !== false) {
                $line = substr($line, 0, $tab) . str_repeat(' ', 4 - ($tab % 4)) . substr($line, $tab + 1);
            }
            $lines[$i] = $line;
        }
        return $lines;
    }

    /**
     * Parse a CSS color string into an RGB array, tolerating a value that Color::parse()
     * already resolves to Color\Rgb (which has no toRgb() method to convert from itself)
     *
     * @param  string $colorString
     * @throws Exception
     * @return array
     */
    protected function parseCssColorToRgbArray(string $colorString): array
    {
        try {
            $rgbColor = $this->toRgbColor(Color::parse($colorString));
        } catch (Color\Exception $exception) {
            throw new Exception("Error: The color value '" . $colorString . "' is not in a supported CSS color format.");
        }

        return $rgbColor->toArray(false);
    }

    /**
     * Normalize any Color\ColorInterface value to Color\Rgb
     *
     * ColorInterface doesn't declare toRgb() (Color\Rgb has no such method to
     * convert from itself), so every other concrete color type it might
     * resolve to is matched explicitly here.
     *
     * @param  Color\ColorInterface $color
     * @return Color\Rgb
     */
    protected function toRgbColor(Color\ColorInterface $color): Color\Rgb
    {
        return match (true) {
            $color instanceof Color\Rgb      => $color,
            $color instanceof Color\Cmyk     => $color->toRgb(),
            $color instanceof Color\Grayscale => $color->toRgb(),
            $color instanceof Color\Hex      => $color->toRgb(),
            $color instanceof Color\Hsb      => $color->toRgb(),
            $color instanceof Color\Hsl      => $color->toRgb(),
            $color instanceof Color\Hsv      => $color->toRgb(),
            $color instanceof Color\Hwb      => $color->toRgb(),
            $color instanceof Color\Lab      => $color->toRgb(),
            $color instanceof Color\Lch      => $color->toRgb(),
            $color instanceof Color\Oklab    => $color->toRgb(),
            $color instanceof Color\Oklch    => $color->toRgb(),
            default => throw new Exception('Error: That CSS color type is not supported.'),
        };
    }

    /**
     * Create default styles
     *
     * @return void
     */
    protected function createDefaultStyles(): void
    {
        $h1 = new Css\Selector('h1');
        $h1['margin-top']    = '18px';
        $h1['margin-bottom'] = '18px';
        $h1['font-size']     = '32px';
        $h1['font-weight']   = 'bold';

        $h2 = new Css\Selector('h2');
        $h2['margin-top']    = '18px';
        $h2['margin-bottom'] = '18px';
        $h2['font-size']     = '28px';
        $h2['font-weight']   = 'bold';

        $h3 = new Css\Selector('h3');
        $h3['margin-top']    = '16px';
        $h3['margin-bottom'] = '16px';
        $h3['font-size']     = '24px';
        $h3['font-weight']   = 'bold';

        $h4 = new Css\Selector('h4');
        $h4['margin-top']    = '14px';
        $h4['margin-bottom'] = '14px';
        $h4['font-size']     = '20px';
        $h4['font-weight']   = 'bold';

        $h5 = new Css\Selector('h5');
        $h5['margin-top']    = '12px';
        $h5['margin-bottom'] = '12px';
        $h5['font-size']     = '16px';
        $h5['font-weight']   = 'bold';

        $h6 = new Css\Selector('h6');
        $h6['margin-top']    = '10px';
        $h6['margin-bottom'] = '10px';
        $h6['font-size']     = '14px';
        $h6['font-weight']   = 'bold';

        $p = new Css\Selector('p');
        $p['margin-top']    = '24px';
        $p['margin-bottom'] = '24px';
        $p['font-size']     = '12px';

        $a = new Css\Selector('a');
        $a['color'] = new Color\Rgb(0, 0, 255);

        $strong = new Css\Selector('strong');
        $strong['font-weight'] = 'bold';

        $em = new Css\Selector('em');
        $em['font-style'] = 'italic';

        $b = new Css\Selector('b');
        $b['font-weight'] = 'bold';

        $i = new Css\Selector('i');
        $i['font-style'] = 'italic';

        $th = new Css\Selector('th');
        $th['font-weight'] = 'bold';

        $ul = new Css\Selector('ul');
        $ul['padding-left']  = '30px';
        $ul['margin-top']    = '12px';
        $ul['margin-bottom'] = '12px';

        $ol = new Css\Selector('ol');
        $ol['padding-left']  = '30px';
        $ol['margin-top']    = '12px';
        $ol['margin-bottom'] = '12px';

        $pre = new Css\Selector('pre');
        $pre['font-family']   = 'Courier';
        $pre['font-size']     = '10px';
        $pre['line-height']   = '13px';
        $pre['margin-top']    = '12px';
        $pre['margin-bottom'] = '12px';
        $pre['white-space']   = 'pre';

        $code = new Css\Selector('code');
        $code['font-family'] = 'Courier';

        // A browser's 40px blockquote indent, in points, as for lists
        $blockquote = new Css\Selector('blockquote');
        $blockquote['margin-left']   = '30px';
        $blockquote['margin-right']  = '30px';
        $blockquote['margin-top']    = '12px';
        $blockquote['margin-bottom'] = '12px';

        $this->css = new Css\Css();
        $this->css->addSelectors([$h1, $h2, $h3, $h4, $h5, $h6, $p, $a, $strong, $em, $b, $i, $th, $ul, $ol, $pre, $code, $blockquote]);

        if (!($this->document->hasFont('Arial'))) {
            $this->document->addFont(new Document\Font('Arial'));
        }
        if (!($this->document->hasFont('Arial,Bold'))) {
            $this->document->addFont(new Document\Font('Arial,Bold'));
        }
        if (!($this->document->hasFont('Arial,Italic'))) {
            $this->document->addFont(new Document\Font('Arial,Italic'));
        }
        if (!($this->document->hasFont('Arial,BoldItalic'))) {
            $this->document->addFont(new Document\Font('Arial,BoldItalic'));
        }
        if (!($this->document->hasFont('TimesNewRoman'))) {
            $this->document->addFont(new Document\Font('TimesNewRoman'));
        }
        if (!($this->document->hasFont('TimesNewRoman,Bold'))) {
            $this->document->addFont(new Document\Font('TimesNewRoman,Bold'));
        }
        if (!($this->document->hasFont('TimesNewRoman,Italic'))) {
            $this->document->addFont(new Document\Font('TimesNewRoman,Italic'));
        }
        if (!($this->document->hasFont('TimesNewRoman,BoldItalic'))) {
            $this->document->addFont(new Document\Font('TimesNewRoman,BoldItalic'));
        }
    }

    /**
     * Prepare node styles
     *
     * @param  string $name
     * @param  array  $attribs
     * @param  array  $currentStyles
     * @throws Exception
     * @return array
     */
    public function prepareNodeStyles(string $name, array $attribs = [], array $currentStyles = []): array
    {
        $styles = [
            'currentFont'   => null,
            'fontFamily'    => $currentStyles['fontFamily'] ?? $this->defaultStyles['font-family'],
            'fontSize'      => $currentStyles['fontSize'] ?? $this->defaultStyles['font-size'],
            'fontWeight'    => $currentStyles['fontWeight'] ?? FontFace::weight($this->defaultStyles['font-weight']),
            'fontStyle'     => $currentStyles['fontStyle'] ?? 'normal',
            'float'         => null,
            'width'         => null,
            'height'        => null,
            'maxWidth'      => null,
            'color'         => $currentStyles['color'] ?? $this->defaultStyles['color'],
            // A factor (unitless or 'normal') is inherited as the factor, any other line height as points
            'lineHeight'       => $currentStyles['lineHeight'] ?? null,
            'lineHeightFactor' => isset($currentStyles['lineHeight']) ? ($currentStyles['lineHeightFactor'] ?? null) : null,
            'lineHeightEm'     => null,
            'marginTop'     => 0,
            'paddingTop'    => 0,
            'marginRight'   => 0,
            'paddingRight'  => 0,
            'marginBottom'  => 0,
            'paddingBottom' => 0,
            'marginLeft'      => 0,
            'paddingLeft'     => 0,
            'textAlign'       => null,
            'borderWidth'     => 0,
            'borderColor'     => [0, 0, 0],
            'backgroundColor' => null,
            'listStyleType'   => $currentStyles['listStyleType'] ?? null,
            'whiteSpace'      => $currentStyles['whiteSpace'] ?? 'normal'
        ];
        if ($styles['lineHeight'] === null) {
            $default = $this->parseLineHeight((string)$this->defaultStyles['line-height']) ?? ['points' => null, 'factor' => 1.2, 'em' => null];
            $styles['lineHeight']       = $default['points'];
            $styles['lineHeightFactor'] = $default['factor'];
            $styles['lineHeightEm']     = $default['em'];
        }

        // bolder and lighter are relative to the parent's weight, not to a heading's or an earlier rule's
        $inheritedWeight = $styles['fontWeight'];

        if (in_array($name, ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'])) {
            switch ($name) {
                case 'h1':
                    $styles['fontSize']   = round($styles['fontSize'] * 2.67); // 32
                    $styles['fontWeight'] = 700;
                    break;
                case 'h2':
                    $styles['fontSize']   = round($styles['fontSize'] * 2.33);  // 28
                    $styles['fontWeight'] = 700;
                    break;
                case 'h3':
                    $styles['fontSize']   = $styles['fontSize'] * 2;  // 24
                    $styles['fontWeight'] = 700;
                    break;
                case 'h4':
                    $styles['fontSize']   = round($styles['fontSize'] * 1.67); // 20
                    $styles['fontWeight'] = 700;
                    break;
                case 'h5':
                    $styles['fontSize']   = round($styles['fontSize'] * 1.33);  // 16
                    $styles['fontWeight'] = 700;
                    break;
                case 'h6':
                    $styles['fontWeight'] = 700;
                    break;
            }
        }

        // Every selector that matches the element, given the elements it's nested in,
        // applied in cascade order - lowest specificity first, so the last value wins
        $elements = array_merge([$this->createElement($name, $attribs)], $this->elements);
        foreach ($this->css->getMatchingSelectors($elements) as $selector) {
            $styles = $this->applySelectorProperties($styles, $selector, $inheritedWeight);
        }

        // Inline style="..." takes precedence over tag/#id/.class selectors,
        // matching normal CSS cascade/specificity - applied last so it wins.
        if (!empty($attribs['style'])) {
            $inlineSelector = Css\Css::parseString('.__inline__{' . $attribs['style'] . '}')->getSelector('.__inline__');
            if ($inlineSelector !== null) {
                $styles = $this->applySelectorProperties($styles, $inlineSelector, $inheritedWeight);
            }
        }

        if (str_contains($styles['fontFamily'], ',')) {
            $fonts = explode(',', $styles['fontFamily']);
            foreach ($fonts as $font) {
                $font = trim($font);
                // A generic family always resolves, to its standard font - unless a font
                // earlier in the list already matched
                if (isset(self::GENERIC_FONTS[strtolower($font)])) {
                    $styles['currentFont'] ??= self::GENERIC_FONTS[strtolower($font)];
                    break;
                } else if ($this->document->hasFont($font)) {
                    $styles['currentFont'] = $font;
                    break;
                } else if ($this->document->hasFont(str_replace(' ', '-', $font))) {
                    $styles['currentFont'] = str_replace(' ', '-', $font);
                } else if ($this->document->hasFont(str_replace(' ', ',', $font))) {
                    $styles['currentFont'] = str_replace(' ', ',', $font);
                } else if ($this->document->hasFont(str_replace(' ', '', $font))) {
                    $styles['currentFont'] = str_replace(' ', '', $font);
                }
            }
        } else {
            $styles['currentFont'] = $styles['fontFamily'];
        }

        if ($styles['currentFont'] === null) {
            throw new Exception('Error: No available font has been detected.');
        } else if (isset(self::GENERIC_FONTS[strtolower($styles['currentFont'])])) {
            $styles['currentFont'] = self::GENERIC_FONTS[strtolower($styles['currentFont'])];
        }

        if (!($this->document->hasFont($styles['currentFont']))) {
            $standardFonts = Document\Font::standardFonts();
            if (in_array($styles['currentFont'], $standardFonts)) {
                $this->document->addFont(new Document\Font($styles['currentFont']));
            } else if (in_array(str_replace(' ', '-', $styles['currentFont']), $standardFonts)) {
                $styles['currentFont'] = str_replace(' ', '-', $styles['currentFont']);
                $this->document->addFont(new Document\Font($styles['currentFont']));
            } else if (in_array(str_replace(' ', ',', $styles['currentFont']), $standardFonts)) {
                $styles['currentFont'] = str_replace(' ', ',', $styles['currentFont']);
                $this->document->addFont(new Document\Font($styles['currentFont']));
            } else if (in_array(str_replace(' ', '', $styles['currentFont']), $standardFonts)) {
                $styles['currentFont'] = str_replace(' ', '', $styles['currentFont']);
                $this->document->addFont(new Document\Font($styles['currentFont']));
            } else {
                throw new Exception('Error: The current font has not been added to the document.');
            }
        }

        // A line height relative to the font size is worked out from the element's own, final, font size
        if ($styles['lineHeightFactor'] !== null) {
            $styles['lineHeight'] = $styles['lineHeightFactor'] * $styles['fontSize'];
        } else if ($styles['lineHeightEm'] !== null) {
            $styles['lineHeight']   = $styles['lineHeightEm'] * $styles['fontSize'];
            $styles['lineHeightEm'] = null;
        }

        // The face of the font's family for the weight and style
        $styles['currentFont'] = FontFace::resolve(
            $this->document, $styles['currentFont'], $styles['fontWeight'], ($styles['fontStyle'] == 'italic')
        );

        return $styles;
    }

    /**
     * Apply a CSS selector's properties onto a styles array
     *
     * Shared by the tag/#id/.class selector matches and by an inline
     * style="..." attribute (parsed into a one-off Selector) in
     * prepareNodeStyles(), so all four sources read the same property set.
     *
     * @param  array         $styles
     * @param  Css\Selector  $selector
     * @param  ?int          $inheritedWeight  the parent's weight, for bolder/lighter
     * @return array
     */
    protected function applySelectorProperties(array $styles, Css\Selector $selector, ?int $inheritedWeight = null): array
    {
        if ($selector->hasProperty('font-family')) {
            $styles['fontFamily'] = str_replace('"', '', $selector['font-family']);
        }
        if ($selector->hasProperty('font-size')) {
            $styles['fontSize'] = (int)$selector['font-size'];
        }
        if ($selector->hasProperty('font-weight')) {
            $styles['fontWeight'] = FontFace::weight((string)$selector['font-weight'], $inheritedWeight ?? $styles['fontWeight']);
        }
        if ($selector->hasProperty('font-style')) {
            $fontStyle = strtolower(trim((string)$selector['font-style']));
            if (in_array($fontStyle, ['italic', 'oblique'])) {
                $styles['fontStyle'] = 'italic';
            } else if ($fontStyle == 'normal') {
                $styles['fontStyle'] = 'normal';
            }
        }
        if ($selector->hasProperty('color')) {
            $styles['color'] = $selector['color'];
            if (is_string($styles['color'])) {
                $styles['color'] = $this->parseCssColorToRgbArray($styles['color']);
            }
        }
        if ($selector->hasProperty('white-space')) {
            // Only 'pre' keeps whitespace - any other value is treated as 'normal'
            $styles['whiteSpace'] = (strtolower(trim((string)$selector['white-space'])) == 'pre') ? 'pre' : 'normal';
        }
        if ($selector->hasProperty('list-style-type')) {
            $styles['listStyleType'] = strtolower(trim($selector['list-style-type']));
        }
        if ($selector->hasProperty('float')) {
            $styles['float'] = $selector['float'];
        }
        if ($selector->hasProperty('width')) {
            $styles['width'] = $selector['width'];
        }
        if ($selector->hasProperty('height')) {
            $styles['height'] = $selector['height'];
        }
        if ($selector->hasProperty('max-width')) {
            $styles['maxWidth'] = $selector['max-width'];
        }
        if ($selector->hasProperty('line-height')) {
            $lineHeight = $this->parseLineHeight((string)$selector['line-height']);
            if ($lineHeight !== null) {
                $styles['lineHeight']       = $lineHeight['points'] ?? $styles['lineHeight'];
                $styles['lineHeightFactor'] = $lineHeight['factor'];
                $styles['lineHeightEm']     = $lineHeight['em'];
            }
        }
        // isset() rather than > 0, so an explicit 0 overrides a default margin -
        // pop-css's isset() also resolves the margin shorthand
        if (isset($selector['margin-top'])) {
            $styles['marginTop'] = (int)$selector['margin-top'];
        }
        if ((int)$selector['padding-top'] > 0) {
            $styles['paddingTop'] = (int)$selector['padding-top'];
        }
        if ((int)$selector['margin-right'] > 0) {
            $styles['marginRight'] = (int)$selector['margin-right'];
        }
        if ((int)$selector['padding-right'] > 0) {
            $styles['paddingRight'] = (int)$selector['padding-right'];
        }
        if (isset($selector['margin-bottom'])) {
            $styles['marginBottom'] = (int)$selector['margin-bottom'];
        }
        if ((int)$selector['padding-bottom'] > 0) {
            $styles['paddingBottom'] = (int)$selector['padding-bottom'];
        }
        if ((int)$selector['margin-left'] > 0) {
            $styles['marginLeft'] = (int)$selector['margin-left'];
        }
        if ((int)$selector['padding-left'] > 0) {
            $styles['paddingLeft'] = (int)$selector['padding-left'];
        }
        if ($selector->hasProperty('text-align')) {
            $styles['textAlign'] = $selector['text-align'];
        }
        if ($selector->hasProperty('border-width')) {
            $styles['borderWidth'] = (int)$selector['border-width'];
        }
        if ($selector->hasProperty('border-color')) {
            $borderColor = $selector['border-color'];
            if (is_string($borderColor)) {
                $borderColor = $this->parseCssColorToRgbArray($borderColor);
            }
            $styles['borderColor'] = $borderColor;
        }
        if ($selector->hasProperty('background-color')) {
            $bgColor = $selector['background-color'];
            if (is_string($bgColor)) {
                $bgColor = $this->parseCssColorToRgbArray($bgColor);
            }
            $styles['backgroundColor'] = $bgColor;
        }

        return $styles;
    }

    /**
     * Get current X-position
     *
     * @return int
     */
    protected function getCurrentX(): int
    {
        if ($this->x < $this->pageMargins['left']) {
            $this->x = $this->pageMargins['left'];
        }
        return $this->x;
    }

    /**
     * Set the marker the next block drawn places on its first baseline - null clears it
     *
     * @param  ?array $marker
     * @return Parser
     */
    public function setPendingMarker(?array $marker): Parser
    {
        $this->pendingMarker = $marker;
        return $this;
    }

    /**
     * Get the pending list item marker
     *
     * @return ?array
     */
    public function getPendingMarker(): ?array
    {
        return $this->pendingMarker;
    }

    /**
     * Draw the pending list item marker, if there is one, and clear it
     *
     * Tables and forms call this as they draw their first row or control, after
     * they have decided which page it goes on
     *
     * @param  float $baselineY
     * @return void
     */
    public function drawPendingMarker(float $baselineY): void
    {
        if ($this->pendingMarker !== null) {
            List\Layout::drawMarker($this->page, $this->pendingMarker, $baselineY);
            $this->pendingMarker = null;
        }
    }

    /**
     * Push an element the next nodes are nested in, for selector matching
     *
     * @param  string $name
     * @param  array  $attribs
     * @return void
     */
    public function pushElement(string $name, array $attribs): void
    {
        array_unshift($this->elements, $this->createElement($name, $attribs));
    }

    /**
     * Pop the nearest element pushed with pushElement()
     *
     * @return void
     */
    public function popElement(): void
    {
        array_shift($this->elements);
    }

    /**
     * Create an element as pop-css's Matcher reads it
     *
     * @param  string $name
     * @param  array  $attribs
     * @return array
     */
    protected function createElement(string $name, array $attribs): array
    {
        return [
            'tag'     => $name,
            'id'      => $attribs['id'] ?? null,
            'classes' => preg_split('/\s+/', trim((string)($attribs['class'] ?? '')), -1, PREG_SPLIT_NO_EMPTY)
        ];
    }

    /**
     * Get the left edge of the current block's margin box - an absolute x position
     *
     * @return int
     */
    public function getBlockLeft(): int
    {
        return $this->getCurrentX() + $this->indent;
    }

    /**
     * Get the right edge of the text area - an absolute x position
     *
     * @return int
     */
    protected function getRightEdge(): int
    {
        return (int)($this->page->getWidth() - $this->pageMargins['right'] - $this->rightIndent);
    }

    /**
     * Get current Y-position
     *
     * @param  int $marginBottom
     * @return int
     */
    public function getCurrentY($marginBottom = 0): int
    {
        if (!($this->document->hasPages())) {
            $this->page = (is_array($this->pageSize)) ?
                new Document\Page($this->pageSize['width'], $this->pageSize['height']) : new Document\Page($this->pageSize);
            $this->document->addPage($this->page);
        } else {
            $this->page = $this->document->getPage($this->document->getCurrentPage());
        }

        $currentY = $this->page->getHeight() - $this->pageMargins['top'] - $this->y - $marginBottom;

        if ($currentY <= $this->pageMargins['bottom']) {
            $this->page = (is_array($this->pageSize)) ?
                new Document\Page($this->pageSize['width'], $this->pageSize['height']) : new Document\Page($this->pageSize);
            $this->document->addPage($this->page);
            $currentY = $this->resetY();
        }

        return $currentY;
    }

    /**
     * Reset Y-position
     *
     * @return int
     */
    protected function resetY(): int
    {
        // resetY()'s only call site is inside getCurrentY(), reached after
        // getCurrentY() has already created or fetched a page - the document
        // always has pages by the time resetY() runs.
        $this->page = $this->document->getPage($this->document->getCurrentPage());

        $this->y  = 0;

        return $this->page->getHeight() - $this->pageMargins['top'];
    }

    /**
     * Create new page
     *
     * @return int
     */
    public function newPage(): int
    {
        $this->page = (is_array($this->pageSize)) ?
            new Document\Page($this->pageSize['width'], $this->pageSize['height']) : new Document\Page($this->pageSize);
        $this->document->addPage($this->page);
        // A new page starts at its top - a position held over from the page before
        // (a table's bottom, say) doesn't carry onto it
        $this->y         = 0;
        $this->yOverride = null;
        return $this->page->getHeight() - $this->pageMargins['top'] - $this->y;
    }

    /**
     * Move content that starts at $topY to a new page, with any box that was to start with it -
     * returns the new page's top
     *
     * @param  int $topY
     * @return int
     */
    protected function newPageWithBoxes(int $topY): int
    {
        $page     = $this->document->getCurrentPage();
        $currentY = $this->newPage();
        foreach ($this->boxes as $i => $box) {
            if (($box['page'] === $page) && ($box['topY'] === $topY)) {
                $this->boxes[$i]['topY']  = $currentY;
                $this->boxes[$i]['page']  = $this->document->getCurrentPage();
                $this->boxes[$i]['layer'] = 0;
            }
        }
        return $currentY;
    }

    /**
     * Get string lines
     *
     * @param  string        $string
     * @param  int           $fontSize
     * @param  int           $wrapLength
     * @param  Document\Font $fontObject
     * @return array
     */
    public function getStringLines(string $string, int $fontSize, int $wrapLength, Document\Font $fontObject): array
    {
        $strings   = [];
        $curString = '';
        $words     = explode(' ', $string);

        foreach ($words as $word) {
            $newString = ($curString != '') ? $curString . ' ' . $word : $word;
            if ($fontObject->getStringWidth($newString, $fontSize) <= $wrapLength) {
                $curString = $newString;
            } else {
                $strings[] = $curString;
                $curString = $word;
            }
        }
        if ($curString !== '') {
            $strings[] = $curString;
        }

        return $strings;
    }

}
