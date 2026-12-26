<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\CustomerAuth;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function __construct(private CustomerAuth $auth) {}

    public function show(): View
    {
        $customer = $this->auth->user();

        return view('site.account.show', [
            'customer' => $customer,
            'orders' => $customer->orders()->withCount('items')->latest('id')->take(50)->get(),
            'customs' => $customer->customRequests()->latest('id')->take(50)->get(),
            'governorates' => CheckoutController::GOVERNORATES,
        ]);
    }

    public function loginForm(): View|RedirectResponse
    {
        return $this->auth->user() ? redirect()->route('account') : view('site.account.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(['login' => 'required|string|max:255', 'password' => 'required|string|max:255'], $this->messages());
        $customer = Customer::findByLogin($data['login']);
        $key = 'customer-login:'.($customer?->id ?? Str::lower($data['login'])).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['login' => __('account.errors.wait')]);
        }
        // Même durée de calcul que le compte existe ou non.
        $hash = $customer?->password ?? '$2y$12$cFUzuNSSxvvh2EEYi6Eg6.4a6KrE4nyuAShSI6L35dyUlqZEGoa1W';
        if (! Hash::check($data['password'], $hash) || ! $customer?->password) {
            RateLimiter::hit($key, 300);
            throw ValidationException::withMessages(['login' => __('account.errors.login')]);
        }
        RateLimiter::clear($key);
        $this->auth->login($customer, $request->boolean('remember'));

        return redirect()->to(session()->pull('customer_intended', route('account')));
    }

    public function registerForm(): View|RedirectResponse
    {
        return $this->auth->user() ? redirect()->route('account') : view('site.account.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $this->normalize($request);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|required_without:phone|email|max:255|unique:customers',
            'phone' => ['nullable', Phone::RULE, 'unique:customers'],
            'password' => 'required|string|min:8|max:72',
        ], $this->messages());
        $customer = Customer::create([...$data, 'locale' => app()->getLocale()]);
        if ($customer->email) {
            $customer->sendVerification();
        }
        $this->auth->login($customer, true);

        return redirect()->to(session()->pull('customer_intended', route('account')))->with('status', $customer->email ? __('account.verify_sent') : null)->with('track', [['sign_up', []]]);
    }

    public function logout(): RedirectResponse
    {
        $this->auth->logout();

        return redirect()->route('home');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'governorate' => ['nullable', Rule::in(CheckoutController::GOVERNORATES)],
            'city' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:255',
        ], $this->messages());
        $this->auth->user()->update([...$data, 'locale' => app()->getLocale()]);

        return $this->saved();
    }

    public function updateLogin(Request $request): RedirectResponse
    {
        $customer = $this->auth->user();
        $this->normalize($request);
        $data = $request->validate([
            'email' => ['nullable', $customer->google_id ? '' : 'required_without:phone', 'email', 'max:255', Rule::unique('customers')->ignore($customer)],
            'phone' => ['nullable', Phone::RULE, Rule::unique('customers')->ignore($customer)],
            'new_password' => 'nullable|string|min:8|max:72',
            'current_password' => [$customer->password ? 'required' : 'nullable', 'string', 'max:255'],
        ], $this->messages());
        if ($customer->password && ! Hash::check($data['current_password'], $customer->password)) {
            throw ValidationException::withMessages(['current_password' => __('account.errors.password')]);
        }

        $customer->fill(['email' => $data['email'] ?? null, 'phone' => $data['phone'] ?? null]);
        $changed = $customer->isDirty('email');
        if ($changed) {
            $customer->email_verified_at = null;
        }
        $customer->save();
        if ($data['new_password'] ?? null) {
            $customer->changePassword($data['new_password']);
            $this->auth->login($customer, true);
        }
        if ($changed && $customer->email) {
            $customer->sendVerification();

            return redirect()->route('account')->with('status', __('account.verify_sent'));
        }

        return $this->saved();
    }

    public function resend(): RedirectResponse
    {
        $customer = $this->auth->user();
        if ($customer->email && ! $customer->email_verified_at) {
            $customer->sendVerification();
        }

        return redirect()->route('account')->with('status', __('account.verify_sent'));
    }

    public function verify(Request $request, Customer $customer): RedirectResponse
    {
        if (! $request->hasValidSignature(false) || ! $customer->email || ! hash_equals(sha1($customer->email), (string) $request->query('hash'))) {
            return redirect()->route('account.login')->withErrors(['link' => __('account.errors.link')]);
        }
        $customer->confirmEmail();

        return redirect()->route($this->auth->user() ? 'account' : 'account.login')->with('status', __('account.verified'));
    }

    public function forgotForm(): View
    {
        return view('site.account.forgot');
    }

    public function forgot(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => 'required|email|max:255'], $this->messages());
        Customer::findByLogin($data['email'])?->sendReset();

        // Même réponse dans tous les cas : on ne révèle pas qui a un compte.
        return back()->with('status', __('account.reset_sent'));
    }

    public function resetForm(Request $request, Customer $customer): View|RedirectResponse
    {
        return $this->validReset($request, $customer)
            ? view('site.account.reset', ['action' => $request->getRequestUri()])
            : redirect()->route('account.forgot')->withErrors(['email' => __('account.errors.link')]);
    }

    public function reset(Request $request, Customer $customer): RedirectResponse
    {
        if (! $this->validReset($request, $customer)) {
            return redirect()->route('account.forgot')->withErrors(['email' => __('account.errors.link')]);
        }
        $data = $request->validate(['password' => 'required|string|min:8|max:72'], $this->messages());
        $customer->changePassword($data['password']);
        // Le lien reçu par e-mail prouve aussi que l'adresse est la sienne.
        if ($customer->email && hash_equals(sha1($customer->email), (string) $request->query('mail'))) {
            $customer->confirmEmail();
        }
        $this->auth->login($customer);

        return $this->saved();
    }

    public function claim(string $type, string $token): RedirectResponse
    {
        $this->auth->claim($type, $token);

        return redirect()->route('account');
    }

    private function validReset(Request $request, Customer $customer): bool
    {
        return $request->hasValidSignature(false) && hash_equals($customer->resetKey(), (string) $request->query('key'));
    }

    private function normalize(Request $request): void
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))) ?: null,
            'phone' => $request->filled('phone') ? (Phone::normalize($request->input('phone')) ?: 'x') : null,
        ]);
    }

    private function saved(): RedirectResponse
    {
        return redirect()->route('account')->with('status', __('account.saved'));
    }

    private function messages(): array
    {
        return [
            'required' => __('site.errors.required'), 'required_without' => __('account.errors.one'),
            'min' => __('account.errors.short'), 'unique' => __('account.errors.taken'),
            'phone.regex' => __('site.errors.phone'), '*' => __('site.errors.invalid'),
        ];
    }
}
