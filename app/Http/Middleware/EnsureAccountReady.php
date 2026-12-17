<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;

class EnsureAccountReady
{
    public function handle($request, Closure $next)
    {
        if (!$request->user()->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('auth.contact-admin')->withErrors(['sso' => 'Akun tidak aktif. Hubungi Administrator / IT.']);
        }
        return $next($request);
    }
}
