<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\CustomerAuth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    public function redirect(): RedirectResponse
    {
        abort_unless(config('services.google.client_id'), 404);
        session(['google_locale' => app()->getLocale()]);

        return $this->provider()->redirect();
    }

    /** Google n'accepte qu'une adresse de retour fixe : elle est donc sans langue. */
    public function callback(Request $request, CustomerAuth $auth): RedirectResponse
    {
        abort_unless(config('services.google.client_id'), 404);
        $locale = session()->pull('google_locale', 'fr');
        $failed = redirect()->route('account.login', ['locale' => $locale])->withErrors(['link' => __('account.errors.google', [], $locale)]);
        if (! $request->has('code')) {
            return $failed;
        }
        $google = rescue(fn () => $this->provider()->user());
        if (! $google?->getId() || ! $google->getEmail() || ($google->user['email_verified'] ?? false) !== true) {
            return $failed;
        }

        $auth->login($this->customer($google->getId(), Str::lower($google->getEmail()), $google->getName(), $locale), true);

        return redirect()->to(session()->pull('customer_intended', route('account', ['locale' => $locale])));
    }

    private function customer(string $id, string $email, ?string $name, string $locale): Customer
    {
        return DB::transaction(function () use ($id, $email, $name, $locale) {
            if ($customer = Customer::firstWhere('google_id', $id)) {
                return $customer;
            }
            $customer = Customer::firstWhere('email', $email);
            if ($customer && ! $customer->email_verified_at) {
                // Quelqu'un d'autre a pu créer ce compte : son mot de passe et ses sessions ne valent plus rien.
                $customer->changePassword(null);
            }
            $customer ??= Customer::create(['name' => $name ?: Str::before($email, '@'), 'email' => $email, 'locale' => $locale]);
            $customer->update(['google_id' => $id]);
            $customer->confirmEmail();

            return $customer;
        });
    }

    private function provider(): Provider
    {
        return Socialite::driver('google')->redirectUrl(url('/compte/google/retour'));
    }
}
