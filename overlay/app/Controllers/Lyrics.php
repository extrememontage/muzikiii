<?php

namespace App\Controllers;

use App\Libraries\DocumentStorage;
use App\Libraries\LyricsFormatter;
use App\Libraries\PdfGenerator;
use App\Models\DocumentModel;
use App\Models\DownloadModel;
use App\Models\LyricsModel;
use App\Models\MusicModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class Lyrics extends BaseController
{
    /** Booklet-style reader. */
    public function show(string $slug): string
    {
        $model = new MusicModel();
        $m     = $model->findPublishedBySlug($slug) ?? throw PageNotFoundException::forPageNotFound();
        $lyr   = (new LyricsModel())->forMusic($m['id']) ?? throw PageNotFoundException::forPageNotFound();

        $recent = (array) session()->get('recent_ids');
        if (! in_array($m['id'], $recent, true)) {
            $model->bumpViews($m['id']);
        }
        session()->set('recent_ids', array_slice(array_values(array_unique([$m['id'], ...$recent])), 0, 8));

        $docs = (new DocumentModel())->metaForMusic($m['id'], DocumentStorage::visibilitiesFor());
        $first = static fn(string $type) => array_values(array_filter($docs, static fn($d) => $d['document_type'] === $type))[0] ?? null;
        $notes = [];
        foreach ((array) json_decode($lyr['annotations'] ?? '[]', true) as $a) {
            if (isset($a['stanza'], $a['text'])) {
                $notes[(int) $a['stanza']][] = (string) $a['text'];
            }
        }

        return view('lyrics/show', [
            'title' => $m['title'] . ' (Lyrics)', 'm' => $m, 'pages' => LyricsFormatter::paginate(LyricsFormatter::parse($lyr['content'])), 'notes' => $notes,
            'cats' => $model->categoriesFor($m['id']), 'docs' => $docs, 'sheet' => $first('sheet_music'), 'chords' => $first('chord_sheet'),
            'metaDesc' => 'Read the lyrics of ' . $m['title'] . ' in a booklet-style reader.',
        ]);
    }

    /** Generated lyrics PDF. */
    public function pdf(string $slug)
    {
        if (! service('throttler')->check('pdf_' . md5($this->request->getIPAddress()), 20, MINUTE)) {
            return $this->response->setStatusCode(429)->setBody('Too many requests. Please wait a minute.');
        }
        $model = new MusicModel();
        $m     = $model->findPublishedBySlug($slug) ?? throw PageNotFoundException::forPageNotFound();
        $lyr   = (new LyricsModel())->forMusic($m['id']) ?? throw PageNotFoundException::forPageNotFound();
        $cats  = implode(', ', array_column($model->categoriesFor($m['id']), 'name'));

        $meta = array_values(array_filter([
            $m['composer'] ? 'Composer: ' . $m['composer'] : null, $m['artist'] ? 'Artist: ' . $m['artist'] : null,
            $cats ? 'Category: ' . $cats : null, 'Language: ' . $m['language'],
        ]));
        $pdf = (new PdfGenerator())->lyrics($m['title'], $meta, LyricsFormatter::parse($lyr['content']));
        (new DownloadModel())->record($m['id'], null, session()->get('user_id'), $this->request->getIPAddress(), (string) $this->request->getUserAgent());

        return $this->response->setHeader('Content-Type', 'application/pdf')->setHeader('Content-Disposition', 'attachment; filename="' . $m['slug'] . '-lyrics.pdf"')
            ->setHeader('X-Content-Type-Options', 'nosniff')->setBody($pdf);
    }
}
