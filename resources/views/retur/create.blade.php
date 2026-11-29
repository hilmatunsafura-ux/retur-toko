@extends('layouts.app')
@section('title', 'Ajukan Retur')
@section('subtitle', 'Retur dibuat dari nota pembelian, supaya jelas barang berasal dari transaksi yang mana')

@section('content')
@php $bisa = $nota ? $nota->masihBisaRetur() : false; @endphp
<div style="display:flex;gap:8px;margin-bottom:16px;flex-wrap:wrap">
    @foreach(['1. Cari Nota', '2. Pilih Barang', '3. Alasan & Kirim'] as $i => $langkah)
        <span style="padding:6px 14px;border-radius:20px;font-size:13px;font-weight:600;{{ ($i === 0 || $bisa) ? 'background:var(--ungu);color:#fff' : 'background:var(--head);color:var(--abu)' }}">{{ $langkah }}</span>
    @endforeach
</div>

<div class="card" style="margin-bottom:14px">
    <h3>Cari Nota Pembelian</h3>
    <form method="GET" action="{{ route('retur.create') }}" class="toolbar" style="margin-bottom:0">
        <input type="text" name="nota" value="{{ $kode }}" placeholder="Masukkan no. nota, contoh: NT-0101" required>
        <button class="btn">Cari Nota</button>
        <a href="{{ route('nota.index') }}" class="btn sm">Lihat Data Nota</a>
    </form>
    @if($kode !== '' && ! $nota)
        <div class="alert err" style="margin:14px 0 0">Nota <b>{{ $kode }}</b> tidak ditemukan. Retur hanya bisa dibuat dari nota pembelian yang tercatat.</div>
    @endif
</div>

@if(! $nota)
<div class="card">
    <h3>Nota yang Masih Bisa Diretur</h3>
    <p class="muted" style="margin-top:0">Pilih salah satu nota di bawah, atau ketik nomornya di kolom pencarian. Nota yang lewat {{ \App\Models\Nota::MASA_RETUR_HARI }} hari tidak ditampilkan.</p>
    <div style="overflow-x:auto">
    <table>
        <thead><tr><th>No. Nota</th><th>Tanggal</th><th>Pelanggan</th><th>Barang</th><th class="c">Aksi</th></tr></thead>
        <tbody>
        @forelse($terbaru as $n)
            <tr>
                <td style="color:var(--ungu);font-weight:700">{{ $n->no_nota }}</td>
                <td>{{ $n->tanggal->locale('id')->translatedFormat('d M Y, H:i') }}</td>
                <td>{{ $n->nama_pelanggan }}</td>
                <td><small>{{ $n->detail->map(fn ($d) => $d->barang->nama_barang . ' x' . $d->jumlah)->implode(', ') }}</small></td>
                <td class="c"><a class="btn sm" href="{{ route('retur.create', ['nota' => $n->no_nota]) }}">Pilih</a></td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted c">Belum ada nota dalam masa retur. Catat nota baru di menu Data Nota.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>
@endif

@if($nota)
    @php $adaSisa = $items->sum('sisa') > 0; @endphp
    <div class="card" style="margin-bottom:14px">
        <div class="total-row" style="margin-top:0">
            <h3 style="margin:0">{{ $nota->no_nota }}</h3>
            <span class="st {{ $bisa ? 'selesai' : 'ditolak' }}">{{ $bisa ? 'Masih dalam masa retur' : 'Masa retur berakhir' }}</span>
        </div>
        <div class="list-row"><span class="muted">Tanggal pembelian</span><span>{{ $nota->tanggal->locale('id')->translatedFormat('d F Y, H:i') }}</span></div>
        <div class="list-row"><span class="muted">Pelanggan</span><span>{{ $nota->nama_pelanggan }}{{ $nota->no_hp ? ' · ' . $nota->no_hp : '' }}</span></div>
        <div class="list-row"><span class="muted">Dilayani oleh</span><span>{{ $nota->kasir ?: '-' }}</span></div>
        <div class="list-row"><span class="muted">Batas pengajuan retur</span><span>{{ $nota->batasRetur()->locale('id')->translatedFormat('d F Y') }} ({{ \App\Models\Nota::MASA_RETUR_HARI }} hari sejak pembelian)</span></div>
    </div>

    @if(! $bisa)
        <div class="alert err">Masa retur untuk nota ini sudah berakhir, jadi pengajuan tidak dapat dibuat.</div>
    @elseif(! $adaSisa)
        <div class="alert err">Semua barang pada nota ini sudah pernah diretur.</div>
    @else
    <form method="POST" action="{{ route('retur.store') }}">
        @csrf
        <input type="hidden" name="no_nota" value="{{ $nota->no_nota }}">
        <div class="card" style="margin-bottom:14px">
            <h3>Pilih Barang yang Dikembalikan</h3>
            <div style="overflow-x:auto">
            <table>
                <thead><tr><th>Barang</th><th class="c">Dibeli</th><th class="c">Sudah diretur</th><th class="c">Sisa</th><th class="r">Harga beli</th><th style="width:120px">Jumlah diretur</th><th class="r">Subtotal</th></tr></thead>
                <tbody>
                @foreach($items as $it)
                    <tr>
                        <td>{{ $it->barang->nama_barang }}<br><small class="muted">{{ $it->barang->kode_barang }}</small></td>
                        <td class="c">{{ $it->jumlah }}</td>
                        <td class="c">{{ $it->diretur }}</td>
                        <td class="c"><strong>{{ $it->sisa }}</strong></td>
                        <td class="r">Rp {{ number_format($it->harga, 0, ',', '.') }}</td>
                        <td><input type="number" class="qty-in" name="jumlah[{{ $it->barang_id }}]" min="0" max="{{ $it->sisa }}" value="{{ old('jumlah.' . $it->barang_id, 0) }}" data-h="{{ $it->harga }}" {{ $it->sisa < 1 ? 'disabled' : '' }} oninput="hitung()"></td>
                        <td class="r sub">Rp 0</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            </div>
            <div class="total-row"><span class="muted">Refund dihitung dari harga saat pembelian pada nota.</span><span>Total Refund: <strong class="big" id="total">Rp 0</strong></span></div>
        </div>

        <div class="card">
            <h3>Alasan & Kondisi Barang</h3>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px">
                <div><label style="margin-top:0">Alasan Retur</label>
                    <select name="alasan">@foreach(\App\Http\Controllers\ReturController::ALASAN as $o)<option @selected(old('alasan') === $o)>{{ $o }}</option>@endforeach</select></div>
                <div><label style="margin-top:0">Kondisi Barang</label>
                    <select name="kondisi">
                        <option value="layak_jual" @selected(old('kondisi') === 'layak_jual')>Layak dijual kembali (stok bertambah)</option>
                        <option value="rusak" @selected(old('kondisi') === 'rusak')>Rusak / tidak layak (stok tidak bertambah)</option>
                    </select></div>
            </div>
            <label>Catatan (opsional)</label><input type="text" name="catatan" maxlength="500" value="{{ old('catatan') }}" placeholder="Keterangan tambahan">
            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:16px">
                <a href="{{ route('retur.index') }}" class="btn out" style="color:var(--ungu);border-color:var(--ungu)">Batal</a>
                <button class="btn">Kirim Pengajuan Retur</button>
            </div>
        </div>
    </form>
    @endif
@endif
@endsection

@push('scripts')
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
@endpush
