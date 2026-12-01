<?php

namespace App\Models;

class ComposerModel extends BaseUuidModel
{
    protected $table         = 'composers';
    protected $allowedFields = ['id','name','slug','bio','metadata'];
}
