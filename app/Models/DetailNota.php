<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailNota extends Model
{
    protected $table = 'tb_detail_nota';
    protected $guarded = [];

    public function nota()
    {
        return $this->belongsTo(Nota::class, 'nota_id');
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }
}
