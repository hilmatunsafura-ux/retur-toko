@php
    $r = $retur ?? null;
    $baris = old('items')
        ? array_values(old('items'))
        : ($r ? $r->detail->map(fn ($d) => ['barang_id' => $d->barang_id, 'jumlah' => $d->jumlah])->all() : [['barang_id' => null, 'jumlah' => 1]]);
    $alasanList = ['Barang rusak / cacat', 'Kemasan rusak / penyok', 'Barang kedaluwarsa', 'Salah beli / berubah pikiran', 'Tidak sesuai pesanan'];
    $alasanNow = old('alasan', $r->alasan ?? '');
    $kondisiNow = old('kondisi', $r->kondisi ?? 'layak_jual');
@endphp
<form method="POST" action="{{ $action }}">
    @csrf
    @if($method !== 'POST') @method($method) @endif
    <div class="card" style="margin-bottom:16px">
        <h3>Data Pelanggan (orang yang mengembalikan barang)</h3>
        <div class="row2">
            <div><label style="margin-top:0">Nama Pelanggan</label><input type="text" name="nama_pelanggan" value="{{ old('nama_pelanggan', $r->nama_pelanggan ?? '') }}" required></div>
            <div><label style="margin-top:0">No. HP (opsional)</label><input type="text" name="no_hp" value="{{ old('no_hp', $r->no_hp ?? '') }}" placeholder="08xxxxxxxxxx"></div>
        </div>
        <label>No. Nota Pembelian (opsional)</label><input type="text" name="no_nota" value="{{ old('no_nota', $r->no_nota ?? '') }}" placeholder="Contoh: NT-0101">
    </div>

    <div class="card" style="margin-bottom:16px">
        <h3>Barang yang Dikembalikan</h3>
        <table>
            <thead><tr><th>Barang</th><th style="width:120px">Jumlah</th><th class="r">Subtotal</th><th class="c" style="width:90px">Aksi</th></tr></thead>
            <tbody id="rows"></tbody>
        </table>
        <div class="total-row"><button type="button" class="btn out" style="color:var(--ungu);border-color:var(--ungu)" onclick="tambah()">+ Tambah Barang</button><span>Total Refund: <strong class="big" id="total">Rp 0</strong></span></div>
    </div>

    <div class="card">
        <h3>Alasan & Kondisi Barang</h3>
        <div class="row2">
            <div><label style="margin-top:0">Alasan Retur</label>
                <select name="alasan">@foreach($alasanList as $o)<option @selected($alasanNow === $o)>{{ $o }}</option>@endforeach</select></div>
            <div><label style="margin-top:0">Kondisi Barang</label>
                <select name="kondisi"><option value="layak_jual" @selected($kondisiNow === 'layak_jual')>Layak dijual kembali (stok bertambah)</option><option value="rusak" @selected($kondisiNow === 'rusak')>Rusak / tidak layak (stok tidak bertambah)</option></select></div>
        </div>
        <label>Catatan (opsional)</label><input type="text" name="catatan" maxlength="500" value="{{ old('catatan', $r->catatan ?? '') }}" placeholder="Keterangan tambahan">
        <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:18px">
            <a href="{{ $r ? route('retur.show', $r) : route('retur.index') }}" class="btn out" style="color:var(--ungu);border-color:var(--ungu)">Batal</a>
            <button class="btn">{{ $r ? 'Simpan Perubahan' : 'Kirim Pengajuan Retur' }}</button>
        </div>
    </div>
</form>

@push('scripts')
<script>
const barang = @json($barang);
const awal = @json($baris);
const rows = document.getElementById('rows');
const rp = n => 'Rp ' + Number(n).toLocaleString('id-ID');
const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
let idx = 0;
function tambah(id, jml) {
    const i = idx++;
    const tr = document.createElement('tr');
    tr.innerHTML = `<td><select name="items[${i}][barang_id]" onchange="hitung()">${barang.map(b => `<option value="${b.id}" data-h="${b.harga_jual}" ${b.id == id ? 'selected' : ''}>${esc(b.kode_barang)} - ${esc(b.nama_barang)} (${rp(b.harga_jual)})</option>`).join('')}</select></td>
        <td><input type="number" name="items[${i}][jumlah]" min="1" value="${jml || 1}" oninput="hitung()"></td>
        <td class="r sub">Rp 0</td>
        <td class="c"><button type="button" class="btn sm d" onclick="this.closest('tr').remove();hitung()">Hapus</button></td>`;
    rows.appendChild(tr);
    hitung();
}
function hitung() {
    let t = 0;
    rows.querySelectorAll('tr').forEach(tr => {
        const s = (+tr.querySelector('option:checked').dataset.h) * (+tr.querySelector('input').value || 0);
        tr.querySelector('.sub').textContent = rp(s); t += s;
    });
    document.getElementById('total').textContent = rp(t);
}
awal.forEach(b => tambah(b.barang_id, b.jumlah));
</script>
@endpush