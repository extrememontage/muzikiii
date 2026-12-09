<?php

namespace App\Controllers\Admin;

use Config\Database;

class Lyrics extends AdminBase
{
    public function index(): string
    {
        $q = trim((string) $this->request->getGet('q'));
        $b = Database::connect()->table('lyrics l')->select('l.id, l.language, l.updated_at, l.content, m.id AS music_id, m.title, m.status')
            ->join('music m', 'm.id = l.music_id')->where('l.deleted_at', null)->where('m.deleted_at', null);
        if ($q !== '') { $b->groupStart()->like('m.title', $q, 'both', null, true)->orLike('l.content', $q, 'both', null, true)->groupEnd(); }
        $total = $b->countAllResults(false);
        $rows  = $b->orderBy('l.updated_at', 'DESC')->limit(self::PER_PAGE, ($this->page() - 1) * self::PER_PAGE)->get()->getResultArray();
        foreach ($rows as &$r) {
            $r['words'] = preg_match_all('/\S+/u', (string) $r['content']);
            unset($r['content']);
        }
        unset($r);

        return view('admin/lyrics/index', ['title' => 'Manage Lyrics', 'rows' => $rows, 'q' => $q, 'pager' => $this->pager($total)]);
    }
}
