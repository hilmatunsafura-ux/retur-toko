<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Bukti Retur {{ $retur->no_retur }}</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#e2e8f0;font:14px 'Segoe UI',system-ui,sans-serif;color:#0f172a}
.bar{max-width:760px;margin:16px auto 0;display:flex;gap:8px;padding:0 12px}
.bar a,.bar button{background:#2563eb;color:#fff;border:0;border-radius:8px;padding:9px 16px;font:inherit;font-weight:600;text-decoration:none;cursor:pointer}.bar a{background:#475569}
.slip{max-width:760px;margin:12px auto 30px;background:#fff;padding:36px;border-radius:14px;box-shadow:0 8px 30px rgba(15,23,42,.12)}
.head{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:3px solid #2563eb;padding-bottom:14px}
.brand2{display:flex;gap:12px;align-items:center}
.head h1{margin:0;font-size:20px;letter-spacing:2px}.head small{color:#64748b}.no{text-align:right}.no b{font-size:20px;color:#2563eb}
.info{display:grid;grid-template-columns:1fr 1fr;gap:10px 30px;margin:18px 0}.info span{color:#64748b;font-size:12px}
table{width:100%;border-collapse:collapse}th{background:#f1f5f9;text-align:left;padding:8px 10px;font-size:12px;text-transform:uppercase;color:#475569}td{padding:9px 10px;border-bottom:1px solid #e2e8f0}
.r{text-align:right}.c{text-align:center}
.total{display:flex;justify-content:space-between;font-size:18px;font-weight:800;margin:14px 0;padding:12px 14px;background:#eff6ff;border-radius:10px}
.qrbox{display:flex;gap:16px;align-items:center;border:1.5px dashed #94a3b8;border-radius:12px;padding:14px;margin:18px 0}
.sign{display:grid;grid-template-columns:repeat(3,1fr);gap:20px;text-align:center;margin-top:30px}.sign div{padding-top:56px}.sign hr{border:0;border-top:1px solid #0f172a;margin:0 0 6px}
.note{color:#64748b;font-size:12px;margin-top:22px;text-align:center}
@media print{body{background:#fff}.bar{display:none}.slip{box-shadow:none;margin:0;border-radius:0;max-width:none}}
</style>
</head>
<body>
<div class="bar"><button onclick="window.print()">Cetak / Simpan PDF</button><a href="{{ route('retur.show', $retur) }}">Kembali</a></div>
<div class="slip">
    <div class="head">
        <div class="brand2">
            @include('layouts._logo', ['size' => 46])
            <div><h1>BYTERA</h1><small>Sistem Retur Toko · Bukti Pengembalian Barang</small></div>
        </div>
        <div class="no"><small>Nomor Retur</small><br><b>{{ $retur->no_retur }}</b></div>
    </div>
    <div class="info">
        <div><span>Pelanggan</span><br><b>{{ $retur->nama_pelanggan }}</b></div>
        <div><span>Tanggal</span><br><b>{{ $retur->tanggal->locale('id')->translatedFormat('d F Y, H:i') }}</b></div>
        <div><span>No. Nota Pembelian</span><br><b>{{ $retur->no_nota ?: '-' }}</b></div>
        <div><span>Status</span><br><b>{{ \App\Models\Retur::STATUS[$retur->status] }}</b></div>
        <div><span>Alasan</span><br><b>{{ $retur->alasan }}</b></div>
        <div><span>Kondisi Barang</span><br><b>{{ $retur->kondisi === 'layak_jual' ? 'Layak dijual kembali' : 'Rusak / tidak layak' }}</b></div>
    </div>
    <table>
        <thead><tr><th>Barang</th><th class="c">Jml</th><th class="r">Harga</th><th class="r">Subtotal</th></tr></thead>
        <tbody>@foreach($retur->detail as $d)
            <tr><td>{{ $d->barang->nama_barang }}<br><small style="color:#64748b">{{ $d->barang->kode_barang }}</small></td><td class="c">{{ $d->jumlah }}</td><td class="r">Rp {{ number_format($d->harga, 0, ',', '.') }}</td><td class="r">Rp {{ number_format($d->subtotal, 0, ',', '.') }}</td></tr>
        @endforeach</tbody>
    </table>
    <div class="total"><span>Total Refund</span><span>Rp {{ number_format($retur->total_refund, 0, ',', '.') }}</span></div>

    <div class="qrbox">
        <div id="qr"></div>
        <div><b>Cek status retur Anda</b><br>Scan kode QR ini atau buka alamat:<br><small>{{ route('cek', $retur->no_retur) }}</small></div>
    </div>

    <div class="sign">
        <div><hr>Pelanggan<br><small>{{ $retur->nama_pelanggan }}</small></div>
        <div><hr>{{ $retur->sumber === 'online' ? 'Pengajuan Online' : 'Petugas Retur' }}<br><small>{{ $retur->pengaju->nama }}</small></div>
        <div><hr>Admin<br><small>{{ $retur->pemroses?->nama ?? '(menunggu persetujuan)' }}</small></div>
    </div>
    <p class="note">Simpan bukti ini sebagai tanda pengajuan retur. Dicetak {{ now()->locale('id')->translatedFormat('d F Y, H:i') }}.</p>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>new QRCode(document.getElementById('qr'), {text: @json(route('cek', $retur->no_retur)), width: 120, height: 120});</script>
</body>
</html>