<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnggaranPemeliharaan extends Model
{
    protected $fillable = [
        'tahun',
        'jenis_kegiatan',
        'nama_kegiatan_lainnya',
        'created_by',
    ];

    public function details()
    {
        return $this->hasMany(AnggaranPemeliharaanDetail::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
