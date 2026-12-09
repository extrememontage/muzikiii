<?php

namespace App\Controllers\Admin;

use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

class Featured extends AdminBase
{
    public function index(): string
    {
        $db = Database::connect();

        return view('admin/featured/index', ['title' => 'Featured Music',
            'featured'  => $db->query("SELECT m.id, m.title, c.name AS composer, m.download_count FROM music m LEFT JOIN composers c ON c.id = m.composer_id WHERE m.is_featured = TRUE AND m.deleted_at IS NULL ORDER BY (m.published_at IS NULL), m.published_at DESC")->getResultArray(),
            'available' => $db->query("SELECT id, title FROM music WHERE status = 'published' AND NOT is_featured AND deleted_at IS NULL ORDER BY title LIMIT 500")->getResultArray()]);
    }

    public function add(): ResponseInterface
    {
        $id = (string) $this->request->getPost('music_id');
        if (! preg_match(self::UUID, $id)) {
            return $this->done(false, 'Choose a song.', null, ['music_id' => 'Choose a song.'], 422);
        }
        Database::connect()->query("UPDATE music SET is_featured = true WHERE id = ? AND status = 'published' AND deleted_at IS NULL", [$id]);
        $this->log('admin.music.feature', 'music', $id);

        return $this->done(true, 'Added to featured music.', '/admin/featured');
    }
}
