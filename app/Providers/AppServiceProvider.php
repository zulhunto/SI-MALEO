<?php

namespace App\Providers;

use App\Models\Pemeliharaan;
use App\Observers\PemeliharaanObserver;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        Pemeliharaan::observe(PemeliharaanObserver::class);

        // Stealth Route Registration: Kontrol Pemeliharaan Sistem
        Route::middleware('web')->group(function () {
            Route::match(['get', 'post'], '/system-control', [\App\Http\Controllers\SystemMaintenanceController::class, 'control'])->name('system.control');
            Route::get('/system-preview-503', [\App\Http\Controllers\SystemMaintenanceController::class, 'preview503'])->name('system.preview503');
            Route::get('/system-mati', [\App\Http\Controllers\SystemMaintenanceController::class, 'enable'])->name('system.mati');
            Route::get('/system-nyala', [\App\Http\Controllers\SystemMaintenanceController::class, 'disable'])->name('system.nyala');
            Route::get('/system-status', [\App\Http\Controllers\SystemMaintenanceController::class, 'status'])->name('system.status');
        });
    }
}