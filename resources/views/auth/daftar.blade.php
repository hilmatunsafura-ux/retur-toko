<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar - Sistem Retur Toko</title>
    @include('layouts._style')
    <style>
        .wrap{display:flex;min-height:100vh;align-items:center;justify-content:center;padding:30px}
        .form{width:min(420px,100%)}.form h1{font-size:30px;margin:0}
        .form .btn{width:100%;margin-top:20px;padding:13px;font-size:17px}.galat{color:var(--merah);font-size:14px;margin-top:8px}
    </style>
</head>
<body>
<div class="wrap">
    <form class="form" method="POST" action="{{ route('daftar.proses') }}">
        @csrf
        <h1>Buat Akun Pelanggan</h1>
        <p class="muted">Daftar untuk mengajukan retur secara online</p>
        <label for="nama">Nama Lengkap</label>
        <input id="nama" name="nama" value="{{ old('nama') }}" required autofocus>
        <label for="username">Username</label>
        <input id="username" name="username" value="{{ old('username') }}" required>
        <label for="password">Password (min. 6 karakter)</label>
        <input id="password" type="password" name="password" minlength="6" required>
        <label for="password_confirmation">Ulangi Password</label>
        <input id="password_confirmation" type="password" name="password_confirmation" required>
        @foreach($errors->all() as $e)<div class="galat">{{ $e }}</div>@endforeach
        <button class="btn" type="submit">DAFTAR</button>
        <p class="muted" style="text-align:center;margin-top:16px">Sudah punya akun? <a href="{{ route('login') }}" style="color:var(--ungu);font-weight:700">Masuk</a></p>
    </form>
</div>
</body>
</html>