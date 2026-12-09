<?php

use App\Libraries\LyricsFormatter;
use CodeIgniter\Test\CIUnitTestCase;

/** @internal */
final class LyricsFormatterTest extends CIUnitTestCase
{
    public function testSplitsStanzasAndDetectsLabels(): void
    {
        $s = LyricsFormatter::parse("Verse 1\nLine A\nLine B\n\nChorus\nLine C\r\n\r\n\r\nLine D without label");
        $this->assertCount(3, $s);
        $this->assertSame('Verse 1', $s[0]['label']);
        $this->assertSame(['Line A', 'Line B'], $s[0]['lines']);
        $this->assertSame('Chorus', $s[1]['label']);
        $this->assertNull($s[2]['label']);
    }

    public function testIgnoresEmptyInput(): void
    {
        $this->assertSame([], LyricsFormatter::parse("  \n\n  "));
    }

    public function testPaginationKeepsStanzasTogetherAndNumbersThem(): void
    {
        $stanzas = [];
        for ($i = 0; $i < 8; $i++) {
            $stanzas[] = ['label' => 'Verse ' . ($i + 1), 'lines' => ['a', 'b', 'c', 'd']];
        }
        $pages = LyricsFormatter::paginate($stanzas, 16, 5);
        $this->assertGreaterThan(1, count($pages));
        $idx = [];
        foreach ($pages as $page) {
            foreach ($page as $s) { $idx[] = $s['idx']; }
        }
        $this->assertSame(range(1, 8), $idx);
    }
}
