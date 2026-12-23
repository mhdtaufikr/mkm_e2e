@php
    $validationCards = $filters['scope'] === 'shared' ? [
        ['Shared destination', 'indigo', 'Use actual origin, destination, product code and serial evidence to review the plant assignment.'],
        ['Unclassified movement', 'amber', 'Review the source order and validate the plant with the respective process owner.'],
    ] : ($filters['scope'] === 'stamping' ? [
        ['L301 · Raw material', 'emerald', 'Received: completed L301 inbound. Supply: completed L301 outbound.'],
        ['L303 · Vendor warehouse', 'emerald', 'Received: completed supplier-part inbound. Supply: outbound records from L303. Review production consumption where unavailable.'],
        ['L302 · Press material supply', 'amber', 'Trace L301 outbound orders where L302 is the recorded destination. Calculate estimated press requirement with confirmed BOM BQ.'],
        ['L305 / L310 · WIP', 'sky', 'Use each warehouse posting and serial identity. Verify hand work, welding and BOM changes with the process owner.'],
        ['L306 / CKD · Finished goods', 'violet', 'Monitor finished goods receipts and actual outbound destinations, including customer and CKD distribution.'],
        ['TEMPFG / TEMPCKD · Delivery', 'indigo', 'Track recorded transit and destination references. Each warehouse posting contributes once to movement totals.'],
    ] : [
        ['L404 · Vendor warehouse', 'emerald', 'Received: completed vendor inbound. Supply: outbound records from L404. Review component consumption at production.'],
        ['SH / CC / TG / FC / CH / TC / EH / DC / FA / RA', 'amber', 'Use actual machining-line postings and product codes. Confirm component-to-output conversion where part codes change.'],
        ['HARDENING · Process', 'sky', 'Trace WIP, hardening and finishing product families. Validate transformation and quantity requirements through BOM.'],
        ['L403 · Machining contact area', 'sky', 'Summarize completed machining receipts and outgoing postings with the same part or serial evidence.'],
        ['E/G ASSY / L402 · Assembly & FG', 'violet', 'Review confirmed assembly components and finished output. Reconcile L402 contact area receipts and customer deliveries.'],
        ['NOUBA / TEMPFG · Delivery', 'indigo', 'Track temporary finished goods and recorded customer transfer endpoints, including KRM.'],
    ]);
@endphp
<section class="tw-rounded-2xl tw-border tw-border-slate-200 tw-bg-white tw-p-4 tw-shadow-soft sm:tw-p-5">
    <div class="tw-flex tw-flex-col tw-gap-3 lg:tw-flex-row lg:tw-items-start lg:tw-justify-between">
        <div class="tw-flex tw-items-start tw-gap-3"><span class="tw-flex tw-h-10 tw-w-10 tw-shrink-0 tw-items-center tw-justify-center tw-rounded-xl tw-bg-cyan-50 tw-text-cyan-700"><i class="fas fa-route"></i></span><div><p class="tw-m-0 tw-text-xs tw-font-semibold tw-uppercase tw-tracking-wider tw-text-cyan-700">Validation guide</p><h2 class="tw-mb-0 tw-mt-1 tw-text-lg tw-font-bold tw-text-slate-900">Data movement flow &amp; ledger formulas</h2><p class="tw-mb-0 tw-mt-1 tw-text-sm tw-text-slate-500">Align recorded movements, material conversion and inventory with process owners.</p></div></div>
        @if(!$tv)<a href="{{ route('iws.monitoring', $activeFilters) }}" target="_blank" rel="noopener" class="tw-inline-flex tw-items-center tw-justify-center tw-gap-2 tw-rounded-xl tw-bg-slate-900 tw-px-4 tw-py-2.5 tw-text-xs tw-font-bold tw-text-white tw-no-underline hover:tw-bg-cyan-800"><i class="fas fa-tv"></i> Open TV Mode</a>@endif
    </div>
    <div class="tw-mt-5 tw-grid tw-gap-2 md:tw-grid-cols-5">
        @foreach([
            ['IWS Order API','Completed inbound and outbound orders across locations'],
            ['Movement ledger','Normalize warehouse, part code, serial and quantity'],
            ['Plant classification','API plant, location, origin, serial and product evidence'],
            ['Process overview','Group observed postings and transfer references'],
            ['BOM / Inventory','Confirmed requirements and live IWS inventory']
        ] as $step)
            <div class="tw-relative tw-rounded-xl tw-border tw-border-slate-200 tw-bg-slate-50 tw-p-3">
                <span class="tw-text-[10px] tw-font-black tw-text-cyan-600">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                <h3 class="tw-mb-0 tw-mt-1 tw-text-xs tw-font-bold tw-text-slate-800">{{ $step[0] }}</h3><p class="tw-mb-0 tw-mt-1 tw-text-[11px] tw-leading-4 tw-text-slate-500">{{ $step[1] }}</p>
                @if(!$loop->last)<span class="tw-absolute tw--right-2 tw-top-1/2 tw-z-10 tw-hidden tw-h-5 tw-w-5 tw--translate-y-1/2 tw-items-center tw-justify-center tw-rounded-full tw-bg-cyan-600 tw-text-[10px] tw-text-white md:tw-flex">›</span>@endif
            </div>
        @endforeach
    </div>
    <div class="tw-mt-4 tw-grid tw-gap-3 lg:tw-grid-cols-3">
        @foreach([
            ['Recorded movement','Net = Received − Supply','For each location, material code and unit.'],
            ['Stock reconciliation','Closing = Opening + Received − Supply ± Adjustments','Requires validated opening stock and all physical movements.'],
            ['BOM conversion','Expected input = Output × input qty ÷ output qty','Uses confirmed conversion ratios for process output.']
        ] as $formula)
        <div class="tw-rounded-xl tw-border tw-border-cyan-200 tw-bg-cyan-50 tw-p-3"><span class="tw-text-xs tw-font-semibold tw-text-cyan-700">{{ $formula[0] }}</span><strong class="tw-block tw-mt-1 tw-text-sm tw-text-slate-900">{{ $formula[1] }}</strong><p class="tw-mb-0 tw-mt-1 tw-text-xs tw-text-cyan-800">{{ $formula[2] }}</p></div>
        @endforeach
    </div>
    <div class="tw-mt-4 tw-grid tw-gap-3 md:tw-grid-cols-2 xl:tw-grid-cols-3">
        @foreach($validationCards as $card)
            @php $tone = $toneClasses[$card[1]]; @endphp
            <article class="tw-rounded-xl tw-border {{ $tone['border'] }} {{ $tone['bg'] }} tw-p-3"><span class="tw-inline-block tw-rounded-md {{ $tone['icon'] }} tw-px-2 tw-py-1 tw-text-[11px] tw-font-black {{ $tone['text'] }}">{{ $card[0] }}</span><p class="tw-mb-0 tw-mt-3 tw-text-xs tw-leading-5 tw-text-slate-700">{{ $card[2] }}</p></article>
        @endforeach
    </div>
    <div class="tw-mt-4 tw-grid tw-gap-3 lg:tw-grid-cols-2">
        <div class="tw-rounded-xl tw-border tw-border-slate-200 tw-bg-slate-50 tw-p-3"><h3 class="tw-m-0 tw-text-xs tw-font-bold tw-text-slate-800"><i class="fas fa-sync-alt tw-mr-2 tw-text-cyan-600"></i>Synchronization sequence</h3><p class="tw-mb-0 tw-mt-2 tw-text-xs tw-leading-5 tw-text-slate-600">Schedule: {{ config('ledger.schedule_label') }}. The sync imports missing month-to-date dates and refreshes yesterday and today. Corrections and cancellations replace earlier order movements.</p></div>
        <div class="tw-rounded-xl tw-border tw-border-amber-300 tw-bg-amber-50 tw-p-3"><h3 class="tw-m-0 tw-text-xs tw-font-bold tw-text-amber-900"><i class="fas fa-exclamation-circle tw-mr-2"></i>Items requiring user validation</h3><p class="tw-mb-0 tw-mt-2 tw-text-xs tw-leading-5 tw-text-amber-800">Validate locations without postings, inbound-only coverage, serial transformations and BOM conversion quantity. Read current goods and available quantity from the IWS Inventory API for the material and location.</p></div>
    </div>
</section>
