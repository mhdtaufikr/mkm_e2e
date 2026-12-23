@extends('layouts.master')

@section('content')
<script src="https://cdn.tailwindcss.com"></script>
<script>
    tailwind.config = {
        prefix: 'tw-',
        corePlugins: { preflight: false },
        theme: {
            extend: {
                fontFamily: { sans: ['Metropolis', 'Inter', 'sans-serif'] },
                boxShadow: { soft: '0 14px 35px rgba(15, 23, 42, 0.08)' }
            }
        }
    };
</script>

<style>
    .flow-dashboard { min-height: calc(100vh - 58px); overflow-x: hidden; }
    .flow-dashboard * { box-sizing: border-box; }
    .flow-skeleton {
        background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%);
        background-size: 200% 100%;
        animation: flow-shimmer 1.35s infinite;
    }
    @keyframes flow-shimmer { to { background-position: -200% 0; } }
    .ledger-stage-row { display:grid; grid-template-columns:repeat(var(--ledger-stages),minmax(165px,1fr)); gap:1px; }
    @media (max-width:767px) { .ledger-stage-row { grid-template-columns:repeat(2,minmax(0,1fr)); } }
</style>

@php
    $stageToneClasses = [
        'emerald' => ['bg' => 'tw-bg-emerald-50', 'text' => 'tw-text-emerald-700', 'icon' => 'tw-bg-emerald-100', 'border' => 'tw-border-emerald-200'],
        'amber' => ['bg' => 'tw-bg-amber-50', 'text' => 'tw-text-amber-700', 'icon' => 'tw-bg-amber-100', 'border' => 'tw-border-amber-200'],
        'cyan' => ['bg' => 'tw-bg-cyan-50', 'text' => 'tw-text-cyan-700', 'icon' => 'tw-bg-cyan-100', 'border' => 'tw-border-cyan-200'],
        'sky' => ['bg' => 'tw-bg-sky-50', 'text' => 'tw-text-sky-700', 'icon' => 'tw-bg-sky-100', 'border' => 'tw-border-sky-200'],
        'violet' => ['bg' => 'tw-bg-violet-50', 'text' => 'tw-text-violet-700', 'icon' => 'tw-bg-violet-100', 'border' => 'tw-border-violet-200'],
        'indigo' => ['bg' => 'tw-bg-indigo-50', 'text' => 'tw-text-indigo-700', 'icon' => 'tw-bg-indigo-100', 'border' => 'tw-border-indigo-200'],
    ];
    $formatQty = fn ($value) => $value === null ? '—' : number_format($value, 0, ',', '.');
    $referencePaths = $currentPlant['code'] === 'stamping' ? [
        ['Supplier / press', ['Supplier','L301','L302','Press','L305']],
        ['Vendor / WIP', ['Vendor','L303','NOUBA L310 ↔ L305']],
        ['WIP routing', ['L305','Hand Work (HW)','L310 / L306']],
        ['Direct FG supply', ['L305 / NOUBA L310 / L331 / SL FRAME Fack B','L306']],
    ] : [
        ['Machining', ['SH / CC / CH / TG / TC / FC / EH / DC / FA / HARDENING','L403']],
        ['Vendor process', ['SH','Vendor JML']],
        ['Rear axle', ['RA','NOUBA Finished Goods']],
        ['Assembly delivery', ['E/G ASSY','L402','Temporary FG','KRM']],
        ['Assembly transfer', ['E/G ASSY','NOUBA Engine Plant']],
    ];
@endphp

<main class="flow-dashboard tw-bg-slate-50 tw-font-sans tw-text-slate-800">
    <section class="tw-relative tw-overflow-hidden tw-bg-gradient-to-br tw-from-slate-950 tw-via-cyan-950 tw-to-teal-800 tw-px-4 tw-pb-24 tw-pt-8 sm:tw-px-6 lg:tw-px-8">
        <div class="tw-absolute tw--right-24 tw--top-32 tw-h-80 tw-w-80 tw-rounded-full tw-bg-cyan-400/20 tw-blur-3xl"></div>
        <div class="tw-absolute tw-bottom-0 tw-left-1/3 tw-h-48 tw-w-48 tw-rounded-full tw-bg-emerald-300/10 tw-blur-3xl"></div>
        <div class="tw-relative tw-flex tw-w-full tw-flex-col tw-gap-6 lg:tw-flex-row lg:tw-items-end lg:tw-justify-between">
            <div>
                <div class="tw-mb-3 tw-inline-flex tw-items-center tw-gap-2 tw-rounded-full tw-border tw-border-white/15 tw-bg-white/10 tw-px-3 tw-py-1.5 tw-text-xs tw-font-semibold tw-text-cyan-50 tw-backdrop-blur">
                    <span class="tw-h-2 tw-w-2 tw-rounded-full tw-bg-emerald-400 tw-shadow-[0_0_12px_rgba(52,211,153,.9)]"></span>
                    End-to-End Material Flow
                </div>
                <h1 class="tw-m-0 tw-text-3xl tw-font-bold tw-tracking-tight tw-text-white md:tw-text-4xl">MKM {{ $currentPlant['name'] }} Ledger</h1>
                <p class="tw-mb-0 tw-mt-3 tw-max-w-2xl tw-text-sm tw-leading-6 tw-text-cyan-100/80 md:tw-text-base">
                    Monitor material movement from raw material to finished goods in one concise, actionable flow.
                </p>
                <a href="{{ route('iws.index', ['plant' => $currentPlant['code']]) }}" class="tw-mt-3 tw-inline-flex tw-rounded-lg tw-bg-white/10 tw-px-3 tw-py-2 tw-text-xs tw-font-bold tw-text-white tw-no-underline">All IWS locations &amp; transaction history →</a>
                @if(auth()->user()->isAdmin())<a href="{{ route('iws.bom', ['plant'=>$currentPlant['code']]) }}" class="tw-mt-3 tw-inline-flex tw-rounded-lg tw-bg-white/10 tw-px-3 tw-py-2 tw-text-xs tw-font-bold tw-text-white tw-no-underline">BOM Review →</a>@endif
            </div>
            <div class="tw-grid tw-grid-cols-1 tw-gap-2 sm:tw-grid-cols-3 lg:tw-min-w-[610px]">
                <div class="tw-rounded-2xl tw-border tw-border-white/10 tw-bg-white/10 tw-px-4 tw-py-3 tw-backdrop-blur">
                    <p class="tw-m-0 tw-text-[11px] tw-font-semibold tw-uppercase tw-tracking-wider tw-text-cyan-100/70">{{ $currentPlant['code']==='stamping' ? 'BOM snapshot' : 'Movement period' }}</p>
                    <p class="tw-mb-0 tw-mt-1 tw-text-sm tw-font-bold tw-text-white">{{ $currentPlant['code']==='stamping' ? $dashboard['snapshot_date'] : $dashboard['movement_period'] }}</p>
                </div>
                <div class="tw-rounded-2xl tw-border tw-border-white/10 tw-bg-white/10 tw-px-4 tw-py-3 tw-backdrop-blur">
                    <p class="tw-m-0 tw-text-[11px] tw-font-semibold tw-uppercase tw-tracking-wider tw-text-cyan-100/70">Last API sync</p>
                    <p class="tw-mb-0 tw-mt-1 tw-text-sm tw-font-bold tw-text-white">{{ $dashboard['last_import'] }}</p>
                </div>
                <div class="tw-rounded-2xl tw-border tw-border-white/10 tw-bg-white/10 tw-px-4 tw-py-3 tw-backdrop-blur">
                    <p class="tw-m-0 tw-text-[11px] tw-font-semibold tw-uppercase tw-tracking-wider tw-text-cyan-100/70">Automatic schedule</p>
                    <p class="tw-mb-0 tw-mt-1 tw-text-sm tw-font-bold tw-text-white">{{ $dashboard['schedule_label'] }}</p>
                </div>
            </div>
        </div>
    </section>

    <div class="tw-relative tw--mt-16 tw-w-full tw-space-y-5 tw-px-4 tw-pb-12 sm:tw-px-6 lg:tw-px-8">
        <section class="tw-grid tw-min-w-0 tw-grid-cols-2 tw-gap-3 lg:tw-grid-cols-4">
            <article class="tw-min-w-0 tw-rounded-2xl tw-border tw-border-slate-200 tw-bg-white tw-p-4 tw-shadow-soft sm:tw-p-5">
                <div class="tw-flex tw-items-start tw-justify-between">
                    <div>
                        <p class="tw-m-0 tw-text-xs tw-font-semibold tw-uppercase tw-tracking-wider tw-text-slate-400">Total material flows</p>
                        <p class="tw-mb-0 tw-mt-2 tw-text-3xl tw-font-bold tw-text-slate-900">{{ number_format($dashboard['total_rows']) }}</p>
                    </div>
                    <span class="tw-flex tw-h-10 tw-w-10 tw-items-center tw-justify-center tw-rounded-xl tw-bg-cyan-50 tw-text-cyan-700"><i class="fas fa-project-diagram"></i></span>
                </div>
                <p class="tw-mb-0 tw-mt-3 tw-text-xs tw-text-slate-500">Material relationships displayed on the dashboard.</p>
            </article>
            <article class="tw-min-w-0 tw-rounded-2xl tw-border {{ $dashboard['negative_rows'] > 0 ? 'tw-border-rose-300 tw-bg-white tw-ring-2 tw-ring-rose-100' : 'tw-border-emerald-200 tw-bg-white' }} tw-p-4 tw-shadow-soft sm:tw-p-5">
                <div class="tw-flex tw-items-start tw-justify-between">
                    <div>
                        <p class="tw-m-0 tw-text-xs tw-font-semibold tw-uppercase tw-tracking-wider tw-text-slate-400">Needs attention</p>
                        <p class="tw-mb-0 tw-mt-2 tw-text-3xl tw-font-bold {{ $dashboard['negative_rows'] > 0 ? 'tw-text-rose-600' : 'tw-text-emerald-600' }}">{{ number_format($dashboard['negative_rows']) }}</p>
                    </div>
                    <span class="tw-flex tw-h-10 tw-w-10 tw-items-center tw-justify-center tw-rounded-xl {{ $dashboard['negative_rows'] > 0 ? 'tw-bg-rose-100 tw-text-rose-600' : 'tw-bg-emerald-100 tw-text-emerald-600' }}"><i class="fas {{ $dashboard['negative_rows'] > 0 ? 'fa-exclamation-triangle' : 'fa-check' }}"></i></span>
                </div>
                <p class="tw-mb-0 tw-mt-3 tw-text-xs tw-text-slate-500">Flows with negative stock at any process stage.</p>
            </article>
            <article class="tw-min-w-0 tw-rounded-2xl tw-border tw-border-slate-200 tw-bg-white tw-p-4 tw-shadow-soft sm:tw-p-5">
                <div class="tw-flex tw-items-start tw-justify-between">
                    <div>
                        <p class="tw-m-0 tw-text-xs tw-font-semibold tw-uppercase tw-tracking-wider tw-text-slate-400">Healthy flows</p>
                        <p class="tw-mb-0 tw-mt-2 tw-text-3xl tw-font-bold tw-text-emerald-600">{{ number_format($dashboard['healthy_rows']) }}</p>
                    </div>
                    <span class="tw-flex tw-h-10 tw-w-10 tw-items-center tw-justify-center tw-rounded-xl tw-bg-emerald-50 tw-text-emerald-600"><i class="fas fa-shield-alt"></i></span>
                </div>
                <p class="tw-mb-0 tw-mt-3 tw-text-xs tw-text-slate-500">Confirmed flows with recorded nonnegative stock.</p>
            </article>
            <article class="tw-min-w-0 tw-rounded-2xl tw-border tw-border-slate-200 tw-bg-white tw-p-4 tw-shadow-soft sm:tw-p-5">
                <div class="tw-flex tw-items-start tw-justify-between">
                    <div>
                        <p class="tw-m-0 tw-text-xs tw-font-semibold tw-uppercase tw-tracking-wider tw-text-slate-400">Finished good</p>
                        <p class="tw-mb-0 tw-mt-2 tw-text-2xl tw-font-bold tw-text-indigo-700">{{ $formatQty($dashboard['finished']['stock']) }}</p>
                    </div>
                    <span class="tw-flex tw-h-10 tw-w-10 tw-items-center tw-justify-center tw-rounded-xl tw-bg-indigo-50 tw-text-indigo-600"><i class="fas fa-boxes"></i></span>
                </div>
                <p class="tw-mb-0 tw-mt-3 tw-text-xs tw-text-slate-500">{{ $dashboard['finished']['label'] }} · {{ $dashboard['finished']['source'] }}</p>
            </article>
        </section>

        @if($dashboard['negative_rows'] > 0)
            <section class="tw-flex tw-flex-col tw-gap-4 tw-rounded-2xl tw-border tw-border-rose-200 tw-bg-gradient-to-r tw-from-rose-50 tw-to-orange-50 tw-p-4 tw-shadow-sm lg:tw-flex-row lg:tw-items-center lg:tw-justify-between">
                <div class="tw-flex tw-items-start tw-gap-3">
                    <span class="tw-flex tw-h-10 tw-w-10 tw-shrink-0 tw-items-center tw-justify-center tw-rounded-xl tw-bg-rose-100 tw-text-rose-600"><i class="fas fa-exclamation-triangle"></i></span>
                    <div>
                        <h2 class="tw-m-0 tw-text-sm tw-font-bold tw-text-rose-900">Negative stock warning detected</h2>
                        <p class="tw-mb-0 tw-mt-1 tw-text-sm tw-text-rose-700">{{ $dashboard['negative_rows'] }} flows require review. The highest priority is {{ $dashboard['bottleneck']['label'] }} — {{ $dashboard['bottleneck']['name'] }}.</p>
                    </div>
                </div>
                <div class="tw-flex tw-flex-wrap tw-gap-2">
                    @foreach($dashboard['critical'] as $item)
                        <span class="tw-rounded-full tw-border tw-border-rose-200 tw-bg-white tw-px-3 tw-py-1.5 tw-text-xs tw-font-semibold tw-text-rose-700">{{ $item['material'] }}: {{ number_format($item['stock'], 0, ',', '.') }}</span>
                    @endforeach
                </div>
            </section>
        @elseif($dashboard['pending_rows'] > 0)
            <section class="tw-flex tw-items-center tw-gap-3 tw-rounded-2xl tw-border tw-border-amber-200 tw-bg-amber-50 tw-p-4 tw-text-amber-800"><i class="fas fa-exclamation-circle"></i><div><strong>{{ $dashboard['pending_rows'] }} flows require validation.</strong> Check the BOM relationship or available stock evidence.</div></section>
        @else
            <section class="tw-flex tw-items-center tw-gap-3 tw-rounded-2xl tw-border tw-border-emerald-200 tw-bg-emerald-50 tw-p-4 tw-text-emerald-800">
                <span class="tw-flex tw-h-9 tw-w-9 tw-items-center tw-justify-center tw-rounded-xl tw-bg-emerald-100"><i class="fas fa-check-circle"></i></span>
                <div><strong>All flows are healthy.</strong> No negative stock was found in the latest snapshot.</div>
            </section>
        @endif

        <section class="tw-grid tw-min-w-0 tw-gap-5 xl:tw-grid-cols-[minmax(0,1fr)_340px]">
            <article class="tw-min-w-0 tw-rounded-2xl tw-border tw-border-slate-200 tw-bg-white tw-p-4 tw-shadow-soft sm:tw-p-5">
                <div class="tw-mb-4 tw-flex tw-flex-col tw-gap-2 sm:tw-flex-row sm:tw-items-center sm:tw-justify-between">
                    <div>
                        <p class="tw-m-0 tw-text-xs tw-font-semibold tw-uppercase tw-tracking-wider tw-text-cyan-700">Flow overview</p>
                        <h2 class="tw-mb-0 tw-mt-1 tw-text-lg tw-font-bold tw-text-slate-900">Process summary</h2>
                    </div>
                    <span class="tw-rounded-full tw-bg-slate-100 tw-px-3 tw-py-1 tw-text-xs tw-font-semibold tw-text-slate-500">Beg / Received / Supply / Stock</span>
                </div>
                <div class="tw-mb-4 tw-rounded-xl tw-border tw-border-cyan-100 tw-bg-cyan-50/50 tw-p-3">
                    <div class="tw-text-[10px] tw-font-bold tw-uppercase tw-tracking-wide tw-text-cyan-700">Reference process flow</div>
                    <div class="tw-mt-2 tw-space-y-2">
                        @foreach($referencePaths as $path)
                            <div class="tw-flex tw-flex-wrap tw-items-center tw-gap-1.5 tw-text-[11px]">
                                <span class="tw-w-28 tw-shrink-0 tw-font-semibold tw-text-slate-500">{{ $path[0] }}</span>
                                @foreach($path[1] as $node)
                                    <span class="tw-rounded-md tw-border tw-border-cyan-200 tw-bg-white tw-px-2 tw-py-1 tw-font-bold tw-text-cyan-800">{{ $node }}</span>
                                    @if(!$loop->last)<span class="tw-font-bold tw-text-cyan-600">→</span>@endif
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="tw-space-y-4">
                    @foreach($dashboard['lanes'] as $lane)
                        <div>
                        <h3 class="tw-mb-2 tw-text-[11px] tw-font-bold tw-uppercase tw-tracking-wide tw-text-slate-500">{{ $lane['name'] }}</h3>
                        <div class="tw-grid tw-grid-cols-2 tw-gap-3 md:tw-grid-cols-3 2xl:tw-grid-cols-6">
                    @foreach($lane['stages'] as $stageKey)
                        @php($stage = $dashboard['stages'][$stageKey])
                        @php($tone = $stageToneClasses[$stage['tone']])
                        <div class="tw-relative tw-min-w-0 tw-rounded-2xl tw-border {{ $tone['border'] }} {{ $tone['bg'] }} tw-p-4">
                            <div class="tw-flex tw-items-center tw-justify-between">
                                <span class="tw-rounded-lg {{ $tone['icon'] }} tw-px-2.5 tw-py-1 tw-text-xs tw-font-bold {{ $tone['text'] }}">{{ $stage['label'] }}</span>
                                @if($stage['negative'] > 0)
                                    <span class="tw-rounded-full tw-bg-rose-100 tw-px-2 tw-py-1 tw-text-[10px] tw-font-bold tw-text-rose-600">{{ $stage['negative'] }} negative</span>
                                @elseif($stage['stock'] !== null)
                                    <span class="tw-h-2.5 tw-w-2.5 tw-rounded-full tw-bg-emerald-400"></span>
                                @else
                                    <span class="tw-h-2.5 tw-w-2.5 tw-rounded-full tw-bg-slate-300"></span>
                                @endif
                            </div>
                            <h3 class="tw-mb-0 tw-mt-3 tw-text-sm tw-font-bold tw-text-slate-800">{{ $stage['name'] }}</h3>
                            <p class="tw-mb-0 tw-mt-1 tw-text-[11px] tw-text-slate-500">{{ $stage['source'] }}</p>
                            <p class="tw-mb-0 tw-mt-0.5 tw-text-xl tw-font-bold {{ $stage['stock'] < 0 ? 'tw-text-rose-600' : 'tw-text-slate-900' }}">{{ $formatQty($stage['stock']) }}</p>
                            <div class="tw-mt-3 tw-flex tw-justify-between tw-border-t tw-border-slate-900/5 tw-pt-2 tw-text-[10px] tw-text-slate-500">
                                <span>In {{ $formatQty($stage['received']) }}</span>
                                <span>Out {{ $formatQty($stage['supply']) }}</span>
                            </div>
                            @if(isset($stage['stock_coverage']))<p class="tw-mb-0 tw-mt-1 tw-text-[10px] tw-text-slate-500">Stock records {{ $stage['stock_coverage'] }}</p>@endif
                            @if(!empty($stage['transfer_qty']))<p class="tw-mb-0 tw-mt-1 tw-text-[10px] tw-font-semibold tw-text-cyan-700">Transfer references {{ $formatQty($stage['transfer_qty']) }}</p>@endif
                            @if(!empty($stage['derived_supply']))<p class="tw-mb-0 tw-mt-1 tw-text-[10px] tw-font-semibold tw-text-amber-700">Receipt-derived supply {{ $formatQty($stage['derived_supply']) }}</p>@endif
                        </div>
                    @endforeach
                        </div>
                        </div>
                    @endforeach
                </div>
            </article>

            <aside class="tw-min-w-0 tw-rounded-2xl tw-border tw-border-slate-200 tw-bg-white tw-p-5 tw-shadow-soft">
                <div class="tw-flex tw-items-center tw-gap-3">
                    <span class="tw-flex tw-h-10 tw-w-10 tw-items-center tw-justify-center tw-rounded-xl tw-bg-cyan-50 tw-text-cyan-700"><i class="fas fa-lightbulb"></i></span>
                    <div>
                        <p class="tw-m-0 tw-text-xs tw-font-semibold tw-uppercase tw-tracking-wider tw-text-cyan-700">Quick analysis</p>
                        <h2 class="tw-mb-0 tw-mt-0.5 tw-text-base tw-font-bold tw-text-slate-900">Today's highlights</h2>
                    </div>
                </div>
                <ul class="tw-mb-0 tw-mt-4 tw-space-y-3 tw-pl-0 tw-text-sm tw-leading-5 tw-text-slate-600" style="list-style:none">
                    <li class="tw-flex tw-gap-2"><span class="tw-mt-1 tw-h-2 tw-w-2 tw-shrink-0 tw-rounded-full tw-bg-cyan-500"></span><span><strong class="tw-text-slate-800">{{ $dashboard['healthy_rows'] }}</strong> of {{ $dashboard['total_rows'] }} flows are in a healthy condition.</span></li>
                    <li class="tw-flex tw-gap-2"><span class="tw-mt-1 tw-h-2 tw-w-2 tw-shrink-0 tw-rounded-full {{ $dashboard['negative_rows'] > 0 ? 'tw-bg-rose-500' : 'tw-bg-emerald-500' }}"></span><span>{{ $dashboard['negative_rows'] > 0 ? 'Prioritize '.$dashboard['bottleneck']['label'].' because it has the most negative-stock warnings.' : 'No stock shortage has been identified across the process flow.' }}</span></li>
                    <li class="tw-flex tw-gap-2"><span class="tw-mt-1 tw-h-2 tw-w-2 tw-shrink-0 tw-rounded-full {{ $dashboard['snapshot_consistent'] ? 'tw-bg-emerald-500' : 'tw-bg-amber-500' }}"></span><span>{{ $dashboard['snapshot_consistent'] ? 'Snapshot dates are consistent across all ledgers.' : 'Snapshot dates differ across ledgers; run a full synchronization.' }}</span></li>
                    <li class="tw-flex tw-gap-2"><span class="tw-mt-1 tw-h-2 tw-w-2 tw-shrink-0 tw-rounded-full tw-bg-amber-500"></span><span>{{ $dashboard['pending_rows'] }} flows require BOM or stock evidence review. IWS movements: {{ $dashboard['movement_period'] }}. Inventory snapshot: {{ $dashboard['stock_snapshot_at'] ?? 'Pending' }}.</span></li>
                    @if($currentPlant['code']==='stamping')
                        <li class="tw-flex tw-gap-2"><span class="tw-mt-1 tw-h-2 tw-w-2 tw-shrink-0 tw-rounded-full tw-bg-cyan-500"></span><span>The source warehouse previously labelled L310 was verified in the API as <strong>NOUBA L310</strong>. Warehouse L310 has its own ledger stage.</span></li>
                    @else
                        @php($delivery = collect($dashboard['reference_routes'])->first(fn ($route) => $route['origin']==='L402' && $route['destination']==='KRM'))
                        <li class="tw-flex tw-gap-2"><span class="tw-mt-1 tw-h-2 tw-w-2 tw-shrink-0 tw-rounded-full tw-bg-cyan-500"></span><span><strong>{{ number_format($delivery['orders'] ?? 0) }}</strong> orders record L402 → KRM in the IWS movement period.</span></li>
                    @endif
                </ul>
            </aside>
        </section>

        <section class="tw-rounded-2xl tw-border tw-border-slate-200 tw-bg-white tw-p-4 tw-shadow-soft sm:tw-p-5">
            <div class="tw-flex tw-flex-col tw-gap-3 lg:tw-flex-row lg:tw-items-start lg:tw-justify-between">
                <div class="tw-flex tw-items-start tw-gap-3">
                    <span class="tw-flex tw-h-10 tw-w-10 tw-shrink-0 tw-items-center tw-justify-center tw-rounded-xl tw-bg-cyan-50 tw-text-cyan-700"><i class="fas fa-route"></i></span>
                    <div>
                        <p class="tw-m-0 tw-text-xs tw-font-semibold tw-uppercase tw-tracking-wider tw-text-cyan-700">Validation guide</p>
                        <h2 class="tw-mb-0 tw-mt-1 tw-text-lg tw-font-bold tw-text-slate-900">Data movement flow & ledger formulas</h2>
                        <p class="tw-mb-0 tw-mt-1 tw-text-sm tw-text-slate-500">Use this section to align the definitions of Received, Supply, and Stock with process owners.</p>
                    </div>
                </div>
                <a href="{{ route('monitoring', ['plant' => $currentPlant['code']]) }}" target="_blank" rel="noopener" class="tw-inline-flex tw-items-center tw-justify-center tw-gap-2 tw-rounded-xl tw-bg-slate-900 tw-px-4 tw-py-2.5 tw-text-xs tw-font-bold tw-text-white tw-no-underline hover:tw-bg-cyan-800"><i class="fas fa-tv"></i> Open TV Mode</a>
            </div>

            <div class="tw-mt-5 tw-grid tw-gap-2 md:tw-grid-cols-5">
                @foreach($currentPlant['code']==='stamping' ? [
                    ['01', 'Mile API', 'Current-month warehouse orders'],
                    ['02', 'inventories', 'Order headers by location and type'],
                    ['03', 'inventory_items', 'Codes, part numbers, and quantities'],
                    ['04', 'Ledger L301–L306', 'Calculate each process snapshot'],
                    ['05', 'flow_process_view + L303', 'BOM flows and IWS vendor materials'],
                ] : [
                    ['01','Mile API','Completed Engine orders and inventory'],
                    ['02','IWS movement ledger','Location, product, serial and quantity'],
                    ['03','Engine process stage','L404, machining, hardening and contact areas'],
                    ['04','Confirmed BOM / candidates','Connect components and outputs using evidence'],
                    ['05','Inventory snapshot','Current goods stock by warehouse and code'],
                ] as $step)
                    <div class="tw-relative tw-rounded-xl tw-border tw-border-slate-200 tw-bg-slate-50 tw-p-3">
                        <span class="tw-text-[10px] tw-font-black tw-text-cyan-600">{{ $step[0] }}</span>
                        <h3 class="tw-mb-0 tw-mt-1 tw-text-xs tw-font-bold tw-text-slate-800">{{ $step[1] }}</h3>
                        <p class="tw-mb-0 tw-mt-1 tw-text-[11px] tw-leading-4 tw-text-slate-500">{{ $step[2] }}</p>
                        @if(!$loop->last)<span class="tw-absolute tw--right-2 tw-top-1/2 tw-z-10 tw-hidden tw-h-5 tw-w-5 tw--translate-y-1/2 tw-items-center tw-justify-center tw-rounded-full tw-bg-cyan-600 tw-text-[10px] tw-text-white md:tw-flex">›</span>@endif
                    </div>
                @endforeach
            </div>

            <div class="tw-mt-4 tw-rounded-xl tw-border tw-border-cyan-200 tw-bg-cyan-50 tw-p-3 tw-text-center">
                <span class="tw-text-xs tw-font-semibold tw-text-cyan-700">Stock reconciliation formula</span>
                <strong class="tw-ml-2 tw-text-sm tw-text-slate-900">Stock = Beginning Stock + Received − Supply</strong>
            </div>

            @if($currentPlant['code'] === 'stamping')
            <div class="tw-mt-4 tw-grid tw-gap-3 md:tw-grid-cols-2 xl:tw-grid-cols-6">
                <article class="tw-rounded-xl tw-border tw-border-emerald-200 tw-bg-emerald-50/60 tw-p-3">
                    <span class="tw-rounded-md tw-bg-emerald-100 tw-px-2 tw-py-1 tw-text-[10px] tw-font-black tw-text-emerald-700">L301 · RAW MATERIAL</span>
                    <div class="tw-mt-3 tw-space-y-1 tw-text-xs tw-text-slate-600"><p class="tw-m-0"><b>Beginning:</b> Master beginning L301</p><p class="tw-m-0"><b>Received:</b> L301 inbound</p><p class="tw-m-0"><b>Supply:</b> L301 outbound</p></div>
                    <p class="tw-mb-0 tw-mt-3 tw-rounded-lg tw-bg-white/80 tw-p-2 tw-text-[11px] tw-font-bold tw-text-slate-800">Beg L301 + Inbound L301 − Outbound L301</p>
                </article>
                <article class="tw-rounded-xl tw-border tw-border-amber-200 tw-bg-amber-50/60 tw-p-3">
                    <span class="tw-rounded-md tw-bg-amber-100 tw-px-2 tw-py-1 tw-text-[10px] tw-font-black tw-text-amber-700">L302 · PROD. PRESS</span>
                    <div class="tw-mt-3 tw-space-y-1 tw-text-xs tw-text-slate-600"><p class="tw-m-0"><b>Beginning:</b> Master beginning L302</p><p class="tw-m-0"><b>Received:</b> Outbound L301</p><p class="tw-m-0"><b>Supply:</b> Inbound L305 ÷ BQ BOM</p></div>
                    <p class="tw-mb-0 tw-mt-3 tw-rounded-lg tw-bg-white/80 tw-p-2 tw-text-[11px] tw-font-bold tw-text-slate-800">Beg L302 + Outbound L301 − ceil(L305 ÷ BQ)</p>
                </article>
                <article class="tw-rounded-xl tw-border tw-border-cyan-200 tw-bg-cyan-50/60 tw-p-3">
                    <span class="tw-rounded-md tw-bg-cyan-100 tw-px-2 tw-py-1 tw-text-[10px] tw-font-black tw-text-cyan-700">L303 · VENDOR</span>
                    <div class="tw-mt-3 tw-space-y-1 tw-text-xs tw-text-slate-600"><p class="tw-m-0"><b>Beginning:</b> Requires inventory baseline</p><p class="tw-m-0"><b>Received:</b> L303 inbound</p><p class="tw-m-0"><b>Supply:</b> L303 outbound</p></div>
                    <p class="tw-mb-0 tw-mt-3 tw-rounded-lg tw-bg-white/80 tw-p-2 tw-text-[11px] tw-font-bold tw-text-slate-800">Stock = IWS goods quantity. Vendor-to-output links require confirmed BOM.</p>
                </article>
                <article class="tw-rounded-xl tw-border tw-border-sky-200 tw-bg-sky-50/60 tw-p-3">
                    <span class="tw-rounded-md tw-bg-sky-100 tw-px-2 tw-py-1 tw-text-[10px] tw-font-black tw-text-sky-700">L305 · AFTER PRESS</span>
                    <div class="tw-mt-3 tw-space-y-1 tw-text-xs tw-text-slate-600"><p class="tw-m-0"><b>Beginning:</b> Master beginning L305</p><p class="tw-m-0"><b>Received:</b> Inbound L305</p><p class="tw-m-0"><b>Supply:</b> Inbound L310, same part</p></div>
                    <p class="tw-mb-0 tw-mt-3 tw-rounded-lg tw-bg-white/80 tw-p-2 tw-text-[11px] tw-font-bold tw-text-slate-800">Beg L305 + Inbound L305 − Inbound L310</p>
                </article>
                <article class="tw-rounded-xl tw-border tw-border-violet-200 tw-bg-violet-50/60 tw-p-3">
                    <span class="tw-rounded-md tw-bg-violet-100 tw-px-2 tw-py-1 tw-text-[10px] tw-font-black tw-text-violet-700">L310 / NOUBA L310</span>
                    <div class="tw-mt-3 tw-space-y-1 tw-text-xs tw-text-slate-600"><p class="tw-m-0"><b>Warehouse L310:</b> WIP receipts from L305 or HW.</p><p class="tw-m-0"><b>NOUBA L310:</b> Vendor and WIP receipt / transfer to L305 or L306.</p></div>
                    <p class="tw-mb-0 tw-mt-3 tw-rounded-lg tw-bg-white/80 tw-p-2 tw-text-[11px] tw-font-bold tw-text-slate-800">The original L310 API warehouse ID identifies NOUBA L310. Independent L310 postings require its own location identity.</p>
                </article>
                <article class="tw-rounded-xl tw-border tw-border-indigo-200 tw-bg-indigo-50/60 tw-p-3">
                    <span class="tw-rounded-md tw-bg-indigo-100 tw-px-2 tw-py-1 tw-text-[10px] tw-font-black tw-text-indigo-700">L306 · FINISHED GOOD</span>
                    <div class="tw-mt-3 tw-space-y-1 tw-text-xs tw-text-slate-600"><p class="tw-m-0"><b>Beginning:</b> Master beginning L306</p><p class="tw-m-0"><b>Received:</b> Inbound L306</p><p class="tw-m-0"><b>Supply:</b> Inbound KRM, same part</p></div>
                    <p class="tw-mb-0 tw-mt-3 tw-rounded-lg tw-bg-white/80 tw-p-2 tw-text-[11px] tw-font-bold tw-text-slate-800">Beg L306 + Inbound L306 − Inbound KRM</p>
                </article>
            </div>
            @else
            <div class="tw-mt-4 tw-grid tw-gap-3 md:tw-grid-cols-2 xl:tw-grid-cols-4">
                @foreach($dashboard['stages'] as $stage)
                    @php($tone = $stageToneClasses[$stage['tone']])
                    <article class="tw-rounded-xl tw-border {{ $tone['border'] }} {{ $tone['bg'] }} tw-p-3">
                        <span class="tw-rounded-md {{ $tone['icon'] }} tw-px-2 tw-py-1 tw-text-[10px] tw-font-black {{ $tone['text'] }}">{{ $stage['label'] }} · {{ $stage['name'] }}</span>
                        <div class="tw-mt-3 tw-space-y-1 tw-text-xs tw-text-slate-600"><p class="tw-m-0"><b>Beginning:</b> Requires opening inventory</p><p class="tw-m-0"><b>Received:</b> Completed inbound at {{ implode(', ', $stage['locations']) }}</p><p class="tw-m-0"><b>Supply:</b> Completed outbound at actual location</p></div>
                        <p class="tw-mb-0 tw-mt-3 tw-rounded-lg tw-bg-white/80 tw-p-2 tw-text-[11px] tw-font-bold tw-text-slate-800">Stock = IWS goods qty. Out* indicates estimated supply using a unique same-code downstream receipt.</p>
                    </article>
                @endforeach
            </div>
            @endif

            <div class="tw-mt-4 tw-grid tw-gap-3 lg:tw-grid-cols-2">
                <div class="tw-rounded-xl tw-border tw-border-slate-200 tw-bg-slate-50 tw-p-3">
                    <h3 class="tw-m-0 tw-text-xs tw-font-bold tw-text-slate-800"><i class="fas fa-sync-alt tw-mr-2 tw-text-cyan-600"></i>Synchronization sequence</h3>
                    <p class="tw-mb-0 tw-mt-2 tw-text-xs tw-leading-5 tw-text-slate-600">@if($currentPlant['code']==='stamping') Press supply follows <b>L301 → L302 → L305</b>. Vendor parts follow <b>L303 → NOUBA L310</b>, with WIP routing through L305, HW, L310 and L306. @else Machining / hardening feeds <b>L403</b>. Assembly feeds <b>L402 → TEMPFG → KRM</b> or NOUBA Engine Plant; rear axle has its own finished-good NOUBA branch. @endif IWS inventory supplies current stock for the additional ledger stages.</p>
                </div>
                <div class="tw-rounded-xl tw-border tw-border-amber-300 tw-bg-amber-50 tw-p-3">
                    <h3 class="tw-m-0 tw-text-xs tw-font-bold tw-text-amber-900"><i class="fas fa-exclamation-circle tw-mr-2"></i>Items requiring user validation</h3>
                    <p class="tw-mb-0 tw-mt-2 tw-text-xs tw-leading-5 tw-text-amber-800">@if($currentPlant['code']==='stamping') The existing BOM snapshot uses historical stored movement and beginning stock. L303 and observed supplementary rows display current-month IWS postings. @else Engine displays current-month IWS postings. BOM candidate paths need component and conversion confirmation. @endif A dash indicates an unavailable value. Current IWS goods stock is dated separately from the movement period.</p>
                </div>
            </div>
            <div class="tw-mt-4 tw-rounded-xl tw-border tw-border-slate-200 tw-overflow-hidden">
                <div class="tw-flex tw-items-center tw-justify-between tw-gap-3 tw-bg-slate-50 tw-px-3 tw-py-2"><h3 class="tw-m-0 tw-text-sm tw-font-bold tw-text-slate-800">Reference process routes</h3><span class="tw-text-[11px] tw-text-slate-500">IWS explicit order / transit references · {{ $dashboard['movement_period'] }}</span></div>
                <div class="tw-grid tw-grid-cols-1 lg:tw-grid-cols-2 tw-gap-px tw-bg-slate-200">
                    @foreach($dashboard['reference_routes'] as $route)
                        <div class="tw-flex tw-items-center tw-justify-between tw-gap-2 tw-bg-white tw-px-3 tw-py-2">
                            <div class="tw-min-w-0"><strong class="tw-text-xs tw-text-cyan-800">{{ $route['origin'] }} → {{ $route['destination'] }}</strong><p class="tw-m-0 tw-text-[11px] tw-text-slate-500">{{ $route['description'] }}</p></div>
                            <span class="tw-shrink-0 tw-rounded-full tw-px-2 tw-py-1 tw-text-[10px] tw-font-bold {{ $route['orders'] ? 'tw-bg-emerald-50 tw-text-emerald-700' : 'tw-bg-slate-100 tw-text-slate-500' }}">{{ $route['orders'] ? number_format($route['orders']).' orders' : 'Reference route' }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="tw-overflow-hidden tw-rounded-2xl tw-border tw-border-slate-200 tw-bg-white tw-shadow-soft">
            <div class="tw-border-b tw-border-slate-100 tw-p-4 sm:tw-p-5">
                <div class="tw-flex tw-flex-col tw-gap-4 lg:tw-flex-row lg:tw-items-center lg:tw-justify-between">
                    <div>
                        <p class="tw-m-0 tw-text-xs tw-font-semibold tw-uppercase tw-tracking-wider tw-text-cyan-700">Material detail</p>
                        <h2 class="tw-mb-0 tw-mt-1 tw-text-lg tw-font-bold tw-text-slate-900">Stock flow by material</h2>
                        <p class="tw-mb-0 tw-mt-1 tw-text-xs tw-text-slate-500">More data loads automatically as you scroll.</p>
                    </div>
                    <div class="tw-flex tw-flex-col tw-gap-2 sm:tw-flex-row sm:tw-items-center">
                        <label class="tw-relative tw-m-0">
                            <i class="fas fa-search tw-absolute tw-left-3 tw-top-1/2 tw--translate-y-1/2 tw-text-xs tw-text-slate-400"></i>
                            <input id="flowSearch" type="search" placeholder="Search materials..." class="tw-h-10 tw-w-full tw-rounded-xl tw-border tw-border-slate-200 tw-bg-slate-50 tw-pl-9 tw-pr-3 tw-text-sm tw-outline-none tw-transition focus:tw-border-cyan-500 focus:tw-ring-2 focus:tw-ring-cyan-100 sm:tw-w-64">
                        </label>
                        <div id="flowFilters" class="tw-flex tw-rounded-xl tw-bg-slate-100 tw-p-1">
                            <button type="button" data-status="all" class="flow-filter tw-rounded-lg tw-border-0 tw-bg-white tw-px-3 tw-py-2 tw-text-xs tw-font-semibold tw-text-slate-800 tw-shadow-sm">All</button>
                            <button type="button" data-status="negative" class="flow-filter tw-rounded-lg tw-border-0 tw-px-3 tw-py-2 tw-text-xs tw-font-semibold tw-text-slate-500">Negative stock</button>
                            <button type="button" data-status="healthy" class="flow-filter tw-rounded-lg tw-border-0 tw-px-3 tw-py-2 tw-text-xs tw-font-semibold tw-text-slate-500">Healthy</button>
                            <button type="button" data-status="pending" class="flow-filter tw-rounded-lg tw-border-0 tw-px-3 tw-py-2 tw-text-xs tw-font-semibold tw-text-slate-500">Review</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tw-flex tw-flex-col tw-gap-2 tw-border-b tw-border-cyan-100 tw-bg-cyan-50/70 tw-px-4 tw-py-3 sm:tw-flex-row sm:tw-items-center sm:tw-justify-between sm:tw-px-5">
                <div class="tw-flex tw-items-start tw-gap-2">
                    <span class="tw-mt-0.5 tw-flex tw-h-6 tw-w-6 tw-shrink-0 tw-items-center tw-justify-center tw-rounded-lg tw-bg-cyan-100 tw-text-[10px] tw-text-cyan-700"><i class="fas fa-code-branch"></i></span>
                    <p class="tw-m-0 tw-text-xs tw-leading-5 tw-text-cyan-900">@if($currentPlant['code']==='stamping')<strong>Each BOM branch displays L301 → L302 → L305 → L310 → L306.</strong> L303 shows vendor material when an exact part match exists. Other observed parts retain the same stage columns for BOM review.@else<strong>Each material flow displays the Engine process stages in the same ledger format.</strong> Confirmed BOM and candidate paths connect product codes; unknown relationships and unrecorded stages display a dash.@endif</p>
                </div>
                <div class="tw-flex tw-shrink-0 tw-gap-2 tw-text-[10px] tw-font-bold"><span class="tw-rounded-full tw-bg-white tw-px-2.5 tw-py-1 tw-text-cyan-700">IWS stock</span><span class="tw-rounded-full tw-bg-slate-900 tw-px-2.5 tw-py-1 tw-text-white">BOM flow</span></div>
            </div>

            <div id="flowList" class="tw-space-y-3 tw-bg-slate-50/70 tw-p-3 sm:tw-p-5"></div>
            <div id="flowLoading" class="tw-hidden tw-space-y-3 tw-bg-slate-50/70 tw-p-5">
                @for($i = 0; $i < 2; $i++)
                    <div class="tw-rounded-2xl tw-border tw-border-slate-200 tw-bg-white tw-p-4">
                        <div class="flow-skeleton tw-h-4 tw-w-40 tw-rounded"></div>
                        <div class="tw-mt-4 ledger-stage-row" style="--ledger-stages:{{ count($dashboard['stages']) }}">
                            @for($j = 0; $j < count($dashboard['stages']); $j++)<div class="flow-skeleton tw-h-28 tw-rounded-xl"></div>@endfor
                        </div>
                    </div>
                @endfor
            </div>
            <div id="flowEmpty" class="tw-hidden tw-px-5 tw-py-14 tw-text-center">
                <span class="tw-mx-auto tw-flex tw-h-12 tw-w-12 tw-items-center tw-justify-center tw-rounded-2xl tw-bg-slate-100 tw-text-slate-400"><i class="fas fa-search"></i></span>
                <h3 class="tw-mb-0 tw-mt-3 tw-text-base tw-font-bold tw-text-slate-700">No data found</h3>
                <p class="tw-mb-0 tw-mt-1 tw-text-sm tw-text-slate-500">Try changing the search term or status filter.</p>
            </div>
            <div id="flowSentinel" class="tw-h-1"></div>
            <div class="tw-flex tw-items-center tw-justify-between tw-border-t tw-border-slate-100 tw-bg-white tw-px-5 tw-py-3 tw-text-xs tw-text-slate-500">
                <span id="flowProgress">Preparing data...</span>
                <span id="flowComplete" class="tw-hidden tw-font-semibold tw-text-emerald-600"><i class="fas fa-check-circle tw-mr-1"></i>All data has been loaded</span>
            </div>
        </section>
    </div>
</main>

@include('home.partials.flow-script')
@endsection
