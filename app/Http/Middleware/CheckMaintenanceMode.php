<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckMaintenanceMode
{
    /**
     * Nama file lock/flag untuk status maintenance error 500.
     */
    public const FLAG_FILE = 'framework/maintenance_500.flag';

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $flagPath = storage_path(self::FLAG_FILE);

        // Jika file flag tidak ada, sistem beroperasi normal
        if (!file_exists($flagPath)) {
            return $next($request);
        }

        // Jika mode maintenance aktif:
        // Cek apakah request menuju endpoint kontrol maintenance
        if ($this->isMaintenanceControlRoute($request)) {
            // Halaman kontrol terpadu (/system-control) diizinkan agar admin
            // dapat melihat form kontrol dan memasukkan token aksesnya langsung di UI
            if ($this->isUnifiedControlPage($request)) {
                return $next($request);
            }

            // Endpoint direct URL membutuhkan verifikasi token langsung
            if ($this->isValidSecret($request)) {
                return $next($request);
            }

            // Jika token salah atau tidak ada, samarkan dengan 404 agar endpoint tidak terdeteksi
            abort(404);
        }

        // SEMUA request publik lainnya dipaksa menampilkan HTTP Error 503
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'status'  => 503,
                'error'   => 'Service Unavailable',
                'message' => 'Layanan sedang tidak tersedia sementara atau dalam pemeliharaan.',
            ], 503);
        }

        return response()->view('errors.503', [], 503);
    }

    /**
     * Periksa apakah request menuju halaman panel kontrol terpadu.
     */
    protected function isUnifiedControlPage(Request $request): bool
    {
        $path = trim($request->path(), '/');

        return $path === 'system-control' || $request->is('system-control*');
    }

    /**
     * Periksa apakah request menuju endpoint kontrol sistem maintenance.
     */
    protected function isMaintenanceControlRoute(Request $request): bool
    {
        $path = trim($request->path(), '/');

        return $this->isUnifiedControlPage($request)
            || $path === 'system-mati'
            || $path === 'system-nyala'
            || $path === 'system-status'
            || $request->is('system-mati')
            || $request->is('system-nyala')
            || $request->is('system-status')
            || $path === 'system/maintenance-off'
            || $path === 'system/maintenance-on'
            || $path === 'system/maintenance-status'
            || $request->is('system/maintenance-*');
    }

    /**
     * Verifikasi token rahasia secara aman (timing-safe).
     */
    protected function isValidSecret(Request $request): bool
    {
        $expectedSecret = (string) (config('app.maintenance_secret') ?: env('MAINTENANCE_SECRET'));

        // Jika secret belum diset di .env/config, tolak akses demi keamanan
        if ($expectedSecret === '') {
            return false;
        }

        // Ambil token dari query parameter (?secret= atau ?token=), Header kustom, atau Bearer token
        $providedSecret = (string) (
            $request->query('secret')
            ?? $request->query('token')
            ?? $request->header('X-Maintenance-Secret')
            ?? $request->bearerToken()
        );

        if ($providedSecret === '') {
            return false;
        }

        return hash_equals($expectedSecret, $providedSecret);
    }
}

