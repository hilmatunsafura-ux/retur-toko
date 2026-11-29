<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('tb_retur', 'sumber')) {
            Schema::table('tb_retur', fn (Blueprint $t) => $t->string('sumber')->default('toko'));
        }
        if (! Schema::hasColumn('tb_retur', 'no_hp')) {
            Schema::table('tb_retur', fn (Blueprint $t) => $t->string('no_hp')->nullable());
        }
    }

    public function down(): void
    {
        foreach (['sumber', 'no_hp'] as $kolom) {
            if (Schema::hasColumn('tb_retur', $kolom)) {
                Schema::table('tb_retur', fn (Blueprint $t) => $t->dropColumn($kolom));
            }
        }
    }
};