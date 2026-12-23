<section id="material-detail" class="tw-overflow-hidden tw-rounded-2xl tw-border tw-border-slate-200 tw-bg-white tw-shadow-soft">
    <div class="tw-border-b tw-border-slate-100 tw-p-4 sm:tw-p-5">
        <div class="tw-flex tw-flex-col tw-gap-3 lg:tw-flex-row lg:tw-items-center lg:tw-justify-between">
            <div><p class="tw-m-0 tw-text-xs tw-font-semibold tw-uppercase tw-tracking-wider tw-text-cyan-700">Material detail</p><h2 class="tw-mb-0 tw-mt-1 tw-text-lg tw-font-bold tw-text-slate-900">Movement flow by material</h2><p class="tw-mb-0 tw-mt-1 tw-text-xs tw-text-slate-500">Actual inbound, outbound and net quantity at each location by unit.</p></div>
            <form action="{{ route($dashboardRoute) }}#material-detail" method="GET" class="tw-flex tw-gap-2">
                @foreach($activeFilters as $key=>$value) @if($key !== 'q')<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif @endforeach
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search all materials..." class="form-control form-control-sm">
                <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i> Search</button>
            </form>
        </div>
    </div>
    <div class="tw-bg-cyan-50/70 tw-border-b tw-border-cyan-100 tw-px-4 tw-py-3 tw-text-xs tw-leading-5 tw-text-cyan-900">The flow cards use recorded warehouse movements. The Inventory API provides the current goods and available quantity for each location and material.</div>
    <div class="tw-space-y-3 tw-bg-slate-50/70 tw-p-3 sm:tw-p-5">
        @php $locationOrder = $locationTones->keys()->flip(); @endphp
        @forelse($materialCodes as $material)
            @php $rows = $balances->get($material->code, collect()); @endphp
            <article class="tw-rounded-2xl tw-border tw-border-slate-200 tw-bg-white tw-p-4 tw-shadow-sm">
                <div class="tw-flex tw-items-center tw-justify-between tw-gap-2 tw-mb-3">
                    <div><span class="tw-text-[10px] tw-font-bold tw-uppercase tw-tracking-wider tw-text-slate-400">Product code</span><h3 class="tw-m-0 tw-text-base tw-font-bold tw-text-slate-900">{{ $material->code }}</h3></div><span class="tw-rounded-full tw-bg-slate-100 tw-px-3 tw-py-1 tw-text-xs tw-font-semibold tw-text-slate-600">{{ $rows->pluck('location')->unique()->count() }} locations</span>
                </div>
                <div class="tw-grid tw-grid-cols-1 tw-gap-2 sm:tw-grid-cols-2 lg:tw-grid-cols-4 2xl:tw-grid-cols-6">
                    @foreach($rows->sortBy(fn ($row) => $locationOrder->get($row->location, 999)) as $row)
                        @php $tone = $toneClasses[$locationTones->get($row->location, 'indigo')]; @endphp
                        <div class="tw-min-w-0 tw-rounded-xl tw-border {{ $tone['border'] }} {{ $tone['bg'] }} tw-p-3">
                            <div class="tw-flex tw-items-center tw-justify-between tw-gap-2"><span class="tw-rounded-md {{ $tone['icon'] }} tw-px-2 tw-py-1 tw-text-xs tw-font-bold {{ $tone['text'] }}">{{ $row->location }}</span><span class="tw-text-[10px] tw-text-slate-500">{{ $row->unit ?: 'Unit unknown' }}</span></div>
                            <p class="tw-mb-0 tw-mt-3 tw-text-[11px] tw-text-slate-500">Net movement</p><p class="tw-mb-0 tw-mt-1 tw-text-xl tw-font-bold {{ $row->net_movement < 0 ? 'tw-text-rose-600' : 'tw-text-slate-900' }}">{{ number_format($row->net_movement, 2) }}</p>
                            <div class="tw-mt-2 tw-flex tw-justify-between tw-gap-2 tw-border-t tw-border-slate-900/5 tw-pt-2 tw-text-[11px] tw-text-slate-600"><span>In {{ number_format($row->received, 2) }}</span><span>Out {{ number_format($row->supply, 2) }}</span></div>
                            <a href="{{ route('iws.stock', ['plant'=>$currentPlant['code'], 'scope'=>$activeFilters['scope'], 'location'=>$row->location, 'code'=>$row->code]) }}" class="tw-mt-3 tw-inline-flex tw-items-center tw-gap-1 tw-rounded-md tw-bg-white/90 tw-px-2 tw-py-1 tw-text-[11px] tw-font-bold {{ $tone['text'] }} tw-no-underline"><i class="fas fa-boxes"></i> Current stock</a>
                        </div>
                    @endforeach
                </div>
            </article>
        @empty
            <div class="tw-py-10 tw-text-center tw-text-sm tw-text-slate-500">No material movements found.</div>
        @endforelse
    </div>
    <div class="tw-flex tw-flex-wrap tw-items-center tw-justify-between tw-gap-3 tw-border-t tw-border-slate-100 tw-bg-white tw-px-5 tw-py-3 tw-text-xs tw-text-slate-500">
        <span>{{ $materialCodes->firstItem() ?? 0 }}–{{ $materialCodes->lastItem() ?? 0 }} of {{ number_format($materialCodes->total()) }} product codes</span>{{ $materialCodes->fragment('material-detail')->links('pagination::bootstrap-4') }}
    </div>
</section>

<section class="tw-overflow-hidden tw-rounded-2xl tw-border tw-border-slate-200 tw-bg-white tw-shadow-soft">
    <div class="tw-border-b tw-border-slate-100 tw-p-4 sm:tw-p-5"><p class="tw-m-0 tw-text-xs tw-font-semibold tw-uppercase tw-tracking-wider tw-text-cyan-700">BOM validation</p><h2 class="tw-mb-0 tw-mt-1 tw-text-lg tw-font-bold tw-text-slate-900">Confirmed BOM conversion requirement</h2><p class="tw-mb-0 tw-mt-1 tw-text-sm tw-text-slate-500">Estimate component requirement using received output quantity and the confirmed input/output ratio at its specified process location.</p></div>
    <div class="table-responsive"><table class="table table-sm table-hover ledger-table mb-0">
        <thead><tr><th>Process location</th><th>Input material</th><th>Output material</th><th class="text-end">Output received</th><th class="text-end">Expected input requirement</th><th>BOM source</th></tr></thead>
        <tbody>@forelse($conversion as $row)<tr><td>{{ $row['process'] }}</td><td class="fw-bold">{{ $row['input'] }}</td><td>{{ $row['output'] }}</td><td class="text-end">{{ number_format($row['received'], 2) }} {{ $row['unit'] }}</td><td class="text-end fw-bold">{{ number_format($row['requirement'], 2) }}</td><td>{{ $row['source'] }}</td></tr>@empty<tr><td colspan="6" class="text-center text-muted py-4">No confirmed BOM relationship matches the filtered output movements.</td></tr>@endforelse</tbody>
    </table></div>
</section>
<section id="transaction-history" class="tw-overflow-hidden tw-rounded-2xl tw-border tw-border-slate-200 tw-bg-white tw-shadow-soft">
    <div class="tw-border-b tw-border-slate-100 tw-p-4 sm:tw-p-5"><p class="tw-m-0 tw-text-xs tw-font-semibold tw-uppercase tw-tracking-wider tw-text-cyan-700">Traceability</p><h2 class="tw-mb-0 tw-mt-1 tw-text-lg tw-font-bold tw-text-slate-900">Transaction history</h2><p class="tw-mb-0 tw-mt-1 tw-text-xs tw-text-slate-500">Order, serial number, product identity, plant evidence and transfer details.</p></div>
    <div class="table-responsive"><table class="table table-sm table-hover ledger-table mb-0">
        <thead><tr><th>Updated / Reference</th><th>Location / Direction</th><th>Origin → Destination</th><th>Product / Part</th><th>Serial number</th><th class="text-end">Qty</th><th>Plant evidence</th><th>Process</th></tr></thead>
        <tbody>@forelse($movements as $row)<tr>
            <td class="text-nowrap">{{ $row->occurred_at }}<br><span class="text-muted small">{{ $row->reference }}</span></td>
            <td><b>{{ $row->location }}</b><br><span class="badge {{ $row->direction === 'inbound' ? 'bg-success' : 'bg-primary' }}">{{ $row->direction }}</span></td>
            <td>{{ $row->origin ?: '—' }} → {{ $row->destination ?: '—' }}@if($row->transit_location)<br><small>Via {{ $row->transit_location }}</small>@endif</td>
            <td><b>{{ $row->code }}</b><br><small>{{ $row->part_no ?: $row->product_name }}</small></td>
            <td>{{ $row->serial ?: '—' }}</td><td class="text-end text-nowrap">{{ number_format($row->qty, $row->qty == floor($row->qty) ? 0 : 2) }} {{ $row->unit }}</td>
            <td>{{ strtoupper($row->plant) }}<br><small class="text-muted">{{ $row->plant_source }}</small></td><td>{{ $row->process ?: '—' }}<br><small class="text-muted">{{ $row->sap_operation }}</small></td>
        </tr>@empty<tr><td colspan="8" class="text-center text-muted py-4">No transactions found.</td></tr>@endforelse</tbody>
    </table></div>
    <div class="tw-flex tw-flex-wrap tw-items-center tw-justify-between tw-gap-3 tw-border-t tw-border-slate-100 tw-px-5 tw-py-3 tw-text-xs tw-text-slate-500"><span>{{ $movements->firstItem() ?? 0 }}–{{ $movements->lastItem() ?? 0 }} of {{ number_format($movements->total()) }} movements</span>{{ $movements->fragment('transaction-history')->links('pagination::bootstrap-4') }}</div>
</section>
