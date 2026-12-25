<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Admin - ALKA.TECH</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body class="login-body">
<form class="login-card" method="POST" action="{{ route('admin.login.submit') }}">
    @csrf
    <div class="login-logo">
        <img src="{{ asset('images/logo.png') }}" alt="ALKA TECH" onerror="this.style.display='none'">
    </div>
    <h1>Login Admin</h1>

    <div class="field">
        <div class="label-row"><label for="username">Username <b>*</b></label><small>ID Karyawan</small></div>
        <div class="input-icon">
            <i class="bi bi-person-badge"></i>
            <input id="username" name="username" type="text" value="{{ old('username') }}"
                   placeholder="Masukkan username" autocomplete="username" autofocus required>
        </div>
    </div>

    <div class="field">
        <div class="label-row"><label for="password">Password <b>*</b></label><small>Min. 8 Karakter</small></div>
        <div class="input-icon">
            <i class="bi bi-lock"></i>
            <input id="password" name="password" type="password" placeholder="Masukkan kata sandi akun"
                   autocomplete="current-password" required>
            <button class="eye" type="button" id="toggle" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button>
        </div>
    </div>

    @error('username')
        <div class="alert alert-error">{{ $message }}</div>
    @enderror
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    <button type="submit" class="btn btn-primary btn-block">Login ke Sistem <i class="bi bi-arrow-right"></i></button>

    <div class="info-box">
        <i class="bi bi-shield-check"></i>
        <div>
            <strong>OTORISASI LEVEL 1</strong>
            Akses terbatas hanya untuk staf, kepala workshop, dan teknisi terdaftar PT ALKA TECH. Sesi kerja diaudit otomatis.
        </div>
    </div>
    <p class="help">Kendala login atau lupa kredensial? <a href="{{ route('admin.password.request') }}">Reset password di sini</a></p>
</form>
<script>
    document.getElementById('toggle').addEventListener('click', function () {
        const input = document.getElementById('password');
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        this.innerHTML = '<i class="bi ' + (show ? 'bi-eye-slash' : 'bi-eye') + '"></i>';
    });
</script>
</body>
</html>