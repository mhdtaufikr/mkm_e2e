<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class IwsMaterialFlow
{
    public function definitions(string $plant): array
    {
        if ($plant === 'stamping') {
            return [
                'l301' => ['label'=>'L301','name'=>'Raw Material','tone'=>'emerald','locations'=>['L301']],
                'l302' => ['label'=>'L302','name'=>'Production Press','tone'=>'amber','locations'=>['L302']],
                'l305' => ['label'=>'L305','name'=>'After Press','tone'=>'sky','locations'=>['L305']],
                'hw' => ['label'=>'HW','name'=>'Hand Work','tone'=>'cyan','locations'=>['HW','THW','WELDJ','WD','WELDB','WELDB ( REV )','WELDEF','WELDEF ( REV )','WELDINGI','WELDINGI ( REV )','WELDINGC']],
                'l310' => ['label'=>'L310','name'=>'Warehouse WIP','tone'=>'violet','locations'=>['L310']],
                'l306' => ['label'=>'L306','name'=>'Finished Good','tone'=>'indigo','locations'=>['L306']],
                'l303' => ['label'=>'L303','name'=>'Vendor Warehouse','tone'=>'cyan','locations'=>['L303']],
                'nouba_l310' => ['label'=>'NOUBA L310','name'=>'NOUBA WIP','tone'=>'violet','locations'=>['NOUBA L310']],
                'other_supply' => ['label'=>'L331 / SL FRAME','name'=>'Other Stock Transfers','tone'=>'sky','locations'=>['L331','SL FRAME FACK B','SLFRAME']],
            ];
        }
        return [
            'l404' => ['label'=>'L404','name'=>'Vendor Warehouse','tone'=>'emerald','locations'=>['L404']],
            'machining' => ['label'=>'MACHINING','name'=>'Machining Lines','tone'=>'amber','locations'=>['SH','CC','TG','FC','CH','TC','EH','DC','FA','MACHINING']],
            'hardening' => ['label'=>'HARDENING','name'=>'Hardening','tone'=>'cyan','locations'=>['HARDENING']],
            'l403' => ['label'=>'L403','name'=>'Machining Contact','tone'=>'sky','locations'=>['L403']],
            'vendor_jml' => ['label'=>'VENDOR JML','name'=>'Vendor Process','tone'=>'violet','locations'=>['JML','VENDOR JML']],
            'ra' => ['label'=>'RA','name'=>'Shaft Rear Axle','tone'=>'amber','locations'=>['RA']],
            'nouba_fg' => ['label'=>'NOUBA FG','name'=>'NOUBA Finished Goods','tone'=>'indigo','locations'=>['NOUBA FINISHED GOODS']],
            'assembly' => ['label'=>'E/G ASSY','name'=>'Assembly','tone'=>'violet','locations'=>['E/G ASSY']],
            'l402' => ['label'=>'L402','name'=>'Engine Contact / FG','tone'=>'indigo','locations'=>['L402']],
            'tempfg' => ['label'=>'TEMPFG','name'=>'Temporary Finished Goods','tone'=>'cyan','locations'=>['TEMPFG']],
            'krm' => ['label'=>'KRM','name'=>'NOUBA KRM / Customer','tone'=>'indigo','locations'=>['KRM','NOUBA KRM']],
            'nouba' => ['label'=>'NOUBA ENGINE','name'=>'NOUBA Engine Plant','tone'=>'cyan','locations'=>['NOUBA','NOUBA ENGINE PLANT']],
        ];
    }

    public function lanes(string $plant): array
    {
        return $plant === 'stamping' ? [
            ['name'=>'Raw material / Press / Production','stages'=>['l301','l302','l305','hw','l310','l306']],
            ['name'=>'Vendor / NOUBA / other supply to L305 or L306','stages'=>['l303','nouba_l310','other_supply']],
        ] : [
            ['name'=>'Machining & hardening → L403 / Vendor JML','stages'=>['l404','machining','hardening','l403','vendor_jml']],
            ['name'=>'Rear axle → NOUBA Finished Goods','stages'=>['ra','nouba_fg']],
            ['name'=>'Assembly → L402 → Temporary FG → KRM / NOUBA Engine Plant','stages'=>['assembly','l402','tempfg','krm','nouba']],
        ];
    }

    public function referenceRoutes(string $plant)
    {
        $today = now(config('ledger.timezone', 'Asia/Jakarta'));
        $evidence = [];
        $orders = DB::table('iws_movements')->where('plant', $plant)
            ->whereBetween('occurred_at', [$today->copy()->startOfMonth()->startOfDay(), $today->copy()->endOfDay()])
            ->whereNotNull('origin')->whereNotNull('destination')
            ->select('order_id','origin','destination','transit_location')->distinct()->get();
        foreach ($orders as $order) {
            $evidence[$order->origin.'|'.$order->destination][$order->order_id] = true;
            if ($order->transit_location && $order->origin !== $order->transit_location && $order->destination !== $order->transit_location) {
                $evidence[$order->origin.'|'.$order->transit_location][$order->order_id] = true;
                $evidence[$order->transit_location.'|'.$order->destination][$order->order_id] = true;
            }
        }
        return collect(config('iws.reference_routes.'.$plant))->map(fn ($route) => [
            'origin'=>$route[0], 'destination'=>$route[1], 'description'=>$route[2],
            'orders'=>count($evidence[$route[0].'|'.$route[1]] ?? []),
        ]);
    }

    public function movements(string $plant)
    {
        $locations = collect($this->definitions($plant))->flatMap(fn ($stage) => $stage['locations'])->all();
        $today = now(config('ledger.timezone', 'Asia/Jakarta'));
        $rows = DB::table('iws_movements')->where('plant', $plant)->whereIn('location', $locations)
            ->whereBetween('occurred_at', [$today->copy()->startOfMonth()->startOfDay(), $today->copy()->endOfDay()])
            ->selectRaw("location, code, unit,
                CASE WHEN COUNT(DISTINCT NULLIF(part_no, '')) = 1 THEN MAX(NULLIF(part_no, '')) ELSE NULL END AS part_no,
                MAX(product_name) as product_name, MAX(process) as process,
                SUM(CASE WHEN direction = 'inbound' THEN qty ELSE 0 END) as received,
                SUM(CASE WHEN direction = 'outbound' THEN qty ELSE 0 END) as supply")
            ->groupBy('location', 'code', 'unit')->orderBy('location')->orderBy('code')->get();
        $stocks = DB::table('iws_stock_snapshots')->where('plant', $plant)->whereIn('location', $locations)->get()
            ->groupBy(fn ($row) => $row->location.'|'.$row->code);
        $unitCounts = $rows->countBy(fn ($row) => $row->location.'|'.$row->code);
        $entries = $rows->map(function ($row) use ($stocks, $unitCounts) {
            $key = $row->location.'|'.$row->code;
            $stock = $unitCounts->get($key) === 1 ? $stocks->get($key, collect())->first() : null;
            return $this->entry($row, $stock);
        });
        $keys = $rows->map(fn ($row) => $row->location.'|'.$row->code)->flip();
        foreach ($stocks as $key => $records) {
            if ($keys->has($key) || $records->count() !== 1) {
                continue;
            }
            $stock = $records->first();
            $entries->push($this->entry((object) [
                'location'=>$stock->location, 'code'=>$stock->code, 'part_no'=>null, 'unit'=>null,
                'product_name'=>null, 'process'=>null, 'received'=>0, 'supply'=>0,
            ], $stock));
        }
        // Endpoint references are evidence of quantity routed to a location; keep them separate from posted receipts.
        foreach (['destination','transit_location'] as $endpoint) {
            $referenceQuery = DB::table('iws_movements')->where('plant', $plant)->where('direction', 'outbound')
                ->whereBetween('occurred_at', [$today->copy()->startOfMonth()->startOfDay(), $today->copy()->endOfDay()])
                ->whereIn($endpoint, $locations)->whereColumn($endpoint, '<>', 'location');
            if ($endpoint === 'transit_location') {
                $referenceQuery->where(fn ($query) => $query->whereNull('destination')->orWhereColumn('transit_location', '<>', 'destination'));
            }
            $references = $referenceQuery
                ->selectRaw($endpoint." as location, code, unit, SUM(qty) as transfer_qty, MAX(part_no) as part_no")
                ->groupBy($endpoint,'code','unit')->get();
            foreach ($references as $reference) {
                $index = $entries->search(fn ($entry) => $entry['location'] === $reference->location && $entry['code'] === $reference->code && $entry['unit'] === $reference->unit);
                if ($index !== false) {
                    $entry = $entries->get($index);
                    $entry['transfer_qty'] = ($entry['transfer_qty'] ?? 0) + (float) $reference->transfer_qty;
                    $entries->put($index, $entry);
                } else {
                    $entries->push([
                        'material'=>$reference->part_no ?: $reference->code,'code'=>$reference->code,'location'=>$reference->location,'unit'=>$reference->unit,
                        'product_name'=>null,'process'=>null,'beginning'=>null,'received'=>null,'supply'=>null,'stock'=>null,
                        'stock_at'=>null,'stock_source'=>'Transfer endpoint','transfer_qty'=>(float) $reference->transfer_qty,
                    ]);
                }
            }
        }
        return $this->estimateUnpostedSupply($plant, $entries);
    }

    private function estimateUnpostedSupply(string $plant, $entries)
    {
        $routes = collect(config('iws.reference_routes.'.$plant));
        $sourcesByDestination = $routes->groupBy(fn ($route) => $route[1]);
        $routeKeys = $routes->map(fn ($route) => $route[0].'|'.$route[1])->flip();
        $byCode = $entries->groupBy('code', true);
        foreach ($entries as $receipt) {
            if (!is_numeric($receipt['received']) || $receipt['received'] <= 0) {
                continue;
            }
            $sources = $sourcesByDestination->get($receipt['location'], collect())->map(fn ($route) => $route[0])->all();
            if (empty($sources)) {
                continue;
            }
            // A destination receipt can support an estimated supply only when the same product
            // and unit have one eligible source. Reciprocal WIP transfers remain unresolved.
            $matches = $byCode->get($receipt['code'], collect())->filter(
                fn ($entry) => in_array($entry['location'], $sources, true) &&
                    $entry['unit'] === $receipt['unit'] &&
                    ($entry['received'] !== null || $entry['stock'] !== null)
            );
            if ($matches->count() !== 1) {
                continue;
            }
            $index = $matches->keys()->first();
            $source = $entries->get($index);
            if ($source['supply'] === null || $source['supply'] != 0 ||
                $routeKeys->has($receipt['location'].'|'.$source['location'])) {
                continue;
            }
            $source['derived_supply'] = ($source['derived_supply'] ?? 0) + $receipt['received'];
            $source['derived_destinations'] = array_values(array_unique(array_merge($source['derived_destinations'] ?? [], [$receipt['location']])));
            $entries->put($index, $source);
        }
        return $entries;
    }

    private function entry($row, $stock): array
    {
            return [
            'material'=>$row->location === 'L301' ? $row->code : ($row->part_no ?: $row->code),
            'code'=>$row->code, 'location'=>$row->location, 'unit'=>$row->unit,
            'product_name'=>$row->product_name, 'process'=>$row->process,
            'beginning'=>null, 'received'=>(float) $row->received, 'supply'=>(float) $row->supply,
            'stock'=>$stock && $stock->goods_qty !== null ? (float) $stock->goods_qty : null,
            'stock_at'=>$stock->calculated_at ?? $stock->fetched_at ?? null,
            'stock_source'=>'IWS goods qty',
        ];
    }

    public function stage(array $entries): array
    {
        return [
            'material'=>collect($entries)->pluck('material')->unique()->implode(' / ') ?: '-',
            'entries'=>array_values($entries),
            'beginning'=>null, 'received'=>null, 'supply'=>null, 'stock'=>null,
            'has_negative'=>collect($entries)->contains(fn ($entry) => $entry['stock'] !== null && $entry['stock'] < 0),
        ];
    }

    public function flowRow(string $plant, array $codes, $entries, string $type, ?string $title = null): array
    {
        $codes = array_values(array_unique(array_filter($codes)));
        $matches = $entries->filter(fn ($row) => in_array($row['code'], $codes, true) || in_array($row['material'], $codes, true));
        $stages = [];
        foreach ($this->definitions($plant) as $key => $definition) {
            $stages[$key] = $this->stage($matches->filter(fn ($row) => in_array($row['location'], $definition['locations'], true))->values()->all());
        }

        return [
            'primary_material'=>$title ?: ($codes[0] ?? '-'),
            'has_negative'=>$matches->contains(fn ($row) => $row['stock'] !== null && $row['stock'] < 0),
            'has_pending'=>$matches->contains(fn ($row) => $row['stock'] === null) || $type !== 'Confirmed BOM',
            'flow_type'=>$type, 'stages'=>$stages,
            'branch'=>['index'=>1,'total'=>1,'path'=>implode(' → ', $codes)],
        ];
    }

    public function engineRows($entries): array
    {
        $rows = [];
        $covered = [];
        $links = DB::table('iws_bom_links')->where('plant', 'engine')->get();
        $outputs = $links->groupBy('output_code');
        $terminalOutputs = $outputs->keys()->diff($links->pluck('input_code'))->values();
        if ($terminalOutputs->isEmpty()) {
            $terminalOutputs = $outputs->keys();
        }
        foreach ($terminalOutputs as $output) {
            $codes = $this->componentCodes($output, $outputs, []);
            $rows[] = $this->flowRow('engine', $codes, $entries, 'Confirmed BOM', $output);
            $covered = array_merge($covered, $codes);
        }
        $products = collect($entries)->map(fn ($row) => (object) $row);
        $pairs = array_fill_keys($links->map(fn ($link) => $link->input_code.'|'.$link->output_code)->all(), true);
        $families = $this->engineFamilyCandidates($products, $pairs)->groupBy(fn ($pair) => substr($pair['input'], 0, 8));
        foreach ($families as $family) {
            $codes = $family->flatMap(fn ($pair) => [$pair['input'], $pair['output']])->unique()->values()->all();
            $rows[] = $this->flowRow('engine', $codes, $entries, 'BOM candidate', end($codes));
            $covered = array_merge($covered, $codes);
        }
        $unmapped = $entries->filter(fn ($entry) => !in_array($entry['code'], $covered, true) && !in_array($entry['material'], $covered, true));
        $unmappedProducts = $unmapped->groupBy('material')->sortKeys()
            ->sortByDesc(fn ($product) => $product->contains(fn ($row) => in_array($row['location'], ['L403','L402','E/G ASSY','RA'], true)));
        foreach ($unmappedProducts->keys() as $code) {
            $rows[] = $this->flowRow('engine', [$code], $unmapped, 'Observed material');
        }
        return $rows;
    }

    private function componentCodes(string $output, $links, array $visited): array
    {
        if (in_array($output, $visited, true)) {
            return [];
        }
        $visited[] = $output;
        $codes = [];
        foreach ($links->get($output, collect()) as $link) {
            $codes = array_merge($codes, $this->componentCodes($link->input_code, $links, $visited));
        }
        return array_values(array_unique(array_merge($codes, [$output])));
    }
    public function engineFamilyCandidates($products, array $confirmedPairs)
    {
        $families = $products->filter(fn ($row) => in_array($row->location, ['SH', 'RA', 'HARDENING', 'L404'], true))
            ->map(function ($row) {
                $name = strtoupper($row->product_name.' '.$row->process);
                if (!preg_match('/^([A-Z]{2}[0-9]{6})[A-Z0-9]*$/', $row->code, $match)) {
                    return null;
                }
                $rank = null;
                if ($row->location === 'L404' && preg_match('/BLANK|CASTING|FORGING|RAW MATERIAL/', $name)) {
                    $rank = 0;
                } elseif ($row->location !== 'L404') {
                    if (preg_match('/FINISH GOOD|\(FINISH\)|OEM FINISH|W\/ NUT/', $name)) {
                        $rank = 30;
                    } elseif (preg_match('/HARDENING|HOBBING/', $name)) {
                        $rank = 20;
                    } elseif (preg_match('/MACHINING SF|\bWIP\b/', $name)) {
                        $rank = 10;
                    }
                }
                if ($rank === null) {
                    return null;
                }
                $row->family = $match[1];
                $row->rank = $rank;
                $row->variant = preg_match('/\b(OEM|OES)\b/', $name, $variant) ? $variant[1] : null;
                return $row;
            })->filter()->unique(fn ($row) => $row->location.'|'.$row->code)->groupBy('family');

        return $families->flatMap(function ($members) use ($confirmedPairs) {
            $candidates = [];
            $stages = $members->groupBy('rank')->sortKeys()->values();
            for ($index = 1; $index < $stages->count(); $index++) {
                foreach ($stages[$index - 1] as $input) {
                    foreach ($stages[$index] as $output) {
                        if ($input->code === $output->code ||
                            ($input->variant && $output->variant && $input->variant !== $output->variant) ||
                            isset($confirmedPairs[$input->code.'|'.$output->code])) {
                            continue;
                        }
                        $candidates[] = [
                            'input' => $input->code, 'output' => $output->code,
                            'from' => $input->location, 'to' => $output->location,
                            'input_name' => $input->product_name, 'output_name' => $output->product_name,
                        ];
                    }
                }
            }
            return $candidates;
        });
    }

}
