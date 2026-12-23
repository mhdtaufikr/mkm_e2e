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

        // The original BOM format and five-location calculation belong to Stamping.
        if ($code === 'engine' && ($request->is('bom/store', 'bom/upload', 'bom/export', 'bom/template', 'api', 'data', 'L302', 'L305', 'L310', 'L306'))) {
            abort(409, 'Use Engine E2E Ledger and Master BOM.');
        }
        return $next($request);
    }
}
