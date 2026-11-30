<?php

namespace App\Http\Controllers;

use App\Services\DatabaseBackupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupRestoreController extends Controller
{
    protected DatabaseBackupService $backupService;

    public function __construct(DatabaseBackupService $backupService)
    {
        $this->backupService = $backupService;
    }

    /**
     * Tampilkan halaman Backup & Restore Database
     */
    public function index(Request $request)
    {
        $this->ensureAdmin($request);

        $dbStats = $this->backupService->getDatabaseStats();
        $backups = $this->backupService->getBackups();

        return Inertia::render('BackupRestore/Index', [
            'dbStats'            => $dbStats,
            'backupsProp'        => $backups,
            'operationalSummary' => $this->backupService->getOperationalDataSummary(),
        ]);
    }

    /**
     * Buat cadangan baru (Backup Database / Cadangan Lengkap)
     */
    public function store(Request $request)
    {
        $this->ensureAdmin($request);

        $type = $request->input('type', 'full'); // 'full' (default, DB + Foto) atau 'database' (SQL saja)

        if ($type === 'database') {
            $result = $this->backupService->createBackup();
            $logMsg = "Membuat cadangan database (.sql): {$result['filename']}";
        } else {
            $result = $this->backupService->createFullBackup();
            $logMsg = "Membuat cadangan lengkap (.zip DB + Foto): {$result['filename']}";
        }

        if ($result['success']) {
            if (function_exists('activity')) {
                activity('Database')
                    ->causedBy($request->user())
                    ->event('backup')
                    ->log($logMsg);
            }

            return redirect()->back()->with('success', $result['message']);
        }

        return redirect()->back()->with('error', $result['message'] ?? 'Gagal membuat cadangan database.');
    }

    /**
     * Unduh file backup database
     */
    public function download(Request $request, string $filename): BinaryFileResponse
    {
        $this->ensureAdmin($request);

        $filePath = $this->backupService->getBackupPath($filename);

        if (!$filePath) {
            abort(404, 'Berkas backup database tidak ditemukan.');
        }

        if (function_exists('activity')) {
            activity('Database')
                ->causedBy($request->user())
                ->event('download')
                ->log("Mengunduh berkas backup: {$filename}");
        }

        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $contentType = ($ext === 'zip') ? 'application/zip' : 'application/sql';

        return response()->download($filePath, $filename, [
            'Content-Type' => $contentType,
        ]);
    }

    /**
     * Pulihkan database (Restore Database)
     */
    public function restore(Request $request)
    {
        $this->ensureAdmin($request);

        $request->validate([
            'filename' => 'nullable|string',
            'backup_file' => 'nullable|file',
        ]);

        $filePath = null;
        $sourceName = '';

        if ($request->hasFile('backup_file')) {
            $file = $request->file('backup_file');
            $extension = strtolower($file->getClientOriginalExtension());

            if (!in_array($extension, ['sql', 'zip'])) {
                return redirect()->back()->with('error', 'Format berkas harus berekstensi .zip (Cadangan Lengkap) atau .sql (Database Saja).');
            }

            $sourceName = $file->getClientOriginalName();
            $tempFilename = 'upload_restore_' . date('Y-m-d_H-i-s') . '_' . preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $sourceName);
            $filePath = $this->backupService->getBackupDir() . DIRECTORY_SEPARATOR . $tempFilename;
            $file->move($this->backupService->getBackupDir(), $tempFilename);
        } elseif (!empty($request->filename)) {
            $sourceName = $request->filename;
            $filePath = $this->backupService->getBackupPath($request->filename);
        } else {
            return redirect()->back()->with('error', 'Silakan pilih berkas cadangan dari daftar atau unggah berkas .zip / .sql.');
        }

        if (!$filePath || !File::exists($filePath)) {
            return redirect()->back()->with('error', 'Berkas backup tidak ditemukan untuk dipulihkan.');
        }

        // Lakukan pemulihan database
        $result = $this->backupService->restoreBackup($filePath);

        if ($result['success']) {
            if (function_exists('activity')) {
                activity('Database')
                    ->causedBy($request->user())
                    ->event('restore')
                    ->log("Memulihkan database dari berkas: {$sourceName}");
            }

            return redirect()->back()->with('success', $result['message']);
        }

        return redirect()->back()->with('error', $result['message']);
    }

    /**
     * Hapus berkas backup
     */
    public function destroy(Request $request, string $filename)
    {
        $this->ensureAdmin($request);

        $deleted = $this->backupService->deleteBackup($filename);

        if ($deleted) {
            if (function_exists('activity')) {
                activity('Database')
                    ->causedBy($request->user())
                    ->event('delete')
                    ->log("Menghapus berkas backup database: {$filename}");
            }

            return redirect()->back()->with('success', 'Berkas backup berhasil dihapus.');
        }

        return redirect()->back()->with('error', 'Berkas backup tidak ditemukan atau gagal dihapus.');
    }

    /**
     * Kosongkan Data Operasional Database Pasca-Cadangan (Point 1 Dikosongkan, Point 2 Dipertahankan)
     */
    public function resetDatabase(Request $request)
    {
        $this->ensureAdmin($request);

        $request->validate([
            'password'     => 'required|string',
            'confirmation' => 'required|string',
        ], [
            'password.required'     => 'Kata sandi akun admin wajib dimasukkan untuk otorisasi.',
            'confirmation.required' => 'Konfirmasi pengosongan wajib diisi.',
        ]);

        if (strtoupper(trim($request->confirmation)) !== 'KOSONGKAN DATABASE') {
            return redirect()->back()->with('error', 'Konfirmasi gagal. Anda harus mengetik tepat kalimat: KOSONGKAN DATABASE');
        }

        // Verifikasi password admin yang sedang login
        if (!Hash::check($request->password, $request->user()->password)) {
            return redirect()->back()->with('error', 'Kata sandi akun yang Anda masukkan salah. Pengosongan database dibatalkan demi keamanan.');
        }

        $result = $this->backupService->purgeOperationalDatabase();

        if ($result['success']) {
            if (function_exists('activity')) {
                activity('Database')
                    ->causedBy($request->user())
                    ->event('reset')
                    ->log("Mengosongkan database operasional pasca-cadangan. Cadangan pengaman dibuat: {$result['backup_file']}");
            }

            return redirect()->back()->with('success', $result['message']);
        }

        return redirect()->back()->with('error', $result['message']);
    }

    /**
     * Pastikan hanya user dengan role 'admin' yang dapat mengakses
     */
    protected function ensureAdmin(Request $request): void
    {
        if ($request->user()?->role !== 'admin') {
            abort(403, 'Akses menu Backup & Restore hanya diperuntukkan untuk Administrator.');
        }
    }
}
