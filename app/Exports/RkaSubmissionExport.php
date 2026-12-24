<?php

namespace App\Exports;

use App\Models\RkaSubmission;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class RkaSubmissionExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithColumnFormatting, ShouldAutoSize
{
    protected RkaSubmission $submission;
    protected int $rowNumber = 0;

    public function __construct(RkaSubmission $submission)
    {
        $this->submission = $submission;
    }

    public function collection(): \Illuminate\Support\Collection
    {
        $items = collect();

        foreach ($this->submission->programs as $program) {
            $waktuFormatted = '-';
            if (!empty($program->estimasi_waktu)) {
                if (is_array($program->estimasi_waktu)) {
                    $sem = $program->estimasi_waktu['semester'] ?? '';
                    $due = $program->estimasi_waktu['due_date'] ?? '';
                    if ($sem || $due) {
                        $dueFormatted = $due ? \Carbon\Carbon::parse($due)->translatedFormat('F Y') : '';
                        if ($sem && $dueFormatted) {
                            $waktuFormatted = $sem . ' (Due Date: ' . $dueFormatted . ')';
                        } elseif ($sem) {
                            $waktuFormatted = $sem;
                        } else {
                            $waktuFormatted = 'Due Date: ' . $dueFormatted;
                        }
                    } elseif (!empty($program->estimasi_waktu['waktu'])) {
                        $waktuFormatted = $program->estimasi_waktu['waktu'];
                    }
                } elseif (is_string($program->estimasi_waktu)) {
                    $waktuFormatted = $program->estimasi_waktu;
                }
            }

            foreach ($program->items as $item) {
                // Attach program name, category, and estimasi waktu onto item object for mapping
                $item->program_nama = $program->nama_program;
                $item->program_kategori = $program->kategori_label ?? '-';
                $item->program_estimasi_waktu = $waktuFormatted;
                $items->push($item);
            }
        }

        return $items;
    }

    public function map($item): array
    {
        $this->rowNumber++;

        $keputusanLabel = match($item->keputusan) {
            'disetujui' => 'Disetujui',
            'disetujui_dengan_catatan' => 'Disetujui dengan Catatan',
            'belum_disetujui', 'ditolak' => 'Belum Disetujui',
            default => 'Belum Ditentukan',
        };

        $catatanText = $item->catatan ?: ($item->catatan_penolakan ?? '-');
        $origSatuan = $item->satuan_usulan ?: $item->satuan;
        if ($item->volume_usulan !== null && ($item->volume_usulan != $item->volume || $origSatuan != $item->satuan)) {
            $suffix = "[Disetujui Waka: {$item->volume} {$item->satuan} dari usulan {$item->volume_usulan} {$origSatuan}]";
            $catatanText = $catatanText === '-' ? $suffix : "{$catatanText} {$suffix}";
        }

        return [
            $this->rowNumber,
            $item->program_nama,
            $item->program_kategori,
            $item->program_estimasi_waktu ?? '-',
            $item->kebutuhan,
            $item->spesifikasi ?? '-',
            $item->analisis_penggunaan ?? '-',
            $item->volume,
            $item->satuan,
            $item->link_referensi ?? '-',
            $item->keterangan ?? '-',
            $keputusanLabel,
            $catatanText,
            $item->harga_satuan ? (float) $item->harga_satuan : 0,
            $item->total_harga ? (float) $item->total_harga : 0,
        ];
    }

    public function headings(): array
    {
        return [
            [
                'Laporan RKA Waka TA ' . $this->submission->tahun_anggaran,
            ],
            [
                'Nama Pengaju: ' . ($this->submission->user?->name ?? '-') . ' (' . ucfirst($this->submission->user?->role ?? '') . ') | Unit: ' . $this->submission->unit_name,
            ],
            [
                'Status: ' . strtoupper($this->submission->status),
            ],
            [
                // Empty row for spacing
            ],
            [
                'No',
                'Program / Kegiatan',
                'Kategori Program',
                'Estimasi Waktu Kegiatan',
                'Kebutuhan',
                'Spesifikasi',
                'Analisis Penggunaan',
                'Volume',
                'Satuan',
                'Link Referensi',
                'Keterangan',
                'Keputusan',
                'Catatan Waka',
                'Harga Satuan (Rp)',
                'Total Harga (Rp)',
            ]
        ];
    }

    public function styles(Worksheet $sheet): ?array
    {
        // 1. Merge cells for the header rows (Rows 1 to 3)
        $sheet->mergeCells('A1:O1');
        $sheet->mergeCells('A2:O2');
        $sheet->mergeCells('A3:O3');

        // 2. Style the header rows (Title and Meta data)
        $sheet->getStyle('A1:A3')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 12,
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
            ],
        ]);
        $sheet->getStyle('A1')->getFont()->setSize(14);

        // 3. Style the table column headers (Row 5)
        $sheet->getStyle('A5:O5')->applyFromArray([
            'font' => [
                'bold' => true,
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => [
                    'argb' => 'FFF2F2F2', // Light grey background
                ],
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => 'FF000000'],
                ],
            ],
        ]);

        // 4. Style the data rows (Row 6 onwards)
        $highestRow = $sheet->getHighestRow();
        if ($highestRow >= 6) {
            $sheet->getStyle('A6:O' . $highestRow)->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['argb' => 'FF000000'],
                    ],
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_TOP,
                    'wrapText' => true,
                ],
            ]);

            // Center align specific columns
            $sheet->getStyle('A6:A' . $highestRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // No
            $sheet->getStyle('D6:D' . $highestRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // Estimasi Waktu
            $sheet->getStyle('H6:H' . $highestRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // Volume
            $sheet->getStyle('I6:I' . $highestRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); // Satuan

            // Style Keputusan column (L) with distinct colors (Hijau, Biru, Merah)
            for ($r = 6; $r <= $highestRow; $r++) {
                $val = trim((string) $sheet->getCell('L' . $r)->getValue());
                if ($val === 'Disetujui') {
                    $sheet->getStyle('L' . $r)->applyFromArray([
                        'font' => ['bold' => true, 'color' => ['argb' => 'FF15803D']],
                        'fill' => [
                            'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                            'startColor' => ['argb' => 'FFDCFCE7'],
                        ],
                        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                    ]);
                } elseif ($val === 'Disetujui dengan Catatan') {
                    $sheet->getStyle('L' . $r)->applyFromArray([
                        'font' => ['bold' => true, 'color' => ['argb' => 'FF1D4ED8']],
                        'fill' => [
                            'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                            'startColor' => ['argb' => 'FFDBEAFE'],
                        ],
                        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                    ]);
                } elseif ($val === 'Belum Disetujui') {
                    $sheet->getStyle('L' . $r)->applyFromArray([
                        'font' => ['bold' => true, 'color' => ['argb' => 'FFB91C1C']],
                        'fill' => [
                            'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                            'startColor' => ['argb' => 'FFFEE2E2'],
                        ],
                        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                    ]);
                }
            }
        }

        return [];
    }

    public function columnFormats(): array
    {
        return [
            // Format column N and O as currency without decimal places
            'N' => '#,##0',
            'O' => '#,##0',
        ];
    }
}