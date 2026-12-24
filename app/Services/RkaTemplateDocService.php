<?php

namespace App\Services;

use App\Models\RkaPeriode;
use App\Models\RkaProgram;
use App\Models\User;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\SimpleType\JcTable;
use PhpOffice\PhpWord\SimpleType\TblWidth;
use PhpOffice\PhpWord\Style\Table as TableStyle;

class RkaTemplateDocService
{
    private const CONTENT_WIDTH = 15250; // A4 landscape usable width in twips

    /**
     * Buat file sementara dokumen Word (.docx) template pemetaan usulan RKA
     * sesuai kolom inputan sistem SI MALEO dengan desain clean minim warna & kop surat.
     */
    public function generateTempFile(User $user, ?RkaPeriode $periode = null): string
    {
        Settings::setOutputEscapingEnabled(true);

        $phpWord = new PhpWord();
        $phpWord->setDefaultFontName('Arial');
        $phpWord->setDefaultFontSize(9.5);

        $section = $phpWord->addSection([
            'orientation'  => 'landscape',
            'pageSizeW'    => 16838,
            'pageSizeH'    => 11906,
            'marginTop'    => 580,
            'marginBottom' => 560,
            'marginLeft'   => 794,
            'marginRight'  => 794,
        ]);

        $this->addKopSurat($section);
        $this->addDocumentHeader($section, $user, $periode);

        $kategoriOptions = RkaProgram::getKategoriOptions($user);

        // Blok 1: dilengkapi 1 baris contoh pengisian ringan agar mudah dipahami
        $this->addProgramBlock($section, 1, $kategoriOptions, includeExample: true);

        // Blok 2: mulai di halaman baru agar rapi dan tidak terpotong di tengah
        $section->addPageBreak();
        $section->addText('', ['size' => 1], ['spaceBefore' => 0, 'spaceAfter' => 40]);
        $this->addProgramBlock($section, 2, $kategoriOptions, includeExample: false);

        $this->addReferenceFooter($section, $kategoriOptions);

        $tempPath = tempnam(sys_get_temp_dir(), 'rka_tpl_') . '.docx';
        $writer = IOFactory::createWriter($phpWord, 'Word2007');
        $writer->save($tempPath);

        return $tempPath;
    }

    private function addKopSurat($section): void
    {
        // Lebar sel ringkas agar kedua logo mengapit teks rapat persis seperti partials/kop-surat.blade.php
        $leftWidth = 1080;
        $centerWidth = 6960;
        $rightWidth = 1080;
        $kopWidth = $leftWidth + $centerWidth + $rightWidth;

        $kopCellStyle = [
            'borderTopSize'     => 0,
            'borderTopColor'    => 'FFFFFF',
            'borderLeftSize'    => 0,
            'borderLeftColor'   => 'FFFFFF',
            'borderRightSize'   => 0,
            'borderRightColor'  => 'FFFFFF',
            'borderBottomStyle' => 'thickThinSmallGap',
            'borderBottomSize'  => 18,
            'borderBottomColor' => '000000',
            'valign'            => 'center',
        ];

        $kopTable = $section->addTable([
            'alignment'        => JcTable::CENTER,
            'layout'           => TableStyle::LAYOUT_FIXED,
            'width'            => $kopWidth,
            'unit'             => TblWidth::TWIP,
            'borderSize'       => 0,
            'borderColor'      => 'FFFFFF',
            'borderInsideHSize'=> 0,
            'borderInsideVSize'=> 0,
            'cellMarginTop'    => 0,
            'cellMarginBottom' => 70,
            'cellMarginLeft'   => 30,
            'cellMarginRight'  => 30,
        ]);

        $kopTable->addRow();

        // Logo kiri: Provinsi Gorontalo (68x79 px -> 51x59 pt)
        $cellLeft = $kopTable->addCell($leftWidth, $kopCellStyle);
        $logoProv = $this->resolvePublicImage('kop-surat/images/logo-provinsi-pdf.png', 'kop-surat/images/logo-provinsi.png');
        if ($logoProv) {
            $cellLeft->addImage($logoProv, [
                'width'     => 51,
                'height'    => 59,
                'alignment' => Jc::END,
            ]);
        }

        // Teks kop resmi sesuai partials/kop-surat.blade.php
        $cellCenter = $kopTable->addCell($centerWidth, $kopCellStyle);
        $tightCenter = ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.05];
        $cellCenter->addText('PEMERINTAH PROVINSI GORONTALO', ['name' => 'Bookman Old Style', 'size' => 14, 'bold' => true, 'color' => '000000'], $tightCenter);
        $cellCenter->addText('DINAS PENDIDIKAN KEBUDAYAAN', ['name' => 'Bookman Old Style', 'size' => 18, 'bold' => true, 'color' => '000000'], $tightCenter);
        $cellCenter->addText('SMK NEGERI 1 GORONTALO', ['name' => 'Bookman Old Style', 'size' => 20, 'bold' => true, 'color' => '000000'], ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 20, 'lineHeight' => 1.05]);
        $cellCenter->addText(
            'Jl. Ternate  Telp. (0435) 822772  Fax. : (0435) 822772 Kota Gorontalo 96125',
            ['name' => 'Cambria', 'size' => 9, 'italic' => true, 'color' => '000000'],
            ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 15, 'lineHeight' => 1.05]
        );

        $contactRun = $cellCenter->addTextRun(['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.05]);
        $contactRun->addText('Website : ', ['name' => 'Cambria', 'size' => 9, 'italic' => true, 'color' => '000000']);
        $contactRun->addText('smkn1gorontalo.sch.id', ['name' => 'Cambria', 'size' => 9, 'italic' => true, 'color' => 'FF0000']);
        $contactRun->addText('  E-mail : ', ['name' => 'Cambria', 'size' => 9, 'italic' => true, 'color' => '000000']);
        $contactRun->addText('smkn1gtlo@yahoo.co.id', ['name' => 'Cambria', 'size' => 9, 'italic' => true, 'underline' => 'single', 'color' => '0000FF']);

        // Logo kanan: SMK Negeri 1 Gorontalo (69x82 px -> 52x61 pt)
        $cellRight = $kopTable->addCell($rightWidth, $kopCellStyle);
        $logoSmk = $this->resolvePublicImage('kop-surat/images/logo-smk-pdf.png', 'kop-surat/images/logo-smk.png');
        if ($logoSmk) {
            $cellRight->addImage($logoSmk, [
                'width'     => 52,
                'height'    => 61,
                'alignment' => Jc::START,
            ]);
        }
    }

    private function blackBorderStyle(int $size = 6, ?string $bgColor = null): array
    {
        $style = [
            'borderTopSize'     => $size,
            'borderBottomSize'  => $size,
            'borderLeftSize'    => $size,
            'borderRightSize'   => $size,
            'borderTopColor'    => '000000',
            'borderBottomColor' => '000000',
            'borderLeftColor'   => '000000',
            'borderRightColor'  => '000000',
            'valign'            => 'center',
        ];
        if ($bgColor !== null) {
            $style['bgColor'] = $bgColor;
        }
        return $style;
    }

    private function addDocumentHeader($section, User $user, ?RkaPeriode $periode): void
    {
        $section->addText(
            'FORMAT PEMETAAN USULAN PROGRAM & ANGGARAN (RKA)',
            ['name' => 'Arial', 'size' => 11, 'bold' => true, 'color' => '000000'],
            ['alignment' => Jc::CENTER, 'spaceBefore' => 120, 'spaceAfter' => 20]
        );
        $section->addText(
            'Dokumen Kerja Bantu Penyesuaian Kolom Input Sistem SI MALEO',
            ['name' => 'Arial', 'size' => 9, 'color' => '222222'],
            ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 100]
        );

        // Kotak catatan fungsi template (garis hitam tegas)
        $noteTable = $section->addTable([
            'width'      => self::CONTENT_WIDTH,
            'unit'       => TblWidth::TWIP,
            'cellMargin' => 80,
        ]);
        $noteTable->addRow();
        $noteCell = $noteTable->addCell(self::CONTENT_WIDTH, $this->blackBorderStyle(6, 'F2F2F2'));
        $noteRun = $noteCell->addTextRun(['spaceBefore' => 0, 'spaceAfter' => 0]);
        $noteRun->addText('Catatan Penting: ', ['name' => 'Arial', 'size' => 8.5, 'bold' => true, 'color' => '000000']);
        $noteRun->addText(
            'Template ini digunakan hanya untuk memetakan rancangan program dan rincian barang agar sesuai dengan kolom inputan pada sistem SI MALEO. Template ini hanya untuk penyesuaian dan tidak dapat diunggah (upload) ke dalam sistem.',
            ['name' => 'Arial', 'size' => 8.5, 'color' => '000000']
        );

        $section->addText('', ['size' => 4], ['spaceBefore' => 0, 'spaceAfter' => 40]);

        // Tabel identitas unit pengaju
        $tahunLabel = $periode ? 'TA ' . $periode->tahun_anggaran . ' (' . $periode->nama_periode . ')' : 'Tahun Anggaran ...................';
        $metaBorder = $this->blackBorderStyle(6);
        $metaLabelStyle = $this->blackBorderStyle(6, 'F2F2F2');

        $metaTable = $section->addTable([
            'width'      => self::CONTENT_WIDTH,
            'unit'       => TblWidth::TWIP,
            'cellMargin' => 60,
        ]);

        $metaTable->addRow();
        $metaTable->addCell(2400, $metaLabelStyle)->addText('Unit Kerja / Pengaju', ['size' => 8.5, 'bold' => true, 'color' => '000000'], ['spaceAfter' => 0]);
        $metaTable->addCell(5225, $metaBorder)->addText($user->getUnitName(), ['size' => 8.5, 'bold' => true, 'color' => '000000'], ['spaceAfter' => 0]);
        $metaTable->addCell(2400, $metaLabelStyle)->addText('Periode / Tahun Anggaran', ['size' => 8.5, 'bold' => true, 'color' => '000000'], ['spaceAfter' => 0]);
        $metaTable->addCell(5225, $metaBorder)->addText($tahunLabel, ['size' => 8.5, 'color' => '000000'], ['spaceAfter' => 0]);

        $metaTable->addRow();
        $metaTable->addCell(2400, $metaLabelStyle)->addText('Nama Penyusun', ['size' => 8.5, 'bold' => true, 'color' => '000000'], ['spaceAfter' => 0]);
        $metaTable->addCell(5225, $metaBorder)->addText($user->name, ['size' => 8.5, 'color' => '000000'], ['spaceAfter' => 0]);
        $metaTable->addCell(2400, $metaLabelStyle)->addText('Tanggal Penyusunan', ['size' => 8.5, 'bold' => true, 'color' => '000000'], ['spaceAfter' => 0]);
        $metaTable->addCell(5225, $metaBorder)->addText('....................................................', ['size' => 8.5, 'color' => '555555'], ['spaceAfter' => 0]);

        $section->addText('', ['size' => 4], ['spaceBefore' => 0, 'spaceAfter' => 40]);
    }

    private function addProgramBlock($section, int $number, array $kategoriOptions, bool $includeExample): void
    {
        $cellBorder = $this->blackBorderStyle(6);
        $titleFill = $this->blackBorderStyle(6, 'E9E9E9');
        $headerFill = $this->blackBorderStyle(6, 'F2F2F2');
        $subHeaderFill = $this->blackBorderStyle(6, 'F7F7F7');

        // Bagian 1: Informasi Program / Kegiatan (sesuai Kartu 1 pada form sistem)
        $progTable = $section->addTable([
            'width'      => self::CONTENT_WIDTH,
            'unit'       => TblWidth::TWIP,
            'cellMargin' => 65,
        ]);

        $progTable->addRow();
        $titleCell = $progTable->addCell(self::CONTENT_WIDTH, array_merge($titleFill, ['gridSpan' => 2]));
        $titleCell->addText(
            "PROGRAM / KEGIATAN {$number}  (Bagian 1 - Informasi Program & Target Waktu Pelaksanaan)",
            ['size' => 9, 'bold' => true, 'color' => '000000'],
            ['spaceAfter' => 0]
        );

        $firstKategoriLabel = collect($kategoriOptions)->first() ?? 'Peralatan & Bahan Praktik Siswa';

        $fields = [
            [
                'Nama Program / Kegiatan (*)',
                $includeExample ? "Contoh: Program {$firstKategoriLabel}" : '',
            ],
            [
                'Kategori Program / Kegiatan (*)',
                $includeExample ? "Contoh: {$firstKategoriLabel}   (lihat daftar kategori unit di bagian bawah)" : '',
            ],
            [
                'Kategori Lainnya (isi jika memilih Lainnya)',
                '',
            ],
            [
                'Usulan Semester Pelaksanaan (*)',
                $includeExample ? 'Contoh: Semester Ganjil   (pilihan sistem: Semester Ganjil / Semester Genap)' : 'Semester Ganjil / Semester Genap',
            ],
            [
                'Usulan Target Waktu (Bulan & Tahun) (*)',
                $includeExample ? 'Contoh: Oktober 2026' : 'Bulan & Tahun (misal: ......................)',
            ],
        ];

        foreach ($fields as [$label, $value]) {
            $progTable->addRow(285);
            $progTable->addCell(3900, $subHeaderFill)->addText($label, ['size' => 8.5, 'bold' => true, 'color' => '000000'], ['spaceAfter' => 0]);
            $valCell = $progTable->addCell(11350, $cellBorder);
            if ($value !== '') {
                $valCell->addText($value, ['size' => 8.5, 'italic' => true, 'color' => '555555'], ['spaceAfter' => 0]);
            }
        }

        // Bagian 2: Rincian Barang & Kebutuhan (sesuai Kartu 2 pada form sistem)
        $itemTable = $section->addTable([
            'width'      => self::CONTENT_WIDTH,
            'unit'       => TblWidth::TWIP,
            'cellMargin' => 60,
        ]);

        $columns = [
            ['No', 550],
            ['Nama Barang / Kebutuhan (*)', 2950],
            ['Spesifikasi Detail (Merk / Tipe)', 2600],
            ['Vol (*)', 850],
            ['Satuan (*)', 1250],
            ['Link Referensi', 2050],
            ['Keterangan', 1950],
            ['Analisis & Justifikasi Penggunaan', 3050],
        ];

        $itemTable->addRow(320, ['tblHeader' => true]);
        foreach ($columns as [$colLabel, $colWidth]) {
            $thCell = $itemTable->addCell($colWidth, $headerFill);
            $thCell->addText($colLabel, ['size' => 8, 'bold' => true, 'color' => '000000'], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        }

        if ($includeExample) {
            $exampleRow = [
                '1',
                'Contoh: Kabel UTP Cat6 305m',
                'Belden Original, 1000Mbps, 24 AWG',
                '5',
                'Roll',
                'https://e-katalog.lkpp.go.id/...',
                'Kebutuhan praktikum',
                'Untuk 2 kelas praktik jaringan (masing-masing 2-3 roll)',
            ];
            $itemTable->addRow(320);
            foreach ($exampleRow as $idx => $txt) {
                $align = ($idx === 0 || $idx === 3 || $idx === 4) ? Jc::CENTER : Jc::START;
                $itemTable->addCell($columns[$idx][1], $cellBorder)->addText(
                    $txt,
                    ['size' => 8, 'italic' => true, 'color' => '555555'],
                    ['alignment' => $align, 'spaceAfter' => 0]
                );
            }
        }

        $blankRows = $includeExample ? 4 : 5;
        $startNo = $includeExample ? 2 : 1;
        for ($r = 0; $r < $blankRows; $r++) {
            $itemTable->addRow(325);
            foreach ($columns as $idx => [$_, $colWidth]) {
                $c = $itemTable->addCell($colWidth, $cellBorder);
                if ($idx === 0) {
                    $c->addText((string) ($startNo + $r), ['size' => 8.5, 'color' => '000000'], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
                }
            }
        }
    }

    private function addReferenceFooter($section, array $kategoriOptions): void
    {
        $section->addText(
            'Panduan Singkat Pilihan Sistem SI MALEO (salin sesuai kolom di atas):',
            ['size' => 8.5, 'bold' => true, 'color' => '000000'],
            ['spaceBefore' => 140, 'spaceAfter' => 30]
        );

        $kategoriList = implode('  |  ', array_values($kategoriOptions));
        $section->addText(
            '• Pilihan Kategori Program Unit Anda: ' . $kategoriList,
            ['size' => 8, 'color' => '222222'],
            ['spaceAfter' => 20]
        );
        $section->addText(
            '• Pilihan Satuan Standar Sistem: Unit, Buah, Set, Paket, Pcs, Pack, Dus, Oh, Roll, Box, Rim, Lembar, Meter, Lusin, Batang, Botol, Kg, Pasang, Eksemplar, Liter (atau tulis satuan lain melalui opsi Lainnya).',
            ['size' => 8, 'color' => '222222'],
            ['spaceAfter' => 20]
        );
        $section->addText(
            '• Kolom bertanda (*) wajib diisi saat menginput usulan di sistem. Tambah baris/halaman di dokumen ini jika program atau barang lebih banyak.',
            ['size' => 8, 'color' => '222222'],
            ['spaceAfter' => 0]
        );
    }

    private function resolvePublicImage(string $primary, string $fallback): ?string
    {
        $p1 = public_path($primary);
        if (file_exists($p1)) {
            return $p1;
        }
        $p2 = public_path($fallback);
        return file_exists($p2) ? $p2 : null;
    }
}
