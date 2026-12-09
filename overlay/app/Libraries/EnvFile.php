<?php

namespace App\Libraries;

use InvalidArgumentException;

/**
 * Reads and updates individual keys of the application's .env file (used by the Super Admin System Settings).
 * Every change first copies the old file to writable/backups, and values are quoted so they parse back exactly.
 */
class EnvFile
{
    private string $path;

    public function __construct(?string $path = null)
    {
        $this->path = $path ?? ROOTPATH . '.env';
    }

    public function path(): string { return $this->path; }

    public function isWritable(): bool { return is_file($this->path) && is_writable($this->path); }

    public function get(string $key): ?string
    {
        foreach ($this->lines() as $line) {
            if ($this->matches($line, $key, $m)) {
                return self::unquote(rtrim($m[1]));
            }
        }

        return null;
    }

    /**
     * Sets keys (replacing the first active line, or appending). Returns the keys whose value actually changed.
     *
     * @param array<string,string> $pairs
     */
    public function update(array $pairs): array
    {
        foreach ($pairs as $k => $v) {
            if (! preg_match('/^[A-Za-z0-9_.]+$/', (string) $k) || preg_match('/[\r\n\0]|\$\{/', (string) $v)) {
                throw new InvalidArgumentException("Value for $k contains characters that cannot be stored in .env.");
            }
        }
        $lines   = $this->lines();
        $changed = [];
        foreach ($pairs as $key => $value) {
            $found = false;
            foreach ($lines as $i => $line) {
                if ($this->matches($line, $key, $m)) {
                    if (self::unquote(rtrim($m[1])) !== (string) $value) { $changed[] = $key; }
                    $lines[$i] = $key . ' = ' . self::quote((string) $value);
                    $found = true;
                    break;
                }
            }
            if (! $found) {
                $lines[] = $key . ' = ' . self::quote((string) $value);
                $changed[] = $key;
            }
        }
        if ($changed) {
            $this->backup();
            file_put_contents($this->path, implode("\n", $lines) . "\n", LOCK_EX);
        }

        return $changed;
    }

    /** @return string[] backup file names, newest first */
    public function backups(): array
    {
        $files = glob(WRITEPATH . 'backups/env-*.bak') ?: [];
        rsort($files);

        return array_map('basename', $files);
    }

    /** Puts the newest backup back in place (or the named one). */
    public function revert(?string $name = null): bool
    {
        $name ??= $this->backups()[0] ?? null;
        if (! $name || ! preg_match('/^env-\d{8}-\d{6}\.bak$/', $name) || ! is_file(WRITEPATH . 'backups/' . $name)) {
            return false;
        }
        $content = (string) file_get_contents(WRITEPATH . 'backups/' . $name);
        $this->backup();

        return file_put_contents($this->path, $content, LOCK_EX) !== false;
    }

    public static function quote(string $v): string
    {
        if ($v === '' || preg_match('/^[A-Za-z0-9_.:\/@+,-]+$/', $v)) {
            return $v;
        }

        return '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $v) . '"';
    }

    public static function unquote(string $raw): string
    {
        $raw = trim($raw);
        if ($raw === '' || ($raw[0] !== '"' && $raw[0] !== "'")) {
            return trim(explode(' #', $raw, 2)[0]);
        }
        $q = $raw[0]; $out = '';
        for ($i = 1, $n = strlen($raw); $i < $n; $i++) {
            $c = $raw[$i];
            if ($c === '\\' && $i + 1 < $n) { $out .= $raw[++$i]; continue; }
            if ($c === $q) { break; }
            $out .= $c;
        }

        return $out;
    }

    private function lines(): array
    {
        return is_file($this->path) ? preg_split('/\r?\n/', rtrim((string) file_get_contents($this->path), "\r\n")) : [];
    }

    private function matches(string $line, string $key, &$m = null): bool
    {
        $t = ltrim($line);

        return $t !== '' && $t[0] !== '#' && preg_match('/^' . preg_quote($key, '/') . '\s*=\s*(.*)$/', $t, $m) === 1;
    }

    private function backup(): void
    {
        if (! is_file($this->path)) {
            return;
        }
        $dir = WRITEPATH . 'backups';
        if (! is_dir($dir)) { @mkdir($dir, 0700, true); }
        // Names must sort chronologically: always strictly newer than the newest existing backup.
        $t = time();
        $newest = $this->backups()[0] ?? null;
        if ($newest && ($d = \DateTime::createFromFormat('Ymd-His', substr($newest, 4, 15)))) {
            $t = max($t, $d->getTimestamp() + 1);
        }
        $file = $dir . '/env-' . date('Ymd-His', $t) . '.bak';
        if (@copy($this->path, $file)) { @chmod($file, 0600); }
        foreach (array_slice($this->backups(), 5) as $old) { @unlink($dir . '/' . $old); }
    }
}
