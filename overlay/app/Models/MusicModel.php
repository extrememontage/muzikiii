<?php

namespace App\Models;

use App\Libraries\Dialect;
class MusicModel extends BaseUuidModel
{
    protected $table         = 'music';
    protected $allowedFields = ['id', 'title', 'slug', 'description', 'composer_id', 'artist_id', 'genre_id', 'language', 'status',
        'is_featured', 'view_count', 'download_count', 'published_at', 'uploaded_by', 'metadata'];

    private const CARD = "music.id, music.title, music.slug, music.language, music.download_count, music.published_at,
        composers.name AS composer, artists.name AS artist,
        EXISTS (SELECT 1 FROM music_images mi WHERE mi.music_id = music.id AND mi.kind = 'cover' AND mi.deleted_at IS NULL) AS has_cover,
        (SELECT c.name FROM music_categories mc JOIN categories c ON c.id = mc.category_id WHERE mc.music_id = music.id ORDER BY c.sort_order LIMIT 1) AS category";

    /** Base query for song cards: published songs with composer, artist, cover flag and first category. */
    private function cards(): static
    {
        return $this->select(self::CARD, false)
            ->join('composers', 'composers.id = music.composer_id', 'left')
            ->join('artists', 'artists.id = music.artist_id', 'left')
            ->where('music.status', 'published');
    }

    /** Full-text + trigram search. Filters: q, category (slug), language, sort (new|pop|az). */
    public function search(array $f = [], int $perPage = 12): array
    {
        $this->cards();
        if (($q = trim((string) ($f['q'] ?? ''))) !== '') {
            $e    = $this->db->escape($q);
            $like = $this->db->escape('%' . $this->db->escapeLikeString($q) . '%');
            $ilike = Dialect::like();
            $this->where('(' . Dialect::ftMusic($e) . " OR music.title $ilike $like OR composers.name $ilike $like OR artists.name $ilike $like
                OR EXISTS (SELECT 1 FROM lyrics l WHERE l.music_id = music.id AND l.deleted_at IS NULL AND " . Dialect::ftLyrics('l', $e) . ")
                OR EXISTS (SELECT 1 FROM music_categories mc JOIN categories c ON c.id = mc.category_id WHERE mc.music_id = music.id AND c.name $ilike $like)
                OR EXISTS (SELECT 1 FROM genres g WHERE g.id = music.genre_id AND g.name $ilike $like))", null, false);
        }
        if (! empty($f['category'])) {
            $this->where('EXISTS (SELECT 1 FROM music_categories mc JOIN categories c ON c.id = mc.category_id WHERE mc.music_id = music.id AND c.slug = ' . $this->db->escape($f['category']) . ')', null, false);
        }
        if (! empty($f['language'])) {
            $this->where('music.language', $f['language']);
        }
        match ($f['sort'] ?? 'new') {
            'pop'   => $this->orderBy('music.download_count', 'DESC'),
            'az'    => $this->orderBy('music.title', 'ASC'),
            default => $this->orderBy('music.published_at', 'DESC'),
        };

        return $this->paginate($perPage);
    }

    public function featured(int $n = 4): array { return $this->cards()->where('music.is_featured', true)->orderBy('music.published_at', 'DESC')->findAll($n); }
    public function recent(int $n = 4): array   { return $this->cards()->orderBy('music.published_at', 'DESC')->findAll($n); }
    public function popular(int $n = 4): array  { return $this->cards()->orderBy('music.download_count', 'DESC')->findAll($n); }

    public function byIds(array $ids): array
    {
        if (! $ids) {
            return [];
        }
        $rows = $this->cards()->whereIn('music.id', $ids)->findAll();
        usort($rows, static fn($a, $b) => array_search($a['id'], $ids) <=> array_search($b['id'], $ids));

        return $rows;
    }

    public function favoritesOf(string $userId, int $perPage = 12): array
    {
        return $this->cards()->join('favorites f', 'f.music_id = music.id')->where('f.user_id', $userId)->orderBy('f.created_at', 'DESC')->paginate($perPage);
    }

    public function related(string $musicId, int $n = 4): array
    {
        return $this->cards()->where('music.id !=', $musicId)
            ->where('EXISTS (SELECT 1 FROM music_categories a JOIN music_categories b ON a.category_id = b.category_id WHERE a.music_id = music.id AND b.music_id = ' . $this->db->escape($musicId) . ')', null, false)
            ->orderBy('music.download_count', 'DESC')->findAll($n);
    }

    public function findPublishedBySlug(string $slug): ?array
    {
        return $this->select('music.*, composers.name AS composer, artists.name AS artist, genres.name AS genre')
            ->join('composers', 'composers.id = music.composer_id', 'left')
            ->join('artists', 'artists.id = music.artist_id', 'left')
            ->join('genres', 'genres.id = music.genre_id', 'left')
            ->where('music.slug', $slug)->where('music.status', 'published')->first();
    }

    public function categoriesFor(string $musicId): array
    {
        return $this->db->table('music_categories mc')->select('c.name, c.slug')->join('categories c', 'c.id = mc.category_id')
            ->where('mc.music_id', $musicId)->orderBy('c.sort_order')->get()->getResultArray();
    }

    public function languages(): array
    {
        return array_column($this->db->query("SELECT DISTINCT language FROM music WHERE status = 'published' AND deleted_at IS NULL ORDER BY language")->getResultArray(), 'language');
    }

    public function bumpViews(string $id): void
    {
        $this->db->query('UPDATE music SET view_count = view_count + 1 WHERE id = ?', [$id]);
    }
}
