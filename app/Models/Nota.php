<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Nota extends Model
{
    // Batas waktu pengajuan retur sejak tanggal pembelian
    public const MASA_RETUR_HARI = 7;

    protected $table = 'tb_nota';
    protected $guarded = [];

    protected function casts(): array
    {
        return ['tanggal' => 'datetime'];
    }

    public function detail()
    {
        return $this->hasMany(DetailNota::class, 'nota_id');
    }

    public function retur()
    {
        return $this->hasMany(Retur::class, 'nota_id');
    }

    public function batasRetur(): Carbon
    {
        return $this->tanggal->copy()->addDays(self::MASA_RETUR_HARI)->endOfDay();
    }

    public function masihBisaRetur(): bool
    {
        return now()->lessThanOrEqualTo($this->batasRetur());
    }

    // Barang pada nota beserta jumlah yang sudah diretur dan sisa yang masih boleh diretur
    // (retur yang ditolak tidak dihitung)
    public function itemRetur(?int $kecuali = null)
    {
        $sudah = DetailRetur::query()
            ->whereHas('retur', fn ($q) => $q->where('nota_id', $this->id)->where('status', '!=', 'ditolak')->when($kecuali, fn ($w) => $w->where('id', '!=', $kecuali)))
            ->selectRaw('barang_id, SUM(jumlah) as total')
            ->groupBy('barang_id')
            ->pluck('total', 'barang_id');

        return $this->detail()->with('barang')->get()->map(function ($d) use ($sudah) {
            $d->diretur = (int) ($sudah[$d->barang_id] ?? 0);
            $d->sisa = max(0, $d->jumlah - $d->diretur);
            return $d;
        });
    }
}
