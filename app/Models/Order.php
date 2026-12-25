<?php

namespace App\Models;

use App\Enums\Fulfilment;
use App\Enums\OrderStatus;
use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $guarded = [];

    protected $casts = ['status' => OrderStatus::class, 'fulfilment' => Fulfilment::class];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class);
    }

    public function pickupStore(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'pickup_store_id');
    }

    /** Un magasin voit les commandes qu'il prépare ou remet. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->role === Role::Admin) {
            return;
        }
        $query->where(fn (Builder $q) => $q
            ->where('pickup_store_id', $user->store_id)
            ->orWhereHas('items', fn (Builder $i) => $i->where('store_id', $user->store_id)));
    }
}
