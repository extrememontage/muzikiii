<?php

namespace App\Models;

use CodeIgniter\Model;

/** Base for UUID-keyed tables with timestamps and soft deletes. */
abstract class BaseUuidModel extends Model
{
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = false;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $dateFormat       = 'datetime';
    protected $beforeInsert     = ['assignUuid'];

    protected function assignUuid(array $data): array
    {
        helper('uuid');
        $data['data']['id'] ??= uuid_v4();

        return $data;
    }
}
