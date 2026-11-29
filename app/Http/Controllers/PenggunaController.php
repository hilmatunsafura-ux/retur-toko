<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use App\Models\Retur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PenggunaController extends Controller
{
    private const ROLE = ['admin', 'petugas', 'pelanggan'];

    public function index()
    {
        $pengguna = Pengguna::orderBy('role')->orderBy('nama')->get();

        return view('pengguna.index', compact('pengguna'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama'     => 'required|string|max:100',
            'username' => 'required|alpha_dash|max:50|unique:tb_pengguna,username',
            'password' => 'required|string|min:6',
            'role'     => ['required', Rule::in(self::ROLE)],
        ]);
        Pengguna::create($data);

        return back()->with('sukses', 'Pengguna berhasil ditambahkan.');
    }

    public function update(Request $request, Pengguna $pengguna)
    {
        $data = $request->validate([
            'nama'     => 'required|string|max:100',
            'username' => ['required', 'alpha_dash', 'max:50', Rule::unique('tb_pengguna', 'username')->ignore($pengguna->id)],
            'password' => 'nullable|string|min:6',
            'role'     => ['required', Rule::in(self::ROLE)],
        ]);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $pengguna->update($data);

        return back()->with('sukses', 'Data pengguna berhasil diubah.');
    }

    public function destroy(Request $request, Pengguna $pengguna)
    {
        if ($pengguna->id === $request->user()->id) {
            return back()->with('galat', 'Anda tidak dapat menghapus akun yang sedang dipakai.');
        }

        $admin = $request->user();

        // Pindahkan retur milik akun ini ke admin yang sedang login, lalu hapus akunnya
        DB::transaction(function () use ($pengguna, $admin) {
            Retur::where('pengguna_id', $pengguna->id)->update(['pengguna_id' => $admin->id]);
            Retur::where('diproses_oleh', $pengguna->id)->update(['diproses_oleh' => $admin->id]);
            $pengguna->delete();
        });

        return back()->with('sukses', 'Pengguna berhasil dihapus. Retur miliknya kini tercatat atas nama ' . $admin->nama . '.');
    }
}