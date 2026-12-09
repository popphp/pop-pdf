<?php

namespace Pop\Pdf\Test\Build\Html;

use Pop\Pdf\Build\Html\FontFace;
use Pop\Pdf\Document;
use PHPUnit\Framework\TestCase;

class FontFaceTest extends TestCase
{

    public function testWeightKeywordsAndNumbers()
    {
        $this->assertSame(400, FontFace::weight('normal'));
        $this->assertSame(700, FontFace::weight('bold'));
        $this->assertSame(600, FontFace::weight('600'));
        $this->assertSame(600, FontFace::weight('550'));
        $this->assertSame(900, FontFace::weight('1000'));
        $this->assertSame(100, FontFace::weight(40));
        $this->assertSame(700, FontFace::weight('bolder', 400));
        $this->assertSame(900, FontFace::weight('bolder', 700));
        $this->assertSame(400, FontFace::weight('bolder', 300));
        $this->assertSame(100, FontFace::weight('lighter', 400));
        $this->assertSame(400, FontFace::weight('lighter', 700));
        $this->assertSame(700, FontFace::weight('lighter', 900));
        $this->assertSame(400, FontFace::weight('bogus', 400));   // unknown: keeps the inherited weight
        $this->assertSame(700, FontFace::weight('bogus', 700));
    }

    public function testBoldStandardFaces()
    {
        $doc = new Document();
        $this->assertSame('Arial,Bold', FontFace::resolve($doc, 'Arial', 700, false));
        $this->assertSame('Courier-Bold', FontFace::resolve($doc, 'Courier', 700, false));
        $this->assertSame('CourierNew,Bold', FontFace::resolve($doc, 'CourierNew', 700, false));
        $this->assertSame('Times-Bold', FontFace::resolve($doc, 'Times-Roman', 700, false));
        $this->assertSame('TimesNewRoman,Bold', FontFace::resolve($doc, 'TimesNewRoman', 700, false));
        $this->assertSame('Arial', FontFace::resolve($doc, 'Arial,Bold', 400, false));
        $this->assertTrue($doc->hasFont('Courier-Bold'));
    }

    public function testItalicStandardFaces()
    {
        $doc = new Document();
        $this->assertSame('Arial,Italic', FontFace::resolve($doc, 'Arial', 400, true));
        $this->assertSame('Arial,BoldItalic', FontFace::resolve($doc, 'Arial', 700, true));
        $this->assertSame('Courier-Oblique', FontFace::resolve($doc, 'Courier', 400, true));
        $this->assertSame('Helvetica-BoldOblique', FontFace::resolve($doc, 'Helvetica', 700, true));
        $this->assertSame('Times-Italic', FontFace::resolve($doc, 'Times-Roman', 400, true));
        $this->assertSame('Symbol', FontFace::resolve($doc, 'Symbol', 700, true));   // no faces: unchanged
    }

    public function testNamedWeightFaces()
    {
        $doc = $this->docWithFaces(['Brand-Regular', 'Brand-Medium', 'Brand-SemiBold', 'Brand-Bold', 'Brand-RegularItalic']);
        $this->assertSame('Brand-SemiBold', FontFace::resolve($doc, 'Brand-Regular', 600, false));
        $this->assertSame('Brand-Medium', FontFace::resolve($doc, 'Brand-Regular', 500, false));
        $this->assertSame('Brand-Regular', FontFace::resolve($doc, 'Brand-Bold', 400, false));
        $this->assertSame('Brand-RegularItalic', FontFace::resolve($doc, 'Brand-SemiBold', 400, true));
    }

    public function testWeightFallsBackToNearestFace()
    {
        $doc = $this->docWithFaces(['Pair-Regular', 'Pair-Bold']);
        $this->assertSame('Pair-Bold', FontFace::resolve($doc, 'Pair-Regular', 600, false));
        $this->assertSame('Pair-Regular', FontFace::resolve($doc, 'Pair-Regular', 500, false));
        $this->assertSame('Pair-Regular', FontFace::resolve($doc, 'Pair-Regular', 300, false));
        $this->assertSame('Pair-Bold', FontFace::resolve($doc, 'Pair-Regular', 900, false));
        $this->assertSame('Pair-Bold', FontFace::resolve($doc, 'Pair-Regular', 700, true));   // no italic: upright
    }

    public function testUnmatchedFontIsUnchanged()
    {
        $doc = $this->docWithFaces(['Solo']);
        $this->assertSame('Solo', FontFace::resolve($doc, 'Solo', 700, true));
    }

    public function testEmbeddedFaceIsNotSwappedForAStandardOne()
    {
        $doc = $this->docWithFaces(['Arial-Black']);
        $this->assertSame('Arial-Black', FontFace::resolve($doc, 'Arial-Black', 400, false));
        $this->assertSame('Arial-Black', FontFace::resolve($doc, 'Arial-Black', 700, true));
        $this->assertFalse($doc->hasFont('Arial,Bold'));
    }

    public function testStandardFontKeepsStandardFacesBesideAnEmbeddedOne()
    {
        $doc = $this->docWithFaces(['Arial-Black']);
        $this->assertSame('Arial,Bold', FontFace::resolve($doc, 'Arial', 700, false));
        $this->assertSame('Arial', FontFace::resolve($doc, 'Arial', 400, false));
    }

    /**
     * A real document holding a real font file under each of the given face names - Pop has
     * no way to rename a font, and the face lookup only goes by name
     */
    public static function docWithFaces(array $names): Document
    {
        $doc = new class extends Document {
            public function withFaces(array $names): static
            {
                foreach ($names as $name) {
                    $this->fonts[$name] = new Document\Font(__DIR__ . '/../../tmp/fonts/times.ttf');
                }
                return $this;
            }
        };
        return $doc->withFaces($names);
    }

}
