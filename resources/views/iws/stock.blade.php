@extends('layouts.master')
@section('content')
<main class="container-fluid px-4 py-4" style="max-width:1250px;margin:auto">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div><h2 class="mb-1">Current IWS Inventory</h2><div class="text-muted">{{ strtoupper($plant) }} · {{ $filters['location'] }} · {{ $filters['code'] }}</div></div>
        <a class="btn btn-outline-primary btn-sm" href="{{ route('iws.index', ['plant'=>$currentPlant['code'], 'scope'=>$plant==='shared'?'shared':'plant', 'location'=>$filters['location'], 'q'=>$filters['code']]) }}">Transaction history</a>
    </div>
    @if($error)<div class="alert alert-warning">{{ $error }}</div>@endif
    <div class="card">
        <div class="table-responsive"><table class="table table-sm mb-0">
            <thead><tr><th>Product</th><th class="text-end">Goods qty</th><th class="text-end">Available qty</th><th class="text-end">Incoming qty</th><th class="text-end">Outgoing qty</th><th>Last calculated (IWS)</th></tr></thead>
            <tbody>@forelse($records as $row)<tr><td>{{ $row['code'] }}<br><small>{{ $row['name'] ?? '' }}</small></td>
            @foreach(['qty_goods','qty_available','qty_incoming','qty_outgoing'] as $field)
                <td class="text-end fw-bold {{ ($row[$field] ?? 0) < 0 ? 'text-danger' : '' }}">{{ is_numeric($row[$field] ?? null) ? number_format($row[$field], 2) : '—' }}</td>
            @endforeach
            <td>{{ $row['last_calculated'] ?? '—' }}</td></tr>
            @empty<tr><td colspan="6" class="text-center text-muted py-4">No matching inventory record returned.</td></tr>@endforelse</tbody>
        </table></div>
    </div>
    <p class="small text-muted mt-3">Current quantities reported by the IWS inventory endpoint. Historical movement and confirmed BOM conversion estimates are available in the transaction ledger.</p>
</main>
@endsection
