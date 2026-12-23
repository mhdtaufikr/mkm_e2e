<?php

namespace App\Http\Controllers;
use DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Request;
use Yajra\DataTables\DataTables;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $plant = $request->attributes->get('plant')['code'];
        $ledger = app(\App\Services\IwsMaterialFlow::class);
        $entries = $ledger->movements($plant);
        $rows = $this->flowRows($plant, $ledger, $entries);
        $dashboard = $this->flowDashboard($plant, $ledger, $entries, $rows);
        $initialRows = $this->paginateFlows($rows, 0, 12);

        return view('home.index', compact('dashboard', 'initialRows'));
    }

    public function bomFlow(Request $request)
    {
        abort_unless($request->attributes->get('plant')['code'] === 'stamping', 404);
        return $this->index($request);
    }

    public function monitoring(Request $request)
    {
        return $this->index($request);
    }

    public function bomFlowMonitoring()
    {
        abort_unless(request()->attributes->get('plant')['code'] === 'stamping', 404);
        return view('monitoring.index', ['dashboard' => $this->dashboardSummary()]);
    }

    public function getData(Request $request)
    {
        $validated = $request->validate([
            'offset' => 'nullable|integer|min:0',
            'limit' => 'nullable|integer|min:5|max:30',
            'q' => 'nullable|string|max:100',
            'status' => 'nullable|in:all,negative,healthy,pending',
        ]);
        $plant = $request->attributes->get('plant')['code'];
        $ledger = app(\App\Services\IwsMaterialFlow::class);
        $rows = collect($this->flowRows($plant, $ledger, $ledger->movements($plant)));
        $search = trim($validated['q'] ?? '');
        if ($search !== '') {
            $rows = $rows->filter(function ($row) use ($search) {
                if (stripos($row['primary_material'].' '.$row['branch']['path'], $search) !== false) {
                    return true;
                }
                foreach ($row['stages'] as $stage) {
                    foreach ($stage['entries'] ?? [$stage] as $entry) {
                        if (stripos(($entry['material'] ?? '').' '.($entry['code'] ?? '').' '.($entry['location'] ?? ''), $search) !== false) {
                            return true;
                        }
                    }
                }
                return false;
            });
        }
        $status = $validated['status'] ?? 'all';
        if ($status === 'negative') {
            $rows = $rows->where('has_negative', true);
        } elseif ($status === 'healthy') {
            $rows = $rows->where('has_negative', false)->where('has_pending', false);
        } elseif ($status === 'pending') {
            $rows = $rows->where('has_pending', true);
        }
        return response()->json($this->paginateFlows($rows->values()->all(), (int) ($validated['offset'] ?? 0), (int) ($validated['limit'] ?? 12)));
    }

    private function paginateFlows(array $rows, int $offset, int $limit): array
    {
        $items = array_slice($rows, $offset, $limit);
        return ['data'=>$items, 'meta'=>[
            'offset'=>$offset, 'next_offset'=>$offset+count($items), 'loaded'=>count($items),
            'total'=>count($rows), 'has_more'=>$offset+count($items)<count($rows),
        ]];
    }

    private function flowRows(string $plant, \App\Services\IwsMaterialFlow $ledger, $entries): array
    {
        if ($plant === 'engine') {
            return $ledger->engineRows($entries);
        }

        // Retain all original BOM branches and their five established ledger snapshots.
        $source = DB::table('flow_process_view')->orderBy('Raw Material (L301)')
            ->orderBy('After Press Material (L305)')->orderBy('Finish Good (L306)')->get();
        $metadata = $this->branchMetadata();
        $latestL306 = DB::table('l306_s')->max('date');
        $latestL310 = DB::table('l310_s')->max('date');
        $finishSupply = DB::table('l306_s')->where('date', $latestL306)->pluck('supply','material_name');
        $definitions = $ledger->definitions('stamping');
        $rows = [];
        $knownCodes = [];
        $knownPairs = [];
        foreach ($source as $row) {
            $item = $this->normalizeFlowRow($row);
            $raw = $item['stages']['l301']['material'];
            $press = $item['stages']['l305']['material'];
            $fg = $item['stages']['l306']['material'];
            $codes = array_values(array_unique([$raw, $press, $fg]));
            $knownCodes = array_merge($knownCodes, $codes);
            $knownPairs[$raw.'|'.$press] = true;
            $matched = $entries->filter(fn ($entry) => in_array($entry['code'], $codes, true) || in_array($entry['material'], $codes, true))->values();
            $legacyNouba = $item['stages']['l310'];
            $legacyNouba['location'] = 'NOUBA L310';
            $legacyNouba['stock_source'] = 'Legacy L310 / same NOUBA API ID';
            $legacyNouba['stock_at'] = $latestL310;
            $item['stages']['l306']['supply'] = $finishSupply->has($fg) ? (float) $finishSupply->get($fg) : null;
            foreach (['l303','nouba_l310','hw','l310','other_supply'] as $stageKey) {
                $stageEntries = $matched->filter(fn ($entry) => in_array($entry['location'], $definitions[$stageKey]['locations'], true))->values()->all();
                // The legacy "L310" API ID is actually NOUBA L310. Show its historical balance only in the NOUBA stage when there is no newer evidence.
                if ($stageKey === 'nouba_l310' && empty($stageEntries) && $legacyNouba['material'] !== '-') {
                    $stageEntries = [$legacyNouba];
                }
                $item['stages'][$stageKey] = $ledger->stage($stageEntries);
            }
            $item['branch'] = $metadata[$raw][$press.'|'.$fg] ?? [
                'index'=>1, 'total'=>1, 'path'=>implode(' → ', $codes),
            ];
            $visibleEntries = collect($item['stages'])->flatMap(fn ($stage) => $stage['entries'] ?? [$stage]);
            $item['has_negative'] = $visibleEntries->contains(fn ($entry) => $entry['stock'] !== null && $entry['stock'] < 0);
            $item['has_pending'] = $visibleEntries->contains(fn ($entry) => $entry['stock'] === null);
            $item['flow_type'] = 'Stamping BOM';
            $rows[] = $item;
        }
        // New confirmed component relationships and observed raw/after-press candidates
        // extend the original master without changing its existing branches.
        foreach (DB::table('iws_bom_links')->where('plant', 'stamping')->get()->groupBy('output_code') as $output => $links) {
            $codes = $links->pluck('input_code')->push($output)->unique()->values()->all();
            $rows[] = $ledger->flowRow('stamping', $codes, $entries, 'Confirmed BOM', $output);
            $knownCodes = array_merge($knownCodes, $codes);
            foreach ($links as $link) {
                $knownPairs[$link->input_code.'|'.$link->output_code] = true;
            }
        }
        $rawCodes = $entries->where('location', 'L301')->pluck('code')->flip();
        $candidates = DB::table('iws_movements')->where('plant', 'stamping')->where('location', 'L305')
            ->whereNotNull('group_no')->whereNotNull('part_no')->whereColumn('group_no','<>','part_no')
            ->select('group_no','part_no')->distinct()->orderBy('group_no')->get();
        foreach ($candidates as $candidate) {
            if (!$rawCodes->has($candidate->group_no) || isset($knownPairs[$candidate->group_no.'|'.$candidate->part_no])) {
                continue;
            }
            $codes = [$candidate->group_no, $candidate->part_no];
            $rows[] = $ledger->flowRow('stamping', $codes, $entries, 'BOM candidate', $candidate->group_no);
            $knownCodes = array_merge($knownCodes, $codes);
        }
        // Materials outside the master BOM remain visible as observed flows with all six stage slots.
        $unmapped = $entries->filter(fn ($entry) => !in_array($entry['material'], $knownCodes, true) && !in_array($entry['code'], $knownCodes, true));
        foreach ($unmapped->pluck('material')->unique()->sort() as $code) {
            $rows[] = $ledger->flowRow('stamping', [$code], $unmapped, 'Observed material');
        }
        return $rows;
    }

    private function flowDashboard(string $plant, \App\Services\IwsMaterialFlow $ledger, $entries, array $rows): array
    {
        $legacy = $plant === 'stamping' ? $this->dashboardSummary() : null;
        $stages = [];
        foreach ($ledger->definitions($plant) as $key => $definition) {
            if (isset($legacy['stages'][$key]) && $key !== 'l310') {
                $stages[$key] = $legacy['stages'][$key] + ['source'=>'BOM ledger snapshot'];
                continue;
            }
            $matches = $entries->filter(fn ($entry) => in_array($entry['location'], $definition['locations'], true));
            $stocks = $matches->filter(fn ($entry) => $entry['stock'] !== null);
            $posted = $matches->filter(fn ($entry) => $entry['received'] !== null && $entry['supply'] !== null);
            $movementEntries = $posted->filter(fn ($entry) => $entry['received'] != 0 || $entry['supply'] != 0);
            $transferEntries = $matches->whereNotNull('transfer_qty');
            $derivedEntries = $matches->whereNotNull('derived_supply');
            $units = $movementEntries->pluck('unit')->unique();
            $stages[$key] = $definition + [
                'beginning'=>null, 'stock'=>$stocks->isEmpty() ? null : $stocks->sum('stock'),
                'received'=>$posted->isEmpty() || $units->count() > 1 ? null : $movementEntries->sum('received'),
                'supply'=>$posted->isEmpty() || $units->count() > 1 ? null : $movementEntries->sum('supply'),
                'negative'=>$stocks->filter(fn ($entry) => $entry['stock'] < 0)->count(),
                'source'=>'IWS goods qty', 'stock_coverage'=>$stocks->count().'/'.$matches->count(),
                'transfer_qty'=>$transferEntries->pluck('unit')->unique()->count() > 1 ? null : $transferEntries->sum('transfer_qty'),
                'derived_supply'=>$derivedEntries->pluck('unit')->unique()->count() > 1 ? null : $derivedEntries->sum('derived_supply'),
            ];
        }
        $flows = collect($rows);
        $negative = $flows->where('has_negative', true);
        $healthy = $flows->where('has_negative', false)->where('has_pending', false)->count();
        $critical = $negative->map(function ($row) {
            $stocks = collect($row['stages'])->flatMap(fn ($stage) => $stage['entries'] ?? [$stage])
                ->pluck('stock')->filter(fn ($value) => $value !== null);
            return ['material'=>$row['primary_material'], 'stock'=>$stocks->min()];
        })->sortBy('stock')->take(5)->values()->all();
        $bottleneck = collect($stages)->sortByDesc('negative')->first();
        $lastImport = Cache::get('iws.last_sync_at');
        $period = now(config('ledger.timezone', 'Asia/Jakarta'));
        $finished = $plant === 'stamping' ? $stages['l306'] : $stages['l402'];
        return [
            'total_rows'=>$flows->count(), 'negative_rows'=>$negative->count(), 'healthy_rows'=>$healthy,
            'pending_rows'=>$flows->where('has_pending', true)->count(),
            'stages'=>$stages, 'critical'=>$critical, 'bottleneck'=>$bottleneck,
            'finished'=>$finished, 'last_import'=>$lastImport ? Carbon::parse($lastImport)->timezone(config('ledger.timezone'))->format('d M H:i').' WIB' : 'Pending',
            'snapshot_date'=>$legacy['snapshot_date'] ?? $period->format('d M Y'),
            'snapshot_consistent'=>$legacy['snapshot_consistent'] ?? true,
            'movement_period'=>$period->copy()->startOfMonth()->format('d M').' – '.$period->format('d M Y'),
            'stock_snapshot_at'=>DB::table('iws_stock_snapshots')->where('plant', $plant)->max('fetched_at'),
            'lanes'=>$ledger->lanes($plant),
            'reference_routes'=>$ledger->referenceRoutes($plant),
            'schedule_label'=>config('ledger.schedule_label', 'Setiap 30 menit (WIB)'),
        ];
    }
    private function dashboardSummary()
    {
        $rows = DB::table('flow_process_view')->get();
        $stages = [
            'l301' => ['label' => 'L301', 'name' => 'Raw Material', 'tone' => 'emerald'],
            'l302' => ['label' => 'L302', 'name' => 'Production Press', 'tone' => 'amber'],
            'l305' => ['label' => 'L305', 'name' => 'After Press', 'tone' => 'sky'],
            'l310' => ['label' => 'L310', 'name' => 'Production Welding', 'tone' => 'violet'],
            'l306' => ['label' => 'L306', 'name' => 'Finished Good', 'tone' => 'indigo'],
        ];

        foreach ($stages as $key => &$stage) {
            $stage['beginning'] = 0;
            $stage['stock'] = 0;
            $stage['received'] = 0;
            $stage['supply'] = 0;
            $stage['negative'] = 0;
        }
        unset($stage);

        $negativeRows = 0;
        $critical = [];
        foreach ($rows as $row) {
            $normalized = $this->normalizeFlowRow($row);
            $rowMinimum = null;
            $rowHasNegative = false;

            foreach ($normalized['stages'] as $key => $values) {
                $rowHasNegative = $rowHasNegative || $values['stock'] < 0;
                $rowMinimum = $rowMinimum === null ? $values['stock'] : min($rowMinimum, $values['stock']);
            }

            if ($rowHasNegative) {
                $negativeRows++;
                $critical[] = [
                    'material' => $normalized['primary_material'],
                    'stock' => $rowMinimum,
                ];
            }
        }

        $ledgerTables = [
            'l301' => 'l301_s',
            'l302' => 'l302_s',
            'l305' => 'l305_s',
            'l310' => 'l310_s',
            'l306' => 'l306_s',
        ];
        foreach ($ledgerTables as $key => $table) {
            $latestDate = DB::table($table)->max('date');
            $aggregate = DB::table($table)
                ->where('date', $latestDate)
                ->selectRaw('COALESCE(SUM(beg), 0) beginning')
                ->selectRaw('COALESCE(SUM(sto), 0) stock')
                ->selectRaw('COALESCE(SUM(rcv), 0) received')
                ->selectRaw('COALESCE(SUM(supply), 0) supply')
                ->selectRaw('SUM(CASE WHEN sto < 0 THEN 1 ELSE 0 END) negative')
                ->first();

            $stages[$key]['beginning'] = (float) $aggregate->beginning;
            $stages[$key]['stock'] = (float) $aggregate->stock;
            $stages[$key]['received'] = (float) $aggregate->received;
            $stages[$key]['supply'] = (float) $aggregate->supply;
            $stages[$key]['negative'] = (int) $aggregate->negative;
        }

        usort($critical, function ($left, $right) {
            return $left['stock'] <=> $right['stock'];
        });

        $bottleneckKey = 'l301';
        foreach ($stages as $key => $stage) {
            if ($stage['negative'] > $stages[$bottleneckKey]['negative']) {
                $bottleneckKey = $key;
            }
        }

        $lastImport = Cache::get('ledger.last_api_sync_at');
        $lastImportLabel = 'Belum tercatat';
        if ($lastImport) {
            $lastImportLabel = Carbon::parse($lastImport, 'UTC')
                ->timezone(config('ledger.timezone', 'Asia/Jakarta'))
                ->format('d M Y H:i').' WIB';
        }

        $snapshotDates = [];
        foreach (['l301_s', 'l302_s', 'l305_s', 'l310_s', 'l306_s'] as $table) {
            $snapshotDates[] = DB::table($table)->max('date');
        }
        $snapshotDates = array_values(array_unique(array_filter($snapshotDates)));

        return [
            'total_rows' => $rows->count(),
            'negative_rows' => $negativeRows,
            'healthy_rows' => max(0, $rows->count() - $negativeRows),
            'stages' => $stages,
            'critical' => array_slice($critical, 0, 5),
            'bottleneck' => $stages[$bottleneckKey],
            'last_import' => $lastImportLabel,
            'snapshot_date' => count($snapshotDates) === 1
                ? Carbon::parse($snapshotDates[0])->format('d M Y')
                : 'Snapshot dates differ',
            'snapshot_consistent' => count($snapshotDates) === 1,
            'schedule_label' => config('ledger.schedule_label', 'Setiap 30 menit (WIB)'),
        ];
    }

    private function normalizeFlowRow($row)
    {
        $stages = [
            'l301' => $this->stageValues($row, 'Raw Material (L301)', 'Beg Stock (L301)', 'Received (L301)', 'Supply (L301)', 'Stock (L301)'),
            'l302' => $this->stageValues($row, 'Raw Material (L302)', 'Beg Stock (L302)', 'Received (L302)', 'Supply (L302)', 'Stock (L302)'),
            'l305' => $this->stageValues($row, 'After Press Material (L305)', 'Beg Stock (L305)', 'Received (L305)', 'Supply (L305)', 'Stock (L305)'),
            'l310' => $this->stageValues($row, 'After Press Material (L310)', 'Beg Stock (L310)', 'Received (L310)', 'Supply (L310)', 'Stock (L310)'),
            'l306' => $this->stageValues($row, 'Finish Good (L306)', 'Beg Stock (L306)', 'Received (L306)', 'Supply (L306)', 'Stock (L306)'),
        ];

        return [
            'primary_material' => $stages['l301']['material'] ?: ($stages['l306']['material'] ?: '-'),
            'has_negative' => collect($stages)->contains(function ($stage) {
                return $stage['stock'] < 0;
            }),
            'stages' => $stages,
        ];
    }

    private function stageValues($row, $material, $beginning, $received, $supply, $stock)
    {
        return [
            'material' => $row->{$material} ?: '-',
            'beginning' => (float) ($row->{$beginning} ?? 0),
            'received' => (float) ($row->{$received} ?? 0),
            'supply' => (float) ($row->{$supply} ?? 0),
            'stock' => (float) ($row->{$stock} ?? 0),
        ];
    }

    private function branchMetadata()
    {
        $rows = DB::table('flow_process_view')
            ->select([
                'Raw Material (L301)',
                'After Press Material (L305)',
                'Finish Good (L306)',
            ])
            ->orderBy('Raw Material (L301)')
            ->orderBy('After Press Material (L305)')
            ->orderBy('Finish Good (L306)')
            ->get()
            ->groupBy('Raw Material (L301)');

        $metadata = [];
        foreach ($rows as $rawMaterial => $branches) {
            $total = $branches->count();
            foreach ($branches->values() as $index => $branch) {
                $afterPress = $branch->{'After Press Material (L305)'} ?: '-';
                $finishGood = $branch->{'Finish Good (L306)'} ?: '-';
                $metadata[$rawMaterial][$afterPress.'|'.$finishGood] = [
                    'index' => $index + 1,
                    'total' => $total,
                    'path' => $rawMaterial.' → '.$afterPress.' → '.$finishGood,
                ];
            }
        }

        return $metadata;
    }


    public function getMonthlySubmittedParts(Request $request)
    {
        if ($request->ajax()) {
            $currentMonth = now()->month;
            $currentYear = now()->year;

            $records = DB::table('supplier_monthly_records')
                ->join('mst_parts', 'supplier_monthly_records.id_part', '=', 'mst_parts.id_part')
                ->join('mst_suppliers', 'mst_parts.id_supplier', '=', 'mst_suppliers.id') // Join with supplier table
                ->select(
                    'supplier_monthly_records.id',
                    'mst_parts.part_no',
                    'mst_parts.description',
                    'supplier_monthly_records.date',
                    'supplier_monthly_records.sample_accuracy',
                    'supplier_monthly_records.actual_accuracy',
                    'supplier_monthly_records.signals',
                    'supplier_monthly_records.qm_check',
                    'supplier_monthly_records.attachment',
                    'mst_suppliers.supplier_name' // Include supplier name
                )
                ->whereMonth('supplier_monthly_records.date', $currentMonth)
                ->whereYear('supplier_monthly_records.date', $currentYear)
                ->orderBy('supplier_monthly_records.date', 'desc') // Sort by newest date
                ->get();

            return DataTables::of($records)
                ->addIndexColumn()
                ->editColumn('signals', function ($row) {
                    return $row->signals === 'Y' ? 'Yellow' : 'Green';
                })
                ->editColumn('attachment', function ($row) {
                    if ($row->attachment) {
                        $attachments = json_decode($row->attachment, true);
                        $links = '';
                        foreach ($attachments as $attachment) {
                            $links .= '<a href="' . url($attachment) . '" target="_blank">View</a><br>';
                        }
                        return $links;
                    }
                    return 'No Attachment';
                })
                ->rawColumns(['attachment']) // To allow HTML links in the attachment column
                ->make(true);
        }
    }














}
