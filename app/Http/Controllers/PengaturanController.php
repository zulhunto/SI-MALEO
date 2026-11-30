<?php

namespace App\Http\Controllers;

use App\Models\Pengaturan;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Artisan;

class PengaturanController extends Controller
{
    public function edit()
    {
        $pengaturan = Pengaturan::firstOrCreate(
            ['id' => 1],
            [
                'nama_sistem' => 'MALEO',
                'deskripsi' => 'Sistem Informasi Manajemen Aset, Layanan, dan Evaluasi Operasional',
                'logo' => null,
                'logo_sidebar' => null,
            ]
        );

        $publicStorage = storage_path('app/public');
        $storageStatus = [
            'writable' => is_writable($publicStorage),
            'symlink_exists' => is_link(public_path('storage')) || file_exists(public_path('storage')),
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'post_max_size' => ini_get('post_max_size'),
            'memory_limit' => ini_get('memory_limit'),
        ];

        return Inertia::render('Pengaturan/Sistem', [
            'pengaturan' => $pengaturan,
            'storageStatus' => $storageStatus,
        ]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'nama_sistem' => 'required|string|max:255',
            'deskripsi' => 'nullable|string|max:255',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'logo_sidebar' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $pengaturan = Pengaturan::firstOrCreate(['id' => 1]);

        $pengaturan->nama_sistem = $request->nama_sistem;
        $pengaturan->deskripsi = $request->deskripsi;

        if ($request->hasFile('logo')) {
            // Hapus logo utama lama jika ada
            if ($pengaturan->logo) {
                Storage::disk('public')->delete($pengaturan->logo);
            }
            $path = $request->file('logo')->store('logo', 'public');
            $pengaturan->logo = $path;
        }

        if ($request->hasFile('logo_sidebar')) {
            // Hapus logo sidebar lama jika ada
            if ($pengaturan->logo_sidebar) {
                Storage::disk('public')->delete($pengaturan->logo_sidebar);
            }
            $pathSidebar = $request->file('logo_sidebar')->store('logo', 'public');
            $pengaturan->logo_sidebar = $pathSidebar;
        }

        $pengaturan->save();

        return redirect()->back()->with('success', 'Pengaturan sistem dan logo berhasil diperbarui!');
    }

    public function fixStorage()
    {
        try {
            Artisan::call('app:fix-storage', ['--force' => true]);
            return redirect()->back()->with('success', 'Direktori storage dan symlink berhasil diperiksa dan diperbaiki!');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Gagal memperbaiki storage: ' . $e->getMessage());
        }
    }
}
