<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteContent extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'value_en',
        'value_ar',
    ];
}
