<?php

namespace App\Models;

class RoleModel extends BaseUuidModel
{
    protected $table          = 'roles';
    protected $useSoftDeletes = false;
    protected $allowedFields  = ['id', 'name', 'slug', 'description'];

    public function idBySlug(string $slug): ?string
    {
        return $this->select('id')->where('slug', $slug)->first()['id'] ?? null;
    }
}
