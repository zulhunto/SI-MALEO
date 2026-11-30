<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\Peminjaman;
use App\Models\LaporanKerusakan;
use App\Models\Pemeliharaan;
use App\Models\PenghapusanAset;
use App\Models\Ruangan;
use App\Models\User;
use App\Models\RkaPeriode;
use App\Models\RkaSubmission;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        // Jalankan sinkronisasi otomatis jadwal booking & pengembalian ruangan serta status periode RKA
        PeminjamanController::sinkronkanJadwalBookingOtomatis();
        RkaPeriode::sinkronkanStatusOtomatis();

        $user = Auth::user();
        $role = $user->role ?? 'guru';

        // Helper closures for accurate queries matching actual database values
        $countAsetRusak = function ($programKeahlianId = null) {
            $q = Aset::where(function ($sub) {
                $sub->whereIn('kondisi', ['rusak_ringan', 'rusak_berat'])
                    ->orWhereIn('kondisi_barang', ['Rusak Ringan', 'Rusak Berat']);
            });
            if ($programKeahlianId) {
                $q->where('program_keahlian_id', $programKeahlianId);
            }
            return $q->count();
        };

        $getChartKondisi = function () {
            $kondisiBaik = Aset::where(function ($q) {
                $q->whereIn('kondisi', ['baik', 'Baik'])
                  ->orWhere('kondisi_barang', 'Baik');
            })->count();

            $kondisiPemeliharaan = Aset::whereIn('status', ['dalam_pemeliharaan', 'pemeliharaan', 'Pemeliharaan'])->count();

            $kondisiRusak = Aset::where(function ($q) {
                $q->whereIn('kondisi', ['rusak_ringan', 'rusak_berat'])
                  ->orWhereIn('kondisi_barang', ['Rusak Ringan', 'Rusak Berat']);
            })->count();

            $kondisiDipinjam = Aset::whereIn('status', ['dipinjam', 'Dipinjam'])->count();

            return [$kondisiBaik, $kondisiPemeliharaan, $kondisiRusak, $kondisiDipinjam];
        };

        $countPeminjamanAktif = function () {
            return Peminjaman::where('is_booking', false)
                ->whereIn('status', ['dipinjam', 'menunggu', 'disetujui', 'terlambat'])
                ->get()
                ->groupBy(fn($p) => preg_replace('/-[0-9]+$/', '', $p->kode_peminjaman))
                ->count();
        };

        $getPeminjamanTerbaru = function () {
            $raw = Peminjaman::with(['peminjam', 'aset', 'ruangan'])
                ->where('status', '!=', 'dibatalkan')
                ->orderBy('created_at', 'desc')
                ->take(30)
                ->get();

            $statusMap = [
                'menunggu'     => 'Menunggu',
                'disetujui'    => 'Disetujui',
                'dipinjam'     => 'Dipinjam',
                'dikembalikan' => 'Dikembalikan',
                'terlambat'    => 'Terlambat',
                'booking'      => 'Booking',
            ];

            return $raw->groupBy(function ($p) {
                return preg_replace('/-[0-9]+$/', '', $p->kode_peminjaman);
            })->map(function ($group, $baseKode) use ($statusMap) {
                $primary = $group->first();
                $peminjamName = $primary->nama_peminjam ?: ($primary->peminjam->name ?? '-');

                $itemNames = $group->map(function ($p) {
                    if ($p->tipe === 'ruangan' && $p->ruangan) {
                        return $p->ruangan->nama_ruangan;
                    }
                    if ($p->tipe === 'aset' && $p->aset) {
                        return $p->aset->nama_aset ?? $p->aset->nama_barang ?? $p->aset->nama ?? 'Aset';
                    }
                    return $p->tipe === 'ruangan' ? 'Ruangan' : 'Aset';
                })->filter()->unique()->values();

                $itemNamaStr = $itemNames->take(2)->join(', ');
                if ($itemNames->count() > 2) {
                    $itemNamaStr .= ' +' . ($itemNames->count() - 2) . ' lainnya';
                }

                return [
                    'id'              => $primary->id,
                    'kode_peminjaman' => $baseKode,
                    'peminjam'        => $primary->peminjam,
                    'user'            => $primary->peminjam,
                    'nama_peminjam'   => $peminjamName,
                    'item_nama'       => $itemNamaStr ?: '-',
                    'aset'            => $primary->aset,
                    'ruangan'         => $primary->ruangan,
                    'tipe'            => $primary->tipe,
                    'tanggal_pinjam'  => $primary->tanggal_pinjam ? $primary->tanggal_pinjam->format('Y-m-d') : null,
                    'status'          => $statusMap[$primary->status] ?? ucfirst($primary->status),
                    'status_raw'      => $primary->status,
                ];
            })->values()->take(8);
        };

        if ($role === 'operator') {
            return Inertia::render('Dashboard/OperatorDashboard', [
                'user' => $user,
                'stats' => [
                    'totalAset'           => Aset::count(),
                    'peminjamanAktif'     => $countPeminjamanAktif(),
                    'menungguPersetujuan' => Peminjaman::where('status', 'menunggu')->count(),
                    'asetRusak'           => $countAsetRusak(),
                    'laporanKerusakan'    => LaporanKerusakan::whereIn('status', ['dilaporkan', 'diverifikasi'])->count(),
                ],
                'peminjamanTerbaru' => $getPeminjamanTerbaru(),
                'chartKondisi'      => $getChartKondisi(),
            ]);
        } elseif ($role === 'admin' || $role === 'sarpras') {
            return Inertia::render('Dashboard/AdminDashboard', [
                'user' => $user,
                'stats' => [
                    'totalAset'           => Aset::count(),
                    'peminjamanAktif'     => $countPeminjamanAktif(),
                    'asetRusak'           => $countAsetRusak(),
                    'ruanganTersedia'     => Ruangan::whereIn('status', ['tersedia', 'Tersedia', 'aktif'])->count(),
                    'totalRuangan'        => Ruangan::count(),
                    'pemeliharaan'        => Pemeliharaan::whereIn('status', ['berlangsung', 'dijadwalkan'])->count(),
                    'laporanKerusakan'    => LaporanKerusakan::whereIn('status', ['dilaporkan', 'diverifikasi'])->count(),
                    'totalUsers'          => User::count(),
                ],
                'peminjamanTerbaru' => $getPeminjamanTerbaru(),
                'chartKondisi'      => $getChartKondisi(),
            ]);
        } elseif ($role === 'waka') {
            return Inertia::render('Dashboard/WakaDashboard', [
                'user' => $user,
                'stats' => [
                    'totalAset'          => Aset::count(),
                    'rkaMenunggu'        => RkaSubmission::whereHas('periode', fn($q) => $q->whereIn('status', ['buka', 'tutup']))->whereIn('status', ['diajukan', 'diperiksa'])->count(),
                    'rkaSelesai'         => RkaSubmission::whereHas('periode', fn($q) => $q->whereIn('status', ['buka', 'tutup']))->where('status', 'selesai')->count(),
                    'penghapusanSelesai' => PenghapusanAset::where('status', 'disetujui')->count(),
                    'pemeliharaan'       => Pemeliharaan::whereIn('status', ['berlangsung', 'dijadwalkan'])->count(),
                    'laporanKerusakan'   => LaporanKerusakan::whereIn('status', ['dilaporkan', 'diverifikasi'])->count(),
                ],
                'rkaTerbaru'        => RkaSubmission::with(['user', 'programKeahlian', 'periode'])
                    ->whereHas('periode', fn($q) => $q->whereIn('status', ['buka', 'tutup']))
                    ->whereIn('status', ['diajukan', 'diperiksa'])
                    ->orderBy('updated_at', 'desc')
                    ->take(10)
                    ->get(),
                'peminjamanTerbaru' => $getPeminjamanTerbaru(),
                'chartKondisi'      => $getChartKondisi(),
            ]);
        } elseif ($role === 'kepsek') {
            $totalAset = Aset::count();
            $totalNilai = (float) Aset::sum('nilai_perolehan');
            $totalRuangan = Ruangan::count();
            $laporanKerusakan = LaporanKerusakan::whereIn('status', ['dilaporkan', 'diverifikasi'])->count();

            return Inertia::render('Dashboard/KepsekDashboard', [
                'user' => $user,
                'stats' => [
                    'totalAset'        => $totalAset,
                    'totalNilai'       => $totalNilai,
                    'totalRuangan'     => $totalRuangan,
                    'laporanKerusakan' => $laporanKerusakan,
                ],
                'chartKondisi'            => $getChartKondisi(),
                'laporanKerusakanTerbaru' => LaporanKerusakan::with(['pelapor', 'aset'])->orderBy('created_at', 'desc')->take(6)->get(),
            ]);
        } elseif ($role === 'kaprog') {
            return Inertia::render('Dashboard/ProgramKeahlianDashboard', [
                'user' => $user,
                'stats' => [
                    'totalAset'          => Aset::where('program_keahlian_id', $user->program_keahlian_id)->count(),
                    'asetRusak'          => $countAsetRusak($user->program_keahlian_id),
                    'rkaMenunggu'        => RkaSubmission::where('user_id', $user->id)->whereHas('periode', fn($q) => $q->whereIn('status', ['buka', 'tutup']))->whereIn('status', ['diajukan', 'diperiksa'])->count(),
                    'rkaSelesai'         => RkaSubmission::where('user_id', $user->id)->whereHas('periode', fn($q) => $q->whereIn('status', ['buka', 'tutup']))->where('status', 'selesai')->count(),
                    'pengadaanMenunggu'  => 0,
                    'pengadaanDisetujui' => 0,
                    'laporanKerusakan'   => LaporanKerusakan::where('pelapor_id', $user->id)->count(),
                    'menungguPerbaikan'  => LaporanKerusakan::where('pelapor_id', $user->id)->whereIn('status', ['dilaporkan', 'diverifikasi', 'dalam_perbaikan'])->count(),
                ],
                'riwayatPengadaan'        => [],
                'laporanKerusakanTerbaru' => LaporanKerusakan::with(['aset', 'pelapor'])->where('pelapor_id', $user->id)->orderBy('created_at', 'desc')->take(10)->get(),
            ]);
        }

        // Role 'guru' and fallback
        return Inertia::render('Dashboard/GuruDashboard', [
            'user' => $user,
            'stats' => [
                'peminjamanAktif'     => Peminjaman::where('user_id', $user->id)->whereIn('status', ['dipinjam', 'disetujui'])->count(),
                'menungguPersetujuan' => Peminjaman::where('user_id', $user->id)->where('status', 'menunggu')->count(),
                'selesai'             => Peminjaman::where('user_id', $user->id)->where('status', 'dikembalikan')->count(),
            ],
            'riwayatPeminjaman' => Peminjaman::with(['aset', 'ruangan'])->where('user_id', $user->id)->where('status', '!=', 'dibatalkan')->orderBy('created_at', 'desc')->take(10)->get(),
        ]);
    }
}
