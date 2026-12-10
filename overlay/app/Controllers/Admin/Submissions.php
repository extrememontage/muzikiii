<?php

namespace App\Controllers\Admin;

use App\Libraries\AuthMailer;
use App\Models\DocumentModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

class Submissions extends AdminBase
{
    private const STATUSES = ['pending', 'approved', 'rejected', 'changes_requested'];

    public function index(): string
    {
        $st = in_array($this->request->getGet('status'), self::STATUSES, true) ? $this->request->getGet('status') : 'pending';
        $q  = trim((string) $this->request->getGet('q'));
        $db = Database::connect();
        $b  = $db->table('upload_submissions s')->select('s.id, s.status, s.created_at, s.reviewed_at, m.title, u.name AS submitter, u.email AS submitter_email, r.name AS reviewer')
            ->join('music m', 'm.id = s.music_id')->join('users u', 'u.id = s.submitted_by')->join('users r', 'r.id = s.reviewed_by', 'left')->where('s.status', $st);
        if ($q !== '') { $b->groupStart()->like('m.title', $q, 'both', null, true)->orLike('u.name', $q, 'both', null, true)->orLike('u.email', $q, 'both', null, true)->groupEnd(); }
        $total = $b->countAllResults(false);
        $rows  = $b->orderBy('s.created_at', $st === 'pending' ? 'ASC' : 'DESC')->limit(self::PER_PAGE, ($this->page() - 1) * self::PER_PAGE)->get()->getResultArray();
        $counts = array_column($db->query('SELECT status, count(*) AS n FROM upload_submissions GROUP BY status')->getResultArray(), 'n', 'status');

        return view('admin/submissions/index', ['title' => 'Review Submissions', 'rows' => $rows, 'st' => $st, 'q' => $q, 'statuses' => self::STATUSES, 'counts' => $counts, 'pager' => $this->pager($total)]);
    }

    public function review(string $id): string
    {
        $db = Database::connect();
        $s  = $this->find($id);
        $m  = $db->query('SELECT m.*, c.name AS composer, a.name AS artist FROM music m LEFT JOIN composers c ON c.id = m.composer_id LEFT JOIN artists a ON a.id = m.artist_id WHERE m.id = ?', [$s['music_id']])->getRowArray();

        return view('admin/submissions/review', [
            'title' => 'Review: ' . $m['title'], 's' => $s, 'm' => $m,
            'submitter' => $db->table('users')->select('name, email')->where('id', $s['submitted_by'])->get()->getRowArray(),
            'cats' => array_column($db->query('SELECT c.name FROM music_categories mc JOIN categories c ON c.id = mc.category_id WHERE mc.music_id = ?', [$m['id']])->getResultArray(), 'name'),
            'lyrics' => $db->table('lyrics')->select('content')->where(['music_id' => $m['id'], 'deleted_at' => null])->get()->getRow('content'),
            'docs' => (new DocumentModel())->metaForMusic($m['id'], ['public', 'members', 'private']),
            'hasCover' => $db->table('music_images')->where(['music_id' => $m['id'], 'kind' => 'cover', 'deleted_at' => null])->countAllResults() > 0,
        ]);
    }

    public function decide(string $id): ResponseInterface
    {
        $s        = $this->find($id);
        $decision = $this->request->getPost('decision');
        $notes    = trim((string) $this->request->getPost('notes'));
        if (! in_array($decision, ['approve', 'reject', 'changes'], true)) {
            return $this->done(false, 'Choose a decision.', null, [], 422);
        }
        if ($decision !== 'approve' && mb_strlen($notes) < 5) {
            return $this->done(false, 'Please explain what needs to change.', null, ['notes' => 'Add a short note for the contributor.'], 422);
        }
        if ($s['status'] !== 'pending') {
            return $this->done(false, 'This submission was already reviewed.', '/admin/submissions', [], 409);
        }
        $this->apply($s, $decision, $notes);

        return $this->done(true, $decision === 'approve' ? 'Approved and published.' : 'Decision saved and the contributor was notified.', '/admin/submissions');
    }

    /** Approve or reject several pending submissions at once (up to 50). Rejecting needs one shared note for the contributors. */
    public function bulk(): ResponseInterface
    {
        $decision = $this->request->getPost('decision');
        $notes    = trim((string) $this->request->getPost('notes'));
        $ids      = array_values(array_unique(array_filter((array) $this->request->getPost('ids'), static fn ($i) => is_string($i) && preg_match(self::UUID, $i))));
        if (! in_array($decision, ['approve', 'reject'], true) || ! $ids) {
            return $this->done(false, 'Select at least one submission.', null, [], 422);
        }
        if ($decision === 'reject' && mb_strlen($notes) < 5) {
            return $this->done(false, 'Please explain what needs to change.', null, ['notes' => 'Add a short note for the contributors.'], 422);
        }
        $done = $skipped = 0;
        foreach (array_slice($ids, 0, 50) as $id) {
            $s = Database::connect()->table('upload_submissions')->where('id', $id)->get()->getRowArray();
            if (! $s || $s['status'] !== 'pending') { $skipped++; continue; }
            $this->apply($s, $decision, $notes);
            $done++;
        }
        $msg = $done . ' submission' . ($done === 1 ? '' : 's') . ($decision === 'approve' ? ' approved and published.' : ' sent back to the contributors.') . ($skipped ? " $skipped already reviewed." : '');

        return $this->done($done > 0, $msg, '/admin/submissions');
    }

    /** Records the decision, publishes or rejects the song, logs it and emails the contributor (best effort). */
    private function apply(array $s, string $decision, string $notes): void
    {
        $id = $s['id'];
        $db = Database::connect();
        $db->transStart();
        $db->query('UPDATE upload_submissions SET status = ?, reviewed_by = ?, review_notes = ?, reviewed_at = now() WHERE id = ?',
            [['approve' => 'approved', 'reject' => 'rejected', 'changes' => 'changes_requested'][$decision], session()->get('user_id'), $notes ?: null, $id]);
        if ($decision === 'approve') {
            $db->query("UPDATE music SET status = 'published', published_at = COALESCE(published_at, now()) WHERE id = ?", [$s['music_id']]);
        } else {
            $db->query("UPDATE music SET status = 'rejected' WHERE id = ?", [$s['music_id']]);
        }
        $db->transComplete();
        $this->log('admin.submission.' . $decision, 'music', $s['music_id'], ['submission' => $id]);

        $row = $db->query('SELECT u.email, u.name, m.title, m.slug FROM upload_submissions s JOIN users u ON u.id = s.submitted_by JOIN music m ON m.id = s.music_id WHERE s.id = ?', [$id])->getRowArray();
        if ($row) {
            $mail = new AuthMailer();
            [$subject, $head, $body, $btn, $url] = $decision === 'approve'
                ? ['Your song is published', 'Your song is live', '"' . $row['title'] . '" has been approved and is now in the library.', 'View song', site_url('music/' . $row['slug'])]
                : ['Your song needs changes', 'Changes needed', 'Reviewer notes for "' . $row['title'] . '": ' . $notes, 'Edit upload', site_url('my-uploads')];
            $mail->send($row['email'], $subject . ' · Mziki Library', $mail->template($head, $body, $btn, $url));
        }
    }

    private function find(string $id): array
    {
        return Database::connect()->table('upload_submissions')->where('id', $id)->get()->getRowArray() ?? throw PageNotFoundException::forPageNotFound();
    }
}
