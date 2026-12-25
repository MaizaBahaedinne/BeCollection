<?php

namespace App\Services;

use App\Models\ProductVariant;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\Store;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    /** Enregistre la quantité comptée en magasin. */
    public function setCount(Store $store, ProductVariant $variant, int $quantity, ?string $note = null): void
    {
        DB::transaction(function () use ($store, $variant, $quantity, $note) {
            $level = $this->lock($store, $variant);
            $this->apply($level, $quantity - $level->quantity, 'inventaire', $note);
        });
    }

    public function transfer(Store $from, Store $to, ProductVariant $variant, int $quantity, ?string $note = null): void
    {
        if ($from->is($to)) {
            throw ValidationException::withMessages(['to' => 'Choisissez deux magasins différents.']);
        }
        if ($quantity < 1) {
            throw ValidationException::withMessages(['quantity' => 'La quantité doit être au moins 1.']);
        }

        DB::transaction(function () use ($from, $to, $variant, $quantity, $note) {
            // Verrouillage toujours dans le même ordre, pour éviter les blocages croisés.
            $levels = collect([$from, $to])->sortBy('id')
                ->mapWithKeys(fn (Store $store) => [$store->id => $this->lock($store, $variant)]);

            $this->apply($levels[$from->id], -$quantity, 'transfert', $note);
            $this->apply($levels[$to->id], $quantity, 'transfert', $note);
        });
    }

    /** Entrée ou sortie liée à une commande. */
    public function move(Store $store, ProductVariant $variant, int $change, string $reason, ?string $note = null): void
    {
        DB::transaction(fn () => $this->apply($this->lock($store, $variant), $change, $reason, $note));
    }

    private function lock(Store $store, ProductVariant $variant): StockLevel
    {
        $keys = ['store_id' => $store->id, 'product_variant_id' => $variant->id];
        StockLevel::query()->insertOrIgnore($keys + ['quantity' => 0, 'created_at' => now(), 'updated_at' => now()]);

        return StockLevel::query()->where($keys)->lockForUpdate()->firstOrFail();
    }

    private function apply(StockLevel $level, int $change, string $reason, ?string $note): void
    {
        if ($change === 0) {
            return;
        }
        if ($level->quantity + $change < 0) {
            throw ValidationException::withMessages(['quantity' => "Stock insuffisant : {$level->quantity} disponible(s)."]);
        }

        $level->update(['quantity' => $level->quantity + $change]);
        StockMovement::create([
            'store_id' => $level->store_id,
            'product_variant_id' => $level->product_variant_id,
            'user_id' => auth()->id(),
            'quantity' => $change,
            'reason' => $reason,
            'note' => $note,
        ]);
    }
}
