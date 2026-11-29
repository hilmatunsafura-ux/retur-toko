<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // jenis: 'pelanggan' (barang dikembalikan pelanggan) atau 'supplier' (barang dikembalikan ke supplier)
        Schema::table('tb_retur', function (Blueprint $t) {
            $t->string('jenis', 20)->default('pelanggan')->after('no_retur');
            $t->string('supplier')->nullable()->after('jenis');
        });
    }

    public function down(): void
    {
        Schema::table('tb_retur', function (Blueprint $t) {
            $t->dropColumn(['jenis', 'supplier']);
        });
    }
};
