<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\View;

class SelectPlant
{
    public function handle($request, Closure $next)
    {
        $code = $request->query('plant', $request->session()->get('plant', 'stamping'));
        abort_unless(is_string($code) && array_key_exists($code, config('plants')), 422, 'Plant tidak valid.');
        $plant = array_merge(config('plants.'.$code), ['code' => $code]);
        $request->attributes->set('plant', $plant);
        View::share('currentPlant', $plant);

        // Existing ledger integrations and BOM format belong exclusively to Stamping.
        if (!$plant['developed'] && !in_array($request->route()->getName(), ['home', 'monitoring', 'home.data', 'bom.index', 'plant.select', 'profile.avatar', 'users.index', 'users.update', 'logout'])) {
            abort(409, 'Plant Engine belum dikembangkan.');
        }
        return $next($request);
    }
}
