<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Color extends Model
{
    use HasTranslations;

    protected $guarded = [];

    protected $casts = ['name' => 'array'];

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }
}
