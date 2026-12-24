<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RkaSubmission extends Model
{
    use HasFactory;

    protected $table = 'rka_submission';

    protected $fillable = [
        'periode_id',
        'user_id',
        'program_keahlian_id',
        'nama_mapel',
        'tahun_anggaran',
        'status',
        'catatan_waka',
        'tanggal_pengajuan',
        'tanggal_selesai',
        'finalisasi_operator_at',
        'finalisasi_operator_by',
        'catatan_operator',
    ];

    protected $appends = [
        'unit_name',
    ];

    protected function casts(): array
    {
        return [
            'tahun_anggaran'         => 'integer',
            'tanggal_pengajuan'      => 'datetime',
            'tanggal_selesai'        => 'datetime',
            'finalisasi_operator_at' => 'datetime',
        ];
    }

    public function isFinalizedByOperator(): bool
    {
        return !is_null($this->finalisasi_operator_at);
    }

    public function operatorFinalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalisasi_operator_by');
    }

    public function totalAnggaranFinalOperator(): float
    {
        return (float) $this->programs->flatMap->items->whereIn('keputusan', ['disetujui', 'disetujui_dengan_catatan'])->sum('anggaran_jumlah');
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(RkaPeriode::class, 'periode_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function programKeahlian(): BelongsTo
    {
        return $this->belongsTo(ProgramKeahlian::class, 'program_keahlian_id');
    }

    public function programs(): HasMany
    {
        return $this->hasMany(RkaProgram::class, 'rka_submission_id')->orderBy('urutan');
    }

    /**
     * Cek apakah pengajuan masih dalam siklus revisi aktif (status belum 'selesai').
     */
    public function bisaDirevisi(): bool
    {
        return $this->status !== 'selesai';
    }

    /**
     * Cek apakah pengaju masih diperbolehkan menambah program susulan
     * meskipun peninjauan Waka sebelumnya telah selesai, selama periode masih
     * aktif/buka dan Kertas Kerja unit belum difinalisasi Operator ARKAS.
     */
    public function bisaTambahProgramSusulan(): bool
    {
        return $this->periode
            && $this->periode->isAktif()
            && !$this->isFinalizedByOperator();
    }

    /**
     * Total estimasi anggaran yang disetujui
     */
    public function totalAnggaranDisetujui(): float
    {
        return (float) $this->programs->flatMap->items->where('keputusan', 'disetujui')->sum('total_harga');
    }

    /**
     * Nama Unit Pengusul RKA (Program Keahlian / Bidang Waka / Koordinator Mapel)
     */
    public function getUnitNameAttribute(): string
    {
        // 1. Kaprog jika ada relasi Program Keahlian
        if ($this->program_keahlian_id && $this->programKeahlian) {
            return $this->programKeahlian->nama_program_keahlian;
        }

        // 2. Jika user relasi adalah kaprog
        if ($this->user && $this->user->isKaprog()) {
            return $this->user->programKeahlian?->nama_program_keahlian ?? 'Program Keahlian';
        }

        // 3. Jika nama_mapel sudah terisi di submission
        if (!empty($this->nama_mapel)) {
            $val = trim($this->nama_mapel);
            // Hindari format lama "Mapel Waka" atau hanya "Waka"
            if (strcasecmp($val, 'waka') === 0 || strcasecmp($val, 'mapel waka') === 0) {
                return 'Waka Sarpras';
            }
            if (str_starts_with($val, 'Koord') || str_starts_with($val, 'Waka') || str_starts_with($val, 'Wakil')) {
                return $val;
            }
            return 'Koord. Mapel ' . $val;
        }

        // 4. Fallback dari profil user pengusul
        if ($this->user) {
            return $this->user->getUnitName();
        }

        return 'Unit Pengusul';
    }
}
