<?php

namespace App\Http\Controllers;

use App\Models\{Barang, Nota};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotaController extends Controller
{
    public function index(Request $r)
    {
        $q = trim((string) $r->query('q'));
        $nota = Nota::with('detail.barang')->withCount('retur')
            ->when($q, fn ($x, $s) => $x->where(fn ($w) => $w->where('no_nota', 'like', "%$s%")
                ->orWhere('nama_pelanggan', 'like', "%$s%")->orWhere('no_hp', 'like', "%$s%")))
            ->latest('tanggal')->paginate(8)->withQueryString();
        $barang = Barang::orderBy('nama_barang')->get(['id', 'kode_barang', 'nama_barang', 'harga_jual']);
        return view('nota.index', compact('nota', 'q', 'barang'));
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'nama_pelanggan'    => 'required|string|max:100',
            'no_hp'             => 'nullable|string|max:20',
            'items'             => 'required|array|min:1',
            'items.*.barang_id' => 'required|exists:tb_barang,id',
            'items.*.jumlah'    => 'required|integer|min:1|max:99',
        ], ['items.required' => 'Tambahkan minimal satu barang pada nota.']);

        $nota = DB::transaction(function () use ($d) {
            $gabung = [];
            foreach ($d['items'] as $it) {
                $gabung[$it['barang_id']] = ($gabung[$it['barang_id']] ?? 0) + (int) $it['jumlah'];
            }
            $barang = Barang::whereIn('id', array_keys($gabung))->get()->keyBy('id');
            $maks = Nota::pluck('no_nota')->map(fn ($n) => (int) preg_replace('/\D/', '', $n))->max() ?? 0;

            $nota = Nota::create([
                'no_nota' => 'NT-' . str_pad((string) ($maks + 1), 4, '0', STR_PAD_LEFT),
                'tanggal' => now(), 'nama_pelanggan' => $d['nama_pelanggan'], 'no_hp' => $d['no_hp'] ?? null,
                'kasir' => auth()->user()->nama, 'total' => 0,
            ]);
            $total = 0;
            foreach ($gabung as $id => $jml) {
                $sub = $barang[$id]->harga_jual * $jml;
                $total += $sub;
                $nota->detail()->create(['barang_id' => $id, 'jumlah' => $jml, 'harga' => $barang[$id]->harga_jual, 'subtotal' => $sub]);
            }
            $nota->update(['total' => $total]);
            return $nota;
        });

        return redirect()->route('nota.index')->with('sukses', 'Nota ' . $nota->no_nota . ' berhasil dicatat.');
    }
}
