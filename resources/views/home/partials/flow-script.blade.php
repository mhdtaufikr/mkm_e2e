<script>
document.addEventListener('DOMContentLoaded', function () {
    const endpoint = @json(route('home.data'));
    const stockEndpoint = @json(route('iws.stock'));
    const plant = @json($currentPlant['code']);
    const stageMeta = @json($dashboard['stages']);
    const lanes = @json($dashboard['lanes']);
    const initial = @json($initialRows);
    const list = document.getElementById('flowList');
    const loading = document.getElementById('flowLoading');
    const empty = document.getElementById('flowEmpty');
    const progress = document.getElementById('flowProgress');
    const complete = document.getElementById('flowComplete');
    const search = document.getElementById('flowSearch');
    const filters = Array.from(document.querySelectorAll('.flow-filter'));
    const sentinel = document.getElementById('flowSentinel');
    const tones = {
        emerald: 'tw-border-emerald-200 tw-bg-emerald-50/70 tw-text-emerald-700',
        amber: 'tw-border-amber-200 tw-bg-amber-50/70 tw-text-amber-700',
        cyan: 'tw-border-cyan-200 tw-bg-cyan-50/70 tw-text-cyan-700',
        sky: 'tw-border-sky-200 tw-bg-sky-50/70 tw-text-sky-700',
        violet: 'tw-border-violet-200 tw-bg-violet-50/70 tw-text-violet-700',
        indigo: 'tw-border-indigo-200 tw-bg-indigo-50/70 tw-text-indigo-700'
    };
    const state = { offset: 0, limit: 12, total: 0, hasMore: true, loading: false, status: 'all', q: '', generation: 0 };
    const number = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
    let controller;

    function escapeHtml(value) {
        return String(value ?? '-').replace(/[&<>'"]/g, char => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#039;', '"': '&quot;' })[char]);
    }

    function metric(label, value, highlight) {
        const known = value !== null && value !== undefined && Number.isFinite(Number(value));
        const negative = known && Number(value) < 0;
        const color = negative ? 'tw-text-rose-600' : (highlight ? 'tw-text-slate-900' : 'tw-text-slate-600');
        return `<div class="tw-min-w-0 ${highlight ? 'tw-rounded-md tw-bg-white/80 tw-px-1.5 tw-py-1' : 'tw-py-1'}">
            <p class="tw-m-0 tw-text-[9px] tw-font-semibold tw-uppercase tw-tracking-wide tw-text-slate-400">${label}</p>
            <p class="tw-m-0 tw-break-words tw-text-[11px] tw-font-extrabold ${color}">${known ? number.format(Number(value)) : '—'}</p>
        </div>`;
    }

    function values(entry) {
        const stockLink = entry.code && entry.location && entry.stock_source !== 'Transfer endpoint'
            ? `<a class="tw-text-[9px] tw-font-bold tw-text-cyan-700 tw-no-underline" href="${escapeHtml(stockEndpoint + '?' + new URLSearchParams({plant, location: entry.location, code: entry.code, scope:'plant'}))}">Current stock ↗</a>`
            : '';
        return `<div class="tw-mt-1.5">
            <div class="tw-flex tw-flex-wrap tw-items-center tw-justify-between tw-gap-1">
                <p class="tw-m-0 tw-break-words tw-text-xs tw-font-extrabold tw-text-slate-900" title="${escapeHtml(entry.material)}">${escapeHtml(entry.material || '—')}</p>
                ${entry.location ? `<span class="tw-text-[9px] tw-font-semibold tw-text-slate-500">${escapeHtml(entry.location)} ${entry.unit ? '· '+escapeHtml(entry.unit) : ''}</span>` : ''}
            </div>
            <div class="tw-mt-1.5 tw-grid tw-grid-cols-4 tw-gap-1">
                ${metric('Beg', entry.beginning, false)}
                ${metric('In', entry.received, false)}
                ${metric(entry.derived_supply ? 'Out*' : 'Out', entry.derived_supply || entry.supply, false)}
                ${metric('Stock', entry.stock, true)}
            </div>
            ${entry.transfer_qty ? `<p class="tw-mb-0 tw-mt-1 tw-text-[10px] tw-font-bold tw-text-cyan-700">Transfer reference: ${number.format(entry.transfer_qty)} ${escapeHtml(entry.unit || '')}</p>` : ''}
            ${entry.derived_supply ? `<p class="tw-mb-0 tw-mt-1 tw-text-[9px] tw-font-semibold tw-text-amber-700">Out* receipt-derived → ${escapeHtml(entry.derived_destinations.join(', '))}</p>` : ''}
            ${entry.stock_source ? `<div class="tw-mt-1 tw-flex tw-flex-wrap tw-items-center tw-justify-between tw-gap-1"><small class="tw-text-[9px] tw-text-slate-500" title="${escapeHtml(entry.stock_at || 'Pending')}">${escapeHtml(entry.stock_source)}</small>${stockLink}</div>` : ''}
        </div>`;
    }

    function stageCard(key, stage, branch) {
        const meta = stageMeta[key];
        const entries = Array.isArray(stage.entries) ? stage.entries : [stage];
        const negative = entries.some(entry => entry.stock !== null && Number(entry.stock) < 0);
        const sharedSource = branch.total > 1 && (key === 'l301' || key === 'l302');
        const body = entries.length ? entries.map(values).join('<div class="tw-my-2 tw-border-t tw-border-slate-900/10"></div>') : values({material:'—', beginning:null, received:null, supply:null, stock:null});
        return `<div class="tw-min-w-0 tw-border-t-2 tw-px-3 tw-py-2.5 ${tones[meta.tone]} ${negative ? 'tw-bg-rose-50 tw-ring-1 tw-ring-inset tw-ring-rose-300' : ''}">
            <div class="tw-flex tw-items-center tw-justify-between tw-gap-1">
                <div class="tw-min-w-0"><span class="tw-text-[10px] tw-font-extrabold tw-uppercase tw-tracking-wide">${escapeHtml(meta.label)}</span><span class="tw-block tw-text-[10px] tw-font-semibold tw-text-slate-500">${escapeHtml(meta.name)}</span></div>
                ${negative ? '<span class="tw-rounded-full tw-bg-rose-100 tw-px-1.5 tw-py-0.5 tw-text-[8px] tw-font-extrabold tw-text-rose-600">NEGATIVE</span>' : entries.length ? '<span class="tw-h-1.5 tw-w-1.5 tw-shrink-0 tw-rounded-full tw-bg-emerald-400"></span>' : '<span class="tw-h-1.5 tw-w-1.5 tw-rounded-full tw-bg-slate-300"></span>'}
            </div>
            ${sharedSource ? '<span class="tw-inline-block tw-rounded tw-bg-cyan-100 tw-px-1.5 tw-py-0.5 tw-text-[8px] tw-font-bold tw-text-cyan-700">Shared source</span>' : ''}
            ${body}
        </div>`;
    }

    function rowCard(item) {
        const branch = item.branch || {index:1,total:1,path:item.primary_material};
        const populatedLanes = lanes.filter(lane => lane.stages.some(key => {
            const stage = item.stages[key];
            return stage && (Array.isArray(stage.entries) ? stage.entries.length > 0 : stage.material && stage.material !== '-');
        }));
        const activeLanes = populatedLanes.filter(lane => lane.stages.some(key => {
            const stage = item.stages[key];
            const entries = stage?.entries || [];
            return entries.some(entry => Number(entry.received) !== 0 || Number(entry.supply) !== 0 ||
                Number(entry.stock) !== 0 || Number(entry.transfer_qty || 0) !== 0);
        }));
        const visibleLanes = plant === 'stamping' ? lanes :
            (activeLanes.length ? activeLanes : populatedLanes.length ? populatedLanes : [lanes[0]]);
        const cards = visibleLanes.map(lane => {
            const stages = lane.stages.map(key => stageCard(key, item.stages[key] || {entries:[]}, branch)).join('');
            return `<div class="tw-border-t tw-border-slate-100">
                <div class="tw-bg-slate-50 tw-px-3 tw-py-1.5 tw-text-[10px] tw-font-bold tw-text-slate-600">${escapeHtml(lane.name)}</div>
                <div class="tw-overflow-x-auto"><div class="ledger-stage-row tw-bg-slate-200" style="--ledger-stages:${lane.stages.length}">${stages}</div></div>
            </div>`;
        }).join('');
        const status = item.has_negative ? 'NEGATIVE' : item.has_pending ? 'REVIEW' : 'HEALTHY';
        const statusColor = item.has_negative ? 'tw-bg-rose-50 tw-text-rose-600' : item.has_pending ? 'tw-bg-amber-50 tw-text-amber-700' : 'tw-bg-emerald-50 tw-text-emerald-600';
        return `<article class="tw-overflow-hidden tw-rounded-xl tw-border ${item.has_negative ? 'tw-border-rose-200' : 'tw-border-slate-200'} tw-bg-white tw-shadow-sm">
            <div class="tw-flex tw-items-center tw-justify-between tw-gap-3 tw-px-3 tw-py-2">
                <div class="tw-flex tw-min-w-0 tw-items-center tw-gap-3">
                    <span class="tw-flex tw-h-7 tw-w-7 tw-shrink-0 tw-items-center tw-justify-center tw-rounded-lg tw-bg-slate-100 tw-text-slate-600"><i class="fas fa-cube tw-text-xs"></i></span>
                    <div class="tw-min-w-0">
                        <div class="tw-flex tw-flex-wrap tw-items-center tw-gap-x-2 tw-gap-y-0.5"><h3 class="tw-m-0 tw-text-xs tw-font-extrabold tw-text-slate-900">${escapeHtml(item.primary_material)}</h3><span class="tw-text-[9px] tw-font-semibold tw-uppercase tw-tracking-wide tw-text-slate-400">${escapeHtml(item.flow_type || 'Material flow')}</span></div>
                        <p class="tw-m-0 tw-break-words tw-text-[10px] tw-font-semibold tw-text-cyan-700">${escapeHtml(branch.path)}</p>
                    </div>
                </div>
                <div class="tw-flex tw-shrink-0 tw-items-center tw-gap-1.5">
                    ${branch.total > 1 ? `<span class="tw-rounded-full tw-bg-cyan-50 tw-px-2 tw-py-1 tw-text-[9px] tw-font-bold tw-text-cyan-700">${branch.index}/${branch.total}</span>` : ''}
                    <span class="tw-rounded-full ${statusColor} tw-px-2 tw-py-1 tw-text-[9px] tw-font-bold">${status}</span>
                </div>
            </div>
            ${cards}
        </article>`;
    }

    function append(payload) {
        payload.data.forEach(item => list.insertAdjacentHTML('beforeend', rowCard(item)));
        state.offset = payload.meta.next_offset;
        state.total = payload.meta.total;
        state.hasMore = payload.meta.has_more;
        progress.textContent = `${state.offset} of ${state.total} material flows loaded`;
        empty.classList.toggle('tw-hidden', state.total !== 0);
        complete.classList.toggle('tw-hidden', state.hasMore || state.total === 0);
    }

    async function loadMore(reset = false) {
        if (reset) {
            controller?.abort();
            state.generation++;
            state.loading = false;
            state.offset = 0;
            state.total = 0;
            state.hasMore = true;
            list.innerHTML = '';
            empty.classList.add('tw-hidden');
            complete.classList.add('tw-hidden');
        }
        if (state.loading || !state.hasMore) return;
        const generation = state.generation;
        controller = new AbortController();
        state.loading = true;
        loading.classList.remove('tw-hidden');
        progress.textContent = state.offset === 0 ? 'Loading data...' : `${state.offset} records loaded`;

        const params = new URLSearchParams({ plant, offset: state.offset, limit: state.limit, q: state.q, status: state.status });
        try {
            const response = await fetch(`${endpoint}?${params}`, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, signal:controller.signal });
            if (!response.ok) throw new Error('HTTP '+response.status);
            const payload = await response.json();
            if (generation === state.generation) append(payload);
        } catch (error) {
            if (generation === state.generation && error.name !== 'AbortError') progress.textContent = 'Unable to load data. Refresh to try again.';
        } finally {
            if (generation === state.generation) {
                state.loading = false;
                loading.classList.add('tw-hidden');
            }
        }
    }

    let searchTimer;
    search.addEventListener('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => { state.q = search.value.trim(); loadMore(true); }, 350);
    });
    filters.forEach(button => button.addEventListener('click', function () {
        state.status = button.dataset.status;
        filters.forEach(item => {
            const active = item === button;
            item.classList.toggle('tw-bg-white', active);
            item.classList.toggle('tw-shadow-sm', active);
            item.classList.toggle('tw-text-slate-800', active);
            item.classList.toggle('tw-text-slate-500', !active);
        });
        loadMore(true);
    }));
    append(initial);
    const observer = new IntersectionObserver(entries => {
        if (entries[0].isIntersecting && state.hasMore) loadMore();
    }, { rootMargin: '500px 0px' });
    observer.observe(sentinel);
});
 @if(request()->routeIs('monitoring')) setTimeout(() => window.location.reload(), 300000); @endif
</script>
