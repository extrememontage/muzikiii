<?php

namespace App\Models;

class ArtistModel extends BaseUuidModel
{
    protected $table         = 'artists';
    protected $allowedFields = ['id','name','slug','bio','metadata'];
}
