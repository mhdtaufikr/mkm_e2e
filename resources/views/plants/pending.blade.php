@extends('layouts.master')
@section('content')
<main class="container-fluid p-4">
    <div class="card border-0 shadow-sm p-4 mt-3">
        <div class="text-muted small mb-2">PLANT {{ strtoupper($currentPlant['name']) }}</div>
        <h1 class="h3">{{ $page ?? 'Dashboard' }} Engine</h1>
        <p class="mb-0 text-muted">Plant Engine belum dikembangkan. Data akan tersedia setelah pengembangan Engine selesai.</p>
        <div class="mt-3"><a href="{{ route('home', ['plant' => 'stamping']) }}" class="btn btn-primary btn-sm">Buka Dashboard Stamping</a></div>
    </div>
</main>
@endsection
