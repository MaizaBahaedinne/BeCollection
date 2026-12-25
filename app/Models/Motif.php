<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class Motif extends Model
{
    use HasTranslations;

    protected $guarded = [];

    protected $casts = ['name' => 'array', 'is_active' => 'boolean'];
}
