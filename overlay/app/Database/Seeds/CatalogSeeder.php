<?php

namespace App\Database\Seeds;

use App\Libraries\Dialect;
use CodeIgniter\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        helper(['uuid', 'url']);
        foreach (['Gospel', 'Hymns', 'Worship', 'Traditional', 'Contemporary', 'Choir Music', 'Instrumental', 'Other'] as $i => $name) {
            $this->db->query(Dialect::insertIgnore('categories', ['id', 'name', 'slug', 'sort_order'], ['slug']), [uuid_v4(), $name, url_title($name, '-', true), $i]);
        }
        foreach (['Choral', 'Acoustic', 'A cappella', 'Folk', 'Praise'] as $name) {
            $this->db->query(Dialect::insertIgnore('genres', ['id', 'name', 'slug'], ['slug']), [uuid_v4(), $name, url_title($name, '-', true)]);
        }
        $defaults = ['site_name' => 'Mziki Library', 'donation_amounts' => [200, 500, 1000, 2500], 'allow_registration' => true, 'tagline' => 'Discover, read and download music lyrics', 'contact_email' => 'hello@example.org', 'footer_text' => '', 'donations_enabled' => true, 'donate_mpesa_enabled' => true, 'donate_manual_enabled' => false, 'donate_manual_text' => ''];
        foreach ($defaults as $k => $v) {
            $this->db->query(Dialect::insertIgnore('website_settings', ['setting_key', 'setting_value'], ['setting_key']), [$k, json_encode($v)]);
        }
    }
}
