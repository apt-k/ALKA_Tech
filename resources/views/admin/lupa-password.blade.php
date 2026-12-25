<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset Password Admin - ALKA.TECH</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body class="login-body">
<form class="login-card" method="POST" action="{{ route('admin.password.reset') }}">
    @csrf
    <div class="login-logo">
        <img src="{{ asset('images/logo.png') }}" alt="ALKA TECH" onerror="this.style.display='none'">
    </div>
    <h1>Reset Password</h1>

    <div class="field">
        <div class="label-row"><label for="username">Username <b>*</b></label><small>ID Karyawan</small></div>
        <div class="input-icon">
            <i class="bi bi-person-badge"></i>
            <input id="username" name="username" type="text" value="{{ old('username') }}"
                   placeholder="Masukkan username terdaftar" autocomplete="username" autofocus required>
        </div>
    </div>

    <div class="field">
        <div class="label-row"><label for="no_hp">Nomor HP <b>*</b></label><small>Sesuai data admin</small></div>
        <div class="input-icon">
            <i class="bi bi-telephone"></i>
            <input id="no_hp" name="no_hp" type="text" value="{{ old('no_hp') }}"
                   placeholder="Contoh: 081234567890" required>
        </div>
    </div>

    <div class="field">
        <div class="label-row"><label for="password">Password Baru <b>*</b></label><small>Min. 8 Karakter</small></div>
        <div class="input-icon">
            <i class="bi bi-lock"></i>
            <input id="password" name="password" type="password" placeholder="Masukkan password baru"
                   autocomplete="new-password" required>
        </div>
    </div>

    <div class="field">
        <div class="label-row"><label for="password_confirmation">Konfirmasi Password <b>*</b></label></div>
        <div class="input-icon">
            <i class="bi bi-lock-fill"></i>
            <input id="password_confirmation" name="password_confirmation" type="password"
                   placeholder="Ulangi password baru" autocomplete="new-password" required>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-error">{{ $errors->first() }}</div>
    @endif

    <button type="submit" class="btn btn-primary btn-block">Simpan Password Baru <i class="bi bi-check-lg"></i></button>

    <p class="help">Sudah ingat kredensial? <a href="{{ route('admin.login') }}">Kembali ke Login Admin</a></p>
</form>
</body>
</html>