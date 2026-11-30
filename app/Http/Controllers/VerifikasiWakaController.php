<?php

namespace App\Http\Controllers;

use App\Models\DistribusiAset;
use App\Models\PengeluaranBhp;
use App\Models\Pengaturan;
use Illuminate\Http\Request;
use Carbon\Carbon;

class VerifikasiWakaController extends Controller
{
    /**
     * Halaman Verifikasi Tanda Tangan Digital Resmi Waka Sarpras (Akses Publik via Scan QR).
     */
    public function show($jenis, $kode = null)
    {
        $appSetting = Pengaturan::first();
        $appName = ($appSetting && $appSetting->nama_sistem) ? $appSetting->nama_sistem : 'SI MALEO';
        $appDesc = ($appSetting && $appSetting->deskripsi) ? $appSetting->deskripsi : 'SMK Negeri 1 Gorontalo';

        $wakaName = 'Sendy Trias Nugraha, S.Kom';
        $wakaJabatan = 'Wakil Kepala Sekolah Bidang Sarana dan Prasarana';
        $wakaNip = '198301042015021001';
        $wakaTtdImage = asset('ttd waka sarpras/ttd sendy trias nugraha_wakasarpras.png');

        $docTitle = 'Dokumen Resmi Sarana & Prasarana';
        $docNumber = $kode ?: '-';
        $docDate = Carbon::now()->translatedFormat('l, d F Y');
        $docSummary = [];
        $itemsList = collect();

        switch ($jenis) {
            case 'bast-distribusi':
                $docTitle = 'Berita Acara Serah Terima (BAST) Distribusi Aset Modal';
                $base = DistribusiAset::with(['aset', 'keRuangan', 'dicatatOleh'])
                    ->where('kode_distribusi', $kode)
                    ->first();
                if (!$base && is_numeric($kode)) {
                    $base = DistribusiAset::with(['aset', 'keRuangan', 'dicatatOleh'])->find((int)$kode);
                }

                if ($base) {
                    $docNumber = "BAST-DISTRIBUSI/" . ($base->tanggal_distribusi ? date('Y', strtotime($base->tanggal_distribusi)) : date('Y')) . "/" . $base->kode_distribusi;
                    $docDate = $base->tanggal_distribusi ? Carbon::parse($base->tanggal_distribusi)->translatedFormat('l, d F Y') : $docDate;
                    $docSummary = [
                        'Nomor BAST'       => $docNumber,
                        'Kode Distribusi'  => $base->kode_distribusi,
                        'Ruangan Tujuan'   => $base->keRuangan?->nama_ruangan ?? '-',
                        'Pihak Pertama'    => "{$wakaName} (Waka Sarpras)",
                        'Pihak Kedua'      => "{$base->nama_pihak_kedua} ({$base->jabatan_pihak_kedua})",
                        'Catatan'          => $base->keterangan ?: '-',
                    ];

                    $itemsList = DistribusiAset::with('aset')
                        ->where('kode_distribusi', $base->kode_distribusi)
                        ->get()
                        ->map(function ($it, $idx) {
                            return [
                                'no'      => $idx + 1,
                                'kode'    => $it->aset?->kode_aset ?? '-',
                                'nama'    => $it->aset?->nama_aset ?? '(Aset Dihapus)',
                                'kondisi' => $it->aset?->kondisi_barang ?? $it->aset?->kondisi ?? 'Baik',
                                'jumlah'  => $it->jumlah . ' Unit',
                            ];
                        });
                }
                break;

            case 'bast-bhp':
                $docTitle = 'Berita Acara Serah Terima (BAST) Barang Habis Pakai (BHP)';
                $baseBhp = PengeluaranBhp::with(['aset', 'pencatat'])
                    ->where('kode_pengeluaran', $kode)
                    ->first();
                if (!$baseBhp && is_numeric($kode)) {
                    $baseBhp = PengeluaranBhp::with(['aset', 'pencatat'])->find((int)$kode);
                }

                if ($baseBhp) {
                    $tahun = $baseBhp->tanggal_keluar ? date('Y', strtotime($baseBhp->tanggal_keluar)) : date('Y');
                    $docNumber = "BAST-BHP/{$tahun}/" . ($baseBhp->kode_pengeluaran ?: $baseBhp->id);
                    $docDate = $baseBhp->tanggal_keluar ? Carbon::parse($baseBhp->tanggal_keluar)->translatedFormat('l, d F Y') : $docDate;
                    $docSummary = [
                        'Nomor BAST'       => $docNumber,
                        'Kode Transaksi'   => $baseBhp->kode_pengeluaran ?: '-',
                        'Pihak Pertama'    => "{$wakaName} (Waka Sarpras)",
                        'Pihak Kedua'      => "{$baseBhp->penerima} (" . ($baseBhp->jabatan_penerima ?: 'Penerima') . ")",
                        'Keperluan'        => $baseBhp->keterangan ?: '-',
                    ];

                    $itemsList = PengeluaranBhp::with('aset')
                        ->where('kode_pengeluaran', $baseBhp->kode_pengeluaran)
                        ->get()
                        ->map(function ($it, $idx) {
                            return [
                                'no'      => $idx + 1,
                                'kode'    => $it->aset?->kode_barang ?? '-',
                                'nama'    => $it->aset?->nama_aset ?? '(Barang Dihapus)',
                                'kondisi' => 'Habis Pakai',
                                'jumlah'  => $it->jumlah . ' ' . ($it->satuan ?: ($it->aset?->satuan ?? 'Pcs')),
                            ];
                        });
                }
                break;

            case 'rekap-distribusi':
                $docTitle = 'Laporan Rekapitulasi Distribusi & Penempatan Aset';
                $docSummary = [
                    'Jenis Laporan'     => 'Rekapitulasi Distribusi Aset Modal',
                    'Disahkan Oleh'     => "{$wakaName} ({$wakaJabatan})",
                    'Status Dokumen'    => 'Sah & Terverifikasi Sistem',
                    'Instansi'          => 'SMK Negeri 1 Gorontalo',
                ];
                break;

            case 'rekap-bhp':
            case 'pengeluaran-bhp':
                $docTitle = 'Buku Catatan / Laporan Pengeluaran Barang Habis Pakai (BHP)';
                $docSummary = [
                    'Jenis Laporan'     => 'Catatan Mutasi Pengeluaran BHP',
                    'Disahkan Oleh'     => "{$wakaName} ({$wakaJabatan})",
                    'Status Dokumen'    => 'Sah & Terverifikasi Sistem',
                    'Instansi'          => 'SMK Negeri 1 Gorontalo',
                ];
                break;

            case 'penerimaan-bhp':
                $docTitle = 'Buku Catatan / Laporan Penerimaan Barang Habis Pakai (BHP)';
                $docSummary = [
                    'Jenis Laporan'     => 'Histori Penerimaan & Pengadaan BHP',
                    'Disahkan Oleh'     => "{$wakaName} ({$wakaJabatan})",
                    'Status Dokumen'    => 'Sah & Terverifikasi Sistem',
                    'Instansi'          => 'SMK Negeri 1 Gorontalo',
                ];
                break;

            case 'kib':
                $docTitle = 'Buku Induk Aset - Kartu Inventaris Barang (KIB)';
                $docSummary = [
                    'Jenis Dokumen'     => 'Kartu Inventaris Barang (KIB) Resmi',
                    'Disahkan Oleh'     => "{$wakaName} ({$wakaJabatan})",
                    'Status Dokumen'    => 'Sah & Terverifikasi Sistem',
                    'Instansi'          => 'SMK Negeri 1 Gorontalo',
                ];
                break;

            case 'kir':
                $docTitle = 'Kartu Inventaris Ruangan (KIR)';
                $docSummary = [
                    'Jenis Dokumen'     => 'Kartu Inventaris Ruangan (KIR) Resmi',
                    'Disahkan Oleh'     => "{$wakaName} ({$wakaJabatan})",
                    'Status Dokumen'    => 'Sah & Terverifikasi Sistem',
                    'Instansi'          => 'SMK Negeri 1 Gorontalo',
                ];
                break;

            case 'rekapitulasi':
                $docTitle = 'Laporan Rekapitulasi Kondisi & Nilai Aset Sekolah';
                $docSummary = [
                    'Jenis Dokumen'     => 'Rekapitulasi Agregat Kondisi Aset',
                    'Disahkan Oleh'     => "{$wakaName} ({$wakaJabatan})",
                    'Status Dokumen'    => 'Sah & Terverifikasi Sistem',
                    'Instansi'          => 'SMK Negeri 1 Gorontalo',
                ];
                break;

            case 'berita-acara':
                $docTitle = 'Berita Acara Resmi (BAST) Sarana & Prasarana';
                $docSummary = [
                    'Jenis Dokumen'     => 'Dokumen Berita Acara Pengelolaan Sarpras',
                    'Nomor Dokumen'     => $kode ?: '-',
                    'Disahkan Oleh'     => "{$wakaName} ({$wakaJabatan})",
                    'Status Dokumen'    => 'Sah & Terverifikasi Sistem',
                    'Instansi'          => 'SMK Negeri 1 Gorontalo',
                ];
                break;

            case 'inventaris-aset':
            case 'aset':
                $docTitle = 'Laporan Rekapitulasi Buku Inventaris Aset Sekolah';
                $docSummary = [
                    'Jenis Laporan'     => 'Laporan Master Inventaris Aset Modal',
                    'Disahkan Oleh'     => "{$wakaName} ({$wakaJabatan})",
                    'Status Dokumen'    => 'Sah & Terverifikasi Sistem',
                    'Instansi'          => 'SMK Negeri 1 Gorontalo',
                ];
                break;

            case 'ruangan':
                $docTitle = 'Laporan Rekapitulasi Data Sarana Ruangan & Gedung';
                $docSummary = [
                    'Jenis Laporan'     => 'Laporan Master Ruangan Sekolah',
                    'Disahkan Oleh'     => "{$wakaName} ({$wakaJabatan})",
                    'Status Dokumen'    => 'Sah & Terverifikasi Sistem',
                    'Instansi'          => 'SMK Negeri 1 Gorontalo',
                ];
                break;

            case 'peminjaman':
                $docTitle = 'Laporan Rekapitulasi Layanan Peminjaman Aset & Ruangan';
                $docSummary = [
                    'Jenis Laporan'     => 'Laporan Transaksi Peminjaman Sarpras',
                    'Disahkan Oleh'     => "{$wakaName} ({$wakaJabatan})",
                    'Status Dokumen'    => 'Sah & Terverifikasi Sistem',
                    'Instansi'          => 'SMK Negeri 1 Gorontalo',
                ];
                break;

            case 'mutasi':
                $docTitle = 'Laporan Rekapitulasi Mutasi & Perpindahan Aset';
                $docSummary = [
                    'Jenis Laporan'     => 'Laporan Pemindahan Lokasi / Ruangan Aset',
                    'Disahkan Oleh'     => "{$wakaName} ({$wakaJabatan})",
                    'Status Dokumen'    => 'Sah & Terverifikasi Sistem',
                    'Instansi'          => 'SMK Negeri 1 Gorontalo',
                ];
                break;

            case 'pemeliharaan':
            case 'anggaran-pemeliharaan':
                $docTitle = 'Laporan Pemeliharaan & Anggaran Perbaikan Sarana Prasarana';
                $docSummary = [
                    'Jenis Laporan'     => 'Laporan Riwayat Pemeliharaan & Estimasi Anggaran',
                    'Disahkan Oleh'     => "{$wakaName} ({$wakaJabatan})",
                    'Status Dokumen'    => 'Sah & Terverifikasi Sistem',
                    'Instansi'          => 'SMK Negeri 1 Gorontalo',
                ];
                break;

            case 'rka':
            case 'rka-waka':
            case 'rka-alokasi':
            case 'rka-keputusan':
                $docTitle = 'Dokumen Rencana Kebutuhan Anggaran (RKA) Sarpras';
                $docSummary = [
                    'Jenis Laporan'     => 'Usulan & Alokasi Anggaran Pengadaan Sarpras',
                    'Disahkan Oleh'     => "{$wakaName} ({$wakaJabatan})",
                    'Status Dokumen'    => 'Sah & Terverifikasi Sistem',
                    'Instansi'          => 'SMK Negeri 1 Gorontalo',
                ];
                break;

            case 'penghapusan':
            case 'arsip-penghapusan':
            case 'penghapusan-aset':
                $docTitle = 'Laporan Arsip & Penetapan Penghapusan Aset';
                $docSummary = [
                    'Jenis Laporan'     => 'Laporan Arsip & Penetapan Penghapusan Aset Modal',
                    'Disahkan Oleh'     => "{$wakaName} ({$wakaJabatan})",
                    'Status Dokumen'    => 'Sah & Terverifikasi Sistem',
                    'Instansi'          => 'SMK Negeri 1 Gorontalo',
                ];
                break;

            default:
                $docTitle = 'Laporan Resmi: ' . ucwords(str_replace('-', ' ', $jenis));
                $docSummary = [
                    'Dokumen'           => $docTitle,
                    'Disahkan Oleh'     => "{$wakaName} ({$wakaJabatan})",
                    'Status Dokumen'    => 'Sah & Terverifikasi Sistem',
                    'Instansi'          => 'SMK Negeri 1 Gorontalo',
                ];
                break;
        }

        return view('verifikasi.waka-ttd-digital', compact(
            'appSetting', 'appName', 'appDesc',
            'wakaName', 'wakaJabatan', 'wakaNip', 'wakaTtdImage',
            'docTitle', 'docNumber', 'docDate', 'docSummary', 'itemsList',
            'jenis', 'kode'
        ));
    }
}

