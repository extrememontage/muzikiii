<?php

namespace App\Database\Seeds;

use App\Libraries\Dialect;
use CodeIgniter\Database\Seeder;

/** Sample records with original lyrics, for development and demos only. */
class DemoMusicSeeder extends Seeder
{
    public function run(): void
    {
        helper(['uuid', 'url']);
        $db = $this->db;
        $rows = [
            ['Morning Light on the Hills', 'A. Wanjiru', 'Nairobi Voices', 'hymns', "Verse 1\nThe dawn climbs slowly over the hills,\nAnd the valley wakes to sing;\nEvery sparrow, every stream\nIs carrying the news of spring.\n\nChorus\nRise, my heart, and greet the day,\nLay your burdens down;\nMorning light is on the hills,\nAnd mercy wears the crown."],
            ['We Gather at the River Bend', 'J. Otieno', 'Kisumu Choir', 'gospel', "Verse 1\nWe gather where the waters bend,\nWith voices clear and strong;\nThe old ones taught us how to stand\nAnd how to lift a song.\n\nChorus\nSing it out, sing it loud,\nLet the whole wide valley hear;\nWe are not alone, we are not lost,\nFor love is always near."],
            ['Hold Me Steady', 'M. Achieng', 'Grace Mwangi', 'worship', "Verse 1\nHold me steady when the wind is high,\nHold me when I fall;\nYou are the quiet in the storm,\nThe answer to it all."],
        ];
        $db->transStart();
        foreach ($rows as [$title, $composer, $artist, $cat, $lyrics]) {
            $cid = uuid_v4(); $aid = uuid_v4(); $mid = uuid_v4();
            $db->query(Dialect::insertIgnore('composers', ['id', 'name', 'slug'], ['slug']), [$cid, $composer, url_title($composer, '-', true)]);
            $db->query(Dialect::insertIgnore('artists', ['id', 'name', 'slug'], ['slug']), [$aid, $artist, url_title($artist, '-', true)]);
            $slug = url_title($title, '-', true);
            if ($db->table('music')->where('slug', $slug)->countAllResults()) {
                continue;
            }
            $db->query("INSERT INTO music (id, title, slug, composer_id, artist_id, status, published_at)
                        VALUES (?, ?, ?, (SELECT id FROM composers WHERE slug = ?), (SELECT id FROM artists WHERE slug = ?), 'published', now())",
                [$mid, $title, $slug, url_title($composer, '-', true), url_title($artist, '-', true)]);
            $db->query('INSERT INTO lyrics (id, music_id, content) VALUES (?, ?, ?)', [uuid_v4(), $mid, $lyrics]);
            $catId = $db->table('categories')->select('id')->where('slug', $cat)->get()->getRow('id');
            if ($catId) {
                $db->query('INSERT INTO music_categories (music_id, category_id) VALUES (?, ?)', [$mid, $catId]);
            }
        }
        $db->transComplete();
    }
}
