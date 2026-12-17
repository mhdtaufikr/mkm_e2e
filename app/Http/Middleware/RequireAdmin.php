<?php

namespace App\Http\Middleware;

use Closure;

class RequireAdmin
{
    public function handle($request, Closure $next)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Akses hanya untuk Admin.');
        return $next($request);
    }
}
