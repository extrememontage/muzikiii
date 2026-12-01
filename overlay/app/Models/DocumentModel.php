<?php

namespace App\Models;

class DocumentModel extends BaseUuidModel
{
    protected $table         = 'music_documents';
    protected $allowedFields = ['id','music_id','document_title','description','original_filename','mime_type','file_extension','file_size','file_data','checksum','document_type','visibility','download_count','uploaded_by','metadata'];

    /** Metadata columns only: file_data (BYTEA) is never selected in listings. */
    private const META = 'id, music_id, document_title, description, original_filename, mime_type, file_extension, file_size, checksum, document_type, visibility, download_count, created_at';

    public function metaForMusic(string $musicId, array $visibilities = ['public']): array
    {
        return $this->select(self::META)->where('music_id', $musicId)->whereIn('visibility', $visibilities)->orderBy('document_type')->findAll();
    }
}
