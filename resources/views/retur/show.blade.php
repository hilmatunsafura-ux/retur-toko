@extends('layouts.app')
@section('title', 'Detail ' . $retur->no_retur)
@section('subtitle', ($retur->jenis === 'supplier' ? 'Supplier: ' : 'Pelanggan: ') . $retur->nama_pelanggan)

@section('content')
@php $urut = ['diajukan' => 1, 'selesai' => 2, 'ditolak' => 2][$retur->status]; @endphp
<div class="grid2">
    <div>
        <div class="card" style="margin-bottom:14px">
            <div class="total-row" style="margin-top:0"><h3 style="margin:0">{{ $retur->no_retur }}</h3><span class="st {{ $retur->status }}">{{ \App\Models\Retur::STATUS[$retur->status] }}</span></div>
            @if($bisaUbah || $bisaHapus)
            <div style="display:flex;gap:8px;margin:12px 0 4px;flex-wrap:wrap">
                @if($bisaUbah)<a class="btn sm" href="{{ route('retur.edit', $retur) }}">Edit</a>@endif
                @if($bisaHapus)
                <form method="POST" action="{{ route('retur.destroy', $retur) }}" style="margin:0" onsubmit="return confirm('Hapus retur {{ $retur->no_retur }}?{{ $retur->status === 'selesai' ? ' Stok barang akan dikembalikan seperti sebelum retur.' : '' }}')">@csrf @method('DELETE')<button class="btn sm d">Hapus</button></form>
                @endif
            </div>
            @endif
            <div class="steps">
                <div class="step on"><i>1</i>Diajukan</div>
                <div class="step {{ $urut >= 2 ? ($retur->status === 'ditolak' ? 'no' : 'on') : '' }}"><i>2</i>{{ $retur->status === 'ditolak' ? 'Ditolak' : 'Disetujui' }}</div>
                <div class="step {{ $retur->status === 'selesai' ? 'on' : '' }}"><i>3</i>Stok & Refund</div>
            </div>
            <table style="margin-top:14px">
                <thead><tr><th>Barang</th><th class="c">Jml</th><th class="r">Harga</th><th class="r">Subtotal</th></tr></thead>
                <tbody>@foreach($retur->detail as $d)
                    <tr><td>{{ $d->barang->nama_barang }}<br><small class="muted">{{ $d->barang->kode_barang }}</small></td><td class="c">{{ $d->jumlah }}</td><td class="r">Rp {{ number_format($d->harga, 0, ',', '.') }}</td><td class="r">Rp {{ number_format($d->subtotal, 0, ',', '.') }}</td></tr>
                @endforeach</tbody>
            </table>
            <div class="total-row"><strong>{{ $retur->jenis === 'supplier' ? 'Nilai Barang' : 'Total Refund' }}</strong><span class="big">Rp {{ number_format($retur->total_refund, 0, ',', '.') }}</span></div>
        </div>
        <div class="card">
            <h3>Informasi</h3>
            <div class="list-row"><span class="muted">{{ $retur->jenis === 'supplier' ? 'Supplier' : 'Pelanggan' }}</span><span>{{ $retur->nama_pelanggan }}{{ $retur->jenis === 'supplier' ? '' : ' (Nota: ' . ($retur->no_nota ?: '-') . ')' }}</span></div>
            <div class="list-row"><span class="muted">Diajukan oleh</span><span>{{ $retur->pengaju->nama }} ({{ $retur->channel === 'online' ? 'Online' : 'Langsung di toko' }}) · {{ $retur->tanggal->locale('id')->translatedFormat('d M Y, H:i') }}</span></div>
            <div class="list-row"><span class="muted">Alasan</span><span>{{ $retur->alasan }}</span></div>
            @if($retur->jenis !== 'supplier')
            <div class="list-row"><span class="muted">Kondisi barang</span><span>@if($retur->channel === 'online' && $retur->status === 'diajukan')Diverifikasi admin @else{{ $retur->kondisi === 'layak_jual' ? 'Layak dijual kembali' : 'Rusak / tidak layak' }}@endif</span></div>
            @endif
            @if($retur->metode_diminta)
            <div class="list-row"><span class="muted">Refund diminta</span><span>{{ $retur->metode_diminta }}{{ $retur->rekening_tujuan ? ' · ' . $retur->rekening_tujuan : '' }}</span></div>
            @endif
            @if($retur->foto_bukti)
            <div class="list-row" style="flex-direction:column;gap:8px"><span class="muted">Foto bukti</span><a href="{{ \Illuminate\Support\Facades\Storage::url($retur->foto_bukti) }}" target="_blank"><img src="{{ \Illuminate\Support\Facades\Storage::url($retur->foto_bukti) }}" alt="Foto bukti" style="max-width:100%;max-height:260px;border-radius:10px;border:1px solid var(--garis)"></a></div>
            @endif
            <div class="list-row"><span class="muted">Catatan</span><span>{{ $retur->catatan ?: '-' }}</span></div>
            @if($retur->status !== 'diajukan')
            <div class="list-row"><span class="muted">Diproses oleh</span><span>{{ $retur->pemroses?->nama }} · {{ $retur->tanggal_proses?->locale('id')->translatedFormat('d M Y, H:i') }}</span></div>
            @endif
            @if($retur->status === 'selesai')
            <div class="list-row"><span class="muted">{{ $retur->jenis === 'supplier' ? 'Penanganan' : 'Metode refund' }}</span><span>{{ $retur->metode_refund }}</span></div>
            <div class="list-row"><span class="muted">Stok</span><span>{{ $retur->jenis === 'supplier' ? 'Sudah dikurangi dari stok toko' : ($retur->stok_kembali ? 'Sudah kembali ke stok' : 'Tidak ditambahkan (barang rusak)') }}</span></div>
            @elseif($retur->status === 'ditolak')
            <div class="list-row"><span class="muted">Alasan penolakan</span><span>{{ $retur->catatan_admin }}</span></div>
            @endif
        </div>
    </div>

    <div>
        @if($retur->status === 'diajukan' && auth()->user()->isAdmin())
        <div class="card" style="margin-bottom:14px">
            <h3>{{ $retur->jenis === 'supplier' ? 'Setujui & Catat Penanganan' : 'Setujui & Catat Refund' }}</h3>
            <form method="POST" action="{{ route('retur.setujui', $retur) }}">@csrf
                @if($retur->jenis === 'supplier')
                <label style="margin-top:0">Penanganan dari Supplier</label>
                <select name="metode_refund">@foreach(\App\Http\Controllers\ReturController::METODE_SUPPLIER as $m)<option>{{ $m }}</option>@endforeach</select>
                <p class="muted" style="font-size:13px">Stok barang di toko akan berkurang otomatis karena barang dikembalikan ke supplier.</p>
                @else
                <label style="margin-top:0">Metode Pengembalian Dana</label>
                <select name="metode_refund">@foreach(\App\Http\Controllers\ReturController::METODE as $m)<option @selected($retur->metode_diminta === $m)>{{ $m }}</option>@endforeach</select>
                <label>Kondisi Barang (hasil verifikasi)</label>
                <select name="kondisi">
                    <option value="layak_jual" @selected($retur->kondisi === 'layak_jual')>Layak dijual kembali (stok bertambah)</option>
                    <option value="rusak" @selected($retur->kondisi === 'rusak')>Rusak / tidak layak (stok tidak bertambah)</option>
                </select>
                <p class="muted" style="font-size:13px">Stok bertambah otomatis jika barang layak dijual kembali.</p>
                @endif
                <button class="btn" style="width:100%" onclick="return confirm('Setujui retur dan catat refund?')">Setujui Retur</button>
            </form>
        </div>
        <div class="card" style="margin-bottom:14px">
            <h3>Tolak Pengajuan</h3>
            <form method="POST" action="{{ route('retur.tolak', $retur) }}">@csrf
                <input type="text" name="catatan_admin" required maxlength="300" placeholder="Alasan penolakan">
                <button class="btn out" style="width:100%;margin-top:10px">Tolak Retur</button>
            </form>
        </div>
        @elseif($retur->status === 'diajukan')
        <div class="card" style="margin-bottom:14px"><p class="muted" style="margin:0">Menunggu persetujuan <b>Admin</b>. Anda akan melihat status terbaru di halaman ini.</p></div>
        @endif
        <div class="card" style="margin-bottom:14px;text-align:center">
    <h3 style="text-align:left">Kode QR Retur</h3>
    <div id="qr" style="display:inline-block;padding:10px;background:#fff;border-radius:12px;border:1px solid var(--garis)"></div>
    <p class="muted" style="font-size:13px">Scan untuk cek status {{ $retur->no_retur }}</p>
    <a href="{{ route('retur.cetak', $retur) }}" target="_blank" class="btn" style="display:block">Cetak Bukti Retur</a>
    <a href="{{ route('cek', $retur->no_retur) }}" target="_blank" class="btn out" style="display:block;margin-top:8px;color:var(--ungu);border-color:var(--ungu)">Buka Halaman Cek Status</a>
</div>
        <a href="{{ route('retur.index') }}" class="btn out" style="display:block;text-align:center;color:var(--ungu);border-color:var(--ungu)">← Kembali ke Data Retur</a>
    </div>
</div>
@endsection
@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>new QRCode(document.getElementById('qr'), {text: @json(route('cek', $retur->no_retur)), width: 150, height: 150});</script>
@endpush