<?php

namespace App\Controllers;

use App\Libraries\Dialect;
use App\Libraries\DocumentStorage;
use App\Models\CategoryModel;
use App\Models\DocumentModel;
use App\Models\LyricsModel;
use App\Models\MusicModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

class Music extends BaseController
{
    public function index()
    {
        return $this->listing('Music Library', null);
    }

    public function category(string $slug)
    {
        $cat = (new CategoryModel())->where('slug', $slug)->where('is_active', true)->first() ?? throw PageNotFoundException::forPageNotFound();

        return $this->listing($cat['name'], $slug, $cat['description'] ?? null);
    }

    private function listing(string $title, ?string $category, ?string $desc = null)
    {
        $f = [
            'q'        => mb_substr(trim((string) $this->request->getGet('q')), 0, 100),
            'category' => $category ?? ($this->request->getGet('category') ?: null),
            'language' => $this->request->getGet('language') ?: null,
            'sort'     => in_array($this->request->getGet('sort'), ['new', 'pop', 'az'], true) ? $this->request->getGet('sort') : 'new',
        ];
        $model = new MusicModel();
        $data  = ['items' => $model->search($f), 'pager' => $model->pager, 'f' => $f, 'favs' => $this->favoriteIds()];

        // AJAX live search returns only the results fragment.
        if ($this->request->getGet('partial')) {
            return view('music/_grid', $data);
        }

        return view('music/index', $data + [
            'title' => $title, 'desc' => $desc, 'fixedCategory' => $category,
            'categories' => (new CategoryModel())->active(), 'languages' => $model->languages(),
        ]);
    }

    public function show(string $slug): string
    {
        $model = new MusicModel();
        $m     = $model->findPublishedBySlug($slug) ?? throw PageNotFoundException::forPageNotFound();

        // Count a view once per session; remember the last 8 songs for "Recently viewed".
        $recent = (array) session()->get('recent_ids');
        if (! in_array($m['id'], $recent, true)) {
            $model->bumpViews($m['id']);
        }
        session()->set('recent_ids', array_slice(array_values(array_unique([$m['id'], ...$recent])), 0, 8));

        $uid = session()->get('user_id');

        return view('music/show', [
            'title'      => $m['title'] . ($m['composer'] ? ' · ' . $m['composer'] : ''),
            'm'          => $m,
            'lyrics'     => (new LyricsModel())->forMusic($m['id']),
            'cats'       => $model->categoriesFor($m['id']),
            'docs'       => (new DocumentModel())->metaForMusic($m['id'], DocumentStorage::visibilitiesFor()),
            'related'    => $model->related($m['id']),
            'isFav'      => $uid && Database::connect()->table('favorites')->where(['user_id' => $uid, 'music_id' => $m['id']])->countAllResults() > 0,
            'favs'       => $this->favoriteIds(),
            'metaDesc'   => 'Read the lyrics of ' . $m['title'] . ($m['composer'] ? ' by ' . $m['composer'] : '') . ' and download sheet music.',
        ]);
    }

    /** Streams the cover image stored in PostgreSQL BYTEA, with ETag caching. */
    public function cover(string $slug): ResponseInterface
    {
        $db   = Database::connect();
        $meta = $db->query("SELECT i.id, i.mime_type, i.checksum FROM music_images i JOIN music m ON m.id = i.music_id
                            WHERE m.slug = ? AND m.status = 'published' AND m.deleted_at IS NULL AND i.kind = 'cover' AND i.deleted_at IS NULL LIMIT 1", [$slug])->getRowArray();
        if (! $meta) {
            throw PageNotFoundException::forPageNotFound();
        }
        $etag = '"' . $meta['checksum'] . '"';
        $res  = $this->response->setHeader('ETag', $etag)->setHeader('Cache-Control', 'public, max-age=86400');
        if ($this->request->getHeaderLine('If-None-Match') === $etag) {
            return $res->setStatusCode(304);
        }
        $row = $db->query('SELECT file_data FROM music_images WHERE id = ?', [$meta['id']])->getRowArray();

        return $res->setContentType($meta['mime_type'])->setHeader('X-Content-Type-Options', 'nosniff')->setBody(Dialect::blob($row['file_data']));
    }

    public function favorite(string $slug): ResponseInterface
    {
        $db = Database::connect();
        $id = $db->table('music')->select('id')->where(['slug' => $slug, 'status' => 'published', 'deleted_at' => null])->get()->getRow('id');
        if (! $id) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Song not found.']);
        }
        $key = ['user_id' => session()->get('user_id'), 'music_id' => $id];
        $has = $db->table('favorites')->where($key)->countAllResults() > 0;
        $has ? $db->table('favorites')->where($key)->delete() : $db->table('favorites')->insert($key);

        return $this->response->setJSON(['ok' => true, 'favorited' => ! $has, 'message' => $has ? 'Removed from favourites' : 'Added to favourites']);
    }

    public function favorites(): string
    {
        $model = new MusicModel();

        return view('music/index', ['title' => 'My Favourites', 'desc' => null, 'items' => $model->favoritesOf(session()->get('user_id')), 'pager' => $model->pager,
            'f' => ['q' => '', 'category' => null, 'language' => null, 'sort' => 'new'], 'fixedCategory' => null, 'categories' => [], 'languages' => [],
            'favs' => $this->favoriteIds(), 'bare' => true]);
    }

    private function favoriteIds(): array
    {
        $uid = session()->get('user_id');

        return $uid ? array_column(Database::connect()->table('favorites')->select('music_id')->where('user_id', $uid)->get()->getResultArray(), 'music_id') : [];
    }

    /** Category image stored in BYTEA. */
    public function categoryImage(string $slug): ResponseInterface
    {
        $row = Database::connect()->query('SELECT image_data, image_mime, updated_at FROM categories WHERE slug = ? AND is_active = TRUE AND deleted_at IS NULL AND image_data IS NOT NULL', [$slug])->getRowArray();
        if (! $row) {
            throw PageNotFoundException::forPageNotFound();
        }
        $etag = '"' . md5($row['updated_at']) . '"';
        $res  = $this->response->setHeader('ETag', $etag)->setHeader('Cache-Control', 'public, max-age=86400');
        if ($this->request->getHeaderLine('If-None-Match') === $etag) {
            return $res->setStatusCode(304);
        }

        return $res->setContentType($row['image_mime'])->setHeader('X-Content-Type-Options', 'nosniff')->setBody(Dialect::blob($row['image_data']));
    }
}
