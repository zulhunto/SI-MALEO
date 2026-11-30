<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenghapusanAset extends Model
{
    protected $table = 'penghapusan_aset';

    protected $fillable = [
        'aset_id',
        'user_id',
        'alasan',
        'status',
        'waka_id',
        'keterangan_waka',
        'tanggal_pengajuan',
        'tanggal_persetujuan',
    ];

    public function aset()
    {
        return $this->belongsTo(Aset::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function waka()
    {
        return $this->belongsTo(User::class, 'waka_id');
    }
}
