@extends('layouts.app')
@section('title', 'Data Nota')
@section('subtitle', 'Nota pembelian menjadi dasar setiap pengajuan retur')

@section('content')
<style>
.acts{display:flex;gap:6px;justify-content:center;flex-wrap:wrap}
.toolbar label{margin:0}
</style>
<div class="card">
    <form class="toolbar" method="GET">
        <input type="text" name="q" value="{{ $q }}" placeholder="Cari no. nota / pelanggan / no. HP…">
        <button class="btn">Cari</button>
        <button type="button" class="btn" style="margin-left:auto" onclick="document.getElementById('dlg').showModal()">+ Catat Nota</button>
    </form>

    <div style="overflow-x:auto">
    <table>
        <thead><tr><th>No. Nota</th><th>Tanggal</th><th>Pelanggan</th><th>Barang</th><th class="r">Total</th><th class="c">Masa Retur</th><th class="c">Aksi</th></tr></thead>
        <tbody>
        @forelse($nota as $n)
            @php $bisa = $n->masihBisaRetur(); @endphp
            <tr>
                <td style="color:var(--ungu);font-weight:700">{{ $n->no_nota }}</td>
                <td>{{ $n->tanggal->locale('id')->translatedFormat('d M Y, H:i') }}</td>
                <td><strong>{{ $n->nama_pelanggan }}</strong><br><small class="muted">{{ $n->no_hp ?: 'No. HP belum dicatat' }}</small></td>
                <td><small>{{ $n->detail->map(fn ($d) => $d->barang->nama_barang . ' x' . $d->jumlah)->implode(', ') }}</small></td>
                <td class="r"><strong>Rp {{ number_format($n->total, 0, ',', '.') }}</strong></td>
                <td class="c"><span class="st {{ $bisa ? 'selesai' : 'ditolak' }}">{{ $bisa ? 'Bisa diretur' : 'Lewat masa retur' }}</span><br><small class="muted">{{ $n->retur_count }} retur tercatat</small></td>
                <td class="c"><div class="acts">@if($bisa)<a class="btn sm" href="{{ route('retur.create', ['nota' => $n->no_nota]) }}">Retur</a>@endif</div></td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted c">Belum ada nota.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    <div class="foot">
        <span>Menampilkan {{ $nota->firstItem() ?? 0 }}-{{ $nota->lastItem() ?? 0 }} dari {{ $nota->total() }} nota</span>
        {{ $nota->links('pagination.simple') }}
    </div>
</div>

<dialog id="dlg" style="width:min(720px,94vw)">
    <h3 style="margin-top:0">Catat Nota Pembelian</h3>
    <p class="muted" style="margin-top:0;font-size:13px">Pada sistem lengkap, nota berasal dari Sistem Kasir. Di sini nota dicatat manual sebagai dasar pengajuan retur.</p>
    <form method="POST" action="{{ route('nota.store') }}">
        @csrf
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px">
            <div><label style="margin-top:0">Nama Pelanggan</label><input name="nama_pelanggan" value="{{ old('nama_pelanggan') }}" required></div>
            <div><label style="margin-top:0">No. HP (untuk retur online)</label><input name="no_hp" value="{{ old('no_hp') }}" placeholder="08xxxxxxxxxx"></div>
        </div>
        <label>Barang yang Dibeli</label>
        <div style="overflow-x:auto">
        <table>
            <thead><tr><th>Barang</th><th style="width:100px">Jumlah</th><th class="r">Subtotal</th><th class="c" style="width:80px"></th></tr></thead>
            <tbody id="rows"></tbody>
        </table>
        </div>
        <div class="total-row"><button type="button" class="btn out" style="color:var(--ungu);border-color:var(--ungu)" onclick="tambah()">+ Tambah Barang</button><span>Total: <strong class="big" id="total">Rp 0</strong></span></div>
        <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:10px">
            <button type="button" class="btn out" style="color:var(--ungu);border-color:var(--ungu)" onclick="document.getElementById('dlg').close()">Batal</button>
            <button class="btn">Simpan Nota</button>
        </div>
    </form>
</dialog>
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
    tr.innerHTML = `<td><select name="items[${i}][barang_id]" onchange="hitung()">${barang.map(b => `<option value="${b.id}" data-h="${b.harga_jual}" ${b.id == id ? 'selected' : ''}>${esc(b.kode_barang)} - ${esc(b.nama_barang)} (${rp(b.harga_jual)})</option>`).join('')}</select></td>
        <td><input type="number" name="items[${i}][jumlah]" min="1" max="99" value="${jml || 1}" oninput="hitung()"></td>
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
@if($errors->any() && old('items'))
document.getElementById('dlg').showModal();
@endif
</script>
@endpush
