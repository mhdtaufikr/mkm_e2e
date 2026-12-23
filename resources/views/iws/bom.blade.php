@extends('layouts.master')
@section('content')
<main class="container-fluid px-4 py-4" style="max-width:1450px;margin:auto">
    <div class="d-flex justify-content-between flex-wrap gap-2 align-items-center mb-3">
        <div><h2 class="mb-1">{{ ucfirst($plant) }} BOM Review</h2><p class="text-muted mb-0">IWS product, group and process evidence from completed transactions.</p></div>
        <div>@if($plant === 'stamping')<a href="{{ route('bom.index', ['plant' => $plant]) }}" class="btn btn-outline-primary btn-sm">Legacy Master BOM</a>@endif <a href="{{ route('iws.index', ['plant' => $plant]) }}" class="btn btn-primary btn-sm">Transaction Ledger</a></div>
    </div>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <div class="row g-3 mb-3">
        @foreach(['Observed location/product combinations' => $total, 'Unmapped location/part combinations' => $missing, 'Group-based relationship candidates' => $candidates] as $label => $count)
        <div class="col-md-4"><div class="card h-100"><div class="card-body py-3"><small class="text-muted">{{ $label }}</small><h3 class="mb-0">{{ number_format($count) }}</h3></div></div></div>
        @endforeach
    </div>
    @if($plant === 'engine')
    <div class="card mb-3">
        <div class="card-header">Engine process-family candidates ({{ $familyCandidates->count() }})</div>
        <div class="table-responsive"><table class="table table-sm table-hover small mb-0">
            <thead><tr><th>Component candidate</th><th>Output candidate</th><th>Process locations</th><th>Review</th></tr></thead>
            <tbody>@forelse($familyCandidates as $row)<tr><td><b>{{ $row['input'] }}</b><br>{{ $row['input_name'] }}</td><td><b>{{ $row['output'] }}</b><br>{{ $row['output_name'] }}</td><td>{{ $row['from'] }} → {{ $row['to'] }}</td><td><button type="button" class="btn btn-outline-primary btn-sm review-candidate" data-input="{{ $row['input'] }}" data-output="{{ $row['output'] }}" data-process="{{ $row['to'] }}">Review pair</button></td></tr>
            @empty<tr><td colspan="4" class="text-center text-muted">No process-family candidates for this search.</td></tr>@endforelse</tbody>
        </table></div>
        <p class="small text-muted p-3 mb-0">Candidate pairs share a product-code family and have explicitly named machining, hardening, hobbing, or finishing stages. Component identity and conversion quantity require confirmation.</p>
    </div>
    @endif
    <div class="card mb-3">
        <div class="card-header">Confirm component → output relationship</div>
        <div class="card-body">
            <form action="{{ route('iws.bom.store', ['plant' => $plant]) }}" method="POST" class="row g-2 align-items-end" id="relationship-form">@csrf
                @foreach(['input_code'=>'Component code','output_code'=>'Output code','process'=>'Process location code'] as $field=>$label)
                <div class="col-md-3"><label class="small fw-bold" for="{{ $field }}">{{ $label }}</label><input id="{{ $field }}" name="{{ $field }}" class="form-control form-control-sm" value="{{ old($field) }}" required></div>
                @endforeach
                @foreach(['input_qty'=>'Input qty','output_qty'=>'Output qty'] as $field=>$label)
                <div class="col-md-1"><label class="small fw-bold" for="{{ $field }}">{{ $label }}</label><input id="{{ $field }}" name="{{ $field }}" type="number" step="0.0001" min="0.0001" class="form-control form-control-sm" value="{{ old($field) }}" required></div>
                @endforeach
                <div class="col-md-1"><button class="btn btn-success btn-sm w-100">Save</button></div>
            </form>
            <div class="small text-muted mt-2">Validate the component, output and conversion quantity before saving. API BQ may describe packaging quantity.</div>
        </div>
    </div>
    <div class="card mb-3">
        <div class="card-header">Confirmed E2E BOM relationships ({{ $links->count() }})</div>
        <div class="table-responsive"><table class="table table-sm mb-0 small"><thead><tr><th>Input</th><th>Output</th><th>Process</th><th>Input qty</th><th>Output qty</th><th>Action</th></tr></thead>
            <tbody>@forelse($links as $link)<tr><td>{{ $link->input_code }}</td><td>{{ $link->output_code }}</td><td>{{ $link->process }}</td><td>{{ $link->input_qty }}</td><td>{{ $link->output_qty }}</td><td><button type="button" class="btn btn-outline-primary btn-sm review-candidate" data-input="{{ $link->input_code }}" data-output="{{ $link->output_code }}" data-process="{{ $link->process }}" data-input-qty="{{ $link->input_qty }}" data-output-qty="{{ $link->output_qty }}">Edit quantity</button></td></tr>@empty<tr><td colspan="6" class="text-center text-muted">No confirmed E2E relationships yet.</td></tr>@endforelse</tbody>
        </table></div>
    </div>
    <div class="card">
        <div class="card-header">Serial lineage candidates ({{ $serialCandidates->count() }})</div>
        <div class="table-responsive"><table class="table table-sm table-hover small mb-0">
            <thead><tr><th>Component</th><th>Output</th><th>Observed locations</th><th>Example serial</th><th>Observations</th><th>Review</th></tr></thead>
            <tbody>@forelse($serialCandidates->take(50) as $row)<tr>
                <td>{{ $row['input'] }}</td><td>{{ $row['output'] }}</td><td>{{ $row['from'] }} → {{ $row['to'] }}</td><td>{{ $row['serial'] }}</td><td>{{ $row['observations'] }}</td>
                <td><button type="button" class="btn btn-outline-primary btn-sm review-candidate" data-input="{{ $row['input'] }}" data-output="{{ $row['output'] }}" data-process="{{ $row['to'] }}">Review pair</button></td>
            </tr>@empty<tr><td colspan="6" class="text-center text-muted py-3">No unmatched serial lineage candidates for the current search.</td></tr>@endforelse</tbody>
        </table></div>
        <p class="small text-muted p-3 mb-0">Exact serial or serial prefix observed earlier at another plant location. Review the component relationship and conversion quantity using production master data. Showing up to 50 candidates; search to narrow the list.</p>
    </div>
    <div class="card mt-3">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2"><span>Observed product and BOM coverage</span>
            <form action="{{ route('iws.bom') }}" method="GET" class="d-flex gap-2"><input type="hidden" name="plant" value="{{ $plant }}"><input name="q" class="form-control form-control-sm" value="{{ $search }}" placeholder="Code, group, product or location"><button class="btn btn-primary btn-sm">Search</button></form>
        </div>
        <div class="table-responsive"><table class="table table-sm table-hover small mb-0">
            <thead><tr><th>Location</th><th>Product code</th><th>Part no.</th><th>Group no.</th><th>Product</th><th>API BQ</th><th>Lines</th><th>Coverage</th><th>Review</th></tr></thead>
            <tbody>@forelse($products as $row)
            <tr><td>{{ $row->location }}</td><td>{{ $row->code }}</td><td>{{ $row->part_no ?: '—' }}</td><td>{{ $row->group_no ?: '—' }}</td><td>{{ $row->product_name }}<br><small class="text-muted">{{ $row->process }} {{ $row->product_model }}</small></td><td>{{ $row->api_bq ?: '—' }}</td><td>{{ number_format($row->observations) }}</td>
                <td>@if($row->pair_confirmed)<span class="badge bg-success">Mapped pair</span>@elseif($row->covered)<span class="badge bg-info text-dark">Code in master</span>@else<span class="badge bg-warning text-dark">Unmapped code</span>@endif</td>
                <td>@if($row->candidate)<button type="button" class="btn btn-outline-primary btn-sm review-candidate" data-input="{{ $row->input }}" data-output="{{ $row->output }}" data-process="{{ $row->location }}">Review pair</button><small class="d-block text-muted">{{ $row->input_observed ? 'Group code observed' : 'Group metadata' }}</small>@endif</td>
            </tr>@empty<tr><td colspan="9" class="text-center text-muted py-3">No product observations.</td></tr>@endforelse</tbody>
        </table></div>
        <div class="card-body py-2">{{ $products->links('pagination::bootstrap-4') }}</div>
    </div>
</main>
<script>
document.querySelectorAll('.review-candidate').forEach(button => button.addEventListener('click', () => {
    document.getElementById('input_code').value = button.dataset.input;
    document.getElementById('output_code').value = button.dataset.output;
    document.getElementById('process').value = button.dataset.process;
    document.getElementById('input_qty').value = button.dataset.inputQty || '';
    document.getElementById('output_qty').value = button.dataset.outputQty || '';
    document.getElementById('relationship-form').scrollIntoView({behavior:'smooth',block:'center'});
    document.getElementById('input_qty').focus();
}));
</script>
@endsection
