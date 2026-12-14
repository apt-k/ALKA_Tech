<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - ALKA Tech</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="auth-body">
<div class="auth-stage">
    <div class="auth-card">
        <div class="auth-top">
            <img class="auth-logo" src="{{ asset('images/logo.png') }}" alt="ALKA Tech">
        </div>

        <h1>Masuk ke ALKA Tech</h1>
        <p class="auth-sub">Gunakan akun Google untuk melanjutkan pesanan, menyimpan kustomisasi, 
            dan melihat riwayat Anda.</p>

        @if (session('error'))
            <div class="auth-alert"><i class="bi bi-exclamation-circle"></i> {{ session('error') }}</div>
        @endif

        <a href="{{ route('google.redirect') }}" class="g-btn">
            <svg width="20" height="20" viewBox="0 0 48 48" aria-hidden="true">
                <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
                <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
                <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
                <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
            </svg>
            <span>Lanjutkan dengan Google</span>
            <i class="bi bi-arrow-right"></i>
        </a>

        @if ($untukKustom)
            <a href="{{ route('google.redirect') }}" class="g-btn kustom">
                <i class="bi bi-sliders"></i> Google &middot; Lanjutkan pengajuan kustom
            </a>
        @endif

        <a href="{{ route('katalog.index') }}" class="back"><i class="bi bi-arrow-left">
            </i> Kembali ke katalog</a>

        <p class="auth-foot">Katalog, detail produk, dan tentang usaha tetap dapat diakses tanpa login.</p>
    </div>

    <div class="auth-badges">
        <span><i class="bi bi-shield-check"></i> Enkripsi Sertifikasi Presisi</span>
        <i class="sep"></i>
        <span><i class="bi bi-rulers"></i> Fabrikasi Standar Industri</span>
    </div>
</div>
</body>
</html>