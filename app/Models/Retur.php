<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Retur extends Model
{
    protected $table = 'tb_retur';

    protected $guarded = [];

    public const STATUS = ['diajukan' => 'Menunggu Persetujuan', 'selesai' => 'Selesai (Refund Dicatat)', 'ditolak' => 'Ditolak'];

    protected function casts(): array
    {
        return ['tanggal' => 'datetime', 'tanggal_proses' => 'datetime', 'stok_kembali' => 'boolean'];
    }

    public function pengaju()  { return $this->belongsTo(Pengguna::class, 'pengguna_id'); }
    public function pemroses() { return $this->belongsTo(Pengguna::class, 'diproses_oleh'); }
    public function detail()   { return $this->hasMany(DetailRetur::class, 'retur_id'); }

    public static function formatNo(int $id): string
    {
        return 'RTR-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
    }
}
