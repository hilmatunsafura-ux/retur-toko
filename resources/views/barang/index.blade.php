@extends('layouts.app')
@section('title', 'Rak Barang')
@section('subtitle', 'Stok barang di rak toko. Barang yang diretur dan sudah disetujui akan menambah stok kembali.')

@section('content')
@php
    // Jumlah barang yang pernah diretur (retur yang ditolak tidak dihitung)
    $diretur = \App\Models\DetailRetur::whereHas('retur', fn ($q) => $q->where('status', '!=', 'ditolak'))
        ->selectRaw('barang_id, SUM(jumlah) as t')->groupBy('barang_id')->pluck('t', 'barang_id');
    $menipis = \App\Models\Barang::menipis()->count();
    // Warna latar mengikuti kategori
    $tema = function ($k) {
        $k = strtolower($k);
        if (str_contains($k, 'minum')) return ['#dbeafe', '#bfdbfe'];
        if (str_contains($k, 'makan') || str_contains($k, 'mi')) return ['#fef3c7', '#fde68a'];
        if (str_contains($k, 'sembako')) return ['#ecfccb', '#d9f99d'];
        if (str_contains($k, 'rumah') || str_contains($k, 'bersih')) return ['#ede9fe', '#ddd6fe'];
        return ['#f1f5f9', '#e2e8f0'];
    };
    // Gambar mengikuti nama barang: ilustrasi dibuat langsung (tanpa file gambar), label diambil dari nama barang
    $kemasan = [
        'karung' => '<path d="M34 28h52l5 10v62a6 6 0 0 1-6 6H35a6 6 0 0 1-6-6V38z" fill="{C}" stroke="#94a3b8" stroke-width="2"/><path d="M34 28c8-7 44-7 52 0" fill="none" stroke="#94a3b8" stroke-width="2"/><rect x="37" y="56" width="46" height="28" rx="4" fill="#fff"/><text x="60" y="75" text-anchor="middle" font-size="11" font-weight="700" fill="#0f172a" font-family="Arial">{L}</text>',
        'botol' => '<rect x="50" y="12" width="20" height="14" rx="3" fill="#475569"/><path d="M46 28h28v10c0 6 8 8 8 20v42a8 8 0 0 1-8 8H46a8 8 0 0 1-8-8V58c0-12 8-14 8-20z" fill="{C}" stroke="#94a3b8" stroke-width="2"/><rect x="42" y="64" width="36" height="28" rx="4" fill="#fff"/><text x="60" y="82" text-anchor="middle" font-size="10" font-weight="700" fill="#0f172a" font-family="Arial">{L}</text>',
        'telur' => '<path d="M14 72h92l-10 28H24z" fill="#d6b88a" stroke="#a8875a" stroke-width="2"/><ellipse cx="36" cy="62" rx="15" ry="19" fill="#f5deb3" stroke="#c9a96b" stroke-width="2"/><ellipse cx="60" cy="58" rx="15" ry="19" fill="#f8e6c2" stroke="#c9a96b" stroke-width="2"/><ellipse cx="84" cy="62" rx="15" ry="19" fill="#f5deb3" stroke="#c9a96b" stroke-width="2"/>',
        'mie' => '<path d="M26 26l7-6 7 6 7-6 7 6 7-6 7 6 7-6 7 6 7-6 7 6v8H26z" fill="#b91c1c"/><rect x="26" y="30" width="68" height="76" rx="6" fill="#dc2626"/><rect x="33" y="46" width="54" height="40" rx="10" fill="#fde68a"/><path d="M42 58c6-6 10 6 16 0s10 6 16 0M42 70c6-6 10 6 16 0s10 6 16 0" fill="none" stroke="#b45309" stroke-width="3" stroke-linecap="round"/><text x="60" y="99" text-anchor="middle" font-size="10" font-weight="700" fill="#fff" font-family="Arial">{L}</text>',
        'air' => '<rect x="50" y="10" width="20" height="12" rx="3" fill="#1d4ed8"/><path d="M46 24h28v8c0 6 8 8 8 18v54a8 8 0 0 1-8 8H46a8 8 0 0 1-8-8V50c0-10 8-12 8-18z" fill="#bfdbfe" stroke="#60a5fa" stroke-width="2"/><rect x="38" y="62" width="44" height="26" fill="#2563eb"/><text x="60" y="79" text-anchor="middle" font-size="10" font-weight="700" fill="#fff" font-family="Arial">{L}</text>',
        'teh' => '<rect x="50" y="10" width="20" height="12" rx="3" fill="#dc2626"/><path d="M46 24h28v8c0 6 8 8 8 18v54a8 8 0 0 1-8 8H46a8 8 0 0 1-8-8V50c0-10 8-12 8-18z" fill="#92400e" stroke="#78350f" stroke-width="2"/><rect x="38" y="62" width="44" height="26" fill="#fef3c7"/><text x="60" y="79" text-anchor="middle" font-size="10" font-weight="700" fill="#7c2d12" font-family="Arial">{L}</text>',
        'susu' => '<path d="M34 42l26-18 26 18v66H34z" fill="#fff" stroke="#94a3b8" stroke-width="2"/><path d="M34 42h52" stroke="#94a3b8" stroke-width="2"/><rect x="34" y="62" width="52" height="30" fill="#3b82f6"/><text x="60" y="82" text-anchor="middle" font-size="11" font-weight="700" fill="#fff" font-family="Arial">{L}</text>',
        'kaleng' => '<rect x="30" y="32" width="60" height="70" fill="#e2e8f0" stroke="#94a3b8" stroke-width="2"/><ellipse cx="60" cy="102" rx="30" ry="9" fill="#e2e8f0" stroke="#94a3b8" stroke-width="2"/><ellipse cx="60" cy="32" rx="30" ry="9" fill="#cbd5e1" stroke="#94a3b8" stroke-width="2"/><rect x="30" y="52" width="60" height="32" fill="#ef4444"/><text x="60" y="73" text-anchor="middle" font-size="11" font-weight="700" fill="#fff" font-family="Arial">{L}</text>',
        'sabun' => '<rect x="22" y="48" width="76" height="44" rx="16" fill="#f9a8d4" stroke="#ec4899" stroke-width="2"/><text x="60" y="76" text-anchor="middle" font-size="11" font-weight="700" fill="#831843" font-family="Arial">{L}</text><circle cx="40" cy="36" r="7" fill="#fff" stroke="#f9a8d4"/><circle cx="58" cy="26" r="5" fill="#fff" stroke="#f9a8d4"/><circle cx="76" cy="38" r="8" fill="#fff" stroke="#f9a8d4"/>',
        'deterjen' => '<rect x="30" y="26" width="60" height="80" rx="6" fill="#2563eb"/><rect x="36" y="52" width="48" height="30" rx="4" fill="#fff"/><text x="60" y="72" text-anchor="middle" font-size="10" font-weight="700" fill="#1e3a8a" font-family="Arial">{L}</text><circle cx="44" cy="40" r="6" fill="#bfdbfe"/><circle cx="64" cy="36" r="4" fill="#bfdbfe"/><circle cx="76" cy="44" r="5" fill="#bfdbfe"/>',
        'lampu' => '<circle cx="60" cy="52" r="28" fill="#fef08a" stroke="#eab308" stroke-width="2"/><rect x="48" y="80" width="24" height="22" rx="4" fill="#94a3b8"/><path d="M50 88h20M50 95h20" stroke="#64748b" stroke-width="2"/>',
        'kotak' => '<path d="M24 46l36-18 36 18v52l-36 18-36-18z" fill="#d6b88a" stroke="#a8875a" stroke-width="2"/><path d="M24 46l36 18 36-18M60 64v52" fill="none" stroke="#a8875a" stroke-width="2"/>',
    ];
    $gambar = function ($nama, $kat) use ($kemasan) {
        $n = strtolower($nama);
        $kunci = null; $warna = '#ffffff';
        $aturan = [
            ['air mineral', 'air'], ['aqua', 'air'], ['telur', 'telur'], ['teh', 'teh'], ['susu', 'susu'], ['sarden', 'kaleng'], ['kaleng', 'kaleng'],
            ['beras', 'karung', '#f1ead7'], ['gula', 'karung', '#ffffff'], ['tepung', 'karung', '#f8fafc'], ['garam', 'karung', '#e0f2fe'],
            ['minyak', 'botol', '#fbbf24'], ['kecap', 'botol', '#4b3425'], ['sambal', 'botol', '#ef4444'], ['saus', 'botol', '#ef4444'],
            ['sabun', 'sabun'], ['deterjen', 'deterjen'], ['rinso', 'deterjen'], ['lampu', 'lampu'], ['indomie', 'mie'],
        ];
        foreach ($aturan as $r) {
            if (str_contains($n, $r[0])) { $kunci = $r[1]; $warna = $r[2] ?? $warna; break; }
        }
        if (! $kunci && preg_match('/\bmie?\b/', $n)) $kunci = 'mie';
        if (! $kunci) {
            $k = strtolower($kat);
            $kunci = str_contains($k, 'minum') ? 'air' : (str_contains($k, 'makan') ? 'mie' : 'kotak');
        }
        $kata = preg_split('/\s+/', trim($nama))[0] ?? '';
        $label = e(mb_strtoupper(mb_substr($kata, 0, 7)));
        $isi = str_replace(['{C}', '{L}'], [$warna, $label], $kemasan[$kunci]);
        return '<svg viewBox="0 0 120 120" width="104" height="104" role="img" aria-label="' . e($nama) . '">' . $isi . '</svg>';
    };
@endphp
<style>
.rk-top{display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-bottom:14px}
.rk-top input{flex:1;min-width:220px}
.rk-chips{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px}
.rk-chip{padding:7px 16px;border-radius:20px;border:1.5px solid var(--garis,#e2e8f0);background:#fff;color:#475569;text-decoration:none;font-weight:600;font-size:14px}
.rk-chip.on{background:#0f172a;border-color:#0f172a;color:#fff}
.rk-info{display:flex;gap:22px;flex-wrap:wrap;color:#64748b;font-size:14px;margin-bottom:16px}
.rk-info b{color:#0f172a;font-size:18px;margin-left:4px}
.rk-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(235px,1fr));gap:18px}
.rk-card{background:#fff;border-radius:20px;padding:12px;box-shadow:0 2px 14px rgba(15,23,42,.08);display:flex;flex-direction:column}
.rk-img{height:120px;border-radius:14px;display:grid;place-items:center;font-size:54px;position:relative}
.rk-tag{position:absolute;top:8px;right:8px;background:#fff;border-radius:20px;padding:2px 10px;font-size:12px;font-weight:700}
.rk-tag.low{color:#b91c1c}.rk-tag.ok{color:#15803d}
.rk-card h3{font-family:Georgia,'Times New Roman',serif;font-size:19px;margin:12px 4px 2px;line-height:1.25}
.rk-card .sub{color:#64748b;font-size:13px;margin:0 4px}
.rk-harga{margin:8px 4px 0;font-weight:700}
.rk-bar{height:7px;background:#e2e8f0;border-radius:6px;margin:10px 4px 4px;overflow:hidden}
.rk-bar i{display:block;height:100%;background:#14b8a6}.rk-bar i.low{background:#ef4444}
.rk-row{display:flex;justify-content:space-between;margin:0 4px;font-size:13px;color:#475569}
.rk-act{display:flex;gap:6px;margin:12px 4px 2px}
.rk-act form{margin:0}
</style>

<form class="rk-top" method="GET">
    <input name="q" value="{{ request('q') }}" placeholder="Cari nama atau kode barang…">
    @if(request('kategori'))<input type="hidden" name="kategori" value="{{ request('kategori') }}">@endif
    <button class="btn">Cari</button>
    <button type="button" class="btn" onclick="formBarang()">+ Tambah Barang</button>
</form>

<div class="rk-chips">
    <a class="rk-chip {{ request('kategori') ? '' : 'on' }}" href="{{ route('barang.index', ['q' => request('q')]) }}">Semua</a>
    @foreach($kategori as $k)
        <a class="rk-chip {{ request('kategori') === $k ? 'on' : '' }}" href="{{ route('barang.index', ['kategori' => $k, 'q' => request('q')]) }}">{{ $k }}</a>
    @endforeach
</div>

<div class="rk-info"><span>Total barang<b>{{ $total }}</b></span><span>Stok menipis (≤ {{ \App\Models\Barang::BATAS_MENIPIS }})<b>{{ $menipis }}</b></span></div>

<div class="rk-grid">
@forelse($barang as $b)
    @php [$c1, $c2] = $tema($b->kategori); $ikon = $gambar($b->nama_barang, $b->kategori); $rendah = $b->isMenipis(); @endphp
    <div class="rk-card">
        <div class="rk-img" style="background:linear-gradient(135deg,{{ $c1 }},{{ $c2 }})">
            <span>{!! $ikon !!}</span>
            <span class="rk-tag {{ $rendah ? 'low' : 'ok' }}">{{ $b->stok < 1 ? 'Habis' : ($rendah ? 'Stok menipis' : 'Tersedia') }}</span>
        </div>
        <h3>{{ $b->nama_barang }}</h3>
        <p class="sub">{{ $b->kode_barang }} · {{ $b->kategori }}</p>
        <div class="rk-harga">Rp {{ number_format($b->harga_jual, 0, ',', '.') }}</div>
        <div class="rk-bar"><i class="{{ $rendah ? 'low' : '' }}" style="width:{{ min(100, round($b->stok / 60 * 100)) }}%"></i></div>
        <div class="rk-row"><span>Stok <strong>{{ $b->stok }}</strong></span><span>Pernah diretur <strong>{{ (int) ($diretur[$b->id] ?? 0) }}</strong></span></div>
        <div class="rk-act">
            <button type="button" class="btn sm" onclick='formBarang(@json($b))'>Ubah</button>
            <form method="POST" action="{{ route('barang.destroy', $b) }}" onsubmit="return confirm('Hapus barang {{ e($b->nama_barang) }}?')">
                @csrf @method('DELETE')
                <button class="btn sm d">Hapus</button>
            </form>
        </div>
    </div>
@empty
    <div class="card muted" style="grid-column:1/-1;text-align:center">Barang tidak ditemukan. Coba kata kunci lain atau tambah barang baru.</div>
@endforelse
</div>

<div class="foot" style="margin-top:18px">
    <span>Menampilkan {{ $barang->firstItem() ?? 0 }}-{{ $barang->lastItem() ?? 0 }} dari {{ $barang->total() }} barang</span>
    {{ $barang->links('pagination.simple') }}
</div>

<dialog id="dlg">
    <form method="POST" id="frm">
        @csrf <span id="spoof"></span>
        <h3 id="judul" style="margin-top:0">Tambah Barang</h3>
        <label>Kode Barang</label><input name="kode_barang" id="f_kode" required>
        <label>Nama Barang</label><input name="nama_barang" id="f_nama" required>
        <label>Kategori</label><input name="kategori" id="f_kat" list="kat" required>
        <datalist id="kat">@foreach($kategori as $k)<option value="{{ $k }}">@endforeach</datalist>
        <label>Harga Jual (Rp)</label><input name="harga_jual" id="f_harga" type="number" min="0" required>
        <label>Stok</label><input name="stok" id="f_stok" type="number" min="0" required>
        <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:18px">
            <button type="button" class="btn out" onclick="dlg.close()">Batal</button>
            <button class="btn">Simpan</button>
        </div>
    </form>
</dialog>
@endsection

@push('scripts')
<script>
const dlg = document.getElementById('dlg');
function formBarang(b = null) {
    const f = document.getElementById('frm');
    document.getElementById('judul').textContent = b ? 'Ubah Barang' : 'Tambah Barang';
    f.action = b ? @json(url('/barang')) + '/' + b.id : @json(route('barang.store'));
    document.getElementById('spoof').innerHTML = b ? '<input type="hidden" name="_method" value="PUT">' : '';
    f_kode.value = b?.kode_barang ?? ''; f_nama.value = b?.nama_barang ?? ''; f_kat.value = b?.kategori ?? '';
    f_harga.value = b?.harga_jual ?? ''; f_stok.value = b?.stok ?? 0;
    dlg.showModal();
}
</script>
@endpush