<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Peminjaman extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'peminjaman';

    protected $fillable = [
        'kode_peminjaman',
        'user_id',
        'kategori_peminjam',
        'nama_peminjam',
        'identitas_peminjam',
        'instansi_nama',
        'instansi_alamat',
        'instansi_penanggung_jawab',
        'dokumen_pendukung',
        'tipe',
        'aset_id',
        'ruangan_id',
        'jumlah',
        'keperluan',
        'tanggal_pinjam',
        'jam_mulai',
        'tanggal_kembali_rencana',
        'jam_selesai',
        'tanggal_kembali_aktual',
        'status',
        'disetujui_oleh',
        'catatan',
        'kondisi_awal',
        'kondisi_kembali',
        'catatan_pengembalian',
        'diterima_oleh',
        'laporan_kerusakan_id',
        'is_booking',
    ];

    protected $casts = [
        'is_booking' => 'boolean',
        'tanggal_pinjam' => 'date',
        'tanggal_kembali_rencana' => 'date',
        'tanggal_kembali_aktual' => 'date',
    ];

    public function peminjam(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class);
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class);
    }

    public function disetujuiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    public function diterimaOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diterima_oleh');
    }

    public function laporanKerusakan(): BelongsTo
    {
        return $this->belongsTo(LaporanKerusakan::class, 'laporan_kerusakan_id');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'kode_peminjaman',
                'status',
                'tanggal_kembali_aktual',
                'kondisi_awal',
                'kondisi_kembali',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn (string $eventName) => "Peminjaman telah di-{$eventName}");
    }
}
