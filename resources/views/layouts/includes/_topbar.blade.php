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
    .mkm-topbar .user-name { max-width: 140px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; text-align: left; font-size: .75rem; font-weight: 700; }
    .mkm-topbar .user-role { display: block; margin-top: 2px; color: #64748b; font-size: .62rem; font-weight: 500; line-height: 1.3; }
    .mkm-topbar .dropdown-menu { border-radius: .85rem; }
    .mkm-topbar .user-menu .profile-menu { width: 340px; min-width: 0; max-width: calc(100vw - 32px); padding: 0; margin-top: 12px; overflow: hidden; border: 1px solid #e2e8f0 !important; box-shadow: 0 14px 40px rgba(15,23,42,.13) !important; }
    .mkm-topbar .profile-scroll { max-height: min(65vh, 480px); overflow-y: auto; }
    .mkm-topbar .profile-header { display: flex; align-items: center; gap: 11px; padding: 17px 18px 12px; background: #f8fafc; }
    .mkm-topbar .profile-photo { width: 42px; height: 42px; object-fit: cover; border: 1px solid #e2e8f0; border-radius: 12px; background: #fff; flex-shrink: 0; }
    .mkm-topbar .profile-heading { min-width: 0; flex: 1; }
    .mkm-topbar .profile-name { margin: 0; color: #1e293b; font-size: .8rem; line-height: 1.5; font-weight: 700; overflow-wrap: anywhere; }
    .mkm-topbar .profile-role { display: inline-flex; align-items: center; gap: 4px; margin-top: 4px; padding: 3px 7px; border-radius: 5px; background: #e0f2fe; color: #0e7490; font-size: .58rem; line-height: 1.3; font-weight: 700; }
    .mkm-topbar .profile-role .feather { width: 10px; height: 10px; }
    .mkm-topbar .profile-email { display: flex; align-items: flex-start; gap: 7px; padding: 0 18px 14px; background: #f8fafc; color: #64748b; font-size: .72rem; line-height: 1.6; border-bottom: 1px solid #e2e8f0; overflow-wrap: anywhere; }
    .mkm-topbar .profile-email .feather { width: 12px; height: 12px; margin-top: 3px; flex-shrink: 0; }
    .mkm-topbar .profile-details { display: grid; grid-template-columns: 83px minmax(0,1fr); gap: 9px 12px; margin: 0; padding: 16px 18px; font-size: .75rem; line-height: 1.6; }
    .mkm-topbar .profile-details dt { margin: 0; color: #94a3b8; font-weight: 500; }
    .mkm-topbar .profile-details dd { margin: 0; color: #334155; font-weight: 500; overflow-wrap: anywhere; }
    .mkm-topbar .profile-details .profile-empty { color: #cbd5e1; }
    .mkm-topbar .profile-footer { padding: 9px 10px; border-top: 1px solid #edf2f7; }
    .mkm-topbar .profile-logout { display: flex; align-items: center; gap: 8px; width: 100%; padding: 9px 10px; border: 0; border-radius: 7px; background: #fff; color: #e11d48; font-family: inherit; font-size: .72rem; font-weight: 600; text-align: left; }
    .mkm-topbar .profile-logout:hover, .mkm-topbar .profile-logout:focus-visible { background: #fff1f2; color: #be123c; }
    .mkm-topbar .profile-logout .feather { width: 14px; height: 14px; }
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
                <li class="nav-item"><a class="nav-link main-nav-link {{ request()->is('iws*') ? 'active' : '' }}" href="{{ route('iws.index', ['plant' => $currentPlant['code']]) }}"><i data-feather="list"></i> E2E Ledger</a></li>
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
                    <span class="user-name">{{ auth()->user()->name }}<small class="user-role">{{ auth()->user()->role }}</small></span>
                </button>
                <div class="dropdown-menu dropdown-menu-end profile-menu" aria-labelledby="navbarUserMenu">
                    @php
                        $profile = auth()->user();
                        $profileDetails = [];
                        if ($profile->username !== $profile->email) {
                            $profileDetails['Username'] = $profile->username;
                        }
                        $profileDetails += [
                            'Department' => $profile->department,
                            'Section' => $profile->section,
                            'Jabatan' => $profile->job_title,
                            'NIK' => $profile->employee_id,
                            'Lokasi' => $profile->office_location,
                            'Telepon' => $profile->mobile_phone ?: implode(', ', $profile->business_phones ?: []),
                        ];
                    @endphp
                    <div class="profile-scroll">
                        <div class="profile-header">
                            <img class="profile-photo" src="{{ $profile->avatar_path ? route('profile.avatar') : asset('assets/img/illustrations/profiles/profile-1.png') }}" alt="Avatar {{ $profile->name }}">
                            <div class="profile-heading"><p class="profile-name">{{ $profile->name }}</p><span class="profile-role"><i data-feather="{{ $profile->isAdmin() ? 'shield' : 'eye' }}"></i>{{ $profile->role }}</span></div>
                        </div>
                        <div class="profile-email"><i data-feather="mail"></i><span>{{ $profile->email }}</span></div>
                        <dl class="profile-details">
                            @foreach($profileDetails as $label => $value)
                                <dt>{{ $label }}</dt><dd @if(blank($value)) class="profile-empty" @endif>{{ filled($value) ? $value : '—' }}</dd>
                            @endforeach
                        </dl>
                    </div>
                    <div class="profile-footer"><form action="{{ route('logout') }}" method="POST">@csrf<button type="submit" class="profile-logout"><i data-feather="log-out"></i>Logout</button></form></div>
                </div>
            </li></ul>
        </div>
    </div>
</nav>
