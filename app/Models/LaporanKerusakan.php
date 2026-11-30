<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class LaporanKerusakan extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'laporan_kerusakan';

    protected $fillable = [
        'kode_laporan',
        'pelapor_id',
        'target_tipe',
        'aset_id',
        'jumlah_rusak',
        'ruangan_id',
        'deskripsi_kerusakan',
        'tingkat_kerusakan',
        'foto_kerusakan',
        'status',
        'ditangani_oleh',
        'catatan_penanganan',
        'tanggal_selesai',
        'tanggal_laporan',
    ];

    protected static function booted(): void
    {
        static::creating(function (LaporanKerusakan $laporan) {
            if (!$laporan->kode_laporan) {
                $today = now()->format('Ymd');
                $last = static::whereDate('created_at', now()->toDateString())
                    ->orderBy('id', 'desc')
                    ->first();
                $next = $last ? ($last->id + 1) : 1;
                $laporan->kode_laporan = 'LAP-' . $today . '-' . str_pad($next, 4, '0', STR_PAD_LEFT);
            }
        });
    }

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pelapor_id');
    }

    public function penangan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditangani_oleh');
    }

    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class);
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class);
    }

    public function pemeliharaan(): HasOne
    {
        return $this->hasOne(Pemeliharaan::class, 'laporan_kerusakan_id');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'kode_laporan',
                'tingkat_kerusakan',
                'status',
                'ditangani_oleh',
                'catatan_penanganan',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn (string $eventName) => "Laporan kerusakan telah di-{$eventName}");
    }
}