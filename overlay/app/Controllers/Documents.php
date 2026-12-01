<?php

namespace App\Controllers;

use App\Libraries\DocumentStorage;
use App\Libraries\LyricsFormatter;
use App\Libraries\PdfGenerator;
use App\Models\DownloadModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use Config\Database;
use ZipArchive;

class Documents extends BaseController
{
    private const UUID = '/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i';

    public function download(string $id) { return $this->send($id, false); }
    public function preview(string $id)  { return $this->send($id, true); }

    private function send(string $id, bool $inline)
    {
        if (! preg_match(self::UUID, $id)) {
            throw PageNotFoundException::forPageNotFound();
        }
        if (! service('throttler')->check('dl_' . md5($this->request->getIPAddress()), 60, MINUTE)) {
            return $this->response->setStatusCode(429)->setBody('Too many downloads. Please wait a minute.');
        }
        $store = new DocumentStorage();
        $doc   = $store->findForAccess($id) ?? throw PageNotFoundException::forPageNotFound();

        switch ($store->authorize($doc)) {
            case 'login':
                session()->set('redirect_url', '/' . ltrim($this->request->getUri()->getPath(), '/'));
                helper('notify');
                notify_info('Please log in to access this document.');

                return redirect()->to('/login');
            case 'deny':
                throw PageNotFoundException::forPageNotFound();
        }

        // Lightweight revalidation for previews (ETag = SHA-256 of the file).
        $etag = '"' . $doc['checksum'] . '"';
        if ($inline && $this->request->getHeaderLine('If-None-Match') === $etag) {
            return $this->response->setStatusCode(304)->setHeader('ETag', $etag);
        }
        if (! $inline) {
            (new DownloadModel())->record($doc['music_id'], $doc['id'], session()->get('user_id'), $this->request->getIPAddress(), (string) $this->request->getUserAgent());
        }
        $this->response->setHeader('ETag', $etag);
        $store->stream($doc, $inline, $this->response);
    }

    /** GET /music/{id|slug}/download-all: ZIP of every document the visitor may access, plus the lyrics PDF. */
    public function downloadAll(string $key)
    {
        if (! class_exists(ZipArchive::class)) {
            return $this->response->setStatusCode(501)->setBody('ZIP support (php-zip) is not installed on this server.');
        }
        if (! service('throttler')->check('zip_' . md5($this->request->getIPAddress()), 10, MINUTE)) {
            return $this->response->setStatusCode(429)->setBody('Too many requests. Please wait a minute.');
        }
        $db    = Database::connect();
        $col   = preg_match(self::UUID, $key) ? 'id' : 'slug';
        $music = $db->query("SELECT id, title, slug FROM music WHERE $col = ? AND status = 'published' AND deleted_at IS NULL", [$key])->getRowArray() ?? throw PageNotFoundException::forPageNotFound();

        $vis  = DocumentStorage::visibilitiesFor();
        $docs = $db->table('music_documents')->select('id, original_filename')->where('music_id', $music['id'])->where('deleted_at', null)->whereIn('visibility', $vis)->get()->getResultArray();
        $lyr  = $db->query('SELECT content FROM lyrics WHERE music_id = ? AND deleted_at IS NULL ORDER BY created_at LIMIT 1', [$music['id']])->getRowArray();
        if (! $docs && ! $lyr) {
            throw PageNotFoundException::forPageNotFound();
        }

        $tmpDir = sys_get_temp_dir() . '/mziki_' . bin2hex(random_bytes(6));
        mkdir($tmpDir, 0700);
        $zipPath = $tmpDir . '/pack.zip';
        $zip = new ZipArchive();
        $zip->open($zipPath, ZipArchive::CREATE);
        $store = new DocumentStorage();
        $used  = [];
        if ($lyr) {
            $zip->addFromString('lyrics.pdf', (new PdfGenerator())->lyrics($music['title'], [], LyricsFormatter::parse($lyr['content'])));
        }
        foreach ($docs as $i => $d) {
            $name = preg_replace('/[^A-Za-z0-9._ -]+/', '_', basename($d['original_filename'])) ?: 'file';
            if (isset($used[$name])) { $name = $i . '-' . $name; }
            $used[$name] = true;
            $path = "$tmpDir/$i.bin";
            $store->copyTo($d['id'], $path);
            $zip->addFile($path, $name);
        }
        $zip->close();

        (new DownloadModel())->record($music['id'], null, session()->get('user_id'), $this->request->getIPAddress(), (string) $this->request->getUserAgent());
        $this->response->setHeader('Content-Type', 'application/zip')->setHeader('Content-Length', (string) filesize($zipPath))
            ->setHeader('Content-Disposition', 'attachment; filename="' . $music['slug'] . '.zip"')->setHeader('X-Content-Type-Options', 'nosniff')->sendHeaders();
        while (ob_get_level()) { ob_end_clean(); }
        readfile($zipPath);
        array_map('unlink', glob("$tmpDir/*"));
        rmdir($tmpDir);
        exit;
    }
}
