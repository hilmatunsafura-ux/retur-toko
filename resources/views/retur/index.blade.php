@extends('layouts.app')
@section('title', 'Data Retur')
@section('subtitle', 'Pantau status pengembalian barang dan pengembalian dana')

@section('content')
<style>
.acts{display:flex;gap:6px;justify-content:center;flex-wrap:wrap}.acts form{margin:0}
.tag{display:inline-block;font-size:11px;font-weight:700;padding:1px 8px;border-radius:6px;background:var(--head);color:var(--abu)}.tag.on{background:#dbeafe;color:#1d4ed8}
.toolbar label{margin:0;font-size:13px;color:var(--abu);font-weight:500}
</style>
@php $u = auth()->user(); @endphp
<div class="stats">
    <div class="card stat"><span>Total Retur</span><strong>{{ $stat['total'] }}</strong></div>
    <div class="card stat o"><span>Menunggu Persetujuan</span><strong>{{ $stat['menunggu'] }}</strong></div>
    <div class="card stat h"><span>Retur Selesai</span><strong>{{ $stat['selesai'] }}</strong></div>
    <div class="card stat m"><span>Dana Dikembalikan</span><strong>Rp {{ number_format($stat['refund'], 0, ',', '.') }}</strong></div>
</div>

<div class="card">
    <form class="toolbar" method="GET">
        <input type="text" name="q" value="{{ $q }}" placeholder="Cari no. retur / pelanggan / no. nota…">
        <label>Dari</label><input type="date" name="dari" value="{{ $dari }}" style="max-width:160px">
        <label>Sampai</label><input type="date" name="sampai" value="{{ $sampai }}" style="max-width:160px">
        <select name="status">
            <option value="">Semua Status</option>
            @foreach(\App\Models\Retur::STATUS as $k => $v)<option value="{{ $k }}" @selected($status === $k)>{{ $v }}</option>@endforeach
        </select>
        <select name="jenis">
            <option value="">Semua Jenis</option>
            <option value="pelanggan" @selected($jenis === 'pelanggan')>Dari pelanggan</option>
            <option value="supplier" @selected($jenis === 'supplier')>Ke supplier</option>
        </select>
        <button class="btn">Terapkan</button>
        @if($dari || $sampai || $status || $q || $jenis)<a href="{{ route('retur.index') }}" class="btn sm">Reset</a>@endif
        <span style="margin-left:auto;display:flex;gap:8px">
            @if($u->isAdmin())<a href="{{ route('retur.export', request()->query()) }}" class="btn out" style="color:var(--ungu);border-color:var(--ungu)">Unduh Laporan (CSV)</a>@endif
            <a href="{{ route('retur.supplier') }}" class="btn out" style="color:var(--ungu);border-color:var(--ungu)">Retur ke Supplier</a>
            <a href="{{ route('retur.create') }}" class="btn">+ Retur Pelanggan</a>
        </span>
    </form>

    <table>
        <thead><tr><th>No. Retur</th><th>Pelanggan / Supplier</th><th>Dicatat oleh</th><th>Diproses Admin</th><th>Alasan</th><th class="r">Refund</th><th class="c">Status</th><th class="c">Aksi</th></tr></thead>
        <tbody>
        @forelse($retur as $x)
            @php
                $ubah = $x->status === 'diajukan' && ($u->isAdmin() || $x->pengguna_id === $u->id);
                $hapus = $u->isAdmin() ? true : $ubah;
            @endphp
            <tr>
                <td style="color:var(--ungu);font-weight:700">{{ $x->no_retur }}<br><span class="tag {{ $x->sumber === 'online' ? 'on' : '' }}">{{ $x->jenis === 'supplier' ? 'Ke Supplier' : ($x->sumber === 'online' ? 'Online' : 'Di Toko') }}</span></td>
                <td><strong>{{ $x->nama_pelanggan }}</strong><br><small class="muted">{{ $x->jenis === 'supplier' ? 'Retur ke supplier' : 'Nota: ' . ($x->no_nota ?: '-') }}</small></td>
                <td>{{ $x->pengaju->nama }}<br><small class="muted">{{ $x->tanggal->locale('id')->translatedFormat('d M Y, H:i') }}</small></td>
                <td>@if($x->status === 'diajukan')<small class="muted">Belum diproses</small>@else{{ $x->pemroses?->nama }}<br><small class="muted">{{ $x->status === 'selesai' ? 'Menyetujui' : 'Menolak' }}</small>@endif</td>
                <td>{{ $x->alasan }}</td>
                <td class="r"><strong>Rp {{ number_format($x->total_refund, 0, ',', '.') }}</strong></td>
                <td class="c"><span class="st {{ $x->status }}">{{ \App\Models\Retur::STATUS[$x->status] }}</span></td>
                <td class="c"><div class="acts">
                    <a class="btn sm" href="{{ route('retur.show', $x) }}">Detail</a>
                    @if($ubah)<a class="btn sm" href="{{ route('retur.edit', $x) }}">Edit</a>@endif
                    @if($hapus)
                    <form method="POST" action="{{ route('retur.destroy', $x) }}" onsubmit="return confirm('Hapus retur {{ $x->no_retur }}?{{ $x->status === 'selesai' ? ' Stok barang akan dikembalikan seperti sebelum retur.' : '' }}')">@csrf @method('DELETE')<button class="btn sm d">Hapus</button></form>
                    @endif
                </div></td>
            </tr>
        @empty
            <tr><td colspan="8" class="muted c">Belum ada data retur.</td></tr>
        @endforelse
        </tbody>
    </table>
    <p class="muted" style="font-size:13px;margin:10px 0 0">Edit hanya bisa untuk retur yang masih <b>Menunggu</b>. Hapus oleh admin bisa kapan saja; kalau retur sudah selesai, stok dikembalikan otomatis.</p>
    <div class="foot">
        <span>Menampilkan {{ $retur->firstItem() ?? 0 }}-{{ $retur->lastItem() ?? 0 }} dari {{ $retur->total() }} retur</span>
        {{ $retur->links('pagination.simple') }}
    </div>
</div>
@endsection