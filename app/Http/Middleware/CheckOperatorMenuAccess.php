<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckOperatorMenuAccess
{
    /**
     * Handle an incoming request.
     * Memastikan operator hanya dapat mengakses modul yang dicentang oleh admin.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Middleware ini hanya membatasi akun dengan role operator
        if (!$user || $user->role !== 'operator') {
            return $next($request);
        }

        $path = trim($request->path(), '/');

        // Halaman profil / notifikasi selalu diizinkan
        if (
            str_starts_with($path, 'profile') || 
            str_starts_with($path, 'notifikasi')
        ) {
            return $next($request);
        }

        // Halaman dashboard
        if ($path === 'dashboard') {
            if (!$user->canAccessMenu('dashboard')) {
                $firstPath = $this->getFirstPermittedPath($user);
                if ($firstPath) {
                    return redirect($firstPath);
                }
            }
            return $next($request);
        }

        // Tentukan hak akses yang diperlukan berdasarkan path
        $requiredPermission = $this->getRequiredPermission($path, $request);

        if ($requiredPermission !== null) {
            if ($requiredPermission === 'admin_only') {
                if ($request->wantsJson()) {
                    return response()->json(['message' => 'Anda tidak memiliki hak akses untuk halaman ini.'], 403);
                }

                return redirect()->route('dashboard')->with('error', 'Akses ditolak: Anda tidak memiliki hak akses untuk membuka halaman tersebut.');
            }

            $hasAccess = false;
            if (is_array($requiredPermission)) {
                foreach ($requiredPermission as $perm) {
                    if ($user->canAccessMenu($perm)) {
                        $hasAccess = true;
                        break;
                    }
                }
            } else {
                $hasAccess = $user->canAccessMenu($requiredPermission);
            }

            if (!$hasAccess) {
                if ($request->wantsJson()) {
                    return response()->json(['message' => 'Anda tidak memiliki hak akses untuk halaman ini.'], 403);
                }

                return redirect()->route('dashboard')->with('error', 'Akses ditolak: Anda tidak memiliki hak akses untuk membuka halaman tersebut.');
            }
        }

        return $next($request);
    }

    /**
     * Petakan path request ke permission key Tipe Operator.
     * @return string|array|null
     */
    protected function getRequiredPermission(string $path, Request $request): string|array|null
    {
        // Modul Khusus Admin yang tidak boleh diakses oleh operator
        if (
            str_starts_with($path, 'user') || 
            str_starts_with($path, 'pengaturan-sistem') || 
            str_starts_with($path, 'tipe-operator') ||
            str_starts_with($path, 'tipe-user') ||
            str_starts_with($path, 'data-master') ||
            str_starts_with($path, 'log-aktivitas')
        ) {
            return 'admin_only';
        }

        // Inventaris Habis Pakai (Direct Route)
        if (str_starts_with($path, 'inventaris/habis-pakai')) {
            return 'inventaris_habis_pakai';
        }

        // Inventaris Modal (Direct Route)
        if (str_starts_with($path, 'inventaris/modal')) {
            return 'inventaris_modal';
        }

        // Inventaris Routes (create, store, edit, update, detail, destroy, import, export, qrcode, dsb)
        if (str_starts_with($path, 'inventaris')) {
            // 1. Jika path mengandung ID aset spesifik: inventaris/{id}, inventaris/{id}/edit, dsb.
            if (preg_match('#^inventaris/(\d+)#', $path, $matches)) {
                $asetId = (int) $matches[1];
                $jenisAset = \App\Models\Aset::where('id', $asetId)->value('jenis_aset');
                if ($jenisAset === 'Barang Habis Pakai') {
                    return ['inventaris_habis_pakai', 'inventaris_habis_pakai_kelola'];
                }
                return ['inventaris_modal', 'inventaris_modal_kelola'];
            }

            // 2. Cek parameter jenis dari request (query param, form body, default_values, maupun json)
            $rawJenis = $request->query('jenis') 
                ?? $request->input('jenis') 
                ?? $request->query('jenis_aset') 
                ?? $request->input('jenis_aset')
                ?? $request->query('type')
                ?? $request->input('type');

            if (!$rawJenis && $request->has('default_values')) {
                $dv = json_decode((string)$request->input('default_values'), true);
                if (is_array($dv)) {
                    $rawJenis = $dv['jenis_aset'] ?? $dv['jenis'] ?? null;
                }
            }

            if ($rawJenis) {
                $normalizedJenis = strtolower(trim((string)$rawJenis));
                if (in_array($normalizedJenis, ['habis-pakai', 'barang habis pakai', 'bhp'])) {
                    return ['inventaris_habis_pakai', 'inventaris_habis_pakai_kelola'];
                }
                if (in_array($normalizedJenis, ['modal', 'aset modal'])) {
                    return ['inventaris_modal', 'inventaris_modal_kelola'];
                }
            }

            // 3. Penghapusan aset spesifik
            if ($path === 'inventaris/penghapusan' && $request->filled('aset_id')) {
                $jenisAset = \App\Models\Aset::where('id', $request->input('aset_id'))->value('jenis_aset');
                if ($jenisAset === 'Barang Habis Pakai') {
                    return ['inventaris_habis_pakai', 'inventaris_habis_pakai_kelola'];
                }
                return ['inventaris_modal', 'inventaris_modal_kelola'];
            }

            // 4. Endpoint umum / utilitas (seperti create tanpa query, import tanpa query, qrcode, import status log)
            // Diizinkan jika operator memiliki salah satu hak akses inventaris
            return ['inventaris_modal', 'inventaris_habis_pakai', 'inventaris_modal_kelola', 'inventaris_habis_pakai_kelola'];
        }

        // Mutasi Aset
        if (str_starts_with($path, 'mutasi')) {
            return 'mutasi_aset';
        }

        // Ruangan
        if (str_starts_with($path, 'ruangan')) {
            return 'ruangan';
        }

        // Distribusi Aset
        if (str_starts_with($path, 'distribusi')) {
            return 'distribusi_aset';
        }

        // Pengeluaran BHP (Operator)
        if (str_starts_with($path, 'operator/pengeluaran-bhp') || str_starts_with($path, 'pengeluaran-bhp')) {
            return ['pengeluaran_bhp', 'inventaris_habis_pakai', 'inventaris_habis_pakai_kelola'];
        }

        // Pemeliharaan Aset
        if (str_starts_with($path, 'pemeliharaan')) {
            return 'pemeliharaan';
        }

        // Kertas Kerja RKA (Operator)
        if (str_starts_with($path, 'operator/rka')) {
            return 'kertas_kerja_rka';
        }

        // Anggaran Pemeliharaan (Operator)
        if (str_starts_with($path, 'operator/anggaran-pemeliharaan')) {
            return 'anggaran_pemeliharaan';
        }

        // Peminjaman
        if (str_starts_with($path, 'peminjaman')) {
            return 'peminjaman';
        }

        // Laporan Kerusakan
        if (str_starts_with($path, 'laporan-kerusakan')) {
            return 'laporan_kerusakan';
        }

        // Laporan Pengeluaran BHP
        if (str_starts_with($path, 'laporan/pengeluaran-bhp')) {
            return ['laporan', 'pengeluaran_bhp', 'inventaris_habis_pakai', 'inventaris_habis_pakai_kelola'];
        }

        // Laporan (KIB, KIR, Rekapitulasi, Berita Acara)
        if (str_starts_with($path, 'laporan')) {
            return 'laporan';
        }

        return null;
    }

    /**
     * Dapatkan path pertama yang diizinkan untuk operator jika dashboard tidak diizinkan.
     */
    protected function getFirstPermittedPath($user): ?string
    {
        $map = [
            'dashboard'             => '/dashboard',
            'inventaris_modal'      => '/inventaris/modal',
            'inventaris_habis_pakai'=> '/inventaris/habis-pakai',
            'mutasi_aset'           => '/mutasi',
            'ruangan'               => '/ruangan',
            'distribusi_aset'       => '/distribusi',
            'pengeluaran_bhp'       => '/operator/pengeluaran-bhp',
            'pemeliharaan'          => '/pemeliharaan',
            'kertas_kerja_rka'      => '/operator/rka',
            'anggaran_pemeliharaan' => '/operator/anggaran-pemeliharaan',
            'peminjaman'            => '/peminjaman',
            'laporan_kerusakan'     => '/laporan-kerusakan',
            'laporan'               => '/laporan',
        ];

        foreach ($map as $key => $routePath) {
            if ($user->canAccessMenu($key)) {
                return $routePath;
            }
        }

        return null;
    }
}
