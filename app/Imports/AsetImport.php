<?php

namespace App\Imports;

use App\Models\Aset;
use App\Models\AsetImportLog;
use App\Models\Ruangan;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithBatchInserts;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\BeforeSheet;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Validators\Failure;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use Throwable;

class AsetImport extends StringValueBinder implements 
    ToModel, 
    WithHeadingRow, 
    WithChunkReading, 
    WithBatchInserts, 
    WithCustomValueBinder,
    WithEvents,
    SkipsOnError, 
    SkipsOnFailure
{
    protected int $importLogId;
    protected ?int $userId;
    protected ?int $programKeahlianId;
    protected array $columnMapping;
    protected array $defaultValues;
    protected int $headerRowIndex;
    protected int $currentRow = 1;
    protected array $allFailures = [];
    protected int $totalProcessed = 0;
    protected int $successCount = 0;
    protected int $failedCount = 0;

    /**
     * Cache memori untuk urutan nomor register per kode_barang
     */
    protected array $lastRegisterTracker = [];

    /**
     * Cache memori untuk lookup ruangan
     */
    protected array $ruanganCache = [];

    /**
     * Gambar fisik yang diekstrak dari cell Excel
     */
    protected array $drawingImages = [];

    public function registerEvents(): array
    {
        return [
            BeforeSheet::class => function (BeforeSheet $event) {
                try {
                    $sheet = $event->sheet->getDelegate();
                    $drawings = $sheet->getDrawingCollection();
                    foreach ($drawings as $drawing) {
                        $coordinates = $drawing->getCoordinates();
                        if (preg_match('/(\d+)/', $coordinates, $m)) {
                            $rowNum = (int) $m[1];
                            if ($drawing instanceof \PhpOffice\PhpSpreadsheet\Worksheet\Drawing) {
                                $sourcePath = $drawing->getPath();
                                if (file_exists($sourcePath)) {
                                    $ext = $drawing->getExtension() ?: 'jpg';
                                    $filename = 'dokumentasi_aset/excel_' . uniqid() . '.' . $ext;
                                    Storage::disk('public')->put($filename, file_get_contents($sourcePath));
                                    $this->drawingImages[$rowNum] = $filename;
                                }
                            } elseif ($drawing instanceof \PhpOffice\PhpSpreadsheet\Worksheet\MemoryDrawing) {
                                ob_start();
                                call_user_func($drawing->getRenderingFunction(), $drawing->getImageResource());
                                $contents = ob_get_contents();
                                ob_end_clean();
                                if (!empty($contents)) {
                                    $filename = 'dokumentasi_aset/excel_' . uniqid() . '.png';
                                    Storage::disk('public')->put($filename, $contents);
                                    $this->drawingImages[$rowNum] = $filename;
                                }
                            }
                        }
                    }
                } catch (\Throwable $e) {
                    // Abaikan jika sheet tidak memiliki drawing atau drawing unreadable
                }
            },
        ];
    }

    public function __construct(
        int $importLogId, 
        ?int $userId = null, 
        ?int $programKeahlianId = null,
        array $columnMapping = [],
        array $defaultValues = [],
        int $headerRowIndex = 1
    ) {
        $this->importLogId = $importLogId;
        $this->userId = $userId;
        $this->programKeahlianId = $programKeahlianId ?? 1;
        $this->columnMapping = $columnMapping;
        $this->defaultValues = $defaultValues;
        $this->headerRowIndex = $headerRowIndex > 0 ? $headerRowIndex : 1;
        $this->currentRow = $this->headerRowIndex;
    }

    public function headingRow(): int
    {
        return $this->headerRowIndex;
    }

    /**
     * Helper untuk mengambil nilai kolom berdasarkan mapping atau fallback array
     */
    protected function getMappedValue(array $row, ?string $mappedHeader, $default = null)
    {
        if (empty($mappedHeader)) {
            return $default;
        }

        // 1. Direct match in row array
        if (array_key_exists($mappedHeader, $row) && $row[$mappedHeader] !== null && $row[$mappedHeader] !== '') {
            return is_string($row[$mappedHeader]) ? trim($row[$mappedHeader]) : $row[$mappedHeader];
        }

        // 2. Slugified match (misal: "Nama Barang" -> "nama_barang")
        $slugKey = Str::slug($mappedHeader, '_');
        if (array_key_exists($slugKey, $row) && $row[$slugKey] !== null && $row[$slugKey] !== '') {
            return is_string($row[$slugKey]) ? trim($row[$slugKey]) : $row[$slugKey];
        }

        // 3. Lowercase alphanumeric stripped match
        $cleanTarget = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $mappedHeader));
        foreach ($row as $k => $v) {
            $cleanK = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', (string)$k));
            if ($cleanK === $cleanTarget && $v !== null && $v !== '') {
                return is_string($v) ? trim($v) : $v;
            }
        }

        return $default;
    }

    /**
     * Proses per baris data Excel
     */
    public function model(array $row): \Illuminate\Database\Eloquent\Model|array|null
    {
        $this->currentRow++;
        $rowNumber = $this->currentRow;

        // Lewati baris kosong
        if (empty(array_filter($row, fn($val) => $val !== null && trim((string)$val) !== ''))) {
            return null;
        }

        $hasMapping = !empty($this->columnMapping);

        if ($hasMapping) {
            $namaBarang       = $this->getMappedValue($row, $this->columnMapping['nama_aset'] ?? $this->columnMapping['nama_barang'] ?? null);
            $kodeBarang       = $this->getMappedValue($row, $this->columnMapping['kode_barang'] ?? null);
            $noRegister       = $this->getMappedValue($row, $this->columnMapping['nomor_register'] ?? null);
            $merekTipe        = $this->getMappedValue($row, $this->columnMapping['merek_tipe'] ?? $this->columnMapping['merek'] ?? null);
            $spesifikasi      = $this->getMappedValue($row, $this->columnMapping['spesifikasi'] ?? null);
            $rawKategori      = $this->getMappedValue($row, $this->columnMapping['kategori'] ?? null, $this->defaultValues['kategori'] ?? null);
            $rawJenis         = $this->getMappedValue($row, $this->columnMapping['jenis_aset'] ?? $this->columnMapping['jenis'] ?? null, $this->defaultValues['jenis_aset'] ?? $this->defaultValues['jenis'] ?? 'Modal');
            $rawJumlah        = $this->getMappedValue($row, $this->columnMapping['jumlah'] ?? null, $this->defaultValues['jumlah'] ?? 1);
            $satuan           = $this->getMappedValue($row, $this->columnMapping['satuan'] ?? null, $this->defaultValues['satuan'] ?? null);
            $rawHarga         = $this->getMappedValue($row, $this->columnMapping['harga_satuan_perolehan'] ?? $this->columnMapping['harga_satuan'] ?? null);
            $caraPerolehan    = $this->getMappedValue($row, $this->columnMapping['cara_perolehan'] ?? null, $this->defaultValues['cara_perolehan'] ?? null);
            $rawTanggal       = $this->getMappedValue($row, $this->columnMapping['tanggal_perolehan'] ?? null);
            $rawTahun         = $this->getMappedValue($row, $this->columnMapping['tahun_pengadaan'] ?? null, $this->defaultValues['tahun_pengadaan'] ?? null);
            $ba               = $this->getMappedValue($row, $this->columnMapping['ba'] ?? $this->columnMapping['no_ba_penerimaan'] ?? null);
            $namaRuangan      = $this->getMappedValue($row, $this->columnMapping['nama_ruangan'] ?? $this->columnMapping['ruangan'] ?? null);
            $penanggungJawab  = $this->getMappedValue($row, $this->columnMapping['penanggung_jawab'] ?? null, $this->defaultValues['penanggung_jawab'] ?? null);
            $kondisiInput     = $this->getMappedValue($row, $this->columnMapping['kondisi_barang'] ?? $this->columnMapping['kondisi'] ?? null, $this->defaultValues['kondisi_barang'] ?? $this->defaultValues['kondisi'] ?? 'Baik');
            $catatanLapangan  = $this->getMappedValue($row, $this->columnMapping['catatan_lapangan'] ?? $this->columnMapping['catatan_kondisi_lapangan'] ?? null);
            $keterangan       = $this->getMappedValue($row, $this->columnMapping['keterangan'] ?? null);
            $rawKadaluarsa    = $this->getMappedValue($row, $this->columnMapping['tanggal_kadaluarsa'] ?? null);
            $rawBatasStok     = $this->getMappedValue($row, $this->columnMapping['batas_stok_minimum'] ?? null);
            $rawDokumentasi   = $this->getMappedValue($row, $this->columnMapping['dokumentasi'] ?? null);
        } else {
            // Normalisasi otomatis backward-compatible dari header bawaan Excel
            $normalized = [];
            foreach ($row as $k => $v) {
                $key = strtolower(trim(str_replace([' ', '/', '-', '_', '(', ')'], '', (string)$k)));
                $normalized[$key] = is_string($v) ? trim($v) : $v;
            }

            $namaBarang       = $normalized['namabarang'] ?? $normalized['namaaset'] ?? $normalized['uraian'] ?? null;
            $kodeBarang       = $normalized['kodebarang'] ?? $normalized['kdbarang'] ?? $normalized['kode'] ?? $normalized['sku'] ?? null;
            $noRegister       = $normalized['nomorregister'] ?? $normalized['noregister'] ?? $normalized['register'] ?? null;
            $merekTipe        = $normalized['merektipe'] ?? $normalized['merek'] ?? $normalized['merk'] ?? $normalized['tipe'] ?? null;
            $spesifikasi      = $normalized['spesifikasi'] ?? $normalized['spek'] ?? $normalized['ukuran'] ?? null;
            $rawKategori      = $normalized['kategori'] ?? $normalized['kelompok'] ?? null;
            $rawJenis         = $normalized['jenisaset'] ?? $normalized['jenis'] ?? 'Modal';
            $rawJumlah        = $normalized['jumlah'] ?? $normalized['qty'] ?? $normalized['volume'] ?? 1;
            $satuan           = $normalized['satuan'] ?? $normalized['unit'] ?? null;
            $rawHarga         = $normalized['hargasatuanperolehan'] ?? $normalized['hargasatuan'] ?? $normalized['harga'] ?? null;
            $caraPerolehan    = $normalized['caraperolehan'] ?? $normalized['sumberdana'] ?? null;
            $rawTanggal       = $normalized['tanggalperolehan'] ?? $normalized['tanggal'] ?? $normalized['tglperolehan'] ?? null;
            $rawTahun         = $normalized['tahunpengadaan'] ?? $normalized['tahun'] ?? $normalized['thnpengadaan'] ?? null;
            $ba               = $normalized['nomorberitaacaraba'] ?? $normalized['nomorberitaacara'] ?? $normalized['nomorba'] ?? $normalized['noba'] ?? $normalized['ba'] ?? null;
            $namaRuangan      = $normalized['namaruangan'] ?? $normalized['ruangan'] ?? $normalized['lokasi'] ?? null;
            $penanggungJawab  = $normalized['penanggungjawab'] ?? $normalized['pj'] ?? null;
            $kondisiInput     = $normalized['kondisibarang'] ?? $normalized['kondisi'] ?? 'Baik';
            $catatanLapangan  = $normalized['catatanlapangan'] ?? $normalized['catatankondisilapangan'] ?? null;
            $keterangan       = $normalized['keterangan'] ?? $normalized['ket'] ?? null;
            $rawKadaluarsa    = $normalized['tanggalkedaluwarsa'] ?? $normalized['tanggalkadaluarsa'] ?? $normalized['expireddate'] ?? null;
            $rawDokumentasi   = $normalized['gambardokumentasi'] 
                ?? $normalized['gambardokumentasiopsional'] 
                ?? $normalized['gambardokumentasiopsional'] 
                ?? $normalized['gambar'] 
                ?? $normalized['foto'] 
                ?? $normalized['linkgambardokumentasi'] 
                ?? $normalized['linkgambar'] 
                ?? $normalized['dokumentasi'] 
                ?? null;
        }

        // Jika kolom teks gambar kosong, periksa apakah ada gambar fisik yang disisipkan di baris ini
        if (empty($rawDokumentasi) && isset($this->drawingImages[$rowNumber])) {
            $rawDokumentasi = $this->drawingImages[$rowNumber];
        }

        // Validasi wajib: Nama Barang
        if (empty($namaBarang)) {
            $this->recordFailure($rowNumber, $row, 'Nama Barang / Aset wajib diisi.');
            return null;
        }

        // 1. Normalisasi Jenis Aset (Modal vs Barang Habis Pakai)
        $isHabisPakai = false;
        if (!empty($rawJenis)) {
            $jLow = strtolower((string)$rawJenis);
            if (str_contains($jLow, 'habis') || str_contains($jLow, 'bhp')) {
                $isHabisPakai = true;
            }
        }
        $jenisAset = $isHabisPakai ? 'Barang Habis Pakai' : 'Modal';

        // 2. Normalisasi Kategori
        $kategori = $this->normalizeKategori($rawKategori, $jenisAset);

        // 3. Normalisasi Satuan
        if (empty($satuan)) {
            $satuan = $isHabisPakai ? 'Box' : 'Unit';
        }

        // 4. Sanitasi Jumlah & Harga
        $jumlahInput = is_numeric($rawJumlah) ? (int)$rawJumlah : 1;
        if ($jumlahInput < 1) {
            $jumlahInput = 1;
        }

        $hargaSatuan = $this->sanitizePrice($rawHarga);

        // 5. Parse Tanggal & Tahun Perolehan
        $tanggalPerolehan = $this->parseDate($rawTanggal);
        $tahunPengadaan = null;
        if (!empty($rawTahun)) {
            if (preg_match('/\b(19\d\d|20\d\d)\b/', (string)$rawTahun, $matches)) {
                $tahunPengadaan = $matches[1];
            } else {
                $tahunPengadaan = substr((string)$rawTahun, 0, 4);
            }
        } elseif ($tanggalPerolehan) {
            $tahunPengadaan = substr($tanggalPerolehan, 0, 4);
        } else {
            $tahunPengadaan = $this->defaultValues['tahun_pengadaan'] ?? date('Y');
        }

        // 6. Normalisasi Kondisi Barang
        $kondisiBarang = 'Baik';
        if (!empty($kondisiInput)) {
            $kLow = strtolower((string)$kondisiInput);
            if (str_contains($kLow, 'berat')) {
                $kondisiBarang = 'Rusak Berat';
            } elseif (str_contains($kLow, 'ringan') || str_contains($kLow, 'sedang') || str_contains($kLow, 'kurang')) {
                $kondisiBarang = 'Rusak Ringan';
            }
        }

        // 7. Normalisasi Cara Perolehan
        $caraPerolehan = $this->normalizeCaraPerolehan($caraPerolehan, $isHabisPakai);

        // 8. Resolusi Lokasi Ruangan
        $ruanganId = $this->resolveRuanganId($namaRuangan);

        // 9. Parse Tanggal Kedaluwarsa & Batas Stok Minimum (Khusus Habis Pakai)
        $tanggalKadaluarsa = $isHabisPakai ? $this->parseDate($rawKadaluarsa) : null;
        $batasStokMinimum = ($isHabisPakai && is_numeric($rawBatasStok)) ? max(0, (int)$rawBatasStok) : 0;

        // ========================================================
        // PEMBENTUKAN MODEL RECORD ASET
        // ========================================================

        // SKENARIO A: BARANG HABIS PAKAI (Disimpan sebagai 1 baris stok logistik)
        if ($isHabisPakai) {
            $kodeAsetBhp = $kodeBarang ?: ('BHP-' . strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', (string)$namaBarang), 0, 3) ?: 'ATK') . '-' . rand(10000, 99999));
            $nilaiPerolehan = ($hargaSatuan !== null) ? ($hargaSatuan * $jumlahInput) : null;

            $this->successCount++;
            $this->totalProcessed++;

            if ($this->totalProcessed % 25 === 0) {
                $this->flushCounters();
            }

            return new Aset([
                'nama_aset'              => $namaBarang,
                'kode_aset'              => $kodeAsetBhp,
                'kode_barang'            => $kodeBarang,
                'nomor_register'         => null,
                'spesifikasi'            => $spesifikasi,
                'merek_tipe'             => $merekTipe,
                'merk'                   => $merekTipe,
                'kategori'               => $kategori,
                'jenis_aset'             => 'Barang Habis Pakai',
                'jumlah'                 => $jumlahInput,
                'satuan'                 => $satuan,
                'harga_satuan_perolehan' => $hargaSatuan,
                'harga_perolehan'        => $hargaSatuan,
                'nilai_perolehan'        => $nilaiPerolehan,
                'cara_perolehan'         => $caraPerolehan,
                'sumber_dana'            => $caraPerolehan,
                'tanggal_perolehan'      => $tanggalPerolehan,
                'tahun_pengadaan'        => $tahunPengadaan,
                'penanggung_jawab'       => null,
                'ruangan_id'             => $ruanganId,
                'ba'                     => null,
                'kondisi_barang'         => 'Baik',
                'catatan_lapangan'       => $catatanLapangan,
                'keterangan'             => $keterangan,
                'dokumentasi'            => $rawDokumentasi,
                'tanggal_kadaluarsa'     => $tanggalKadaluarsa,
                'batas_stok_minimum'     => $batasStokMinimum,
                'program_keahlian_id'    => $this->programKeahlianId,
                'status'                 => 'tersedia',
                'qr_code'                => 'QR-' . $kodeAsetBhp,
            ]);
        }

        // SKENARIO B: ASET MODAL (Tiap unit fisik dipecah agar memiliki nomor register & QR code mandiri)
        if (empty($kodeBarang)) {
            $existing = Aset::where('nama_aset', $namaBarang)->whereNotNull('kode_barang')->where('kode_barang', '!=', '')->first();
            if ($existing) {
                $kodeBarang = $existing->kode_barang;
            } else {
                $prefixKat = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', (string)$kategori), 0, 3) ?: 'AST');
                $kodeBarang = 'AST.' . $prefixKat;
            }
        }

        $models = [];
        $startRegister = null;

        // Cek jika nomor register berupa angka atau rentang (misal "0001 - 0005" atau "1")
        if (!empty($noRegister)) {
            if (preg_match('/(\d+)\s*(?:-|s\/?d|to)\s*(\d+)/i', (string)$noRegister, $matches)) {
                $startRegister = (int)$matches[1];
            } elseif (is_numeric($noRegister)) {
                $startRegister = (int)$noRegister;
            }
        }

        for ($i = 0; $i < $jumlahInput; $i++) {
            $regNumber = null;
            if ($startRegister !== null) {
                $regNumber = str_pad($startRegister + $i, 4, '0', STR_PAD_LEFT);
            }

            // Dapatkan nomor register otomatis berurutan jika tidak ada
            $reg = $this->getNextRegister($kodeBarang, $regNumber);

            // Bentuk kode_aset resmi sistem KIB: kode_barang.nomor_register
            $kodeAset = $kodeBarang . '.' . $reg;

            $models[] = new Aset([
                'nama_aset'              => $namaBarang,
                'kode_aset'              => $kodeAset,
                'kode_barang'            => $kodeBarang,
                'nomor_register'         => $reg,
                'spesifikasi'            => $spesifikasi,
                'merek_tipe'             => $merekTipe,
                'merk'                   => $merekTipe,
                'kategori'               => $kategori,
                'jenis_aset'             => 'Modal',
                'jumlah'                 => 1, // Tiap aset modal dipecah 1 unit untuk individual tagging
                'satuan'                 => $satuan,
                'harga_satuan_perolehan' => $hargaSatuan,
                'harga_perolehan'        => $hargaSatuan,
                'nilai_perolehan'        => $hargaSatuan,
                'cara_perolehan'         => $caraPerolehan,
                'sumber_dana'            => $caraPerolehan,
                'tanggal_perolehan'      => $tanggalPerolehan,
                'tahun_pengadaan'        => $tahunPengadaan,
                'penanggung_jawab'       => $penanggungJawab,
                'ruangan_id'             => $ruanganId,
                'ba'                     => $ba,
                'kondisi_barang'         => $kondisiBarang,
                'catatan_lapangan'       => $catatanLapangan,
                'keterangan'             => $keterangan,
                'dokumentasi'            => $rawDokumentasi,
                'tanggal_kadaluarsa'     => null,
                'batas_stok_minimum'     => 0,
                'program_keahlian_id'    => $this->programKeahlianId,
                'status'                 => 'tersedia',
                'qr_code'                => 'QR-' . $kodeAset,
            ]);
        }

        $this->successCount += count($models);
        $this->totalProcessed++;

        if ($this->totalProcessed % 25 === 0) {
            $this->flushCounters();
        }

        // Return single model jika 1, atau array model jika > 1
        return count($models) === 1 ? $models[0] : $models;
    }

    /**
     * Dapatkan nomor register berikutnya secara berurutan dan bebas tabrakan
     */
    protected function getNextRegister(?string $kodeBarang, ?string $explicitRegister = null): string
    {
        $kbKey = !empty($kodeBarang) ? trim($kodeBarang) : '__DEFAULT_KODE__';

        if (!empty($explicitRegister) && is_numeric($explicitRegister)) {
            $regNum = (int)$explicitRegister;
            $this->lastRegisterTracker[$kbKey] = max($this->lastRegisterTracker[$kbKey] ?? 0, $regNum);
            return str_pad($regNum, 4, '0', STR_PAD_LEFT);
        } elseif (!empty($explicitRegister)) {
            return (string)$explicitRegister;
        }

        if (!isset($this->lastRegisterTracker[$kbKey])) {
            if (!empty($kodeBarang)) {
                $lastAset = Aset::where('kode_barang', $kodeBarang)
                    ->orderByRaw('CAST(nomor_register AS UNSIGNED) DESC')
                    ->first();
                $this->lastRegisterTracker[$kbKey] = ($lastAset && is_numeric($lastAset->nomor_register)) 
                    ? (int)$lastAset->nomor_register 
                    : 0;
            } else {
                $this->lastRegisterTracker[$kbKey] = 0;
            }
        }

        $this->lastRegisterTracker[$kbKey]++;
        return str_pad($this->lastRegisterTracker[$kbKey], 4, '0', STR_PAD_LEFT);
    }

    /**
     * Normalisasi nama kategori ke kategori valid sistem
     */
    protected function normalizeKategori(?string $rawKategori, string $jenisAset): string
    {
        if ($jenisAset === 'Barang Habis Pakai') {
            $valid = ['ATK', 'Perlengkapan Kebersihan', 'Tinta & Toner', 'Konsumsi', 'Lainnya'];
            $default = 'ATK';
        } else {
            $valid = ['Elektronik', 'Furnitur', 'Perlengkapan', 'Kendaraan', 'Bangunan', 'Lainnya'];
            $default = 'Perlengkapan';
        }

        if (empty($rawKategori)) {
            return $this->defaultValues['kategori'] ?? $default;
        }

        $trimKat = trim((string)$rawKategori);
        foreach ($valid as $v) {
            if (strcasecmp($trimKat, $v) === 0) {
                return $v;
            }
        }

        // Pemetaan cerdas sinonim kategori
        $low = strtolower($trimKat);
        if ($jenisAset === 'Barang Habis Pakai') {
            if (str_contains($low, 'kertas') || str_contains($low, 'atk') || str_contains($low, 'buku') || str_contains($low, 'alat tulis')) return 'ATK';
            if (str_contains($low, 'bersih') || str_contains($low, 'sabun') || str_contains($low, 'sapu')) return 'Perlengkapan Kebersihan';
            if (str_contains($low, 'tinta') || str_contains($low, 'toner') || str_contains($low, 'catridge')) return 'Tinta & Toner';
            if (str_contains($low, 'makan') || str_contains($low, 'minum') || str_contains($low, 'konsumsi')) return 'Konsumsi';
            return 'Lainnya';
        } else {
            if (str_contains($low, 'laptop') || str_contains($low, 'komputer') || str_contains($low, 'pc') || str_contains($low, 'printer') || str_contains($low, 'elektronik') || str_contains($low, 'it')) return 'Elektronik';
            if (str_contains($low, 'meja') || str_contains($low, 'kursi') || str_contains($low, 'lemari') || str_contains($low, 'furnitur') || str_contains($low, 'furniture') || str_contains($low, 'rak')) return 'Furnitur';
            if (str_contains($low, 'mesin') || str_contains($low, 'alat') || str_contains($low, 'peralatan') || str_contains($low, 'bor') || str_contains($low, 'perkakas')) return 'Perlengkapan';
            if (str_contains($low, 'motor') || str_contains($low, 'mobil') || str_contains($low, 'kendaraan')) return 'Kendaraan';
            if (str_contains($low, 'gedung') || str_contains($low, 'bangunan') || str_contains($low, 'ruang')) return 'Bangunan';
            return 'Lainnya';
        }
    }

    /**
     * Normalisasi cara perolehan
     */
    protected function normalizeCaraPerolehan(?string $rawCara, bool $isHabisPakai): ?string
    {
        if (empty($rawCara)) {
            return $this->defaultValues['cara_perolehan'] ?? ($isHabisPakai ? 'BOS' : 'APBN');
        }

        $trimCara = trim((string)$rawCara);
        if ($isHabisPakai) {
            // Untuk barang habis pakai, teks nama vendor / suplier diperbolehkan bebas
            return $trimCara;
        }

        $validModal = ['APBN', 'APBD', 'Komite Sekolah', 'Hibah', 'Lainnya'];
        foreach ($validModal as $vm) {
            if (strcasecmp($trimCara, $vm) === 0) {
                return $vm;
            }
        }

        // Sinonim sumber dana BOS / DAK masuk ke APBN
        $low = strtolower($trimCara);
        if (str_contains($low, 'apbn') || str_contains($low, 'bos') || str_contains($low, 'dak') || str_contains($low, 'pusat')) {
            return 'APBN';
        }
        if (str_contains($low, 'apbd') || str_contains($low, 'daerah') || str_contains($low, 'provinsi') || str_contains($low, 'kota')) {
            return 'APBD';
        }
        if (str_contains($low, 'komite') || str_contains($low, 'swadaya') || str_contains($low, 'sekolah')) {
            return 'Komite Sekolah';
        }
        if (str_contains($low, 'hibah') || str_contains($low, 'bantuan') || str_contains($low, 'sumbangan')) {
            return 'Hibah';
        }

        return 'Lainnya';
    }

    /**
     * Cari ID ruangan berdasarkan nama, atau auto-create ruangan jika belum ada
     */
    protected function resolveRuanganId(?string $namaRuangan): ?int
    {
        if (empty($namaRuangan)) {
            return !empty($this->defaultValues['ruangan_id']) ? (int)$this->defaultValues['ruangan_id'] : null;
        }

        $trimName = trim((string)$namaRuangan);
        $cacheKey = strtolower($trimName);

        if (isset($this->ruanganCache[$cacheKey])) {
            return $this->ruanganCache[$cacheKey];
        }

        // 1. Cek kecocokan tepat case-insensitive
        $ruangan = Ruangan::whereRaw('LOWER(nama_ruangan) = ?', [$cacheKey])->first();
        if ($ruangan) {
            $this->ruanganCache[$cacheKey] = $ruangan->id;
            return $ruangan->id;
        }

        // 2. Cek kecocokan LIKE
        $ruanganLike = Ruangan::whereRaw('LOWER(nama_ruangan) LIKE ?', ['%' . $cacheKey . '%'])->first();
        if ($ruanganLike) {
            $this->ruanganCache[$cacheKey] = $ruanganLike->id;
            return $ruanganLike->id;
        }

        // 3. Fallback ke ruangan default jika diset oleh user
        if (!empty($this->defaultValues['ruangan_id'])) {
            $defId = (int)$this->defaultValues['ruangan_id'];
            $this->ruanganCache[$cacheKey] = $defId;
            return $defId;
        }

        // 4. Auto-create ruangan baru agar import tidak gagal
        try {
            $prefixRng = strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $trimName), 0, 4) ?: 'RNG');
            $kodeRuangan = 'RNG-' . $prefixRng . '-' . rand(100, 999);
            $newRuangan = Ruangan::create([
                'nama_ruangan'        => $trimName,
                'kode_ruangan'        => $kodeRuangan,
                'program_keahlian_id' => $this->programKeahlianId,
                'status'              => 'tersedia',
            ]);
            $this->ruanganCache[$cacheKey] = $newRuangan->id;
            return $newRuangan->id;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Pembersih format angka harga perolehan
     */
    protected function sanitizePrice($value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        $str = (string)$value;
        $clean = preg_replace('/[^\d,\.]/', '', $str);
        if ($clean === '') {
            return null;
        }

        $lastDot = strrpos($clean, '.');
        $lastComma = strrpos($clean, ',');

        if ($lastDot !== false && $lastComma !== false) {
            if ($lastComma > $lastDot) {
                // Format Indonesia: 1.500.000,50
                $clean = str_replace('.', '', $clean);
                $clean = str_replace(',', '.', $clean);
            } else {
                // Format US: 1,500,000.50
                $clean = str_replace(',', '', $clean);
            }
        } elseif ($lastComma !== false) {
            $parts = explode(',', $clean);
            if (count($parts) > 1 && strlen(end($parts)) <= 2) {
                $clean = str_replace(',', '.', $clean);
            } else {
                $clean = str_replace(',', '', $clean);
            }
        } elseif ($lastDot !== false) {
            if (substr_count($clean, '.') > 1) {
                $clean = str_replace('.', '', $clean);
            } else {
                $parts = explode('.', $clean);
                if (count($parts) > 1 && strlen(end($parts)) === 3 && strlen($parts[0]) <= 3) {
                    $clean = str_replace('.', '', $clean);
                }
            }
        }

        return is_numeric($clean) ? (float)$clean : null;
    }

    /**
     * Parser tanggal format excel serial maupun teks
     */
    protected function parseDate($value): ?string
    {
        if (empty($value)) {
            return null;
        }

        try {
            if (is_numeric($value)) {
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float)$value)->format('Y-m-d');
            }
            return \Carbon\Carbon::parse(str_replace('/', '-', (string)$value))->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Catat baris yang gagal diimport dengan format lengkap 21 kolom + alasan gagal
     */
    protected function recordFailure(int $rowNumber, array $originalRow, string $reason): void
    {
        $this->failedCount++;
        $this->totalProcessed++;

        // Helper cari nilai dari original row
        $findVal = function (array $keys) use ($originalRow) {
            foreach ($keys as $k) {
                if (isset($originalRow[$k]) && $originalRow[$k] !== '') {
                    return $originalRow[$k];
                }
            }
            return '';
        };

        $failedItem = [
            'baris'            => $rowNumber,
            'kode_barang'      => $findVal(['kode_barang', 'kodebarang', 'kode', 'kd_barang']),
            'nama_barang'      => $findVal(['nama_barang', 'namabarang', 'nama_aset', 'namaaset']),
            'nomor_register'   => (string)$findVal(['nomor_register', 'nomorregister', 'register']),
            'merek_tipe'       => $findVal(['merek_tipe', 'merektipe', 'merek', 'merk', 'tipe']),
            'spesifikasi'      => $findVal(['spesifikasi', 'spek', 'ukuran']),
            'kategori'         => $findVal(['kategori', 'kelompok']),
            'jenis_aset'       => $findVal(['jenis_aset', 'jenisaset', 'jenis']),
            'jumlah'           => $findVal(['jumlah', 'qty', 'volume']),
            'satuan'           => $findVal(['satuan', 'unit']),
            'harga_satuan'     => $findVal(['harga_satuan_perolehan', 'hargasatuanperolehan', 'harga_satuan', 'harga']),
            'cara_perolehan'   => $findVal(['cara_perolehan', 'caraperolehan', 'sumber_dana']),
            'tanggal'          => $findVal(['tanggal_perolehan', 'tanggalperolehan', 'tanggal']),
            'tahun_pengadaan'  => $findVal(['tahun_pengadaan', 'tahunpengadaan', 'tahun']),
            'ba'               => $findVal(['nomor_berita_acara_ba', 'ba', 'no_ba', 'nomor_ba']),
            'nama_ruangan'     => $findVal(['nama_ruangan', 'namaruangan', 'ruangan', 'lokasi']),
            'penanggung_jawab' => $findVal(['penanggung_jawab', 'penanggungjawab', 'pj']),
            'kondisi_barang'   => $findVal(['kondisi_barang', 'kondisibarang', 'kondisi']),
            'catatan_lapangan' => $findVal(['catatan_lapangan', 'catatanlapangan']),
            'keterangan'       => $findVal(['keterangan', 'ket']),
            'kadaluarsa'       => $findVal(['tanggal_kadaluarsa', 'tanggalkadaluarsa', 'tanggal_kedaluwarsa']),
            'batas_stok'       => $findVal(['batas_stok_minimum', 'batasstokminimum', 'stok_minimum']),
            'alasan'           => $reason,
        ];

        $this->allFailures[] = $failedItem;

        if ($this->totalProcessed % 25 === 0) {
            $this->flushCounters();
        }
    }

    /**
     * Flush counter dan status ke database
     */
    public function flushCounters(): void
    {
        $log = AsetImportLog::find($this->importLogId);
        if ($log) {
            $previewErrors = array_slice($this->allFailures, 0, 50);

            $log->update([
                'total_rows'   => $this->totalProcessed,
                'success_rows' => $this->successCount,
                'failed_rows'  => $this->failedCount,
                'errors_json'  => $previewErrors,
            ]);
        }
    }

    public function getAllFailures(): array
    {
        return $this->allFailures;
    }

    public function onError(Throwable $e): void
    {
        $this->recordFailure($this->currentRow, [], 'Terjadi kesalahan sistem: ' . $e->getMessage());
    }

    public function onFailure(Failure ...$failures): void
    {
        foreach ($failures as $failure) {
            $this->recordFailure(
                $failure->row(),
                $failure->values(),
                implode(', ', $failure->errors())
            );
        }
    }

    public function chunkSize(): int
    {
        return 500;
    }

    public function batchSize(): int
    {
        return 500;
    }
}
