<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Store extends Model
{
    protected $guarded = [];

    protected $casts = ['pickup_enabled' => 'boolean', 'is_active' => 'boolean', 'ships_online' => 'boolean'];

    protected static function booted(): void
    {
        static::created(fn (self $store) => StockLevel::fillMissing(storeId: $store->id));
        static::deleting(fn (self $store) => $store->stockLevels()->delete());
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function stockLevels(): HasMany
    {
        return $this->hasMany(StockLevel::class);
    }
}
