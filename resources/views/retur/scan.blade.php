@extends('layouts.app')
@section('title', 'Scan QR Retur')
@section('subtitle', 'Arahkan kamera ke kode QR pada bukti retur, atau unggah foto QR-nya')

@section('content')
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:16px">
    <div class="card">
        <h3>Kamera</h3>
        <div id="reader" style="width:100%;min-height:280px;border-radius:12px;overflow:hidden;background:#0f172a"></div>
        <div style="display:flex;gap:10px;margin-top:12px;flex-wrap:wrap">
            <button class="btn" id="btnMulai" type="button">Mulai Scan</button>
            <button class="btn out" id="btnStop" type="button" style="color:var(--ungu);border-color:var(--ungu)" disabled>Hentikan</button>
            <label class="btn out" style="color:var(--ungu);border-color:var(--ungu);cursor:pointer;margin:0">Unggah foto QR<input type="file" id="berkas" accept="image/*" hidden></label>
        </div>
        <p class="muted" id="info" style="margin-bottom:0">Klik "Mulai Scan", lalu klik <b>Izinkan</b> saat browser meminta akses kamera.</p>
    </div>
    <div class="card">
        <h3>Atau Ketik Nomor Retur</h3>
        <form id="manual">
            <input id="kode" placeholder="Contoh: RTR-0001" required>
            <button class="btn" style="width:100%;margin-top:10px">Buka Retur</button>
        </form>
        <p class="muted" style="font-size:13px;margin-top:14px">Kamera hanya bisa dipakai di <b>localhost / 127.0.0.1</b> atau alamat HTTPS. Kalau kamera bermasalah, pakai "Unggah foto QR" atau ketik nomornya.</p>
    </div>
</div>
@endsection

@push('scripts')
<script>
const base = @json(url('/retur/kode'));
const info = document.getElementById('info');
const btnMulai = document.getElementById('btnMulai');
const btnStop = document.getElementById('btnStop');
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
    if (n.includes('PUSTAKA')) return 'Pustaka scan gagal dimuat. Pastikan internet aktif, lalu refresh dengan Ctrl + F5.';
    if (n.includes('NotAllowed') || n.includes('Permission')) return 'Izin kamera ditolak. Klik ikon gembok di sebelah alamat web, ubah Kamera menjadi Izinkan, lalu refresh.';
    if (n.includes('NotFound') || n.includes('Tidak ada kamera')) return 'Kamera tidak ditemukan di perangkat ini. Pakai "Unggah foto QR" atau ketik nomor retur.';
    if (n.includes('NotReadable') || n.includes('Could not start')) return 'Kamera tidak bisa dipakai. Tutup aplikasi lain yang memakai kamera dan pastikan penutup kamera sudah dibuka.';
    return 'Kamera tidak dapat dibuka: ' + n;
}
function buka(teks) {
    const m = String(teks).toUpperCase().match(/RTR-\d{4,}/);
    if (!m) { info.textContent = 'QR tidak dikenali: ' + teks; return false; }
    location.href = base + '/' + m[0];
    return true;
}
btnMulai.onclick = async () => {
    info.textContent = 'Membuka kamera…';
    try {
        await muatPustaka();
        scanner = new Html5Qrcode('reader');
        const kamera = await Html5Qrcode.getCameras();
        if (!kamera.length) throw new Error('Tidak ada kamera');
        const belakang = kamera.find(c => /back|rear|environment|belakang/i.test(c.label));   // HP: kamera belakang; laptop: kamera pertama
        await scanner.start((belakang || kamera[0]).id, {fps: 10, qrbox: {width: 240, height: 240}}, txt => { if (buka(txt)) scanner.stop().catch(() => {}); });
        btnMulai.disabled = true; btnStop.disabled = false;
        info.textContent = 'Arahkan kamera ke kode QR…';
    } catch (e) { info.textContent = pesan(e); }
};
btnStop.onclick = async () => {
    if (scanner) await scanner.stop().catch(() => {});
    btnMulai.disabled = false; btnStop.disabled = true;
    info.textContent = 'Scan dihentikan.';
};
document.getElementById('berkas').onchange = async e => {
    const f = e.target.files[0]; if (!f) return;
    info.textContent = 'Membaca foto…';
    try {
        await muatPustaka();
        const s = new Html5Qrcode('reader');
        const hasil = await s.scanFile(f, false);
        buka(hasil);
    } catch (err) { info.textContent = err && err.message === 'PUSTAKA' ? pesan(err) : 'QR tidak terbaca pada foto ini. Coba foto yang lebih jelas.'; }
    e.target.value = '';
};
document.getElementById('manual').onsubmit = e => { e.preventDefault(); buka(document.getElementById('kode').value); };
</script>
@endpush
