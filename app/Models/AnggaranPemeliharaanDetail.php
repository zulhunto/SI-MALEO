<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnggaranPemeliharaanDetail extends Model
{
    protected $fillable = [
        'anggaran_pemeliharaan_id',
        'detail_kegiatan',
        'anggaran',
        'anggaran_terpakai',
    ];

    public function anggaranPemeliharaan()
    {
        return $this->belongsTo(AnggaranPemeliharaan::class);
    }
}
