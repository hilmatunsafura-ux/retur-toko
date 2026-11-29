<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotaController;
use App\Http\Controllers\OnlineController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\QrController;
use App\Http\Controllers\ReturController;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

// Publik (tanpa login): pelanggan
Route::get('/cek/{kode?}', [QrController::class, 'cek'])->middleware('throttle:30,1')->name('cek');
Route::get('/ajukan', [OnlineController::class, 'form'])->name('ajukan');
Route::post('/ajukan/cari', [OnlineController::class, 'cari'])->middleware('throttle:10,1')->name('ajukan.cari');
Route::get('/ajukan/ulang', [OnlineController::class, 'ulang'])->name('ajukan.ulang');
Route::post('/ajukan', [OnlineController::class, 'kirim'])->middleware('throttle:5,1')->name('ajukan.kirim');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.proses');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Admin & Petugas
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::view('/panduan', 'panduan')->name('panduan');
    Route::get('/nota', [NotaController::class, 'index'])->name('nota.index');
    Route::post('/nota', [NotaController::class, 'store'])->name('nota.store');

    // Daftar barang: petugas boleh melihat <-- dipindah
    Route::get('/barang', [BarangController::class, 'index'])->name('barang.index');

    Route::get('/retur', [ReturController::class, 'index'])->name('retur.index');
    Route::get('/retur/export', [ReturController::class, 'export'])->middleware(RoleMiddleware::class . ':admin')->name('retur.export');
    Route::get('/retur/supplier', [ReturController::class, 'createSupplier'])->name('retur.supplier');
    Route::post('/retur/supplier', [ReturController::class, 'storeSupplier'])->name('retur.supplier.store');
    Route::get('/retur/buat', [ReturController::class, 'create'])->name('retur.create');
    Route::get('/retur/scan', [QrController::class, 'scan'])->name('retur.scan');
    Route::get('/retur/kode/{kode}', [QrController::class, 'kode'])->name('retur.kode');
    Route::post('/retur', [ReturController::class, 'store'])->name('retur.store');
    Route::get('/retur/{retur}', [ReturController::class, 'show'])->name('retur.show');
    Route::get('/retur/{retur}/edit', [ReturController::class, 'edit'])->name('retur.edit');
    Route::put('/retur/{retur}', [ReturController::class, 'update'])->name('retur.update');
    Route::delete('/retur/{retur}', [ReturController::class, 'destroy'])->name('retur.destroy');
    Route::get('/retur/{retur}/cetak', [QrController::class, 'cetak'])->name('retur.cetak');

    // Khusus Admin
    Route::middleware(RoleMiddleware::class . ':admin')->group(function () {
        Route::post('/retur/{retur}/setujui', [ReturController::class, 'setujui'])->name('retur.setujui');
        Route::post('/retur/{retur}/tolak', [ReturController::class, 'tolak'])->name('retur.tolak');

        Route::post('/barang', [BarangController::class, 'store'])->name('barang.store');
        Route::put('/barang/{barang}', [BarangController::class, 'update'])->name('barang.update');
        Route::delete('/barang/{barang}', [BarangController::class, 'destroy'])->name('barang.destroy');

        Route::get('/pengguna', [PenggunaController::class, 'index'])->name('pengguna.index');
        Route::post('/pengguna', [PenggunaController::class, 'store'])->name('pengguna.store');
        Route::put('/pengguna/{pengguna}', [PenggunaController::class, 'update'])->name('pengguna.update');
        Route::delete('/pengguna/{pengguna}', [PenggunaController::class, 'destroy'])->name('pengguna.destroy');
    });
});