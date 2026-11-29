@extends('layouts.app')
@section('title', 'Dashboard')
@section('subtitle', 'Ringkasan retur dan pengembalian dana')

@section('content')
<style>
.hero{background:linear-gradient(135deg,#1e3a8a,#2563eb 60%,#38bdf8);color:#fff;border-radius:22px;padding:28px 32px;margin-bottom:20px;display:flex;justify-content:space-between;align-items:center;gap:20px;flex-wrap:wrap;box-shadow:0 16px 36px rgba(37,99,235,.28)}
.hero h2{margin:0;font-size:26px;font-weight:800}.hero p{margin:6px 0 0;color:#dbeafe}
.hero .tb{display:flex;gap:10px;flex-wrap:wrap}
.hero .tb a{background:rgba(255,255,255,.16);color:#fff;text-decoration:none;font-weight:600;padding:10px 18px;border-radius:12px;border:1px solid rgba(255,255,255,.25)}
.hero .tb a.p{background:#fff;color:#2563eb;border-color:#fff}
.dk{display:flex;justify-content:space-between;align-items:flex-start}
.dk .ic{width:44px;height:44px;border-radius:14px;display:grid;place-items:center}
.dk .ic svg{width:22px;height:22px}
.dk small{color:var(--abu);display:block;margin-top:8px;font-size:12px}
.donut{display:flex;align-items:center;gap:24px;flex-wrap:wrap}
.donut .ring{width:150px;height:150px;border-radius:50%;position:relative;flex-shrink:0}
.donut .ring::after{content:"";position:absolute;inset:26px;background:var(--kartu);border-radius:50%}
.donut .mid{position:absolute;inset:0;display:grid;place-items:center;text-align:center;z-index:1;font-weight:800;font-size:26px;line-height:1}
.donut .mid small{display:block;font-size:11px;font-weight:500;color:var(--abu)}
.lg{display:grid;gap:10px;font-size:14px}.lg i{display:inline-block;width:10px;height:10px;border-radius:50%;margin-right:8px}
.pb{height:8px;background:var(--head);border-radius:99px;overflow:hidden;margin-top:6px}.pb span{display:block;height:100%;border-radius:99px;background:linear-gradient(90deg,#38bdf8,#2563eb)}
.rowx{padding:11px 0;border-bottom:1px solid var(--garis)}.rowx:last-child{border:0}
.rowx .t{display:flex;justify-content:space-between;gap:10px;font-size:14px}
.pill{font-size:12px;font-weight:700;padding:3px 10px;border-radius:999px;white-space:nowrap}
.pill.k{background:#fee2e2;color:#b91c1c}.pill.b{background:#ffedd5;color:#c2410c}.pill.s{background:#fef3c7;color:#92400e}
</style>

@php
    $nama = auth()->user()->nama;
    $jam = (int) date('G');
    $salam = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));
    $cards = [
        ['Total Retur', $stat['total'], 'Seluruh pengajuan', '#2563eb', '#dbeafe', 'M9 12h6m-6 4h6M7 4h10a2 2 0 012 2v14l-3-2-2 2-2-2-2 2-2-2-3 2V6a2 2 0 012-2z'],
        ['Menunggu Persetujuan', $stat['menunggu'], 'Perlu diperiksa admin', '#d97706', '#fef3c7', 'M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z'],
        ['Dana Dikembalikan', 'Rp ' . number_format($stat['refund'], 0, ',', '.'), $stat['selesai'] . ' retur selesai', '#16a34a', '#dcfce7', 'M12 8c-1.7 0-3 .9-3 2s1.3 2 3 2 3 .9 3 2-1.3 2-3 2m0-8V6m0 12v-2m9-4a9 9 0 11-18 0 9 9 0 0118 0z'],
        ['Retur Ditolak', $stat['ditolak'], 'Tidak memenuhi syarat', '#e11d48', '#ffe4e6', 'M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z'],
    ];
@endphp

<div class="hero">
    <div>
        <h2>{{ $salam }}, {{ $nama }}</h2>
        <p>{{ $stat['menunggu'] > 0 ? 'Ada ' . $stat['menunggu'] . ' pengajuan retur yang menunggu persetujuan.' : 'Semua pengajuan retur sudah diproses.' }}</p>
    </div>
    <div class="tb">
        <a class="p" href="{{ route('retur.create') }}">+ Ajukan Retur</a>
        <a href="{{ route('retur.index') }}">Data Retur</a>
        <a href="{{ route('barang.index') }}">Rak Barang</a>
    </div>
</div>

<div class="stats">
    @foreach($cards as [$l, $v, $s, $c, $bg, $i])
    <div class="card" style="padding:20px">
        <div class="dk">
            <div><span class="muted" style="font-size:13px;font-weight:500">{{ $l }}</span><div style="font-size:26px;font-weight:800;margin-top:4px">{{ $v }}</div></div>
            <div class="ic" style="background:{{ $bg }};color:{{ $c }}"><svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $i }}"/></svg></div>
        </div>
        <small>{{ $s }}</small>
    </div>
    @endforeach
</div>

<div class="grid2">
    <div class="card">
        <h3>Pengajuan Retur 7 Hari Terakhir</h3>
        <div class="chart">
            @foreach($grafik as $g)
                <div class="col"><span>{{ $g['jml'] }}</span><div class="bar {{ $g['hari_ini'] ? 'now' : '' }}" style="height: {{ max(2, round($g['jml'] / $maks * 120)) }}px"></div></div>
            @endforeach
        </div>
        <div class="labels">@foreach($grafik as $g)<span>{{ $g['label'] }}</span>@endforeach</div>
    </div>
    <div class="card">
        <h3>Komposisi Status Retur</h3>
        <div class="donut">
            <div class="ring" style="background:conic-gradient({{ $donut }})"><div class="mid"><div>{{ $jumlah }}<small>retur</small></div></div></div>
            <div class="lg">
                <div><i style="background:#f59e0b"></i>Menunggu <b>{{ $perStatus['diajukan'] ?? 0 }}</b></div>
                <div><i style="background:#16a34a"></i>Selesai <b>{{ $perStatus['selesai'] ?? 0 }}</b></div>
                <div><i style="background:#e11d48"></i>Ditolak <b>{{ $perStatus['ditolak'] ?? 0 }}</b></div>
            </div>
        </div>
    </div>
</div>

<div class="grid2">
    <div class="card" style="overflow:hidden">
        <h3>Retur Terbaru <a href="{{ route('retur.index') }}" style="float:right;font-size:13px;color:var(--ungu);text-decoration:none">Lihat semua &rarr;</a></h3>
        <table>
            <thead><tr><th>No. Retur</th><th>Pelanggan</th><th class="r">Refund</th><th class="c">Status</th></tr></thead>
            <tbody>
            @forelse($terbaru as $x)
                <tr>
                    <td><a href="{{ route('retur.show', $x) }}" style="color:var(--ungu);font-weight:700;text-decoration:none">{{ $x->no_retur }}</a></td>
                    <td>{{ $x->nama_pelanggan }}</td>
                    <td class="r">Rp {{ number_format($x->total_refund, 0, ',', '.') }}</td>
                    <td class="c"><span class="st {{ $x->status }}">{{ \App\Models\Retur::STATUS[$x->status] }}</span></td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted c">Belum ada retur.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card">
        <h3>Alasan Retur Terbanyak</h3>
        @forelse($alasan as $a)
            <div class="rowx"><div class="t"><span>{{ $a->alasan }}</span><b>{{ $a->jml }}x</b></div><div class="pb"><span style="width:{{ round($a->jml / $alasanMaks * 100) }}%"></span></div></div>
        @empty
            <p class="muted">Belum ada data.</p>
        @endforelse
    </div>
</div>

<div class="grid2">
    <div class="card">
        <h3>Barang Paling Sering Diretur</h3>
        @forelse($barangTop as $b)
            <div class="rowx"><div class="t"><span>{{ $b->barang->nama_barang ?? '-' }}</span><b>{{ $b->total }} unit</b></div></div>
        @empty
            <p class="muted">Belum ada data.</p>
        @endforelse
    </div>
    <div class="card">
        <h3>Perhatian di Rak <a href="/rak.php" style="float:right;font-size:13px;color:var(--ungu);text-decoration:none">Buka Rak &rarr;</a></h3>
        @forelse($rak as $b)
            @php $c = $b->sisa < 0 ? 'k' : ($b->sisa <= 7 ? 'b' : 's'); @endphp
            <div class="rowx"><div class="t"><span>{{ $b->nama_barang }}<br><small class="muted">Batch {{ $b->kode_batch }} · stok {{ $b->stok }}</small></span>
                <span class="pill {{ $c }}">{{ $b->sisa < 0 ? 'Lewat ' . (-$b->sisa) . ' hari' : $b->sisa . ' hari lagi' }}</span></div></div>
        @empty
            <p class="muted">Tidak ada batch yang mendekati kedaluwarsa, atau Rak Digital belum dibuka.</p>
        @endforelse
    </div>
</div>
@endsection