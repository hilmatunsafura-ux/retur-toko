<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ajukan Retur Online - BYTERA Retur Toko</title>
    @include('layouts._style')
    <style>
        .hero{background:linear-gradient(135deg,#1e3a8a,#2563eb 60%,#38bdf8);color:#fff;padding:50px 20px 110px;text-align:center}
        .hero h1{margin:0;font-size:30px;font-weight:800}.hero p{color:#dbeafe;margin:8px 0 0}
        .wrap{max-width:820px;margin:-74px auto 40px;padding:0 16px}
        .hp{position:absolute;left:-9999px}
        .foot2{text-align:center;color:var(--abu);font-size:13px;margin-top:24px}.foot2 a{color:var(--ungu);font-weight:700;text-decoration:none}
        .g2{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px}
        .langkah{display:flex;gap:8px;margin-bottom:14px;flex-wrap:wrap}
        .langkah span{padding:6px 14px;border-radius:20px;font-size:13px;font-weight:600;background:rgba(255,255,255,.7);color:#475569}
        .langkah span.on{background:#fff;color:#1e3a8a}
    </style>
</head>
<body>
<header class="hero">
    <div style="width:62px;height:62px;border-radius:18px;background:#fff;display:grid;place-items:center;margin:0 auto 14px">@include('layouts._logo', ['size' => 46])</div>
    <div style="font-weight:800;letter-spacing:3px;font-size:13px;color:#bfdbfe;margin-bottom:6px">BYTERA</div>
    <h1>Ajukan Retur Online</h1>
    <p>Kembalikan barang tanpa antre. Masukkan nota pembelian Anda, pilih barangnya, lalu pantau statusnya kapan saja.</p>
</header>

<main class="wrap">
    <div class="langkah">
        <span class="on">1. Verifikasi Nota</span>
        <span class="{{ $nota ? 'on' : '' }}">2. Pilih Barang</span>
        <span class="{{ $nota ? 'on' : '' }}">3. Alasan & Kirim</span>
    </div>

    @if($errors->any())<div class="alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

    @if(! $nota)
    <form method="POST" action="{{ route('ajukan.cari') }}" class="card">
        @csrf
        <input class="hp" type="text" name="website" tabindex="-1" autocomplete="off">
        <h3>Masukkan Data Pembelian</h3>
        <p class="muted" style="margin-top:0">Retur hanya dapat diajukan untuk barang yang Anda beli, paling lambat {{ \App\Models\Nota::MASA_RETUR_HARI }} hari sejak tanggal pembelian. Nomor nota tertera pada struk.</p>
        <div class="g2">
            <div><label style="margin-top:0">No. Nota Pembelian</label><input name="no_nota" value="{{ old('no_nota') }}" placeholder="Contoh: NT-0101" required></div>
            <div><label style="margin-top:0">No. HP saat Pembelian</label><input name="no_hp" placeholder="08xxxxxxxxxx" required></div>
        </div>
        <button class="btn" style="width:100%;padding:13px;font-size:16px;margin-top:16px">Cari Nota Saya</button>
    </form>
    @else
    <div class="card" style="margin-bottom:16px">
        <div class="total-row" style="margin-top:0">
            <div><small class="muted">Nota pembelian</small><h3 style="margin:2px 0 0;font-size:22px">{{ $nota->no_nota }}</h3></div>
            <a href="{{ route('ajukan.ulang') }}" class="btn sm">Ganti nota</a>
        </div>
        <div class="list-row"><span class="muted">Atas nama</span><span>{{ $nota->nama_pelanggan }}</span></div>
        <div class="list-row"><span class="muted">Tanggal pembelian</span><span>{{ $nota->tanggal->locale('id')->translatedFormat('d F Y, H:i') }}</span></div>
        <div class="list-row"><span class="muted">Batas pengajuan retur</span><span>{{ $nota->batasRetur()->locale('id')->translatedFormat('d F Y') }}</span></div>
    </div>

    @if($items->sum('sisa') < 1)
        <div class="alert err">Semua barang pada nota ini sudah pernah diajukan untuk diretur.</div>
    @else
    <form method="POST" action="{{ route('ajukan.kirim') }}">
        @csrf
        <input class="hp" type="text" name="website" tabindex="-1" autocomplete="off">
        <div class="card" style="margin-bottom:16px">
            <h3>Pilih Barang yang Ingin Dikembalikan</h3>
            <div style="overflow-x:auto">
            <table>
                <thead><tr><th>Barang</th><th class="c">Dibeli</th><th class="c">Sisa</th><th style="width:110px">Jumlah retur</th><th class="r">Subtotal</th></tr></thead>
                <tbody>
                @foreach($items as $it)
                    <tr>
                        <td>{{ $it->barang->nama_barang }}<br><small class="muted">Rp {{ number_format($it->harga, 0, ',', '.') }} / item</small></td>
                        <td class="c">{{ $it->jumlah }}</td>
                        <td class="c"><strong>{{ $it->sisa }}</strong></td>
                        <td><input type="number" class="qty-in" name="jumlah[{{ $it->barang_id }}]" min="0" max="{{ $it->sisa }}" value="{{ old('jumlah.' . $it->barang_id, 0) }}" data-h="{{ $it->harga }}" {{ $it->sisa < 1 ? 'disabled' : '' }} oninput="hitung()"></td>
                        <td class="r sub">Rp 0</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            </div>
            <div class="total-row"><span class="muted">Dihitung dari harga saat Anda membeli.</span><span>Perkiraan Refund: <strong class="big" id="total">Rp 0</strong></span></div>
        </div>

        <div class="card">
            <h3>Alasan & Pengembalian Dana</h3>
            <div class="g2">
                <div><label style="margin-top:0">Alasan Pengembalian</label>
                    <select name="alasan">@foreach(\App\Http\Controllers\ReturController::ALASAN as $o)<option @selected(old('alasan') === $o)>{{ $o }}</option>@endforeach</select></div>
                <div><label style="margin-top:0">Metode Pengembalian Dana</label>
                    <select name="metode_diminta">@foreach(\App\Http\Controllers\ReturController::METODE_ONLINE as $m)<option @selected(old('metode_diminta') === $m)>{{ $m }}</option>@endforeach</select></div>
            </div>
            <label>No. Rekening / E-Wallet (wajib untuk Transfer Bank dan E-Wallet)</label>
            <input name="rekening_tujuan" maxlength="100" value="{{ old('rekening_tujuan') }}" placeholder="Contoh: BCA 1234567890 a.n. Nama">
            <label>Keterangan tambahan (opsional)</label><input name="catatan" maxlength="500" value="{{ old('catatan') }}" placeholder="Ceritakan kondisi barang">
            <p class="muted" style="font-size:13px">Pengajuan akan diperiksa admin toko. Bawa barang dan nota saat pengecekan.</p>
            <button class="btn" style="width:100%;padding:13px;font-size:16px;margin-top:6px">Kirim Pengajuan Retur</button>
        </div>
    </form>
    @endif
    @endif

    <p class="foot2">Sudah mengajukan? <a href="{{ route('cek') }}">Cek status retur</a> · <a href="{{ route('login') }}">Login petugas</a></p>
</main>

<script>
const rp = n => 'Rp ' + Number(n).toLocaleString('id-ID');
function hitung() {
    const t = document.getElementById('total');
    if (!t) return;
    let sum = 0;
    document.querySelectorAll('.qty-in').forEach(el => {
        let v = parseInt(el.value) || 0;
        const mx = parseInt(el.max) || 0;
        if (v > mx) { v = mx; el.value = mx; }
        if (v < 0) { v = 0; el.value = 0; }
        const s = v * parseInt(el.dataset.h);
        el.closest('tr').querySelector('.sub').textContent = rp(s);
        sum += s;
    });
    t.textContent = rp(sum);
}
hitung();
</script>
</body>
</html>
