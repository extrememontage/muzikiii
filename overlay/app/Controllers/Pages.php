<?php

namespace App\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;
use Config\Database;

/** Editable pages (About, Terms, Privacy and any page added in the admin). */
class Pages extends BaseController
{
    public function show(string $slug): string
    {
        helper('ui');
        $p = Database::connect()->table('pages')->where(['slug' => $slug, 'is_published' => true, 'deleted_at' => null])->get()->getRowArray() ?? throw PageNotFoundException::forPageNotFound();

        return view('pages/show', ['title' => $p['title'], 'html' => render_page_body($p['body'])]);
    }

    /** Placeholder until the real module ships (donations: Phase 9). */
    public function soon(string $what): string
    {
        return view('pages/show', ['title' => ucfirst($what), 'body' => ['This section is being finished and will be available in an upcoming release.']]);
    }
}
