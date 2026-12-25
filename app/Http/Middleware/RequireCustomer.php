<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RequireCustomer
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('customer')->check()) {
            return $next($request);
        }
        if ($request->isMethod('GET')) {
            // Clé à part : l'admin utilise déjà url.intended.
            session(['customer_intended' => $request->fullUrl()]);
        }

        return redirect()->route('account.login');
    }
}
