<?php

namespace App\Libraries;

/** Dependency-free A4 PDF writer for lyrics booklets (Times fonts, WinAnsi text, page numbers). */
class PdfGenerator
{
    private const W = 595.28, H = 841.89, ML = 72.0, TOP = 770.0, BOTTOM = 90.0;

    public function lyrics(string $title, array $metaLines, array $stanzas): string
    {
        $pages = []; $ops = ''; $y = self::TOP;
        $flush = function () use (&$pages, &$ops, &$y) { $pages[] = $ops; $ops = ''; $y = self::TOP; };
        $need  = function (float $h) use (&$y, $flush) { if ($y - $h < self::BOTTOM) { $flush(); } };

        foreach (explode("\n", wordwrap(mb_strtoupper($title), 34, "\n", true)) as $l) {
            $ops .= $this->text($l, 'F2', 22, $y, true); $y -= 30;
        }
        foreach ($metaLines as $m) {
            $ops .= $this->text($m, 'F3', 11, $y, true); $y -= 16;
        }
        $y -= 4; $ops .= sprintf("0.6 w %.2f %.2f m %.2f %.2f l S\n", self::ML, $y, self::W - self::ML, $y); $y -= 28;

        foreach ($stanzas as $s) {
            $need(($s['label'] ? 22 : 0) + 19 * count($s['lines']));
            if ($s['label']) { $ops .= $this->text($s['label'], 'F3', 12, $y); $y -= 22; }
            foreach ($s['lines'] as $line) {
                foreach (explode("\n", wordwrap($line, 72, "\n", true)) as $part) {
                    $need(19); $ops .= $this->text($part, 'F1', 13, $y); $y -= 19;
                }
            }
            $y -= 14;
        }
        $pages[] = $ops;

        return $this->build($pages);
    }

    private function text(string $s, string $font, int $size, float $y, bool $center = false): string
    {
        $x = $center ? max(self::ML, (self::W - mb_strlen($s) * $size * 0.46) / 2) : self::ML;

        return sprintf("BT /%s %d Tf %.2f %.2f Td (%s) Tj ET\n", $font, $size, $x, $y, $this->esc($s));
    }

    private function esc(string $s): string
    {
        $s = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $s) ?: preg_replace('/[^\x20-\x7E]/', '', $s);

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $s);
    }

    private function build(array $pages): string
    {
        $n = count($pages); $obj = [];
        $kids = implode(' ', array_map(static fn($i) => (6 + $i * 2) . ' 0 R', array_keys($pages)));
        $obj[1] = '<</Type/Catalog/Pages 2 0 R>>';
        $obj[2] = "<</Type/Pages/Kids[$kids]/Count $n>>";
        foreach ([3 => 'Times-Roman', 4 => 'Times-Bold', 5 => 'Times-Italic'] as $k => $f) {
            $obj[$k] = "<</Type/Font/Subtype/Type1/BaseFont/$f/Encoding/WinAnsiEncoding>>";
        }
        foreach ($pages as $i => $content) {
            $content .= $this->text('- ' . ($i + 1) . ' -', 'F1', 10, 50, true);
            $pn = 6 + $i * 2;
            $obj[$pn]     = sprintf('<</Type/Page/Parent 2 0 R/MediaBox[0 0 %.2f %.2f]/Contents %d 0 R/Resources<</Font<</F1 3 0 R/F2 4 0 R/F3 5 0 R>>>>>>', self::W, self::H, $pn + 1);
            $obj[$pn + 1] = '<</Length ' . strlen($content) . ">>\nstream\n$content\nendstream";
        }
        ksort($obj);
        $pdf = "%PDF-1.4\n"; $xref = [];
        foreach ($obj as $id => $body) { $xref[$id] = strlen($pdf); $pdf .= "$id 0 obj\n$body\nendobj\n"; }
        $start = strlen($pdf); $cnt = count($obj) + 1;
        $pdf .= "xref\n0 $cnt\n0000000000 65535 f \n";
        foreach ($xref as $off) { $pdf .= sprintf("%010d 00000 n \n", $off); }

        return $pdf . "trailer\n<</Size $cnt/Root 1 0 R>>\nstartxref\n$start\n%%EOF";
    }
}
