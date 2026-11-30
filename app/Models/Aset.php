<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Aset extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'aset';

    protected $fillable = [
        'kode_aset',
        'kode_barang',
        'nomor_register',
        'nama_aset',
        'kategori',
        'jenis_aset',
        'merk',
        'merek_tipe',
        'spesifikasi',
        'program_keahlian_id',
        'ruangan_id',
        'penanggung_jawab',
        'ba',
        'jumlah',
        'jumlah_kemasan',
        'satuan_kemasan',
        'isi_per_kemasan',
        'satuan',
        'kondisi',
        'kondisi_barang',
        'catatan_lapangan',
        'keterangan',
        'status',
        'tahun_pengadaan',
        'tanggal_perolehan',
        'sumber_dana',
        'cara_perolehan',
        'seri',
        'harga_perolehan',
        'harga_satuan_perolehan',
        'harga_kemasan',
        'nilai_perolehan',
        'foto',
        'dokumentasi',
        'qr_code',
        'tanggal_kadaluarsa',
        'batas_stok_minimum',
    ];

    protected $casts = [
        'harga_satuan_perolehan' => 'decimal:2',
        'harga_kemasan'          => 'decimal:2',
        'nilai_perolehan'        => 'decimal:2',
        'harga_perolehan'        => 'decimal:2',
        'tanggal_perolehan'      => 'date:Y-m-d',
        'jumlah'                 => 'integer',
        'jumlah_kemasan'         => 'integer',
        'isi_per_kemasan'        => 'integer',
    ];

    protected $appends = [
        'dokumentasi_url',
    ];

    protected static function booted(): void
    {
        static::creating(function (Aset $aset) {
            $isHabisPakai = ($aset->jenis_aset === 'Barang Habis Pakai');

            if (!$isHabisPakai) {
                // 1. Jika kode_barang kosong, cari apakah nama_aset yang sama sudah memiliki kode_barang
                if (!$aset->kode_barang && $aset->nama_aset) {
                    $existing = static::where('nama_aset', $aset->nama_aset)
                                      ->whereNotNull('kode_barang')
                                      ->where('kode_barang', '!=', '')
                                      ->first();
                    if ($existing) {
                        $aset->kode_barang = $existing->kode_barang;
                    }
                }

                // 2. Jika masih belum ada kode_barang, generate kode_barang bervariasi sesuai klasifikasi standar
                if (!$aset->kode_barang) {
                    $aset->kode_barang = static::generateVariedKodeBarang($aset->kategori, $aset->nama_aset);
                }

                // 3. Register per 1 item fisik: hitung nomor_register berurutan untuk kode_barang ini
                if (!$aset->nomor_register) {
                    $rawRegs = static::where('kode_barang', $aset->kode_barang)
                                      ->whereNotNull('nomor_register')
                                      ->where('nomor_register', '!=', '')
                                      ->pluck('nomor_register');

                    $maxNum = 0;
                    foreach ($rawRegs as $r) {
                        if (preg_match('/(\d+)\s*$/', trim($r), $m)) {
                            $maxNum = max($maxNum, (int)$m[1]);
                        } else if (is_numeric(trim($r))) {
                            $maxNum = max($maxNum, (int)trim($r));
                        }
                    }
                    $nextNum = $maxNum + 1;
                    $aset->nomor_register = str_pad($nextNum, 4, '0', STR_PAD_LEFT);
                } else if (is_numeric($aset->nomor_register)) {
                    $aset->nomor_register = str_pad((int) $aset->nomor_register, 4, '0', STR_PAD_LEFT);
                }

                // 4. Bentuk kode_aset unik per unit fisik: kode_barang.nomor_register
                if (!$aset->kode_aset && $aset->kode_barang && $aset->nomor_register) {
                    $aset->kode_aset = $aset->kode_barang . '.' . $aset->nomor_register;
                }

                // Otomatis generate QR code (hanya untuk aset Modal)
                if (!$aset->qr_code && $aset->kode_aset) {
                    $aset->qr_code = 'QR-' . $aset->kode_aset;
                }
            } else {
                // Barang Habis Pakai: tidak menggunakan kode apapun dan tidak menggunakan QR code
                $aset->kode_barang = null;
                $aset->kode_aset = null;
                $aset->nomor_register = null;
                $aset->qr_code = null;
            }
        });

        static::saving(function (Aset $aset) {
            $isHabisPakai = ($aset->jenis_aset === 'Barang Habis Pakai');

            if ($isHabisPakai) {
                // Pastikan tidak ada kode atau QR untuk barang habis pakai
                $aset->kode_barang = null;
                $aset->kode_aset = null;
                $aset->nomor_register = null;
                $aset->qr_code = null;
            } else {
                // Sinkronkan kode_aset untuk aset modal jika kode_barang dan nomor_register ada
                if ($aset->kode_barang && $aset->nomor_register) {
                    if (is_numeric($aset->nomor_register)) {
                        $aset->nomor_register = str_pad((int) $aset->nomor_register, 4, '0', STR_PAD_LEFT);
                    }
                    if (!$aset->kode_aset) {
                        $aset->kode_aset = $aset->kode_barang . '.' . $aset->nomor_register;
                    }
                }

                if (!$aset->qr_code && $aset->kode_aset) {
                    $aset->qr_code = 'QR-' . $aset->kode_aset;
                }
            }

            // 1. Kalkulasi otomatis nilai_perolehan jika harga_satuan_perolehan dan jumlah ada
            if ($aset->harga_satuan_perolehan !== null && $aset->jumlah !== null) {
                $aset->nilai_perolehan = (float) $aset->harga_satuan_perolehan * (int) $aset->jumlah;
            } elseif ($aset->harga_perolehan !== null && $aset->jumlah !== null && $aset->nilai_perolehan === null) {
                $aset->nilai_perolehan = (float) $aset->harga_perolehan * (int) $aset->jumlah;
            }

            // 2. Sinkronisasi dua arah kondisi_barang (KIB) <=> kondisi (lama)
            if ($aset->isDirty('kondisi_barang') && $aset->kondisi_barang) {
                $mapToOld = [
                    'Baik'         => 'baik',
                    'Rusak Ringan' => 'rusak_ringan',
                    'Rusak Berat'  => 'rusak_berat',
                ];
                $aset->kondisi = $mapToOld[$aset->kondisi_barang] ?? 'baik';
            } elseif ($aset->isDirty('kondisi') && $aset->kondisi && !$aset->isDirty('kondisi_barang')) {
                $mapToKib = [
                    'baik'         => 'Baik',
                    'rusak_ringan' => 'Rusak Ringan',
                    'rusak_berat'  => 'Rusak Berat',
                ];
                $aset->kondisi_barang = $mapToKib[$aset->kondisi] ?? 'Baik';
            }
        });

        static::deleting(function (Aset $aset) {
            if ($aset->jenis_aset === 'Barang Habis Pakai') {
                \App\Models\PenerimaanBhp::where('aset_id', $aset->id)->delete();
                \App\Models\PengeluaranBhp::where('aset_id', $aset->id)->delete();
            }
        });
    }

    public function getDokumentasiUrlAttribute(): ?string
    {
        $path = $this->dokumentasi ?: $this->foto;
        if (!$path) {
            return null;
        }

        $path = str_replace('\\', '/', trim($path));

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        if (str_starts_with($path, '/storage/')) {
            return $path;
        }

        if (str_starts_with($path, 'storage/')) {
            return '/' . $path;
        }

        return '/storage/' . ltrim($path, '/');
    }

    public function programKeahlian(): BelongsTo
    {
        return $this->belongsTo(ProgramKeahlian::class, 'program_keahlian_id');
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class);
    }

    public function pemeliharaans(): HasMany
    {
        return $this->hasMany(Pemeliharaan::class);
    }

    public function penerimaanBhp(): HasMany
    {
        return $this->hasMany(PenerimaanBhp::class, 'aset_id')->orderBy('tanggal_masuk', 'asc');
    }

    public function pengeluaranBhp(): HasMany
    {
        return $this->hasMany(PengeluaranBhp::class, 'aset_id')->orderBy('tanggal_keluar', 'asc');
    }


    public function laporanKerusakans(): HasMany
    {
        return $this->hasMany(LaporanKerusakan::class);
    }

    public function distribusiAsets(): HasMany
    {
        return $this->hasMany(DistribusiAset::class);
    }

    public function penghapusanAsets(): HasMany
    {
        return $this->hasMany(PenghapusanAset::class);
    }

    public function peminjamans(): HasMany
    {
        return $this->hasMany(Peminjaman::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'kode_aset',
                'kode_barang',
                'nomor_register',
                'nama_aset',
                'kategori',
                'program_keahlian_id',
                'ruangan_id',
                'penanggung_jawab',
                'kondisi_barang',
                'kondisi',
                'status',
                'nilai_perolehan',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn (string $eventName) => "Aset telah di-{$eventName}");
    }

    /**
     * Daftar variasi klasifikasi kode KIB (Bidang.Kelompok.Objek) dengan angka-angka yang bervariasi.
     */
    public static function getCategoryCodeCandidates(?string $kategori, ?string $namaAset = null): array
    {
        $nama = strtolower($namaAset ?? '');
        $kat = strtolower($kategori ?? '');

        // 1. ELEKTRONIK & IT (Komputer, Display, Sound, Jaringan, Komunikasi)
        if (str_contains($kat, 'elektronik') || str_contains($kat, 'komputer') || str_contains($kat, 'teknologi') || preg_match('/\b(it|tik)\b/i', $kat)) {
            if (str_contains($nama, 'laptop') || str_contains($nama, 'notebook') || str_contains($nama, 'macbook')) {
                return [
                    ['prefix' => '3.05.02.06', 'start' => 12],
                    ['prefix' => '3.05.01.05', 'start' => 3],
                    ['prefix' => '3.05.02.01', 'start' => 24],
                    ['prefix' => '3.05.03.04', 'start' => 35],
                ];
            }
            if (str_contains($nama, 'pc') || str_contains($nama, 'komputer') || str_contains($nama, 'desktop') || str_contains($nama, 'all in one') || str_contains($nama, 'aio') || str_contains($nama, 'imac')) {
                return [
                    ['prefix' => '3.05.01.04', 'start' => 8],
                    ['prefix' => '3.05.01.05', 'start' => 2],
                    ['prefix' => '3.05.02.05', 'start' => 18],
                    ['prefix' => '3.05.02.02', 'start' => 27],
                ];
            }
            if (str_contains($nama, 'server') || str_contains($nama, 'rack') || str_contains($nama, 'nas')) {
                return [
                    ['prefix' => '3.05.01.01', 'start' => 5],
                    ['prefix' => '3.05.03.01', 'start' => 14],
                    ['prefix' => '3.06.02.04', 'start' => 23],
                ];
            }
            if (str_contains($nama, 'router') || str_contains($nama, 'switch') || str_contains($nama, 'hub') || str_contains($nama, 'access point') || str_contains($nama, 'mikrotik') || str_contains($nama, 'jaringan') || str_contains($nama, 'lan')) {
                return [
                    ['prefix' => '3.05.03.02', 'start' => 7],
                    ['prefix' => '3.05.03.01', 'start' => 21],
                    ['prefix' => '3.06.02.04', 'start' => 11],
                    ['prefix' => '3.05.01.07', 'start' => 32],
                ];
            }
            if (str_contains($nama, 'printer') || str_contains($nama, 'plotter') || str_contains($nama, 'cetak')) {
                return [
                    ['prefix' => '3.05.02.01', 'start' => 4],
                    ['prefix' => '3.05.01.06', 'start' => 16],
                    ['prefix' => '3.05.02.02', 'start' => 25],
                ];
            }
            if (str_contains($nama, 'scanner') || str_contains($nama, 'fotocopy') || str_contains($nama, 'mesin foto')) {
                return [
                    ['prefix' => '3.05.02.02', 'start' => 9],
                    ['prefix' => '3.05.01.07', 'start' => 18],
                    ['prefix' => '3.05.02.06', 'start' => 29],
                ];
            }
            if (str_contains($nama, 'proyektor') || str_contains($nama, 'projector') || str_contains($nama, 'infocus') || str_contains($nama, 'screen') || str_contains($nama, 'layar proyektor')) {
                return [
                    ['prefix' => '3.06.01.02', 'start' => 6],
                    ['prefix' => '3.06.01.03', 'start' => 15],
                    ['prefix' => '3.05.02.04', 'start' => 28],
                ];
            }
            if (str_contains($nama, 'tv') || str_contains($nama, 'televisi') || str_contains($nama, 'display') || str_contains($nama, 'monitor') || str_contains($nama, 'smart tv')) {
                return [
                    ['prefix' => '3.06.01.07', 'start' => 8],
                    ['prefix' => '3.05.02.05', 'start' => 22],
                    ['prefix' => '3.06.01.02', 'start' => 35],
                ];
            }
            if (str_contains($nama, 'kamera') || str_contains($nama, 'camera') || str_contains($nama, 'dslr') || str_contains($nama, 'mirrorless') || str_contains($nama, 'handycam') || str_contains($nama, 'camcorder') || str_contains($nama, 'video')) {
                return [
                    ['prefix' => '3.06.01.04', 'start' => 5],
                    ['prefix' => '3.06.02.03', 'start' => 12],
                    ['prefix' => '3.06.01.08', 'start' => 26],
                ];
            }
            if (str_contains($nama, 'cctv') || str_contains($nama, 'webcam') || str_contains($nama, 'ip cam')) {
                return [
                    ['prefix' => '3.06.02.03', 'start' => 7],
                    ['prefix' => '3.05.03.03', 'start' => 19],
                    ['prefix' => '3.06.01.08', 'start' => 31],
                ];
            }
            if (str_contains($nama, 'sound') || str_contains($nama, 'speaker') || str_contains($nama, 'audio') || str_contains($nama, 'mixer') || str_contains($nama, 'amplifier')) {
                return [
                    ['prefix' => '3.06.01.05', 'start' => 11],
                    ['prefix' => '3.06.01.01', 'start' => 26],
                    ['prefix' => '3.06.02.02', 'start' => 37],
                ];
            }
            if (str_contains($nama, 'mic') || str_contains($nama, 'microphone') || str_contains($nama, 'wireless mic')) {
                return [
                    ['prefix' => '3.06.01.06', 'start' => 4],
                    ['prefix' => '3.06.01.01', 'start' => 18],
                    ['prefix' => '3.06.02.01', 'start' => 29],
                ];
            }
            if (str_contains($nama, 'ac') || str_contains($nama, 'air conditioner') || str_contains($nama, 'pendingin')) {
                return [
                    ['prefix' => '3.05.02.04', 'start' => 14],
                    ['prefix' => '3.05.02.01', 'start' => 28],
                    ['prefix' => '3.05.01.09', 'start' => 42],
                ];
            }
            if (str_contains($nama, 'kipas') || str_contains($nama, 'fan') || str_contains($nama, 'blower') || str_contains($nama, 'exhaust')) {
                return [
                    ['prefix' => '3.05.02.04', 'start' => 7],
                    ['prefix' => '3.05.02.03', 'start' => 16],
                    ['prefix' => '3.05.01.08', 'start' => 25],
                ];
            }
            if (str_contains($nama, 'ups') || str_contains($nama, 'stabilizer') || str_contains($nama, 'accu') || str_contains($nama, 'baterai')) {
                return [
                    ['prefix' => '3.05.01.08', 'start' => 5],
                    ['prefix' => '3.05.03.04', 'start' => 12],
                    ['prefix' => '3.03.02.05', 'start' => 23],
                ];
            }
            return [
                ['prefix' => '3.05.02.08', 'start' => 11],
                ['prefix' => '3.06.01.09', 'start' => 24],
                ['prefix' => '3.05.03.05', 'start' => 37],
                ['prefix' => '3.05.01.05', 'start' => 49],
            ];
        }

        // 2. FURNITUR & MEBEL
        if (str_contains($kat, 'furnitur') || str_contains($kat, 'mebel')) {
            if (str_contains($nama, 'kursi') || str_contains($nama, 'chair') || str_contains($nama, 'bangku') || str_contains($nama, 'sofa')) {
                return [
                    ['prefix' => '3.05.01.03', 'start' => 4],
                    ['prefix' => '3.05.01.04', 'start' => 16],
                    ['prefix' => '3.05.02.01', 'start' => 28],
                    ['prefix' => '3.05.02.06', 'start' => 43],
                ];
            }
            if (str_contains($nama, 'meja') || str_contains($nama, 'desk') || str_contains($nama, 'table')) {
                return [
                    ['prefix' => '3.05.01.02', 'start' => 6],
                    ['prefix' => '3.05.01.04', 'start' => 19],
                    ['prefix' => '3.05.02.02', 'start' => 32],
                    ['prefix' => '3.05.02.05', 'start' => 47],
                ];
            }
            if (str_contains($nama, 'lemari') || str_contains($nama, 'rak') || str_contains($nama, 'filing') || str_contains($nama, 'brankas') || str_contains($nama, 'etalase')) {
                return [
                    ['prefix' => '3.05.01.06', 'start' => 8],
                    ['prefix' => '3.05.01.04', 'start' => 25],
                    ['prefix' => '3.05.02.03', 'start' => 41],
                    ['prefix' => '3.05.01.07', 'start' => 58],
                ];
            }
            if (str_contains($nama, 'papan') || str_contains($nama, 'whiteboard') || str_contains($nama, 'blackboard') || str_contains($nama, 'softboard')) {
                return [
                    ['prefix' => '3.05.01.08', 'start' => 5],
                    ['prefix' => '3.05.01.01', 'start' => 17],
                    ['prefix' => '3.05.02.05', 'start' => 33],
                ];
            }
            if (str_contains($nama, 'podium') || str_contains($nama, 'mimbar') || str_contains($nama, 'partisi') || str_contains($nama, 'sekat')) {
                return [
                    ['prefix' => '3.05.01.09', 'start' => 3],
                    ['prefix' => '3.05.01.04', 'start' => 21],
                    ['prefix' => '3.05.02.07', 'start' => 36],
                ];
            }
            return [
                ['prefix' => '3.05.01.04', 'start' => 7],
                ['prefix' => '3.05.02.01', 'start' => 22],
                ['prefix' => '3.05.01.02', 'start' => 38],
            ];
        }

        // 3. KENDARAAN & ANGKUTAN
        if (str_contains($kat, 'kendaraan') || str_contains($kat, 'transportasi') || str_contains($kat, 'angkutan')) {
            if (str_contains($nama, 'motor') || str_contains($nama, 'roda dua') || str_contains($nama, 'matic') || str_contains($nama, 'bebek')) {
                return [
                    ['prefix' => '3.02.01.04', 'start' => 6],
                    ['prefix' => '3.02.01.05', 'start' => 18],
                    ['prefix' => '3.02.01.02', 'start' => 31],
                ];
            }
            if (str_contains($nama, 'mobil') || str_contains($nama, 'bus') || str_contains($nama, 'minibus') || str_contains($nama, 'roda empat') || str_contains($nama, 'truk')) {
                return [
                    ['prefix' => '3.02.01.01', 'start' => 4],
                    ['prefix' => '3.02.01.02', 'start' => 12],
                    ['prefix' => '3.02.01.03', 'start' => 24],
                ];
            }
            if (str_contains($nama, 'sepeda') || str_contains($nama, 'onthel') || str_contains($nama, 'gowes')) {
                return [
                    ['prefix' => '3.02.02.01', 'start' => 5],
                    ['prefix' => '3.02.02.02', 'start' => 16],
                ];
            }
            return [
                ['prefix' => '3.02.01.02', 'start' => 8],
                ['prefix' => '3.02.01.04', 'start' => 23],
            ];
        }

        // 4. PERLENGKAPAN, ALAT BENGKEL & PRAKTIK
        if (str_contains($kat, 'perlengkapan') || str_contains($kat, 'peralatan') || str_contains($kat, 'bengkel') || str_contains($kat, 'praktik')) {
            if (str_contains($nama, 'bubut') || str_contains($nama, 'cnc') || str_contains($nama, 'milling')) {
                return [
                    ['prefix' => '3.03.01.02', 'start' => 7],
                    ['prefix' => '3.03.01.01', 'start' => 19],
                    ['prefix' => '3.03.02.04', 'start' => 32],
                ];
            }
            if (str_contains($nama, 'las') || str_contains($nama, 'inverter') || str_contains($nama, 'trafo')) {
                return [
                    ['prefix' => '3.03.01.03', 'start' => 6],
                    ['prefix' => '3.03.02.01', 'start' => 18],
                    ['prefix' => '3.03.01.06', 'start' => 31],
                ];
            }
            if (str_contains($nama, 'bor') || str_contains($nama, 'gerinda') || str_contains($nama, 'pasah') || str_contains($nama, 'potong') || str_contains($nama, 'drill')) {
                return [
                    ['prefix' => '3.03.01.04', 'start' => 5],
                    ['prefix' => '3.03.02.03', 'start' => 21],
                    ['prefix' => '3.03.01.01', 'start' => 34],
                ];
            }
            if (str_contains($nama, 'genset') || str_contains($nama, 'generator') || str_contains($nama, 'diesel')) {
                return [
                    ['prefix' => '3.03.02.01', 'start' => 4],
                    ['prefix' => '3.03.02.02', 'start' => 15],
                    ['prefix' => '3.03.01.08', 'start' => 28],
                ];
            }
            if (str_contains($nama, 'tool') || str_contains($nama, 'kunci') || str_contains($nama, 'perkakas') || str_contains($nama, 'tang') || str_contains($nama, 'palu') || str_contains($nama, 'obeng')) {
                return [
                    ['prefix' => '3.03.03.01', 'start' => 12],
                    ['prefix' => '3.03.03.02', 'start' => 27],
                    ['prefix' => '3.03.01.07', 'start' => 41],
                ];
            }
            if (str_contains($nama, 'olahraga') || str_contains($nama, 'bola') || str_contains($nama, 'basket') || str_contains($nama, 'futsal') || str_contains($nama, 'voli') || str_contains($nama, 'raket') || str_contains($nama, 'matras') || str_contains($nama, 'tenis')) {
                return [
                    ['prefix' => '3.07.02.01', 'start' => 8],
                    ['prefix' => '3.07.02.02', 'start' => 23],
                    ['prefix' => '3.05.01.03', 'start' => 39],
                ];
            }
            if (str_contains($nama, 'musik') || str_contains($nama, 'gitar') || str_contains($nama, 'piano') || str_contains($nama, 'keyboard') || str_contains($nama, 'drum') || str_contains($nama, 'gamelan') || str_contains($nama, 'bass')) {
                return [
                    ['prefix' => '3.06.03.02', 'start' => 6],
                    ['prefix' => '3.06.03.01', 'start' => 19],
                    ['prefix' => '3.06.03.03', 'start' => 34],
                ];
            }
            if (str_contains($nama, 'vacuum') || str_contains($nama, 'sapu') || str_contains($nama, 'pel') || str_contains($nama, 'kebersihan') || str_contains($nama, 'polisher')) {
                return [
                    ['prefix' => '3.05.02.03', 'start' => 9],
                    ['prefix' => '3.05.02.04', 'start' => 22],
                    ['prefix' => '3.05.01.08', 'start' => 37],
                ];
            }
            if (str_contains($nama, 'dispenser') || str_contains($nama, 'kulkas') || str_contains($nama, 'lemari es') || str_contains($nama, 'kompor') || str_contains($nama, 'dapur')) {
                return [
                    ['prefix' => '3.05.02.02', 'start' => 8],
                    ['prefix' => '3.05.02.01', 'start' => 25],
                    ['prefix' => '3.05.02.06', 'start' => 41],
                ];
            }
            if (str_contains($nama, 'lab') || str_contains($nama, 'mikroskop') || str_contains($nama, 'neraca') || str_contains($nama, 'praktikum') || str_contains($nama, 'ipa') || str_contains($nama, 'biologi') || str_contains($nama, 'kimia') || str_contains($nama, 'fisika')) {
                return [
                    ['prefix' => '3.08.01.02', 'start' => 7],
                    ['prefix' => '3.08.01.04', 'start' => 21],
                    ['prefix' => '3.08.02.01', 'start' => 38],
                ];
            }
            return [
                ['prefix' => '3.03.01.02', 'start' => 9],
                ['prefix' => '3.07.02.01', 'start' => 24],
                ['prefix' => '3.06.03.02', 'start' => 39],
                ['prefix' => '3.05.02.03', 'start' => 51],
            ];
        }

        // 5. BANGUNAN & GEDUNG
        if (str_contains($kat, 'bangunan') || str_contains($kat, 'gedung')) {
            return [
                ['prefix' => '4.01.01.01', 'start' => 4],
                ['prefix' => '4.01.01.02', 'start' => 15],
                ['prefix' => '4.01.02.01', 'start' => 27],
                ['prefix' => '4.01.01.05', 'start' => 41],
            ];
        }

        // 6. TANAH & LAHAN
        if (str_contains($kat, 'tanah') || str_contains($kat, 'lahan')) {
            return [
                ['prefix' => '2.01.01.01', 'start' => 2],
                ['prefix' => '2.01.02.01', 'start' => 9],
                ['prefix' => '2.01.01.03', 'start' => 17],
            ];
        }

        // DEFAULT JIKA KATEGORI LAINNYA
        return [
            ['prefix' => '3.08.01.01', 'start' => 11],
            ['prefix' => '3.05.02.08', 'start' => 24],
            ['prefix' => '3.06.01.09', 'start' => 38],
            ['prefix' => '3.03.02.07', 'start' => 53],
        ];
    }

    /**
     * Generate kode barang bervariasi sesuai klasifikasi standar aset / KIB.
     */
    public static function generateVariedKodeBarang(?string $kategori, ?string $namaAset = null): string
    {
        $candidates = static::getCategoryCodeCandidates($kategori, $namaAset);
        $seed = abs(crc32(($namaAset ?? '') . ($kategori ?? '')));
        $selected = $candidates[$seed % count($candidates)];
        $prefix = $selected['prefix'];

        // Cari sequence terakhir yang menggunakan prefix ini di DB
        $existing = static::where('kode_barang', 'like', $prefix . '.%')
            ->pluck('kode_barang');

        $usedNums = [];
        foreach ($existing as $kb) {
            $parts = explode('.', $kb);
            $usedNums[] = (int) end($parts);
        }

        $seq = $selected['start'];
        while (in_array($seq, $usedNums)) {
            $seq++;
        }

        return $prefix . '.' . str_pad($seq, 3, '0', STR_PAD_LEFT);
    }
}