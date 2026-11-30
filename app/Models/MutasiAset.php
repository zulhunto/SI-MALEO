<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MutasiAset extends Model
{
    use HasFactory;

    protected $table = 'mutasi_aset';

    protected $fillable = [
        'kode_mutasi',
        'aset_id',
        'jumlah',
        'dari_ruangan_id',
        'ke_ruangan_id',
        'penanggung_jawab_sebelumnya',
        'ttd_penanggung_jawab_sebelumnya',
        'penanggung_jawab_baru',
        'ttd_penanggung_jawab_baru',
        'dari_program_keahlian_id',
        'ke_program_keahlian_id',
        'diajukan_oleh',
        'disetujui_oleh',
        'alasan',
        'status',
        'tanggal_mutasi',
        'catatan',
    ];

    protected $casts = [
        'tanggal_mutasi' => 'date',
    ];

    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class, 'aset_id');
    }

    public function dariRuangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'dari_ruangan_id');
    }

    public function keRuangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'ke_ruangan_id');
    }

    public function dariProgramKeahlian(): BelongsTo
    {
        return $this->belongsTo(ProgramKeahlian::class, 'dari_program_keahlian_id');
    }

    public function keProgramKeahlian(): BelongsTo
    {
        return $this->belongsTo(ProgramKeahlian::class, 'ke_program_keahlian_id');
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }
}
