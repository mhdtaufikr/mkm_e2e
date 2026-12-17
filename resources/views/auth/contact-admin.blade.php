<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Akses SSO — MKM E2E</title></head>
<body style="margin:0;background:#f1f5f9;font:16px/1.6 system-ui;color:#0f172a;display:grid;min-height:100vh;place-items:center">
<main style="max-width:480px;margin:24px;padding:32px;background:white;border-radius:16px">
    <img src="{{ asset('assets/img/mkm_logo.png') }}" alt="MKM" width="60">
    <h1 style="font-size:24px">Hubungi Administrator / IT</h1>
    <p>{{ $errors->first('sso') ?: 'Akses aplikasi menggunakan akun Microsoft perusahaan. Hubungi Administrator / IT untuk bantuan akses.' }}</p>
    <p style="color:#64748b">Sampaikan nama aplikasi MKM E2E dan waktu saat kendala terjadi.</p>
</main></body></html>
