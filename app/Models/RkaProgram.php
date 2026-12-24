<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RkaProgram extends Model
{
    use HasFactory;

    protected $table = 'rka_program';

    // Daftar opsi kategori untuk Peran Kaprog (Program Keahlian)
    public const KATEGORI_KAPROG = [
        'peralatan_bahan_praktik' => 'Peralatan & Bahan Praktik Siswa',
        'ukk'                     => 'Uji Kompetensi Keahlian (UKK)',
        'lks'                     => 'Lomba Kompetensi Siswa (LKS)',
        'sarana_ruang_praktik'    => 'Sarana & Prasarana Ruang Praktik/Bengkel',
        'pemeliharaan_alat'       => 'Pemeliharaan & Perbaikan Alat Praktik',
        'ruang_guru_prodi'        => 'Ruang Guru Program Keahlian',
        'pkl_dudi'                => 'Praktik Kerja Lapangan & Kunjungan Industri (DUDI)',
        'sertifikasi_kompetensi'  => 'Sertifikasi Kompetensi Keahlian',
        'lainnya'                 => 'Lainnya',
    ];

    // Daftar opsi kategori untuk Peran Koordinator Mapel
    public const KATEGORI_MAPEL = [
        'bahan_ajar_media'        => 'Bahan Ajar & Media Pembelajaran',
        'alat_bahan_praktik_mapel'=> 'Alat & Bahan Praktik Mapel',
        'pengembangan_kurikulum'  => 'Pengembangan Kurikulum & Perangkat Ajar',
        'pelatihan_guru_mapel'    => 'Pelatihan & Peningkatan Kompetensi Guru Mapel',
        'kegiatan_event_mapel'    => 'Kegiatan & Event Mapel',
        'sertifikasi_penilaian'   => 'Sertifikasi & Penilaian Terstandar',
        'lainnya'                 => 'Lainnya',
    ];

    // Daftar opsi kategori untuk Peran Waka
    public const KATEGORI_WAKA = [
        'kegiatan_kesiswaan'      => 'Kegiatan Kesiswaan & Ekstrakurikuler',
        'pengembangan_sekolah'    => 'Pengembangan & Inovasi Sekolah',
        'humas_kemitraan'         => 'Humas & Kemitraan DUDI',
        'sarana_prasarana_umum'   => 'Sarana & Prasarana Umum',
        'lainnya'                 => 'Lainnya',
    ];

    protected $fillable = [
        'rka_submission_id',
        'kategori_program',
        'kategori_lainnya',
        'nama_program',
        'urutan',
        'estimasi_waktu',
        'dikunci_pengaju',
    ];

    protected $appends = [
        'kategori_label',
    ];

    protected function casts(): array
    {
        return [
            'urutan'          => 'integer',
            'estimasi_waktu'  => 'array',
            'dikunci_pengaju' => 'boolean',
        ];
    }

    public function isTerkunciPengaju(): bool
    {
        return (bool) $this->dikunci_pengaju;
    }

    /**
     * Dapatkan daftar kategori valid berdasarkan user
     */
    public static function getKategoriOptions(\App\Models\User $user): array
    {
        if ($user->isKaprog()) {
            return self::KATEGORI_KAPROG;
        }
        if ($user->isKoordinatorMapel()) {
            return self::KATEGORI_MAPEL;
        }
        if ($user->isWaka()) {
            return self::KATEGORI_WAKA;
        }
        return array_merge(self::KATEGORI_KAPROG, self::KATEGORI_MAPEL, self::KATEGORI_WAKA);
    }

    /**
     * Accessor label kategori yang dapat dibaca manusia (termasuk isi kategori_lainnya jika memilih 'lainnya')
     */
    public function getKategoriLabelAttribute(): string
    {
        if (!$this->kategori_program) {
            return '-';
        }

        if ($this->kategori_program === 'lainnya') {
            return $this->kategori_lainnya ? "Lainnya ({$this->kategori_lainnya})" : 'Lainnya';
        }

        $all = array_merge(self::KATEGORI_KAPROG, self::KATEGORI_MAPEL, self::KATEGORI_WAKA);
        return $all[$this->kategori_program] ?? $this->kategori_program;
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(RkaSubmission::class, 'rka_submission_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(RkaItem::class, 'rka_program_id');
    }
}
