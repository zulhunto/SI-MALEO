<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RkaPeriode extends Model
{
    use HasFactory;

    protected $table = 'rka_periode';

    protected $fillable = [
        'tahun_anggaran',
        'nama_periode',
        'tanggal_mulai',
        'tanggal_selesai',
        'tanggal_selesai_awal',
        'jumlah_perpanjangan',
        'alasan_perpanjangan',
        'diperpanjang_terakhir_at',
        'diperpanjang_oleh',
        'riwayat_perpanjangan',
        'status',
        'ditutup_otomatis_at',
        'keterangan',
        'finalisasi_operator_at',
        'finalisasi_operator_by',
        'catatan_operator',
        'created_by',
    ];

    protected $appends = [
        'is_aktif',
        'is_expired',
        'is_belum_mulai',
        'effective_status',
        'status_label',
        'sisa_hari',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai'            => 'date:Y-m-d',
            'tanggal_selesai'          => 'date:Y-m-d',
            'tanggal_selesai_awal'     => 'date:Y-m-d',
            'jumlah_perpanjangan'      => 'integer',
            'diperpanjang_terakhir_at' => 'datetime',
            'ditutup_otomatis_at'      => 'datetime',
            'riwayat_perpanjangan'     => 'array',
            'finalisasi_operator_at'   => 'datetime',
            'tahun_anggaran'           => 'integer',
        ];
    }

    public function operatorFinalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalisasi_operator_by');
    }

    public function diperpanjangOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diperpanjang_oleh');
    }

    public function isFinalizedByOperator(): bool
    {
        return !is_null($this->finalisasi_operator_at);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(RkaSubmission::class, 'periode_id');
    }

    /**
     * Sinkronkan otomatis periode yang masih berstatus 'buka' namun rentang waktunya sudah berakhir.
     */
    public static function sinkronkanStatusOtomatis(): int
    {
        $today = now()->toDateString();

        return static::where('status', 'buka')
            ->whereDate('tanggal_selesai', '<', $today)
            ->update([
                'status'              => 'tutup',
                'ditutup_otomatis_at' => now(),
            ]);
    }

    /**
     * Cek apakah periode sudah melewati tanggal selesai.
     */
    public function isExpired(): bool
    {
        if (!$this->tanggal_selesai) {
            return false;
        }

        return now()->toDateString() > $this->tanggal_selesai->toDateString();
    }

    /**
     * Cek apakah periode belum memasuki tanggal mulai.
     */
    public function isBelumMulai(): bool
    {
        if (!$this->tanggal_mulai) {
            return false;
        }

        return now()->toDateString() < $this->tanggal_mulai->toDateString();
    }

    /**
     * Cek apakah periode sedang aktif: status 'buka' DAN tanggal hari ini dalam rentang.
     */
    public function isAktif(): bool
    {
        if (!$this->tanggal_mulai || !$this->tanggal_selesai) {
            return false;
        }

        $today = now()->toDateString();
        return $this->status === 'buka'
            && $today >= $this->tanggal_mulai->toDateString()
            && $today <= $this->tanggal_selesai->toDateString();
    }

    public function getIsAktifAttribute(): bool
    {
        return $this->isAktif();
    }

    public function getIsExpiredAttribute(): bool
    {
        return $this->isExpired();
    }

    public function getIsBelumMulaiAttribute(): bool
    {
        return $this->isBelumMulai();
    }

    public function getEffectiveStatusAttribute(): string
    {
        if ($this->status === 'selesai') {
            return 'selesai';
        }

        if ($this->status === 'buka') {
            if ($this->isExpired()) {
                return 'waktu_berakhir';
            }
            if ($this->isBelumMulai()) {
                return 'terjadwal';
            }
            return 'aktif';
        }

        if ($this->isExpired()) {
            return 'waktu_berakhir';
        }

        return 'tutup';
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->effective_status) {
            'aktif'          => 'Buka (Aktif)',
            'terjadwal'      => 'Terjadwal',
            'waktu_berakhir' => 'Tutup (Waktu Berakhir)',
            'tutup'          => 'Tutup Sementara',
            'selesai'        => 'Selesai (Arsip)',
            default          => ucfirst((string) $this->status),
        };
    }

    public function getSisaHariAttribute(): ?int
    {
        if (!$this->tanggal_selesai) {
            return null;
        }

        $today = Carbon::parse(now()->toDateString());
        $end = Carbon::parse($this->tanggal_selesai->toDateString());

        return (int) $today->diffInDays($end, false);
    }

    /**
     * Perpanjang batas waktu pengajuan RKA beserta pencatatan riwayatnya.
     */
    public function perpanjangWaktu(
        string $tanggalSelesaiBaru,
        ?string $alasan = null,
        ?User $aktor = null,
        bool $bukaKembali = true
    ): array {
        $oldEndDate = $this->tanggal_selesai->toDateString();
        $newEndDate = Carbon::parse($tanggalSelesaiBaru)->toDateString();
        $today = Carbon::parse(now()->toDateString());

        $tambahanHari = (int) Carbon::parse($oldEndDate)->diffInDays(Carbon::parse($newEndDate), false);
        $tambahanDariHariIni = (int) $today->diffInDays(Carbon::parse($newEndDate), false);
        $alasanBersih = $alasan !== null && trim($alasan) !== '' ? trim($alasan) : null;
        $statusSesudah = ($bukaKembali && $this->status !== 'selesai') ? 'buka' : $this->status;

        $riwayat = is_array($this->riwayat_perpanjangan) ? $this->riwayat_perpanjangan : [];
        $entry = [
            'tanggal_selesai_lama'   => $oldEndDate,
            'tanggal_selesai_baru'   => $newEndDate,
            'tambahan_hari'          => $tambahanHari,
            'tambahan_dari_hari_ini' => $tambahanDariHariIni,
            'alasan'                 => $alasanBersih,
            'diperpanjang_oleh_id'   => $aktor?->id,
            'diperpanjang_oleh_nama' => $aktor?->name,
            'diperpanjang_pada'      => now()->toDateTimeString(),
            'status_sesudah'         => $statusSesudah,
        ];
        $riwayat[] = $entry;

        $this->update([
            'tanggal_selesai_awal'     => $this->tanggal_selesai_awal?->toDateString() ?? $oldEndDate,
            'tanggal_selesai'          => $newEndDate,
            'jumlah_perpanjangan'      => ($this->jumlah_perpanjangan ?? 0) + 1,
            'alasan_perpanjangan'      => $alasanBersih,
            'diperpanjang_terakhir_at' => now(),
            'diperpanjang_oleh'        => $aktor?->id,
            'riwayat_perpanjangan'     => $riwayat,
            'status'                   => $statusSesudah,
            'ditutup_otomatis_at'      => $statusSesudah === 'buka' ? null : $this->ditutup_otomatis_at,
        ]);

        return $entry;
    }

    /**
     * Scope untuk mengambil periode yang benar-benar aktif (buka dan dalam rentang tanggal).
     */
    public function scopeBukaAktif($query)
    {
        $today = now()->toDateString();
        return $query->where('status', 'buka')
            ->whereDate('tanggal_mulai', '<=', $today)
            ->whereDate('tanggal_selesai', '>=', $today);
    }
}
