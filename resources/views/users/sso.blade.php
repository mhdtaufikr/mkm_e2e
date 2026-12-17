@extends('layouts.master')

@section('content')
<style>
    .access-page { min-height: calc(100vh - 58px); background: #f5f7fb; color: #334155; }
    .access-page * { box-sizing: border-box; }
    .access-hero { background: linear-gradient(115deg, #0f172a, #083344 65%, #115e59); padding: 22px 28px 48px; color: #fff; }
    .access-hero-inner { display: flex; align-items: center; justify-content: space-between; gap: 20px; }
    .access-eyebrow { display: flex; align-items: center; gap: 7px; color: #a5f3fc; font-size: 10px; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; margin-bottom: 10px; }
    .access-eyebrow .feather { width: 13px; height: 13px; }
    .access-hero h1 { margin: 0; color: white; font-size: 27px; font-weight: 800; letter-spacing: -.04em; }
    .access-hero p { margin: 8px 0 0; font-size: 12px; line-height: 1.7; color: #b6d7de; }
    .access-policy { display: flex; align-items: center; gap: 12px; border: 1px solid rgba(255,255,255,.14); background: rgba(255,255,255,.06); padding: 12px 15px; border-radius: 12px; font-size: 11px; line-height: 1.7; }
    .access-policy .feather { width: 21px; height: 21px; color: #67e8f9; flex-shrink: 0; }
    .access-policy strong { color: #fff; }
    .access-policy span { color: #cbdde2; }
    .access-body { position: relative; margin-top: -29px; padding: 0 28px 32px; }
    .access-stats { display: grid; grid-template-columns: repeat(3, minmax(0,1fr)); gap: 12px; margin-bottom: 18px; }
    .access-stat { display: flex; align-items: center; gap: 12px; padding: 12px 16px; background: white; border: 1px solid #e2e8f0; border-radius: 13px; box-shadow: 0 3px 12px rgba(15,23,42,.025); }
    .access-stat-icon { display: grid; place-items: center; width: 38px; height: 38px; border-radius: 11px; background: #ecfeff; color: #0e7490; flex-shrink: 0; }
    .access-stat-icon .feather { width: 18px; height: 18px; }
    .access-stat-icon.admin { background: #eef2ff; color: #6366f1; }
    .access-stat-icon.active { background: #ecfdf5; color: #059669; }
    .access-stat-label { font-size: 10px; color: #64748b; font-weight: 600; }
    .access-stat-value { font-size: 22px; font-weight: 800; color: #0f172a; line-height: 1.25; margin-top: 3px; }
    .access-panel { border: 1px solid #e2e8f0; border-radius: 14px; background: white; overflow: hidden; box-shadow: 0 3px 14px rgba(15,23,42,.025); }
    .access-panel-heading { padding: 14px 18px; display: flex; justify-content: space-between; gap: 14px; align-items: center; }
    .access-panel h2 { margin: 0; font-size: 14px; font-weight: 800; color: #0f172a; }
    .access-panel-heading p { margin: 5px 0 0; font-size: 11px; color: #64748b; }
    .access-count { padding: 5px 10px; border: 1px solid #e2e8f0; border-radius: 7px; color: #64748b; font-size: 10px; white-space: nowrap; }
    .access-table-scroll { overflow-x: auto; }
    .access-page .access-table { width: 100%; margin: 0; border-collapse: collapse; table-layout: fixed; }
    .access-page .access-table thead th { padding: 11px 18px; background: #f8fafc !important; color: #64748b !important; font-size: 9px; font-weight: 800; text-transform: uppercase; letter-spacing: .08em; border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0; }
    .access-page .access-table tbody td { padding: 12px 18px; background: #fff; border-bottom: 1px solid #edf2f7; font-size: 12px; vertical-align: middle; }
    .access-page .access-table tbody tr:last-child td { border-bottom: 0; }
    .access-page .access-table tbody tr:hover td { background: #fafcfe; }
    .access-identity { display: flex; align-items: center; gap: 11px; min-width: 0; }
    .access-avatar { display: grid; place-items: center; width: 38px; height: 38px; flex-shrink: 0; border-radius: 11px; background: #ecfeff; border: 1px solid #cffafe; color: #0e7490; font-size: 12px; font-weight: 800; object-fit: cover; }
    .access-person { min-width: 0; }
    .access-person-name { display: flex; align-items: center; gap: 6px; color: #1e293b; font-size: 12px; font-weight: 700; line-height: 1.5; }
    .access-self { font-size: 8px; color: #0e7490; background: #ecfeff; padding: 2px 5px; border-radius: 4px; font-weight: 700; }
    .access-muted { color: #94a3b8; font-size: 10px; line-height: 1.6; }
    .access-email { color: #64748b; font-size: 10px; margin-top: 3px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .access-org { font-size: 11px; font-weight: 600; color: #475569; }
    .access-select { display: block; width: 100%; max-width: 125px; min-height: 33px; border: 1px solid #dce4ed; border-radius: 7px; padding: 5px 24px 5px 10px; background-color: white; color: #475569; font-family: inherit; font-size: 11px; cursor: pointer; }
    .access-select:focus { border-color: #0891b2; outline: 2px solid #cffafe; outline-offset: 1px; }
    .access-select[data-tone="admin"] { color: #4f46e5; background-color: #f5f5ff; border-color: #e0e7ff; font-weight: 600; }
    .access-select[data-tone="active"] { color: #047857; background-color: #f0fdf4; border-color: #d1fae5; }
    .access-select[data-tone="inactive"] { color: #be123c; background-color: #fff1f2; border-color: #ffe4e6; }
    .access-save { display: inline-flex; align-items: center; justify-content: center; gap: 5px; min-height: 33px; padding: 6px 11px; border: 1px solid #0e7490; border-radius: 7px; background: #0e7490; color: white; font-size: 10px; font-family: inherit; font-weight: 700; cursor: pointer; white-space: nowrap; }
    .access-save:hover { background: #155e75; }
    .access-save .feather { width: 12px; height: 12px; }
    .access-save:disabled { cursor: default; color: #94a3b8; background: #f8fafc; border-color: #e2e8f0; }
    .access-panel-footer { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 18px; border-top: 1px solid #e2e8f0; color: #94a3b8; font-size: 10px; }
    .access-panel-footer .feather { width: 12px; height: 12px; vertical-align: -2px; margin-right: 4px; }
    .access-pagination { margin-top: 14px; }
    .access-pagination svg { width: 16px; height: 16px; }
    .access-pagination nav { display: flex; align-items: center; justify-content: space-between; gap: 12px; font-size: 11px; }
    .access-pagination nav > div:first-child { display: flex; gap: 8px; }
    .access-pagination nav > div:last-child { display: none; }
    .access-pagination a, .access-pagination span[aria-disabled] { display: inline-block; border: 1px solid #e2e8f0; padding: 7px 11px; background: white; border-radius: 7px; text-decoration: none; }
    .access-notice { display: flex; align-items: center; gap: 9px; margin-bottom: 14px; border: 1px solid #a7f3d0; border-radius: 10px; padding: 11px 14px; background: #ecfdf5; color: #047857; font-size: 12px; }
    .access-notice.error { border-color: #fecdd3; background: #fff1f2; color: #be123c; }
    .access-notice .feather { width: 16px; height: 16px; flex-shrink: 0; }
    .access-empty { padding: 32px !important; text-align: center; color: #94a3b8; }
    @media (max-width: 991.98px) {
        .access-hero { padding: 24px 18px 48px; }
        .access-body { padding: 0 18px 24px; }
        .access-policy { display: none; }
        .access-page .access-table { min-width: 800px; }
    }
    @media (max-width: 575.98px) {
        .access-hero h1 { font-size: 24px; }
        .access-stats { gap: 7px; }
        .access-stat { padding: 12px 10px; gap: 8px; }
        .access-stat-icon { display: none; }
        .access-stat-value { font-size: 20px; }
        .access-panel-footer { align-items: flex-start; flex-direction: column; gap: 5px; }
    }
</style>

<main class="access-page">
    <header class="access-hero">
        <div class="access-hero-inner">
            <div>
                <div class="access-eyebrow"><i data-feather="shield"></i> Pengelolaan Akses</div>
                <h1>Akses Pengguna</h1>
                <p>Kelola role dan status akun pengguna MKM E2E.</p>
            </div>
            <div class="access-policy"><i data-feather="lock"></i><div><strong>View</strong> <span>Dashboard &amp; Monitoring TV</span><br><strong>Admin</strong> <span>Master BOM &amp; Akses Pengguna</span></div></div>
        </div>
    </header>

    <div class="access-body">
        <section class="access-stats" aria-label="Ringkasan pengguna">
            <article class="access-stat"><span class="access-stat-icon"><i data-feather="users"></i></span><div><div class="access-stat-label">Total Pengguna</div><div class="access-stat-value">{{ number_format($summary->total) }}</div></div></article>
            <article class="access-stat"><span class="access-stat-icon admin"><i data-feather="shield"></i></span><div><div class="access-stat-label">Admin</div><div class="access-stat-value">{{ number_format($summary->admins ?? 0) }}</div></div></article>
            <article class="access-stat"><span class="access-stat-icon active"><i data-feather="user-check"></i></span><div><div class="access-stat-label">Akun Aktif</div><div class="access-stat-value">{{ number_format($summary->active ?? 0) }}</div></div></article>
        </section>

        @if(session('status'))<div class="access-notice" role="status"><i data-feather="check-circle"></i>{{ session('status') }}</div>@endif
        @if($errors->any())<div class="access-notice error" role="alert"><i data-feather="alert-circle"></i>{{ $errors->first() }}</div>@endif

        <section class="access-panel" aria-labelledby="accessListTitle">
            <div class="access-panel-heading"><div><h2 id="accessListTitle">Daftar Pengguna</h2><p>Akun SSO baru otomatis mendapat akses View.</p></div><span class="access-count">{{ number_format($users->total()) }} pengguna</span></div>
            <div class="access-table-scroll">
                <table class="access-table">
                    <colgroup><col style="width:36%"><col style="width:26%"><col style="width:14%"><col style="width:14%"><col style="width:10%"></colgroup>
                    <thead><tr><th scope="col">Pengguna</th><th scope="col">Organisasi</th><th scope="col">Role</th><th scope="col">Status</th><th scope="col">Tindakan</th></tr></thead>
                    <tbody>
                    @forelse($users as $user)
                        @php
                            $isSelf = auth()->id() === $user->id;
                            $initials = collect(preg_split('/\s+/', trim($user->name)))->take(2)->map(function ($part) { return mb_strtoupper(mb_substr($part, 0, 1)); })->implode('');
                            $formId = 'access-user-'.$user->id;
                        @endphp
                        <tr>
                            <td><div class="access-identity">
                                @if($isSelf && $user->avatar_path)
                                    <img class="access-avatar" src="{{ route('profile.avatar') }}" alt="Avatar {{ $user->name }}">
                                @else
                                    <span class="access-avatar" aria-hidden="true">{{ $initials }}</span>
                                @endif
                                <div class="access-person"><div class="access-person-name">{{ $user->name }} @if($isSelf)<span class="access-self">Anda</span>@endif</div><div class="access-email" title="{{ $user->email }}">{{ $user->email }}@if($user->username !== $user->email)<span class="access-muted"> &middot; {{ $user->username }}</span>@endif</div></div>
                            </div></td>
                            <td><div class="access-org">{{ $user->department ?: '—' }}</div>@if($user->section)<div class="access-muted">{{ $user->section }}</div>@endif @if($user->job_title)<div class="access-muted">{{ $user->job_title }}</div>@endif</td>
                            <td><select name="role" form="{{ $formId }}" class="access-select" data-original="{{ $user->role }}" data-tone="{{ $user->role === 'Admin' ? 'admin' : 'view' }}" aria-label="Role {{ $user->name }}">@foreach(['View', 'Admin'] as $role)<option value="{{ $role }}" @if($user->role === $role) selected @endif>{{ $role }}</option>@endforeach</select></td>
                            <td><select name="is_active" form="{{ $formId }}" class="access-select" data-original="{{ $user->is_active ? '1' : '0' }}" data-tone="{{ $user->is_active ? 'active' : 'inactive' }}" aria-label="Status {{ $user->name }}"><option value="1" @if($user->is_active) selected @endif>Aktif</option><option value="0" @if(!$user->is_active) selected @endif>Nonaktif</option></select></td>
                            <td><form id="{{ $formId }}" action="{{ route('users.update', ['user' => $user, 'plant' => $currentPlant['code']]) }}" method="POST" class="access-form">@csrf @method('PATCH')<button class="access-save" type="submit" aria-label="Simpan akses {{ $user->name }}"><i data-feather="check"></i>Simpan</button></form></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="access-empty">Belum ada pengguna.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="access-panel-footer"><span>Menampilkan {{ $users->firstItem() ?? 0 }}–{{ $users->lastItem() ?? 0 }} dari {{ number_format($users->total()) }} pengguna</span><span><i data-feather="info"></i>Perubahan diterapkan setelah klik Simpan.</span></div>
        </section>
        @if($users->hasPages())<div class="access-pagination">{{ $users->links() }}</div>@endif
    </div>
</main>
<script>
    document.querySelectorAll('.access-form').forEach(form => {
        const controls = Array.from(form.elements).filter(control => control.matches('.access-select'));
        const button = form.querySelector('.access-save');
        function updateRow() {
            button.disabled = !controls.some(control => control.value !== control.dataset.original);
            controls.forEach(control => {
                control.dataset.tone = control.name === 'role' ? (control.value === 'Admin' ? 'admin' : 'view') : (control.value === '1' ? 'active' : 'inactive');
            });
        }
        controls.forEach(control => control.addEventListener('change', updateRow));
        updateRow();
    });
</script>
@endsection
