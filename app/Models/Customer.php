<?php

namespace App\Models;

use App\Support\Phone;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class Customer extends Authenticatable
{
    protected $guarded = [];

    protected $hidden = ['password', 'remember_token', 'session_key'];

    protected $casts = ['email_verified_at' => 'datetime', 'password' => 'hashed'];

    protected static function booted(): void
    {
        static::creating(fn (self $customer) => $customer->session_key ??= Str::random(40));
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function customRequests(): HasMany
    {
        return $this->hasMany(CustomRequest::class);
    }

    public static function findByLogin(string $login): ?self
    {
        return str_contains($login, '@')
            ? static::firstWhere('email', Str::lower(trim($login)))
            : (($phone = Phone::normalize($login)) ? static::firstWhere('phone', $phone) : null);
    }

    /** Nouveau mot de passe, ou aucun : toutes les sessions ouvertes sont fermées. */
    public function changePassword(?string $password): void
    {
        $this->forceFill(['password' => $password, 'session_key' => Str::random(40), 'remember_token' => Str::random(60)])->save();
    }

    /** Une adresse confirmée retrouve les commandes passées sans compte avec cette adresse. */
    public function confirmEmail(): void
    {
        $this->forceFill(['email_verified_at' => $this->email_verified_at ?? now()])->save();
        foreach ([Order::class, CustomRequest::class] as $model) {
            $model::whereNull('customer_id')->where('email', $this->email)->update(['customer_id' => $this->id]);
        }
    }

    /** Lien à usage unique : il ne vaut plus rien dès que le mot de passe change. */
    public function resetUrl(bool $byEmail, int $minutes = 60): string
    {
        return $this->link('account.reset', $minutes, ['key' => $this->resetKey(), 'mail' => $byEmail ? sha1((string) $this->email) : '0']);
    }

    public function resetKey(): string
    {
        return substr(hash('sha256', $this->session_key.$this->password), 0, 24);
    }

    public function sendVerification(): void
    {
        $url = $this->link('account.verify', 60 * 24 * 3, ['hash' => sha1((string) $this->email)]);
        $this->mail('verify', $url);
    }

    public function sendReset(): void
    {
        $this->mail('reset', $this->resetUrl(true));
    }

    /** L'adresse vient du .env, jamais de la requête : personne ne peut détourner le lien. */
    private function link(string $route, int $minutes, array $parameters): string
    {
        return rtrim(config('app.url'), '/').URL::temporarySignedRoute($route, now()->addMinutes($minutes), ['locale' => $this->locale, 'customer' => $this->id, ...$parameters], false);
    }

    private function mail(string $kind, string $url): void
    {
        $text = fn (string $part) => __("account.mail.$kind.$part", ['name' => $this->name, 'url' => $url], $this->locale);
        // Une panne d'envoi est notée dans le journal, sans bloquer le client.
        rescue(fn () => Mail::raw($text('body'), fn ($message) => $message->to($this->email)->subject($text('subject'))));
    }
}
