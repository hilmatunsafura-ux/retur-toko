<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Barang extends Model
{
    public const BATAS_MENIPIS = 5;

    protected $table = 'tb_barang';

    protected $fillable = ['kode_barang', 'nama_barang', 'kategori', 'harga_jual', 'stok'];

    public function scopeMenipis($q)
    {
        return $q->where('stok', '<=', self::BATAS_MENIPIS);
    }

    public function scopeCari($q, ?string $kata)
    {
        if ($kata) {
            $q->where(fn ($w) => $w->where('kode_barang', 'like', "%{$kata}%")
                ->orWhere('nama_barang', 'like', "%{$kata}%"));
        }
        return $q;
    }

    public function isMenipis(): bool
    {
        return $this->stok <= self::BATAS_MENIPIS;
    }
}