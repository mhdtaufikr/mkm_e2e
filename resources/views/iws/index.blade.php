@extends('layouts.master')
@section('content')
<script src="https://cdn.tailwindcss.com"></script>
<script>
    tailwind.config = { prefix: 'tw-', corePlugins: { preflight: false },
        theme: { extend: { fontFamily: { sans: ['Metropolis', 'Inter', 'sans-serif'] }, boxShadow: { soft: '0 14px 35px rgba(15,23,42,.08)' } } } };
</script>
<style>
    .flow-dashboard { min-height: calc(100vh - 58px); overflow-x: hidden; }
    .flow-dashboard * { box-sizing: border-box; }
    .ledger-table { font-size: .78rem; }
    .ledger-table th { background: #f8fafc; color: #475569; font-size: .68rem; font-weight: 750; text-transform: uppercase; letter-spacing: .035em; white-space: nowrap; padding: .65rem .85rem !important; }
    .ledger-table td { padding: .65rem .85rem !important; vertical-align: middle; border-color: #e2e8f0; }
    .flow-dashboard .pagination { margin-bottom: 0; flex-wrap: wrap; }
    .ledger-location-card { transition: box-shadow .15s ease, transform .15s ease; }
    .ledger-location-card:hover { box-shadow: 0 5px 14px rgba(15,23,42,.08); transform: translateY(-1px); }
</style>
@php
    $toneClasses = [
        'emerald' => ['bg'=>'tw-bg-emerald-50', 'border'=>'tw-border-emerald-200', 'icon'=>'tw-bg-emerald-100', 'text'=>'tw-text-emerald-700'],
        'amber' => ['bg'=>'tw-bg-amber-50', 'border'=>'tw-border-amber-200', 'icon'=>'tw-bg-amber-100', 'text'=>'tw-text-amber-700'],
        'sky' => ['bg'=>'tw-bg-sky-50', 'border'=>'tw-border-sky-200', 'icon'=>'tw-bg-sky-100', 'text'=>'tw-text-sky-700'],
        'violet' => ['bg'=>'tw-bg-violet-50', 'border'=>'tw-border-violet-200', 'icon'=>'tw-bg-violet-100', 'text'=>'tw-text-violet-700'],
        'indigo' => ['bg'=>'tw-bg-indigo-50', 'border'=>'tw-border-indigo-200', 'icon'=>'tw-bg-indigo-100', 'text'=>'tw-text-indigo-700'],
    ];
    $locationLabels = config('iws.location_labels', []);
    $locationTones = $flowGroups->flatMap(fn ($group) => collect($group['locations'])->mapWithKeys(fn ($location) => [$location => $group['tone']]));
    $activeFilters = array_filter([
        'scope' => $filters['scope'] === 'shared' ? 'shared' : 'plant',
        'start' => $filters['start'], 'end' => $filters['end'],
        'location' => $filters['location'] ?? null, 'direction' => $filters['direction'] ?? null, 'q' => $filters['q'] ?? null,
        'plant' => $currentPlant['code'],
    ], fn ($value) => $value !== null && $value !== '');
    $incomplete = $completeDays !== null && $completeDays < $days;
    $inboundOnly = $locations->filter(fn ($row) => $row->inbound_lines > 0 && $row->outbound_lines == 0);
    $topLocation = $locations->sortByDesc('orders')->first();
    $topRoute = $routes->first();
    $displayPlant = $filters['scope'] === 'shared' ? 'Shared' : $currentPlant['name'];
    $metricCards = [
        ['Completed orders',$summary->orders,'Unique completed IWS orders.','fa-clipboard-check','tw-bg-cyan-50 tw-text-cyan-700'],
        ['Movement lines',$summary->line_count,'Posted inbound and outbound lines.','fa-exchange-alt','tw-bg-sky-50 tw-text-sky-700'],
        ['Product codes',$summary->products,'Distinct materials across selected locations.','fa-cubes','tw-bg-emerald-50 tw-text-emerald-600'],
        ['Active locations',$summary->locations,'Warehouses with completed postings.','fa-map-marker-alt','tw-bg-indigo-50 tw-text-indigo-700'],
    ];
@endphp
<main class="flow-dashboard tw-bg-slate-50 tw-font-sans tw-text-slate-800">
    <section class="tw-relative tw-overflow-hidden tw-bg-gradient-to-br tw-from-slate-950 tw-via-cyan-950 tw-to-teal-800 tw-px-4 tw-pb-24 tw-pt-8 sm:tw-px-6 lg:tw-px-8">
        <div class="tw-absolute tw--right-24 tw--top-32 tw-h-80 tw-w-80 tw-rounded-full tw-bg-cyan-400/20 tw-blur-3xl"></div>
        <div class="tw-absolute tw-bottom-0 tw-left-1/3 tw-h-48 tw-w-48 tw-rounded-full tw-bg-emerald-300/10 tw-blur-3xl"></div>
        <div class="tw-relative tw-flex tw-w-full tw-flex-col tw-gap-5 xl:tw-flex-row xl:tw-items-end xl:tw-justify-between">
            <div>
                <div class="tw-mb-3 tw-inline-flex tw-items-center tw-gap-2 tw-rounded-full tw-border tw-border-white/15 tw-bg-white/10 tw-px-3 tw-py-1.5 tw-text-xs tw-font-semibold tw-text-cyan-50"><span class="tw-h-2 tw-w-2 tw-rounded-full tw-bg-emerald-400"></span> End-to-End Material Flow</div>
                <h1 class="tw-m-0 tw-text-3xl tw-font-bold tw-tracking-tight tw-text-white md:tw-text-4xl">MKM {{ $displayPlant }} Ledger</h1>
                <p class="tw-mb-0 tw-mt-3 tw-max-w-2xl tw-text-sm tw-leading-6 tw-text-cyan-100/80 md:tw-text-base">Monitor material movement, process coverage, BOM requirements and inventory from receiving to customer delivery.</p>
                <div class="tw-mt-4 tw-flex tw-flex-wrap tw-gap-2">
                    @if(!$tv)<a href="{{ route('iws.monitoring', $activeFilters) }}" target="_blank" rel="noopener" class="tw-inline-flex tw-items-center tw-gap-2 tw-rounded-xl tw-bg-white/10 tw-border tw-border-white/15 tw-px-3 tw-py-2 tw-text-xs tw-font-bold tw-text-white tw-no-underline hover:tw-bg-white/20"><i class="fas fa-tv"></i> Open TV Mode</a>@endif
                    @if(auth()->user()->isAdmin())<a href="{{ route('iws.bom', ['plant'=>$currentPlant['code']]) }}" class="tw-inline-flex tw-items-center tw-gap-2 tw-rounded-xl tw-bg-white/10 tw-border tw-border-white/15 tw-px-3 tw-py-2 tw-text-xs tw-font-bold tw-text-white tw-no-underline hover:tw-bg-white/20"><i class="fas fa-project-diagram"></i> BOM Review</a>@endif
                    @if($currentPlant['code'] === 'stamping')<a href="{{ route('bom-flow', ['plant'=>'stamping']) }}" class="tw-inline-flex tw-items-center tw-gap-2 tw-rounded-xl tw-bg-white/10 tw-border tw-border-white/15 tw-px-3 tw-py-2 tw-text-xs tw-font-bold tw-text-white tw-no-underline hover:tw-bg-white/20"><i class="fas fa-code-branch"></i> Stamping BOM Flow</a>@endif
                </div>
            </div>
            <div class="tw-grid tw-grid-cols-1 tw-gap-2 sm:tw-grid-cols-3 xl:tw-min-w-[610px]">
                @foreach([
                    ['Selected period', $filters['start'].' – '.$filters['end']],
                    ['Last API sync', $lastSync ? \Carbon\Carbon::parse($lastSync)->timezone(config('ledger.timezone'))->format('d M Y H:i').' WIB' : 'Pending'],
                    ['Automatic schedule', config('ledger.schedule_label')],
                ] as $info)
                    <div class="tw-rounded-2xl tw-border tw-border-white/10 tw-bg-white/10 tw-px-4 tw-py-3 tw-backdrop-blur"><p class="tw-m-0 tw-text-[11px] tw-font-semibold tw-uppercase tw-tracking-wider tw-text-cyan-100/70">{{ $info[0] }}</p><p class="tw-mb-0 tw-mt-1 tw-text-sm tw-font-bold tw-text-white">{{ $info[1] }}</p></div>
                @endforeach
            </div>
        </div>
    </section>
    <div class="tw-relative tw--mt-16 tw-w-full tw-space-y-5 tw-px-4 tw-pb-12 sm:tw-px-6 lg:tw-px-8">
        <section class="tw-grid tw-min-w-0 tw-grid-cols-2 tw-gap-3 xl:tw-grid-cols-4">
            @foreach($metricCards as $card)
                <article class="tw-min-w-0 tw-rounded-2xl tw-border tw-border-slate-200 tw-bg-white tw-p-4 tw-shadow-soft sm:tw-p-5">
                    <div class="tw-flex tw-items-start tw-justify-between tw-gap-2"><div><p class="tw-m-0 tw-text-xs tw-font-semibold tw-uppercase tw-tracking-wider tw-text-slate-400">{{ $card[0] }}</p><p class="tw-mb-0 tw-mt-2 tw-text-3xl tw-font-bold tw-text-slate-900">{{ number_format($card[1]) }}</p></div><span class="tw-flex tw-h-10 tw-w-10 tw-shrink-0 tw-items-center tw-justify-center tw-rounded-xl {{ $card[4] }}"><i class="fas {{ $card[3] }}"></i></span></div>
                    <p class="tw-mb-0 tw-mt-3 tw-text-xs tw-text-slate-500">{{ $card[2] }}</p>
                </article>
            @endforeach
        </section>
        <form method="GET" action="{{ route($dashboardRoute) }}" class="tw-rounded-2xl tw-border tw-border-slate-200 tw-bg-white tw-p-4 tw-shadow-soft">
            <input type="hidden" name="plant" value="{{ $currentPlant['code'] }}">
            <div class="tw-grid tw-grid-cols-2 tw-gap-3 lg:tw-grid-cols-7 tw-items-end">
                <label class="tw-m-0 tw-text-xs tw-font-semibold tw-text-slate-600">From<input name="start" type="date" class="form-control form-control-sm tw-mt-1" value="{{ $filters['start'] }}"></label>
                <label class="tw-m-0 tw-text-xs tw-font-semibold tw-text-slate-600">To<input name="end" type="date" class="form-control form-control-sm tw-mt-1" value="{{ $filters['end'] }}"></label>
                <label class="tw-m-0 tw-text-xs tw-font-semibold tw-text-slate-600">Plant scope<select class="form-select form-select-sm tw-mt-1" name="scope"><option value="plant">{{ $currentPlant['name'] }}</option><option value="shared" @if($filters['scope'] === 'shared') selected @endif>Shared / Unclassified</option></select></label>
                <label class="tw-m-0 tw-text-xs tw-font-semibold tw-text-slate-600">Location<select class="form-select form-select-sm tw-mt-1" name="location"><option value="">All locations</option>@foreach($locationOptions as $location)<option value="{{ $location }}" @if(($filters['location'] ?? '') === $location) selected @endif>{{ $location }}</option>@endforeach</select></label>
                <label class="tw-m-0 tw-text-xs tw-font-semibold tw-text-slate-600">Direction<select name="direction" class="form-select form-select-sm tw-mt-1"><option value="">All directions</option>@foreach(['inbound','outbound'] as $direction)<option value="{{ $direction }}" @if(($filters['direction'] ?? '') === $direction) selected @endif>{{ ucfirst($direction) }}</option>@endforeach</select></label>
                <label class="tw-m-0 tw-text-xs tw-font-semibold tw-text-slate-600">Part / serial / reference<input class="form-control form-control-sm tw-mt-1" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search all materials"></label>
                <button class="btn btn-primary btn-sm tw-w-full"><i class="fas fa-filter tw-mr-1"></i> Apply</button>
            </div>
        </form>
        @if($incomplete || $inboundOnly->isNotEmpty() || $negativeBalances > 0)
            <section class="tw-flex tw-flex-col tw-gap-3 tw-rounded-2xl tw-border tw-border-amber-200 tw-bg-gradient-to-r tw-from-amber-50 tw-to-orange-50 tw-p-4 tw-shadow-sm sm:tw-flex-row sm:tw-items-center">
                <span class="tw-flex tw-h-10 tw-w-10 tw-shrink-0 tw-items-center tw-justify-center tw-rounded-xl tw-bg-amber-100 tw-text-amber-700"><i class="fas fa-exclamation-triangle"></i></span>
                <div><h2 class="tw-m-0 tw-text-sm tw-font-bold tw-text-amber-900">Ledger validation required</h2><p class="tw-mb-0 tw-mt-1 tw-text-sm tw-text-amber-800">@if($incomplete) {{ $completeDays }} of {{ $days }} selected dates have completed import. @endif @if($inboundOnly->isNotEmpty()) {{ $inboundOnly->count() }} locations report inbound only. @endif @if($negativeBalances > 0) {{ number_format($negativeBalances) }} material/location/unit balances have net outbound movement. @endif Reconcile opening stock and consumption with the process owner.</p></div>
            </section>
        @else
            <section class="tw-flex tw-items-center tw-gap-3 tw-rounded-2xl tw-border tw-border-cyan-200 tw-bg-cyan-50 tw-p-4 tw-text-cyan-800"><span class="tw-flex tw-h-9 tw-w-9 tw-shrink-0 tw-items-center tw-justify-center tw-rounded-xl tw-bg-cyan-100"><i class="fas fa-info-circle"></i></span><div><strong>Movement reporting</strong><div class="tw-text-sm">{{ $summary->orders ? 'Completed orders are available for the selected filter.' : 'No completed orders match the selected filter.' }} Current inventory is available from the material detail.</div></div></section>
        @endif
        @include('iws.partials.overview')
        @include('iws.partials.validation')
        @include('iws.partials.details')
    </div>
</main>
@if($tv)<script>setTimeout(() => window.location.reload(), 300000);</script>@endif
@endsection
