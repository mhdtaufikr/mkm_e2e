<?php

namespace App\Http\Controllers;
use DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Request;
use Yajra\DataTables\DataTables;

class HomeController extends Controller
{
    public function index()
    {
        if (!request()->attributes->get('plant')['developed']) {
            return view('plants.pending', ['page' => 'Dashboard']);
        }
        return view('home.index', [
            'dashboard' => $this->dashboardSummary(),
        ]);
    }

    public function monitoring()
    {
        if (!request()->attributes->get('plant')['developed']) {
            return view('plants.pending', ['page' => 'Monitoring TV']);
        }
        return view('monitoring.index', [
            'dashboard' => $this->dashboardSummary(),
        ]);
    }

    public function getData(Request $request)
    {
        if (!$request->attributes->get('plant')['developed']) {
            return response()->json(['data' => [], 'meta' => ['offset' => 0, 'next_offset' => 0, 'loaded' => 0, 'total' => 0, 'has_more' => false], 'message' => 'Plant Engine belum dikembangkan.']);
        }
        $validated = $request->validate([
            'offset' => 'nullable|integer|min:0',
            'limit' => 'nullable|integer|min:5|max:30',
            'q' => 'nullable|string|max:100',
            'status' => 'nullable|in:all,negative,healthy',
        ]);

        $offset = (int) ($validated['offset'] ?? 0);
        $limit = (int) ($validated['limit'] ?? 12);
        $search = trim($validated['q'] ?? '');
        $status = $validated['status'] ?? 'all';
        $query = DB::table('flow_process_view');

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                foreach ($this->materialColumns() as $index => $column) {
                    $method = $index === 0 ? 'where' : 'orWhere';
                    $builder->{$method}($column, 'like', '%'.$search.'%');
                }
            });
        }

        if ($status === 'negative') {
            $query->where(function ($builder) {
                foreach ($this->stockColumns() as $index => $column) {
                    $method = $index === 0 ? 'where' : 'orWhere';
                    $builder->{$method}($column, '<', 0);
                }
            });
        } elseif ($status === 'healthy') {
            foreach ($this->stockColumns() as $column) {
                $query->whereRaw('COALESCE(`'.$column.'`, 0) >= 0');
            }
        }

        $total = (clone $query)->count();
        $rows = $query
            ->orderBy('Raw Material (L301)')
            ->orderBy('After Press Material (L305)')
            ->orderBy('Finish Good (L306)')
            ->offset($offset)
            ->limit($limit + 1)
            ->get();

        $hasMore = $rows->count() > $limit;
        $branchMetadata = $this->branchMetadata();
        $items = $rows->take($limit)->values()->map(function ($row) use ($branchMetadata) {
            $item = $this->normalizeFlowRow($row);
            $rawMaterial = $item['stages']['l301']['material'];
            $branchKey = $item['stages']['l305']['material'].'|'.$item['stages']['l306']['material'];
            $item['branch'] = $branchMetadata[$rawMaterial][$branchKey] ?? [
                'index' => 1,
                'total' => 1,
                'path' => $rawMaterial.' → '.$item['stages']['l305']['material'].' → '.$item['stages']['l306']['material'],
            ];

            return $item;
        });

        return response()->json([
            'data' => $items,
            'meta' => [
                'offset' => $offset,
                'next_offset' => $offset + $items->count(),
                'loaded' => $items->count(),
                'total' => $total,
                'has_more' => $hasMore,
            ],
        ]);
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

    private function materialColumns()
    {
        return [
            'Raw Material (L301)',
            'Raw Material (L302)',
            'After Press Material (L305)',
            'After Press Material (L310)',
            'Finish Good (L306)',
        ];
    }

    private function stockColumns()
    {
        return [
            'Stock (L301)',
            'Stock (L302)',
            'Stock (L305)',
            'Stock (L310)',
            'Stock (L306)',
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
