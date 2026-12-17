<style>
    .mkm-topbar {
        min-height: 3.625rem;
        height: auto;
        border-bottom: 1px solid #e5e7eb;
        background: rgba(255, 255, 255, 0.97) !important;
        backdrop-filter: blur(14px);
    }
    .mkm-topbar .navbar-brand {
        width: auto;
        min-width: 0;
        display: inline-flex;
        align-items: center;
        gap: .65rem;
        margin-right: 1.5rem;
        color: #0f172a;
    }
    .mkm-topbar .navbar-brand img { width: 34px; height: 34px; object-fit: contain; }
    .mkm-topbar .brand-copy { line-height: 1.05; }
    .mkm-topbar .brand-title { display: block; font-size: .9rem; font-weight: 800; letter-spacing: -.02em; }
    .mkm-topbar .brand-subtitle { display: block; margin-top: .18rem; font-size: .62rem; font-weight: 600; color: #64748b; letter-spacing: .08em; text-transform: uppercase; }
    .mkm-topbar .main-nav-link {
        display: inline-flex;
        align-items: center;
        gap: .45rem;
        margin: 0 .15rem;
        padding: .55rem .75rem !important;
        border-radius: .7rem;
        color: #475569 !important;
        font-size: .78rem;
        font-weight: 700;
        transition: background-color .15s ease, color .15s ease;
    }
    .mkm-topbar .main-nav-link:hover { background: #f1f5f9; color: #0f766e !important; }
    .mkm-topbar .main-nav-link.active { background: #ecfeff; color: #0e7490 !important; }
    .mkm-topbar .main-nav-link .feather { width: 15px; height: 15px; }
    .mkm-topbar .user-trigger {
        display: inline-flex;
        align-items: center;
        gap: .6rem;
        padding: .3rem .45rem .3rem .35rem;
        border: 0;
        border-radius: .8rem;
        background: transparent;
        color: #334155;
    }
    .mkm-topbar .user-trigger:hover { background: #f8fafc; }
    .mkm-topbar .user-avatar { width: 34px; height: 34px; border-radius: .7rem; object-fit: cover; }
    .mkm-topbar .user-name { max-width: 140px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: .75rem; font-weight: 700; }
    .mkm-topbar .dropdown-menu { border-radius: .85rem; }
    .mkm-topbar .navbar-toggler { border: 0; border-radius: .7rem; padding: .45rem .55rem; }
    .mkm-topbar .navbar-toggler:focus { box-shadow: 0 0 0 .2rem rgba(6, 182, 212, .15); }
    @media (max-width: 991.98px) {
        .mkm-topbar .navbar-collapse { padding: .65rem 0 .85rem; border-top: 1px solid #f1f5f9; margin-top: .55rem; }
        .mkm-topbar .main-nav-link { display: flex; margin: .15rem 0; }
        .mkm-topbar .user-menu { margin-top: .45rem; padding-top: .55rem; border-top: 1px solid #f1f5f9; }
        .mkm-topbar .user-trigger { width: 100%; justify-content: flex-start; }
    }
</style>

<nav class="mkm-topbar topnav navbar navbar-expand-lg navbar-light shadow-sm" id="mainTopbar">
    <div class="container-fluid px-3 px-lg-4">
        <a class="navbar-brand" href="{{ route('home', ['plant' => $currentPlant['code']]) }}">
            <img src="{{ asset('assets/img/mkm_logo.png') }}" alt="MKM Logo">
            <span class="brand-copy"><span class="brand-title">MKM {{ $currentPlant['name'] }}</span><span class="brand-subtitle">Ledger Monitoring</span></span>
        </a>
        <button class="navbar-toggler ms-auto" type="button" data-bs-toggle="collapse" data-bs-target="#topbarNavigation" aria-controls="topbarNavigation" aria-expanded="false" aria-label="Buka navigasi"><i data-feather="menu"></i></button>
        <div class="collapse navbar-collapse" id="topbarNavigation">
            <ul class="navbar-nav me-auto align-items-lg-center">
                <li class="nav-item"><a class="nav-link main-nav-link {{ request()->is('home*') ? 'active' : '' }}" href="{{ route('home', ['plant' => $currentPlant['code']]) }}"><i data-feather="home"></i> Dashboard</a></li>
                @if(auth()->user()->isAdmin())
                <li class="nav-item"><a class="nav-link main-nav-link {{ request()->is('bom*') ? 'active' : '' }}" href="{{ route('bom.index', ['plant' => $currentPlant['code']]) }}"><i data-feather="database"></i> Master BOM</a></li>
                <li class="nav-item"><a class="nav-link main-nav-link {{ request()->is('user*') ? 'active' : '' }}" href="{{ route('users.index', ['plant' => $currentPlant['code']]) }}"><i data-feather="users"></i> Akses Pengguna</a></li>
                @endif
                <li class="nav-item"><a class="nav-link main-nav-link" href="{{ route('monitoring', ['plant' => $currentPlant['code']]) }}" target="_blank" rel="noopener"><i data-feather="monitor"></i> Monitoring TV</a></li>
            </ul>
            <form action="{{ route('plant.select') }}" method="POST" class="me-lg-3 my-2 my-lg-0">@csrf
                <select name="plant" class="form-select form-select-sm" aria-label="Plant" onchange="this.form.submit()">
                    @foreach(config('plants') as $code => $plant)<option value="{{ $code }}" @if($currentPlant['code'] === $code) selected @endif>{{ $plant['name'] }}{{ $plant['developed'] ? '' : ' — Segera' }}</option>@endforeach
                </select><noscript><button class="btn btn-sm btn-primary">Pilih Plant</button></noscript>
            </form>
            <ul class="navbar-nav user-menu"><li class="nav-item dropdown">
                <button class="user-trigger dropdown-toggle" type="button" id="navbarUserMenu" data-bs-toggle="dropdown" aria-expanded="false">
                    <img class="user-avatar" src="{{ auth()->user()->avatar_path ? route('profile.avatar') : asset('assets/img/illustrations/profiles/profile-1.png') }}" alt="Avatar {{ auth()->user()->name }}">
                    <span class="user-name">{{ auth()->user()->name }}<small class="d-block text-muted">{{ auth()->user()->role }}</small></span>
                </button>
                <div class="dropdown-menu dropdown-menu-end border-0 shadow" aria-labelledby="navbarUserMenu" style="min-width:280px">
                    <div class="px-3 py-2 small">
                        <div class="fw-bold text-dark">{{ auth()->user()->name }}</div>
                        <div class="text-muted">{{ auth()->user()->email }}</div>
                        <div class="text-muted">Username: {{ auth()->user()->username }}</div>
                        <div class="mt-2">Department: {{ auth()->user()->department ?: '—' }}</div>
                        <div>Section: {{ auth()->user()->section ?: '—' }}</div>
                        <div>Jabatan: {{ auth()->user()->job_title ?: '—' }}</div>
                        <div>NIK: {{ auth()->user()->employee_id ?: '—' }}</div>
                        <div>Lokasi: {{ auth()->user()->office_location ?: '—' }}</div>
                        <div>Telepon: {{ auth()->user()->mobile_phone ?: implode(', ', auth()->user()->business_phones ?: []) ?: '—' }}</div>
                    </div>
                    <div class="dropdown-divider"></div>
                    <form action="{{ route('logout') }}" method="POST">@csrf<button type="submit" class="dropdown-item text-danger"><i data-feather="log-out" class="me-2"></i> Logout</button></form>
                </div>
            </li></ul>
        </div>
    </div>
</nav>
