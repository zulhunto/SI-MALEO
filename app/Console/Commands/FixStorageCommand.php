<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

class FixStorageCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:fix-storage {--force : Paksa buat ulang symlink jika ada}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Memeriksa dan memperbaiki direktori storage, symlink public/storage, dan izin upload file';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('====================================================');
        $this->info('  MALEO - Diagnosa & Perbaikan Storage Server      ');
        $this->info('====================================================');

        // 1. Daftar direktori yang wajib ada
        $directories = [
            storage_path('framework/cache/data'),
            storage_path('framework/sessions'),
            storage_path('framework/views'),
            storage_path('logs'),
            storage_path('app/private'),
            storage_path('app/public'),
            storage_path('app/public/laporan-kerusakan'),
            storage_path('app/public/dokumentasi_aset'),
            storage_path('app/public/ruangan'),
            storage_path('app/public/logo'),
            storage_path('app/public/peminjaman_dokumen'),
            base_path('bootstrap/cache'),
        ];

        $this->comment('1. Memeriksa & membuat direktori storage...');
        foreach ($directories as $dir) {
            if (!File::isDirectory($dir)) {
                try {
                    File::makeDirectory($dir, 0775, true, true);
                    $this->line("   <fg=green>[BUAT]</> Direktori dibuat: " . str_replace(base_path(), '', $dir));
                } catch (\Throwable $e) {
                    $this->line("   <fg=red>[GAGAL]</> Tidak dapat membuat: " . str_replace(base_path(), '', $dir) . " (" . $e->getMessage() . ")");
                }
            } else {
                $this->line("   <fg=blue>[ADA]</> " . str_replace(base_path(), '', $dir));
            }

            // Coba ubah permission ke 0775
            @chmod($dir, 0775);
        }

        // 2. Pemeriksaan Writable
        $this->newLine();
        $this->comment('2. Memeriksa izin tulis (Writable)...');
        $publicStorage = storage_path('app/public');
        if (is_writable($publicStorage)) {
            $this->info('   [OK] Folder storage/app/public dapat ditulis (Writable).');
        } else {
            $this->error('   [PERINGATAN] Folder storage/app/public TIDAK dapat ditulis!');
            $this->warn('   Jalankan: sudo chown -R www-data:www-data storage && sudo chmod -R 775 storage');
        }

        // 3. Symlink public/storage
        $this->newLine();
        $this->comment('3. Memeriksa Symbolic Link (public/storage -> storage/app/public)...');
        $publicStorageLink = public_path('storage');

        if ($this->option('force') && (File::exists($publicStorageLink) || is_link($publicStorageLink))) {
            @unlink($publicStorageLink);
            $this->line('   Link lama dihapus (--force).');
        }

        if (is_link($publicStorageLink) || File::exists($publicStorageLink)) {
            $this->info('   [OK] Symlink public/storage sudah terpasang.');
        } else {
            try {
                Artisan::call('storage:link');
                $this->info('   <fg=green>[SUKSES]</> Symlink public/storage berhasil dibuat.');
            } catch (\Throwable $e) {
                $this->error('   [GAGAL] Gagal membuat symlink: ' . $e->getMessage());
                $this->warn('   Jika fungsi symlink() dinonaktifkan di server, Anda bisa membuat link manual via panel hosting.');
            }
        }

        // 4. Diagnosa Batasan PHP Upload
        $this->newLine();
        $this->comment('4. Diagnosa Konfigurasi PHP Upload (php.ini)...');

        $uploadMax = ini_get('upload_max_filesize');
        $postMax   = ini_get('post_max_size');
        $memLimit  = ini_get('memory_limit');

        $this->table(
            ['Pengaturan PHP', 'Nilai Saat Ini', 'Rekomendasi Minimal', 'Status'],
            [
                [
                    'upload_max_filesize',
                    $uploadMax,
                    '10M',
                    $this->toBytes($uploadMax) >= $this->toBytes('8M') ? '<fg=green>Aman</>' : '<fg=red>Terlalu Kecil (Tingkatkan)</>'
                ],
                [
                    'post_max_size',
                    $postMax,
                    '15M',
                    $this->toBytes($postMax) >= $this->toBytes('10M') ? '<fg=green>Aman</>' : '<fg=red>Terlalu Kecil (Tingkatkan)</>'
                ],
                [
                    'memory_limit',
                    $memLimit,
                    '128M',
                    $this->toBytes($memLimit) >= $this->toBytes('128M') ? '<fg=green>Aman</>' : '<fg=yellow>Cukup</>'
                ],
            ]
        );

        if ($this->toBytes($uploadMax) < $this->toBytes('8M')) {
            $this->warn('   [PENTING] upload_max_filesize di server masih ' . $uploadMax . '. Foto dari HP umumnya 3MB - 8MB.');
            $this->warn('   Ubah nilai upload_max_filesize = 20M dan post_max_size = 25M di php.ini server Anda.');
        }

        $this->newLine();
        $this->info('Pemeriksaan selesai!');
        return 0;
    }

    /**
     * Konversi string shorthand byte (misal '8M', '1G') ke integer byte
     */
    private function toBytes(string $val): int
    {
        $val = trim($val);
        if (empty($val)) return 0;
        $last = strtolower($val[strlen($val) - 1]);
        $num = (int) $val;
        switch ($last) {
            case 'g':
                $num *= 1024 * 1024 * 1024;
                break;
            case 'm':
                $num *= 1024 * 1024;
                break;
            case 'k':
                $num *= 1024;
                break;
        }
        return $num;
    }
}
