<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DistribusiAset extends Model
{
    use HasFactory;

    protected $table = 'distribusi_aset';

    protected $fillable = [
        'kode_distribusi',
        'aset_id',
        'ke_ruangan_id',
        'jumlah',
        'tanggal_distribusi',
        'keterangan',
        'dicatat_oleh',
        'nama_pihak_kedua',
        'jabatan_pihak_kedua',
        'ttd_pihak_kedua',
    ];

    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class);
    }

    public function keRuangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'ke_ruangan_id');
    }

    public function dicatatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }
}
