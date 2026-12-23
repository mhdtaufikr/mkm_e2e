<div id="layoutSidenav_nav"><nav class="sidenav sidenav-light"><div class="sidenav-menu"><div class="nav">
<a class="nav-link" href="{{ route('home', ['plant' => $currentPlant['code']]) }}">Dashboard</a>
<a class="nav-link" href="{{ route('iws.index', ['plant' => $currentPlant['code']]) }}">E2E Ledger</a>
<a class="nav-link" href="{{ route('monitoring', ['plant' => $currentPlant['code']]) }}">Monitoring TV</a>
@if(auth()->user()->isAdmin())
<a class="nav-link" href="{{ route('bom.index', ['plant' => $currentPlant['code']]) }}">Master BOM</a>
<a class="nav-link" href="{{ route('users.index') }}">Akses Pengguna</a>
@endif
</div></div></nav></div>
