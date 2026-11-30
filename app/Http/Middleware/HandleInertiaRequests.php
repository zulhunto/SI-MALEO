<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        // Try to fetch settings, fallback to defaults if table doesn't exist yet
        $appSetting = null;
        try {
            $appSetting = \App\Models\Pengaturan::first();
        } catch (\Exception $e) {
            // Ignore if table not found
        }

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user() ? $request->user()->load('tipeUser') : null,
                'notifications' => fn () => $request->user() ? \App\Models\Notifikasi::where('user_id', $request->user()->id)->latest()->take(25)->get() : [],
                'unreadNotificationsCount' => fn () => $request->user() ? \App\Models\Notifikasi::where('user_id', $request->user()->id)->where('dibaca', false)->count() : 0,

            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success') ?? $request->session()->get('message') ?? $request->session()->get('status'),
                'error'   => fn () => $request->session()->get('error'),
            ],
            'appSetting' => $appSetting ?: [
                'nama_sistem' => 'MALEO',
                'deskripsi' => 'Sistem Informasi Manajemen Aset, Layanan, dan Evaluasi Operasional',
                'logo' => null,
                'logo_sidebar' => null,
            ],
        ];
    }
}
