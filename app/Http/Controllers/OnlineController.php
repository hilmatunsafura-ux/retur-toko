<?php

namespace App\Http\Controllers;

use App\Models\{Nota, Pengguna};
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OnlineController extends Controller
{
    // Langkah 1: pelanggan memasukkan no. nota + no. HP. Langkah 2: memilih barang dari nota itu.
    public function form(Request $r)
    {
        $id = $r->session()->get('ajukan_nota');
        $nota = $id ? Nota::find($id) : null;
        $items = $nota ? $nota->itemRetur() : collect();
        return view('ajukan.index', compact('nota', 'items'));
    }

    // Verifikasi kepemilikan nota: no. nota dan no. HP harus cocok dengan data pembelian
    public function cari(Request $r)
    {
        if ($r->filled('website')) {            // jebakan bot: kolom tersembunyi harus kosong
            return redirect()->route('ajukan');
        }
        $d = $r->validate([
            'no_nota' => 'required|string|max:50',
            'no_hp'   => 'required|string|max:20',
        ], [
            'no_nota.required' => 'No. nota wajib diisi.',
            'no_hp.required'   => 'No. HP wajib diisi.',
        ]);

        $gagal = fn (string $pesan) => back()->withErrors(['no_nota' => $pesan])->withInput($r->only('no_nota'));
        $nota = ReturController::cariNota($d['no_nota']);

        if (! $nota || ! $nota->no_hp || self::angka($nota->no_hp) !== self::angka($d['no_hp'])) {
            return $gagal('Nota tidak ditemukan atau No. HP tidak cocok dengan data pembelian.');
        }
        if (! $nota->masihBisaRetur()) {
            return $gagal('Masa retur nota ini sudah berakhir (maksimal ' . Nota::MASA_RETUR_HARI . ' hari sejak pembelian).');
        }

        $r->session()->put('ajukan_nota', $nota->id);
        return redirect()->route('ajukan');
    }

    public function ulang(Request $r)
    {
        $r->session()->forget('ajukan_nota');
        return redirect()->route('ajukan');
    }

    public function kirim(Request $r)
    {
        if ($r->filled('website')) {
            return redirect()->route('ajukan');
        }
        $id = $r->session()->get('ajukan_nota');
        $nota = $id ? Nota::find($id) : null;
        if (! $nota) {
            return redirect()->route('ajukan')->withErrors(['no_nota' => 'Sesi habis. Masukkan lagi nomor nota dan No. HP Anda.']);
        }

        $d = $r->validate(ReturController::aturan() + [
            'metode_diminta'  => ['required', Rule::in(ReturController::METODE_ONLINE)],
            'rekening_tujuan' => [Rule::requiredIf(fn () => in_array($r->input('metode_diminta'), ['Transfer Bank', 'E-Wallet'], true)), 'nullable', 'string', 'max:100'],
        ], [
            'jumlah.required'          => 'Pilih barang yang akan diretur.',
            'rekening_tujuan.required' => 'Isi nomor rekening / e-wallet untuk pengembalian dana.',
        ]);

        // Akun sistem (tidak bisa dipakai login) sebagai pencatat retur online
        $sistem = Pengguna::firstOrCreate(
            ['username' => 'pelanggan.online'],
            ['nama' => 'Pelanggan (Online)', 'password' => Str::random(40), 'role' => 'petugas']
        );
        $retur = ReturController::buat($nota->id, $d['jumlah'], $d, $sistem->id, 'online');
        $r->session()->forget('ajukan_nota');

        return redirect()->route('cek', $retur->no_retur)
            ->with('sukses', 'Pengajuan retur berhasil dikirim. Simpan nomor retur Anda: ' . $retur->no_retur);
    }

    private static function angka(string $hp): string
    {
        $x = preg_replace('/\D/', '', $hp);
        return str_starts_with($x, '62') ? '0' . substr($x, 2) : $x;
    }
}
