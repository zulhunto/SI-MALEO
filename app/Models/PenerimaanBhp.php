<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenerimaanBhp extends Model
{
    use HasFactory;

    protected $table = 'penerimaan_bhp';

    protected $fillable = [
        'aset_id',
        'tanggal_masuk',
        'no_dokumen',
        'jumlah_kemasan',
        'satuan_kemasan',
        'isi_per_kemasan',
        'jumlah',
        'satuan',
        'harga_kemasan',
        'harga_satuan',
        'total_nilai',
        'vendor',
        'sumber_dana',
        'keterangan',
        'dicatat_oleh',
    ];

    protected $casts = [
        'tanggal_masuk'   => 'date:Y-m-d',
        'jumlah_kemasan'  => 'integer',
        'isi_per_kemasan' => 'integer',
        'jumlah'          => 'integer',
        'harga_kemasan'   => 'decimal:2',
        'harga_satuan'    => 'decimal:2',
        'total_nilai'     => 'decimal:2',
    ];

    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class, 'aset_id');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }
}

