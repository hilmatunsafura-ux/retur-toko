<?php

namespace App\Http\Controllers;

use App\Models\DetailRetur;
use App\Models\Retur;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index()
    {
        $stat = [
            'total'    => Retur::count(),
            'menunggu' => Retur::where('status', 'diajukan')->count(),
            'selesai'  => Retur::where('status', 'selesai')->count(),
            'ditolak'  => Retur::where('status', 'ditolak')->count(),
            'refund'   => (int) Retur::where('status', 'selesai')->sum('total_refund'),
        ];

        // Grafik 7 hari
        $perHari = Retur::selectRaw('DATE(tanggal) as tgl, COUNT(*) as jml')
            ->whereDate('tanggal', '>=', today()->subDays(6))->groupBy('tgl')->pluck('jml', 'tgl');
        $grafik = collect(range(6, 0))->map(function ($i) use ($perHari) {
            $d = today()->subDays($i);
            return ['label' => $d->locale('id')->isoFormat('ddd'), 'jml' => (int) ($perHari[$d->toDateString()] ?? 0), 'hari_ini' => $i === 0];
        });
        $maks = max(1, $grafik->max('jml'));

        // Diagram donat komposisi status
        $perStatus = Retur::selectRaw('status, COUNT(*) as jml')->groupBy('status')->pluck('jml', 'status');
        $jumlah = $perStatus->sum();
        $warna = ['diajukan' => '#f59e0b', 'selesai' => '#16a34a', 'ditolak' => '#e11d48'];
        $mulai = 0;
        $stops = [];
        foreach ($warna as $k => $w) {
            $p = $jumlah > 0 ? (($perStatus[$k] ?? 0) / $jumlah) * 100 : 0;
            $stops[] = "{$w} {$mulai}% " . ($mulai + $p) . '%';
            $mulai += $p;
        }
        $donut = $jumlah > 0 ? implode(', ', $stops) : '#e5eaf5 0% 100%';

        $alasan = Retur::selectRaw('alasan, COUNT(*) as jml')->groupBy('alasan')->orderByDesc('jml')->limit(5)->get();
        $alasanMaks = max(1, (int) $alasan->max('jml'));
        $barangTop = DetailRetur::with('barang')->selectRaw('barang_id, SUM(jumlah) as total')
            ->groupBy('barang_id')->orderByDesc('total')->limit(5)->get();
        $terbaru = Retur::latest('id')->limit(5)->get();

        // Batch rak yang segera kedaluwarsa (jika Rak Digital sudah dipakai)
        $rak = collect();
        if (Schema::hasTable('tb_batch')) {
            $hariIni = strtotime(date('Y-m-d'));
            $rak = DB::table('tb_batch as b')->join('tb_barang as g', 'g.id', '=', 'b.barang_id')
                ->where('b.stok', '>', 0)->select('b.kode_batch', 'b.stok', 'b.tanggal_kedaluwarsa', 'g.nama_barang')
                ->orderBy('b.tanggal_kedaluwarsa')->limit(40)->get()
                ->map(function ($b) use ($hariIni) {
                    $b->sisa = (int) round((strtotime($b->tanggal_kedaluwarsa) - $hariIni) / 86400);
                    return $b;
                })->filter(fn ($b) => $b->sisa <= 30)->take(5)->values();
        }

        return view('dashboard.index', compact('stat', 'grafik', 'maks', 'perStatus', 'donut', 'jumlah', 'alasan', 'alasanMaks', 'barangTop', 'terbaru', 'rak'));
    }
}