<?php
/**
 * RAK DIGITAL SEMBAKO (versi sederhana, satu file)
 * Simpan sebagai: public/rak.php  ->  buka: http://127.0.0.1:8000/rak.php
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

define('LARAVEL_START', microtime(true));
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = __DIR__ . '/index.php';

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';

$app->booted(function () {
    Route::middleware(['web', 'auth'])->match(['get', 'post'], 'rak.php', function (Request $r) {
        rakSiapkan();
        return $r->isMethod('post') ? rakProses($r) : rakTampil($r);
    });
});

$app->handleRequest(Request::capture());

function rakSiapkan(): void
{
    if (Schema::hasTable('tb_batch')) {
        return;
    }
    Schema::create('tb_batch', function (Blueprint $t) {
        $t->id();
        $t->unsignedBigInteger('barang_id');
        $t->string('kode_batch');
        $t->date('tanggal_kedaluwarsa');
        $t->unsignedInteger('stok')->default(0);
        $t->timestamps();
    });
    $hari = [210, 12, 45, -3, 6, 95, 20, -8, 9, 30];
    $stok = [24, 18, 30, 9, 15, 22, 40, 7, 12, 20];
    foreach (DB::table('tb_barang')->orderBy('id')->limit(10)->get() as $i => $b) {
        DB::table('tb_batch')->insert([
            'barang_id' => $b->id,
            'kode_batch' => 'BT' . str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
            'tanggal_kedaluwarsa' => date('Y-m-d', strtotime(($hari[$i] >= 0 ? '+' : '') . $hari[$i] . ' days')),
            'stok' => $stok[$i], 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}

function rakStok(int $barangId, int $selisih): void
{
    $now = (int) DB::table('tb_barang')->where('id', $barangId)->value('stok');
    DB::table('tb_barang')->where('id', $barangId)->update(['stok' => max(0, $now + $selisih)]);
}

function rakProses(Request $r)
{
    $do = $r->input('_do');
    if (in_array($do, ['simpan', 'hapus'], true) && ! auth()->user()->isAdmin()) {
        abort(403, 'Hanya Admin yang dapat menambah atau menghapus batch.');
    }

    if ($do === 'simpan') {
        $d = $r->validate([
            'barang_id' => 'required|integer|exists:tb_barang,id',
            'kode_batch' => 'required|string|max:50',
            'tanggal_kedaluwarsa' => 'required|date',
            'stok' => 'required|integer|min:0',
        ]);
        DB::transaction(function () use ($d) {
            DB::table('tb_batch')->insert($d + ['created_at' => now(), 'updated_at' => now()]);
            rakStok((int) $d['barang_id'], (int) $d['stok']);
        });
        return redirect('/rak.php')->with('sukses', 'Batch baru ditambahkan dan stok barang bertambah.');
    }

    if ($do === 'hapus') {
        DB::table('tb_batch')->where('id', $r->input('id'))->delete();
        return redirect('/rak.php')->with('sukses', 'Batch berhasil dihapus.');
    }

    if ($do === 'aksi') {
        $d = $r->validate(['id' => 'required|integer', 'jenis' => 'required|in:restock,buang', 'jumlah' => 'required|integer|min:1']);
        DB::transaction(function () use ($d) {
            $b = DB::table('tb_batch')->where('id', $d['id'])->first();
            abort_unless($b, 404);
            $jml = (int) $d['jumlah'];
            if ($d['jenis'] === 'buang' && $jml > (int) $b->stok) {
                throw ValidationException::withMessages(['jumlah' => 'Jumlah melebihi stok batch (' . $b->stok . ').']);
            }
            $selisih = $d['jenis'] === 'restock' ? $jml : -$jml;
            DB::table('tb_batch')->where('id', $b->id)->update(['stok' => (int) $b->stok + $selisih, 'updated_at' => now()]);
            rakStok((int) $b->barang_id, $selisih);
        });
        return redirect('/rak.php')->with('sukses', $d['jenis'] === 'restock' ? 'Stok berhasil ditambah.' : 'Barang berhasil dibuang dari rak.');
    }

    abort(400);
}

function rakTampil(Request $r)
{
    $kat = (string) $r->query('kategori');
    $q = trim((string) $r->query('q'));
    $hariIni = strtotime(date('Y-m-d'));

    $semua = DB::table('tb_batch as b')->join('tb_barang as g', 'g.id', '=', 'b.barang_id')
        ->select('b.*', 'g.nama_barang', 'g.kode_barang', 'g.kategori')
        ->orderBy('b.tanggal_kedaluwarsa')->get()
        ->map(function ($b) use ($hariIni) {
            $b->sisa = (int) round((strtotime($b->tanggal_kedaluwarsa) - $hariIni) / 86400);
            $b->st = $b->sisa < 0 ? ['Kedaluwarsa', 'k'] : ($b->sisa <= 7 ? ['Bahaya', 'b'] : ($b->sisa <= 30 ? ['Segera', 's'] : ['Aman', 'a']));
            return $b;
        });

    $batch = $semua->filter(function ($b) use ($kat, $q) {
        $teks = strtolower($b->nama_barang . ' ' . $b->kode_barang . ' ' . $b->kode_batch);
        return ($kat === '' || $b->kategori === $kat) && ($q === '' || str_contains($teks, strtolower($q)));
    })->values();

    return Blade::render(rakTpl(), [
        'batch' => $batch, 'kat' => $kat, 'q' => $q,
        'total' => $semua->count(),
        'kedaluwarsa' => $semua->filter(fn ($b) => $b->sisa < 0)->count(),
        'segera' => $semua->filter(fn ($b) => $b->sisa >= 0 && $b->sisa <= 30)->count(),
        'data' => $batch->mapWithKeys(fn ($b) => [$b->id => ['nama' => $b->nama_barang, 'kode' => $b->kode_batch]]),
        'admin' => auth()->user()->isAdmin(),
        'kategori' => DB::table('tb_barang')->whereNotNull('kategori')->distinct()->orderBy('kategori')->pluck('kategori'),
        'barang' => DB::table('tb_barang')->orderBy('nama_barang')->get(['id', 'kode_barang', 'nama_barang']),
    ]);
}

function rakTpl(): string
{
    return <<<'BLADE'
@extends('layouts.app')
@section('title', 'Rak Digital')
@section('subtitle', 'Pantau tanggal kedaluwarsa sembako per batch')

@section('content')
@php $ikon = ['Makanan' => '🍜', 'Sembako' => '🌾', 'Minuman' => '🥤', 'Kebutuhan Rumah' => '🧼']; @endphp
<style>
.rak{--rk:#a8479f}
.rak .bar{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px}.rak .bar input{flex:1;min-width:220px;border-radius:999px;padding:11px 18px}
.rak .rb{border:1.5px solid #ddd0e8;background:#fff;color:var(--rk);border-radius:999px;padding:10px 20px;font:inherit;font-weight:600;cursor:pointer;text-decoration:none;display:inline-block}
.rak .rb.pri{background:var(--rk);border-color:var(--rk);color:#fff;box-shadow:0 8px 18px rgba(168,71,159,.3)}
.rak .chips{display:flex;gap:8px;flex-wrap:wrap}
.rak .chip{border:1.5px solid #ddd0e8;background:#fff;color:var(--rk);border-radius:999px;padding:7px 18px;font-weight:600;font-size:13.5px;text-decoration:none}
.rak .chip.on{background:var(--rk);border-color:var(--rk);color:#fff}
.rak .sum{display:flex;gap:18px;flex-wrap:wrap;font-size:13px;color:var(--abu);margin:14px 2px 18px}.rak .sum b{color:var(--teks)}
.rak .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(235px,1fr));gap:20px}
.rak .kartu{background:linear-gradient(160deg,#fff,#f6eefb);border:1px solid #efe4f6;border-radius:24px;padding:14px;box-shadow:0 10px 30px rgba(126,47,142,.1);display:flex;flex-direction:column;color:#3b2a45}
.rak .tile{height:130px;border-radius:18px;display:grid;place-items:center;font-size:60px;position:relative}
.rak .t0{background:linear-gradient(135deg,#fde9c8,#f6cf9a)}.rak .t1{background:linear-gradient(135deg,#fff3b8,#f5dc6b)}.rak .t2{background:linear-gradient(135deg,#ffe0d2,#f7b79b)}.rak .t3{background:linear-gradient(135deg,#d6ecff,#a9d2f5)}.rak .t4{background:linear-gradient(135deg,#e5dcf7,#c7b3ec)}
.rak .bdg{position:absolute;top:10px;right:10px;font-weight:700;font-size:11px;padding:4px 11px;border-radius:999px;background:#fff}
.rak .a{color:#2f8f5b}.rak .s{color:#c27a10}.rak .b{color:#c2410c}.rak .k{color:#b4234a}.rak .bdg.k{background:#fde4ec}
.rak h3{font-family:'Cormorant Garamond',Georgia,serif;font-size:24px;line-height:1.1;margin:14px 4px 2px}
.rak .sub{color:#8b7a96;font-size:12.5px;margin:0 4px 8px}
.rak .meta{font-size:12.5px;color:#8b7a96;margin:0 4px 12px;line-height:1.6}.rak .meta b{font-size:13.5px;display:block}
.rak .act{display:flex;gap:6px 16px;margin:auto 4px 4px;align-items:center}
.rak .act button{color:var(--rk);cursor:pointer;background:none;border:0;font:inherit;font-weight:600;font-size:13px;padding:0}.rak .act .d{color:#b4234a}.rak .act form{margin:0}
.rak dialog{border:0;border-radius:24px;padding:26px;width:min(420px,92vw);box-shadow:0 30px 70px rgba(60,20,80,.35);background:var(--kartu);color:var(--teks)}
.rak dialog::backdrop{background:rgba(60,20,80,.4)}.rak dialog h2{margin:0 0 4px;font-family:'Cormorant Garamond',Georgia,serif;font-size:28px}
.rak .foot2{display:flex;justify-content:flex-end;gap:10px;margin-top:20px}
</style>

<div class="rak">
    <form class="bar" method="GET" action="/rak.php">
        <input type="hidden" name="kategori" value="{{ $kat }}">
        <input name="q" value="{{ $q }}" placeholder="Cari produk, kode, batch…">
        <button class="rb">Cari</button>
        @if($admin)<button type="button" class="rb pri" onclick="dB.showModal()">+ Batch baru</button>@endif
    </form>

    <div class="chips">
        <a class="chip {{ $kat === '' ? 'on' : '' }}" href="/rak.php">Semua</a>
        @foreach($kategori as $k)<a class="chip {{ $kat === $k ? 'on' : '' }}" href="/rak.php?kategori={{ urlencode($k) }}">{{ $k }}</a>@endforeach
    </div>

    <div class="sum"><span>Total batch <b>{{ $total }}</b></span><span>Sudah kedaluwarsa <b>{{ $kedaluwarsa }}</b></span><span>Perlu perhatian (30 hari) <b>{{ $segera }}</b></span></div>

    <div class="grid">
    @forelse($batch as $b)
        @php [$lbl, $c] = $b->st; $d = $b->sisa; $t = abs(crc32((string) $b->kategori)) % 5; @endphp
        <article class="kartu">
            <div class="tile t{{ $t }}">{{ $ikon[$b->kategori] ?? '📦' }}<span class="bdg {{ $c }}">{{ $lbl }}</span></div>
            <h3>{{ $b->nama_barang }}</h3>
            <p class="sub">{{ $b->kode_barang }} · {{ $b->kategori ?: 'Tanpa kategori' }}</p>
            <div class="meta">
                <b class="{{ $c }}">{{ $d < 0 ? 'Lewat ' . (-$d) . ' hari' : ($d === 0 ? 'Kedaluwarsa hari ini' : $d . ' hari lagi') }}</b>
                EXP {{ \Illuminate\Support\Carbon::parse($b->tanggal_kedaluwarsa)->locale('id')->translatedFormat('d M Y') }} · Stok {{ $b->stok }}<br>Batch {{ $b->kode_batch }}
            </div>
            <div class="act">
                <button type="button" onclick="aksi({{ $b->id }}, 'buang')">Buang</button>
                <button type="button" onclick="aksi({{ $b->id }}, 'restock')">Restock</button>
                @if($admin)
                <form method="POST" action="/rak.php" onsubmit="return confirm('Hapus batch {{ $b->kode_batch }}?')">@csrf<input type="hidden" name="_do" value="hapus"><input type="hidden" name="id" value="{{ $b->id }}"><button class="d">Hapus</button></form>
                @endif
            </div>
        </article>
    @empty
        <p class="muted">Belum ada batch yang cocok.</p>
    @endforelse
    </div>

    <dialog id="dA">
        <form method="POST" action="/rak.php">@csrf
            <input type="hidden" name="_do" value="aksi"><input type="hidden" name="id" id="aId"><input type="hidden" name="jenis" id="aJenis">
            <h2 id="aJudul"></h2><p class="muted" id="aInfo"></p>
            <label>Jumlah</label><input type="number" name="jumlah" min="1" value="1" required>
            <div class="foot2"><button type="button" class="rb" onclick="dA.close()">Batal</button><button class="rb pri">Simpan</button></div>
        </form>
    </dialog>

    @if($admin)
    <dialog id="dB">
        <form method="POST" action="/rak.php">@csrf
            <input type="hidden" name="_do" value="simpan">
            <h2>Batch baru</h2>
            <label>Barang</label>
            <select name="barang_id">@foreach($barang as $x)<option value="{{ $x->id }}">{{ $x->kode_barang }} - {{ $x->nama_barang }}</option>@endforeach</select>
            <label>Kode batch</label><input name="kode_batch" required>
            <label>Tanggal kedaluwarsa</label><input type="date" name="tanggal_kedaluwarsa" required>
            <label>Stok</label><input type="number" name="stok" min="0" value="1" required>
            <div class="foot2"><button type="button" class="rb" onclick="dB.close()">Batal</button><button class="rb pri">Simpan</button></div>
        </form>
    </dialog>
    @endif
</div>
@endsection

@push('scripts')
<script>
const DATA = @json($data);
function aksi(id, jenis) {
    document.getElementById('aId').value = id;
    document.getElementById('aJenis').value = jenis;
    document.getElementById('aJudul').textContent = (jenis === 'buang' ? 'Buang: ' : 'Restock: ') + DATA[id].nama;
    document.getElementById('aInfo').textContent = 'Batch ' + DATA[id].kode + (jenis === 'buang' ? ' (barang kedaluwarsa / rusak)' : ' (tambah stok)');
    document.getElementById('dA').showModal();
}
</script>
@endpush
BLADE;
}