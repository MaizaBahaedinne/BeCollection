<?php

namespace App\Models;

use App\Enums\CustomStatus;
use App\Enums\MockupShape;
use App\Models\Concerns\HasMockup;
use App\Services\ShopMailer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CustomRequest extends Model
{
    use HasMockup;

    protected $guarded = [];

    protected $casts = ['status' => CustomStatus::class, 'shape' => MockupShape::class, 'design' => 'array', 'zone' => 'array', 'images' => 'array', 'deposit_paid_at' => 'datetime'];

    /** Page de suivi du client, dans sa langue. */
    public function url(): string
    {
        return route('for-you.request', ['locale' => $this->locale, 'token' => $this->token]);
    }

    public function imageUrl(int $index): string
    {
        return route('for-you.image', ['locale' => $this->locale, 'token' => $this->token, 'index' => $index], false);
    }

    /** Éléments du dessin avec l'adresse de leur image. */
    public function layers(): array
    {
        return array_map(fn (array $layer) => match ($layer['type']) {
            'image' => [...$layer, 'src' => $this->imageUrl($layer['file'])],
            'motif' => [...$layer, 'src' => Storage::disk('public')->url($layer['path'])],
            default => $layer,
        }, $this->design);
    }

    public function quote(int $price, int $deposit, ?string $reply): void
    {
        if ($deposit > $price) {
            throw ValidationException::withMessages(['deposit' => 'L’acompte dépasse le prix.']);
        }
        $this->change([CustomStatus::New, CustomStatus::Quoted], ['status' => CustomStatus::Quoted, 'price' => $price, 'deposit' => $deposit, 'reply' => $reply]);
        app(ShopMailer::class)->custom($this);
    }

    /** Le client répond au prix qu'il a sous les yeux, pas à un prix changé entre-temps. */
    public function answer(bool $accepts, int $price, int $deposit): bool
    {
        return (bool) static::whereKey($this->id)
            ->where(['status' => CustomStatus::Quoted, 'price' => $price, 'deposit' => $deposit])
            ->update(['status' => $accepts ? CustomStatus::Accepted : CustomStatus::Refused]);
    }

    public function advance(CustomStatus $to): void
    {
        if (! in_array($to, $this->status->next(), true)) {
            throw ValidationException::withMessages(['status' => 'Cette étape n’est plus possible.']);
        }
        if ($to === CustomStatus::Making && $this->deposit > 0 && ! $this->deposit_paid_at) {
            throw ValidationException::withMessages(['status' => 'Notez d’abord l’acompte reçu.']);
        }
        $this->change([$this->status], ['status' => $to]);
        app(ShopMailer::class)->custom($this);
    }

    public function markDepositPaid(): void
    {
        $this->change([CustomStatus::Accepted], ['deposit_paid_at' => now()]);
    }

    /** @param array<CustomStatus> $from */
    private function change(array $from, array $values): void
    {
        // Condition dans la requête : deux personnes ne peuvent pas agir sur un état dépassé.
        if (! static::whereKey($this->id)->whereIn('status', $from)->update($values)) {
            throw ValidationException::withMessages(['status' => 'La demande a changé. Rechargez la page.']);
        }
        $this->refresh();
    }
}
