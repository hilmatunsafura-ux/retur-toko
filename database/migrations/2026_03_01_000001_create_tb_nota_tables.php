<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nota pembelian: dasar dari setiap pengajuan retur
        Schema::create('tb_nota', function (Blueprint $t) {
            $t->id();
            $t->string('no_nota')->unique();
            $t->dateTime('tanggal');
            $t->string('nama_pelanggan');
            $t->string('no_hp')->nullable();
            $t->string('kasir')->nullable();
            $t->unsignedBigInteger('total')->default(0);
            $t->timestamps();
        });

        Schema::create('tb_detail_nota', function (Blueprint $t) {
            $t->id();
            $t->foreignId('nota_id')->constrained('tb_nota')->cascadeOnDelete();
            $t->foreignId('barang_id')->constrained('tb_barang')->restrictOnDelete();
            $t->unsignedInteger('jumlah');
            $t->unsignedBigInteger('harga');
            $t->unsignedBigInteger('subtotal');
            $t->timestamps();
        });

        // Retur menunjuk ke nota asalnya
        Schema::table('tb_retur', function (Blueprint $t) {
            $t->foreignId('nota_id')->nullable()->constrained('tb_nota')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tb_retur', function (Blueprint $t) {
            $t->dropConstrainedForeignId('nota_id');
        });
        Schema::dropIfExists('tb_detail_nota');
        Schema::dropIfExists('tb_nota');
    }
};
