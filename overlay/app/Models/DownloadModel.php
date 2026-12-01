<?php

namespace App\Models;

use CodeIgniter\Model;

class DownloadModel extends Model
{
    protected $table         = 'downloads';
    protected $primaryKey    = 'id';
    protected $useAutoIncrement = false;
    protected $allowedFields = ['id', 'music_id', 'document_id', 'user_id', 'ip_hash', 'user_agent'];
    protected $useTimestamps = false;
    protected $beforeInsert  = ['assignUuid'];

    protected function assignUuid(array $d): array
    {
        helper('uuid');
        $d['data']['id'] ??= uuid_v4();

        return $d;
    }

    /** Records a download and bumps counters in one transaction. */
    public function record(string $musicId, ?string $documentId, ?string $userId, string $ip, string $ua): void
    {
        $this->db->transStart();
        $this->insert(['music_id' => $musicId, 'document_id' => $documentId, 'user_id' => $userId,
            'ip_hash' => hash('sha256', $ip), 'user_agent' => mb_substr($ua, 0, 255)]);
        $this->db->query('UPDATE music SET download_count = download_count + 1 WHERE id = ?', [$musicId]);
        if ($documentId) {
            $this->db->query('UPDATE music_documents SET download_count = download_count + 1 WHERE id = ?', [$documentId]);
        }
        $this->db->transComplete();
    }
}
