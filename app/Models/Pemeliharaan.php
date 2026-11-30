<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Pemeliharaan extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'pemeliharaan';

    protected $fillable = [
        'kode_pemeliharaan',
        'target_tipe',
        'aset_id',
        'ruangan_id',
        'laporan_kerusakan_id',
        'jenis_pemeliharaan',
        'petugas_id',
        'deskripsi_pekerjaan',
        'biaya',
        'sumber_dana',
        'catatan_anggaran',
        'tanggal_mulai',
        'tanggal_selesai',
        'status',
        'hasil_pemeliharaan',
        'kondisi_setelah',
    ];

    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class);
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class);
    }

    public function laporanKerusakan(): BelongsTo
    {
        return $this->belongsTo(LaporanKerusakan::class);
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'kode_pemeliharaan',
                'jenis_pemeliharaan',
                'status',
                'kondisi_setelah',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn (string $eventName) => "Pemeliharaan telah di-{$eventName}");
    }
}