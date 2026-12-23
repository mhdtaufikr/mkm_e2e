@extends('layouts.master')

@section('content')
<script src="https://cdn.tailwindcss.com"></script>
<script>
    tailwind.config = {
        prefix: 'tw-',
        corePlugins: { preflight: false },
        theme: { extend: { fontFamily: { sans: ['Metropolis', 'Inter', 'sans-serif'] } } }
    };
</script>

<style>
    .bom-page { min-height: calc(100vh - 58px); overflow-x: hidden; }
    .bom-page * { box-sizing: border-box; }
    .bom-table-shell .dataTables_wrapper { width: 100%; }
    .bom-dt-header, .bom-dt-footer { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: .85rem 1rem; }
    .bom-dt-header { border-bottom: 1px solid #e2e8f0; }
    .bom-dt-footer { border-top: 1px solid #e2e8f0; }
    .bom-dt-header label, .bom-dt-footer { margin: 0; color: #64748b; font-size: .75rem; }
    .bom-dt-header select, .bom-dt-header input { height: 2.25rem; border: 1px solid #cbd5e1; border-radius: .65rem; background: #f8fafc; color: #334155; font-size: .75rem; outline: none; }
    .bom-dt-header select { min-width: 4.5rem; padding: .25rem .5rem; }
    .bom-dt-header input { width: min(280px, 42vw); margin-left: .45rem; padding: .4rem .75rem; }
    .bom-dt-header input:focus { border-color: #0891b2; box-shadow: 0 0 0 3px rgba(6,182,212,.12); }
    #tableBom { width: 100% !important; margin: 0 !important; border-collapse: separate !important; border-spacing: 0 !important; }
    #tableBom thead th { border: 0 !important; border-bottom: 1px solid #cbd5e1 !important; background: #f8fafc; color: #475569; font-size: .68rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; padding: .8rem .75rem !important; white-space: nowrap; }
    #tableBom tbody td { border: 0 !important; border-bottom: 1px solid #f1f5f9 !important; color: #334155; font-size: .76rem; padding: .65rem .75rem !important; vertical-align: middle; white-space: nowrap; }
    #tableBom tbody tr:hover td { background: #f8fafc; }
    #tableBom tbody tr:last-child td { border-bottom: 0 !important; }
    .bom-table-shell .dataTables_processing { border: 1px solid #bae6fd; border-radius: .75rem; background: rgba(255,255,255,.96); color: #0e7490; box-shadow: 0 10px 30px rgba(15,23,42,.08); }
    .bom-table-shell .page-link { border-color: #e2e8f0; color: #475569; font-size: .72rem; }
    .bom-table-shell .page-item.active .page-link { border-color: #0891b2; background: #0891b2; color: #fff; }
    .bom-modal .modal-content { border: 0; border-radius: 1rem; overflow: hidden; box-shadow: 0 24px 60px rgba(15,23,42,.18); }
    .bom-modal .modal-header { border-bottom: 1px solid #e2e8f0; padding: 1rem 1.25rem; }
    .bom-modal .modal-footer { border-top: 1px solid #e2e8f0; padding: .85rem 1.25rem; }
    .bom-modal .form-label { color: #475569; font-size: .72rem; font-weight: 700; }
    .bom-modal .form-control { min-height: 2.65rem; border-color: #cbd5e1; border-radius: .7rem; font-size: .82rem; }
    .bom-modal .form-control:focus { border-color: #0891b2; box-shadow: 0 0 0 3px rgba(6,182,212,.12); }
    @media (max-width: 767.98px) {
        .bom-dt-header, .bom-dt-footer { align-items: stretch; flex-direction: column; }
        .bom-dt-header input { width: calc(100% - 4.5rem); }
        .bom-table-scroll { overflow-x: auto; }
        #tableBom { min-width: 860px; }
    }
</style>

<main class="bom-page tw-bg-slate-50 tw-font-sans tw-text-slate-800">
    <section class="tw-relative tw-overflow-hidden tw-bg-gradient-to-br tw-from-slate-950 tw-via-cyan-950 tw-to-teal-800 tw-px-4 tw-pb-24 tw-pt-8 sm:tw-px-6 lg:tw-px-8">
        <div class="tw-absolute tw--right-20 tw--top-28 tw-h-80 tw-w-80 tw-rounded-full tw-bg-cyan-400/10 tw-blur-3xl"></div>
        <div class="tw-relative tw-flex tw-w-full tw-flex-col tw-gap-5 lg:tw-flex-row lg:tw-items-end lg:tw-justify-between">
            <div>
                <div class="tw-mb-3 tw-inline-flex tw-items-center tw-gap-2 tw-rounded-full tw-border tw-border-white/15 tw-bg-white/10 tw-px-3 tw-py-1.5 tw-text-xs tw-font-semibold tw-text-cyan-50"><span class="tw-h-2 tw-w-2 tw-rounded-full tw-bg-emerald-400"></span> Master Data</div>
                <h1 class="tw-m-0 tw-text-3xl tw-font-black tw-tracking-tight tw-text-white md:tw-text-4xl">Master Bill of Material</h1>
                <p class="tw-mb-0 tw-mt-2 tw-max-w-2xl tw-text-sm tw-leading-6 tw-text-cyan-100/80">Manage material relationships from raw material through after welding in one consistent format.</p>
            </div>
            <div class="tw-flex tw-flex-wrap tw-gap-2">
                <a href="{{ route('iws.bom', ['plant' => $currentPlant['code']]) }}" class="tw-inline-flex tw-items-center tw-gap-2 tw-rounded-xl tw-border tw-border-white/15 tw-bg-white/10 tw-px-4 tw-py-2.5 tw-text-xs tw-font-bold tw-text-white tw-no-underline hover:tw-bg-white/20"><i class="fas fa-search"></i> IWS BOM Review</a>
                <a href="{{ route('bom.template', ['plant' => $currentPlant['code']]) }}" class="tw-inline-flex tw-items-center tw-gap-2 tw-rounded-xl tw-border tw-border-white/15 tw-bg-white/10 tw-px-4 tw-py-2.5 tw-text-xs tw-font-bold tw-text-white tw-no-underline hover:tw-bg-white/20"><i class="fas fa-file-download"></i> Template Import</a>
                <a href="{{ route('bom.export', ['plant' => $currentPlant['code']]) }}" class="tw-inline-flex tw-items-center tw-gap-2 tw-rounded-xl tw-border tw-border-emerald-300/20 tw-bg-emerald-400/15 tw-px-4 tw-py-2.5 tw-text-xs tw-font-bold tw-text-emerald-100 tw-no-underline hover:tw-bg-emerald-400/25"><i class="fas fa-file-excel"></i> Export Excel</a>
                <button type="button" data-bs-toggle="modal" data-bs-target="#importBomModal" class="tw-inline-flex tw-items-center tw-gap-2 tw-rounded-xl tw-border-0 tw-bg-white tw-px-4 tw-py-2.5 tw-text-xs tw-font-bold tw-text-cyan-800 hover:tw-bg-cyan-50"><i class="fas fa-upload"></i> Import Excel</button>
            </div>
        </div>
    </section>

    <div class="tw-relative tw--mt-16 tw-w-full tw-space-y-5 tw-px-4 tw-pb-12 sm:tw-px-6 lg:tw-px-8">
        <section class="tw-grid tw-grid-cols-2 tw-gap-3 lg:tw-grid-cols-4">
            @php
                $cards = [
                    ['label' => 'Total BOM relationships', 'value' => $summary->total ?? 0, 'icon' => 'fa-project-diagram', 'tone' => 'cyan'],
                    ['label' => 'Destination', 'value' => $summary->destinations ?? 0, 'icon' => 'fa-map-marker-alt', 'tone' => 'emerald'],
                    ['label' => 'Model', 'value' => $summary->models ?? 0, 'icon' => 'fa-car-side', 'tone' => 'amber'],
                    ['label' => 'Raw material', 'value' => $summary->raw_materials ?? 0, 'icon' => 'fa-cubes', 'tone' => 'indigo'],
                ];
                $tones = [
                    'cyan' => ['icon' => 'tw-bg-cyan-50 tw-text-cyan-700', 'value' => 'tw-text-cyan-700'],
                    'emerald' => ['icon' => 'tw-bg-emerald-50 tw-text-emerald-700', 'value' => 'tw-text-emerald-700'],
                    'amber' => ['icon' => 'tw-bg-amber-50 tw-text-amber-700', 'value' => 'tw-text-amber-700'],
                    'indigo' => ['icon' => 'tw-bg-indigo-50 tw-text-indigo-700', 'value' => 'tw-text-indigo-700'],
                ];
            @endphp
            @foreach($cards as $card)
                @php($tone = $tones[$card['tone']])
                <article class="tw-flex tw-items-center tw-justify-between tw-rounded-2xl tw-border tw-border-slate-200 tw-bg-white tw-px-4 tw-py-4 tw-shadow-sm">
                    <div><p class="tw-m-0 tw-text-[10px] tw-font-bold tw-uppercase tw-tracking-wider tw-text-slate-400">{{ $card['label'] }}</p><p class="tw-mb-0 tw-mt-1 tw-text-2xl tw-font-black {{ $tone['value'] }}">{{ number_format($card['value']) }}</p></div>
                    <span class="tw-flex tw-h-10 tw-w-10 tw-items-center tw-justify-center tw-rounded-xl {{ $tone['icon'] }}"><i class="fas {{ $card['icon'] }}"></i></span>
                </article>
            @endforeach
        </section>

        @if(session('success'))
            <div class="tw-flex tw-items-start tw-gap-3 tw-rounded-xl tw-border tw-border-emerald-200 tw-bg-emerald-50 tw-px-4 tw-py-3 tw-text-sm tw-text-emerald-800"><i class="fas fa-check-circle tw-mt-0.5"></i><span>{{ session('success') }}</span></div>
        @endif
        @if(session('error'))
            <div class="tw-flex tw-items-start tw-gap-3 tw-rounded-xl tw-border tw-border-rose-200 tw-bg-rose-50 tw-px-4 tw-py-3 tw-text-sm tw-text-rose-800"><i class="fas fa-exclamation-circle tw-mt-0.5"></i><span>{{ session('error') }}</span></div>
        @endif
        @if(session('warning'))
            <div class="tw-rounded-xl tw-border tw-border-amber-200 tw-bg-amber-50 tw-px-4 tw-py-3 tw-text-xs tw-text-amber-900"><p class="tw-mb-1 tw-font-bold">Some rows were not imported:</p><ul class="tw-mb-0 tw-pl-4">@foreach(session('warning') as $warning)<li>{{ $warning }}</li>@endforeach</ul></div>
        @endif
        @if($errors->any())
            <div class="tw-rounded-xl tw-border tw-border-rose-200 tw-bg-rose-50 tw-px-4 tw-py-3 tw-text-xs tw-text-rose-800"><ul class="tw-mb-0 tw-pl-4">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <div id="bomNotice" class="tw-hidden tw-rounded-xl tw-border tw-px-4 tw-py-3 tw-text-sm"></div>

        <section class="bom-table-shell tw-overflow-hidden tw-rounded-2xl tw-border tw-border-slate-200 tw-bg-white tw-shadow-sm">
            <div class="tw-flex tw-flex-col tw-gap-3 tw-border-b tw-border-slate-200 tw-px-4 tw-py-4 sm:tw-flex-row sm:tw-items-center sm:tw-justify-between sm:tw-px-5">
                <div><p class="tw-m-0 tw-text-[10px] tw-font-bold tw-uppercase tw-tracking-wider tw-text-cyan-700">BOM Directory</p><h2 class="tw-mb-0 tw-mt-1 tw-text-lg tw-font-extrabold tw-text-slate-900">Material relationship list</h2><p class="tw-mb-0 tw-mt-1 tw-text-xs tw-text-slate-500">Use search to find a destination, model, or material.</p></div>
                <button type="button" data-bs-toggle="modal" data-bs-target="#modalBom" class="tw-inline-flex tw-items-center tw-justify-center tw-gap-2 tw-rounded-xl tw-border-0 tw-bg-slate-900 tw-px-4 tw-py-2.5 tw-text-xs tw-font-bold tw-text-white hover:tw-bg-cyan-800"><i class="fas fa-plus"></i> Add BOM</button>
            </div>
            <div class="bom-table-scroll">
                <table id="tableBom" class="table">
                    <thead><tr><th>No</th><th>Destination</th><th>Model</th><th>BQ</th><th>Raw Material</th><th>After Press</th><th>After Welding</th></tr></thead>
                    <tbody></tbody>
                </table>
            </div>
        </section>
    </div>
</main>

<div class="modal fade bom-modal" id="importBomModal" tabindex="-1" aria-labelledby="importBomModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('bom.upload', ['plant' => $currentPlant['code']]) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header"><div><h5 class="modal-title fw-bold" id="importBomModalLabel">Import Master BOM</h5><div class="small text-muted mt-1">Maximum file size: 10 MB</div></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                <div class="modal-body p-4">
                    <div class="rounded-3 bg-light border p-3 mb-3 small text-secondary"><div class="fw-bold text-dark mb-2">Required column order</div><div>Destination, Model, BQ, Raw Material, After Press, After Welding.</div><div class="mt-2">Duplicate rows will be skipped. Invalid rows will be reported after the import.</div></div>
                    <label for="bomImportFile" class="form-label">File Excel atau CSV</label>
                    <input type="file" class="form-control" id="bomImportFile" name="file" accept=".xlsx,.xls,.csv" required>
                </div>
                <div class="modal-footer justify-content-between"><a href="{{ route('bom.template', ['plant' => $currentPlant['code']]) }}" class="btn btn-link btn-sm text-decoration-none"><i class="fas fa-download me-1"></i> Download Template</a><div><button type="button" class="btn btn-light btn-sm me-2" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-upload me-1"></i> Import</button></div></div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade bom-modal" id="modalBom" tabindex="-1" aria-labelledby="modalBomLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="bomForm">
                <div class="modal-header"><div><h5 class="modal-title fw-bold" id="modalBomLabel">Add Master BOM</h5><div class="small text-muted mt-1">Complete one material relationship path.</div></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                <div class="modal-body p-4">
                    <div id="bomFormError" class="alert alert-danger d-none py-2 small"></div>
                    <div class="row g-3">
                        <div class="col-md-6"><label for="dest" class="form-label">Destination <span class="fw-normal text-muted">(optional)</span></label><input type="text" class="form-control" id="dest" name="dest" maxlength="255"></div>
                        <div class="col-md-6"><label for="model" class="form-label">Model</label><input type="text" class="form-control" id="model" name="model" maxlength="255" required></div>
                        <div class="col-md-4"><label for="bq" class="form-label">Batch Quantity (BQ)</label><input type="number" class="form-control" id="bq" name="bq" min="1" step="1" required></div>
                        <div class="col-md-8"><label for="raw_material" class="form-label">Raw Material</label><input type="text" class="form-control" id="raw_material" name="raw_material" maxlength="255" required></div>
                        <div class="col-md-6"><label for="after_press" class="form-label">After Press</label><input type="text" class="form-control" id="after_press" name="after_press" maxlength="255" required></div>
                        <div class="col-md-6"><label for="after_welding" class="form-label">After Welding</label><input type="text" class="form-control" id="after_welding" name="after_welding" maxlength="255" required></div>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button><button id="saveBomButton" type="submit" class="btn btn-primary btn-sm"><i class="fas fa-save me-1"></i> Save BOM</button></div>
            </form>
        </div>
    </div>
</div>

<script>
    $(function () {
        function escapeTable(value) {
            return $('<div>').text(value == null ? '-' : value).html();
        }

        const table = $('#tableBom').DataTable({
            processing: true,
            serverSide: true,
            responsive: false,
            autoWidth: false,
            searchDelay: 350,
            pageLength: 25,
            lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
            order: [[1, 'asc'], [2, 'asc']],
            dom: '<"bom-dt-header"<"bom-length"l><"bom-search"f>>rt<"bom-dt-footer"<"bom-info"i><"bom-pages"p>>',
            ajax: "{{ route('bom.index', ['plant' => $currentPlant['code']]) }}",
            language: { processing: 'Loading data...', search: 'Search:', lengthMenu: 'Show _MENU_ rows', info: '_START_–_END_ of _TOTAL_ relationships', infoEmpty: 'No data available', zeroRecords: 'No matching data found', paginate: { previous: '‹', next: '›' } },
            columns: [
                { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center', width: '48px' },
                { data: 'dest', name: 'dest', render: function (data, type) { return type === 'display' ? '<span class="fw-bold text-dark">'+escapeTable(data)+'</span>' : data; } },
                { data: 'model', name: 'model' },
                { data: 'bq', name: 'bq', className: 'text-center', render: function (data, type) { return type === 'display' ? '<span class="badge rounded-pill bg-light text-dark border px-2 py-1">'+escapeTable(data)+'</span>' : data; } },
                { data: 'raw_material', name: 'raw_material' },
                { data: 'after_press', name: 'after_press' },
                { data: 'after_welding', name: 'after_welding' }
            ]
        });

        $('#bomForm').on('submit', function (event) {
            event.preventDefault();
            const button = $('#saveBomButton');
            const errorBox = $('#bomFormError').addClass('d-none').empty();
            button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Saving');

            $.ajax({
                url: "{{ route('bom.store', ['plant' => $currentPlant['code']]) }}",
                type: 'POST',
                data: $(this).serialize() + '&_token={{ csrf_token() }}',
                success: function (response) {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalBom')).hide();
                    $('#bomForm')[0].reset();
                    table.ajax.reload(null, false);
                    $('#bomNotice').removeClass('tw-hidden tw-border-rose-200 tw-bg-rose-50 tw-text-rose-800').addClass('tw-border-emerald-200 tw-bg-emerald-50 tw-text-emerald-800').text(response.success);
                },
                error: function (xhr) {
                    const errors = xhr.responseJSON && xhr.responseJSON.errors ? Object.values(xhr.responseJSON.errors).flat() : ['Master BOM could not be saved.'];
                    errorBox.removeClass('d-none').html(errors.map(escapeTable).join('<br>'));
                },
                complete: function () {
                    button.prop('disabled', false).html('<i class="fas fa-save me-1"></i> Save BOM');
                }
            });
        });
    });
</script>
@endsection
