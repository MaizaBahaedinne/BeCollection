<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Déconnecte un client dont le mot de passe a changé ailleurs. */
class CheckCustomerSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('customer');
        if ($customer = $guard->user()) {
            if ($guard->viaRemember()) {
                session(['customer_key' => $customer->session_key]);
            } elseif (! hash_equals($customer->session_key, (string) session('customer_key'))) {
                $guard->logoutCurrentDevice();
                session()->forget('customer_key');
            }
        }

        return $next($request);
    }
}
