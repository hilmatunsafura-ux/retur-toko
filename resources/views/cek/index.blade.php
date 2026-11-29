<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cek Status Retur - BYTERA Retur Toko</title>
    @include('layouts._style')
    <style>
        .hero{background:linear-gradient(135deg,#1e3a8a,#2563eb 60%,#38bdf8);color:#fff;padding:54px 20px 110px;text-align:center}
        .hero h1{margin:0;font-size:30px;font-weight:800}.hero p{color:#dbeafe;margin:8px 0 0}
        .wrap{max-width:660px;margin:-72px auto 40px;padding:0 16px}
        .cari{display:flex;gap:10px}.cari .btn{white-space:nowrap}
        .foot2{text-align:center;color:var(--abu);font-size:13px;margin-top:24px}
        .foot2 a{color:var(--ungu);font-weight:700;text-decoration:none}
        .scan-wrap{text-align:center;margin-top:14px;display:flex;gap:10px;justify-content:center;flex-wrap:wrap}
        .btn-scan{background:#fff;color:#0f766e;border:2px solid #0f766e;cursor:pointer;padding:10px 20px;border-radius:10px;font-weight:700;font-family:inherit;font-size:15px}
        #scanBox{display:none;margin-top:14px;text-align:center}
        #reader{max-width:360px;margin:0 auto}
        #scanMsg{font-size:13px;margin-top:10px;color:#b91c1c}
    </style>
</head>
<body>
<header class="hero">
    <div style="width:62px;height:62px;border-radius:18px;background:#fff;display:grid;place-items:center;margin:0 auto 14px">@include('layouts._logo', ['size' => 46])</div>
    <div style="font-weight:800;letter-spacing:3px;font-size:13px;color:#bfdbfe;margin-bottom:6px">BYTERA</div>
    <h1>Cek Status Retur</h1>
    <p>Masukkan nomor retur pada bukti retur Anda, atau scan kode QR-nya.</p>
</header>

<main class="wrap">
    @if(session('sukses'))<div class="alert ok" style="margin-bottom:16px">{{ session('sukses') }}</div>@endif

    <form id="formCari" class="card cari" method="GET" action="{{ route('cek') }}">
        <input name="kode" value="{{ $kode }}" placeholder="Contoh: RTR-0001" required>
        <button class="btn">Cek Status</button>
    </form>

    <div class="scan-wrap">
        <button type="button" id="btnScan" class="btn-scan">📷 Scan QR</button>
        <label class="btn-scan" style="margin:0">🖼️ Unggah foto QR<input type="file" id="berkas" accept="image/*" hidden></label>
    </div>

    <div id="scanBox" class="card">
        <div id="reader"></div>
        <p id="scanMsg"></p>
        <button type="button" id="btnStop" class="btn-scan" style="margin-top:10px">Tutup Kamera</button>
    </div>

    @if($kode && ! $retur)
        <div class="alert err" style="margin-top:16px">Nomor retur <b>{{ $kode }}</b> tidak ditemukan. Periksa kembali nomor pada bukti retur Anda.</div>
    @endif

    @if($retur)
    @php
        $urut = ['diajukan' => 1, 'selesai' => 2, 'ditolak' => 2][$retur->status];
        $pesan = [
            'diajukan' => 'Pengajuan retur Anda sudah diterima dan sedang menunggu pemeriksaan admin.',
            'selesai'  => 'Retur Anda disetujui dan pengembalian dana sudah dicatat oleh toko.',
            'ditolak'  => 'Mohon maaf, pengajuan retur ini tidak dapat disetujui.',
        ][$retur->status];
    @endphp
    <div class="card" style="margin-top:16px">
        <div class="total-row" style="margin-top:0">
            <div><small class="muted">Nomor Retur</small><h3 style="margin:2px 0 0;font-size:22px">{{ $retur->no_retur }}</h3></div>
            <span class="st {{ $retur->status }}">{{ \App\Models\Retur::STATUS[$retur->status] }}</span>
        </div>
        <p class="muted">{{ $pesan }}</p>

        <div class="steps">
            <div class="step on"><i>1</i>Diajukan</div>
            <div class="step {{ $urut >= 2 ? ($retur->status === 'ditolak' ? 'no' : 'on') : '' }}"><i>2</i>{{ $retur->status === 'ditolak' ? 'Ditolak' : 'Disetujui' }}</div>
            <div class="step {{ $retur->status === 'selesai' ? 'on' : '' }}"><i>3</i>Refund Selesai</div>
        </div>

        <div style="margin-top:16px">
            <div class="list-row"><span class="muted">Atas nama</span><strong>{{ \Illuminate\Support\Str::mask($retur->nama_pelanggan, '*', 2) }}</strong></div>
            <div class="list-row"><span class="muted">Tanggal pengajuan</span><span>{{ $retur->tanggal->locale('id')->translatedFormat('d F Y, H:i') }}</span></div>
            @if($retur->status !== 'diajukan')
            <div class="list-row"><span class="muted">Tanggal diproses</span><span>{{ $retur->tanggal_proses?->locale('id')->translatedFormat('d F Y, H:i') }}</span></div>
            @endif
            @if($retur->status === 'selesai')
            <div class="list-row"><span class="muted">Metode pengembalian dana</span><span>{{ $retur->metode_refund }}</span></div>
            @elseif($retur->status === 'ditolak')
            <div class="list-row"><span class="muted">Keterangan toko</span><span>{{ $retur->catatan_admin }}</span></div>
            @endif
        </div>

        <table style="margin-top:14px">
            <thead><tr><th>Barang</th><th class="c">Jml</th><th class="r">Subtotal</th></tr></thead>
            <tbody>@foreach($retur->detail as $d)
                <tr><td>{{ $d->barang->nama_barang }}</td><td class="c">{{ $d->jumlah }}</td><td class="r">Rp {{ number_format($d->subtotal, 0, ',', '.') }}</td></tr>
            @endforeach</tbody>
        </table>
        <div class="total-row"><strong>Total Pengembalian</strong><span class="big">Rp {{ number_format($retur->total_refund, 0, ',', '.') }}</span></div>
    </div>
    @endif

    <p class="foot2">BYTERA · Sistem Retur Toko<br><a href="{{ route('ajukan') }}">Ajukan retur online</a> · <a href="{{ route('login') }}">Login petugas</a></p>
</main>

<script>
(function () {
    const form = document.getElementById('formCari'), input = form.querySelector('input[name="kode"]');
    const box = document.getElementById('scanBox'), msg = document.getElementById('scanMsg');
    let scanner = null;
    // Muat pustaka scan; kalau CDN pertama gagal, coba CDN kedua
    function muatPustaka() {
        if (window.Html5Qrcode) return Promise.resolve();
        const sumber = ['https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js', 'https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js'];
        return sumber.reduce((p, url) => p.then(() => window.Html5Qrcode ? null : new Promise(res => {
            const s = document.createElement('script'); s.src = url; s.onload = s.onerror = () => res(); document.head.appendChild(s);
        })), Promise.resolve()).then(() => { if (!window.Html5Qrcode) throw new Error('PUSTAKA'); });
    }
    function pesan(e) {
        const n = (e && (e.name || e.message || e)) + '';
        if (n.includes('PUSTAKA')) return 'Pustaka scan gagal dimuat. Pastikan internet aktif, lalu refresh.';
        if (n.includes('NotAllowed') || n.includes('Permission')) return 'Izin kamera ditolak. Izinkan kamera lewat ikon gembok di sebelah alamat web.';
        if (n.includes('NotFound') || n.includes('Tidak ada kamera')) return 'Kamera tidak ditemukan. Coba "Unggah foto QR" atau ketik nomor retur.';
        if (n.includes('NotReadable') || n.includes('Could not start')) return 'Kamera tidak bisa dipakai. Buka penutup kamera dan tutup aplikasi lain yang memakai kamera.';
        return 'Kamera tidak dapat dibuka: ' + n;
    }
    function kirim(teks) {
        const m = String(teks).toUpperCase().match(/RTR-\d{4,}/);
        if (!m) { msg.textContent = 'QR tidak dikenali.'; box.style.display = 'block'; return false; }
        input.value = m[0]; form.submit(); return true;
    }
    async function tutup() {
        box.style.display = 'none';
        if (scanner) { await scanner.stop().catch(() => {}); scanner = null; }
    }
    document.getElementById('btnScan').addEventListener('click', async () => {
        msg.textContent = 'Membuka kamera…'; box.style.display = 'block';
        try {
            await muatPustaka();
            scanner = new Html5Qrcode('reader');
            const kamera = await Html5Qrcode.getCameras();
            if (!kamera.length) throw new Error('Tidak ada kamera');
            const belakang = kamera.find(c => /back|rear|environment|belakang/i.test(c.label));   // HP: kamera belakang; laptop: kamera pertama
            await scanner.start((belakang || kamera[0]).id, {fps: 10, qrbox: 240}, txt => { if (kirim(txt)) tutup(); });
            msg.textContent = '';
        } catch (e) { msg.textContent = pesan(e); }
    });
    document.getElementById('berkas').addEventListener('change', async e => {
        const f = e.target.files[0]; if (!f) return;
        box.style.display = 'block'; msg.textContent = 'Membaca foto…';
        try { await muatPustaka(); kirim(await new Html5Qrcode('reader').scanFile(f, false)); }
        catch (err) { msg.textContent = err && err.message === 'PUSTAKA' ? pesan(err) : 'QR tidak terbaca pada foto ini. Coba foto yang lebih jelas.'; }
        e.target.value = '';
    });
    document.getElementById('btnStop').addEventListener('click', tutup);
})();
</script>
</body>
</html>