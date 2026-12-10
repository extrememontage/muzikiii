<?php

namespace App\Libraries;

use Config\Database;
use RuntimeException;

/** Profile photos: re-encoded as a 256x256 JPEG (drops metadata and anything hidden in the upload) and stored in the database. */
class AvatarStorage
{
    public const MAX_BYTES = 2097152;
    public const SIZE      = 256;
    public const EXT       = ['jpg', 'jpeg', 'png', 'webp'];

    /** @return string JPEG bytes of the cropped, resized photo */
    public static function process(string $path): string
    {
        if (! function_exists('imagecreatefromstring')) {
            throw new RuntimeException('Photo upload needs the PHP GD extension, which is not installed on this server.');
        }
        $info = @getimagesize($path);
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw new RuntimeException('Please choose a JPG, PNG or WebP photo.');
        }
        if ($info[0] * $info[1] > 16000000) {
            throw new RuntimeException('That photo is too large (maximum about 16 megapixels).');
        }
        $src = @imagecreatefromstring((string) file_get_contents($path));
        if (! $src) {
            throw new RuntimeException('That file could not be read as a photo.');
        }
        $w = imagesx($src);
        $h = imagesy($src);
        $side = min($w, $h);
        $dst  = imagecreatetruecolor(self::SIZE, self::SIZE);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));   // transparent PNGs get a white background
        imagecopyresampled($dst, $src, 0, 0, intdiv($w - $side, 2), intdiv($h - $side, 2), self::SIZE, self::SIZE, $side, $side);
        ob_start();
        imagejpeg($dst, null, 85);
        $bytes = (string) ob_get_clean();
        imagedestroy($src);
        imagedestroy($dst);

        return $bytes;
    }

    public static function save(string $userId, string $jpeg): void
    {
        $db = Database::connect();
        $db->transStart();
        $db->query('DELETE FROM user_avatars WHERE user_id = ?', [$userId]);
        $db->query('INSERT INTO user_avatars (user_id, mime_type, file_data, checksum) VALUES (?, ?, ' . Dialect::fromHex('?') . ', ?)', [$userId, 'image/jpeg', bin2hex($jpeg), hash('sha256', $jpeg)]);
        $db->transComplete();
    }

    public static function remove(string $userId): void
    {
        Database::connect()->query('DELETE FROM user_avatars WHERE user_id = ?', [$userId]);
    }

    /** Version number for cache-busting the image URL, or null when the person has no photo. */
    public static function version(string $userId): ?int
    {
        try {
            $v = Database::connect()->query('SELECT updated_at FROM user_avatars WHERE user_id = ?', [$userId])->getRow('updated_at');
        } catch (\Throwable $e) {
            return null;
        }

        return $v ? (int) strtotime((string) $v) : null;
    }
}
