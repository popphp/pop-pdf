pop-pdf
=======

[![Build Status](https://github.com/popphp/pop-pdf/workflows/phpunit/badge.svg)](https://github.com/popphp/pop-pdf/actions)
[![Coverage Status](https://cc.popphp.org/coverage.php?comp=pop-pdf)](https://cc.popphp.org/pop-pdf/)

[![Join the chat at https://discord.gg/TZjgT74U7E](https://media.popphp.org/img/discord.svg)](https://discord.gg/TZjgT74U7E)

* [Overview](#overview)
* [Install](#install)
* [Quickstart](#quickstart)
* [PDF](#pdf)
    - [Write to File](#write-to-file)
    - [Output to HTTP](#output-to-http)
    - [Import from File](#import-from-file)
    - [Import from Raw Data](#import-from-raw-data)
    - [Import from Images](#import-from-images)
    - [Extract as Images](#extract-as-images)
    - [Merge](#merge)
    - [Extract Text](#extract-text)
    - [Image-Only Detection](#image-only-detection)
* [Documents](#documents)
    - [Compression](#compression)
    - [Page Origin](#page-origin)
    - [Encryption & Password Protection](#encryption--password-protection)
    - [Reading Encrypted PDFs](#reading-encrypted-pdfs)
* [Pages](#pages)
* [Fonts](#fonts)
    - [Standard](#standard)
    - [Embedded](#embedded)
* [Text](#text)
    - [Alignment](#alignment)
    - [String Width](#string-width)
* [Styles](#styles)
* [Images](#images)
    - [Image Size](#image-size)
* [Paths](#paths)
    - [Composed Paths](#composed-paths)
* [Annotations](#annotations)
    - [URLs](#urls)
    - [Internal](#internal)
* [Bookmarks](#bookmarks)
* [Forms](#forms)
* [HTML](#html)

Overview
--------
Pop PDF is a robust PDF processing component that's simple to use. With it, you can create
PDF documents from scratch, or import existing ones and add to or modify them. It supports
embedding images, fonts and URLs, as well as a set of drawing, effect and type features.

`pop-pdf` is a component of the [Pop PHP Framework](https://www.popphp.org/).

[Top](#pop-pdf)

Install
-------

Install `pop-pdf` using Composer.

    composer require popphp/pop-pdf

Or, require it in your composer.json file

    "require": {
        "popphp/pop-pdf" : "^6.2.0"
    }

[Top](#pop-pdf)

Quickstart
----------

### Create a simple PDF

Create a simple 1-page PDF document with the text "Hello World" on the page.
The page size will be letter. The text string will be positioned (50, 50)
from the top left and use the standard Arial font.

```php
use Pop\Pdf\Pdf;
use Pop\Pdf\Document;
use Pop\Pdf\Document\Font;
use Pop\Pdf\Document\Page;
use Pop\Pdf\Document\Page\Text;

$document = new Document();
$document->addFont(Font::ARIAL);

$page = $document->createPage(Page::LETTER);
$page->addText(new Text('Hello World', 12), Font::ARIAL, 50, 742);

Pdf::writeToFile($document, 'my-document.pdf');
```

### Embed an image

Using the same example from above, let's add an image to it:

```php
use Pop\Pdf\Pdf;
use Pop\Pdf\Document;
use Pop\Pdf\Document\Font;
use Pop\Pdf\Document\Page;
use Pop\Pdf\Document\Page\Text;
use Pop\Pdf\Document\Page\Image;

$document = new Document();
$document->addFont(Font::ARIAL);

$page = $document->createPage(Page::LETTER);
$page->addText(new Text('Look at this image:', 12), Font::ARIAL, 50, 742);
$page->addImage(Image::createImageFromFile('my-image.jpg'), 50, 380);

Pdf::writeToFile($document, 'my-document.pdf');
```

[Top](#pop-pdf)

PDF
---

The PDF format specification is a vast and comprehensive format that has been around for a
long time. It is comprised of other various media specifications such as fonts and images.
The `pop-pdf` attempts to present all of these various components in an intuitive, object-oriented
way so that a developer can assemble, build and compile valid PDF documents programmatically.

The main `Pop\Pdf\Pdf` class serves as a simple processing class with a set of static methods
to route the various object components to the right place to be processed.

- `writeToFile($document, $filename = 'pop.pdf'): void`
- `outputToHttp($document, $filename = 'pop.pdf', $forceDownload = false, $headers = []): void`
- `importFromFile($file, $pages = null, $password = null): AbstractDocument`
- `importRawData($data, $pages = null, $password = null): AbstractDocument`
- `importFromImages($images, $quality = 70): AbstractDocument`
- `extractAsImages($file, $location, $format = 'jpg', $resolution = 300, $filenameFormat = '%1$s-%2$02d', $pages = null, $pageLimit = null): array`
- `merge($files, $document = new Document(), $passwords = []): AbstractDocument`
- `mergeRawData($data, $document = new Document(), $passwords = []): AbstractDocument`
- `extractTextFromFile($file, $pages = null, $pageLimit = null, $password = null): string`
- `extractTextFromData($data, $pages = null, $pageLimit = null, $password = null): string`
- `isImageOnlyDocument($file, $pages = null, $pageLimit = null, $password = null): bool`
- `isImageOnlyData($data, $pages = null, $pageLimit = null, $password = null): bool`
- `getImageOnlyPages($file, $pages = null, $pageLimit = null, $password = null): array`
- `getImageOnlyPagesFromData($data, $pages = null, $pageLimit = null, $password = null): array`

### Write to File

Once a PDF document has been assembled, you can pass it to the `writeToFile()` method to
compile the PDF and save it to a file on disk:

```php
use Pop\Pdf\Pdf;

// Pass a valid document object and a path/filename
Pdf::writeToFile($document, 'path/to/my-document.pdf');
```

### Output to HTTP

Alternatively, you can push the PDF document out to an HTTP client. Giving it a filename
sets the `Content-Disposition` filename value. Setting `$forceDownload` to true sets
the `Content-Disposition` value to "attachment" to force a download (vs display inline.)
A fourth `$headers` parameter is available to output any additional HTTP headers. 

```php
use Pop\Pdf\Pdf;

// Pass a valid document object and a path/filename
Pdf::outputToHttp($document, 'my-document.pdf', true);
```

### Import from File

You can take an existing PDF and import it to add new content to it. It will translate
the PDF document's content into the appropriate objects such as pages, fonts, images
and text. From there, you can add more content to the PDF document object and save it.

```php
use Pop\Pdf\Pdf;

$doc = Pdf::importFromFile('path/to/document.pdf');
```

You can also choose which pages of a PDF document to import:

```php
use Pop\Pdf\Pdf;

// Import pages 2, 4 and 6 from the PDF document
$doc = Pdf::importFromFile('path/to/document.pdf', [2, 4, 6]);
```

### Import from Raw Data

If you have a stream of raw data from a PDF file, you can import that as well.
This method supports optional page selection as well

```php
use Pop\Pdf\Pdf;

$doc = Pdf::importRawData($rawData, [2, 4, 6]);
```

### Import from Images

If you have an array of images, you can convert them into a PDF document object
where each image becomes a page in the PDF document.

```php
use Pop\Pdf\Pdf;

$doc = Pdf::importFromImages($arrayOfImages);
```

### Extract as Images

The opposite of importing from images: `extractAsImages()` rasterizes the pages of an existing PDF
into standalone image files, one per page, via [Imagick](https://www.php.net/manual/en/book.imagick.php).
It requires the `ext-imagick` PHP extension (listed as a suggested dependency, not a hard requirement,
since it isn't installed everywhere) and works regardless of whether a page is text, vector graphics,
a scanned image, or any mix — Imagick's PDF delegate rasterizes the page's full content directly.

```php
use Pop\Pdf\Pdf;

// Writes one image per page into 'path/to/output/', e.g. document-01.jpg, document-02.jpg, etc.
$images = Pdf::extractAsImages('path/to/document.pdf', 'path/to/output/');

// $images is keyed by 1-based page number:
// [1 => 'path/to/output/document-01.jpg', 2 => 'path/to/output/document-02.jpg', ...]
```

`$format` (`jpg`, `jpeg`, `png`, `webp`, `tiff` or `tif`) and `$resolution` (output DPI, defaulting to 300 - a
good baseline for OCR) can be customized, and the same `$pages`/`$pageLimit` filters as the text-extraction
methods below are supported:

```php
use Pop\Pdf\Pdf;

// Extract pages 1 and 3 only, as PNGs
$images = Pdf::extractAsImages('path/to/document.pdf', 'path/to/output/', 'png', 300, pages: [1, 3]);
```

`$filenameFormat` is a `sprintf()` format string given the source file's basename and the 1-indexed page
number, letting you control the output filenames without the basename or with different separators/padding:

```php
// 'page-01.jpg', 'page-02.jpg', ...
$images = Pdf::extractAsImages('path/to/document.pdf', 'path/to/output/', filenameFormat: 'page-%2$02d');

// 'page_1.jpg', 'page_2.jpg', ... (no zero-padding)
$images = Pdf::extractAsImages('path/to/document.pdf', 'path/to/output/', filenameFormat: 'page_%2$d');
```

JPEG and WebP output (both lossy by default) are written at a fixed high compression quality (90) to avoid
artifacts that hurt OCR accuracy; PNG and TIFF are already lossless and unaffected.

Each requested page is rasterized and written to disk individually, so memory use stays flat
regardless of how many pages the source PDF has.

### Merge

You can merge multiple, separate PDF files into a single document object. Each source file's pages
are appended in order:

```php
use Pop\Pdf\Pdf;

$doc = Pdf::merge(['path/to/one.pdf', 'path/to/two.pdf', 'path/to/three.pdf']);

Pdf::writeToFile($doc, 'merged.pdf');
```

You can also merge from an array of raw PDF data streams instead of file paths:

```php
use Pop\Pdf\Pdf;

$doc = Pdf::mergeRawData([$pdfStream1, $pdfStream2]);
```

If you already have a `Document` object you've started building - with its own fonts, metadata or
pages already added - pass it as the second argument, and the merged files' pages are added into it
instead of a new document being created:

```php
use Pop\Pdf\Pdf;
use Pop\Pdf\Document;
use Pop\Pdf\Document\Font;

$document = new Document();
$document->addFont(Font::ARIAL);

$doc = Pdf::merge(['path/to/one.pdf', 'path/to/two.pdf'], $document);
// $doc is the same $document instance, with the merged pages appended
```

If the `Document` you pass in already has pages of its own, they're placed *before* the merged
files' pages in the resulting document, regardless of the order in which they were added.

### Extract Text

If you just want to extract the text from a PDF that contains text (not a PDF comprised of images with text in them),
you can do so like this:

```php
use Pop\Pdf\Pdf;

$text = Pdf::extractTextFromFile('path/to/document.pdf');
```

```php
use Pop\Pdf\Pdf;

$text = Pdf::extractTextFromData($pdfStream);
```

Text extraction is entirely native to `pop-pdf` — including PDFs that use embedded fonts, not just
the 14 standard PDF fonts — so no third-party PDF-parsing library is required.

Both methods also accept an optional `$pages` parameter (an int or array of 1-based page numbers) to
extract text from only certain pages, and an optional `$pageLimit` to cap how many pages are walked —
useful to bound processing time/memory on very large documents:

```php
use Pop\Pdf\Pdf;

// Extract text from pages 1, 2 and 3 only
$text = Pdf::extractTextFromFile('path/to/document.pdf', [1, 2, 3]);

// Extract text, but never walk past the first 50 pages
$text = Pdf::extractTextFromFile('path/to/document.pdf', null, 50);
```

[Top](#pop-pdf)

### Image-Only Detection

You can determine whether a PDF's pages are nothing but a single scanned/drawn image with no
extractable text — useful for routing a document to OCR before attempting text extraction on it.

```php
use Pop\Pdf\Pdf;

if (Pdf::isImageOnlyDocument('path/to/document.pdf')) {
    // every page is just a single full-page image - send it to OCR
}
```

`isImageOnlyData()` performs the same check against a raw PDF data stream instead of a file:

```php
use Pop\Pdf\Pdf;

$isImageOnly = Pdf::isImageOnlyData($pdfStream);
```

Both accept the same optional `$pages` and `$pageLimit` parameters as the text-extraction methods above.

If you need a per-page breakdown rather than a single whole-document answer, use `getImageOnlyPages()`
(or `getImageOnlyPagesFromData()` for raw data). Each returns an array keyed by 0-based page index, with
a boolean value indicating whether that specific page is image-only:

```php
use Pop\Pdf\Pdf;

$pages = Pdf::getImageOnlyPages('path/to/document.pdf');
// [0 => true, 1 => false, 2 => true]
```

[Top](#pop-pdf)

Documents
---------

The document object serves as the main collection object of all of the components that go into
building and compiling a PDF document. This includes pages, fonts and forms.

### Compression

A PDF document can be compressed if needed to attempt to reduce file size.

```php
use Pop\Pdf\Document;

$document = new Document();
$document->setCompression(true);
```

### Page Origin

A potentially confusing aspect of PDF documents is that the default page origin is the bottom left.
This means that all coordinates and any math based on the coordinates has to be calculated from the
bottom left.

If you'd prefer to calculate the origin from a different place, you can set that with the `setOrigin()`
method on the document object. This will automatically translate your preferred origin to the native
PDF origin.

Options for setting the origin of the document are:

* `ORIGIN_TOP_LEFT`
* `ORIGIN_TOP_RIGHT`
* `ORIGIN_BOTTOM_LEFT`
* `ORIGIN_BOTTOM_RIGHT`
* `ORIGIN_CENTER`

```php
use Pop\Pdf\Document;

$document = new Document();
$document->setOrigin(Document::ORIGIN_TOP_LEFT);
```

[Top](#pop-pdf)

### Encryption & Password Protection

A document can be password-protected and encrypted with `Document\Security`, using either
AES-128 or AES-256 (the default). Setting a `Document\Permissions` object on the security
object restricts what a PDF reader/viewer will allow once the document is opened with the
user password - printing, copying, form filling, and so on - each defaulting to allowed
unless turned off.

```php
use Pop\Pdf\Document\Security;
use Pop\Pdf\Document\Permissions;

$security = new Security('open-me', 'admin123');
$security->setPermissions((new Permissions())->allowPrinting(false)->allowCopying(false));

$document->setSecurity($security);
Pdf::writeToFile($document, 'protected.pdf');
```

The first constructor argument is the user (open) password, required to open the document at
all; the second is the owner password, which grants full access regardless of the permissions
above. Either may be omitted (`null`) - an owner password left unset is generated automatically
so the permissions still can't be bypassed by leaving it blank.

When a document has security set, `Pop\Pdf\Build\Compiler` encrypts every *stream* in the
document: page content streams, embedded images, and embedded font files. This works with or
without `setCompression(true)` - compression runs first and encryption wraps whatever bytes the
filter chain produced.

When a document has security set, every literal string this library itself authors into that
document is also encrypted - `/Info` metadata, annotation URLs, form-field
names/values/tooltips/appearance strings, and an embedded font's internal `/CIDSystemInfo`
entries. This matches the `/StrF /StdCF` declaration in the `/Encrypt` dictionary, which is what
every mainstream PDF reader expects and requires for correct decryption - a document declaring
encrypted strings while actually leaving some plaintext would cause a conforming reader to
"decrypt" (and thereby corrupt) that plaintext.

This coverage applies to content this library builds itself via the `Document\*`/`Build\*` API
described throughout this README. It does **not** extend to literal strings that arrive verbatim
from an imported or merged source PDF - see the known limitation under
[Reading Encrypted PDFs](#reading-encrypted-pdfs).

### Reading Encrypted PDFs

Opening an already-encrypted PDF requires the correct password, passed as an additional
argument to whichever import/merge/extract method you're using:

```php
use Pop\Pdf\Document;
use Pop\Pdf\Pdf;

$document = Pdf::importFromFile('protected.pdf', null, 'open-me');
$text     = Pdf::extractTextFromFile('protected.pdf', null, null, 'open-me');
$merged   = Pdf::merge(['a.pdf', 'protected.pdf'], new Document(), [1 => 'open-me']);
```

Either the User or Owner password works to open a document - PDF's Standard Security
Handler doesn't distinguish which one you present for that purpose, only for which
permissions apply afterward (which pop-pdf doesn't enforce at read time - see the write-side
documentation above).

Opening a source PDF is fully transparent to everything downstream: the resulting
in-memory `Document` has no memory of having been encrypted. Writing it back out (including
via `merge()`, which can combine an encrypted source with plain ones) produces an
unencrypted PDF unless you explicitly call `setSecurity()` again yourself.

**Known limitation:** calling `setSecurity()` on a `Document` built (in whole or in part) via
`importFromFile()`, `importRawData()`, `merge()`, or `mergeRawData()` currently encrypts every
*stream* in the output, and every literal string this library itself authors (`/Info`,
annotations, form fields, embedded fonts it builds) - but it does **not** encrypt literal strings
that were carried over verbatim from the imported/merged source PDF, such as an annotation's
`/URI` or a form field's `/T`/`/V` from the original document. Those source-authored strings are
written back out unencrypted even though the resulting file's `/Encrypt` dictionary declares
`/StrF /StdCF` (all strings encrypted) - a conforming PDF reader will try to AES-decrypt that
plaintext as if it were real ciphertext, corrupting it. This is a disclosed, known gap rather
than a silent bug - closing it requires a general-purpose literal-string scanner over
already-serialized imported object text, which is planned for a future release - so until then,
avoid calling `setSecurity()` on an imported or merged document that contains literal strings you
need protected, and treat any such strings in the output as unprotected.

Note that a source PDF's encrypted literal strings are not decrypted on the way in: no
string-decode layer exists anywhere in the extraction/import pipeline today, so any literal
string value read from an encrypted source (regardless of which tool wrote it, including this
library's own write path read back in) comes back as raw ciphertext bytes. Content, images, and
fonts still import successfully. Because those bytes are not readable metadata in any useful
sense, importing an encrypted document deliberately does *not* copy its `/Info` dictionary
(title, author, subject, creator, producer, dates) into the resulting `Document`'s `Metadata` -
the imported document gets the default metadata instead.

#### Unsupported encryption configurations

Only AES-128 (`/AESV2`, revision 4) and AES-256 (`/AESV3`, revision 6) can be opened. A PDF
using any of the following raises a clear exception naming the problem rather than failing
mysteriously - if you hit one, these are the terms to search for:

| Configuration                                       | Status                                                                     |
|-----------------------------------------------------|----------------------------------------------------------------------------|
| RC4 (`/V` 1 or 2, revision 2 or 3)                  | Not supported - rejected as an unsupported encryption configuration        |
| Revision 5 (Adobe extension level 3, deprecated)    | Not supported - rejected as an unsupported encryption configuration        |
| `/EncryptMetadata false` (e.g. qpdf's `--cleartext-metadata`) | Supported for AES-128 and AES-256, *unless* the document also carries an XMP `/Metadata` stream (see below) |
| Encrypted strings (a non-`/Identity` `/StrF`)       | Opens; strings come back as ciphertext, and `/Info` is skipped (see above) |

RC4 is deliberately absent rather than merely unimplemented: it is broken, and qpdf 11+ won't
even write it without `--allow-weak-crypto`. A damaged encrypted PDF whose cross-reference
data can't be repaired well enough to locate its `/Encrypt` dictionary is also refused
outright, rather than being reported as an unencrypted document with empty page content.

A document with `/EncryptMetadata false` *and* an XMP `/Metadata` stream - the actual reason
anyone sets that flag - fails to open: `/EncryptMetadata false` means that one stream is left
unencrypted, but nothing in this library's read path knows to skip decrypting it, so opening
one raises `Could not decrypt the stream of object N: AES-128/256 decryption failed` instead
of succeeding.

[Top](#pop-pdf)

Pages
-----

Pages can be virtually any size, but there are a number of pre-defined sizes available
as constants in the `Pop\Pdf\Document\Page` class:

| Page          | (W x H)       | Page  | (W x H)       | Page  | (W x H)       |
|---------------|---------------|-------|---------------|-------|---------------|
| `ENVELOPE_10` | (297  x 684)  | `A1`  | (1684 x 2384) | `B1`  | (2064 x 2920) |
| `ENVELOPE_C5` | (461  x 648)  | `A2`  | (1191 x 1684) | `B2`  | (1460 x 2064) |
| `ENVELOPE_DL` | (312  x 624)  | `A3`  | (842  x 1191) | `B3`  | (1032 x 1460) |
| `FOLIO`       | (595  x 935)  | `A4`  | (595  x 842)  | `B4`  | (729  x 1032) |
| `EXECUTIVE`   | (522  x 756)  | `A5`  | (420  x 595)  | `B5`  | (516  x 729)  |
| `LETTER`      | (612  x 792)  | `A6`  | (297  x 420)  | `B6`  | (363  x 516)  |
| `LEGAL`       | (612  x 1008) | `A7`  | (210  x 297)  | `B7`  | (258  x 363)  |
| `LEDGER`      | (1224 x 792)  | `A8`  | (148  x 210)  | `B8`  | (181  x 258)  |
| `TABLOID`     | (792  x 1224) | `A9`  | (105  x 148)  | `B9`  | (127  x 181)  |
| `A0`          | (2384 x 3370) | `B0`  | (2920 x 4127) | `B10` | (91   x 127)  |

```php
use Pop\Pdf\Document;
use Pop\Pdf\Document\Page;

$pageLetter = new Page(Page::LETTER);
$pageCustom = new Page(500, 1000); // Custom width and height

$document = new Document();
$document->addPages([$pageLetter, $pageCustom]);
```

Alternatively, you can use the document object as a page factory, which will create a page
object, automatically add the page to the document object and return the new page:

```php
use Pop\Pdf\Document;
use Pop\Pdf\Document\Page;

$document  = new Document();
$pageLegal = $document->createPage(Page::LEGAL);
```

There are a number of other methods within the document object to assist with managing
various components:

- `addPage(Page $page): Document`
- `addPages(array $pages): Document`
- `createPage(mixed $size, ?int $height = null): Page`
- `copyPage(int $p, bool $preserveContent = true): Page`
- `orderPages(array $pages): Document`
- `deletePage(int $p): Document`
- `addFont(Font|string $font, bool $embedOverride = false): Document`
- `embedFont(Font $font, bool $embedOverride = false): Document`
- `setCurrentPage(int $p): Document`
- `setCurrentFont(string $name): Document`

[Top](#pop-pdf)

Fonts
-----

Fonts are required to be added to a document for any text that might be added to any page.
The font that a text object uses will be defined when adding the text to a page object, but
that font will need to be present in the document object. Once fonts are added to a document,
they can be used repeatedly by any text objects on any pages of the document.

There are two types of supported fonts: **standard** and **embedded**.

[Top](#pop-pdf)

### Standard

Part of the PDF specification is that a total of 25 standard fonts that are supported
by PDF and PDF readers. This means that no additional font files have to be embedded and
the fonts are available by default.

|                 | Standard PDF Fonts  |                        |
|-----------------|---------------------|------------------------|
|Arial            |CourierNew,Bold      |Times-Bold              |
|Arial,Italic     |Courier-BoldOblique  |Times-Italic            |
|Arial,Bold       |CourierNew,BoldItalic|Times-BoldItalic        |
|Arial,BoldItalic |Helvetica            |TimesNewRoman           |
|Courier          |Helvetica-Oblique    |TimesNewRoman,Italic    |
|CourierNew       |Helvetica-Bold       |TimesNewRoman,Bold      |
|Courier-Oblique  |Helvetica-BoldOblique|TimesNewRoman,BoldItalic|
|CourierNew,Italic|Symbol               |ZapfDingbats            |
|Courier-Bold     |Times-Roman          |                        |

References to each of these standard fonts are available as constants on the main
font class, `Pop\Pdf\Document\Font`:

- `Font::ARIAL`
- `Font::ARIAL_ITALIC`
- `Font::ARIAL_BOLD`
- `Font::ARIAL_BOLD_ITALIC`
- `Font::COURIER`
- `Font::COURIER_OBLIQUE`
- `Font::COURIER_BOLD`
- `Font::COURIER_BOLD_OBLIQUE`
- `Font::COURIER_NEW`
- `Font::COURIER_NEW_ITALIC`
- `Font::COURIER_NEW_BOLD`
- `Font::COURIER_NEW_BOLD_ITALIC`
- `Font::HELVETICA`
- `Font::HELVETICA_OBLIQUE`
- `Font::HELVETICA_BOLD`
- `Font::HELVETICA_BOLD_OBLIQUE`
- `Font::SYMBOL`
- `Font::TIMES_ROMAN`
- `Font::TIMES_BOLD`
- `Font::TIMES_ITALIC`
- `Font::TIMES_BOLD_ITALIC`
- `Font::TIMES_NEW_ROMAN`
- `Font::TIMES_NEW_ROMAN_ITALIC`
- `Font::TIMES_NEW_ROMAN_BOLD`
- `Font::TIMES_NEW_ROMAN_BOLDITALIC`
- `Font::ZAPF_DINGBATS`

```php
use Pop\Pdf\Pdf;
use Pop\Pdf\Document;
use Pop\Pdf\Document\Font;
use Pop\Pdf\Document\Page;
use Pop\Pdf\Document\Page\Text;

$document = new Document();
$document->addFont(Font::HELVETICA_BOLD);

$page = $document->createPage(Page::LETTER);
$page->addText(new Text('Hello World', 12), Font::HELVETICA_BOLD, 50, 742);

Pdf::writeToFile($document, 'my-document.pdf');
```

[Top](#pop-pdf)

### Embedded

If you require a font outside of the set of standard fonts, the PDF specification
supports embedding a number of different external font formats:

* TrueType (ttf)
* OpenType (otf)
* Type1 (pfb)

Most fonts of these types should work, but there are situations were the font may not
be parsable, such as when a font's embeddable flag is set to false.

```php
use Pop\Pdf\Pdf;
use Pop\Pdf\Document;
use Pop\Pdf\Document\Font;
use Pop\Pdf\Document\Page;

$font     = new Font('/path/to/some/font.ttf');
$document = new Document();
$document->embedFont($font);

$page = new Page(Page::LETTER);
$page->addText(new Page\Text('Hello World', 36), $font->getName(), 50, 600);

$document->addPage($page);

Pdf::writeToFile($document, 'my-document.pdf');
```

#### Unicode and embedded fonts

Embedded TrueType/OpenType fonts are compiled into the PDF as composite
(`/Type0` + `/Identity-H` + `/CIDFontType2`) fonts, with a `/ToUnicode` CMap so the
resulting text still copies and extracts correctly. Text is emitted as glyph-ID hex
strings rather than single-byte literals.

The practical effect is that **any script the embedded font has glyphs for now renders
correctly** — Cyrillic, Greek, and so on — instead of the mojibake produced by the old
single-byte (`/WinAnsiEncoding`) output:

```php
$font     = new Font('/path/to/DejaVuSans.ttf'); // a Unicode-capable font
$document = new Document();
$document->embedFont($font);

$page = new Page(Page::LETTER);
$page->addText(new Page\Text('123 ПРИВІТ:', 36), $font->getName(), 50, 600);
```

Notes and caveats:

* This changes the **compiled byte structure** of any document that uses an embedded
  TrueType/OpenType font. No PHP method signatures changed, but code that diffs or
  post-processes exact generated PDF bytes will see different (more correct) output.
* Embedded **Type1** (`.pfb`) fonts and the standard fonts are unchanged — they stay on
  the single-byte encoding path.
* Fonts are embedded in full; there is no glyph subsetting, so a large Unicode font
  makes for a large PDF.
* Text alignment (`Text\Alignment`), box wrapping (`Text\Wrap`), and character wrapping
  (`Text::setCharWrap()`) all work with embedded Unicode fonts and non-Latin text.
  Character wrap width is measured in characters, not bytes, so multi-byte text (accented
  Latin, Cyrillic, CJK, etc.) wraps at the intended width instead of wrapping too early.

#### Unsupported characters now throw

If text contains a character the active font has no glyph for, a
`Pop\Pdf\Build\Font\Exception` is thrown at compile time, naming the font, the character
and its codepoint:

```
Error: The font 'Arial' does not contain a glyph for character 'П' (U+041F).
```

This is a deliberate behavior change: previously such characters were silently written
out and rendered as garbage. The standard (base-14) fonts contain no Cyrillic, Greek or
CJK glyphs at all, so non-Latin text now requires an embedded Unicode font.

Standard fonts also now correctly render any character their `/WinAnsiEncoding` cmap
covers — accented Latin letters, curly quotes, en/em dashes, and similar Latin-1/
Windows-1252 punctuation (`café`, `'quoted'`, `†`, etc.). Previously these were silently
written as raw UTF-8 bytes into a single-byte string and mojibaked in any PDF viewer even
though the font could represent them; text is now transcoded to `/WinAnsiEncoding` before
being written. Only characters truly outside the font's encoding throw.

#### Symbol and ZapfDingbats

`Symbol` and `ZapfDingbats` are symbolic fonts: they have no Latin letters and use their own
built-in encoding rather than `/WinAnsiEncoding`. Pass the Unicode character you want, and
`pop-pdf` writes the byte that font's encoding assigns it:

```php
$document->addFont(new Font(Font::ZAPF_DINGBATS));
$document->addFont(new Font(Font::SYMBOL));

$page->addText(new Page\Text("\u{2713} \u{2714} \u{2605}", 12), Font::ZAPF_DINGBATS, 50, 700); // ✓ ✔ ★
$page->addText(new Page\Text("\u{03B1} + \u{03B2} \u{2264} \u{2211}", 12), Font::SYMBOL, 50, 680); // α + β ≤ ∑
```

Code written against earlier versions, which passed the font's raw byte instead (`'3'` for
the ZapfDingbats check mark, `'a'` for a Symbol alpha), keeps working for printable ASCII.
Characters above ASCII are always read as Unicode, so `'×'` in Symbol is the multiplication
sign, never whatever glyph sits at byte `0xD7`.

Also note that importing HTML containing non-Latin text (`Pdf::importFromHtml()`) does
not currently work, due to a double-encoding bug in the upstream `popphp/pop-dom`
dependency that mangles non-ASCII text before `pop-pdf` receives it.

[Top](#pop-pdf)

Text
----

Once font objects have been added to a document object, text objects can then be added
to page objects, while referencing the available font objects in the document.

The constructor of the text object takes the string and the size:

```php
use Pop\Pdf\Document\Page\Text;

$text = new Text('Hello World', 12);
```

There are a number of methods to assist in modifying the text object:

- `setSize(int|float $size): Text`
- `setFillColor(ColorInterface $color): Text`
- `setStrokeColor(ColorInterface $color): Text`
- `setStroke(int $width, ?int $dashLength = null, ?int $dashGap = null): Text`
- `setRotation(int $rotation): Text`
- `setCharWrap(int $charWrap, ?int $leading = null): Text`
- `setLeading(int $leading): Text`

A basic character wrap can be set with the `setCharWrap()` method. The leading of the
wrapped text can be either set with the second parameter or by the `setLeading()` method.

```php
use Pop\Pdf\Pdf;
use Pop\Pdf\Document;
use Pop\Pdf\Document\Font;
use Pop\Pdf\Document\Page;
use Pop\Pdf\Document\Page\Text;

$document = new Document();
$document->addFont(Font::ARIAL);

$longString = 'Lorem ipsum [...really long string...] anim id est laborum.';
$text = new Text($longString, 12);
$text->setCharWrap(80, 16); // Set the wrap at 80 characters and a leading of 16

$page = $document->createPage(Page::LETTER);
$page->addText($text, Font::ARIAL, 50, 742);

Pdf::writeToFile($document, 'my-document.pdf');
```

[Top](#pop-pdf)

Styles
------

Style objects can be added to the document to provide easier management of text and font styles used in multiple
places across the PDF document and its pages.

```php
use Pop\Pdf\Document;
use Pop\Pdf\Document\Font;

$document = new Document();
$document->addFont(Font::ARIAL);
$document->createStyle('normal', Font::ARIAL, 12);

$page = $document->createPage(Page::LETTER);
$page->addText($text, 'normal', 50, 742); // The second parameter can either be a font or a reference to a style
```

So any text added to any page referencing the same style can easily be changed across the entire document by only
changing the style object.

A style can also carry a color, applied as the fill color for any text rendered with it:

```php
use Pop\Color\Color;
use Pop\Pdf\Document\Style;

$document->addStyle(Style::create('heading', Font::ARIAL, 24, new Color\Rgb(0, 102, 204)));
```

The style's color only affects the text it's applied to at render time - it does not change the fill color used
by any text or paths that come after it on the page.

[Top](#pop-pdf)

### Alignment

Alignment objects are objects that assist with handling more advanced alignment
and wrapping of text based on geometric positioning. When creating an alignment
object, you define a bounding areas to which the text will be confined.

**Left-aligned box**

```php
use Pop\Pdf\Pdf;
use Pop\Pdf\Document;
use Pop\Pdf\Document\Font;
use Pop\Pdf\Document\Page;
use Pop\Pdf\Document\Page\Text;
use Pop\Pdf\Document\Page\Text\Alignment;

$document = new Document();
$document->addFont(Font::ARIAL);

$longString = 'Lorem ipsum [...really long string...] anim id est laborum.';
$text = new Text($longString, 12);

// Create a left-aligned bounding area with the
// X between 50 and 350; leading set 16
$text->setAlignment(Alignment::createLeft(50, 350, 16));

$page = $document->createPage(Page::LETTER);
$page->addText($text, Font::ARIAL, 50, 742);

Pdf::writeToFile($document, 'my-document.pdf');
```

**Right-aligned box**

```php
// Create a right-aligned bounding area with the
// X between 250 and 550; leading set 16
$text->setAlignment(Alignment::createRight(250, 550, 16));
```

**Center-aligned box**

```php
// Create a center-aligned bounding area with the
// X between 50 and 350; leading set 16
$text->setAlignment(Alignment::createCenter(200, 412, 16));
```

[Top](#pop-pdf)

### String Width

An important and useful tool with working with text and fonts to the ability
to calculate the width of a string of characters rendered in a particular font.
This is very helpful when attempting to correctly position text on the page.

There is a method on the font object that will allow you pass a string of text
to it, as well as the desired size, to give you the approximate width those characters
will take up rendered in that font at that size.

This works for both standard and embedded fonts.

```php
use Pop\Pdf\Document\Font;

$font  = new Font(Font::HELVETICA_BOLD);
$width = $font->getStringWidth('Hello World', 12);
var_dump($width);
```

This will give us the approximate width in points of the string `Hello World` in
12pt Helvetica Bold:

```text
float(66.672)
```

[Top](#pop-pdf)

Images
------

Images can be easily added to page objects. However, in a PDF document, the origin of an
image is the bottom of the image. You will have to consider how the image's height affects
the placement of the image on the page in relation to the page origin.

In this example below, the image is 320 x 320. If you place the `$y` value at 742
(top origin 792 - 50), then only the bottom 50 pixels of the image would display
at the top of the page, while the remainder bleeds off the top page border. Therefore,
the height should be taken into account and the `$y` value should be a value like 422
(top origin 792 - 50 - 320). This would make the image appear with the top of it starting
at 50 pixels from the top of the page, and you would be able to safely see the entire
image on the page.

```php
use Pop\Pdf\Pdf;
use Pop\Pdf\Document;
use Pop\Pdf\Document\Page;
use Pop\Pdf\Document\Page\Image;

$document = new Document();
$page     = $document->createPage(Page::LETTER);
$page->addImage(Image::createImageFromFile('my-image.jpg'), 50, 422);

Pdf::writeToFile($document, 'my-document.pdf');
```

In the above example, the image is pulled from a file. You can also import an image from a
raw stream:

```php
$page->addImage(Image::loadImageFromStream($imageContents), 50, 422);
```

As a shortcut, `addImage()` also accepts a file path directly, creating the `Image` object
for you:

```php
$page->addImage('my-image.jpg', 50, 422);
```

[Top](#pop-pdf)

### Image Size

You can resize a larger image when adding it to a page. 

```php
use Pop\Pdf\Pdf;
use Pop\Pdf\Document;
use Pop\Pdf\Document\Page;
use Pop\Pdf\Document\Page\Image;

$image = Image::createImageFromFile('my-image.jpg');
$image->resizeToWidth(120);

$document = new Document();
$page     = $document->createPage(Page::LETTER);
$page->addImage($image, 50, 622);

Pdf::writeToFile($document, 'my-document.pdf');
```

The following methods are available to resize an image:

- `resizeToWidth(int $width, bool $preserveResolution = false): Image`
- `resizeToHeight(int $height, bool $preserveResolution = false): Image`
- `resize(int $pixel, bool $preserveResolution = false): Image`
- `scale(float $scale, bool $preserveResolution = false): Image`

The `$preserveResolution` flag is set to `false` by default. This will
resize the image resource, which will reduce it in not only dimensional size,
but also reduce its data size as well.

If you wish to keep the image in its original higher quality, and
only reduce the dimensions, you can set the `$preserveResolution` flag
to `true`. This is typically a good method to keep the image clean and crisp
when being reduced to a smaller dimension.

[Top](#pop-pdf)

Paths
-----

You can add path objects to a page to draw vector lines and shapes on the page object.

```php
use Pop\Pdf\Pdf;
use Pop\Pdf\Document;
use Pop\Pdf\Document\Page;
use Pop\Pdf\Document\Page\Path;
use Pop\Color\Color;

$document = new Document();

$path = new Path(Path::FILL_STROKE);
$path->setFillColor(Color::rgb(155, 20, 20))
    ->setStrokeColor(Color::rgb(81, 125, 153))
    ->setStroke(5)
    ->drawRectangle(50, 400, 320, 240);

$page = new Page(Page::LETTER);
$page->addPath($path);

$document->addPage($page);

Pdf::writeToFile($document, 'my-document.pdf');
```

A page paints its images first, then its paths, then its text. To paint a path under everything else on the page,
images included (a background, for example), add it with `addBackgroundPath()` instead. Background paths are
painted in their own order, and the optional second argument inserts one at a position in that order:

```php
$page->addBackgroundPath($path);    // painted under the page's images, paths and text
$page->addBackgroundPath($under, 0); // painted under every other background path
```

The methods to control color and style include:

- `setFillColor(Color\ColorInterface $color): Path`
- `setStrokeColor(Color\ColorInterface $color): Path`
- `setStroke(int $width, ?int $dashLength = null, ?int $dashGap = null): Path`
- `setStyle(string $style): Path`

The `setStyle()` method can take one of the available style constants as its parameter:

- `Path::STROKE`
- `Path::STROKE_CLOSE`
- `Path::FILL`
- `Path::FILL_EVEN_ODD`
- `Path::FILL_STROKE`
- `Path::FILL_STROKE_EVEN_ODD`
- `Path::FILL_STROKE_CLOSE`
- `Path::FILL_STROKE_CLOSE_EVEN_ODD`
- `Path::CLIPPING`
- `Path::CLIPPING_FILL`
- `Path::CLIPPING_NO_STYLE`
- `Path::CLIPPING_EVEN_ODD`
- `Path::CLIPPING_EVEN_ODD_FILL`
- `Path::CLIPPING_EVEN_ODD_NO_STYLE`
- `Path::NO_STYLE`

The basic methods available to draw paths and shapes are:

- `drawLine(int $x1, int $y1, int $x2, int $y2): Path`
- `drawRectangle(int $x, int $y, int $w, ?int $h = null): Path`
- `drawRoundedRectangle(int $x, int $y, int $w, ?int $h = null, int $rx = 10, ?int $ry = null): Path`
- `drawSquare(int $x, int $y, int $w): Path`
- `drawRoundedSquare(int $x, int $y, int $w, int $rx = 10, ?int $ry = null): Path`
- `drawPolygon(array $points): Path`
- `drawEllipse(int $x, int $y, int $w, ?int $h = null): Path`
- `drawCircle(int $x, int $y, int $w): Path`
- `drawArc(int $x, int $y, int $start, int $end, int $w, ?int $h = null): Path`
- `drawChord(int $x, int $y, int $start, int $end, int $w, ?int $h = null): Path`
- `drawPie(int $x, int $y, int $start, int $end, int $w, ?int $h = null): Path`

Each shape paints itself in the path's style as it is drawn.

### Composed Paths

Several outlines can be painted together as a single path instead, which is what an even-odd fill
needs to cut a hole - the rule reads every outline on the same path to decide what is inside. Open
the path, draw the outlines, and paint them in one go:

```php
use Pop\Pdf\Document\Page\Path;
use Pop\Color\Color;

$path = new Path(Path::FILL_EVEN_ODD);
$path->setFillColor(Color::rgb(0, 102, 204));

$path->openPath();
$path->drawPolygon([
    ['x' => 150, 'y' => 250], ['x' => 450, 'y' => 250],
    ['x' => 450, 'y' => 550], ['x' => 150, 'y' => 550]
]);
$path->drawPolygon([
    ['x' => 250, 'y' => 350], ['x' => 350, 'y' => 350],
    ['x' => 350, 'y' => 450], ['x' => 250, 'y' => 450]
]);
$path->paintPath();
```

That fills the outer 300-point square and leaves the inner 100-point square blank. Swapping the style
for `Path::FILL` fills the same two outlines solid.

- `openPath(): Path`
- `paintPath(): Path`

[Top](#pop-pdf)

Annotations
-----------

Annotation objects provide a way to link to external URLs or an internal pointer 
within the document.

### URLs

The following example will generate an invisible annotation box area over the text
`Visit Google` that links to Google's home page:

```php
use Pop\Pdf\Pdf;
use Pop\Pdf\Document;
use Pop\Pdf\Document\Font;
use Pop\Pdf\Document\Page;
use Pop\Pdf\Document\Page\Text;
use Pop\Pdf\Document\Page\Annotation\Url;

$document = new Document();
$document->addFont(Font::ARIAL);

$page = $document->createPage(Page::LETTER);
$page->addText(new Text('Visit Google', 12), Font::ARIAL, 50, 742);

$page->addUrl(new Url(100, 15, 'https://www.google.com/'), 50, 742);
Pdf::writeToFile($document, 'my-document.pdf');
```

[Top](#pop-pdf)

### Internal

The following example will add 2 pages to the document and link from the first page to
the second page. When creating an internal link, you can define the following:

- The X and Y coordinates to navigate to
- The Z (Zoom) target
- The page target

```php
use Pop\Pdf\Pdf;
use Pop\Pdf\Document;
use Pop\Pdf\Document\Font;
use Pop\Pdf\Document\Page;
use Pop\Pdf\Document\Page\Text;
use Pop\Pdf\Document\Page\Annotation\Link;

$document = new Document();
$document->addFont(Font::ARIAL);

$page1 = $document->createPage(Page::LETTER);
$page1->addText(new Text('This is an internal link', 12), Font::ARIAL, 50, 742);
$page2 = $document->createPage(Page::LETTER);
$page2->addText(new Text('This is the destination', 12), Font::ARIAL, 50, 742);

// Create a link to page 2 and set the zoom to 110%
$link = new Link(120, 15, 10, 752);
$link->setPageTarget(2)
    ->setZTarget(110);
    
$page1->addLink($link, 50, 742);

Pdf::writeToFile($document, 'my-document.pdf');
```

[Top](#pop-pdf)

Bookmarks
---------

Bookmarks are the list a PDF viewer shows in its sidebar (the PDF specification calls it the document
"outline"). Each bookmark has a title, the page it jumps to (numbered from 1), and optionally the height on that
page to show at the top of the viewer; without one, it jumps to the top of the page. Bookmarks can be nested
to any depth:

```php
use Pop\Pdf\Pdf;
use Pop\Pdf\Document;
use Pop\Pdf\Document\Bookmark;
use Pop\Pdf\Document\Page;

$document = new Document();
$document->createPage(Page::LETTER);
$document->createPage(Page::LETTER);

$start = new Bookmark('Getting started', 1);
$start->addChild(new Bookmark('Installation', 1, 500))
    ->addChild(new Bookmark('Configuration', 2));

$document->addBookmark($start);
$document->addBookmark(new Bookmark('Reference', 2, 300));

Pdf::writeToFile($document, 'my-document.pdf');
```

A document with bookmarks opens with the viewer's bookmark sidebar showing, and every bookmark is shown
expanded. Titles can use any characters, and an encrypted document's bookmark titles are encrypted with it. A
bookmark that targets a page the document doesn't have throws a `Build\Exception` when the PDF is written, and
so does a `Bookmark` object used more than once (each entry needs its own).
Adding bookmarks to an imported PDF replaces any outline it already has.

[Top](#pop-pdf)

Forms
-----

Forms and form fields are supported in Pop PDF, however, please note that not all browsers
consistently support forms and form fields in their default PDF readers. It is recommended
that if you generate a PDF with a form in it using Pop PDF, that your end user views it
in an Adobe product.

The types of fields that are currently supported in Pop PDF are:

- Single-line text fields
- Multi-line text fields
- Single-select choice fields (e.g., an HTML select drop-down)
- Multi-select choice fields (e.g., an HTML multi-select drop-down)
- Push buttons (by default, display and act like a checkbox)
- Radio buttons, including true grouped radio-button behavior (see below)

### Appearance

`AbstractField` (the base class `Text`, `Choice`, and `Button` all share) supports optional border and
background appearance, alongside the existing font color support:

```php
$firstName->setBorderWidth(1)
    ->setBorderColor([153, 153, 153])    // [r, g, b], 0-255 each
    ->setBackgroundColor([255, 255, 255]);
```

`setBorderWidth()` is the gate: a width of `0` (the default) omits both the border style and border
color entirely, matching ordinary CSS semantics. `setBorderColor()`/`setBackgroundColor()` each take
an `[r, g, b]` array (0-255 per channel) and are rendered together as the field's `/MK` appearance-
characteristics dictionary.

### Checkboxes and radio buttons

`Button::setValue()` always represents the field's export/on-state value - the name a conforming PDF
reader reports for that widget when it IS checked - independent of whether it is checked right now.
Whether a given `Button` widget is currently checked is tracked by its own, separate flag:

```php
$agree = new Page\Field\Button('agree');
$agree->setValue('Yes');    // the export value used once checked
$agree->setChecked();       // actually check it
$agree->isChecked();        // => true
```

Calling `setChecked()` never changes `getValue()`, and calling `setValue()` never implicitly checks
the field - the two are independent, which matters most for a group of radio buttons: every option
needs its own `setValue()` (even the ones that start out unchecked) so each has its own distinct
export name, while `setChecked()` is called on whichever single option should start selected.

A group of `Button` fields that share the same field name and are all marked `setRadio()` compiles to
a true, grouped PDF radio field - one shared, non-visual parent field plus one child widget per
option - rather than independent checkboxes standing in for a radio group. In a conforming reader,
selecting one option in the group automatically deselects the others.

The following script below demonstrates how to add the various fields to a form in a
PDF object. While lengthy, it includes text and graphic support for field names and
borders:

```php
use Pop\Pdf\Pdf;
use Pop\Pdf\Document;
use Pop\Pdf\Document\Font;
use Pop\Pdf\Document\Form;
use Pop\Pdf\Document\Page;
use Pop\Pdf\Document\Page\Path;
use Pop\Pdf\Document\Page\Text;

$form = new Form('contact_form');

$document = new Document();
$document->addForm($form);
$document->addFont(new Font(Font::ARIAL));
$document->addFont(new Font(Font::ARIAL_BOLD));

$firstName = new Page\Field\Text('first_name');
$firstName->setWidth(200)
    ->setHeight(20);

$lastName = new Page\Field\Text('last_name');
$lastName->setWidth(200)
    ->setHeight(20);

$colors = new Page\Field\Choice('colors');
$colors->addOption('Red')
    ->addOption('Green')
    ->addOption('Blue')
    ->setMultiSelect()
    ->setWidth(200)
    ->setHeight(50)
    ->setFont(Font::ARIAL)
    ->setSize(11);

$city = new Page\Field\Choice('city');
$city->addOption('New Orleans')
    ->addOption('New York')
    ->addOption('Los Angeles')
    ->setCombo()
    ->setWidth(200)
    ->setHeight(20)
    ->setFont(Font::ARIAL)
    ->setSize(11);

$lovePhp = new Page\Field\Button('love_php');
$lovePhp->addOption('PHP')->setWidth(20)
    ->setHeight(20);

$lovePdf = new Page\Field\Button('love_pdf');
$lovePdf->addOption('PDF')->setRadio()
    ->setWidth(20)
    ->setHeight(20);

$comments = new Page\Field\Text('comments');
$comments->setWidth(500)
    ->setHeight(150)
    ->setMultiline();

$page = new Page(Page::LETTER);

$page->addText(new Text('First Name:', 14), Font::ARIAL_BOLD, 50, 680);
$page->addText(new Text('Last Name:', 14), Font::ARIAL_BOLD, 300, 680);
$page->addText(new Text('Favorite Colors?', 14), Font::ARIAL_BOLD, 50, 580);
$page->addText(new Text('Favorite City?', 14), Font::ARIAL_BOLD, 300, 580);
$page->addText(new Text('Love PHP?', 14), Font::ARIAL_BOLD, 80, 330);
$page->addText(new Text('Love PDF?', 14), Font::ARIAL_BOLD, 80, 290);
$page->addText(new Text('Comments:', 14), Font::ARIAL_BOLD, 50, 260);
$page->addPath((new Path())->drawRectangle(50, 650, 200, 20));
$page->addPath((new Path())->drawRectangle(300, 650, 200, 20));
$page->addPath((new Path())->drawRectangle(50, 520, 200, 50));
$page->addPath((new Path())->drawRectangle(300, 550, 200, 20));
$page->addPath((new Path())->drawSquare(50, 325, 20));
$page->addPath((new Path())->drawCircle(60, 295, 10));
$page->addPath((new Path())->drawRectangle(50, 100, 500, 150));

$page->addField($firstName, 'contact_form', 50, 650)
    ->addField($lastName, 'contact_form', 300, 650)
    ->addField($colors, 'contact_form', 50, 520)
    ->addField($city, 'contact_form', 300, 550)
    ->addField($lovePhp, 'contact_form', 50, 325)
    ->addField($lovePdf, 'contact_form', 50, 285)
    ->addField($comments, 'contact_form', 50, 100);

$document->addPage($page);

Pdf::writeToFile($document, 'my-document.pdf');
```

The above code produces a PDF with a form like this:

![Pop PDF Form](tests/tmp/pop-pdf-form.jpg)

[Top](#pop-pdf)

HTML
-----

HTML rendering is available in `pop-pdf`, however, please note that while it will attempt preserve the style and flow
of the HTML within the PDF pages, there are limitations in attempting to constrain and conform HTML that renders
fluidly with in a browser window to the boundaries of a PDF page. Support is broadest for the patterns shown below.
Less common CSS properties and nested block markup may not be fully supported yet.

### Choosing a page size

Pages created while parsing HTML default to `LETTER`. To use a different size, pass it as the second
constructor argument - either one of the `Page` size constants, or a `[width, height]` array for a
custom size:

```php
use Pop\Pdf\Document;
use Pop\Pdf\Document\Page;
use Pop\Pdf\Build\Html\Parser;

$parser = new Parser(new Document(), Page::A4);
// or a custom size:
$parser = new Parser(new Document(), [400, 600]);
```

The `parseString()`, `parseFile()` and `parseUri()` static methods, as well as `Pdf::importFromHtml()`,
`Pdf::importFromHtmlFile()` and `Pdf::importFromHtmlUri()`, all accept the same page size as an optional
argument.

### Parsing HTML from a file:

If you have an HTML file, it will parse all of the HTML in it, as well as any linked CSS and images:

```php
use Pop\Pdf\Pdf;
use Pop\Pdf\Document;
use Pop\Pdf\Document\Font;
use Pop\Pdf\Document\Page;
use Pop\Pdf\Build\Html\Parser;

$document = new Document();
$document->addFont(Font::ARIAL);
$page = $document->createPage(Page::LETTER);

$parser = new Parser($document);
$parser->parseHtmlFile('test.html');
$parser->process();

Pdf::writeToFile($parser->document(), 'my-document.pdf');
```

You can also parse HTML and CSS strings directly. The directory path is needed to give the
parser a base folder to attempt to access other assets, such as images.

```php
use Pop\Pdf\Pdf;
use Pop\Pdf\Document;
use Pop\Pdf\Document\Font;
use Pop\Pdf\Document\Page;
use Pop\Pdf\Build\Html\Parser;

$html = <<<HTML
<h1>Hello World!</h1>
HTML;

$css = <<<CSS
h1 {
font-family: sans-serif;
color: #f00;
font-weight: normal;
}
h3 {
font-family: serif;
color: #009dff;
}
.red {
font-weight: bold;
color: #f00;
}
.img-med {
    width: 200px;
}
CSS;

$document = new Document();
$document->addFont(Font::ARIAL);
$page = $document->createPage(Page::LETTER);

$parser = new Parser($document);
$parser->parseHtml($html, __DIR__);
$parser->parseCss($css);
$parser->process();

Pdf::writeToFile($parser->document(), 'my-document.pdf');
```

CSS can also be embedded directly in the HTML - either in a `<style>` block or as an inline `style="..."`
attribute on an element, with inline styles taking precedence over `<style>`/linked/tag/class/id rules:

```php
$html = <<<HTML
<style>
h1 { color: #f00; }
</style>
<h1>Hello World!</h1>
<p style="color: #009dff; font-weight: bold;">Inline styles are supported too.</p>
HTML;

$parser = new Parser($document);
$parser->parseHtml($html, __DIR__);
$parser->process();
```

### Line height

`line-height` works as in a browser. Each line of a paragraph, heading, list item or table cell is a line height
tall, with its text centred in it, so a block of three lines is three line heights tall:

```css
body { font-size: 10px; line-height: 1.6; }   /* 16pt lines */
li   { line-height: 20px; }                   /* single-line list items 20pt apart */
```

A number with no unit, and `normal` (1.2), are a factor of each element's own font size, and are inherited as the
factor, so a larger heading gets taller lines. `em` and `%` are worked out against the element's font size and
inherited as that size. `rem` is relative to the parser's default font size (10, or whatever
`setDefaultStyle('font-size', ...)` sets), so `1.75rem` is 17.5pt by default. `px` and `pt` are points. An element
with no line height uses `normal`. A different default can be set with `setDefaultStyle('line-height', '1.5')`, in
the same units.

### Spaces around inline elements

Text prints with the spaces the HTML has around inline elements such as `<strong>`, `<em>`, `<code>` and `<a>`:
`Click <strong>Create</strong> (top right)` prints `Click Create (top right)`, and `foo<b>bar</b>baz` prints
`foobarbaz`. Whitespace between block elements, list items and table cells adds nothing.

The parser lays text out in `Text\Stream` objects with exact spacing turned on. A stream built by hand keeps its
default, which adds a space after a run when the next run starts with a letter or a digit; call
`setExactSpacing()` on it to join its runs exactly as given instead.

### Boxes around inline elements

Inline elements (`<span>`, `<code>`, `<strong>`, `<a>` and so on) take `background-color`, `border-width`/
`border-color`, `padding` and `margin` as in a browser, so a label can be drawn as a chip:

```css
.method { background-color: #dff9f1; color: #1b6973; padding: 2px 4px; }
.label  { margin-right: 8px; }
```

Left and right padding, border and margin are space beside the text; the background and border are painted
around the text and its padding, one box per line where the element wraps, with the left padding on its first
line and the right padding on its last. Top and bottom padding grow the painted box but, as in a browser, don't
change the height of the line. A stream built by hand can add the same kind of space with
`Text\Stream::addSpace($width)`.

### Font weights and italic

`font-weight` takes `normal`, `bold`, a number from `100` to `900`, `bolder` or `lighter`, and `font-style` takes
`italic`, `oblique` or `normal`. Both are inherited, and `<strong>`, `<b>` and `<th>` are bold and `<em>` and
`<i>` italic by default. Styles set on `<html>` or `<body>`, such as `body { font-family: Brand-Regular; }`, are inherited by
the whole page, and selectors such as `body p` or `body > h1` match.

The parser picks the face of the font's family by name. The family is the font's name without a weight or style
after a `-` or `,`, so `Brand-Regular` and `Brand-SemiBold` are both in the `Brand` family. A face's name is the
family, then `-`, `,` or nothing, then the weight's name, then `Italic` or `Oblique` for italic:

| Weight | Names                         |
|--------|-------------------------------|
| 100    | Thin, Hairline                |
| 200    | ExtraLight, UltraLight        |
| 300    | Light                         |
| 400    | Regular, Normal, Book, Roman, or the family's name alone |
| 500    | Medium                        |
| 600    | SemiBold, DemiBold            |
| 700    | Bold                          |
| 800    | ExtraBold, UltraBold          |
| 900    | Black, Heavy                  |

So the standard fonts work as they are named - `Arial,BoldItalic`, `Courier-Oblique`, `Times-Bold` - and so does
a family of embedded fonts:

```php
foreach (['Regular', 'Medium', 'SemiBold', 'Bold', 'Italic'] as $face) {
    $document->addFont(new Font(__DIR__ . '/fonts/Brand-' . $face . '.ttf'));
}

$parser = new Parser($document);
$parser->parseCss('p { font-family: Brand-Regular; } strong { font-weight: 600; }');
```

An embedded font goes by the PostScript name inside its file, which can differ from the file name; `getName()`
on the `Font` gives it. `font-family` names a face the document has (or a standard font), which sets the family.
`font-weight` and `font-style` then choose the face, so `font-family: Brand-SemiBold` with the default weight gives
`Brand-Regular`.

When the family has no face of the weight, the nearest one is used, as CSS does it: for `600` to `900` the next
heavier face, then lighter ones; for `100` to `300` the next lighter face, then heavier ones; for `400` and `500`,
`500` or `400`, then lighter, then heavier. When it has no italic face, the upright one is used. A font with no
other faces, such as `Symbol`, is used as it is. An embedded font only switches to a standard font when none of the
faces embedded with it fits, so an embedded `Arial-Black` stays `Arial-Black` rather than becoming the standard
`Arial`.

### Images

An `<img>` is sized by its `width` or `height` attribute, or the CSS `width` or `height`, keeping its proportions.
A percentage width is of the space where the image sits: between the page margins, or less inside a list item,
callout or other indented block. `max-width` (in pixels or a percentage) shrinks a wider image, so this fits
screenshots to the page:

```css
img { max-width: 100%; }
```

An image without a `max-width` is drawn at its size, even past the margin. An image that doesn't fit in the space
left on a page moves to the top of the next one, and one taller than a whole page is shrunk to fit it. Its list
marker and any link to it move with it.

Sizing an image only changes its size on the page: its pixels are embedded as they are, so a large screenshot
shown small stays sharp.

### Tables

`<table>` elements are supported, including `colspan`/`rowspan`, and header rows (`<thead>`, or a row whose
cells are all `<th>`) that automatically repeat if the table splits across a page break. Column widths are
calculated from cell content, honoring an explicit CSS or HTML `width` first. The other columns share the rest
as in a browser: no column is narrower than its longest word (measured in its own font, so bold text gets the
room it needs), and the remaining space goes to the columns with the most text to fit.

A cell's text is laid out like a paragraph's: bold, italic, `<code>` and links show in it, and links in cells are
clickable. Cell text is left-aligned; `text-align` on a cell isn't applied. A block element inside a cell, such as
a `<p>` or a list, is laid out as part of the cell's text.

```php
$html = <<<HTML
<table>
<thead>
<tr><th>Item</th><th>Quantity</th><th>Price</th></tr>
</thead>
<tbody>
<tr><td colspan="2">Widgets (assorted)</td><td>$19.99</td></tr>
<tr><td rowspan="2">Bulk Order</td><td>100</td><td>$4.50</td></tr>
<tr><td>250</td><td>$4.00</td></tr>
</tbody>
</table>
HTML;

$css = <<<CSS
th { background-color: #dddddd; border-width: 1px; border-color: #333333; }
td { border-width: 1px; border-color: #333333; }
CSS;

$document = new Document();
$document->addFont(Font::ARIAL);
$page = $document->createPage(Page::LETTER);

$parser = new Parser($document);
$parser->parseHtml($html, __DIR__);
$parser->parseCss($css);
$parser->process();

Pdf::writeToFile($parser->document(), 'my-document.pdf');
```

`border-width`/`border-color`/`background-color` CSS properties work the same way on any element, not just
table cells (e.g. a bordered `<div>`). Given a PDF page's fixed size (unlike a browser's scrolling viewport),
a few limitations apply: no `border-collapse` (each cell's border is drawn independently), no nested tables,
and a single row/cell taller than a full page renders best-effort on that page rather than splitting across a
page break.

### Lists and indentation

Block elements nested inside other blocks (e.g. `<p>`s inside a `<div>`, `<article>` or `<li>`) are laid out as
blocks of their own, and any text between them is laid out as a block too. Nested blocks inherit their
container's font, size, weight, color and line height. `margin-left` and `padding-left` indent a block and
everything inside it (`margin-right` and `padding-right` do the same on the right), and the indent continues
across a page break.

`margin-top` and `margin-bottom` space blocks apart. As in CSS, adjacent vertical margins collapse: the space
between two blocks is the larger of the upper block's `margin-bottom` and the lower block's `margin-top`, not
their sum, and margins collapse through containers and lists (except a box with padding or a border - see
[Code blocks and callouts](#code-blocks-and-callouts)). A margin at the top of a page is dropped, as when
a browser prints. Paragraphs, headings and lists have default top and bottom margins, and an explicit `0` (e.g.
`p { margin-top: 0; }`) overrides them.

`<ul>` and `<ol>` lists are indented (`padding-left: 30px` by default), with each `<li>` laid out as its own
block and its marker placed on the item's first line. Lists can be nested, and an `<ol>` honors its `start`
attribute:

```php
$html = <<<HTML
<ol start="3">
    <li><p>Run the migration:</p>
        <ul>
            <li>Check the output for errors</li>
            <li>Then run <code>kettle serve</code></li>
        </ul>
    </li>
    <li>Open the application in a browser</li>
</ol>
HTML;

$parser = new Parser($document);
$parser->parseHtml($html, __DIR__);
$parser->process();
```

`<ol>` items are numbered (`1.`, `2.`, ...). `<ul>` items get a filled circle, then a hollow circle in a nested
list, then a square at the third level and below. Bullets are drawn as shapes, so they don't depend on the
font. The `list-style-type` CSS property overrides the marker, with these values supported: `disc`, `circle`,
`square`, `decimal` and `none`; any other value falls back to the default. A few limitations apply:

- A list nested inside another list has no margin above or below it, as in a browser, and CSS can't add one.
- Only `list-style-type` is read, not the `list-style` shorthand.
- `reversed` on `<ol>` and `value` on `<li>` aren't supported.
- An empty `<li>` takes no space, though it still uses up its number.

### Bookmarks from headings

The parser can turn headings into [bookmarks](#bookmarks). `setBookmarkHeadings()` sets the deepest heading
level that gets one (`0`, the default, turns them off):

```php
$parser = new Parser($document);
$parser->setBookmarkHeadings(3)   // <h1> to <h3>
    ->parseHtml($html, __DIR__);
$parser->process();
```

Each bookmark's title is the heading's text, and it jumps to the top of the heading, on the page the heading
lands on. A heading nests under the nearest heading of a higher level before it, so an `<h3>` straight after an
`<h1>` nests directly under the `<h1>`. Bookmarks are added to the document after any it already has, so
parsing several HTML files into one document builds one bookmark list across all of them. A heading with no
text, or one that holds block elements, gets no bookmark.

### Links

`<a href>` links in the HTML are clickable in the PDF:

- A URL (`https:`, `mailto:` or any other scheme) opens in the browser or mail program.
- `#name` jumps to the element with `id="name"`, or to an `<a name="name">`, in the same HTML.
- `other.html` and `other.html#name` jump to the start of another HTML file, or to an element in it, when that
  file is parsed into the same document.
- `/orders/creating-orders` and `/orders/creating-orders#totals` jump to a page parsed under that name, or to an
  element in it.

To link files to each other, parse them with one parser, calling `parseHtmlFile()` then `process()` for each:

```php
$parser = new Parser($document);
foreach (['index.html', 'install.html', 'config.html'] as $file) {
    $parser->parseHtmlFile(__DIR__ . '/site/' . $file);
    $parser->process();
}
```

HTML parsed from a string can be given a page name, as the third argument to `parseHtml()`. A link whose path
(the part before `#`) is exactly a page's name jumps to that page, so a site's own addresses work as links:

```php
$parser = new Parser($document);
foreach ($pages as $address => $html) {   // e.g. '/orders/creating-orders' => '<h1>Creating orders</h1>...'
    $parser->parseHtml($html, __DIR__ . '/site', $address);
    $parser->process();
}
```

From a file, a relative `href` can also mean another file, resolved against the folder of the file it's in.
When a page of that name and such a file are both parsed, the link goes to whichever is processed first, or to
the page if both already are when the link is made. A link can point at a page or file parsed after it, or at an
element further down. A jump puts the top of its target at the top of the viewer: for an element, the top of its
first content; for a page or file, the top of its first content. An `id` on an inline element jumps to the
paragraph it's in.

A link whose target is never found, such as a missing `id` or a file that isn't parsed into the document, stays
plain text, as does a `javascript:` link. HTML given as a string without a name, or read with `parseHtmlUri()`,
has no file name, so its `#name` links work, and its links to named pages, but not its links to files.

A link that wraps onto the next line or page is clickable on each, and so are links in table cells. Links in form
text aren't clickable, and in centred or right-aligned text a link's clickable area may be offset from its words.
No underline is added.

### Code blocks and callouts

Styles from a `<style>` block or stylesheet are matched as CSS matches them: descendant (`.note p`) and child
(`.note > p`) selectors, compound selectors (`p.tip`) and elements with several classes (`class="callout tip"`)
all apply. When several rules set the same property, the more specific one wins, then the later one, and an
inline `style` attribute wins over all of them.

Text is laid out as CSS `white-space` says. By default, whitespace in the source, newlines included, collapses
to single spaces, so HTML written across several lines reads as normal text. `<pre>` (`white-space: pre`) keeps
its lines and spacing instead: each newline starts a new line, and a tab moves to the next multiple of four
columns. A line too long for the page wraps rather than running off it. `<pre>` and `<code>` are set in Courier,
and `<pre>` at `10px` with a `13px` line height. The generic families `monospace`, `sans-serif` and `serif` map
to Courier, Arial and Times New Roman, alone or in a list such as `font-family: Menlo, monospace`.

A block with a `background-color`, a border, or top or bottom padding draws a box around all of its content:
its paragraphs, lists and code blocks. `padding` sets the space inside the box on each side, and `margin-right`
and `padding-right` narrow the content, as `margin-left` and `padding-left` already do. Margins inside a box
with top or bottom padding or a border stay inside it; they collapse through a box with only a background. A box
that crosses a page break is drawn in one piece per page. `<blockquote>` is indented on both sides by default.

```php
$html = <<<HTML
<style>
    .note { background-color: #eef4ff; border-width: 1px; border-color: #3366cc; padding: 10px 12px; }
    .note p { margin: 6px 0; }
</style>
<div class="note">
    <p><strong>Note:</strong> The migration must run first.</p>
    <pre><code>php kettle migrate:run
php kettle serve</code></pre>
</div>
HTML;

$parser = new Parser($document);
$parser->parseHtml($html, __DIR__);
$parser->process();
```

A few limitations apply:

- Inline `<code>` changes the font only; it has no background of its own.
- `white-space` supports `normal` and `pre`; any other value is treated as `normal`.
- In a table cell, `white-space: pre` applies when it's set on the cell itself (`<td style="white-space: pre;">`);
  a `<pre>` inside a cell is laid out as normal text.
- A form control's styles see its `<form>` and the elements above it, but not elements between the two.
- `@media` blocks are ignored.

### Form markup

**`<form>` markup is converted into real, interactive PDF form fields (AcroForms) automatically - there is
no opt-in flag to set.** This is a behavior change to be aware of if you are already parsing HTML that
happens to contain form markup: previously that markup was simply inert content and produced nothing, and
it will now produce visible, interactive widgets on the page.

Each control maps onto one of the manual [Forms](#forms) field types described above:

| HTML | Maps to | Notes |
|---|---|---|
| `input[type=text\|email\|password\|...]`, `textarea` | `Field\Text` | `type=password` → password field; `textarea` → multiline |
| `input[type=file]` | `Field\Text` | file-select field |
| `input[type=hidden]` | `Field\Text` | zero size, not placed in the page flow; value preserved |
| `input[type=checkbox]` | `Field\Button` | independent, not grouped |
| `input[type=radio]` | `Field\Button` (grouped) | inputs sharing the same `name` within a `<form>` become one true, grouped PDF radio field - see [Checkboxes and radio buttons](#checkboxes-and-radio-buttons) above |
| `select` | `Field\Choice` | `<option>` → a choice option; `multiple` attribute → multi-select; otherwise a combo box |
| `button`, `input[type=submit\|reset]` | `Field\Button` (push) | cosmetic only - renders (including its caption, from the button's own text or its `value` attribute) but performs no action, since Pop PDF has no JavaScript/HTTP-submission engine |
| any other/unrecognized `input[type]` | `Field\Text` | falls back rather than throwing |

A control's size comes from CSS (`width`/`height`, percentages resolved against the page) or the matching
HTML attribute (`size`, `rows`/`cols`) when present, falling back to a sane fixed default otherwise - the
same precedence `<img>` already uses. Border/background CSS on a control (`border-width`, `border-color`,
`background-color`) carries through automatically onto the compiled field's appearance, the same way it does
for boxed text and table cells.

A radio group whose options would otherwise straddle a page break is kept together on one page, whenever the
whole group fits within a single page's usable height - it forces a page break ahead of the group's first
option rather than splitting the group across two pages, since a split group would otherwise compile to two
separate, same-named top-level fields instead of one true group.

[Top](#pop-pdf)

