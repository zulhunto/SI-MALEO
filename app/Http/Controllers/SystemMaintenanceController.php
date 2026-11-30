<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Middleware\CheckMaintenanceMode;

/**
 * ============================================================================
 * SI MALEO - PUSAT PENGENDALIAN PEMELIHARAAN SISTEM (SYSTEM MAINTENANCE CONTROL)
 * ============================================================================
 * 
 * Pengendali terpadu untuk mengaktifkan/menonaktifkan mode pemeliharaan (HTTP 503)
 * melalui satu halaman kontrol terpusat: /system-control.
 * 
 * Dilindungi oleh verifikasi token rahasia (MAINTENANCE_SECRET).
 */
class SystemMaintenanceController extends Controller
{
    /**
     * Memeriksa apakah token yang diberikan valid (timing-safe).
     */
    protected function checkSecret(?string $providedSecret): bool
    {
        $expectedSecret = (string) (config('app.maintenance_secret') ?: env('MAINTENANCE_SECRET'));

        if ($expectedSecret === '' || $providedSecret === '' || $providedSecret === null) {
            return false;
        }

        return hash_equals($expectedSecret, $providedSecret);
    }

    /**
     * Verifikasi token rahasia (timing-safe).
     * Jika tidak valid atau kosong, samarkan dengan HTTP 404 Not Found (stealth mode).
     */
    protected function verifySecret(Request $request): void
    {
        $providedSecret = $this->getProvidedSecret($request);

        if (!$this->checkSecret($providedSecret)) {
            abort(404);
        }
    }

    /**
     * Ambil token rahasia dari berbagai sumber request.
     */
    protected function getProvidedSecret(Request $request): string
    {
        return (string) (
            $request->input('secret')
            ?? $request->query('secret')
            ?? $request->query('token')
            ?? $request->header('X-Maintenance-Secret')
            ?? $request->bearerToken()
            ?? session('maintenance_secret', '')
        );
    }

    /**
     * Halaman Kontrol Terpadu (/system-control):
     * Menerima GET (menampilkan UI status & form token) dan POST (memproses token dan toggle status).
     */
    public function control(Request $request)
    {
        $flagPath = storage_path(CheckMaintenanceMode::FLAG_FILE);
        $isActive = file_exists($flagPath);

        // Jika request berupa POST -> Proses eksekusi toggle status
        if ($request->isMethod('post')) {
            $providedSecret = (string) $request->input('secret');

            // Validasi Token Rahasia
            if (!$this->checkSecret($providedSecret)) {
                return redirect()->route('system.control', ['secret' => $providedSecret])
                    ->with('error', 'Token otorisasi rahasia tidak valid atau salah! Perubahan status sistem ditolak demi keamanan server.')
                    ->withInput();
            }

            // Simpan token di session agar admin tidak perlu input ulang saat me-refresh halaman
            session(['maintenance_secret' => $providedSecret]);

            $action = $request->input('action');
            if (!$action) {
                // Toggle otomatis sesuai kondisi terkini
                $action = $isActive ? 'nyala' : 'mati';
            }

            if ($action === 'mati') {
                $frameworkDir = dirname($flagPath);
                if (!is_dir($frameworkDir)) {
                    @mkdir($frameworkDir, 0755, true);
                }

                $payload = [
                    'status'       => 'active',
                    'code'         => 503,
                    'activated_at' => now()->toIso8601String(),
                    'activated_ip' => $request->ip(),
                ];

                file_put_contents($flagPath, json_encode($payload, JSON_PRETTY_PRINT));

                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json([
                        'status'    => 'success',
                        'system'    => 'mati (maintenance 503)',
                        'http_code' => 503,
                        'message'   => 'Sistem BERHASIL dimatikan (mode maintenance 503 aktif).',
                    ]);
                }

                return redirect()->route('system.control', ['secret' => $providedSecret])
                    ->with('success', 'Sistem BERHASIL dimatikan (Mode Maintenance 503 Aktif). Seluruh akses publik kini dialihkan ke tampilan HTTP 503 Service Unavailable.');
            } else {
                if (file_exists($flagPath)) {
                    @unlink($flagPath);
                }

                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json([
                        'status'    => 'success',
                        'system'    => 'nyala (online)',
                        'http_code' => 200,
                        'message'   => 'Sistem BERHASIL dinyalakan kembali. Aplikasi telah online.',
                    ]);
                }

                return redirect()->route('system.control', ['secret' => $providedSecret])
                    ->with('success', 'Sistem BERHASIL dinyalakan kembali! Aplikasi SI MALEO telah online dan dapat diakses normal oleh semua pengguna.');
            }
        }

        // Request GET: Menampilkan tampilan panel kontrol
        $secret = $this->getProvidedSecret($request);

        $details = null;
        if ($isActive && file_exists($flagPath)) {
            $content = @file_get_contents($flagPath);
            $details = json_decode($content, true);
        }

        $activatedAt = null;
        if (!empty($details['activated_at'])) {
            try {
                $activatedAt = \Carbon\Carbon::parse($details['activated_at'])->translatedFormat('d M Y, H:i:s');
            } catch (\Throwable $e) {
                $activatedAt = $details['activated_at'];
            }
        }

        return view('system-control', [
            'isActive'    => $isActive,
            'secret'      => $secret,
            'activatedAt' => $activatedAt,
            'details'     => $details,
        ]);
    }

    /**
     * Preview Halaman Error 503 secara langsung tanpa mematikan sistem aktif.
     */
    public function preview503()
    {
        return response()->view('errors.503', [], 503);
    }

    /**
     * Mematikan sistem via URL langsung (GET /system-mati?secret=TOKEN).
     */
    public function enable(Request $request)
    {
        $this->verifySecret($request);

        $flagPath = storage_path(CheckMaintenanceMode::FLAG_FILE);
        $frameworkDir = dirname($flagPath);

        if (!is_dir($frameworkDir)) {
            @mkdir($frameworkDir, 0755, true);
        }

        $payload = [
            'status'       => 'active',
            'code'         => 503,
            'activated_at' => now()->toIso8601String(),
            'activated_ip' => $request->ip(),
        ];

        file_put_contents($flagPath, json_encode($payload, JSON_PRETTY_PRINT));

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'status'      => 'success',
                'system'      => 'mati (maintenance 503)',
                'http_code'   => 503,
                'message'     => 'Sistem BERHASIL dimatikan (mode maintenance 503 aktif). Seluruh request publik kini menampilkan Error 503.',
                'timestamp'   => now()->toDateTimeString(),
            ]);
        }

        $secret = $this->getProvidedSecret($request);
        return redirect()->route('system.control', ['secret' => $secret])
            ->with('success', 'Sistem BERHASIL dimatikan (Mode Maintenance 503 Aktif).');
    }

    /**
     * Menyalakan kembali sistem via URL langsung (GET /system-nyala?secret=TOKEN).
     */
    public function disable(Request $request)
    {
        $this->verifySecret($request);

        $flagPath = storage_path(CheckMaintenanceMode::FLAG_FILE);

        if (file_exists($flagPath)) {
            @unlink($flagPath);
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'status'      => 'success',
                'system'      => 'nyala (online)',
                'http_code'   => 200,
                'message'     => 'Sistem BERHASIL dinyalakan kembali. Aplikasi telah online dan dapat diakses normal oleh semua pengguna.',
                'timestamp'   => now()->toDateTimeString(),
            ]);
        }

        $secret = $this->getProvidedSecret($request);
        return redirect()->route('system.control', ['secret' => $secret])
            ->with('success', 'Sistem BERHASIL dinyalakan kembali! Aplikasi SI MALEO telah online.');
    }

    /**
     * Memeriksa status sistem saat ini (GET /system-status?secret=TOKEN).
     */
    public function status(Request $request)
    {
        $this->verifySecret($request);

        $flagPath = storage_path(CheckMaintenanceMode::FLAG_FILE);
        $isActive = file_exists($flagPath);

        $details = null;
        if ($isActive) {
            $content = @file_get_contents($flagPath);
            $details = json_decode($content, true);
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'status'      => 'success',
                'maintenance' => $isActive ? 'active' : 'inactive',
                'http_code'   => $isActive ? 503 : 200,
                'details'     => $details,
                'server_time' => now()->toDateTimeString(),
            ]);
        }

        $secret = $this->getProvidedSecret($request);
        return redirect()->route('system.control', ['secret' => $secret]);
    }
}
