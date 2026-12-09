<?php

use App\Libraries\LyricsFormatter;
use App\Libraries\PdfGenerator;
use CodeIgniter\Test\CIUnitTestCase;

/** @internal */
final class PdfGeneratorTest extends CIUnitTestCase
{
    private function build(int $verses): string
    {
        $text = '';
        for ($i = 1; $i <= $verses; $i++) {
            $text .= "Verse $i\nThe river (runs) slowly past the \\ old mill\nAnd the evening bells ring out\nA line with accents: café, mañana\nOne more line for length\n\n";
        }

        return (new PdfGenerator())->lyrics('A Test Hymn (with brackets)', ['Composer: Test', 'Category: Hymns'], LyricsFormatter::parse($text));
    }

    public function testHasValidEnvelope(): void
    {
        $pdf = $this->build(2);
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringEndsWith('%%EOF', $pdf);
    }

    public function testCrossReferenceOffsetsPointAtObjects(): void
    {
        $pdf = $this->build(2);
        $this->assertSame(1, preg_match('/startxref\n(\d+)\n%%EOF$/', $pdf, $m));
        $this->assertSame('xref', substr($pdf, (int) $m[1], 4));
        preg_match_all('/^(\d{10}) 00000 n $/m', $pdf, $offsets);
        $this->assertNotEmpty($offsets[1]);
        foreach ($offsets[1] as $n => $off) {
            $this->assertMatchesRegularExpression('/^' . ($n + 1) . ' 0 obj/', substr($pdf, (int) $off, 12));
        }
    }

    public function testLongLyricsSpanMultiplePages(): void
    {
        $this->assertGreaterThan(1, preg_match_all('/\/Type\/Page\//', $this->build(30)));
        $this->assertSame(1, preg_match_all('/\/Type\/Page\//', $this->build(1)));
    }
}
