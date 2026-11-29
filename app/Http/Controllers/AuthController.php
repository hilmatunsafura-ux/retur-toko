<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $kredensial = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        if (Auth::attempt($kredensial)) {
            $request->session()->regenerate();
            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors(['username' => 'Username atau password salah.'])->onlyInput('username');
    }

    public function showDaftar()
    {
        return view('auth.daftar');
    }

    // Pendaftaran akun pelanggan (role selalu 'pelanggan')
    public function daftar(Request $request)
    {
        $data = $request->validate([
            'nama'     => 'required|string|max:100',
            'username' => 'required|alpha_dash|max:50|unique:tb_pengguna,username',
            'password' => 'required|string|min:6|confirmed',
        ], [
            'username.unique'    => 'Username sudah dipakai.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ]);

        $pengguna = Pengguna::create($data + ['role' => 'pelanggan']);

        Auth::login($pengguna);
        $request->session()->regenerate();

        return redirect()->route('retur.create')->with('sukses', 'Akun berhasil dibuat. Silakan ajukan retur Anda.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}