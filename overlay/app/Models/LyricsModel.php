<?php

namespace App\Models;

class LyricsModel extends BaseUuidModel
{
    protected $table         = 'lyrics';
    protected $allowedFields = ['id','music_id','language','content','annotations'];

    public function forMusic(string $musicId, ?string $language = null): ?array
    {
        $b = $this->where('music_id', $musicId);
        if ($language) {
            $b->where('language', $language);
        }

        return $b->first();
    }
}
