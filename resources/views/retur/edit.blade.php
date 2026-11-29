@extends('layouts.app')
@section('title', 'Edit ' . $retur->no_retur)
@section('subtitle', 'Retur hanya dapat diubah selama masih menunggu persetujuan')

@section('content')
<form method="POST" action="{{ route('retur.update', $retur) }}">
    @csrf
    @method('PUT')

    @if($retur->jenis === 'supplier')
    <div class="card" style="margin-bottom:14px">
        <h3>Supplier & Barang yang Dikembalikan</h3>
        <label style="margin-top:0">Nama Supplier</label>
        <input name="supplier" value="{{ old('supplier', $retur->supplier) }}" required>
        <div style="overflow-x:auto;margin-top:12px">
        <table>
            <thead><tr><th>Barang</th><th style="width:110px">Jumlah</th><th class="r">Nilai</th><th class="c" style="width:80px"></th></tr></thead>
            <tbody id="rows"></tbody>
        </table>
        </div>
        <div class="total-row"><button type="button" class="btn out" style="color:var(--ungu);border-color:var(--ungu)" onclick="tambah()">+ Tambah Barang</button><span>Total Nilai: <strong class="big" id="total">Rp 0</strong></span></div>
    </div>
    @elseif($nota)
    <div class="card" style="margin-bottom:14px">
        <h3>Barang pada Nota {{ $nota->no_nota }}</h3>
        <p class="muted" style="margin-top:0">Ubah jumlah barang yang diretur. Isi 0 untuk mengeluarkan barang dari retur ini.</p>
        <div style="overflow-x:auto">
        <table>
            <thead><tr><th>Barang</th><th class="c">Dibeli</th><th class="c">Diretur retur lain</th><th class="c">Sisa</th><th class="r">Harga beli</th><th style="width:120px">Jumlah retur</th><th class="r">Subtotal</th></tr></thead>
            <tbody>
            @foreach($items as $it)
                <tr>
                    <td>{{ $it->barang->nama_barang }}<br><small class="muted">{{ $it->barang->kode_barang }}</small></td>
                    <td class="c">{{ $it->jumlah }}</td>
                    <td class="c">{{ $it->diretur }}</td>
                    <td class="c"><strong>{{ $it->sisa }}</strong></td>
                    <td class="r">Rp {{ number_format($it->harga, 0, ',', '.') }}</td>
                    <td><input type="number" class="qty-in" name="jumlah[{{ $it->barang_id }}]" min="0" max="{{ $it->sisa }}" value="{{ old('jumlah.' . $it->barang_id, $jumlahLama[$it->barang_id] ?? 0) }}" data-h="{{ $it->harga }}" {{ $it->sisa < 1 ? 'disabled' : '' }} oninput="hitung()"></td>
                    <td class="r sub">Rp 0</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
        <div class="total-row"><span class="muted">Refund dihitung dari harga saat pembelian pada nota.</span><span>Total Refund: <strong class="big" id="total">Rp 0</strong></span></div>
    </div>
    @else
    <div class="card" style="margin-bottom:14px">
        <h3>Barang pada Retur</h3>
        <p class="muted" style="margin-top:0">Retur ini dibuat tanpa nota, jadi barang dan jumlahnya tidak dapat diubah. Jika ada yang salah, hapus lalu buat ulang dari nota.</p>
        <table>
            <thead><tr><th>Barang</th><th class="c">Jml</th><th class="r">Subtotal</th></tr></thead>
            <tbody>@foreach($retur->detail as $d)
                <tr><td>{{ $d->barang->nama_barang }}</td><td class="c">{{ $d->jumlah }}</td><td class="r">Rp {{ number_format($d->subtotal, 0, ',', '.') }}</td></tr>
            @endforeach</tbody>
        </table>
    </div>
    @endif

    <div class="card">
        <h3>Alasan{{ $retur->jenis === 'supplier' ? '' : ' & Kondisi Barang' }}</h3>
        @php $alasanNow = old('alasan', $retur->alasan); $kondisiNow = old('kondisi', $retur->kondisi); @endphp
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px">
            <div><label style="margin-top:0">Alasan Retur</label>
                <select name="alasan">@foreach(\App\Http\Controllers\ReturController::ALASAN as $o)<option @selected($alasanNow === $o)>{{ $o }}</option>@endforeach</select></div>
            @if($retur->jenis !== 'supplier')
            <div><label style="margin-top:0">Kondisi Barang</label>
                <select name="kondisi">
                    <option value="layak_jual" @selected($kondisiNow === 'layak_jual')>Layak dijual kembali (stok bertambah)</option>
                    <option value="rusak" @selected($kondisiNow === 'rusak')>Rusak / tidak layak (stok tidak bertambah)</option>
                </select></div>
            @endif
        </div>
        <label>Catatan (opsional)</label><input type="text" name="catatan" maxlength="500" value="{{ old('catatan', $retur->catatan) }}" placeholder="Keterangan tambahan">
        <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:16px">
            <a href="{{ route('retur.show', $retur) }}" class="btn out" style="color:var(--ungu);border-color:var(--ungu)">Batal</a>
            <button class="btn">Simpan Perubahan</button>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
const rp = n => 'Rp ' + Number(n).toLocaleString('id-ID');
@if($retur->jenis === 'supplier')
const barang = @json($barang);
const awal = @json(old('items') ? array_values(old('items')) : $retur->detail->map(fn ($d) => ['barang_id' => $d->barang_id, 'jumlah' => $d->jumlah])->values()->all());
const rows = document.getElementById('rows');
const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
let idx = 0;
function tambah(id, jml) {
    const i = idx++;
    const tr = document.createElement('tr');
    tr.innerHTML = `<td><select name="items[${i}][barang_id]" onchange="hitung()">${barang.map(b => `<option value="${b.id}" data-h="${b.harga_jual}" ${b.id == id ? 'selected' : ''}>${esc(b.kode_barang)} - ${esc(b.nama_barang)} (stok ${b.stok})</option>`).join('')}</select></td>
        <td><input type="number" name="items[${i}][jumlah]" min="1" max="999" value="${jml || 1}" oninput="hitung()"></td>
        <td class="r sub">Rp 0</td>
        <td class="c"><button type="button" class="btn sm d" onclick="this.closest('tr').remove();hitung()">Hapus</button></td>`;
    rows.appendChild(tr);
    hitung();
}
function hitung() {
    let t = 0;
    rows.querySelectorAll('tr').forEach(tr => {
        const s = (+tr.querySelector('option:checked').dataset.h) * (+tr.querySelector('input').value || 0);
        tr.querySelector('.sub').textContent = rp(s);
        t += s;
    });
    document.getElementById('total').textContent = rp(t);
}
awal.forEach(b => tambah(b.barang_id, b.jumlah));
@else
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
@endif
</script>
@endpush
