<section class="tw-grid tw-min-w-0 tw-gap-5 xl:tw-grid-cols-[minmax(0,1fr)_340px]">
    <article class="tw-min-w-0 tw-rounded-2xl tw-border tw-border-slate-200 tw-bg-white tw-p-4 tw-shadow-soft sm:tw-p-5">
        <div class="tw-mb-4 tw-flex tw-flex-col tw-gap-2 sm:tw-flex-row sm:tw-items-center sm:tw-justify-between">
            <div><p class="tw-m-0 tw-text-xs tw-font-semibold tw-uppercase tw-tracking-wider tw-text-cyan-700">Flow overview</p><h2 class="tw-mb-0 tw-mt-1 tw-text-lg tw-font-bold tw-text-slate-900">Process summary</h2><p class="tw-mb-0 tw-mt-1 tw-text-xs tw-text-slate-500">Warehouse postings and recorded transfer endpoints by process stage.</p></div>
            <span class="tw-rounded-full tw-bg-slate-100 tw-px-3 tw-py-1 tw-text-xs tw-font-semibold tw-text-slate-500">Inbound / outbound quantities by unit</span>
        </div>
        <div class="tw-space-y-4">
        @forelse($flowGroups as $group)
            @php $tone = $toneClasses[$group['tone']]; @endphp
            <div>
                <div class="tw-mb-2 tw-flex tw-items-center tw-gap-2"><span class="tw-h-2.5 tw-w-2.5 tw-rounded-full {{ $tone['icon'] }} tw-border {{ $tone['border'] }}"></span><h3 class="tw-m-0 tw-text-xs tw-font-bold tw-uppercase tw-tracking-wide {{ $tone['text'] }}">{{ $group['name'] }}</h3></div>
                <div class="tw-grid tw-grid-cols-2 tw-gap-2 md:tw-grid-cols-3 2xl:tw-grid-cols-5">
                @foreach($group['locations'] as $code)
                    @php
                        $row = $locationsByCode->get($code);
                        $references = $endpointCounts->get($code, 0);
                        $selected = ($filters['location'] ?? '') === $code;
                    @endphp
                    <a href="{{ route($dashboardRoute, array_merge($activeFilters, ['location'=>$code])) }}#material-detail" class="ledger-location-card tw-block tw-min-w-0 tw-rounded-xl tw-border {{ $selected ? 'tw-border-cyan-500 tw-ring-2 tw-ring-cyan-100' : $tone['border'] }} {{ $tone['bg'] }} tw-p-3 tw-text-slate-800 tw-no-underline">
                        <div class="tw-flex tw-items-start tw-justify-between tw-gap-1">
                            <span class="tw-max-w-full tw-break-words tw-rounded-md {{ $tone['icon'] }} tw-px-2 tw-py-1 tw-text-[11px] tw-font-bold {{ $tone['text'] }}">{{ $code }}</span>
                            <span title="{{ $row ? 'Warehouse posting observed' : ($references ? 'Transfer endpoint observed' : 'No matching movement') }}" class="tw-mt-1 tw-h-2.5 tw-w-2.5 tw-shrink-0 tw-rounded-full {{ $row ? 'tw-bg-emerald-400' : ($references ? 'tw-bg-sky-400' : 'tw-bg-slate-300') }}"></span>
                        </div>
                        <p class="tw-mb-0 tw-mt-2 tw-text-[11px] tw-font-semibold tw-leading-4 tw-text-slate-600">{{ $locationLabels[$code] ?? $group['name'] }}</p>
                        @if($row)
                            <p class="tw-mb-0 tw-mt-1 tw-text-xl tw-font-bold tw-text-slate-900">{{ number_format($row->orders) }} <span class="tw-text-[10px] tw-font-normal tw-text-slate-500">orders</span></p>
                            <div class="tw-mt-2 tw-border-t tw-border-slate-900/5 tw-pt-2 tw-space-y-1">
                                @foreach($locationQuantities->get($code, collect()) as $quantity)
                                    <div class="tw-text-[10px] tw-text-slate-600"><span class="tw-font-semibold">{{ $quantity->unit ?: 'Unit unknown' }}:</span> In {{ number_format($quantity->received, 2) }} · Out {{ number_format($quantity->supply, 2) }}</div>
                                @endforeach
                                <div class="tw-text-[10px] tw-text-slate-500">{{ number_format($row->inbound_lines) }} inbound / {{ number_format($row->outbound_lines) }} outbound lines</div>
                            </div>
                            <p class="tw-mb-0 tw-mt-1 tw-text-[10px] tw-text-slate-500">{{ number_format($row->products) }} products @if($references) · {{ number_format($references) }} endpoint refs @endif</p>
                        @elseif($references)
                            <p class="tw-mb-0 tw-mt-1 tw-text-xl tw-font-bold tw-text-sky-700">{{ number_format($references) }}</p><p class="tw-m-0 tw-text-[10px] tw-text-slate-500">Transfer endpoint references</p>
                        @else
                            <p class="tw-mb-0 tw-mt-1 tw-text-sm tw-font-semibold tw-text-slate-500">No matching movement</p>
                        @endif
                    </a>
                @endforeach
                </div>
            </div>
        @empty
            <p class="tw-text-sm tw-text-slate-500 tw-m-0">No location matching this selection.</p>
        @endforelse
        </div>
    </article>
    <aside class="tw-min-w-0 tw-self-start tw-rounded-2xl tw-border tw-border-slate-200 tw-bg-white tw-p-5 tw-shadow-soft">
        <div class="tw-flex tw-items-center tw-gap-3">
            <span class="tw-flex tw-h-10 tw-w-10 tw-items-center tw-justify-center tw-rounded-xl tw-bg-cyan-50 tw-text-cyan-700"><i class="fas fa-lightbulb"></i></span>
            <div><p class="tw-m-0 tw-text-xs tw-font-semibold tw-uppercase tw-tracking-wider tw-text-cyan-700">Quick analysis</p><h2 class="tw-mb-0 tw-mt-0.5 tw-text-base tw-font-bold tw-text-slate-900">Period highlights</h2></div>
        </div>
        <ul class="tw-mb-0 tw-mt-4 tw-space-y-4 tw-pl-0 tw-text-sm tw-leading-5 tw-text-slate-600" style="list-style:none">
            <li class="tw-flex tw-gap-2"><span class="tw-mt-1 tw-h-2 tw-w-2 tw-shrink-0 tw-rounded-full tw-bg-cyan-500"></span><span>@if($topLocation)<strong class="tw-text-slate-800">{{ $topLocation->location }}</strong> is the most active warehouse with {{ number_format($topLocation->orders) }} completed orders.@else No warehouse activity was recorded in this period.@endif</span></li>
            <li class="tw-flex tw-gap-2"><span class="tw-mt-1 tw-h-2 tw-w-2 tw-shrink-0 tw-rounded-full {{ $inboundOnly->isNotEmpty() ? 'tw-bg-amber-500' : 'tw-bg-emerald-500' }}"></span><span><strong class="tw-text-slate-800">{{ $inboundOnly->count() }}</strong> locations have inbound postings without outbound postings in this filter. @if($inboundOnly->isNotEmpty()) Examples: {{ $inboundOnly->pluck('location')->take(5)->implode(', ') }}.@endif</span></li>
            <li class="tw-flex tw-gap-2"><span class="tw-mt-1 tw-h-2 tw-w-2 tw-shrink-0 tw-rounded-full {{ $incomplete ? 'tw-bg-amber-500' : 'tw-bg-emerald-500' }}"></span><span>@if($completeDays !== null)<strong class="tw-text-slate-800">{{ $completeDays }}/{{ $days }}</strong> import dates completed.@else Coverage day count is unavailable for this range.@endif</span></li>
            <li class="tw-flex tw-gap-2"><span class="tw-mt-1 tw-h-2 tw-w-2 tw-shrink-0 tw-rounded-full tw-bg-indigo-500"></span><span>@if($topRoute)Most frequent recorded route: <strong class="tw-text-slate-800">{{ $topRoute->origin }} → {{ $topRoute->destination }}</strong> ({{ number_format($topRoute->orders) }} orders).@else No matching order has both transfer endpoints.@endif</span></li>
            <li class="tw-flex tw-gap-2"><span class="tw-mt-1 tw-h-2 tw-w-2 tw-shrink-0 tw-rounded-full tw-bg-violet-500"></span><span><strong class="tw-text-slate-800">{{ number_format($conversion->count()) }}</strong> confirmed BOM conversion calculations match the selected output movements.</span></li>
        </ul>
        @if($unobserved->isNotEmpty())
            <div class="tw-mt-5 tw-rounded-xl tw-border tw-border-amber-200 tw-bg-amber-50 tw-p-3">
                <div class="tw-text-xs tw-font-bold tw-text-amber-900">Expected locations without matching evidence</div>
                <div class="tw-mt-2 tw-flex tw-flex-wrap tw-gap-1">@foreach($unobserved as $code)<span class="tw-rounded-md tw-border tw-border-amber-200 tw-bg-white tw-px-2 tw-py-1 tw-text-[10px] tw-font-semibold tw-text-amber-800">{{ $code }}</span>@endforeach</div>
            </div>
        @endif
        <div class="tw-mt-5 tw-border-t tw-border-slate-100 tw-pt-4">
            <h3 class="tw-m-0 tw-text-xs tw-font-bold tw-uppercase tw-tracking-wide tw-text-slate-500">Recorded origin → destination</h3>
            <div class="tw-mt-3 tw-space-y-2">@forelse($routes as $route)<div class="tw-flex tw-items-center tw-justify-between tw-gap-2 tw-rounded-lg tw-bg-slate-50 tw-p-2 tw-text-xs"><span class="tw-font-semibold tw-text-slate-700">{{ $route->origin }} → {{ $route->destination }}</span><span class="tw-shrink-0 tw-text-slate-500">{{ number_format($route->orders) }} orders</span></div>@empty<p class="tw-text-xs tw-text-slate-500 tw-m-0">No recorded routes.</p>@endforelse</div>
        </div>
    </aside>
</section>
