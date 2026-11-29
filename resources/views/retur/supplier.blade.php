@extends('layouts.app')
@section('title', 'Retur ke Supplier')
@section('subtitle', 'Catat barang dari rak yang dikembalikan ke supplier (rusak, kedaluwarsa, atau salah kirim)')

@section('content')
<form method="POST" action="{{ route('retur.supplier.store') }}">
    @csrf
    <div class="card" style="margin-bottom:14px">
        <h3>Supplier & Alasan</h3>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px">
            <div><label style="margin-top:0">Nama Supplier</label><input name="supplier" value="{{ old('supplier') }}" placeholder="Contoh: PT Sumber Pangan" required></div>
            <div><label style="margin-top:0">Alasan Retur</label>
                <select name="alasan">@foreach(\App\Http\Controllers\ReturController::ALASAN as $o)<option @selected(old('alasan') === $o)>{{ $o }}</option>@endforeach</select></div>
        </div>
        <label>Catatan (opsional)</label><input name="catatan" maxlength="500" value="{{ old('catatan') }}" placeholder="Contoh: kemasan penyok saat barang datang">
    </div>

    <div class="card">
        <h3>Barang yang Dikembalikan</h3>
        <div style="overflow-x:auto">
        <table>
            <thead><tr><th>Barang</th><th style="width:110px">Jumlah</th><th class="r">Nilai</th><th class="c" style="width:80px"></th></tr></thead>
            <tbody id="rows"></tbody>
        </table>
        </div>
        <div class="total-row"><button type="button" class="btn out" style="color:var(--ungu);border-color:var(--ungu)" onclick="tambah()">+ Tambah Barang</button><span>Total Nilai: <strong class="big" id="total">Rp 0</strong></span></div>
        <p class="muted" style="font-size:13px">Setelah disetujui admin, stok barang di toko berkurang sesuai jumlah yang dikembalikan.</p>
        <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:10px">
            <a href="{{ route('retur.index') }}" class="btn out" style="color:var(--ungu);border-color:var(--ungu)">Batal</a>
            <button class="btn">Kirim Pengajuan</button>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
const barang = @json($barang);
const awal = @json(old('items') ? array_values(old('items')) : [['barang_id' => null, 'jumlah' => 1]]);
const rows = document.getElementById('rows');
const rp = n => 'Rp ' + Number(n).toLocaleString('id-ID');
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
</script>
@endpush
