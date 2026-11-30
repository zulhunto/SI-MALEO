<?php

namespace App\Exports\Sheets;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class AsetTemplateGuideSheet implements 
    FromArray, 
    WithHeadings, 
    WithStyles, 
    ShouldAutoSize, 
    WithTitle
{
    public function title(): string
    {
        return 'Petunjuk & Referensi Form';
    }

    public function headings(): array
    {
        return [
            'No',
            'Nama Kolom Header',
            'Status',
            'Tipe / Format',
            'Pilihan Valid / Contoh Nilai',
            'Keterangan & Penjelasan Sistem MALEO',
        ];
    }

    public function array(): array
    {
        return [
            [
                1,
                'Kode Barang',
                'Opsional',
                'Teks',
                '3.05.01.05.001 (KIB) atau ATK-KRT-A4 (SKU)',
                'Kode klasifikasi aset pemerintah (KIB) atau kode SKU barang persediaan.',
            ],
            [
                2,
                'Nama Barang',
                'WAJIB',
                'Teks',
                'Mesin Bor Tangan Maktec 16mm / Kertas HVS A4',
                'Nama spesifik aset atau barang inventaris. Kolom ini menjadi identitas pokok dalam sistem.',
            ],
            [
                3,
                'Nomor Register',
                'Opsional',
                'Teks / Angka',
                '0001, 0002 atau rentang: 0001 - 0005',
                'Nomor registrasi KIB. Jika dikosongkan, sistem MALEO akan otomatis membuatkan nomor urut 4 digit.',
            ],
            [
                4,
                'Merek/Tipe',
                'Opsional',
                'Teks',
                'Maktec MT60 / ASUS ExpertBook / Canon LBP',
                'Merek dagang pabrikan atau nomor model/tipe fisik barang.',
            ],
            [
                5,
                'Spesifikasi',
                'Opsional',
                'Teks',
                'Daya 430 Watt, Chuck 16mm, RAM 8GB, dsb.',
                'Spesifikasi teknis, dimensi, kapasitas daya, atau bahan pembuatan.',
            ],
            [
                6,
                'Kategori',
                'Opsional',
                'Pilihan Dropdown',
                'Elektronik, Furnitur, Perlengkapan, Kendaraan, Bangunan, ATK, Perlengkapan Kebersihan, Tinta & Toner, Konsumsi, Lainnya',
                'Kelompok kategori barang dalam sistem. Jika dikosongkan, otomatis menggunakan default sistem.',
            ],
            [
                7,
                'Jenis Aset',
                'Opsional',
                'Pilihan Standar',
                'Modal atau Barang Habis Pakai',
                'Tipe pengelolaan aset: "Modal" (aset tetap KIB) atau "Barang Habis Pakai" (persediaan logistik). Default: Modal.',
            ],
            [
                8,
                'Jumlah',
                'WAJIB',
                'Angka Bulat',
                '1, 2, 5, 10, dst.',
                'Banyaknya unit barang. Untuk aset Modal, tiap unit fisik otomatis teregister dan memiliki kode QR individual.',
            ],
            [
                9,
                'Satuan',
                'Opsional',
                'Teks',
                'Unit, Buah, Set, Lembar, Box, Rim, Pcs, Roll, Pack',
                'Satuan hitung barang. Default: "Unit" untuk Modal, atau "Box"/"Rim" untuk Habis Pakai.',
            ],
            [
                10,
                'Harga Satuan Perolehan',
                'Opsional',
                'Angka',
                '750000 (tanpa titik ribuan atau tulisan Rp)',
                'Harga perolehan atau pembelian per 1 satuan unit. Total nilai perolehan akan dikalkulasi otomatis.',
            ],
            [
                11,
                'Cara Perolehan',
                'Opsional',
                'Pilihan / Teks',
                'APBN, APBD, Komite Sekolah, Hibah, Lainnya (atau Nama Suplier/Vendor)',
                'Sumber dana atau asal-usul perolehan barang inventaris sekolah.',
            ],
            [
                12,
                'Tanggal Perolehan',
                'Opsional',
                'Tanggal (YYYY-MM-DD)',
                '2024-03-15 (Tahun-Bulan-Tanggal)',
                'Tanggal faktur, kuitansi, atau serah terima barang.',
            ],
            [
                13,
                'Tahun Pengadaan',
                'Opsional',
                '4 Digit Tahun (YYYY)',
                '2024, 2025, 2026',
                'Tahun anggaran pengadaan. Jika kosong, otomatis diambil dari 4 digit tahun tanggal perolehan.',
            ],
            [
                14,
                'Nomor Berita Acara (BA)',
                'Opsional',
                'Teks',
                'BA/01/BOS/2024 atau BAST-005/2024',
                'Nomor Berita Acara Serah Terima (BAST), Berita Acara Pemeriksaan, atau nomor faktur.',
            ],
            [
                15,
                'Nama Ruangan',
                'Opsional',
                'Teks',
                'Lab Komputer TKJ 1, Bengkel Mesin, Ruang Guru',
                'Lokasi penempatan barang fisik. Jika nama ruangan belum ada di master data, sistem otomatis mendaftarkannya.',
            ],
            [
                16,
                'Penanggung Jawab',
                'Opsional',
                'Teks',
                'Drs. H. Ahmad Podungge / Guru Produktif',
                'Nama penanggung jawab (PIC) atau pemegang barang.',
            ],
            [
                17,
                'Kondisi Barang',
                'Opsional',
                'Pilihan Valid',
                'Baik, Rusak Ringan, Rusak Berat',
                'Kondisi fisik barang saat didaftarkan. Default sistem adalah "Baik".',
            ],
            [
                18,
                'Catatan Lapangan',
                'Opsional',
                'Teks',
                'Ada / Siap Pakai / Berfungsi Normal / Kabel Aus',
                'Hasil observasi atau pengecekan fisik langsung di lapangan.',
            ],
            [
                19,
                'Keterangan',
                'Opsional',
                'Teks',
                'Contoh: Pembelian via Dana BOS Reguler Tw 1 SMKN 1 Gorontalo',
                'Keterangan perolehan barang untuk laporan pembukuan aset.',
            ],
            [
                20,
                'Tanggal Kedaluwarsa',
                'Khusus Habis Pakai',
                'Tanggal (YYYY-MM-DD)',
                '2026-12-31',
                'Tanggal kedaluwarsa barang persediaan (seperti tinta, konsumsi, baterai, kimia). Kosongkan untuk barang modal.',
            ],
            [
                21,
                'Batas Stok Minimum',
                'Khusus Habis Pakai',
                'Angka Bulat',
                '5, 10, 20',
                'Ambang batas stok minimum (Reorder Point) untuk peringatan restok persediaan. Kosongkan untuk barang modal.',
            ],
            [
                22,
                'Gambar Dokumentasi',
                'Opsional',
                'Upload / Sisipan',
                'Boleh dikosongkan',
                'Foto fisik aset. Kolom ini OPSIONAL (boleh dikosongkan). Sangat disarankan mengunggah foto langsung melalui tombol Edit di sistem MALEO setelah import berhasil, atau sisipkan gambar/link di sini.',
            ],
        ];
    }

    public function styles(Worksheet $sheet): ?array
    {
        $highestColumn = $sheet->getHighestColumn();
        $highestRow = $sheet->getHighestRow();

        // 1. Style Header
        $sheet->getStyle('A1:' . $highestColumn . '1')->applyFromArray([
            'font' => [
                'bold'  => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size'  => 11,
            ],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1E3A8A'], // Navy Blue
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
                'wrapText'   => true,
            ],
        ]);

        $sheet->getRowDimension(1)->setRowHeight(30);

        // 2. Data Grid styling
        if ($highestRow > 1) {
            $sheet->getStyle('A2:' . $highestColumn . $highestRow)->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color'       => ['rgb' => 'CBD5E1'],
                    ],
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ]);

            $sheet->getStyle('A2:A' . $highestRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('C2:C' . $highestRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('D2:D' . $highestRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            // Highlight WAJIB
            for ($row = 2; $row <= $highestRow; $row++) {
                $statusVal = $sheet->getCell('C' . $row)->getValue();
                if ($statusVal === 'WAJIB') {
                    $sheet->getStyle('C' . $row)->applyFromArray([
                        'font' => ['bold' => true, 'color' => ['rgb' => 'DC2626']],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FEE2E2']],
                    ]);
                }
            }
        }

        return [];
    }
}
