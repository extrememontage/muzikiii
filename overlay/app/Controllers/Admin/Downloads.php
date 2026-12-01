<?php

namespace App\Controllers\Admin;

use Config\Database;

class Downloads extends AdminBase
{
    public function index(): string
    {
        [$from, $to] = $this->range();
        $q = trim((string) $this->request->getGet('q'));
        $b = $this->base($from, $to, $q)->select('dl.created_at, m.title, m.slug, d.document_title, u.name AS user_name');
        $total = $b->countAllResults(false);
        $rows  = $b->orderBy('dl.created_at', 'DESC')->limit(self::PER_PAGE, ($this->page() - 1) * self::PER_PAGE)->get()->getResultArray();

        return view('admin/downloads/index', ['title' => 'Manage Downloads', 'rows' => $rows, 'from' => $from, 'to' => $to, 'q' => $q, 'total' => $total, 'pager' => $this->pager($total)]);
    }

    public function export()
    {
        [$from, $to] = $this->range();
        $rows = $this->base($from, $to, trim((string) $this->request->getGet('q')))->select("dl.created_at, m.title, COALESCE(d.document_title, 'Lyrics PDF / ZIP') AS document, COALESCE(u.email, 'guest') AS user_email")
            ->orderBy('dl.created_at', 'DESC')->limit(50000)->get()->getResultArray();
        $fh = fopen('php://temp', 'w+');
        fputcsv($fh, ['Date', 'Song', 'Document', 'User']);
        foreach ($rows as $r) {
            fputcsv($fh, array_map([$this, 'safe'], [$r['created_at'], $r['title'], $r['document'], $r['user_email']]));
        }
        rewind($fh);
        $csv = stream_get_contents($fh);
        $this->log('admin.downloads.export', 'download', null, ['from' => $from, 'to' => $to, 'rows' => count($rows)]);

        return $this->response->setHeader('Content-Type', 'text/csv; charset=UTF-8')->setHeader('Content-Disposition', "attachment; filename=\"downloads-$from-to-$to.csv\"")->setBody($csv);
    }

    private function base(string $from, string $to, string $q)
    {
        $b = Database::connect()->table('downloads dl')->join('music m', 'm.id = dl.music_id')->join('music_documents d', 'd.id = dl.document_id', 'left')->join('users u', 'u.id = dl.user_id', 'left')
            ->where('dl.created_at >=', $from . ' 00:00:00')->where('dl.created_at <', date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00');
        if ($q !== '') { $b->like('m.title', $q, 'both', null, true); }

        return $b;
    }

    /** Spreadsheet formula injection guard. */
    private function safe(?string $v): string
    {
        $v = (string) $v;

        return $v !== '' && strpbrk($v[0], "=+-@\t\r") ? "'" . $v : $v;
    }

    private function range(): array
    {
        $ok = static fn($d) => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && checkdate((int) substr($d, 5, 2), (int) substr($d, 8, 2), (int) substr($d, 0, 4));
        $to   = $ok($this->request->getGet('to')) ? $this->request->getGet('to') : date('Y-m-d');
        $from = $ok($this->request->getGet('from')) ? $this->request->getGet('from') : date('Y-m-d', strtotime($to . ' -29 days'));
        if ($from > $to) { [$from, $to] = [$to, $from]; }

        return [$from, $to];
    }
}
