@extends('layouts.app')
@section('title', 'Panduan Penggunaan')
@section('subtitle', 'Alur kerja sistem retur dari awal sampai selesai')

@section('content')
<style>
.pd-alur{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin-bottom:18px}
.pd-step{background:#fff;border-radius:16px;padding:16px;box-shadow:0 2px 12px rgba(15,23,42,.07);position:relative}
.pd-step i{font-style:normal;display:inline-grid;place-items:center;width:30px;height:30px;border-radius:50%;background:#0f172a;color:#fff;font-weight:700;margin-bottom:8px}
.pd-step b{display:block;margin-bottom:4px}.pd-step small{color:#64748b;line-height:1.5;display:block}
.pd-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:14px;margin-bottom:18px}
.pd-grid ol{margin:8px 0 0;padding-left:20px;line-height:1.8}
</style>

<div class="pd-alur">
    <div class="pd-step"><i>1</i><b>Catat Nota</b><small>Menu <b>Data Nota</b>. Nota adalah bukti pembelian, dasar dari setiap retur.</small></div>
    <div class="pd-step"><i>2</i><b>Ajukan Retur</b><small>Menu <b>Data Retur ▼</b>, pilih retur dari pelanggan atau ke supplier.</small></div>
    <div class="pd-step"><i>3</i><b>Admin Memutuskan</b><small>Buka <b>Detail</b> retur, lalu Setujui atau Tolak.</small></div>
    <div class="pd-step"><i>4</i><b>Stok &amp; Refund</b><small>Tercatat otomatis. Lihat hasilnya di <b>Rak Barang</b>.</small></div>
    <div class="pd-step"><i>5</i><b>Pelanggan Cek Status</b><small>Lewat nomor retur atau scan QR di bukti retur.</small></div>
</div>

<div class="pd-grid">
    <div class="card">
        <h3>Petugas</h3>
        <ol>
            <li>Buka <b>Data Nota</b>, catat nota bila belum ada.</li>
            <li>Klik <b>Retur</b> pada nota, atau buka <b>Data Retur ▼ &gt; Retur dari pelanggan</b>.</li>
            <li>Isi jumlah barang yang dikembalikan, pilih alasan, lalu kirim.</li>
            <li>Cetak bukti retur dan berikan ke pelanggan.</li>
        </ol>
    </div>
    <div class="card">
        <h3>Admin</h3>
        <ol>
            <li>Lihat angka <b>Menunggu</b> di Dashboard atau di menu Data Retur.</li>
            <li>Buka <b>Detail</b> retur, periksa barangnya.</li>
            <li><b>Setujui</b>: pilih metode refund dan kondisi barang. <b>Tolak</b>: isi alasan.</li>
            <li>Kelola stok di <b>Rak Barang</b> dan akun di <b>Data Pengguna</b>.</li>
        </ol>
    </div>
    <div class="card">
        <h3>Pelanggan</h3>
        <ol>
            <li>Ajukan retur sendiri di <a href="{{ route('ajukan') }}">halaman retur online</a> dengan nomor nota dan No. HP.</li>
            <li>Simpan nomor retur (contoh: RTR-0001).</li>
            <li>Cek status di <a href="{{ route('cek') }}">halaman cek status</a>, ketik nomornya atau scan QR di bukti retur.</li>
        </ol>
    </div>
</div>

<div class="pd-grid">
    <div class="card">
        <h3>Arti Status</h3>
        <table>
            <tbody>
                <tr><td><span class="st diajukan">Menunggu</span></td><td>Sudah diajukan, belum diperiksa admin. Masih bisa diedit.</td></tr>
                <tr><td><span class="st selesai">Selesai</span></td><td>Disetujui. Refund dan stok sudah dicatat.</td></tr>
                <tr><td><span class="st ditolak">Ditolak</span></td><td>Tidak disetujui, ada alasan dari admin.</td></tr>
            </tbody>
        </table>
    </div>
    <div class="card">
        <h3>Dampak ke Stok</h3>
        <table>
            <tbody>
                <tr><td>Retur pelanggan, barang <b>layak jual</b></td><td><b>Stok bertambah</b></td></tr>
                <tr><td>Retur pelanggan, barang <b>rusak</b></td><td>Stok tidak berubah</td></tr>
                <tr><td>Retur <b>ke supplier</b> disetujui</td><td><b>Stok berkurang</b></td></tr>
            </tbody>
        </table>
    </div>
    <div class="card">
        <h3>Aturan Penting</h3>
        <ol>
            <li>Retur hanya bisa dari <b>nota pembelian</b>.</li>
            <li>Maksimal <b>{{ \App\Models\Nota::MASA_RETUR_HARI }} hari</b> sejak tanggal pembelian.</li>
            <li>Jumlah retur tidak boleh melebihi <b>sisa</b> barang di nota.</li>
            <li>Retur hanya bisa diedit selama berstatus <b>Menunggu</b>.</li>
        </ol>
    </div>
</div>
@endsection
