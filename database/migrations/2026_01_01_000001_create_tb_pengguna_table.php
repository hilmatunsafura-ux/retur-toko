<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tb_pengguna', function (Blueprint $t) {
            $t->id();
            $t->string('nama');
            $t->string('username')->unique();
            $t->string('password');
            $t->enum('role', ['admin', 'petugas', 'pelanggan'])->default('petugas');
            $t->rememberToken();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_pengguna');
    }
};