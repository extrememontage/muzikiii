<?php

/** Emoji + gradient used when a song has no cover image. */
function category_style(?string $name): array
{
    return match ($name) {
        'Gospel'       => ['🕊️', '#1677D2,#16A879'],
        'Hymns'        => ['🎼', '#0B2545,#1677D2'],
        'Worship'      => ['🙌', '#16A879,#1677D2'],
        'Traditional'  => ['🪘', '#1d6e5a,#0B2545'],
        'Contemporary' => ['🎧', '#1677D2,#6a5acd'],
        'Choir Music'  => ['🎶', '#0B2545,#16A879'],
        'Instrumental' => ['🎹', '#2a5d9f,#16A879'],
        default        => ['📜', '#4a6a8a,#1677D2'],
    };
}

function pg_bool(mixed $v): bool
{
    return in_array($v, [true, 't', 'true', '1', 1], true);
}

function human_size(int $bytes): string
{
    return $bytes >= 1048576 ? round($bytes / 1048576, 1) . ' MB' : max(1, (int) round($bytes / 1024)) . ' KB';
}

/** Site setting from the website_settings table (cached per request). */
function setting(string $key, mixed $default = null): mixed
{
    static $all = null;
    if ($all === null) {
        $all = [];
        try {
            foreach (\Config\Database::connect()->query('SELECT setting_key, setting_value FROM website_settings')->getResultArray() as $r) {
                $all[$r['setting_key']] = json_decode($r['setting_value'], true);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Settings unavailable: ' . $e->getMessage());
        }
    }

    return $all[$key] ?? $default;
}

/** Turns plain page text into safe HTML: blank-line paragraphs and "## " headings. */
function render_page_body(string $text): string
{
    $out = '';
    foreach (preg_split('/\n\s*\n/', trim(str_replace("\r", '', $text))) as $block) {
        $block = trim($block);
        if ($block === '') {
            continue;
        }
        $out .= str_starts_with($block, '## ') ? '<h2 class="h4 mt-4">' . esc(substr($block, 3)) . '</h2>' : '<p>' . nl2br(esc($block)) . '</p>';
    }

    return $out;
}

/** Round profile photo, or a coloured circle with the first letter when the person has no photo. */
function avatar_tag(string $name, ?string $userId = null, ?int $version = null, int $size = 32, string $class = ''): string
{
    $px = (int) $size;
    if ($userId && $version) {
        return '<img class="avatar ' . esc($class, 'attr') . '" src="' . esc(site_url('avatar/' . $userId) . '?v=' . $version, 'attr') . '" width="' . $px . '" height="' . $px . '" alt="">';
    }
    $letter = mb_strtoupper(mb_substr(trim($name) !== '' ? trim($name) : '?', 0, 1));

    return '<span class="avatar avatar-i ' . esc($class, 'attr') . '" style="width:' . $px . 'px;height:' . $px . 'px;font-size:' . round($px * 0.45) . 'px">' . esc($letter) . '</span>';
}

/** Photo of the signed-in person (from the session). */
function my_avatar(int $size = 32, string $class = ''): string
{
    return avatar_tag((string) session()->get('name'), session()->get('user_id'), session()->get('avatar_v'), $size, $class);
}
