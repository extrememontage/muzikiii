<?php

namespace App\Controllers;

use App\Models\CategoryModel;
use App\Models\MusicModel;
use Config\Database;
use Throwable;

class Home extends BaseController
{
    public function index(): string
    {
        $music = new MusicModel();
        $ids   = array_slice((array) session()->get('recent_ids'), 0, 4);

        return view('home/index', [
            'title'      => 'Discover, Read & Download Music Lyrics',
            'featured'   => $music->featured(4),
            'popular'    => $music->popular(4),
            'recent'     => $music->recent(4),
            'viewed'     => $music->byIds($ids),
            'categories' => (new CategoryModel())->withCounts(),
        ]);
    }

    /** Verifies the database connection (and the PostgreSQL extensions when that driver is used). */
    public function health()
    {
        try {
            $db = Database::connect();
            if ($db->DBDriver === 'Postgre') {
                $ver  = $db->query('SELECT version() AS v')->getRow()->v;
                $exts = array_column($db->query("SELECT extname FROM pg_extension WHERE extname IN ('pgcrypto','pg_trgm','unaccent')")->getResultArray(), 'extname');
                $ok   = count($exts) === 3;
            } else {
                $ver  = $db->query('SELECT VERSION() AS v')->getRow()->v;
                $exts = [];
                $ok   = true;
            }

            $body = ['status' => $ok ? 'ok' : 'missing_extensions', 'release' => (new \App\Libraries\Release())->id() ?? 'dev'];
            if (ENVIRONMENT !== 'production') {
                $body += ['driver' => $db->DBDriver, 'version' => $ver, 'extensions' => $exts];
            }

            return $this->response->setStatusCode($ok ? 200 : 503)->setJSON($body);
        } catch (Throwable $e) {
            log_message('error', 'Health check failed: ' . $e->getMessage());

            return $this->response->setStatusCode(503)->setJSON(['status' => 'db_error']);
        }
    }
}
