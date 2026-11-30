<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Spatie\Activitylog\Models\Activity;

class LogAktivitasController extends Controller
{
    public function index(Request $request)
    {
        if ($request->user()?->role !== 'admin') {
            abort(403, 'Akses modul Log Aktivitas hanya diizinkan untuk Administrator.');
        }

        $logs = Activity::with('causer')
            ->orderBy('created_at', 'desc')
            ->limit(200)
            ->get()
            ->map(fn($log) => [
                'id'        => $log->id,
                'user'      => $log->causer->name ?? 'Sistem',
                'role'      => $log->causer->role ?? '-',
                'aksi'      => ucfirst($log->event ?? 'Aksi'),
                'modul'     => $log->log_name ?? 'Sistem',
                'deskripsi' => $log->description ?? '-',
                'waktu'     => $log->created_at?->format('Y-m-d H:i:s') ?? '-',
            ]);

        return Inertia::render('LogAktivitas/Index', [
            'logsProp' => $logs
        ]);
    }
}
