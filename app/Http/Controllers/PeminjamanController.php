<?php

namespace App\Http\Controllers;

use App\Models\Peminjaman;
use App\Models\Aset;
use App\Models\Ruangan;
use App\Models\User;
use App\Models\Guru;
use App\Models\LaporanKerusakan;
use App\Services\NotifikasiService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PeminjamanController extends Controller
{
    /**
     * Tampilkan halaman utama peminjaman dengan 3 data tabel:
     * 1. Peminjaman Aktif / Berlangsung
     * 2. Catatan Booking / Reservasi Jadwal
     * 3. Histori Peminjaman & Catatan Kondisi Aset
     */
    public function index(Request $request)
    {
        // Jalankan sinkronisasi otomatis: aktifkan booking yang telah tiba jadwalnya
        self::sinkronkanJadwalBookingOtomatis();

        $all = Peminjaman::with(['peminjam', 'aset.ruangan', 'ruangan', 'disetujuiOleh', 'diterimaOleh', 'laporanKerusakan'])
            ->orderBy('created_at', 'desc')
            ->get();

        $statusMap = [
            'menunggu'     => 'Menunggu',
            'disetujui'    => 'Disetujui',
            'dipinjam'     => 'Dipinjam',
            'dikembalikan' => 'Dikembalikan',
            'terlambat'    => 'Terlambat',
            'ditolak'      => 'Ditolak',
            'booking'      => 'Booking',
            'dibatalkan'   => 'Dibatalkan',
        ];

        // Format helper
        $formatItem = function ($p) use ($statusMap) {
            $isAset = $p->tipe === 'aset';
            $itemName = $isAset ? ($p->aset->nama_aset ?? '-') : ($p->ruangan->nama_ruangan ?? '-');
            $itemKode = $isAset ? ($p->aset->kode_aset ?? '-') : ($p->ruangan->kode_ruangan ?? '-');
            $peminjamName = $p->nama_peminjam ?: ($p->peminjam->name ?? '-');

            return [
                'id'                      => $p->id,
                'kode'                    => $p->kode_peminjaman,
                'peminjam'                => $peminjamName,
                'kategori_peminjam'       => ucfirst($p->kategori_peminjam ?? 'internal'),
                'identitas_peminjam'      => $p->identitas_peminjam ?? '-',
                'instansi'                => $p->instansi_nama ?? null,
                'penanggung_jawab'        => $p->instansi_penanggung_jawab ?? null,
                'dokumen_pendukung'       => $p->dokumen_pendukung ? asset('storage/' . $p->dokumen_pendukung) : null,
                'tipe'                    => $p->tipe,
                'jenis'                   => $isAset ? 'Barang' : 'Ruangan',
                'item'                    => $itemName,
                'item_kode'               => $itemKode,
                'item_detail'             => $isAset && $p->aset ? [
                    'id'             => $p->aset->id,
                    'kode_aset'      => $p->aset->kode_aset ?? '-',
                    'kode_barang'    => $p->aset->kode_barang ?? '-',
                    'nomor_register' => $p->aset->nomor_register ?? '-',
                    'merek_tipe'     => $p->aset->merek_tipe ?? '-',
                    'kondisi_barang' => $p->aset->kondisi_barang ?? 'Baik',
                    'ruangan'        => $p->aset->ruangan->nama_ruangan ?? '-',
                ] : null,
                'keperluan'               => $p->keperluan,
                'tanggal_pinjam'          => $p->tanggal_pinjam ? $p->tanggal_pinjam->format('d/m/Y') : '-',
                'tanggal_pinjam_raw'      => $p->tanggal_pinjam ? $p->tanggal_pinjam->format('Y-m-d') : null,
                'tanggal_kembali'         => $p->tanggal_kembali_rencana ? $p->tanggal_kembali_rencana->format('d/m/Y') : '-',
                'tanggal_kembali_raw'     => $p->tanggal_kembali_rencana ? $p->tanggal_kembali_rencana->format('Y-m-d') : null,
                'jam_mulai'               => $p->jam_mulai ? substr($p->jam_mulai, 0, 5) : null,
                'jam_selesai'             => $p->jam_selesai ? substr($p->jam_selesai, 0, 5) : null,
                'waktu_rentang'           => ($p->jam_mulai && $p->jam_selesai) ? (substr($p->jam_mulai, 0, 5) . ' - ' . substr($p->jam_selesai, 0, 5) . ' WITA') : null,
                'tanggal_kembali_aktual'  => $p->tanggal_kembali_aktual ? $p->tanggal_kembali_aktual->format('d/m/Y') : '-',
                'kondisi_awal'            => $p->kondisi_awal ?: 'Baik',
                'kondisi_kembali'         => $p->kondisi_kembali ?: null,
                'catatan_pengembalian'    => $p->catatan_pengembalian ?: null,
                'laporan_kerusakan_id'    => $p->laporan_kerusakan_id,
                'kode_laporan_kerusakan'  => $p->laporanKerusakan?->kode_laporan,
                'sudah_diteruskan'        => (bool)$p->laporan_kerusakan_id,
                'status'                  => $statusMap[$p->status] ?? ucfirst($p->status),
                'status_raw'              => $p->status,
                'is_booking'              => (bool)$p->is_booking,
                'is_multi_sesi'           => (bool) preg_match('/-[0-9]+$/', $p->kode_peminjaman),
                'sesi_label'              => preg_match('/-([0-9]+)$/', $p->kode_peminjaman, $m) ? ('Sesi ' . $m[1]) : null,
                'catatan'                 => $p->catatan,
                'disetujui_oleh'          => $p->disetujuiOleh->name ?? null,
                'diterima_oleh'           => $p->diterimaOleh->name ?? null,
                'created_at'              => $p->created_at ? $p->created_at->format('d/m/Y H:i') : '-',
            ];
        };

        // 1. Peminjaman Aktif (Sedang Berlangsung / Menunggu / Disetujui / Terlambat)
        $peminjamanAktifRaw = $all->filter(function ($p) {
            return !$p->is_booking && in_array($p->status, ['dipinjam', 'menunggu', 'disetujui', 'terlambat']);
        });

        $peminjamanAktif = $peminjamanAktifRaw->groupBy(function ($p) {
            return preg_replace('/-[0-9]+$/', '', $p->kode_peminjaman);
        })->map(function ($group, $baseKode) use ($statusMap) {
            $primary = $group->first();
            $isAset = $primary->tipe === 'aset';
            $peminjamName = $primary->nama_peminjam ?: ($primary->peminjam->name ?? '-');

            $uniqueItems = $group->unique(function ($p) {
                return $p->tipe . '_' . ($p->tipe === 'aset' ? $p->aset_id : $p->ruangan_id);
            });

            $itemsList = $uniqueItems->map(function($p) {
                $isA = $p->tipe === 'aset';
                return [
                    'id'             => $p->id,
                    'nama'           => $isA ? ($p->aset->nama_aset ?? '-') : ($p->ruangan->nama_ruangan ?? '-'),
                    'kode'           => $isA ? ($p->aset->kode_aset ?? '-') : ($p->ruangan->kode_ruangan ?? '-'),
                    'tipe'           => $p->tipe,
                    'kondisi_awal'   => $p->kondisi_awal ?: 'Baik',
                ];
            })->values()->all();

            $sessions = $group->groupBy('kode_peminjaman')->map(function ($slotGroup, $slotKode) {
                $sPrimary = $slotGroup->first();
                $tglMulai = $sPrimary->tanggal_pinjam ? $sPrimary->tanggal_pinjam->format('Y-m-d') : null;
                $tglMulaiText = $sPrimary->tanggal_pinjam ? $sPrimary->tanggal_pinjam->translatedFormat('d M Y') : '-';
                $tglSelesaiText = $sPrimary->tanggal_kembali_rencana ? $sPrimary->tanggal_kembali_rencana->translatedFormat('d M Y') : $tglMulaiText;
                $rentangTgl = ($tglMulaiText === $tglSelesaiText) ? $tglMulaiText : "{$tglMulaiText} s/d {$tglSelesaiText}";

                $jamMulai = $sPrimary->jam_mulai ? substr($sPrimary->jam_mulai, 0, 5) : null;
                $jamSelesai = $sPrimary->jam_selesai ? substr($sPrimary->jam_selesai, 0, 5) : null;
                $jamText = ($jamMulai && $jamSelesai) ? "{$jamMulai} - {$jamSelesai} WITA" : null;

                $sesiNum = null;
                if (preg_match('/-([0-9]+)$/', $slotKode, $m)) {
                    $sesiNum = (int)$m[1];
                }

                return [
                    'kode'                => $slotKode,
                    'sesi'                => $sesiNum,
                    'label'               => $sesiNum ? ('Sesi ' . $sesiNum) : null,
                    'tanggal'             => $rentangTgl,
                    'tanggal_raw'         => $tglMulai,
                    'tanggal_kembali_raw' => $sPrimary->tanggal_kembali_rencana ? $sPrimary->tanggal_kembali_rencana->format('Y-m-d') : $tglMulai,
                    'jam'                 => $jamText,
                    'jam_mulai'           => $jamMulai,
                    'jam_selesai'         => $jamSelesai,
                    'timestamp'           => $sPrimary->tanggal_pinjam ? $sPrimary->tanggal_pinjam->timestamp : 0,
                ];
            })->sortBy(function($s) {
                return $s['timestamp'] + ($s['sesi'] ?? 0);
            })->values();

            $minDate = $sessions->pluck('tanggal_raw')->filter()->min();
            $maxDate = $sessions->pluck('tanggal_raw')->filter()->max();
            if ($minDate && $maxDate && $minDate !== $maxDate) {
                $minText = Carbon::parse($minDate)->translatedFormat('d M Y');
                $maxText = Carbon::parse($maxDate)->translatedFormat('d M Y');
                $jadwalPemakaian = "{$minText} s/d {$maxText}";
            } else {
                $tglPinjamFormat = $primary->tanggal_pinjam ? $primary->tanggal_pinjam->translatedFormat('d M Y') : '-';
                $tglKembaliFormat = $primary->tanggal_kembali_rencana ? $primary->tanggal_kembali_rencana->translatedFormat('d M Y') : $tglPinjamFormat;
                $jadwalPemakaian = ($tglPinjamFormat === $tglKembaliFormat) ? $tglPinjamFormat : "{$tglPinjamFormat} s/d {$tglKembaliFormat}";
            }

            $tglPinjamText = $primary->tanggal_pinjam ? $primary->tanggal_pinjam->format('d/m/Y') : '-';
            $tglKembaliText = $primary->tanggal_kembali_rencana ? $primary->tanggal_kembali_rencana->format('d/m/Y') : '-';
            $waktuRentang = ($primary->jam_mulai && $primary->jam_selesai) ? (substr($primary->jam_mulai, 0, 5) . ' - ' . substr($primary->jam_selesai, 0, 5) . ' WITA') : null;

            return [
                'id'                      => $primary->id,
                'ids'                     => $group->pluck('id')->all(),
                'kode'                    => $baseKode,
                'peminjam'                => $peminjamName,
                'kategori_peminjam'       => ucfirst($primary->kategori_peminjam ?? 'internal'),
                'identitas_peminjam'      => $primary->identitas_peminjam ?? '-',
                'instansi'                => $primary->instansi_nama ?? null,
                'penanggung_jawab'        => $primary->instansi_penanggung_jawab ?? null,
                'dokumen_pendukung'       => $primary->dokumen_pendukung ? asset('storage/' . $primary->dokumen_pendukung) : null,
                'tipe'                    => $primary->tipe,
                'jenis'                   => $isAset ? 'Barang' : 'Ruangan',
                'item'                    => $itemsList[0]['nama'] ?? '-',
                'item_kode'               => $itemsList[0]['kode'] ?? '-',
                'items_list'              => $itemsList,
                'total_items'             => count($itemsList),
                'keperluan'               => $primary->keperluan,
                'jadwal_pemakaian'        => $jadwalPemakaian,
                'sesi_list'               => $sessions->all(),
                'total_sesi'              => $sessions->count(),
                'is_multi_sesi'           => $sessions->count() > 1,
                'tanggal_pinjam'          => $tglPinjamText,
                'tanggal_pinjam_raw'      => $primary->tanggal_pinjam ? $primary->tanggal_pinjam->format('Y-m-d') : null,
                'tanggal_kembali'         => $tglKembaliText,
                'tanggal_kembali_raw'     => $primary->tanggal_kembali_rencana ? $primary->tanggal_kembali_rencana->format('Y-m-d') : null,
                'jam_mulai'               => $primary->jam_mulai ? substr($primary->jam_mulai, 0, 5) : null,
                'jam_selesai'             => $primary->jam_selesai ? substr($primary->jam_selesai, 0, 5) : null,
                'waktu_rentang'           => $waktuRentang,
                'kondisi_awal'            => $primary->kondisi_awal ?: 'Baik',
                'status'                  => $statusMap[$primary->status] ?? ucfirst($primary->status),
                'status_raw'              => $primary->status,
                'is_booking'              => false,
                'catatan'                 => $primary->catatan,
                'disetujui_oleh'          => $primary->disetujuiOleh->name ?? null,
                'created_at'              => $primary->created_at ? $primary->created_at->format('d/m/Y H:i') : '-',
            ];
        })->values();

        // 2. Booking / Reservasi Jadwal Masa Depan (Dikelompokkan 1 data per peminjam & transaksi booking rangkaian jadwal)
        $bookingRaw = $all->filter(function ($p) {
            return ($p->is_booking || $p->status === 'booking') && !in_array($p->status, ['dibatalkan', 'ditolak', 'dikembalikan']);
        });

        $bookingList = $bookingRaw->groupBy(function ($p) {
            return preg_replace('/-[0-9]+$/', '', $p->kode_peminjaman);
        })->map(function ($group, $baseKode) use ($statusMap) {
            $primary = $group->first();
            $isAset = $primary->tipe === 'aset';
            $peminjamName = $primary->nama_peminjam ?: ($primary->peminjam->name ?? '-');

            // Ambil daftar unik aset / ruangan yang dipinjam dalam rangkaian ini
            $uniqueItems = $group->unique(function ($p) {
                return $p->tipe . '_' . ($p->tipe === 'aset' ? $p->aset_id : $p->ruangan_id);
            });

            $itemsList = $uniqueItems->map(function($p) {
                $isA = $p->tipe === 'aset';
                return [
                    'id'   => $p->id,
                    'nama' => $isA ? ($p->aset->nama_aset ?? '-') : ($p->ruangan->nama_ruangan ?? '-'),
                    'kode' => $isA ? ($p->aset->kode_aset ?? '-') : ($p->ruangan->kode_ruangan ?? '-'),
                    'tipe' => $p->tipe,
                ];
            })->values()->all();

            // Kumpulkan seluruh sesi / jadwal pelaksanaan dalam transaksi ini
            $sessions = $group->groupBy('kode_peminjaman')->map(function ($slotGroup, $slotKode) {
                $sPrimary = $slotGroup->first();
                $tglMulai = $sPrimary->tanggal_pinjam ? $sPrimary->tanggal_pinjam->format('Y-m-d') : null;
                $tglMulaiText = $sPrimary->tanggal_pinjam ? $sPrimary->tanggal_pinjam->translatedFormat('d M Y') : '-';
                $tglSelesaiText = $sPrimary->tanggal_kembali_rencana ? $sPrimary->tanggal_kembali_rencana->translatedFormat('d M Y') : $tglMulaiText;
                $rentangTgl = ($tglMulaiText === $tglSelesaiText) ? $tglMulaiText : "{$tglMulaiText} s/d {$tglSelesaiText}";

                $jamMulai = $sPrimary->jam_mulai ? substr($sPrimary->jam_mulai, 0, 5) : null;
                $jamSelesai = $sPrimary->jam_selesai ? substr($sPrimary->jam_selesai, 0, 5) : null;
                $jamText = ($jamMulai && $jamSelesai) ? "{$jamMulai} - {$jamSelesai} WITA" : null;

                $sesiNum = null;
                if (preg_match('/-([0-9]+)$/', $slotKode, $m)) {
                    $sesiNum = (int)$m[1];
                }

                return [
                    'kode'                => $slotKode,
                    'sesi'                => $sesiNum,
                    'label'               => $sesiNum ? ('Sesi ' . $sesiNum) : null,
                    'tanggal'             => $rentangTgl,
                    'tanggal_raw'         => $tglMulai,
                    'tanggal_kembali_raw' => $sPrimary->tanggal_kembali_rencana ? $sPrimary->tanggal_kembali_rencana->format('Y-m-d') : $tglMulai,
                    'jam'                 => $jamText,
                    'jam_mulai'           => $jamMulai,
                    'jam_selesai'         => $jamSelesai,
                    'timestamp'           => $sPrimary->tanggal_pinjam ? $sPrimary->tanggal_pinjam->timestamp : 0,
                ];
            })->sortBy(function($s) {
                return $s['timestamp'] + ($s['sesi'] ?? 0);
            })->values();

            $minDate = $sessions->pluck('tanggal_raw')->filter()->min();
            $maxDate = $sessions->pluck('tanggal_raw')->filter()->max();
            if ($minDate && $maxDate && $minDate !== $maxDate) {
                $minText = Carbon::parse($minDate)->translatedFormat('d M Y');
                $maxText = Carbon::parse($maxDate)->translatedFormat('d M Y');
                $jadwalPemakaian = "{$minText} s/d {$maxText}";
            } else {
                $tglPinjamText = $primary->tanggal_pinjam ? $primary->tanggal_pinjam->translatedFormat('d M Y') : '-';
                $tglKembaliText = $primary->tanggal_kembali_rencana ? $primary->tanggal_kembali_rencana->translatedFormat('d M Y') : $tglPinjamText;
                $jadwalPemakaian = ($tglPinjamText === $tglKembaliText) ? $tglPinjamText : "{$tglPinjamText} s/d {$tglKembaliText}";
            }

            $waktuRentang = ($primary->jam_mulai && $primary->jam_selesai) ? (substr($primary->jam_mulai, 0, 5) . ' - ' . substr($primary->jam_selesai, 0, 5) . ' WITA') : null;

            return [
                'id'                      => $primary->id,
                'ids'                     => $group->pluck('id')->all(),
                'kode'                    => $baseKode,
                'peminjam'                => $peminjamName,
                'kategori_peminjam'       => ucfirst($primary->kategori_peminjam ?? 'internal'),
                'identitas_peminjam'      => $primary->identitas_peminjam ?? '-',
                'instansi'                => $primary->instansi_nama ?? null,
                'penanggung_jawab'        => $primary->instansi_penanggung_jawab ?? null,
                'dokumen_pendukung'       => $primary->dokumen_pendukung ? asset('storage/' . $primary->dokumen_pendukung) : null,
                'tipe'                    => $primary->tipe,
                'jenis'                   => $isAset ? 'Barang' : 'Ruangan',
                'item'                    => $itemsList[0]['nama'] ?? '-',
                'item_kode'               => $itemsList[0]['kode'] ?? '-',
                'items_list'              => $itemsList,
                'total_items'             => count($itemsList),
                'keperluan'               => $primary->keperluan,
                'jadwal_pemakaian'        => $jadwalPemakaian,
                'sesi_list'               => $sessions->all(),
                'total_sesi'              => $sessions->count(),
                'is_multi_sesi'           => $sessions->count() > 1,
                'tanggal_pinjam'          => $primary->tanggal_pinjam ? $primary->tanggal_pinjam->format('d/m/Y') : '-',
                'tanggal_pinjam_raw'      => $primary->tanggal_pinjam ? $primary->tanggal_pinjam->format('Y-m-d') : null,
                'tanggal_kembali'         => $primary->tanggal_kembali_rencana ? $primary->tanggal_kembali_rencana->format('d/m/Y') : '-',
                'tanggal_kembali_raw'     => $primary->tanggal_kembali_rencana ? $primary->tanggal_kembali_rencana->format('Y-m-d') : null,
                'jam_mulai'               => $primary->jam_mulai ? substr($primary->jam_mulai, 0, 5) : null,
                'jam_selesai'             => $primary->jam_selesai ? substr($primary->jam_selesai, 0, 5) : null,
                'waktu_rentang'           => $waktuRentang,
                'status'                  => $statusMap[$primary->status] ?? ucfirst($primary->status),
                'status_raw'              => $primary->status,
                'is_booking'              => true,
                'catatan'                 => $primary->catatan,
                'created_at'              => $primary->created_at ? $primary->created_at->format('d/m/Y H:i') : '-',
            ];
        })->values();

        // 3. Histori Peminjaman & Catatan Kondisi Aset (Dikelompokkan jika 1 peminjam meminjam banyak aset/lab)
        $pengembalianRaw = $all->filter(function ($p) {
            // Jangan masukkan jadwal booking yang dibatalkan / salah jadwal ataupun yang masih berstatus booking
            if ($p->status === 'dibatalkan' || $p->is_booking || $p->status === 'booking') {
                return false;
            }
            return $p->status === 'dikembalikan' || !empty($p->tanggal_kembali_aktual);
        });

        $pengembalianList = $pengembalianRaw->groupBy(function ($p) {
            return preg_replace('/-[0-9]+$/', '', $p->kode_peminjaman);
        })->map(function ($group, $baseKode) use ($statusMap) {
            $primary = $group->first();
            $isAset = $primary->tipe === 'aset';
            $peminjamName = $primary->nama_peminjam ?: ($primary->peminjam->name ?? '-');

            $uniqueItems = $group->unique(function ($p) {
                return $p->tipe . '_' . ($p->tipe === 'aset' ? $p->aset_id : $p->ruangan_id);
            });

            $itemsList = $uniqueItems->map(function($p) {
                $isA = $p->tipe === 'aset';
                return [
                    'id'                     => $p->id,
                    'nama'                   => $isA ? ($p->aset->nama_aset ?? '-') : ($p->ruangan->nama_ruangan ?? '-'),
                    'kode'                   => $isA ? ($p->aset->kode_aset ?? '-') : ($p->ruangan->kode_ruangan ?? '-'),
                    'tipe'                   => $p->tipe,
                    'kondisi_awal'           => $p->kondisi_awal ?: 'Baik',
                    'kondisi_kembali'        => $p->kondisi_kembali ?: 'Baik',
                    'catatan_pengembalian'   => $p->catatan_pengembalian ?: null,
                    'laporan_kerusakan_id'   => $p->laporan_kerusakan_id,
                    'kode_laporan_kerusakan' => $p->laporanKerusakan?->kode_laporan,
                    'sudah_diteruskan'       => (bool)$p->laporan_kerusakan_id,
                ];
            })->values()->all();

            $sessions = $group->groupBy('kode_peminjaman')->map(function ($slotGroup, $slotKode) {
                $sPrimary = $slotGroup->first();
                $tglMulai = $sPrimary->tanggal_pinjam ? $sPrimary->tanggal_pinjam->format('Y-m-d') : null;
                $tglMulaiText = $sPrimary->tanggal_pinjam ? $sPrimary->tanggal_pinjam->translatedFormat('d M Y') : '-';
                $tglSelesaiText = $sPrimary->tanggal_kembali_rencana ? $sPrimary->tanggal_kembali_rencana->translatedFormat('d M Y') : $tglMulaiText;
                $rentangTgl = ($tglMulaiText === $tglSelesaiText) ? $tglMulaiText : "{$tglMulaiText} s/d {$tglSelesaiText}";

                $jamMulai = $sPrimary->jam_mulai ? substr($sPrimary->jam_mulai, 0, 5) : null;
                $jamSelesai = $sPrimary->jam_selesai ? substr($sPrimary->jam_selesai, 0, 5) : null;
                $jamText = ($jamMulai && $jamSelesai) ? "{$jamMulai} - {$jamSelesai} WITA" : null;

                $sesiNum = null;
                if (preg_match('/-([0-9]+)$/', $slotKode, $m)) {
                    $sesiNum = (int)$m[1];
                }

                return [
                    'kode'                => $slotKode,
                    'sesi'                => $sesiNum,
                    'label'               => $sesiNum ? ('Sesi ' . $sesiNum) : null,
                    'tanggal'             => $rentangTgl,
                    'tanggal_raw'         => $tglMulai,
                    'tanggal_kembali_raw' => $sPrimary->tanggal_kembali_rencana ? $sPrimary->tanggal_kembali_rencana->format('Y-m-d') : $tglMulai,
                    'jam'                 => $jamText,
                    'jam_mulai'           => $jamMulai,
                    'jam_selesai'         => $jamSelesai,
                    'timestamp'           => $sPrimary->tanggal_pinjam ? $sPrimary->tanggal_pinjam->timestamp : 0,
                ];
            })->sortBy(function($s) {
                return $s['timestamp'] + ($s['sesi'] ?? 0);
            })->values();

            $minDate = $sessions->pluck('tanggal_raw')->filter()->min();
            $maxDate = $sessions->pluck('tanggal_raw')->filter()->max();
            if ($minDate && $maxDate && $minDate !== $maxDate) {
                $minText = Carbon::parse($minDate)->translatedFormat('d M Y');
                $maxText = Carbon::parse($maxDate)->translatedFormat('d M Y');
                $jadwalPemakaian = "{$minText} s/d {$maxText}";
            } else {
                $tglPinjamFormat = $primary->tanggal_pinjam ? $primary->tanggal_pinjam->translatedFormat('d M Y') : '-';
                $tglKembaliFormat = $primary->tanggal_kembali_rencana ? $primary->tanggal_kembali_rencana->translatedFormat('d M Y') : $tglPinjamFormat;
                $jadwalPemakaian = ($tglPinjamFormat === $tglKembaliFormat) ? $tglPinjamFormat : "{$tglPinjamFormat} s/d {$tglKembaliFormat}";
            }

            $tglPinjamText = $primary->tanggal_pinjam ? $primary->tanggal_pinjam->format('d/m/Y') : '-';
            $tglKembaliText = $primary->tanggal_kembali_rencana ? $primary->tanggal_kembali_rencana->format('d/m/Y') : '-';

            $kondisiKembaliOverall = 'Baik';
            $hasRusakBerat = $group->contains(fn($p) => in_array(strtolower($p->kondisi_kembali ?? ''), ['rusak berat', 'rusak']));
            $hasRusakRingan = $group->contains(fn($p) => strtolower($p->kondisi_kembali ?? '') === 'rusak ringan');
            if ($hasRusakBerat) {
                $kondisiKembaliOverall = 'Rusak Berat';
            } elseif ($hasRusakRingan) {
                $kondisiKembaliOverall = 'Rusak Ringan';
            } else {
                $kondisiKembaliOverall = $primary->kondisi_kembali ?: 'Baik';
            }

            $sudahDiteruskanOverall = $group->every(fn($p) => (bool)$p->laporan_kerusakan_id);

            return [
                'id'                      => $primary->id,
                'ids'                     => $group->pluck('id')->all(),
                'kode'                    => $baseKode,
                'peminjam'                => $peminjamName,
                'kategori_peminjam'       => ucfirst($primary->kategori_peminjam ?? 'internal'),
                'identitas_peminjam'      => $primary->identitas_peminjam ?? '-',
                'instansi'                => $primary->instansi_nama ?? null,
                'penanggung_jawab'        => $primary->instansi_penanggung_jawab ?? null,
                'tipe'                    => $primary->tipe,
                'jenis'                   => $isAset ? 'Barang' : 'Ruangan',
                'item'                    => $itemsList[0]['nama'] ?? '-',
                'item_kode'               => $itemsList[0]['kode'] ?? '-',
                'items_list'              => $itemsList,
                'total_items'             => count($itemsList),
                'keperluan'               => $primary->keperluan,
                'jadwal_pemakaian'        => $jadwalPemakaian,
                'sesi_list'               => $sessions->all(),
                'total_sesi'              => $sessions->count(),
                'is_multi_sesi'           => $sessions->count() > 1,
                'tanggal_pinjam'          => $tglPinjamText,
                'tanggal_kembali'         => $tglKembaliText,
                'tanggal_kembali_aktual'  => $primary->tanggal_kembali_aktual ? $primary->tanggal_kembali_aktual->format('d/m/Y') : ($primary->tanggal_kembali_rencana ? $primary->tanggal_kembali_rencana->format('d/m/Y') : '-'),
                'jam_mulai'               => $primary->jam_mulai ? substr($primary->jam_mulai, 0, 5) : null,
                'jam_selesai'             => $primary->jam_selesai ? substr($primary->jam_selesai, 0, 5) : null,
                'waktu_rentang'           => ($primary->jam_mulai && $primary->jam_selesai) ? (substr($primary->jam_mulai, 0, 5) . ' - ' . substr($primary->jam_selesai, 0, 5) . ' WITA') : null,
                'kondisi_awal'            => $primary->kondisi_awal ?: 'Baik',
                'kondisi_kembali'         => $kondisiKembaliOverall,
                'catatan_pengembalian'    => $primary->catatan_pengembalian ?: null,
                'laporan_kerusakan_id'    => $primary->laporan_kerusakan_id,
                'kode_laporan_kerusakan'  => $primary->laporanKerusakan?->kode_laporan,
                'sudah_diteruskan'        => $sudahDiteruskanOverall,
                'status'                  => $statusMap[$primary->status] ?? ucfirst($primary->status),
                'status_raw'              => $primary->status,
                'diterima_oleh'           => $primary->tipe === 'ruangan' ? null : ($primary->diterimaOleh->name ?? null),
                'created_at'              => $primary->created_at ? $primary->created_at->format('d/m/Y H:i') : '-',
            ];
        })->values();

        // Statistik Dashboard Ringkasan
        $stats = [
            'total_aktif'       => $peminjamanAktif->count(),
            'menunggu'          => $peminjamanAktif->where('status_raw', 'menunggu')->count(),
            'dipinjam'          => $peminjamanAktif->where('status_raw', 'dipinjam')->count(),
            'terlambat'         => $peminjamanAktif->where('status_raw', 'terlambat')->count(),
            'total_booking'     => $bookingList->count(),
            'total_kembali'     => $pengembalianList->count(),
            'kembali_rusak'     => $pengembalianList->filter(function($item) {
                return in_array(strtolower($item['kondisi_kembali'] ?? ''), ['rusak ringan', 'rusak berat', 'rusak']);
            })->count(),
        ];

        return Inertia::render('Peminjaman/Index', [
            'peminjamanAktif'   => $peminjamanAktif,
            'bookingList'       => $bookingList,
            'pengembalianList'  => $pengembalianList,
            'stats'             => $stats,
        ]);
    }

    public function riwayat()
    {
        // Jalankan sinkronisasi otomatis
        self::sinkronkanJadwalBookingOtomatis();

        $peminjaman = Peminjaman::with(['peminjam', 'aset.ruangan', 'ruangan'])
            ->where('user_id', auth()->id())
            ->where('status', '!=', 'dibatalkan')
            ->orderBy('created_at', 'desc')
            ->get()
            ->groupBy('kode_peminjaman')
            ->map(function ($group) {
                $statusMap = [
                    'menunggu'     => 'Menunggu',
                    'disetujui'    => 'Disetujui',
                    'dipinjam'     => 'Dipinjam',
                    'dikembalikan' => 'Dikembalikan',
                    'terlambat'    => 'Terlambat',
                    'ditolak'      => 'Ditolak',
                    'booking'      => 'Booking',
                ];
                $item = $group->first();
                $jenis = $item->aset_id ? 'Aset' : 'Ruangan';
                $lokasi = $item->aset?->ruangan?->nama_ruangan ?? ($item->ruangan ? 'Lantai ' . ($item->ruangan->lantai ?? '1') : '-');

                $itemsList = $group->map(function($p) {
                    $isA = $p->tipe === 'aset';
                    return [
                        'id'       => $p->id,
                        'nama'     => $isA ? ($p->aset->nama_aset ?? '-') : ($p->ruangan->nama_ruangan ?? '-'),
                        'kode'     => $isA ? ($p->aset->kode_aset ?? '-') : ($p->ruangan->kode_ruangan ?? '-'),
                        'itemKode' => $isA ? ($p->aset->kode_aset ?? '-') : ($p->ruangan->kode_ruangan ?? '-'),
                        'tipe'     => $p->tipe,
                    ];
                })->values()->all();

                return [
                    'id'                   => $item->id,
                    'ids'                  => $group->pluck('id')->all(),
                    'kode'                 => $item->kode_peminjaman,
                    'peminjam'             => $item->peminjam->name ?? '-',
                    'role'                 => ucfirst($item->peminjam->role ?? '-'),
                    'tipe'                 => $jenis,
                    'nama'                 => $itemsList[0]['nama'] ?? '-',
                    'itemKode'             => $itemsList[0]['kode'] ?? '-',
                    'items_list'           => $itemsList,
                    'total_items'          => count($itemsList),
                    'lokasi'               => $lokasi,
                    'tanggal'              => $item->tanggal_pinjam ? $item->tanggal_pinjam->format('d/m/Y') : '-',
                    'tanggalKembali'       => $item->tanggal_kembali_rencana ? $item->tanggal_kembali_rencana->format('d/m/Y') : '-',
                    'jamMulai'             => $item->jam_mulai ? substr($item->jam_mulai, 0, 5) : null,
                    'jamSelesai'           => $item->jam_selesai ? substr($item->jam_selesai, 0, 5) : null,
                    'waktu'                => ($item->jam_mulai && $item->jam_selesai) ? (substr($item->jam_mulai, 0, 5) . ' - ' . substr($item->jam_selesai, 0, 5) . ' WITA') : null,
                    'tanggalKembaliAktual' => $item->tanggal_kembali_aktual ? $item->tanggal_kembali_aktual->format('d/m/Y') : null,
                    'status'               => $statusMap[$item->status] ?? ucfirst($item->status),
                    'status_raw'           => $item->status,
                    'is_multi_sesi'        => (bool) preg_match('/-[0-9]+$/', $item->kode_peminjaman),
                    'sesi_label'           => preg_match('/-([0-9]+)$/', $item->kode_peminjaman, $m) ? ('Sesi ' . $m[1]) : null,
                    'keterangan'           => $item->keperluan ?? '-',
                    'catatan'              => $item->catatan ?? null,
                    'created_at'           => $item->created_at ? $item->created_at->format('d/m/Y H:i') : '-',
                ];
            })->values();

        return Inertia::render('Peminjaman/Riwayat', [
            'riwayatProp' => $peminjaman
        ]);
    }

    /**
     * Redirect route /peminjaman/validasi ke tab Peminjaman Aktif
     */
    public function validasi(Request $request)
    {
        return redirect()->route('peminjaman.index', ['tab' => 'aktif']);
    }

    public function create(Request $request)
    {
        // Jalankan sinkronisasi otomatis
        self::sinkronkanJadwalBookingOtomatis();

        $user = auth()->user();
        $mode = $request->query('mode', 'pinjam'); // 'pinjam' | 'booking'

        // Ambil data guru langsung dari modul Data Master (Admin)
        $gurus = Guru::select('id', 'nama', 'nip')
            ->orderBy('nama', 'asc')
            ->get();

        // Ambil seluruh jadwal aktif & booking mendatang untuk deteksi bentrok & catatan sistem
        $activeSchedules = Peminjaman::whereIn('status', ['menunggu', 'disetujui', 'dipinjam', 'terlambat', 'booking'])
            ->select([
                'id',
                'kode_peminjaman',
                'tipe',
                'aset_id',
                'ruangan_id',
                'nama_peminjam',
                'tanggal_pinjam',
                'jam_mulai',
                'tanggal_kembali_rencana',
                'jam_selesai',
                'status',
                'is_booking',
                'keperluan'
            ])
            ->get();

        // Hanya aset modal yang tidak rusak / dihapus / dalam pemeliharaan (tetap muncul jika sedang dipinjam agar bisa dibooking untuk masa mendatang)
        $asetQuery = Aset::with('ruangan')
            ->whereNotIn('status', ['rusak', 'dihapus', 'hilang', 'dalam_pemeliharaan'])
            ->where(function ($q) {
                $q->where('kondisi_barang', 'Baik')
                  ->orWhere(function ($sub) {
                      $sub->whereNull('kondisi_barang')
                          ->where(function ($k) {
                              $k->whereNull('kondisi')
                                ->orWhere('kondisi', 'baik');
                          });
                  });
            })
            ->whereNotIn('kondisi_barang', ['Rusak', 'Rusak Ringan', 'Rusak Berat', 'rusak', 'rusak ringan', 'rusak berat'])
            ->whereNotIn('kondisi', ['rusak', 'rusak_ringan', 'rusak_berat'])
            ->where(function ($q) {
                $q->where('jenis_aset', 'Modal')
                  ->orWhereNull('jenis_aset');
            });

        if ($user && $user->role === 'kaprog' && $user->program_keahlian_id) {
            $asetQuery->where('program_keahlian_id', $user->program_keahlian_id);
        }

        $asets = $asetQuery->get()->map(function($a) use ($activeSchedules) {
            $itemSchedules = $activeSchedules->where('aset_id', $a->id)->map(function($s) {
                return [
                    'id'                     => $s->id,
                    'kode'                   => $s->kode_peminjaman,
                    'peminjam'               => $s->nama_peminjam,
                    'tanggal_mulai'          => $s->tanggal_pinjam ? $s->tanggal_pinjam->format('Y-m-d') : null,
                    'tanggal_selesai'        => $s->tanggal_kembali_rencana ? $s->tanggal_kembali_rencana->format('Y-m-d') : null,
                    'jam_mulai'              => $s->jam_mulai ? substr($s->jam_mulai, 0, 5) : null,
                    'jam_selesai'            => $s->jam_selesai ? substr($s->jam_selesai, 0, 5) : null,
                    'tanggal_mulai_format'   => $s->tanggal_pinjam ? $s->tanggal_pinjam->translatedFormat('d M Y') : '-',
                    'tanggal_selesai_format' => $s->tanggal_kembali_rencana ? $s->tanggal_kembali_rencana->translatedFormat('d M Y') : '-',
                    'waktu_label'            => ($s->jam_mulai && $s->jam_selesai) ? (substr($s->jam_mulai, 0, 5) . ' - ' . substr($s->jam_selesai, 0, 5)) : null,
                    'tipe_label'             => ($s->is_booking || $s->status === 'booking') ? 'Booking' : 'Sedang Dipinjam',
                    'status'                 => $s->status,
                    'keperluan'              => $s->keperluan,
                ];
            })->values();

            return [
                'id'             => $a->id,
                'kode_aset'      => $a->kode_aset ?? '-',
                'kode_barang'    => $a->kode_barang ?? ($a->kode_aset ? preg_replace('/\.\d{4}$/', '', $a->kode_aset) : '-'),
                'nomor_register' => $a->nomor_register ?? ($a->kode_aset ? substr(strrchr($a->kode_aset, '.'), 1) : '-'),
                'nama_aset'      => $a->nama_aset,
                'merek_tipe'     => $a->merek_tipe ?? '-',
                'kondisi_barang' => $a->kondisi_barang ?? 'Baik',
                'ruangan_id'     => $a->ruangan_id,
                'nama_ruangan'   => $a->ruangan ? $a->ruangan->nama_ruangan : '-',
                'status'         => ucfirst($a->status ?? 'Tersedia'),
                'jadwal'         => $itemSchedules,
            ];
        });

        // Semua ruangan yang bisa dipinjam dan tidak dalam perbaikan (tetap muncul meskipun status sedang digunakan agar bisa dibooking di masa mendatang)
        $ruangans = Ruangan::where('bisa_dipinjam', true)
            ->where(function ($q) {
                $q->whereNull('status')
                  ->orWhereNotIn('status', ['perbaikan', 'nonaktif', 'dihapus', 'rusak']);
            })
            ->get()
            ->map(function($r) use ($activeSchedules) {
                $roomSchedules = $activeSchedules->where('ruangan_id', $r->id)->map(function($s) {
                    return [
                        'id'                     => $s->id,
                        'kode'                   => $s->kode_peminjaman,
                        'peminjam'               => $s->nama_peminjam,
                        'tanggal_mulai'          => $s->tanggal_pinjam ? $s->tanggal_pinjam->format('Y-m-d') : null,
                        'tanggal_selesai'        => $s->tanggal_kembali_rencana ? $s->tanggal_kembali_rencana->format('Y-m-d') : null,
                        'jam_mulai'              => $s->jam_mulai ? substr($s->jam_mulai, 0, 5) : null,
                        'jam_selesai'            => $s->jam_selesai ? substr($s->jam_selesai, 0, 5) : null,
                        'tanggal_mulai_format'   => $s->tanggal_pinjam ? $s->tanggal_pinjam->translatedFormat('d M Y') : '-',
                        'tanggal_selesai_format' => $s->tanggal_kembali_rencana ? $s->tanggal_kembali_rencana->translatedFormat('d M Y') : '-',
                        'waktu_label'            => ($s->jam_mulai && $s->jam_selesai) ? (substr($s->jam_mulai, 0, 5) . ' - ' . substr($s->jam_selesai, 0, 5)) : null,
                        'tipe_label'             => ($s->is_booking || $s->status === 'booking') ? 'Booking' : 'Sedang Dipinjam',
                        'status'                 => $s->status,
                        'keperluan'              => $s->keperluan,
                    ];
                })->values();

                return [
                    'id'        => $r->id,
                    'kode'      => $r->kode_ruangan,
                    'nama'      => $r->nama_ruangan,
                    'kapasitas' => $r->kapasitas,
                    'status'    => ucfirst($r->status ?? 'Tersedia'),
                    'jadwal'    => $roomSchedules,
                ];
            });

        return Inertia::render('Peminjaman/Create', [
            'gurusProp'    => $gurus,
            'asetsProp'    => $asets,
            'ruangansProp' => $ruangans,
            'initialMode'  => $mode,
        ]);
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        $isAdminRole = in_array($user->role, ['waka', 'admin', 'operator']);

        if ($user && $user->role === 'guru' && $request->jenis !== 'ruangan') {
            return redirect()->back()->withErrors([
                'items' => 'Guru hanya dapat mengajukan peminjaman ruangan langsung. Peminjaman unit aset (barang) harus melalui Operator Sarpras atau Waka Sarpras.'
            ])->withInput();
        }

        $isRuangan = $request->jenis === 'ruangan';
        $isPerhari = $isRuangan && in_array($request->mode_jadwal, ['perhari', 'multi']);
        $isBeruntun = $isRuangan && in_array($request->mode_jadwal, ['beruntun', 'rentang']);

        $rules = [
            'jenis'          => 'required|in:barang,ruangan',
            'items'          => 'required|array|min:1',
            'items.*'        => 'integer',
            'keperluan'      => 'required|string|max:500',
            'catatan'        => 'nullable|string|max:1000',
            'is_booking'     => 'nullable|boolean',
            'mode_jadwal'    => 'nullable|in:rentang,multi,perhari,beruntun',
        ];

        if ($isPerhari) {
            $rules['jadwal_terpisah']               = 'required|array|min:1';
            $rules['jadwal_terpisah.*.tanggal']     = 'required|date';
            $rules['jadwal_terpisah.*.jam_mulai']   = 'required|string|max:10';
            $rules['jadwal_terpisah.*.jam_selesai'] = 'required|string|max:10';
        } else {
            $rules['tanggal_pinjam']  = 'required|date';
            $rules['tanggal_kembali'] = ($isBeruntun ? 'required' : 'nullable') . '|date|after_or_equal:tanggal_pinjam';
            $rules['jam_mulai']       = $isRuangan ? 'required|string|max:10' : 'nullable|string|max:10';
            $rules['jam_selesai']     = $isRuangan ? 'required|string|max:10' : 'nullable|string|max:10';
        }

        if ($isAdminRole) {
            $rules['kategori'] = 'required|in:internal,eksternal';
            $rules['nama_peminjam'] = 'required|string|max:255';
            
            if ($request->kategori === 'eksternal') {
                $rules['instansi_nama'] = 'required|string|max:255';
                $rules['instansi_alamat'] = 'nullable|string|max:500';
                $rules['instansi_penanggung_jawab'] = 'nullable|string|max:255';
                $rules['dokumen_pendukung'] = 'nullable|file|mimes:pdf,jpg,png,jpeg|max:8192';
            } else {
                $rules['identitas_peminjam'] = 'nullable|string|max:255'; // NIP/NISN dibuat opsional
            }
        }

        $messages = [
            'nama_peminjam.required'         => 'Nama lengkap peminjam wajib diisi.',
            'items.required'                 => 'Pilih minimal 1 unit aset atau ruangan.',
            'items.min'                      => 'Pilih minimal 1 unit aset atau ruangan.',
            'tanggal_pinjam.required'        => 'Tanggal pinjam / mulai wajib diisi.',
            'tanggal_kembali.required'       => 'Tanggal selesai pemakaian wajib diisi untuk peminjaman beruntun.',
            'tanggal_kembali.after_or_equal' => 'Tanggal selesai pemakaian harus sama atau setelah tanggal mulai pemakaian.',
            'jam_mulai.required'             => 'Waktu / Jam mulai peminjaman ruangan wajib diisi.',
            'jam_selesai.required'           => 'Waktu / Jam selesai peminjaman ruangan wajib diisi.',
            'jadwal_terpisah.required'       => 'Tentukan minimal 1 jadwal pemakaian ruangan.',
            'jadwal_terpisah.min'            => 'Tentukan minimal 1 jadwal pemakaian ruangan.',
            'keperluan.required'             => 'Keperluan peminjaman / kegiatan wajib diisi.',
            'instansi_nama.required'         => 'Nama instansi / lembaga peminjam wajib diisi.',
            'dokumen_pendukung.max'          => 'Ukuran file dokumen pendukung maksimal 8 MB.',
        ];

        $validated = $request->validate($rules, $messages);

        $dokumenPath = null;
        if ($request->hasFile('dokumen_pendukung')) {
            $dokumenPath = $request->file('dokumen_pendukung')->store('peminjaman_dokumen', 'public');
        }

        $tipe = $validated['jenis'] === 'barang' ? 'aset' : 'ruangan';
        $isBooking = $request->boolean('is_booking');
        $now = Carbon::now('Asia/Makassar');

        // Normalisasi slot jadwal pemakaian
        $slots = [];
        if ($isPerhari) {
            $rawSlots = collect($validated['jadwal_terpisah'])->sortBy([
                ['tanggal', 'asc'],
                ['jam_mulai', 'asc']
            ])->values()->all();

            foreach ($rawSlots as $idx => $s) {
                $jMulai = substr(trim($s['jam_mulai']), 0, 5);
                $jSelesai = substr(trim($s['jam_selesai']), 0, 5);

                if ($jSelesai <= $jMulai) {
                    $tglIndo = Carbon::parse($s['tanggal'])->translatedFormat('d F Y');
                    return redirect()->back()->withErrors([
                        'jadwal_terpisah' => "Pada jadwal hari {$tglIndo}, jam selesai ({$jSelesai}) harus lebih akhir dari jam mulai ({$jMulai})."
                    ])->withInput();
                }

                $slots[] = [
                    'tanggal_mulai'   => $s['tanggal'],
                    'tanggal_selesai' => $s['tanggal'],
                    'jam_mulai'       => $jMulai,
                    'jam_selesai'     => $jSelesai,
                ];
            }
        } else {
            $tglPinjamReq  = $validated['tanggal_pinjam'];
            $tglKembaliReq = !empty($validated['tanggal_kembali']) ? $validated['tanggal_kembali'] : $tglPinjamReq;
            $jamMulaiReq   = !empty($validated['jam_mulai']) ? substr(trim($validated['jam_mulai']), 0, 5) : null;
            $jamSelesaiReq = !empty($validated['jam_selesai']) ? substr(trim($validated['jam_selesai']), 0, 5) : null;

            if ($tipe === 'ruangan' && $tglPinjamReq === $tglKembaliReq && $jamMulaiReq && $jamSelesaiReq) {
                if ($jamSelesaiReq <= $jamMulaiReq) {
                    return redirect()->back()->withErrors([
                        'jam_selesai' => 'Jam selesai harus lebih akhir dari jam mulai.'
                    ])->withInput();
                }
            }

            $slots = [[
                'tanggal_mulai'   => $tglPinjamReq,
                'tanggal_selesai' => $tglKembaliReq,
                'jam_mulai'       => $jamMulaiReq,
                'jam_selesai'     => $jamSelesaiReq,
            ]];
        }

        // Validasi Kelaikan dan Bentrok Jadwal (Overlap Validation) untuk setiap item dan setiap slot
        foreach ($validated['items'] as $itemId) {
            if ($tipe === 'aset') {
                $itemObj = Aset::find($itemId);
                if (!$itemObj) continue;
                $isDamaged = in_array(strtolower($itemObj->kondisi_barang ?? ''), ['rusak', 'rusak ringan', 'rusak berat'])
                    || in_array(strtolower($itemObj->kondisi ?? ''), ['rusak', 'rusak_ringan', 'rusak_berat'])
                    || in_array(strtolower($itemObj->status ?? ''), ['rusak', 'dihapus', 'hilang', 'dalam_pemeliharaan']);
                if ($isDamaged) {
                    $namaItem = $itemObj->nama_aset . ' (' . ($itemObj->kode_aset ?? $itemObj->nomor_register) . ')';
                    return redirect()->back()->withErrors([
                        'items' => "{$namaItem} tidak dapat dipinjam karena tercatat dalam kondisi rusak atau pemeliharaan."
                    ])->withInput();
                }
            } else {
                $itemObj = Ruangan::find($itemId);
                if (!$itemObj) continue;
                if (in_array(strtolower($itemObj->status ?? ''), ['perbaikan', 'nonaktif', 'dihapus', 'rusak'])) {
                    return redirect()->back()->withErrors([
                        'items' => "Ruangan {$itemObj->nama_ruangan} sedang dalam perbaikan atau non-aktif."
                    ])->withInput();
                }
            }

            // Validasi bentrok untuk masing-masing slot jadwal yang dipilih
            foreach ($slots as $slot) {
                $sStart = $slot['tanggal_mulai'];
                $sEnd   = $slot['tanggal_selesai'];
                $sJamM  = $slot['jam_mulai'];
                $sJamS  = $slot['jam_selesai'];

                $dateOverlaps = Peminjaman::where($tipe === 'aset' ? 'aset_id' : 'ruangan_id', $itemId)
                    ->whereIn('status', ['menunggu', 'disetujui', 'dipinjam', 'terlambat', 'booking'])
                    ->where(function ($q) use ($sStart, $sEnd) {
                        $q->where('tanggal_pinjam', '<=', $sEnd)
                          ->where('tanggal_kembali_rencana', '>=', $sStart);
                    })
                    ->get();

                $conflict = null;
                foreach ($dateOverlaps as $cand) {
                    $candStart = $cand->tanggal_pinjam ? $cand->tanggal_pinjam->format('Y-m-d') : null;
                    $candEnd   = $cand->tanggal_kembali_rencana ? $cand->tanggal_kembali_rencana->format('Y-m-d') : $candStart;

                    if ($tipe === 'ruangan' && $sStart === $sEnd && $candStart === $candEnd && $sStart === $candStart) {
                        if ($sJamM && $sJamS && $cand->jam_mulai && $cand->jam_selesai) {
                            $candStartH = substr($cand->jam_mulai, 0, 5);
                            $candEndH   = substr($cand->jam_selesai, 0, 5);

                            if ($sJamM < $candEndH && $sJamS > $candStartH) {
                                $conflict = $cand;
                                break;
                            } else {
                                continue;
                            }
                        }
                    }

                    $conflict = $cand;
                    break;
                }

                if ($conflict) {
                    $namaItem = $tipe === 'aset' 
                        ? ($itemObj->nama_aset . ' (' . ($itemObj->kode_aset ?? $itemObj->nomor_register) . ')') 
                        : ($itemObj->nama_ruangan . ' (' . $itemObj->kode_ruangan . ')');

                    $tglSlotText = Carbon::parse($sStart)->translatedFormat('d F Y');
                    $jamSlotText = ($sJamM && $sJamS) ? " (Pukul {$sJamM} - {$sJamS} WITA)" : "";
                    $tipeKonflik = ($conflict->is_booking || $conflict->status === 'booking') ? 'Jadwal Booking' : 'Peminjaman Aktif';

                    return redirect()->back()->withErrors([
                        'items' => "{$namaItem} tidak dapat digunakan pada {$tglSlotText}{$jamSlotText} karena bertabrakan dengan {$tipeKonflik} (Kode: {$conflict->kode_peminjaman}, Peminjam: {$conflict->nama_peminjam})."
                    ])->withInput();
                }
            }
        }

        $totalSlots = count($slots);
        $ringkasanMultiHari = null;
        if ($totalSlots > 1) {
            $ringkasanMultiHari = collect($slots)->map(function($s, $idx) {
                $t = Carbon::parse($s['tanggal_mulai'])->translatedFormat('d/m/Y');
                $w = ($s['jam_mulai'] && $s['jam_selesai']) ? "({$s['jam_mulai']}-{$s['jam_selesai']} WITA)" : '';
                return "Hari " . ($idx + 1) . ": {$t} {$w}";
            })->implode(' dan ');
        }

        $hasOtherNotice = false;
        $kodePrefix = $isBooking ? 'BKG-' : 'PJM-';
        $isPerhariMode = in_array($request->mode_jadwal, ['perhari', 'multi']);
        $baseRandom = strtoupper(Str::random(($totalSlots > 1 || $isPerhariMode) ? 5 : 6));

        foreach ($validated['items'] as $itemId) {
            $kondisiAwal = 'Baik';
            if ($tipe === 'aset') {
                $itemAset = Aset::find($itemId);
                if ($itemAset) {
                    $kondisiAwal = $itemAset->kondisi_barang ?: 'Baik';
                }
            }

            foreach ($slots as $slotIdx => $slot) {
                $kode = ($totalSlots > 1 || $isPerhariMode) 
                    ? "{$kodePrefix}{$baseRandom}-" . ($slotIdx + 1)
                    : "{$kodePrefix}{$baseRandom}";

                // Evaluasi otomatis: Apakah waktu mulai pemakaian sudah tiba saat ini?
                $slotStartDateTime = Carbon::parse($slot['tanggal_mulai'] . ' ' . ($slot['jam_mulai'] ?: '00:00:00'), 'Asia/Makassar');
                $isSlotCurrentOrPast = $now->gte($slotStartDateTime);

                if ($isSlotCurrentOrPast) {
                    $slotStatus = $isAdminRole ? 'dipinjam' : 'menunggu';
                    $slotIsBooking = false;
                } else {
                    $slotStatus = $isBooking ? 'booking' : ($isAdminRole ? 'dipinjam' : 'menunggu');
                    $slotIsBooking = $isBooking;
                }

                $disetujui_oleh = ($isAdminRole && in_array($slotStatus, ['dipinjam', 'disetujui', 'booking'])) ? $user->id : null;

                // Catat agenda lain yang tersimpan pada sistem
                $otherSchedules = Peminjaman::where($tipe === 'aset' ? 'aset_id' : 'ruangan_id', $itemId)
                    ->whereIn('status', ['menunggu', 'disetujui', 'dipinjam', 'terlambat', 'booking'])
                    ->get();

                $catatanParts = [];
                if (!empty($validated['catatan'])) {
                    $catatanParts[] = trim($validated['catatan']);
                }
                if ($totalSlots > 1) {
                    $catatanParts[] = "[Rangkaian Multi-Hari: Sesi " . ($slotIdx + 1) . " dari {$totalSlots} | {$ringkasanMultiHari}]";
                }
                if ($otherSchedules->isNotEmpty()) {
                    $hasOtherNotice = true;
                    $infoJadwalLain = $otherSchedules->map(function($os) {
                        $tMulai = Carbon::parse($os->tanggal_pinjam)->translatedFormat('d/m/Y');
                        $tSelesai = Carbon::parse($os->tanggal_kembali_rencana)->translatedFormat('d/m/Y');
                        $tipeLabel = ($os->is_booking || $os->status === 'booking') ? 'Booking' : 'Sedang Dipinjam';
                        return "{$tipeLabel} ({$tMulai} s/d {$tSelesai}) oleh {$os->nama_peminjam}";
                    })->implode('; ');
                    $catatanParts[] = "[Catatan Sistem: Unit juga memiliki agenda lain: {$infoJadwalLain}]";
                }

                $catatanFinal = !empty($catatanParts) ? implode("\n", $catatanParts) : null;

                $peminjaman = Peminjaman::create([
                    'kode_peminjaman'           => $kode,
                    'user_id'                   => $isAdminRole ? null : $user->id,
                    'kategori_peminjam'         => $isAdminRole ? $validated['kategori'] : 'internal',
                    'nama_peminjam'             => $isAdminRole ? $validated['nama_peminjam'] : $user->name,
                    'identitas_peminjam'        => $isAdminRole && $validated['kategori'] === 'internal' ? ($validated['identitas_peminjam'] ?? null) : ($isAdminRole ? null : $user->email),
                    'instansi_nama'             => $isAdminRole && $validated['kategori'] === 'eksternal' ? ($validated['instansi_nama'] ?? null) : null,
                    'instansi_alamat'           => $isAdminRole && $validated['kategori'] === 'eksternal' ? ($validated['instansi_alamat'] ?? null) : null,
                    'instansi_penanggung_jawab' => $isAdminRole && $validated['kategori'] === 'eksternal' ? ($validated['instansi_penanggung_jawab'] ?? null) : null,
                    'dokumen_pendukung'         => $dokumenPath,
                    'tipe'                      => $tipe,
                    'aset_id'                   => $tipe === 'aset'    ? $itemId : null,
                    'ruangan_id'                => $tipe === 'ruangan' ? $itemId : null,
                    'jumlah'                    => 1,
                    'keperluan'                 => $validated['keperluan'],
                    'tanggal_pinjam'            => $slot['tanggal_mulai'],
                    'jam_mulai'                 => $slot['jam_mulai'],
                    'tanggal_kembali_rencana'   => $slot['tanggal_selesai'],
                    'jam_selesai'               => $slot['jam_selesai'],
                    'catatan'                   => $catatanFinal,
                    'kondisi_awal'              => $kondisiAwal,
                    'status'                    => $slotStatus,
                    'disetujui_oleh'            => $disetujui_oleh,
                    'is_booking'                => $slotIsBooking,
                ]);

                if ($slotStatus === 'dipinjam') {
                    if ($tipe === 'aset') {
                        Aset::where('id', $itemId)->update(['status' => 'dipinjam']);
                    } else if ($tipe === 'ruangan') {
                        Ruangan::where('id', $itemId)->update(['status' => 'digunakan']);
                    }
                }
            }
        }

        if (!$isAdminRole) {
            $adminIds = User::whereIn('role', ['admin', 'waka'])->pluck('id')->toArray();
            $titleNotif = $isBooking ? 'Pengajuan Booking Aset Baru' : 'Pengajuan Peminjaman Baru';
            $msgNotif   = $isBooking 
                ? "{$user->name} mengajukan booking " . count($validated['items']) . " {$tipe} untuk tanggal {$validated['tanggal_pinjam']}."
                : "{$user->name} mengajukan peminjaman " . count($validated['items']) . " {$tipe}.";

            NotifikasiService::kirimMassal(
                $adminIds, 
                $titleNotif, 
                $msgNotif, 
                '/peminjaman', 
                'info'
            );
        }

        $suksesMsg = $isBooking 
            ? 'Catatan booking jadwal aset/ruangan berhasil dibuat.'
            : 'Peminjaman berhasil ' . ($isAdminRole ? 'diproses.' : 'diajukan.');

        if ($hasOtherNotice) {
            $suksesMsg .= ' (Catatan Sistem: Tersimpan referensi agenda lain pada unit ini).';
        }

        if (!$isAdminRole) {
            $redirectRoute = ($user->role === 'guru') ? 'guru.riwayat.peminjaman' : 'user.riwayat.peminjaman';
            return redirect()->route($redirectRoute)->with('success', $suksesMsg);
        }

        return redirect()->route('peminjaman.index')->with('success', $suksesMsg);
    }

    public function show($id)
    {
        self::sinkronkanJadwalBookingOtomatis();

        $item = Peminjaman::with(['peminjam', 'aset.ruangan', 'ruangan', 'disetujuiOleh', 'diterimaOleh', 'laporanKerusakan'])->findOrFail($id);

        $relatedItems = [];
        if ($item->kode_peminjaman) {
            $baseKode = preg_replace('/-[0-9]+$/', '', $item->kode_peminjaman);
            $relatedItems = Peminjaman::where(function($q) use ($item, $baseKode) {
                    $q->where('kode_peminjaman', $item->kode_peminjaman)
                      ->orWhere('kode_peminjaman', 'like', "{$baseKode}-%")
                      ->orWhere('kode_peminjaman', $baseKode);
                })
                ->where('id', '!=', $item->id)
                ->with(['aset.ruangan', 'ruangan'])
                ->get();
        }

        return Inertia::render('Peminjaman/Detail', [
            'id'             => $id, 
            'peminjamanProp' => $item,
            'relatedItems'   => $relatedItems,
        ]);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|string',
        ]);

        $peminjaman = Peminjaman::findOrFail($id);
        $statusLower = strtolower($request->status);

        $updateData = ['status' => $statusLower];

        if (in_array($statusLower, ['disetujui', 'dipinjam'])) {
            $updateData['disetujui_oleh'] = auth()->id();

            // Cek jika saat persetujuan ada peminjaman lain yang bertabrakan rentang waktunya
            $field = $peminjaman->tipe === 'aset' ? 'aset_id' : 'ruangan_id';
            $targetItemId = $peminjaman->$field;

            if ($targetItemId && $peminjaman->tanggal_pinjam && $peminjaman->tanggal_kembali_rencana) {
                $tglPinjamP   = $peminjaman->tanggal_pinjam->format('Y-m-d');
                $tglKembaliP  = $peminjaman->tanggal_kembali_rencana->format('Y-m-d');
                $jamMulaiP    = $peminjaman->jam_mulai ? substr($peminjaman->jam_mulai, 0, 5) : null;
                $jamSelesaiP  = $peminjaman->jam_selesai ? substr($peminjaman->jam_selesai, 0, 5) : null;

                $dateOverlaps = Peminjaman::where('id', '!=', $peminjaman->id)
                    ->where($field, $targetItemId)
                    ->whereIn('status', ['disetujui', 'dipinjam', 'terlambat', 'booking'])
                    ->where(function ($q) use ($peminjaman) {
                        $q->where('tanggal_pinjam', '<=', $peminjaman->tanggal_kembali_rencana)
                          ->where('tanggal_kembali_rencana', '>=', $peminjaman->tanggal_pinjam);
                    })
                    ->get();

                $conflict = null;
                foreach ($dateOverlaps as $cand) {
                    $candStart = $cand->tanggal_pinjam ? $cand->tanggal_pinjam->format('Y-m-d') : null;
                    $candEnd   = $cand->tanggal_kembali_rencana ? $cand->tanggal_kembali_rencana->format('Y-m-d') : $candStart;

                    if ($peminjaman->tipe === 'ruangan' && $tglPinjamP === $tglKembaliP && $candStart === $candEnd && $tglPinjamP === $candStart) {
                        if ($jamMulaiP && $jamSelesaiP && $cand->jam_mulai && $cand->jam_selesai) {
                            $candStartH = substr($cand->jam_mulai, 0, 5);
                            $candEndH   = substr($cand->jam_selesai, 0, 5);

                            if ($jamMulaiP < $candEndH && $jamSelesaiP > $candStartH) {
                                $conflict = $cand;
                                break;
                            } else {
                                continue;
                            }
                        }
                    }

                    $conflict = $cand;
                    break;
                }

                if ($conflict) {
                    $tgl1 = Carbon::parse($conflict->tanggal_pinjam)->translatedFormat('d F Y');
                    $tgl2 = Carbon::parse($conflict->tanggal_kembali_rencana)->translatedFormat('d F Y');
                    $wkt  = ($conflict->jam_mulai && $conflict->jam_selesai) ? (' (Pukul ' . substr($conflict->jam_mulai, 0, 5) . ' - ' . substr($conflict->jam_selesai, 0, 5) . ' WITA)') : '';
                    $txtPeriode = $tgl1 === $tgl2 ? "{$tgl1}{$wkt}" : "periode {$tgl1} s/d {$tgl2}{$wkt}";
                    return redirect()->back()->withErrors([
                        'error' => "Tidak dapat menyetujui karena bertabrakan dengan jadwal ({$conflict->kode_peminjaman}, {$conflict->nama_peminjam}) pada {$txtPeriode}."
                    ]);
                }
            }
        }

        $peminjaman->update($updateData);

        if ($statusLower === 'dipinjam') {
            if ($peminjaman->tipe === 'ruangan' && $peminjaman->ruangan_id) {
                Ruangan::where('id', $peminjaman->ruangan_id)->update(['status' => 'digunakan']);
            } else if ($peminjaman->tipe === 'aset' && $peminjaman->aset_id) {
                Aset::where('id', $peminjaman->aset_id)->update(['status' => 'dipinjam']);
            }
        }

        if ($peminjaman->user_id) {
            $pesan = $statusLower === 'disetujui' 
                ? "Pengajuan peminjaman Anda (Kode: {$peminjaman->kode_peminjaman}) telah disetujui."
                : "Pengajuan peminjaman Anda (Kode: {$peminjaman->kode_peminjaman}) telah ditolak.";
            
            NotifikasiService::kirim(
                $peminjaman->user_id,
                'Update Status Peminjaman',
                $pesan,
                '/peminjaman/' . $peminjaman->id,
                $statusLower === 'disetujui' ? 'success' : 'danger'
            );
        }

        return redirect()->back()->with('success', 'Status peminjaman berhasil diperbarui.');
    }

    /**
     * Fitur Pengembalian Aset:
     * Mencatat kondisi awal vs kondisi setelah dikembalikan,
     * memperbarui status master aset (misal: Baik -> Rusak),
     * dan mencatat tanggal pengembalian aktual.
     */
    public function validasiPengembalian(Request $request, $id)
    {
        $request->validate([
            'kondisi_kembali'        => 'required|in:Baik,Rusak Ringan,Rusak Berat',
            'tanggal_kembali_aktual' => 'required|date',
            'catatan_pengembalian'   => 'nullable|string|max:1000',
        ]);

        $peminjaman = Peminjaman::with(['peminjam', 'aset', 'ruangan'])->findOrFail($id);
        $tglAktual  = $request->tanggal_kembali_aktual;
        $allSamePeminjaman = Peminjaman::where('kode_peminjaman', $peminjaman->kode_peminjaman)->get();

        foreach ($allSamePeminjaman as $p) {
            $p->update([
                'status'                 => 'dikembalikan',
                'tanggal_kembali_aktual' => $tglAktual,
                'kondisi_kembali'        => $request->kondisi_kembali,
                'catatan_pengembalian'   => $request->catatan_pengembalian,
                'diterima_oleh'          => auth()->id(),
                'is_booking'             => false,
            ]);

            // Perbarui kondisi dan status pada master Aset
            if ($p->tipe === 'aset' && $p->aset_id) {
                $aset = Aset::find($p->aset_id);
                if ($aset) {
                    $kondisi = $request->kondisi_kembali;
                    if ($kondisi === 'Rusak Berat') {
                        $aset->update([
                            'status'         => 'tersedia',
                            'kondisi'        => 'rusak_berat',
                            'kondisi_barang' => 'Rusak Berat'
                        ]);
                    } else if ($kondisi === 'Rusak Ringan') {
                        $aset->update([
                            'status'         => 'tersedia',
                            'kondisi'        => 'rusak_ringan',
                            'kondisi_barang' => 'Rusak Ringan'
                        ]);
                    } else {
                        $aset->update([
                            'status'         => 'tersedia',
                            'kondisi'        => 'baik',
                            'kondisi_barang' => 'Baik'
                        ]);
                    }
                }
            } else if ($p->tipe === 'ruangan' && $p->ruangan_id) {
                $ruangan = Ruangan::find($p->ruangan_id);
                if ($ruangan) {
                    if ($request->kondisi_kembali !== 'Baik') {
                        $ruangan->update(['status' => 'perbaikan']);
                    } else {
                        $ruangan->update(['status' => 'tersedia']);
                    }
                }
            }
        }

        $pesan = 'Pengembalian barang berhasil dicatat.';
        if ($request->kondisi_kembali !== 'Baik') {
            $pesan .= ' Catatan kondisi aset telah diperbarui menjadi ' . $request->kondisi_kembali . '.';
        }

        return redirect()->back()->with('success', $pesan);
    }

    /**
     * Mengaktifkan jadwal booking menjadi peminjaman aktif.
     */
    public function aktifkanBooking($id)
    {
        $peminjaman = Peminjaman::findOrFail($id);
        $baseKode = preg_replace('/-[0-9]+$/', '', $peminjaman->kode_peminjaman);

        $allSameBooking = Peminjaman::where(function($q) use ($peminjaman, $baseKode) {
            $q->where('kode_peminjaman', $peminjaman->kode_peminjaman)
              ->orWhere('kode_peminjaman', 'like', "{$baseKode}-%")
              ->orWhere('kode_peminjaman', $baseKode);
        })->get();

        foreach ($allSameBooking as $p) {
            $p->update([
                'is_booking' => false,
                'status'     => 'dipinjam',
            ]);

            if ($p->tipe === 'aset' && $p->aset_id) {
                Aset::where('id', $p->aset_id)->update(['status' => 'dipinjam']);
            } else if ($p->tipe === 'ruangan' && $p->ruangan_id) {
                Ruangan::where('id', $p->ruangan_id)->update(['status' => 'digunakan']);
            }
        }

        return redirect()->back()->with('success', 'Booking berhasil diaktifkan menjadi peminjaman aktif.');
    }

    /**
     * Otomatisasi pengaktifan jadwal booking aset/ruangan yang telah tiba waktunya.
     * Jika waktu saat ini (WITA) sudah mencapai atau melewati jadwal tanggal dan jam mulai,
     * status booking otomatis dialihkan menjadi 'dipinjam' (peminjaman aktif)
     * dan unit ruangan diubah menjadi 'digunakan' / aset menjadi 'dipinjam'.
     */
    public static function sinkronkanJadwalBookingOtomatis(): int
    {
        $now = Carbon::now('Asia/Makassar');
        $today = $now->toDateString();
        $currentTime = $now->format('H:i');

        // Ambil semua jadwal booking yang belum aktif dan belum dibatalkan/dikembalikan
        $candidates = Peminjaman::with(['aset', 'ruangan'])
            ->where(function ($q) {
                $q->where('is_booking', true)
                  ->orWhere('status', 'booking');
            })
            ->whereNotIn('status', ['dibatalkan', 'dikembalikan', 'ditolak'])
            ->whereNotNull('tanggal_pinjam')
            ->get();

        $activatedCount = 0;

        foreach ($candidates as $p) {
            $tglPinjam = $p->tanggal_pinjam ? $p->tanggal_pinjam->format('Y-m-d') : null;
            if (!$tglPinjam) continue;

            $shouldActivate = false;

            // Jika tanggal mulai sudah di masa lalu (misal kemarin atau hari sebelumnya)
            if ($tglPinjam < $today) {
                $shouldActivate = true;
            } elseif ($tglPinjam === $today) {
                // Jika hari ini: periksa jam mulai
                if ($p->jam_mulai) {
                    $jamMulai = substr(trim($p->jam_mulai), 0, 5);
                    if ($currentTime >= $jamMulai) {
                        $shouldActivate = true;
                    }
                } else {
                    // Jika tidak ditentukan jam mulai spesifik, aktif sejak awal hari
                    $shouldActivate = true;
                }
            }

            if ($shouldActivate) {
                $tglKembali = $p->tanggal_kembali_rencana ? $p->tanggal_kembali_rencana->format('Y-m-d') : $tglPinjam;
                $jamSelesai = $p->jam_selesai ? substr(trim($p->jam_selesai), 0, 5) : '23:59';
                $hasEnded = ($tglKembali < $today || ($tglKembali === $today && $currentTime > $jamSelesai));

                if ($p->tipe === 'ruangan') {
                    if ($hasEnded) {
                        // Ruangan otomatis selesai & divalidasi pengembaliannya oleh sistem jika jadwal telah usai
                        $p->update([
                            'is_booking'             => false,
                            'status'                 => 'dikembalikan',
                            'tanggal_kembali_aktual' => Carbon::parse($tglKembali),
                            'kondisi_kembali'        => $p->kondisi_kembali ?: 'Baik',
                            'catatan_pengembalian'   => $p->catatan_pengembalian ?: null,
                        ]);

                        if ($p->ruangan_id) {
                            $hasOtherActive = Peminjaman::where('ruangan_id', $p->ruangan_id)
                                ->where('id', '!=', $p->id)
                                ->whereIn('status', ['dipinjam', 'booking'])
                                ->exists();
                            if (!$hasOtherActive) {
                                Ruangan::where('id', $p->ruangan_id)
                                    ->whereNotIn('status', ['perbaikan', 'nonaktif', 'dihapus', 'rusak'])
                                    ->update(['status' => 'tersedia']);
                            }
                        }
                    } else {
                        // Ruangan sedang aktif digunakan saat ini
                        $p->update([
                            'is_booking' => false,
                            'status'     => 'dipinjam',
                        ]);

                        if ($p->ruangan_id) {
                            Ruangan::where('id', $p->ruangan_id)
                                ->whereNotIn('status', ['perbaikan', 'nonaktif', 'dihapus', 'rusak'])
                                ->update(['status' => 'digunakan']);
                        }
                    }
                } else {
                    // Peminjaman Aset Barang: jika melewati batas waktu pengembalian, statusnya 'terlambat'
                    $newStatus = $hasEnded ? 'terlambat' : 'dipinjam';
                    $p->update([
                        'is_booking' => false,
                        'status'     => $newStatus,
                    ]);

                    if ($p->aset_id) {
                        Aset::where('id', $p->aset_id)
                            ->whereNotIn('status', ['rusak', 'dihapus', 'hilang', 'dalam_pemeliharaan'])
                            ->update(['status' => 'dipinjam']);
                    }
                }

                // Kirim notifikasi ke peminjam jika akun user terdaftar dan jadwal masih aktif berjalan
                if ($p->user_id && !$hasEnded) {
                    $itemNama = $p->tipe === 'aset' ? ($p->aset->nama_aset ?? 'Aset') : ($p->ruangan->nama_ruangan ?? 'Ruangan');
                    $pesanNotif = "Jadwal booking ({$p->kode_peminjaman}) untuk {$itemNama} telah memasuki waktu pemakaian dan kini aktif.";
                    NotifikasiService::kirim(
                        $p->user_id,
                        'Jadwal Peminjaman Aktif',
                        $pesanNotif,
                        '/peminjaman/' . $p->id,
                        'info'
                    );
                }

                $activatedCount++;
            }
        }

        // Cek juga peminjaman aktif yang sudah melewati tanggal/jam batas kembali:
        // 1. Ruangan: Selesai otomatis oleh sistem (status 'dikembalikan', ruangan menjadi 'tersedia')
        // 2. Aset Barang: Berubah status menjadi 'terlambat' (memerlukan validasi manual pengembalian fisik barang)
        $activeLoans = Peminjaman::where('is_booking', false)
            ->whereIn('status', ['dipinjam', 'terlambat'])
            ->whereNotNull('tanggal_kembali_rencana')
            ->get();

        foreach ($activeLoans as $al) {
            $tglR = $al->tanggal_kembali_rencana->format('Y-m-d');
            $jamS = $al->jam_selesai ? substr(trim($al->jam_selesai), 0, 5) : '23:59';
            $hasEnded = ($tglR < $today || ($tglR === $today && $currentTime > $jamS));

            if ($hasEnded) {
                if ($al->tipe === 'ruangan') {
                    // Validasi pengembalian ruangan otomatis oleh sistem
                    $al->update([
                        'status'                 => 'dikembalikan',
                        'tanggal_kembali_aktual' => Carbon::parse($tglR),
                        'kondisi_kembali'        => $al->kondisi_kembali ?: 'Baik',
                        'catatan_pengembalian'   => $al->catatan_pengembalian ?: null,
                    ]);

                    // Kembalikan status ruangan ke tersedia jika tidak ada peminjaman aktif lain
                    if ($al->ruangan_id) {
                        $hasOtherActive = Peminjaman::where('ruangan_id', $al->ruangan_id)
                            ->where('id', '!=', $al->id)
                            ->whereIn('status', ['dipinjam', 'booking'])
                            ->exists();
                        if (!$hasOtherActive) {
                            Ruangan::where('id', $al->ruangan_id)
                                ->whereNotIn('status', ['perbaikan', 'nonaktif', 'dihapus', 'rusak'])
                                ->update(['status' => 'tersedia']);
                        }
                    }
                } else {
                    // Peminjaman aset barang yang melewati batas waktu menjadi terlambat (memerlukan validasi manual pengembalian fisik)
                    if ($al->status !== 'terlambat') {
                        $al->update(['status' => 'terlambat']);
                    }
                }
            }
        }

        return $activatedCount;
    }

    /**
     * Membatalkan dan menghapus catatan booking jadwal yang salah.
     */
    public function batalkanBooking($id)
    {
        $peminjaman = Peminjaman::findOrFail($id);
        $baseKode = preg_replace('/-[0-9]+$/', '', $peminjaman->kode_peminjaman);

        $records = Peminjaman::where(function($q) use ($peminjaman, $baseKode) {
            $q->where('kode_peminjaman', $peminjaman->kode_peminjaman)
              ->orWhere('kode_peminjaman', 'like', "{$baseKode}-%")
              ->orWhere('kode_peminjaman', $baseKode);
        })->get();

        $deletedIds = $records->pluck('id')->all();

        foreach ($records as $rec) {
            // Sinkronkan status ruangan atau aset jika sedang ditandai
            if ($rec->tipe === 'ruangan' && $rec->ruangan_id) {
                $hasOtherActive = Peminjaman::where('ruangan_id', $rec->ruangan_id)
                    ->whereNotIn('id', $deletedIds)
                    ->whereIn('status', ['dipinjam', 'booking'])
                    ->exists();
                if (!$hasOtherActive) {
                    Ruangan::where('id', $rec->ruangan_id)
                        ->whereNotIn('status', ['perbaikan', 'nonaktif', 'dihapus', 'rusak'])
                        ->update(['status' => 'tersedia']);
                }
            } elseif ($rec->tipe === 'aset' && $rec->aset_id) {
                $hasOtherActive = Peminjaman::where('aset_id', $rec->aset_id)
                    ->whereNotIn('id', $deletedIds)
                    ->whereIn('status', ['dipinjam', 'booking'])
                    ->exists();
                if (!$hasOtherActive) {
                    Aset::where('id', $rec->aset_id)
                        ->whereNotIn('status', ['rusak', 'dihapus', 'hilang', 'dalam_pemeliharaan'])
                        ->update(['status' => 'tersedia']);
                }
            }

            // Hapus berkas pendukung jika ada dan tidak dipakai peminjaman lain
            if ($rec->dokumen_pendukung && \Illuminate\Support\Facades\Storage::disk('public')->exists($rec->dokumen_pendukung)) {
                $otherUses = Peminjaman::where('dokumen_pendukung', $rec->dokumen_pendukung)
                    ->whereNotIn('id', $deletedIds)
                    ->exists();
                if (!$otherUses) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($rec->dokumen_pendukung);
                }
            }

            // Hapus record booking dari database karena merupakan jadwal yang salah
            $rec->delete();
        }

        if (url()->previous() && str_contains(url()->previous(), '/peminjaman/' . $id)) {
            return redirect()->route('peminjaman.index')->with('success', 'Jadwal booking yang salah berhasil dibatalkan dan dihapus.');
        }

        return redirect()->back()->with('success', 'Jadwal booking yang salah berhasil dibatalkan dan dihapus.');
    }

    /**
     * Memperbarui informasi dan jadwal booking / reservasi peminjaman.
     */
    public function updateBooking(Request $request, $id)
    {
        $peminjaman = Peminjaman::findOrFail($id);
        $baseKode = preg_replace('/-[0-9]+$/', '', $peminjaman->kode_peminjaman);

        // Ambil semua record peminjaman yang tergabung dalam transaksi booking ini
        $group = Peminjaman::where(function($q) use ($peminjaman, $baseKode) {
            $q->where('kode_peminjaman', $peminjaman->kode_peminjaman)
              ->orWhere('kode_peminjaman', 'like', "{$baseKode}-%")
              ->orWhere('kode_peminjaman', $baseKode);
        })->get();

        $groupIds = $group->pluck('id')->all();

        $rules = [
            'nama_peminjam'             => 'required|string|max:255',
            'kategori_peminjam'        => 'nullable|in:internal,eksternal',
            'identitas_peminjam'       => 'nullable|string|max:255',
            'instansi_nama'            => 'nullable|string|max:255',
            'instansi_penanggung_jawab' => 'nullable|string|max:255',
            'keperluan'                => 'required|string|max:500',
            'dokumen_pendukung'        => 'nullable|file|mimes:pdf,jpg,png,jpeg|max:8192',
        ];

        $isMultiSesi = $request->boolean('is_multi_sesi') || ($request->has('sesi_list') && is_array($request->sesi_list) && count($request->sesi_list) > 1);

        if ($isMultiSesi) {
            $rules['sesi_list']                           = 'required|array|min:1';
            $rules['sesi_list.*.kode']                    = 'required|string';
            $rules['sesi_list.*.tanggal_pinjam']          = 'required|date';
            $rules['sesi_list.*.tanggal_kembali_rencana'] = 'nullable|date';
            $rules['sesi_list.*.jam_mulai']               = 'nullable|string|max:10';
            $rules['sesi_list.*.jam_selesai']             = 'nullable|string|max:10';
        } else {
            $rules['tanggal_pinjam']           = 'required|date';
            $rules['tanggal_kembali_rencana']  = 'nullable|date|after_or_equal:tanggal_pinjam';
            $rules['jam_mulai']                = 'nullable|string|max:10';
            $rules['jam_selesai']              = 'nullable|string|max:10';
        }

        $messages = [
            'nama_peminjam.required'                 => 'Nama lengkap peminjam wajib diisi.',
            'keperluan.required'                     => 'Keperluan peminjaman / kegiatan wajib diisi.',
            'tanggal_pinjam.required'                => 'Tanggal pinjam / mulai wajib diisi.',
            'tanggal_kembali_rencana.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai peminjaman.',
            'dokumen_pendukung.max'                  => 'Ukuran file dokumen pendukung maksimal 8 MB.',
        ];

        $validated = $request->validate($rules, $messages);

        // Siapkan slot jadwal untuk divalidasi bentroknya
        $slotsToValidate = [];

        if ($isMultiSesi) {
            foreach ($validated['sesi_list'] as $s) {
                $jMulai = !empty($s['jam_mulai']) ? substr(trim($s['jam_mulai']), 0, 5) : null;
                $jSelesai = !empty($s['jam_selesai']) ? substr(trim($s['jam_selesai']), 0, 5) : null;

                if ($jMulai && $jSelesai && $jSelesai <= $jMulai) {
                    $tglIndo = Carbon::parse($s['tanggal_pinjam'])->translatedFormat('d F Y');
                    return redirect()->back()->withErrors([
                        'jadwal' => "Pada jadwal tanggal {$tglIndo}, jam selesai ({$jSelesai}) harus lebih akhir dari jam mulai ({$jMulai})."
                    ])->withInput();
                }

                $tglMulai = $s['tanggal_pinjam'];
                $tglSelesai = !empty($s['tanggal_kembali_rencana']) ? $s['tanggal_kembali_rencana'] : $tglMulai;

                $slotsToValidate[] = [
                    'kode'            => $s['kode'],
                    'tanggal_mulai'   => $tglMulai,
                    'tanggal_selesai' => $tglSelesai,
                    'jam_mulai'       => $jMulai,
                    'jam_selesai'     => $jSelesai,
                ];
            }
        } else {
            $tglMulai = $validated['tanggal_pinjam'];
            $tglSelesai = !empty($validated['tanggal_kembali_rencana']) ? $validated['tanggal_kembali_rencana'] : $tglMulai;
            $jMulai = !empty($validated['jam_mulai']) ? substr(trim($validated['jam_mulai']), 0, 5) : null;
            $jSelesai = !empty($validated['jam_selesai']) ? substr(trim($validated['jam_selesai']), 0, 5) : null;

            if ($tglMulai === $tglSelesai && $jMulai && $jSelesai && $jSelesai <= $jMulai) {
                return redirect()->back()->withErrors([
                    'jam_selesai' => 'Jam selesai harus lebih akhir dari jam mulai.'
                ])->withInput();
            }

            $slotsToValidate[] = [
                'kode'            => null,
                'tanggal_mulai'   => $tglMulai,
                'tanggal_selesai' => $tglSelesai,
                'jam_mulai'       => $jMulai,
                'jam_selesai'     => $jSelesai,
            ];
        }

        // Validasi bentrok jadwal untuk setiap item (aset / ruangan) yang dipinjam
        foreach ($group as $rec) {
            $tipe = $rec->tipe;
            $targetItemId = $tipe === 'aset' ? $rec->aset_id : $rec->ruangan_id;
            if (!$targetItemId) continue;

            $itemObj = $tipe === 'aset' ? Aset::find($targetItemId) : Ruangan::find($targetItemId);
            $namaItem = $itemObj 
                ? ($tipe === 'aset' ? ($itemObj->nama_aset . ' (' . ($itemObj->kode_aset ?? $itemObj->nomor_register) . ')') : ($itemObj->nama_ruangan . ' (' . $itemObj->kode_ruangan . ')'))
                : 'Item';

            foreach ($slotsToValidate as $slot) {
                if ($isMultiSesi && !empty($slot['kode']) && $rec->kode_peminjaman !== $slot['kode']) {
                    continue;
                }

                $sStart = $slot['tanggal_mulai'];
                $sEnd   = $slot['tanggal_selesai'];
                $sJamM  = $slot['jam_mulai'];
                $sJamS  = $slot['jam_selesai'];

                // Cari overlap dengan peminjaman/booking lain (selain record dalam grup ini)
                $dateOverlaps = Peminjaman::where($tipe === 'aset' ? 'aset_id' : 'ruangan_id', $targetItemId)
                    ->whereNotIn('id', $groupIds)
                    ->whereIn('status', ['menunggu', 'disetujui', 'dipinjam', 'terlambat', 'booking'])
                    ->where(function ($q) use ($sStart, $sEnd) {
                        $q->where('tanggal_pinjam', '<=', $sEnd)
                          ->where('tanggal_kembali_rencana', '>=', $sStart);
                    })
                    ->get();

                foreach ($dateOverlaps as $cand) {
                    $candStart = $cand->tanggal_pinjam ? $cand->tanggal_pinjam->format('Y-m-d') : null;
                    $candEnd   = $cand->tanggal_kembali_rencana ? $cand->tanggal_kembali_rencana->format('Y-m-d') : $candStart;

                    if ($tipe === 'ruangan' && $sStart === $sEnd && $candStart === $candEnd && $sStart === $candStart) {
                        if ($sJamM && $sJamS && $cand->jam_mulai && $cand->jam_selesai) {
                            $candStartH = substr($cand->jam_mulai, 0, 5);
                            $candEndH   = substr($cand->jam_selesai, 0, 5);

                            if ($sJamM < $candEndH && $sJamS > $candStartH) {
                                $tglSlotText = Carbon::parse($sStart)->translatedFormat('d F Y');
                                $jamSlotText = " (Pukul {$sJamM} - {$sJamS} WITA)";
                                return redirect()->back()->withErrors([
                                    'jadwal' => "{$namaItem} tidak dapat digunakan pada {$tglSlotText}{$jamSlotText} karena bertabrakan dengan jadwal (Kode: {$cand->kode_peminjaman}, Peminjam: {$cand->nama_peminjam})."
                                ])->withInput();
                            } else {
                                continue;
                            }
                        }
                    }

                    $tglSlotText = Carbon::parse($sStart)->translatedFormat('d F Y');
                    $jamSlotText = ($sJamM && $sJamS) ? " (Pukul {$sJamM} - {$sJamS} WITA)" : "";
                    return redirect()->back()->withErrors([
                        'jadwal' => "{$namaItem} tidak dapat digunakan pada {$tglSlotText}{$jamSlotText} karena bertabrakan dengan jadwal lain (Kode: {$cand->kode_peminjaman}, Peminjam: {$cand->nama_peminjam})."
                    ])->withInput();
                }
            }
        }

        // Upload dokumen pendukung baru jika ada
        $dokumenPath = null;
        if ($request->hasFile('dokumen_pendukung')) {
            $dokumenPath = $request->file('dokumen_pendukung')->store('peminjaman_dokumen', 'public');
            foreach ($group as $gRec) {
                if ($gRec->dokumen_pendukung && $gRec->dokumen_pendukung !== $dokumenPath && Storage::disk('public')->exists($gRec->dokumen_pendukung)) {
                    $otherUses = Peminjaman::where('dokumen_pendukung', $gRec->dokumen_pendukung)
                        ->whereNotIn('id', $groupIds)
                        ->exists();
                    if (!$otherUses) {
                        Storage::disk('public')->delete($gRec->dokumen_pendukung);
                    }
                }
            }
        }

        // Eksekusi update dalam database transaction
        DB::transaction(function() use ($group, $validated, $isMultiSesi, $slotsToValidate, $dokumenPath) {
            $commonData = [
                'nama_peminjam'             => $validated['nama_peminjam'],
                'kategori_peminjam'        => strtolower($validated['kategori_peminjam'] ?? 'internal'),
                'identitas_peminjam'       => $validated['identitas_peminjam'] ?? null,
                'instansi_nama'            => ($validated['kategori_peminjam'] ?? 'internal') === 'eksternal' ? ($validated['instansi_nama'] ?? null) : null,
                'instansi_penanggung_jawab' => ($validated['kategori_peminjam'] ?? 'internal') === 'eksternal' ? ($validated['instansi_penanggung_jawab'] ?? null) : null,
                'keperluan'                => $validated['keperluan'],
            ];

            if ($dokumenPath) {
                $commonData['dokumen_pendukung'] = $dokumenPath;
            }

            if ($isMultiSesi) {
                foreach ($group as $rec) {
                    $recData = $commonData;
                    $matchedSlot = collect($slotsToValidate)->firstWhere('kode', $rec->kode_peminjaman);
                    if ($matchedSlot) {
                        $recData['tanggal_pinjam'] = $matchedSlot['tanggal_mulai'];
                        $recData['tanggal_kembali_rencana'] = $matchedSlot['tanggal_selesai'];
                        $recData['jam_mulai'] = $matchedSlot['jam_mulai'];
                        $recData['jam_selesai'] = $matchedSlot['jam_selesai'];
                    }
                    $rec->update($recData);
                }
            } else {
                $singleSlot = $slotsToValidate[0];
                $commonData['tanggal_pinjam'] = $singleSlot['tanggal_mulai'];
                $commonData['tanggal_kembali_rencana'] = $singleSlot['tanggal_selesai'];
                $commonData['jam_mulai'] = $singleSlot['jam_mulai'];
                $commonData['jam_selesai'] = $singleSlot['jam_selesai'];

                foreach ($group as $rec) {
                    $rec->update($commonData);
                }
            }
        });

        self::sinkronkanJadwalBookingOtomatis();

        $isBooking = $peminjaman->is_booking || $peminjaman->status === 'booking';
        $successMsg = $isBooking ? 'Jadwal booking berhasil diperbarui.' : 'Data peminjaman berhasil diperbarui.';

        return redirect()->back()->with('success', $successMsg);
    }

    /**
     * Meneruskan riwayat pengembalian aset/ruangan yang rusak ke data laporan masuk (Laporan Kerusakan).
     */
    public function teruskanKeLaporan(Request $request, $id)
    {
        $peminjaman = Peminjaman::with(['peminjam', 'aset', 'ruangan', 'laporanKerusakan'])->findOrFail($id);

        if ($peminjaman->laporan_kerusakan_id) {
            return redirect()->back()->with('info', 'Pengembalian peminjaman ini sudah pernah diteruskan ke data laporan masuk.');
        }

        $isRusak = in_array(strtolower($peminjaman->kondisi_kembali ?? ''), ['rusak', 'rusak ringan', 'rusak berat']);
        if (!$isRusak) {
            return redirect()->back()->with('error', 'Hanya pengembalian aset/ruangan dengan kondisi rusak yang dapat diteruskan ke laporan masuk.');
        }

        $targetTipe = $peminjaman->tipe === 'ruangan' ? 'ruangan' : 'aset';
        $tingkatKerusakan = (strtolower($peminjaman->kondisi_kembali) === 'rusak ringan') ? 'ringan' : 'berat';
        $peminjamName = $peminjaman->nama_peminjam ?: ($peminjaman->peminjam->name ?? 'Peminjam');
        $namaItem = $targetTipe === 'ruangan' 
            ? ($peminjaman->ruangan->nama_ruangan ?? 'Ruangan') 
            : ($peminjaman->aset->nama_aset ?? $peminjaman->aset->nama_barang ?? 'Aset');

        $deskripsi = "Laporan kerusakan otomatis dari pengembalian peminjaman ({$peminjaman->kode_peminjaman}). Peminjam: {$peminjamName}. Kondisi saat dikembalikan: {$peminjaman->kondisi_kembali}.";
        if ($peminjaman->catatan_pengembalian) {
            $deskripsi .= " Catatan fisik: " . $peminjaman->catatan_pengembalian;
        }

        $today = now()->format('Ymd');
        $lastLaporan = LaporanKerusakan::whereDate('created_at', now()->toDateString())->orderBy('id', 'desc')->first();
        $nextNum = $lastLaporan ? ($lastLaporan->id + 1) : 1;
        $kodeLaporan = 'LAP-' . $today . '-' . str_pad($nextNum, 4, '0', STR_PAD_LEFT);

        $laporan = LaporanKerusakan::create([
            'kode_laporan'        => $kodeLaporan,
            'pelapor_id'          => auth()->id(),
            'target_tipe'         => $targetTipe,
            'aset_id'             => $peminjaman->aset_id,
            'ruangan_id'          => $peminjaman->ruangan_id,
            'tingkat_kerusakan'   => $tingkatKerusakan,
            'deskripsi_kerusakan' => $deskripsi,
            'status'              => 'dilaporkan',
            'tanggal_laporan'     => now(),
            'foto_kerusakan'      => null,
        ]);

        // Tautkan peminjaman dengan laporan kerusakan yang baru dibuat
        $peminjaman->update([
            'laporan_kerusakan_id' => $laporan->id
        ]);

        // Perbarui kondisi fisik pada data master Aset / Ruangan di inventaris
        if ($targetTipe === 'aset' && $peminjaman->aset) {
            $kondisiBarang = (strtolower($peminjaman->kondisi_kembali) === 'rusak ringan') ? 'Rusak Ringan' : 'Rusak Berat';
            $kondisiRaw = (strtolower($peminjaman->kondisi_kembali) === 'rusak ringan') ? 'rusak_ringan' : 'rusak_berat';
            
            $peminjaman->aset->update([
                'status'         => 'tersedia',
                'kondisi_barang' => $kondisiBarang,
                'kondisi'        => $kondisiRaw,
            ]);
        } elseif ($targetTipe === 'ruangan' && $peminjaman->ruangan) {
            $peminjaman->ruangan->update([
                'status' => 'perbaikan'
            ]);
        }

        // Kirim notifikasi ke operator & waka sarpras
        $petugasIds = User::whereIn('role', ['admin', 'operator', 'waka'])->pluck('id')->toArray();
        if (!empty($petugasIds)) {
            $petugasName = auth()->user()->name ?? 'Petugas';
            NotifikasiService::kirimMassal(
                $petugasIds,
                "Laporan Masuk dari Pengembalian: {$kodeLaporan}",
                "Aset/Ruangan \"{$namaItem}\" dilaporkan rusak saat pengembalian ({$peminjaman->kode_peminjaman}) dan diteruskan oleh {$petugasName}.",
                '/pemeliharaan?tab=laporan',
                'warning'
            );
        }

        return redirect()->back()->with('success', "Data pengembalian rusak berhasil diteruskan ke Laporan Masuk dengan kode {$kodeLaporan}. Kondisi di inventaris telah disinkronkan.");
    }

    /**
     * Export Laporan PDF untuk data peminjaman, booking, dan pengembalian.
     */
    public function exportPdf(Request $request)
    {
        $tipe = $request->query('tipe', 'semua'); // aktif, booking, pengembalian, semua

        $statusMap = [
            'menunggu'     => 'Menunggu',
            'disetujui'    => 'Disetujui',
            'dipinjam'     => 'Sedang Dipinjam',
            'dikembalikan' => 'Dikembalikan',
            'terlambat'    => 'Terlambat',
            'ditolak'      => 'Ditolak',
            'booking'      => 'Booking',
            'dibatalkan'   => 'Dibatalkan',
        ];

        $query = Peminjaman::with(['peminjam', 'aset.ruangan', 'ruangan', 'disetujuiOleh', 'diterimaOleh'])
            ->orderBy('tanggal_pinjam', 'desc');

        if ($tipe === 'aktif') {
            $query->where('is_booking', false)->whereIn('status', ['dipinjam', 'menunggu', 'disetujui', 'terlambat']);
            $judul = 'Laporan Peminjaman Aset & Ruangan (Aktif)';
        } elseif ($tipe === 'booking') {
            $query->where(function($q) {
                $q->where('is_booking', true)->orWhere('status', 'booking');
            })->whereNotIn('status', ['dibatalkan', 'ditolak', 'dikembalikan']);
            $judul = 'Laporan Jadwal Booking & Reservasi Penggunaan Aset';
        } elseif ($tipe === 'pengembalian') {
            $query->where(function($q) {
                $q->where('status', 'dikembalikan')->orWhereNotNull('tanggal_kembali_aktual');
            })->whereNotIn('status', ['dibatalkan', 'booking'])->where('is_booking', false);
            $judul = 'Laporan Histori Peminjaman & Catatan Kondisi Aset';
        } else {
            $query->where('status', '!=', 'dibatalkan');
            $judul = 'Laporan Terpadu Peminjaman, Booking & Histori Aset';
        }

        // Terapkan filter pencarian
        if ($request->filled('search')) {
            $s = strtolower($request->query('search'));
            $query->where(function($q) use ($s) {
                $q->where('kode_peminjaman', 'like', "%{$s}%")
                  ->orWhere('nama_peminjam', 'like', "%{$s}%")
                  ->orWhere('instansi_nama', 'like', "%{$s}%")
                  ->orWhere('keperluan', 'like', "%{$s}%")
                  ->orWhereHas('aset', fn($sq) => $sq->where('nama_aset', 'like', "%{$s}%")->orWhere('kode_barang', 'like', "%{$s}%")->orWhere('kode_aset', 'like', "%{$s}%"))
                  ->orWhereHas('ruangan', fn($sq) => $sq->where('nama_ruangan', 'like', "%{$s}%")->orWhere('kode_ruangan', 'like', "%{$s}%"));
            });
        }

        // Filter status
        if ($request->filled('status')) {
            $st = strtolower($request->query('status'));
            $query->where('status', 'like', "%{$st}%");
        }

        // Filter kondisi fisik kembali
        if ($request->filled('kondisi')) {
            $query->where('kondisi_kembali', $request->query('kondisi'));
        }

        // Filter jenis item (aset/barang vs ruangan)
        if ($request->filled('jenis')) {
            $j = strtolower($request->query('jenis'));
            if ($j === 'aset' || $j === 'barang') {
                $query->where('tipe', 'aset');
            } elseif ($j === 'ruangan') {
                $query->where('tipe', 'ruangan');
            }
        }

        // Filter kategori peminjam (internal vs eksternal)
        if ($request->filled('kategori_peminjam')) {
            $query->where('kategori_peminjam', strtolower($request->query('kategori_peminjam')));
        }

        // Filter tanggal spesifik
        if ($request->filled('tanggal')) {
            $tgl = $request->query('tanggal');
            $query->whereDate('tanggal_pinjam', '<=', $tgl)
                  ->where(function($q) use ($tgl) {
                      $q->whereNull('tanggal_kembali_rencana')
                        ->orWhereDate('tanggal_kembali_rencana', '>=', $tgl);
                  });
        }

        // Filter bulan (format YYYY-MM)
        if ($request->filled('bulan')) {
            $bln = $request->query('bulan');
            $query->where(function($q) use ($bln) {
                $q->where('tanggal_pinjam', 'like', "{$bln}%")
                  ->orWhere('tanggal_kembali_rencana', 'like', "{$bln}%");
            });
        }

        // Filter jam / waktu (format HH:mm)
        if ($request->filled('waktu')) {
            $wkt = substr($request->query('waktu'), 0, 5);
            $query->where(function($q) use ($wkt) {
                $q->where(function($sq) use ($wkt) {
                    $sq->whereNull('jam_mulai')->orWhereNull('jam_selesai');
                })->orWhere(function($sq) use ($wkt) {
                    $sq->where('jam_mulai', '<=', $wkt)
                       ->where('jam_selesai', '>=', $wkt);
                });
            });
        }

        $itemsRaw = $query->get();

        // Kelompokkan peminjaman jika 1 peminjam meminjam banyak aset/lab atau multi-sesi dalam 1 transaksi
        $grouped = $itemsRaw->groupBy(function ($p) {
            return preg_replace('/-[0-9]+$/', '', $p->kode_peminjaman);
        });
        $items = $grouped->map(function ($group, $baseKode) use ($statusMap) {
            $primary = $group->first();
            $isAset = $primary->tipe === 'aset';
            $peminjamName = $primary->nama_peminjam ?: ($primary->peminjam->name ?? '-');

            $uniqueItems = $group->unique(function ($p) {
                return $p->tipe . '_' . ($p->tipe === 'aset' ? $p->aset_id : $p->ruangan_id);
            });

            $itemsList = $uniqueItems->map(function($p) {
                $isA = $p->tipe === 'aset';
                return [
                    'nama'            => $isA ? ($p->aset->nama_aset ?? '-') : ($p->ruangan->nama_ruangan ?? '-'),
                    'kode'            => $isA ? ($p->aset->kode_aset ?? '-') : ($p->ruangan->kode_ruangan ?? '-'),
                    'tipe'            => $p->tipe,
                    'kondisi_awal'    => $p->kondisi_awal ?: 'Baik',
                    'kondisi_kembali' => $p->kondisi_kembali ?: 'Baik',
                ];
            })->values()->all();

            $sessions = $group->groupBy('kode_peminjaman')->map(function ($slotGroup, $slotKode) {
                $sPrimary = $slotGroup->first();
                $tglMulai = $sPrimary->tanggal_pinjam ? $sPrimary->tanggal_pinjam->format('Y-m-d') : null;
                $tglMulaiText = $sPrimary->tanggal_pinjam ? $sPrimary->tanggal_pinjam->translatedFormat('d M Y') : '-';
                $tglSelesaiText = $sPrimary->tanggal_kembali_rencana ? $sPrimary->tanggal_kembali_rencana->translatedFormat('d M Y') : $tglMulaiText;
                $rentangTgl = ($tglMulaiText === $tglSelesaiText) ? $tglMulaiText : "{$tglMulaiText} s/d {$tglSelesaiText}";

                $jamMulai = $sPrimary->jam_mulai ? substr($sPrimary->jam_mulai, 0, 5) : null;
                $jamSelesai = $sPrimary->jam_selesai ? substr($sPrimary->jam_selesai, 0, 5) : null;
                $jamText = ($jamMulai && $jamSelesai) ? "{$jamMulai} - {$jamSelesai} WITA" : null;

                $sesiNum = null;
                if (preg_match('/-([0-9]+)$/', $slotKode, $m)) {
                    $sesiNum = (int)$m[1];
                }

                return [
                    'kode'                => $slotKode,
                    'sesi'                => $sesiNum,
                    'label'               => $sesiNum ? ('Sesi ' . $sesiNum) : null,
                    'tanggal'             => $rentangTgl,
                    'tanggal_raw'         => $tglMulai,
                    'tanggal_kembali_raw' => $sPrimary->tanggal_kembali_rencana ? $sPrimary->tanggal_kembali_rencana->format('Y-m-d') : $tglMulai,
                    'jam'                 => $jamText,
                    'jam_mulai'           => $jamMulai,
                    'jam_selesai'         => $jamSelesai,
                    'timestamp'           => $sPrimary->tanggal_pinjam ? $sPrimary->tanggal_pinjam->timestamp : 0,
                ];
            })->sortBy(function($s) {
                return $s['timestamp'] + ($s['sesi'] ?? 0);
            })->values();

            $minDate = $sessions->pluck('tanggal_raw')->filter()->min();
            $maxDate = $sessions->pluck('tanggal_raw')->filter()->max();
            if ($minDate && $maxDate && $minDate !== $maxDate) {
                $minText = Carbon::parse($minDate)->translatedFormat('d M Y');
                $maxText = Carbon::parse($maxDate)->translatedFormat('d M Y');
                $jadwalStr = "{$minText} s/d {$maxText}";
            } else {
                $tgl1 = $primary->tanggal_pinjam ? $primary->tanggal_pinjam->translatedFormat('d M Y') : '-';
                $tgl2 = $primary->tanggal_kembali_rencana ? $primary->tanggal_kembali_rencana->translatedFormat('d M Y') : $tgl1;
                $jadwalStr = ($tgl1 === $tgl2) ? $tgl1 : "{$tgl1} s/d {$tgl2}";
            }

            $waktuStr = ($primary->jam_mulai && $primary->jam_selesai) ? (substr($primary->jam_mulai, 0, 5) . ' - ' . substr($primary->jam_selesai, 0, 5) . ' WITA') : null;

            $kondisiKembaliOverall = 'Baik';
            $hasRusakBerat = $group->contains(fn($p) => in_array(strtolower($p->kondisi_kembali ?? ''), ['rusak berat', 'rusak']));
            $hasRusakRingan = $group->contains(fn($p) => strtolower($p->kondisi_kembali ?? '') === 'rusak ringan');
            if ($hasRusakBerat) {
                $kondisiKembaliOverall = 'Rusak Berat';
            } elseif ($hasRusakRingan) {
                $kondisiKembaliOverall = 'Rusak Ringan';
            } else {
                $kondisiKembaliOverall = $primary->kondisi_kembali ?: 'Baik';
            }

            return [
                'kode'                   => $baseKode,
                'peminjam'               => $peminjamName,
                'kategori_peminjam'      => ucfirst($primary->kategori_peminjam ?? 'internal'),
                'instansi'               => $primary->instansi_nama ?? null,
                'identitas'              => $primary->identitas_peminjam ?? null,
                'jadwal_pemakaian'       => $jadwalStr,
                'waktu'                  => $waktuStr,
                'waktu_rentang'          => $waktuStr,
                'sesi_list'              => $sessions->all(),
                'total_sesi'             => $sessions->count(),
                'is_multi_sesi'          => $sessions->count() > 1,
                'items_list'             => $itemsList,
                'total_items'            => count($itemsList),
                'keperluan'              => $primary->keperluan,
                'tanggal_pinjam'         => $primary->tanggal_pinjam ? $primary->tanggal_pinjam->format('d/m/Y') : '-',
                'tanggal_kembali'        => $primary->tanggal_kembali_rencana ? $primary->tanggal_kembali_rencana->format('d/m/Y') : '-',
                'tanggal_kembali_aktual' => $primary->tanggal_kembali_aktual ? $primary->tanggal_kembali_aktual->format('d/m/Y') : '-',
                'kondisi_awal'           => $primary->kondisi_awal ?: 'Baik',
                'kondisi_kembali'        => $primary->tipe === 'ruangan' ? '-' : $kondisiKembaliOverall,
                'catatan_pengembalian'   => ($primary->tipe === 'ruangan' || str_contains(strtolower($primary->catatan_pengembalian ?? ''), 'otomatis') || str_contains(strtolower($primary->catatan ?? ''), 'otomatis') || str_contains(strtolower($primary->catatan_pengembalian ?? ''), 'multi-hari')) ? null : ($primary->catatan_pengembalian ?: ($primary->catatan ?: null)),
                'diterima_oleh'          => $primary->tipe === 'ruangan' ? '-' : ($primary->diterimaOleh->name ?? '-'),
                'status'                 => $statusMap[$primary->status] ?? ucfirst($primary->status),
                'status_raw'             => $primary->status,
                'tipe'                   => $primary->tipe,
            ];
        })->values();

        $pdf = Pdf::loadView('exports.peminjaman-pdf', compact('items', 'judul', 'tipe'))
            ->setPaper('a4', 'landscape');

        $filename = 'Laporan-Peminjaman-' . ($tipe ?: 'semua') . '-' . date('Ymd_His') . '.pdf';
        return $pdf->download($filename);
    }

    /**
     * Endpoint Lookup QR Code: Mengidentifikasi apakah kode yang di-scan adalah Aset atau Ruangan,
     * serta mendeteksi apakah aset terkait memiliki peminjaman aktif untuk fitur pengembalian instan.
     */
    public function scanLookup(Request $request)
    {
        $rawCode = trim($request->query('code', ''));
        if (!$rawCode) {
            return response()->json(['success' => false, 'message' => 'Kode QR kosong'], 400);
        }

        // Ekstrak kode jika input berupa URL penuh (misal: scan dari browser luar / format link)
        $code = $rawCode;
        if (filter_var($code, FILTER_VALIDATE_URL) || str_starts_with($code, 'http://') || str_starts_with($code, 'https://')) {
            $parsed = parse_url($code);
            if (!empty($parsed['path']) && str_contains($parsed['path'], 'verifikasi-waka')) {
                return response()->json([
                    'success' => true,
                    'type'    => 'ttd_digital',
                    'url'     => $rawCode,
                    'item'    => [
                        'nama'     => 'Verifikasi TTD Digital Waka Sarpras',
                        'penerima' => 'Sendy Trias Nugraha, S.Kom',
                    ],
                ]);
            }
            if (!empty($parsed['query'])) {
                parse_str($parsed['query'], $queryParams);
                if (!empty($queryParams['scan'])) {
                    $code = $queryParams['scan'];
                } elseif (!empty($queryParams['code'])) {
                    $code = $queryParams['code'];
                }
            }
            if ($code === $rawCode && !empty($parsed['path'])) {
                $segments = array_filter(explode('/', trim($parsed['path'], '/')));
                if (!empty($segments)) {
                    $code = end($segments);
                }
            }
        }
        $code = trim(trim($code, '"\''));

        // Cek apakah cocok dengan Tanda Tangan Digital Pengeluaran BHP
        $pengeluaranBhp = \App\Models\PengeluaranBhp::where('kode_pengeluaran', $code)
            ->orWhere(function ($q) use ($code) {
                if (is_numeric($code)) {
                    $q->where('id', (int)$code);
                }
            })
            ->first();

        if ($pengeluaranBhp) {
            return response()->json([
                'success' => true,
                'type'    => 'ttd_digital',
                'url'     => route('verifikasi-ttd', ['kode' => $pengeluaranBhp->kode_pengeluaran ?: $pengeluaranBhp->id]),
                'item'    => [
                    'id'       => $pengeluaranBhp->id,
                    'kode'     => $pengeluaranBhp->kode_pengeluaran,
                    'nama'     => 'Verifikasi TTD BAST: ' . $pengeluaranBhp->penerima,
                    'penerima' => $pengeluaranBhp->penerima,
                ],
            ]);
        }

        // Cek apakah cocok dengan Tanda Tangan Digital Distribusi Aset
        $distribusiAset = \App\Models\DistribusiAset::where('kode_distribusi', $code)
            ->orWhere(function ($q) use ($code) {
                if (is_numeric($code)) {
                    $q->where('id', (int)$code);
                }
            })
            ->first();

        if ($distribusiAset) {
            return response()->json([
                'success' => true,
                'type'    => 'ttd_digital',
                'url'     => route('verifikasi-distribusi', ['kode' => $distribusiAset->kode_distribusi ?: $distribusiAset->id]),
                'item'    => [
                    'id'       => $distribusiAset->id,
                    'kode'     => $distribusiAset->kode_distribusi,
                    'nama'     => 'Verifikasi TTD BAST Distribusi: ' . $distribusiAset->nama_pihak_kedua,
                    'penerima' => $distribusiAset->nama_pihak_kedua,
                ],
            ]);
        }

        // 1. Cek apakah cocok spesifik dengan Ruangan terlebih dahulu (berdasarkan kode ruangan atau nama)
        $ruanganQuery = Ruangan::whereRaw('LOWER(kode_ruangan) = ?', [strtolower($code)])
            ->orWhereRaw('LOWER(nama_ruangan) = ?', [strtolower($code)]);
        if (is_numeric($code)) {
            $ruanganQuery->orWhere('id', (int)$code);
        }
        $ruangan = $ruanganQuery->first();

        if ($ruangan) {
            return response()->json([
                'success'     => true,
                'type'        => 'ruangan',
                'item'        => [
                    'id'       => $ruangan->id,
                    'kode'     => $ruangan->kode_ruangan ?? (string)$ruangan->id,
                    'nama'     => $ruangan->nama_ruangan,
                    'lokasi'   => $ruangan->lantai ?? '-',
                    'kapasitas'=> $ruangan->kapasitas ?? 0,
                    'status'   => $ruangan->status ?? 'tersedia',
                ],
                'active_loan' => null,
            ]);
        }

        // 2. Cek apakah cocok dengan Aset
        $aset = Aset::with(['ruangan', 'programKeahlian'])
            ->where(function ($q) use ($code) {
                $q->where('qr_code', $code)
                  ->orWhere('kode_aset', $code)
                  ->orWhere('kode_barang', $code)
                  ->orWhere('nomor_register', $code);
                if (is_numeric($code)) {
                    $q->orWhere('id', (int)$code);
                }
            })
            ->first();

        if ($aset) {
            // Cek apakah ada pinjaman aktif untuk aset ini
            $activeLoan = Peminjaman::with('peminjam')
                ->where('aset_id', $aset->id)
                ->whereIn('status', ['dipinjam', 'terlambat', 'disetujui'])
                ->latest()
                ->first();

            $loanData = null;
            if ($activeLoan) {
                $namaPeminjam = $activeLoan->nama_peminjam ?: ($activeLoan->peminjam?->name ?? 'Peminjam');
                $loanData = [
                    'id'              => $activeLoan->id,
                    'kode_peminjaman' => $activeLoan->kode_peminjaman,
                    'nama_peminjam'   => $namaPeminjam,
                    'nama_item'       => $aset->nama_aset,
                    'tanggal_pinjam'  => $activeLoan->tanggal_pinjam ? $activeLoan->tanggal_pinjam->format('Y-m-d') : null,
                    'tanggal_kembali' => $activeLoan->tanggal_kembali_rencana ? $activeLoan->tanggal_kembali_rencana->format('Y-m-d') : null,
                ];
            }

            return response()->json([
                'success'     => true,
                'type'        => 'aset',
                'item'        => [
                    'id'        => $aset->id,
                    'kode'      => $aset->kode_aset ?? $aset->kode_barang ?? (string)$aset->id,
                    'nama'      => $aset->nama_aset,
                    'lokasi'    => $aset->ruangan?->nama_ruangan ?? ($aset->programKeahlian?->nama_program_keahlian ?? '-'),
                ],
                'active_loan' => $loanData,
            ]);
        }

        // 3. Cek pencarian ID numerik untuk Ruangan jika $code berupa angka
        if (is_numeric($code)) {
            $ruanganById = Ruangan::find((int)$code);
            if ($ruanganById) {
                return response()->json([
                    'success'     => true,
                    'type'        => 'ruangan',
                    'item'        => [
                        'id'       => $ruanganById->id,
                        'kode'     => $ruanganById->kode_ruangan ?? (string)$ruanganById->id,
                        'nama'     => $ruanganById->nama_ruangan,
                        'lokasi'   => $ruanganById->lantai ?? '-',
                        'kapasitas'=> $ruanganById->kapasitas ?? 0,
                        'status'   => $ruanganById->status ?? 'tersedia',
                    ],
                    'active_loan' => null,
                ]);
            }
        }

        // 3. Fallback pencarian fleksibel
        $lower = strtolower($code);
        $matchedRuangan = Ruangan::whereRaw('LOWER(kode_ruangan) LIKE ?', ["%{$lower}%"])
            ->orWhereRaw('LOWER(nama_ruangan) LIKE ?', ["%{$lower}%"])
            ->first();

        if ($matchedRuangan) {
            return response()->json([
                'success'     => true,
                'type'        => 'ruangan',
                'item'        => [
                    'id'   => $matchedRuangan->id,
                    'kode' => $matchedRuangan->kode_ruangan ?? (string)$matchedRuangan->id,
                    'nama' => $matchedRuangan->nama_ruangan,
                ],
                'active_loan' => null,
            ]);
        }

        $matchedAset = Aset::whereRaw('LOWER(nama_aset) LIKE ?', ["%{$lower}%"])
            ->orWhereRaw('LOWER(kode_aset) LIKE ?', ["%{$lower}%"])
            ->orWhereRaw('LOWER(kode_barang) LIKE ?', ["%{$lower}%"])
            ->first();

        if ($matchedAset) {
            $activeLoan = Peminjaman::with('peminjam')
                ->where('aset_id', $matchedAset->id)
                ->whereIn('status', ['dipinjam', 'terlambat', 'disetujui'])
                ->latest()
                ->first();

            $loanData = null;
            if ($activeLoan) {
                $loanData = [
                    'id'              => $activeLoan->id,
                    'kode_peminjaman' => $activeLoan->kode_peminjaman,
                    'nama_peminjam'   => $activeLoan->nama_peminjam ?: ($activeLoan->peminjam?->name ?? 'Peminjam'),
                    'nama_item'       => $matchedAset->nama_aset,
                ];
            }

            return response()->json([
                'success'     => true,
                'type'        => 'aset',
                'item'        => [
                    'id'        => $matchedAset->id,
                    'kode'      => $matchedAset->kode_aset ?? $matchedAset->kode_barang ?? (string)$matchedAset->id,
                    'nama'      => $matchedAset->nama_aset,
                ],
                'active_loan' => $loanData,
            ]);
        }

        // Asumsi terakhir: kode aset yang di-scan
        return response()->json([
            'success'     => true,
            'type'        => 'aset',
            'item'        => [
                'id'   => null,
                'kode' => $code,
                'nama' => $code,
            ],
            'active_loan' => null,
        ]);
    }
}
