<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Store extends Model
{
    protected $guarded = [];

    protected $casts = ['pickup_enabled' => 'boolean', 'is_active' => 'boolean'];

    public function stockLevels(): HasMany
    {
        return $this->hasMany(StockLevel::class);
    }
}
