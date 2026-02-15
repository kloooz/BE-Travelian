<?php

namespace App\Models;

use Laravolt\Indonesia\Models\City as BaseCity;

class City extends BaseCity
{
    protected $fillable = [
        'id',
        'code',
        'province_code',
        'name',
        'meta',
        'slug',
    ];
}
