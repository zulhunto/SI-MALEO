<?php

namespace App\Exports\Sheets;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class AsetTemplateDataSheet implements 
    FromArray, 
    WithHeadings, 
    WithColumnFormatting, 
    WithStyles, 
    ShouldAutoSize, 
    WithTitle
{
    protected $type;

    public function __construct($type = 'modal')
    {
        $this->type = $type;
    }

    public function title(): string
    {
        return $this->type === 'habis-pakai' ? 'Data Inventaris Habis Pakai' : 'Data Inventaris Modal';
    }

    public function headings(): array
    {
        if ($this->type === 'habis-pakai') {
            return [
                'Kode Barang',
                'Nama Barang',
                'Nomor Register',
                'Merek/Tipe',
                'Spesifikasi',
                'Kategori',
                'Jumlah',
                'Satuan',
                'Harga Satuan Perolehan',
                'Cara Perolehan',
                'Tanggal Perolehan',
                'Tahun Pengadaan',
                'Nomor Berita Acara (BA)',
                'Nama Ruangan',
                'Penanggung Jawab',
                'Tanggal Kedaluwarsa',
                'Batas Stok Minimum',
                'Kondisi Barang',
                'Keterangan',
                'Gambar Dokumentasi',
            ];
        }

        // Default Modal
        return [
            'Kode Barang',
            'Nama Barang',
            'Nomor Register',
            'Merek/Tipe',
            'Spesifikasi',
            'Kategori',
            'Jumlah',
            'Satuan',
            'Harga Satuan Perolehan',
            'Cara Perolehan',
            'Tanggal Perolehan',
            'Tahun Pengadaan',
            'Nomor Berita Acara (BA)',
            'Nama Ruangan',
            'Penanggung Jawab',
            'Kondisi Barang',
            'Catatan Lapangan',
            'Keterangan',
            'Gambar Dokumentasi',
        ];
    }

    public function array(): array
    {
        if ($this->type === 'habis-pakai') {
            return [
                [
                    'ATK-KRT-A4',
                    'Kertas HVS A4 80gr Sinar Dunia',
                    '',
                    'Sinar Dunia (SIDU)',
                    'Ukuran A4 80 GSM 500 Lembar / Rim',
                    'ATK',
                    10,
                    'Rim',
                    55000,
                    'Komite Sekolah',
                    '2024-05-12',
                    '2024',
                    'BA/05/KOMITE/2024',
                    'Ruang Tata Usaha',
                    'Staf Tata Usaha',
                    '2027-12-31',
                    5,
                    'Baik',
                    'Pengadaan ATK Kegiatan Ujian Semester Ganjil TA 2024/2025',
                    '',
                ],
                [
                    'TNR-HP-85A',
                    'Toner Cartridge HP LaserJet 85A (CE285A)',
                    '',
                    'HP Original',
                    'Black Toner Cartridge kapasitas ~1600 lembar',
                    'Tinta & Toner',
                    4,
                    'Box',
                    320000,
                    'APBD',
                    '2024-06-01',
                    '2024',
                    'BA/06/APBD/2024',
                    'Ruang Kepala Sekolah',
                    'Kepala Sekolah',
                    '2028-06-01',
                    1,
                    'Baik',
                    'Stok toner printer Ruang Kepala Sekolah',
                    '',
                ]
            ];
        }

        return [
            // Contoh 1: Aset Modal - Peralatan Bengkel / Praktik
            [
                '3.05.01.05.001',
                'Mesin Bor Tangan Maktec 16mm',
                '0001',
                'Maktec MT60',
                'Daya 430 Watt, Chuck 16mm, Kecepatan Variabel',
                'Perlengkapan',
                1,
                'Unit',
                750000,
                'APBN',
                '2024-03-15',
                '2024',
                'BA/01/BOS/2024',
                'Bengkel Mesin',
                'Drs. H. Ahmad Podungge',
                'Baik',
                'Ada / Berfungsi Normal',
                'Pembelian Mesin Bor Tangan Maktec 16mm_Dana BOS Tw1_SMKN 1 Gtlo Thn 2024',
                '',
            ],
            // Contoh 2: Aset Modal - Komputer / Elektronik
            [
                '3.05.02.01.003',
                'Laptop ASUS ExpertBook B1400',
                '0001',
                'ASUS ExpertBook B1400CEAE',
                'Intel Core i5-1135G7, RAM 8GB, SSD 512GB, 14 inch FHD',
                'Elektronik',
                1,
                'Unit',
                9250000,
                'APBN',
                '2024-04-10',
                '2024',
                'BA/02/BOS/2024',
                'Lab Komputer TKJ 1',
                'Guru Produktif TKJ',
                'Baik',
                'Ada / Siap Pakai Praktik',
                'Pengadaan Laptop Praktik Siswa_BOS Kinerja SMKN 1 Gtlo Thn 2024',
                '',
            ],
        ];
    }

    public function columnFormats(): array
    {
        $formats = [
            'A' => NumberFormat::FORMAT_TEXT,                  // Kode Barang
            'C' => NumberFormat::FORMAT_TEXT,                  // Nomor Register
            'G' => NumberFormat::FORMAT_NUMBER,                // Jumlah
            'I' => NumberFormat::FORMAT_NUMBER,                // Harga Satuan
            'K' => NumberFormat::FORMAT_DATE_YYYYMMDD,         // Tanggal Perolehan
            'L' => NumberFormat::FORMAT_TEXT,                  // Tahun Pengadaan
        ];

        if ($this->type === 'habis-pakai') {
            $formats['P'] = NumberFormat::FORMAT_DATE_YYYYMMDD; // Tanggal Kedaluwarsa
            $formats['Q'] = NumberFormat::FORMAT_NUMBER;        // Batas Stok Minimum
        }

        return $formats;
    }

    public function styles(Worksheet $sheet): ?array
    {
        $highestColumn = $sheet->getHighestColumn();
        $highestRow = $sheet->getHighestRow();

        // 1. Style Baris Header
        $sheet->getStyle('A1:' . $highestColumn . '1')->applyFromArray([
            'font' => [
                'bold'  => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size'  => 11,
            ],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '499A13'], // Hijau khas SIMALEO
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
                'wrapText'   => true,
            ],
        ]);

        $sheet->getRowDimension(1)->setRowHeight(32);

        // 2. Borders & Alignments untuk data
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

            // Alignment khusus kolom-kolom tertentu (umum)
            $sheet->getStyle('A2:A' . $highestRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // Kode Barang
            $sheet->getStyle('C2:C' . $highestRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // No Register
            $sheet->getStyle('G2:G' . $highestRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // Jumlah
            $sheet->getStyle('H2:H' . $highestRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // Satuan
            $sheet->getStyle('I2:I' . $highestRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);  // Harga
            $sheet->getStyle('K2:L' . $highestRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // Tgl & Thn

            if ($this->type === 'habis-pakai') {
                $sheet->getStyle('P2:Q' . $highestRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // Exp & Min Stok
                $sheet->getStyle('R2:R' . $highestRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // Kondisi
            } else {
                $sheet->getStyle('P2:P' . $highestRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // Kondisi
            }
        }

        return [];
    }
}
