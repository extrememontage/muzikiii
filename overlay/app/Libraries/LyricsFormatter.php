<?php

namespace App\Libraries;

/** Splits raw lyrics text into stanzas and booklet pages. Shared by the reader and the PDF generator. */
class LyricsFormatter
{
    private const LABEL = '/^\[?\s*(verse|chorus|bridge|refrain|intro|outro|pre-?chorus|tag|stanza|interlude|coda)\b[^\n]{0,24}?\]?:?$/i';

    /** @return array<int,array{label:?string,lines:string[]}> */
    public static function parse(string $content): array
    {
        $out = [];
        foreach (preg_split('/\n\s*\n/', str_replace(["\r\n", "\r"], "\n", trim($content))) as $block) {
            $lines = array_map('rtrim', explode("\n", trim($block, "\n")));
            $lines = array_values(array_filter($lines, static fn($l) => trim($l) !== ''));
            if (! $lines) {
                continue;
            }
            $label = null;
            if (preg_match(self::LABEL, trim($lines[0]))) {
                $label = trim(trim($lines[0]), '[]: ');
                array_shift($lines);
            }
            if ($lines || $label) {
                $out[] = ['label' => $label, 'lines' => $lines];
            }
        }

        return $out;
    }

    /** Groups stanzas into pages of at most $maxLines lines (the first page holds the title, so it gets less). */
    public static function paginate(array $stanzas, int $maxLines = 16, int $firstReserve = 5): array
    {
        $pages = [[]]; $used = 0; $cap = $maxLines - $firstReserve;
        foreach ($stanzas as $i => $s) {
            $cost = count($s['lines']) + 2;
            if ($used > 0 && $used + $cost > $cap) {
                $pages[] = []; $used = 0; $cap = $maxLines;
            }
            $pages[array_key_last($pages)][] = $s + ['idx' => $i + 1];
            $used += $cost;
        }

        return $pages;
    }
}
