<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') - BYTERA Retur Toko</title>
    @include('layouts._style')
    <style>
        .nb{background:#0f172a;color:#fff;display:flex;align-items:stretch;gap:8px;padding:0 24px;min-height:70px;flex-wrap:wrap;position:sticky;top:0;z-index:40}
        .nb-brand{display:flex;align-items:center;gap:12px;margin-right:22px;text-decoration:none;color:#fff}
        .nb-brand strong{display:block;font-size:19px;line-height:1.1}
        .nb-brand small{display:block;color:#2dd4bf;font-size:12.5px;letter-spacing:.5px;text-transform:uppercase}
        .nb-menu{display:flex;align-items:stretch;gap:4px;flex:1}
        .nb-item{position:relative;display:flex;align-items:stretch}
        .nb-item>a{display:flex;align-items:center;gap:6px;padding:0 16px;color:#94a3b8;text-decoration:none;font-weight:600;border-bottom:3px solid transparent}
        .nb-item>a:hover,.nb-item:focus-within>a{color:#fff}
        .nb-item>a.on{color:#fff;border-bottom-color:#14b8a6}
        .nb-item .caret{font-size:10px;opacity:.7}
        .nb-sub{display:none;position:absolute;top:100%;left:0;min-width:190px;background:#0f172a;border:1px solid #1e293b;border-radius:0 0 12px 12px;padding:6px;box-shadow:0 12px 24px rgba(0,0,0,.25)}
        .nb-item:hover .nb-sub,.nb-item:focus-within .nb-sub{display:block}
        .nb-sub a{display:block;padding:10px 12px;border-radius:8px;color:#cbd5e1;text-decoration:none;font-weight:500}
        .nb-sub a:hover,.nb-sub a.on{background:#1e293b;color:#fff}
        .nb-badge{background:#fee2e2;color:#dc2626;border-radius:20px;padding:1px 9px;font-size:13px;font-weight:700}
        .nb-user{display:flex;align-items:center;gap:10px;margin-left:auto}
        .nb-user .av{width:36px;height:36px;border-radius:50%;background:#14b8a6;color:#04201c;display:grid;place-items:center;font-weight:800}
        .nb-user small{display:block;color:#94a3b8;font-size:12px}
        .nb-user strong{font-size:14px}
        .nb-out{background:none;border:1.5px solid #334155;color:#cbd5e1;border-radius:8px;padding:6px 12px;cursor:pointer;font:inherit;font-size:13px}
        .nb-out:hover{background:#1e293b;color:#fff}
        .nb-tip{display:flex;gap:12px;align-items:flex-start;background:#ecfdf5;border:1.5px solid #a7f3d0;color:#064e3b;border-radius:14px;padding:12px 16px;margin-bottom:16px;line-height:1.55}
        .nb-tip .ic{font-size:22px}.nb-tip button{margin-left:auto;background:#059669;color:#fff;border:0;border-radius:8px;padding:6px 14px;font:inherit;font-size:13px;font-weight:600;cursor:pointer;white-space:nowrap}
        .nb-help{background:none;border:1.5px solid #a7f3d0;color:#047857;border-radius:20px;padding:4px 14px;font:inherit;font-size:13px;font-weight:600;cursor:pointer;margin-top:8px}
        .nb-guide{color:#94a3b8;text-decoration:none;font-weight:600;font-size:14px;padding:6px 10px;border-radius:8px}.nb-guide:hover,.nb-guide.on{color:#fff;background:#1e293b}
        .nb-main{max-width:1280px;margin:0 auto;padding:26px 24px 40px}
        .nb-head{margin-bottom:18px}
        .nb-head h1{margin:0;font-size:26px}
        @media(max-width:900px){
            .nb{padding:8px 12px}.nb-menu{order:3;width:100%;overflow-x:auto}.nb-user{margin-left:auto}
            .nb-sub{position:static;display:block;border:0;box-shadow:none;padding:0}.nb-item{flex-direction:column}.nb-sub a{padding:4px 16px;font-size:13px}
        }
    </style>
</head>
<body>
@php
    $u = auth()->user();
    $menunggu = \App\Models\Retur::where('status', 'diajukan')->count();

    // Petunjuk singkat per halaman (bisa ditutup, dan dibuka lagi lewat tombol "Petunjuk halaman ini")
    $rute = request()->route()?->getName();
    $petunjuk = [
        'dashboard'      => 'Ini ringkasan retur toko. Angka "Menunggu" adalah retur yang perlu diperiksa admin. Alur kerjanya: catat nota di Data Nota, buat retur dari nota itu di Data Retur, lalu admin menyetujui atau menolak.',
        'nota.index'     => 'Nota adalah bukti pembelian pelanggan, dan semua retur dibuat dari nota. Klik "+ Catat Nota" untuk menambah nota baru. Klik "Retur" pada sebuah nota untuk mengembalikan barang dari nota itu.',
        'retur.create'   => 'Ikuti 3 langkah: (1) pilih atau cari nota, (2) isi jumlah barang yang dikembalikan, (3) pilih alasan lalu kirim. Jumlah tidak boleh melebihi sisa barang di nota, dan retur maksimal 7 hari sejak pembelian.',
        'retur.supplier' => 'Dipakai untuk mengembalikan barang dari rak ke supplier (rusak, kedaluwarsa, atau salah kirim). Setelah disetujui admin, stok barang di toko berkurang otomatis.',
        'retur.index'    => 'Daftar semua retur. Status berjalan dari Menunggu menjadi Selesai atau Ditolak. Klik Detail untuk memeriksa, Edit untuk mengubah (hanya saat Menunggu), atau Hapus. Gunakan filter di atas untuk mencari.',
        'retur.show'     => [
            'Periksa barang yang diretur, lalu klik Setujui (stok dan refund dicatat otomatis) atau Tolak (isi alasan penolakan). Cetak bukti retur untuk pelanggan, di dalamnya ada kode QR untuk cek status.',
            'Retur ini menunggu keputusan admin. Cetak bukti retur untuk pelanggan, di dalamnya ada kode QR untuk cek status.',
        ],
        'retur.edit'     => 'Ubah jumlah barang, alasan, atau catatan, lalu simpan. Retur hanya bisa diubah selama statusnya masih Menunggu.',
        'retur.scan'     => 'Scan kode QR pada bukti retur untuk membuka detailnya. Kalau kamera bermasalah, unggah foto QR atau ketik nomor retur (contoh: RTR-0001).',
        'barang.index'   => 'Rak Barang menampilkan stok semua barang. Stok bertambah saat retur pelanggan yang layak jual disetujui, dan berkurang saat retur ke supplier disetujui. Angka "Pernah diretur" menunjukkan jumlah barang yang pernah dikembalikan.',
        'pengguna.index' => 'Kelola akun admin dan petugas. Admin dapat menyetujui retur, sedangkan petugas mencatat nota dan pengajuan retur.',
    ];
    $tip = $petunjuk[$rute] ?? null;
    if (is_array($tip)) {
        $tip = $u->isAdmin() ? $tip[0] : $tip[1];
    }
@endphp
<header class="nb">
    <a class="nb-brand" href="{{ route('dashboard') }}">
        @include('layouts._logo')
        <div><strong>BYTERA</strong><small>Sistem Retur Toko</small></div>
    </a>

    <nav class="nb-menu">
        <div class="nb-item"><a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'on' : '' }}">Dashboard</a></div>
        <div class="nb-item"><a href="{{ route('nota.index') }}" class="{{ request()->routeIs('nota.*') ? 'on' : '' }}">Data Nota</a></div>

        <div class="nb-item">
            <a href="{{ route('retur.index') }}" class="{{ request()->routeIs('retur.*') ? 'on' : '' }}">Data Retur @if($menunggu > 0)<span class="nb-badge">{{ $menunggu }}</span>@endif <span class="caret">▼</span></a>
            <div class="nb-sub">
                <a href="{{ route('retur.index') }}" class="{{ request()->routeIs('retur.index', 'retur.show', 'retur.edit') ? 'on' : '' }}">Daftar retur</a>
                <a href="{{ route('retur.create') }}" class="{{ request()->routeIs('retur.create') ? 'on' : '' }}">+ Retur dari pelanggan</a>
                <a href="{{ route('retur.supplier') }}" class="{{ request()->routeIs('retur.supplier*') ? 'on' : '' }}">Retur ke supplier</a>
                <a href="{{ route('retur.scan') }}" class="{{ request()->routeIs('retur.scan') ? 'on' : '' }}">Scan QR</a>
            </div>
        </div>

        @if($u->isAdmin())
            <div class="nb-item"><a href="{{ route('barang.index') }}" class="{{ request()->routeIs('barang.*') ? 'on' : '' }}">Rak Barang</a></div>
        @endif

        @if($u->isAdmin())
            <div class="nb-item"><a href="{{ route('pengguna.index') }}" class="{{ request()->routeIs('pengguna.*') ? 'on' : '' }}">Data Pengguna</a></div>
        @endif
    </nav>

    <a class="nb-guide {{ request()->routeIs('panduan') ? 'on' : '' }}" href="{{ route('panduan') }}" style="align-self:center;margin-left:auto">❓ Panduan</a>
    <div class="nb-user" style="margin-left:0">
        <div class="av">{{ strtoupper(substr($u->nama, 0, 1)) }}</div>
        <div><strong>{{ $u->nama }}</strong><small>{{ $u->isAdmin() ? 'Administrator' : 'Petugas Retur' }}</small></div>
        <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="nb-out">Logout</button></form>
    </div>
</header>

<main class="nb-main">
    <div class="nb-head">
        <h1>@yield('title')</h1>
        <p class="muted" style="margin:4px 0 0">@yield('subtitle')</p>
        @if($tip)<button type="button" class="nb-help" id="tipBuka" hidden>💡 Petunjuk halaman ini</button>@endif
    </div>
    @if($tip)
    <div class="nb-tip" id="tip" data-k="{{ $rute }}"><span class="ic">💡</span><div><b>Petunjuk</b><br>{{ $tip }}</div><button type="button" id="tipOk">Mengerti</button></div>
    @endif

    @if(session('sukses'))<div class="alert ok">{{ session('sukses') }}</div>@endif
    @if(session('galat'))<div class="alert err">{{ session('galat') }}</div>@endif
    @if($errors->any())
        <div class="alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif

    @yield('content')
</main>
<script>
(function () {
    const t = document.getElementById('tip'), b = document.getElementById('tipBuka');
    if (!t) return;
    const k = 'tip_' + t.dataset.k;
    let tutup = false;
    try { tutup = localStorage.getItem(k) === '1'; } catch (e) {}
    const tampil = a => { t.style.display = a ? 'flex' : 'none'; b.hidden = a; };
    tampil(!tutup);
    document.getElementById('tipOk').onclick = () => { try { localStorage.setItem(k, '1'); } catch (e) {} tampil(false); };
    b.onclick = () => tampil(true);
})();
</script>
@stack('scripts')
</body>
</html>
