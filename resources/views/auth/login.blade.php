<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - BYTERA Retur Toko</title>
    @include('layouts._style')
    <style>
        body{background:radial-gradient(circle at 20% 10%,#1e3a8a,#0f172a 60%);min-height:100vh;display:grid;place-items:center;padding:20px}
        .box{width:min(430px,100%);background:var(--kartu);border-radius:22px;padding:36px;box-shadow:0 24px 60px rgba(0,0,0,.35)}
        .box h1{margin:0;font-size:26px;font-weight:800}
        .pw{position:relative}.pw a{position:absolute;right:12px;top:11px;color:var(--ungu);font-weight:700;font-size:13px;cursor:pointer}
        .box .btn{width:100%;margin-top:20px;padding:13px;font-size:16px}
        .galat{color:var(--merah);font-size:14px;margin-top:8px}
        .info{margin-top:18px;padding-top:14px;border-top:1px solid var(--garis);font-size:13px;color:var(--abu);text-align:center}
    </style>
</head>
<body>
<form class="box" method="POST" action="{{ route('login.proses') }}">
    @csrf
    @include('layouts._logo', ['size' => 58])
    <div style="font-weight:800;letter-spacing:3px;color:var(--ungu);font-size:13px;margin:14px 0 4px">BYTERA</div>
    <h1>Sistem Retur Toko</h1>
    <p class="muted">Masuk untuk mengelola retur dan pengembalian dana</p>
    <label for="username">Username</label>
    <input id="username" name="username" value="{{ old('username') }}" placeholder="Masukkan username" autofocus required>
    <label for="password">Password</label>
    <div class="pw">
        <input id="password" type="password" name="password" placeholder="Masukkan password" required>
        <a onclick="const i=document.getElementById('password');const t=i.type==='password';i.type=t?'text':'password';this.textContent=t?'Sembunyikan':'Tampilkan'">Tampilkan</a>
    </div>
    @error('username')<div class="galat">{{ $message }}</div>@enderror
    @error('password')<div class="galat">{{ $message }}</div>@enderror
    <button class="btn" type="submit">MASUK</button>
    <div class="info">Admin dan Petugas Retur login di halaman yang sama</div>
    <p class="muted" style="text-align:center;margin-top:12px">Pelanggan? <a href="{{ route('ajukan') }}" style="color:var(--ungu);font-weight:700;text-decoration:none">Ajukan retur online</a> · <a href="{{ route('cek') }}" style="color:var(--ungu);font-weight:700;text-decoration:none">Cek status</a></p>
</form>
</body>
</html>