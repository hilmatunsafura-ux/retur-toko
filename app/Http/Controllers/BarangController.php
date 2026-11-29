<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BarangController extends Controller
{
    public function index(Request $request)
    {
        $barang = Barang::cari($request->query('q'))
            ->when($request->query('kategori'), fn ($q, $k) => $q->where('kategori', $k))
            ->orderBy('kode_barang')
            ->paginate(60)
            ->withQueryString();

        $kategori = Barang::select('kategori')->distinct()->orderBy('kategori')->pluck('kategori');
        $total = Barang::count();

        return view('barang.index', compact('barang', 'kategori', 'total'));
    }

    public function store(Request $request)
    {
        Barang::create($this->validasi($request));

        return back()->with('sukses', 'Barang berhasil ditambahkan.');
    }

    public function update(Request $request, Barang $barang)
    {
        $barang->update($this->validasi($request, $barang));

        return back()->with('sukses', 'Data barang berhasil diubah.');
    }

    public function destroy(Barang $barang)
    {
        try {
            $barang->delete();
        } catch (QueryException $e) {
            return back()->with('galat', 'Barang tidak dapat dihapus karena sudah dipakai pada data retur.');
        }

        return back()->with('sukses', 'Barang berhasil dihapus.');
    }

    private function validasi(Request $request, ?Barang $barang = null): array
    {
        return $request->validate([
            'kode_barang' => ['required', 'string', 'max:30', Rule::unique('tb_barang', 'kode_barang')->ignore($barang?->id)],
            'nama_barang' => 'required|string|max:150',
            'kategori'    => 'required|string|max:60',
            'harga_jual'  => 'required|integer|min:0',
            'stok'        => 'required|integer|min:0',
        ]);
    }
}
