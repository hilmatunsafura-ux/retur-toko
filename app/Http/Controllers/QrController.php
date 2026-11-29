<?php

namespace App\Http\Controllers;

use App\Models\Retur;
use Illuminate\Http\Request;

class QrController extends Controller
{
    // Publik (tanpa login): pelanggan cek status lewat nomor retur / scan QR
    public function cek(Request $r, ?string $kode = null)
    {
        if ($r->filled('kode')) {
            return redirect()->route('cek', strtoupper(trim($r->query('kode'))));
        }
        $kode = $kode ? strtoupper(trim($kode)) : null;
        $retur = $kode ? Retur::with('detail.barang')->where('no_retur', $kode)->first() : null;

        return view('cek.index', compact('kode', 'retur'));
    }

    public function scan()
    {
        return view('retur.scan');
    }

    // Hasil scan kamera: cari retur berdasarkan nomor lalu buka detailnya
    public function kode(string $kode)
    {
        $retur = Retur::where('no_retur', strtoupper(trim($kode)))->first();
        if (! $retur) {
            return redirect()->route('retur.scan')->with('galat', "Retur {$kode} tidak ditemukan.");
        }
        return redirect()->route('retur.show', $retur);
    }

    public function cetak(Retur $retur)
    {
        $retur->load('pengaju', 'pemroses', 'detail.barang');
        return view('retur.cetak', compact('retur'));
    }
}