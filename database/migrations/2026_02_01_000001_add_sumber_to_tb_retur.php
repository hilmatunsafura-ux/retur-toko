<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tb_retur', function (Blueprint $t) {
            $t->string('sumber')->default('toko');
            $t->string('no_hp')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tb_retur', function (Blueprint $t) {
            $t->dropColumn(['sumber', 'no_hp']);
        });
    }
};