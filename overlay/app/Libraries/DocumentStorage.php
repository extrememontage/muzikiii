<?php

namespace App\Libraries;

use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use RuntimeException;

/** Stores and streams documents kept in PostgreSQL BYTEA columns. */
class DocumentStorage
{
    public const MAX_BYTES = 20971520; // 20 MB (matches the DB CHECK constraint)
    public const CHUNK     = 262144;   // 256 KB per read when streaming

    /** extension => [canonical content type, accepted detected MIME types] */
    public const TYPES = [
        'pdf'  => ['application/pdf', ['application/pdf']],
        'doc'  => ['application/msword', ['application/msword', 'application/vnd.ms-office', 'application/CDFV2', 'application/x-ole-storage']],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip']],
        'odt'  => ['application/vnd.oasis.opendocument.text', ['application/vnd.oasis.opendocument.text', 'application/zip']],
        'txt'  => ['text/plain; charset=UTF-8', ['text/plain']],
        'jpg'  => ['image/jpeg', ['image/jpeg']],
        'jpeg' => ['image/jpeg', ['image/jpeg']],
        'png'  => ['image/png', ['image/png']],
    ];
    public const INLINE = ['pdf', 'jpg', 'jpeg', 'png', 'txt'];
    public const STAFF  = ['super_admin', 'administrator', 'editor'];

    /** Visibility levels the current visitor may list. */
    public static function visibilitiesFor(): array
    {
        if (! session()->get('user_id')) {
            return ['public'];
        }

        return array_intersect((array) session()->get('roles'), self::STAFF) ? ['public', 'members', 'private'] : ['public', 'members'];
    }

    /** Document metadata plus music status (never selects file_data). */
    public function findForAccess(string $id): ?array
    {
        return Database::connect()->query(
            'SELECT d.id, d.music_id, d.document_title, d.original_filename, d.file_extension, d.checksum, d.visibility, d.uploaded_by,
                    m.status AS music_status, m.slug AS music_slug, m.uploaded_by AS music_owner
               FROM music_documents d JOIN music m ON m.id = d.music_id
              WHERE d.id = ? AND d.deleted_at IS NULL AND m.deleted_at IS NULL', [$id]
        )->getRowArray() ?: null;
    }

    /** @return string 'ok' | 'login' (needs sign-in) | 'deny' */
    public function authorize(array $doc): string
    {
        $uid = session()->get('user_id');
        if ($uid && (array_intersect((array) session()->get('roles'), self::STAFF) || $uid === $doc['uploaded_by'] || $uid === $doc['music_owner'])) {
            return 'ok';
        }
        if ($doc['music_status'] !== 'published') {
            return 'deny';
        }

        return match ($doc['visibility']) {
            'public'  => 'ok',
            'members' => $uid ? 'ok' : 'login',
            default   => $uid ? 'deny' : 'login',
        };
    }

    /** Streams BYTEA in chunks so large files are never fully loaded into memory. Ends the request. */
    public function stream(array $doc, bool $inline, ResponseInterface $response): never
    {
        $db   = Database::connect();
        $size = (int) $db->query('SELECT octet_length(file_data) AS n FROM music_documents WHERE id = ?', [$doc['id']])->getRow('n');
        $ext  = $doc['file_extension'];
        $inline = $inline && in_array($ext, self::INLINE, true);
        $ascii  = preg_replace('/[^A-Za-z0-9._-]+/', '_', $doc['original_filename']) ?: 'document.' . $ext;

        $response->setHeader('Content-Type', self::TYPES[$ext][0] ?? 'application/octet-stream')
            ->setHeader('Content-Length', (string) $size)
            ->setHeader('Content-Disposition', ($inline ? 'inline' : 'attachment') . "; filename=\"$ascii\"; filename*=UTF-8''" . rawurlencode($doc['original_filename']))
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, max-age=300')
            ->sendHeaders();

        while (ob_get_level()) {
            ob_end_clean();
        }
        for ($off = 1; $off <= $size; $off += self::CHUNK) {
            $row = $db->query('SELECT substring(file_data FROM ? FOR ?) AS c FROM music_documents WHERE id = ?', [$off, self::CHUNK, $doc['id']])->getRowArray();
            echo Dialect::blob($row['c']);
            flush();
            if (connection_aborted()) {
                break;
            }
        }
        exit;
    }

    /** Copies a document into a local file (used for ZIP packaging). */
    public function copyTo(string $id, string $path): void
    {
        $db = Database::connect();
        $size = (int) $db->query('SELECT octet_length(file_data) AS n FROM music_documents WHERE id = ?', [$id])->getRow('n');
        $fh = fopen($path, 'wb');
        for ($off = 1; $off <= $size; $off += self::CHUNK) {
            $row = $db->query('SELECT substring(file_data FROM ? FOR ?) AS c FROM music_documents WHERE id = ?', [$off, self::CHUNK, $id])->getRowArray();
            fwrite($fh, Dialect::blob($row['c']));
        }
        fclose($fh);
    }

    /**
     * Validates and stores an uploaded file (used by Phase 7 uploads). Returns the new document id.
     * $meta: music_id, document_title, description, document_type, visibility, uploaded_by.
     */
    public function saveDocument(array $meta, string $tmpPath, string $originalName): string
    {
        [$ext, $mime, $size, $sum] = $this->inspect($tmpPath, $originalName);
        helper('uuid');
        $id = uuid_v4();
        $db = Database::connect();
        $db->transStart();
        $db->query("INSERT INTO music_documents (id, music_id, document_title, description, original_filename, mime_type, file_extension, file_size, file_data, checksum, document_type, visibility, uploaded_by)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, '', ?, ?, ?, ?)",
            [$id, $meta['music_id'], $meta['document_title'], $meta['description'] ?? null, mb_substr(basename($originalName), 0, 255), $mime, $ext, $size, $sum,
                $meta['document_type'] ?? 'other', $meta['visibility'] ?? 'public', $meta['uploaded_by'] ?? null]);
        $this->appendChunks('music_documents', $id, $tmpPath);
        $db->transComplete();

        return $id;
    }

    /** Validates extension, size and real content type; returns [ext, mime, size, sha256]. */
    public function inspect(string $tmpPath, string $originalName, ?array $onlyExt = null): array
    {
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (! isset(self::TYPES[$ext]) || ($onlyExt && ! in_array($ext, $onlyExt, true))) {
            throw new RuntimeException('File type .' . $ext . ' is not allowed.');
        }
        $size = filesize($tmpPath);
        if (! $size || $size > self::MAX_BYTES) {
            throw new RuntimeException('File must be between 1 byte and 20 MB.');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmpPath);
        if (! in_array($mime, self::TYPES[$ext][1], true)) {
            throw new RuntimeException('File content does not match its extension.');
        }
        if (in_array($ext, ['jpg', 'jpeg', 'png'], true) && ! @getimagesize($tmpPath)) {
            throw new RuntimeException('Invalid image file.');
        }

        return [$ext, $mime, $size, hash_file('sha256', $tmpPath)];
    }

    /** Appends a file to a BYTEA column in 1 MB pieces so memory stays low. */
    public function appendChunks(string $table, string $id, string $path): void
    {
        if (! in_array($table, ['music_documents', 'music_images'], true)) {
            throw new RuntimeException('Invalid table.');
        }
        $db = Database::connect();
        $fh = fopen($path, 'rb');
        while (! feof($fh) && ($buf = fread($fh, 1048576)) !== false && $buf !== '') {
            $db->query("UPDATE $table SET file_data = " . Dialect::appendHex('file_data') . ' WHERE id = ?', [bin2hex($buf), $id]);
        }
        fclose($fh);
    }

    /** Stores a cover image (JPG/PNG, max 5 MB), replacing any existing cover. Returns the image id. */
    public function saveImage(string $musicId, string $tmpPath, string $originalName, ?string $uploader): string
    {
        [$ext, $mime, $size, $sum] = $this->inspect($tmpPath, $originalName, ['jpg', 'jpeg', 'png']);
        if ($size > 5242880) {
            throw new RuntimeException('Cover image must be 5 MB or smaller.');
        }
        $src = $this->cleanImage($tmpPath, $ext);
        if ($src !== $tmpPath) {
            $size = (int) filesize($src);
            $sum  = hash_file('sha256', $src);
            $mime = $ext === 'png' ? 'image/png' : 'image/jpeg';
        }
        helper('uuid');
        $id = uuid_v4();
        $db = Database::connect();
        $db->transStart();
        $db->query("UPDATE music_images SET deleted_at = now() WHERE music_id = ? AND kind = 'cover' AND deleted_at IS NULL", [$musicId]);
        $db->query("INSERT INTO music_images (id, music_id, kind, original_filename, mime_type, file_extension, file_size, file_data, checksum, uploaded_by)
                    VALUES (?, ?, 'cover', ?, ?, ?, ?, '', ?, ?)", [$id, $musicId, mb_substr(basename($originalName), 0, 255), $mime, $ext, $size, $sum, $uploader]);
        $this->appendChunks('music_images', $id, $src);
        $db->transComplete();
        if ($src !== $tmpPath) {
            @unlink($src);
        }

        return $id;
    }

    /** Replaces the file of an existing document, keeping its title, type and visibility. */
    public function replaceDocument(string $id, string $tmpPath, string $originalName): void
    {
        [$ext, $mime, $size, $sum] = $this->inspect($tmpPath, $originalName);
        $db = Database::connect();
        $db->transStart();
        $db->query("UPDATE music_documents SET original_filename = ?, mime_type = ?, file_extension = ?, file_size = ?, file_data = '', checksum = ?, download_count = 0 WHERE id = ?",
            [mb_substr(basename($originalName), 0, 255), $mime, $ext, $size, $sum, $id]);
        $this->appendChunks('music_documents', $id, $tmpPath);
        $db->transComplete();
    }

    /**
     * Re-encodes an uploaded image with GD so metadata (EXIF, GPS) and anything hidden in the file is dropped.
     * Returns the path of a new temporary file, or the original path when GD is not installed.
     */
    public function cleanImage(string $path, string $ext): string
    {
        if (! function_exists('imagecreatefromstring')) {
            return $path;
        }
        $info = @getimagesize($path);
        if (! $info || $info[0] * $info[1] > 25000000) {
            throw new RuntimeException('Image dimensions are too large (maximum about 25 megapixels).');
        }
        $img = @imagecreatefromstring((string) file_get_contents($path));
        if (! $img) {
            throw new RuntimeException('Invalid image file.');
        }
        $out = tempnam(sys_get_temp_dir(), 'img');
        if ($ext === 'png') {
            imagesavealpha($img, true);
            imagepng($img, $out, 6);
        } else {
            imagejpeg($img, $out, 88);
        }
        imagedestroy($img);

        return $out;
    }
}
