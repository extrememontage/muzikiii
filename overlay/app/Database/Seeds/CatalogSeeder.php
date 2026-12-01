<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        helper('uuid');
        foreach (['Gospel', 'Hymns', 'Worship', 'Traditional', 'Contemporary', 'Choir Music', 'Instrumental', 'Other'] as $i => $name) {
            $this->db->query('INSERT INTO categories (id, name, slug, sort_order) VALUES (?, ?, ?, ?) ON CONFLICT (slug) DO NOTHING', [uuid_v4(), $name, url_title($name, '-', true), $i]);
        }
        foreach (['Choral', 'Acoustic', 'A cappella', 'Folk', 'Praise'] as $name) {
            $this->db->query('INSERT INTO genres (id, name, slug) VALUES (?, ?, ?) ON CONFLICT (slug) DO NOTHING', [uuid_v4(), $name, url_title($name, '-', true)]);
        }
        $defaults = ['site_name' => 'Mziki Library', 'donation_amounts' => [200, 500, 1000, 2500], 'allow_registration' => true, 'tagline' => 'Discover, read and download music lyrics', 'contact_email' => 'hello@example.org', 'footer_text' => ''];
        foreach ($defaults as $k => $v) {
            $this->db->query('INSERT INTO website_settings (key, value) VALUES (?, ?::jsonb) ON CONFLICT (key) DO NOTHING', [$k, json_encode($v)]);
        }
    }
}
