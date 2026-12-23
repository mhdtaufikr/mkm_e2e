<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Pagination\LengthAwarePaginator;
use Carbon\Carbon;

class IwsLedgerController extends Controller
{
    public function index(Request $request)
    {
        [$filters, $query] = $this->filteredMovements($request);

        $locations = (clone $query)->selectRaw("location, COUNT(DISTINCT order_id) as orders, COUNT(DISTINCT code) as products,
            SUM(CASE WHEN direction = 'inbound' THEN 1 ELSE 0 END) as inbound_lines,
            SUM(CASE WHEN direction = 'outbound' THEN 1 ELSE 0 END) as outbound_lines")
            ->groupBy('location')->orderBy('location')->get();
        $summary = (clone $query)->selectRaw('COUNT(*) as line_count, COUNT(DISTINCT order_id) as orders, COUNT(DISTINCT code) as products, COUNT(DISTINCT location) as locations')->first();
        $locationQuantities = (clone $query)->selectRaw("location, unit,
            SUM(CASE WHEN direction = 'inbound' THEN qty ELSE 0 END) as received,
            SUM(CASE WHEN direction = 'outbound' THEN qty ELSE 0 END) as supply")
            ->groupBy('location', 'unit')->orderBy('unit')->get()->groupBy('location');
        $routes = (clone $query)->whereNotNull('origin')->whereNotNull('destination')
            ->selectRaw('origin, destination, COUNT(DISTINCT order_id) as orders, COUNT(*) as line_count')
            ->groupBy('origin', 'destination')->orderByDesc('orders')->get();
        $balanceQuery = (clone $query)->selectRaw("location, code, unit,
            SUM(CASE WHEN direction = 'inbound' THEN qty ELSE 0 END) as received,
            SUM(CASE WHEN direction = 'outbound' THEN qty ELSE 0 END) as supply,
            SUM(CASE WHEN direction = 'inbound' THEN qty ELSE -qty END) as net_movement")
            ->groupBy('location', 'code', 'unit');
        $negativeBalances = DB::query()->fromSub(
            (clone $balanceQuery)->havingRaw("SUM(CASE WHEN direction = 'inbound' THEN qty ELSE -qty END) < 0"),
            'negative_movements'
        )->count();
        $materialPage = max(1, (int) $request->query('balance_page', 1));
        $codes = (clone $query)->select('code')->distinct()->orderBy('code')->forPage($materialPage, 12)->get();
        $materialCodes = new LengthAwarePaginator($codes, $summary->products, 12, $materialPage, [
            'path' => $request->url(), 'pageName' => 'balance_page', 'query' => $request->query(),
        ]);
        $balances = (clone $balanceQuery)->whereIn('code', $materialCodes->pluck('code'))
            ->orderBy('location')->get()->groupBy('code');
        $conversion = $this->conversionUsage(clone $query, $filters['scope']);
        $movements = $query->orderByDesc('occurred_at')->orderByDesc('id')->paginate(50)->withQueryString();
        $locationOptions = DB::table('iws_movements')->where('plant', $filters['scope'])
            ->select('location', 'origin', 'destination', 'transit_location')->distinct()->get()
            ->flatMap(fn ($row) => array_values((array) $row))->filter()->unique()->sort()->values();
        $expectedLocations = config('iws.'.$filters['scope'], []);
        $endpointCounts = collect();
        foreach (['origin', 'destination', 'transit_location'] as $column) {
            $references = (clone $query)->whereNotNull($column)->whereColumn($column, '<>', 'location')
                ->selectRaw($column.' as endpoint, COUNT(*) as line_count')->groupBy($column)->get();
            foreach ($references as $reference) {
                $endpointCounts[$reference->endpoint] = ($endpointCounts[$reference->endpoint] ?? 0) + $reference->line_count;
            }
        }
        $observedEndpoints = $endpointCounts->keys();
        $unobserved = collect($expectedLocations)->diff($locations->pluck('location')->merge($observedEndpoints));
        $lastSync = Cache::get('iws.last_sync_at');
        $tv = $request->routeIs('monitoring', 'iws.monitoring');
        $dashboardRoute = $tv ? 'iws.monitoring' : ($request->routeIs('home') ? 'home' : 'iws.index');
        $flowGroups = collect(config('iws.flow_groups.'.$filters['scope'], []));
        $groupLocations = $flowGroups->flatMap(fn ($group) => $group['locations']);
        $locationOptions = $locationOptions->merge($expectedLocations)->merge($groupLocations)->unique()->sort()->values();
        $otherLocations = $locations->pluck('location')->merge($observedEndpoints)->unique()->diff($groupLocations)->sort()->values();
        if ($otherLocations->isNotEmpty()) {
            $flowGroups->push(['name' => $filters['scope'] === 'shared' ? 'Shared distribution & unclassified' : 'Distribution & other locations', 'tone' => 'indigo', 'locations' => $otherLocations->all()]);
        }
        $locationsByCode = $locations->keyBy('location');
        $days = Carbon::parse($filters['start'])->diffInDays(Carbon::parse($filters['end'])) + 1;
        $completeDays = null;
        if ($days <= 366) {
            $completeDays = 0;
            for ($day = Carbon::parse($filters['start']); $day->toDateString() <= $filters['end']; $day->addDay()) {
                $completeDays += Cache::has('iws.sync_day.'.$day->toDateString()) ? 1 : 0;
            }
        }

        return view('iws.index', compact('filters', 'locations', 'summary', 'routes', 'movements', 'locationOptions', 'unobserved', 'lastSync', 'tv', 'balances', 'days', 'completeDays', 'conversion',
            'negativeBalances', 'materialCodes', 'flowGroups', 'locationsByCode', 'locationQuantities', 'endpointCounts', 'dashboardRoute'));
    }

    private function conversionUsage($query, string $plant)
    {
        $links = DB::table('iws_bom_links')->where('plant', $plant)->get()->map(function ($link) {
            $link->source = 'E2E BOM';
            return $link;
        });
        if ($plant === 'stamping') {
            // Existing Stamping BQ expresses press output per raw material unit.
            $legacy = DB::table('mst_boms')->where('bq', '>', 0)->get()
                ->groupBy('after_press')
                ->filter(fn ($rows) => $rows->pluck('bq')->unique()->count() === 1 && $rows->pluck('raw_material')->unique()->count() === 1)
                ->map(function ($rows) {
                    $row = $rows->first();
                    return (object) [
                        'input_code' => $row->raw_material, 'output_code' => $row->after_press,
                        'process' => 'L305', 'input_qty' => 1, 'output_qty' => $row->bq,
                        'source' => 'Stamping Master BOM',
                    ];
                });
            $existing = $links->map(fn ($row) => $row->input_code.'|'.$row->output_code.'|'.$row->process)->all();
            $links = $links->concat($legacy->reject(fn ($row) => in_array($row->input_code.'|'.$row->output_code.'|'.$row->process, $existing, true)));
        }
        if ($links->isEmpty()) {
            return collect();
        }
        $outputs = $query->where('direction', 'inbound')
            ->selectRaw('location, code, part_no, unit, SUM(qty) as output_qty')
            ->groupBy('location', 'code', 'part_no', 'unit')->get();
        $byLocation = $outputs->groupBy('location');
        return $links->flatMap(function ($link) use ($byLocation) {
            $matching = $byLocation->get($link->process, collect())->filter(
                fn ($row) => $row->code === $link->output_code || $row->part_no === $link->output_code
            );
            return $matching->groupBy('unit')->map(function ($rows, $unit) use ($link) {
                $output = $rows->sum('output_qty');
                return [
                    'process' => $link->process, 'input' => $link->input_code, 'output' => $link->output_code,
                    'received' => $output, 'unit' => $unit, 'requirement' => $output * $link->input_qty / $link->output_qty,
                    'source' => $link->source,
                ];
            })->values();
        });
    }

    public function data(Request $request)
    {
        [, $query] = $this->filteredMovements($request);
        $rows = $query->orderByDesc('occurred_at')->orderByDesc('id')->paginate(50);
        return response()->json(['data' => $rows->items(), 'meta' => ['total' => $rows->total(), 'page' => $rows->currentPage()]]);
    }

    public function stock(Request $request)
    {
        $filters = $request->validate([
            'location' => 'required|string|max:100',
            'code' => 'required|string|max:150',
            'scope' => 'nullable|in:plant,shared',
        ]);
        $plant = ($filters['scope'] ?? null) === 'shared' ? 'shared' : $request->attributes->get('plant')['code'];
        $locationId = DB::table('iws_movements')->where('plant', $plant)
            ->where('location', $filters['location'])->where('code', $filters['code'])->value('location_id');
        if (!$locationId) {
            $locationId = DB::table('iws_stock_snapshots')->where('plant', $plant)
                ->where('location', $filters['location'])->where('code', $filters['code'])->value('location_id');
        }
        abort_if(!$locationId, 404);
        $records = collect();
        $error = null;
        try {
            $payload = Http::withHeaders(['x-api-key' => config('iws.api_key')])->timeout(45)
                ->get('https://api.mile.app/public/v1/warehouse/inventory', [
                    'location_id' => $locationId, 'code' => $filters['code'], 'limit' => 10, 'page' => 1,
                ])->throw()->json();
            $collection = $payload['collection'] ?? [];
            if (!isset($collection['data']) || !is_array($collection['data'])) {
                throw new \RuntimeException('Invalid IWS inventory response.');
            }
            $records = collect($collection['data'] ?? [])->filter(
                fn ($row) => ($row['location_id'] ?? null) === $locationId && ($row['code'] ?? null) === $filters['code']
            );
            if (($collection['last_page'] ?? 1) > 1) {
                $error = 'The API returned additional inventory pages. Displaying matching records from the first page.';
            }
        } catch (\Throwable $exception) {
            $error = 'IWS inventory could not be retrieved. Please retry.';
        }
        return view('iws.stock', compact('filters', 'plant', 'records', 'error'));
    }

    private function filteredMovements(Request $request): array
    {
        $filters = $request->validate([
            'start' => 'nullable|date_format:Y-m-d',
            'end' => 'nullable|date_format:Y-m-d|after_or_equal:start',
            'scope' => 'nullable|in:plant,shared',
            'location' => 'nullable|string|max:100',
            'direction' => 'nullable|in:inbound,outbound',
            'q' => 'nullable|string|max:150',
        ]);
        $today = now(config('ledger.timezone', 'Asia/Jakarta'));
        $filters['start'] = ($filters['start'] ?? null) ?: $today->copy()->startOfMonth()->toDateString();
        $filters['end'] = ($filters['end'] ?? null) ?: $today->toDateString();
        abort_if($filters['start'] > $filters['end'], 422, 'Invalid date range.');
        $filters['scope'] = ($filters['scope'] ?? 'plant') === 'shared' ? 'shared' : $request->attributes->get('plant')['code'];
        $query = DB::table('iws_movements')->where('plant', $filters['scope'])
            ->whereBetween('occurred_at', [$filters['start'].' 00:00:00', $filters['end'].' 23:59:59']);
        if (!empty($filters['location'])) {
            $query->where(function ($query) use ($filters) {
                foreach (['location', 'origin', 'destination', 'transit_location'] as $field) {
                    $query->orWhere($field, $filters['location']);
                }
            });
        }
        if (!empty($filters['direction'])) {
            $query->where('direction', $filters['direction']);
        }
        if (!empty($filters['q'])) {
            $search = '%'.$filters['q'].'%';
            $query->where(function ($query) use ($search) {
                foreach (['code', 'part_no', 'group_no', 'serial', 'reference', 'origin', 'destination', 'product_name'] as $column) {
                    $query->orWhere($column, 'like', $search);
                }
            });
        }
        return [$filters, $query];
    }

    public function bom(Request $request)
    {
        $plant = $request->attributes->get('plant')['code'];
        $search = trim($request->validate(['q' => 'nullable|string|max:150'])['q'] ?? '');
        $products = DB::table('iws_movements')->where('plant', $plant)
            ->whereIn('location', config('iws.'.$plant))
            ->selectRaw('location, code, part_no, group_no, MAX(product_name) as product_name, MAX(process) as process,
                MAX(product_model) as product_model, MAX(part_type) as part_type, MAX(api_bq) as api_bq, COUNT(*) as observations')
            ->groupBy('location', 'code', 'part_no', 'group_no')->orderBy('location')->orderBy('code')->get();

        $links = DB::table('iws_bom_links')->where('plant', $plant)->orderBy('process')->orderBy('output_code')->get();
        $knownCodes = collect();
        $knownPairs = collect();
        foreach ($links as $link) {
            $knownCodes->push($link->input_code, $link->output_code);
            $knownPairs->push($link->input_code.'|'.$link->output_code);
        }
        if ($plant === 'stamping') {
            foreach (DB::table('mst_boms')->get() as $bom) {
                $knownCodes->push($bom->raw_material, $bom->after_press, $bom->after_welding, $bom->finish_good);
                $knownPairs->push($bom->raw_material.'|'.$bom->after_press, $bom->after_press.'|'.$bom->after_welding);
            }
        }

        $covered = array_fill_keys($knownCodes->filter()->unique()->all(), true);
        $pairs = array_fill_keys($knownPairs->unique()->all(), true);
        $sourceProducts = $products->where('location', $plant === 'stamping' ? 'L301' : 'L404');
        $observedCodes = array_fill_keys($sourceProducts->pluck('code')->merge($sourceProducts->pluck('part_no'))->filter()->unique()->all(), true);
        // Group numbers are evidence for review. A group number can be a grouping/alias instead of a component.
        $products = $products->map(function ($row) use ($plant, $covered, $pairs, $observedCodes) {
            $row->output = $row->part_no ?: $row->code;
            $row->input = $row->group_no && $row->group_no !== $row->output ? $row->group_no : null;
            $row->input_observed = $row->input && isset($observedCodes[$row->input]);
            $row->covered = isset($covered[$row->output]) || isset($covered[$row->code]);
            $row->pair_confirmed = $row->input && isset($pairs[$row->input.'|'.$row->output]);
            $row->candidate = $row->input && !$row->pair_confirmed && (
                ($plant === 'stamping' && $row->location === 'L305' && ($row->input_observed || $row->input !== $row->code)) ||
                ($plant === 'engine' && $row->input_observed && $row->input !== $row->code &&
                    !in_array($row->location, ['L404', 'L402', 'L403', 'NOUBA'], true))
            );
            return $row;
        });

        $total = $products->count();
        $missing = $products->where('covered', false)->count();
        $candidates = $products->where('candidate', true)->count();
        $familyCandidates = $plant === 'engine' ? app(\App\Services\IwsMaterialFlow::class)->engineFamilyCandidates($products, $pairs) : collect();
        $products = $products->filter(function ($row) use ($search) {
            return $search === '' || stripos(implode(' ', [$row->location, $row->code, $row->part_no, $row->group_no, $row->product_name]), $search) !== false;
        })->sortByDesc('candidate')->values();
        $page = max(1, (int) $request->query('page', 1));
        $products = new \Illuminate\Pagination\LengthAwarePaginator($products->forPage($page, 75), $products->count(), 75, $page, [
            'path' => $request->url(), 'query' => $request->query(),
        ]);
        $serialCandidates = $this->serialCandidates($plant, $pairs)
            ->filter(fn ($row) => $search === '' || stripos(implode(' ', [$row['input'], $row['output'], $row['from'], $row['to']]), $search) !== false)
            ->sortByDesc('observations')->values();
        $familyCandidates = $familyCandidates->filter(fn ($row) => $search === '' || stripos(implode(' ', $row), $search) !== false);

        return view('iws.bom', compact('plant', 'products', 'links', 'total', 'missing', 'candidates', 'search', 'serialCandidates', 'familyCandidates'));
    }

    private function serialCandidates(string $plant, array $confirmedPairs)
    {
        $seen = [];
        $candidates = [];
        $locations = array_diff(config('iws.'.$plant), ['CKD COMPLETE STAMPING', 'NOUBA']);
        $movements = DB::table('iws_movements')->where('plant', $plant)
            ->whereIn('location', $locations)
            ->whereNotNull('serial')->where('serial', '<>', '')
            ->select('location', 'code', 'part_no', 'serial', 'occurred_at')
            ->orderBy('occurred_at')->orderBy('id')->cursor();

        foreach ($movements as $movement) {
            $code = $movement->location === 'L301' ? $movement->code : ($movement->part_no ?: $movement->code);
            $serial = strtoupper($movement->serial);
            $matching = [];
            $prefix = $serial;
            do {
                foreach ($seen[$prefix] ?? [] as $previousCode => $previous) {
                    if ($previousCode !== $code && $previous['location'] !== $movement->location && $previous['at'] < $movement->occurred_at) {
                        $matching[$previousCode] = $previous;
                    }
                }
                $separator = strrpos($prefix, '-');
                $prefix = $separator === false ? '' : substr($prefix, 0, $separator);
            } while ($prefix !== '');

            // A serial may be reused by multiple products. Review only one unambiguous predecessor.
            if (count($matching) === 1) {
                $input = array_key_first($matching);
                $previous = $matching[$input];
                if (!isset($confirmedPairs[$input.'|'.$code])) {
                    $key = $input.'|'.$code.'|'.$previous['location'].'|'.$movement->location;
                    if (!isset($candidates[$key])) {
                        $candidates[$key] = [
                            'input' => $input, 'output' => $code, 'from' => $previous['location'],
                            'to' => $movement->location, 'serial' => $serial, 'observations' => 0,
                        ];
                    }
                    $candidates[$key]['observations']++;
                }
            }
            $seen[$serial][$code] = ['location' => $movement->location, 'at' => $movement->occurred_at];
        }

        return collect($candidates);
    }

    public function storeBom(Request $request)
    {
        $data = $request->validate([
            'input_code' => 'required|string|max:150|different:output_code',
            'output_code' => 'required|string|max:150',
            'process' => 'required|string|max:100',
            'input_qty' => 'required|numeric|min:0.0001|max:999999999999',
            'output_qty' => 'required|numeric|min:0.0001|max:999999999999',
        ]);
        $plant = $request->attributes->get('plant')['code'];
        $data['input_code'] = strtoupper($data['input_code']);
        $data['output_code'] = strtoupper($data['output_code']);
        $data['process'] = strtoupper($data['process']);
        if ($data['input_code'] === $data['output_code']) {
            throw \Illuminate\Validation\ValidationException::withMessages(['output_code' => 'Output code must differ from component code.']);
        }
        $identity = array_intersect_key($data, array_flip(['input_code', 'output_code', 'process'])) + ['plant' => $plant];
        $existing = DB::table('iws_bom_links')->where($identity)->first();
        DB::table('iws_bom_links')->upsert([
            $data + ['plant' => $plant, 'created_at' => $existing->created_at ?? now(), 'updated_at' => now()],
        ], ['plant', 'input_code', 'output_code', 'process'], ['input_qty', 'output_qty', 'updated_at']);
        return redirect()->route('iws.bom', ['plant' => $plant])->with('success', 'BOM relationship saved.');
    }
}
