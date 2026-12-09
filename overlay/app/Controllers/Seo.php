<?php

namespace App\Controllers;

use Config\Database;

class Seo extends BaseController
{
    public function robots()
    {
        $body = "User-agent: *\nDisallow: /admin\nDisallow: /install\nDisallow: /login\nDisallow: /register\nDisallow: /reset-password\nDisallow: /documents/\n\nSitemap: " . site_url('sitemap.xml') . "\n";

        return $this->response->setContentType('text/plain')->setBody($body);
    }

    public function sitemap()
    {
        $db   = Database::connect();
        $urls = [[site_url('/'), null], [site_url('music'), null]];
        foreach ($db->query("SELECT slug, updated_at FROM music WHERE status = 'published' AND deleted_at IS NULL ORDER BY updated_at DESC LIMIT 5000")->getResultArray() as $r) {
            $urls[] = [site_url('music/' . $r['slug']), $r['updated_at']];
        }
        foreach ($db->query('SELECT slug FROM categories WHERE is_active = TRUE AND deleted_at IS NULL')->getResultArray() as $r) {
            $urls[] = [site_url('categories/' . $r['slug']), null];
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($urls as [$loc, $mod]) {
            $xml .= '<url><loc>' . esc($loc, 'url') . '</loc>' . ($mod ? '<lastmod>' . date('c', strtotime($mod)) . '</lastmod>' : '') . '</url>';
        }

        return $this->response->setContentType('application/xml')->setBody($xml . '</urlset>');
    }
}
