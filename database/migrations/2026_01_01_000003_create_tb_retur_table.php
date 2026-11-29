<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tb_retur', function (Blueprint $t) {
            $t->id();
            $t->string('no_retur')->unique();
            $t->dateTime('tanggal');
            $t->string('nama_pelanggan');
            $t->string('no_nota')->nullable();
            $t->foreignId('pengguna_id')->constrained('tb_pengguna')->restrictOnDelete();
            $t->string('alasan');
            $t->enum('kondisi', ['layak_jual', 'rusak'])->default('layak_jual');
            $t->enum('status', ['diajukan', 'selesai', 'ditolak'])->default('diajukan');
            $t->text('catatan')->nullable();
            $t->unsignedBigInteger('total_refund')->default(0);
            $t->string('metode_refund')->nullable();
            $t->boolean('stok_kembali')->default(false);
            $t->foreignId('diproses_oleh')->nullable()->constrained('tb_pengguna')->nullOnDelete();
            $t->dateTime('tanggal_proses')->nullable();
            $t->text('catatan_admin')->nullable();
            $t->enum('channel', ['langsung', 'online'])->default('langsung');
            $t->string('metode_diminta')->nullable();
            $t->string('rekening_tujuan')->nullable();
            $t->string('foto_bukti')->nullable();
            $t->timestamps();
        });

        Schema::create('tb_detail_retur', function (Blueprint $t) {
            $t->id();
            $t->foreignId('retur_id')->constrained('tb_retur')->cascadeOnDelete();
            $t->foreignId('barang_id')->constrained('tb_barang')->restrictOnDelete();
            $t->unsignedInteger('jumlah');
            $t->unsignedBigInteger('harga');
            $t->unsignedBigInteger('subtotal');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_detail_retur');
        Schema::dropIfExists('tb_retur');
    }
};