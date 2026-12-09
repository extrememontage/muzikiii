<?php

namespace App\Libraries;

/**
 * Knows which build is on disk (the RELEASE file written by scripts/build-release.sh) and which build the
 * database was last migrated for (writable/deployed-release). A difference means "an update was deployed".
 * Development checkouts have no RELEASE file, so nothing here ever triggers for them.
 */
class Release
{
    private string $file;
    private string $dir;

    public function __construct(?string $root = null, ?string $writable = null)
    {
        $root           = rtrim($root ?? ROOTPATH, '/\\');
        $this->dir      = rtrim($writable ?? WRITEPATH, '/\\');
        $this->file     = $root . DIRECTORY_SEPARATOR . 'RELEASE';
    }

    /** Identifier of the code on disk (first line of RELEASE), or null for a development checkout. */
    public function id(): ?string
    {
        if (! is_file($this->file)) {
            return null;
        }
        $id = trim((string) strtok((string) file_get_contents($this->file), "\n"));

        return preg_match('/^[A-Za-z0-9._-]{1,64}$/', $id) ? $id : null;
    }

    public function deployed(): ?string
    {
        $f = $this->dir . DIRECTORY_SEPARATOR . 'deployed-release';

        return is_file($f) ? trim((string) file_get_contents($f)) : null;
    }

    /** True when new code arrived that the database has not been prepared for yet. */
    public function pending(): bool
    {
        $id = $this->id();

        return $id !== null && $id !== $this->deployed();
    }

    /** At most one attempt per $seconds, so a failing migration cannot be retried on every request. */
    public function throttled(int $seconds = 300): bool
    {
        $f = $this->dir . DIRECTORY_SEPARATOR . 'deploy-attempt';

        return is_file($f) && (time() - (int) filemtime($f)) < $seconds;
    }

    public function touchAttempt(): void
    {
        @touch($this->dir . DIRECTORY_SEPARATOR . 'deploy-attempt');
    }

    public function markDeployed(): void
    {
        $id = $this->id();
        if ($id !== null) {
            file_put_contents($this->dir . DIRECTORY_SEPARATOR . 'deployed-release', $id . "\n", LOCK_EX);
        }
    }

    public function lockPath(): string
    {
        return $this->dir . DIRECTORY_SEPARATOR . 'deploy.lock';
    }
}
