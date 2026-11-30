<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengeluaranBhp extends Model
{
    protected $table = 'pengeluaran_bhp';

    protected $fillable = [
        'no_urut',
        'kode_pengeluaran',
        'tanggal_keluar',
        'aset_id',
        'jumlah',
        'satuan',
        'penerima',
        'jabatan_penerima',
        'ttd_penerima',
        'keterangan',
        'dicatat_oleh',
    ];

    protected $casts = [
        'tanggal_keluar' => 'date:Y-m-d',
        'jumlah'         => 'integer',
        'no_urut'        => 'integer',
    ];

    /**
     * Relasi ke Aset (Barang Habis Pakai).
     */
    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class);
    }

    /**
     * Relasi ke User (Operator yang mencatat).
     */
    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    /**
     * Generate nomor urut berikutnya.
     */
    public static function nextNoUrut(): int
    {
        return (static::max('no_urut') ?? 0) + 1;
    }

    /**
     * Generate kode transaksi pengeluaran BHP unik.
     */
    public static function generateKode(): string
    {
        do {
            $code = 'KLR-' . strtoupper(\Illuminate\Support\Str::random(6));
        } while (static::where('kode_pengeluaran', $code)->exists());

        return $code;
    }
}
