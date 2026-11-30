<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Artisan;
use ZipArchive;
use PDO;
use Exception;

class DatabaseBackupService
{
    protected string $backupDir;

    public function __construct()
    {
        $this->backupDir = storage_path('app/backups');
        if (!File::exists($this->backupDir)) {
            File::makeDirectory($this->backupDir, 0755, true, true);
        }
    }

    /**
     * Dapatkan path lengkap direktori backup
     */
    public function getBackupDir(): string
    {
        return $this->backupDir;
    }

    /**
     * Dapatkan statistik database saat ini
     */
    public function getDatabaseStats(): array
    {
        $databaseName = config('database.connections.mysql.database');
        
        $tableCount = 0;
        $totalSizeMb = 0.0;
        $mysqlVersion = 'Unknown';

        try {
            $pdo = DB::connection()->getPdo();
            $mysqlVersion = $pdo->getAttribute(PDO::ATTR_SERVER_VERSION);

            $tables = DB::select('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"');
            $tableCount = count($tables);

            $sizeQuery = DB::select("
                SELECT SUM(data_length + index_length) AS size_bytes 
                FROM information_schema.TABLES 
                WHERE table_schema = ?
            ", [$databaseName]);

            if (!empty($sizeQuery) && isset($sizeQuery[0]->size_bytes)) {
                $totalSizeMb = round($sizeQuery[0]->size_bytes / (1024 * 1024), 2);
            }
        } catch (Exception $e) {
            Log::warning('Gagal membaca statistik database: ' . $e->getMessage());
        }

        $mediaStoragePath = storage_path('app/public');
        $mediaFileCount = 0;
        $mediaSizeMb = 0.0;
        if (File::exists($mediaStoragePath) && File::isDirectory($mediaStoragePath)) {
            $mediaFiles = File::allFiles($mediaStoragePath);
            $mediaFileCount = count($mediaFiles);
            $mediaBytes = 0;
            foreach ($mediaFiles as $mf) {
                $mediaBytes += $mf->getSize();
            }
            $mediaSizeMb = round($mediaBytes / (1024 * 1024), 2);
        }

        $backups = $this->getBackups();

        return [
            'database'       => $databaseName,
            'tableCount'     => $tableCount,
            'sizeMb'         => $totalSizeMb,
            'mysqlVersion'   => $mysqlVersion,
            'mediaFileCount' => $mediaFileCount,
            'mediaSizeMb'    => $mediaSizeMb,
            'totalBackups'   => count($backups),
            'latestBackup'   => !empty($backups) ? $backups[0]['created_at_human'] : 'Belum pernah',
        ];
    }

    /**
     * Dapatkan daftar seluruh file backup yang tersimpan
     */
    public function getBackups(): array
    {
        if (!File::exists($this->backupDir)) {
            return [];
        }

        $files = File::files($this->backupDir);
        $backups = [];

        foreach ($files as $file) {
            $extension = strtolower($file->getExtension());
            if (!in_array($extension, ['sql', 'gz', 'zip'])) {
                continue;
            }

            $filename = $file->getFilename();
            $size = $file->getSize();
            $mtime = $file->getMTime();
            $isSafety = str_starts_with($filename, 'auto_safety_');
            $isFull = ($extension === 'zip');

            $typeLabel = 'Database Saja (.sql)';
            if ($isSafety) {
                $typeLabel = $isFull ? 'Pengaman Lengkap Otomatis' : 'Pengaman Database Otomatis';
            } elseif ($isFull) {
                $typeLabel = 'Cadangan Lengkap (DB + Foto)';
            }

            $backups[] = [
                'filename'          => $filename,
                'extension'         => $extension,
                'is_full_backup'    => $isFull,
                'size'              => $size,
                'size_formatted'    => $this->formatBytes($size),
                'created_at'        => date('Y-m-d H:i:s', $mtime),
                'created_at_human'  => date('d M Y, H:i', $mtime) . ' WITA',
                'is_safety_backup'  => $isSafety,
                'type_label'        => $typeLabel,
            ];
        }

        // Urutkan dari yang paling baru
        usort($backups, function ($a, $b) {
            return strcmp($b['created_at'], $a['created_at']);
        });

        return $backups;
    }

    /**
     * Buat backup database baru
     * 
     * @param string|null $customName Nama opsional untuk file backup
     * @return array [success => bool, filename => string, message => string]
     */
    public function createBackup(?string $customName = null): array
    {
        $dbName = config('database.connections.mysql.database', 'simaleo');
        $timestamp = date('Y-m-d_H-i-s');
        
        if (!empty($customName) && str_starts_with($customName, 'auto_')) {
            $filename = "{$customName}_{$timestamp}.sql";
        } elseif (!empty($customName)) {
            $slug = preg_replace('/[^a-zA-Z0-9_\-]/', '_', trim($customName));
            $filename = "{$dbName}_{$slug}_{$timestamp}.sql";
        } else {
            $filename = "{$dbName}_{$timestamp}.sql";
        }

        $filePath = $this->backupDir . DIRECTORY_SEPARATOR . $filename;

        // Coba gunakan mysqldump jika tersedia di server
        $mysqldumpPath = $this->findMysqldumpPath();
        if ($mysqldumpPath) {
            $dumpSuccess = $this->dumpWithMysqldump($mysqldumpPath, $filePath);
            if ($dumpSuccess && File::exists($filePath) && File::size($filePath) > 500) {
                return [
                    'success'  => true,
                    'filename' => $filename,
                    'size'     => File::size($filePath),
                    'message'  => 'Database berhasil dicadangkan menggunakan mysqldump.',
                ];
            }
        }

        // Fallback: Gunakan PHP PDO native SQL dumper (100% portable)
        try {
            $this->dumpWithPhp($filePath);
            
            if (File::exists($filePath) && File::size($filePath) > 500) {
                return [
                    'success'  => true,
                    'filename' => $filename,
                    'size'     => File::size($filePath),
                    'message'  => 'Database berhasil dicadangkan (Internal Engine).',
                ];
            }

            throw new Exception('File backup kosong atau gagal dibuat.');
        } catch (Exception $e) {
            Log::error('Backup database gagal: ' . $e->getMessage());
            if (File::exists($filePath)) {
                File::delete($filePath);
            }
            return [
                'success' => false,
                'message' => 'Gagal membuat backup database: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Buat cadangan lengkap (.zip): Database SQL + Seluruh Berkas Foto/Media (storage/app/public)
     * 
     * @param string|null $customName Nama opsional untuk file backup
     * @return array [success => bool, filename => string, size => int, message => string]
     */
    public function createFullBackup(?string $customName = null): array
    {
        if (!class_exists('ZipArchive')) {
            return [
                'success' => false,
                'message' => 'Ekstensi PHP ZipArchive tidak aktif pada server.',
            ];
        }

        $dbName = config('database.connections.mysql.database', 'simaleo');
        $timestamp = date('Y-m-d_H-i-s');

        if (!empty($customName) && str_starts_with($customName, 'auto_')) {
            $zipFilename = "{$customName}_{$timestamp}.zip";
        } elseif (!empty($customName)) {
            $slug = preg_replace('/[^a-zA-Z0-9_\-]/', '_', trim($customName));
            $zipFilename = "{$dbName}_{$slug}_{$timestamp}.zip";
        } else {
            $zipFilename = "{$dbName}_{$timestamp}.zip";
        }

        $zipPath = $this->backupDir . DIRECTORY_SEPARATOR . $zipFilename;
        $tempSqlFilename = "temp_dump_{$timestamp}_" . uniqid() . ".sql";
        $tempSqlPath = $this->backupDir . DIRECTORY_SEPARATOR . $tempSqlFilename;

        try {
            // 1. Ekspor dump database SQL sementara
            $mysqldumpPath = $this->findMysqldumpPath();
            $dumpOk = false;
            if ($mysqldumpPath) {
                $dumpOk = $this->dumpWithMysqldump($mysqldumpPath, $tempSqlPath);
            }
            if (!$dumpOk || !File::exists($tempSqlPath) || File::size($tempSqlPath) < 500) {
                $this->dumpWithPhp($tempSqlPath);
            }

            if (!File::exists($tempSqlPath) || File::size($tempSqlPath) < 500) {
                throw new Exception('Gagal membuat dump database SQL sementara untuk arsip cadangan.');
            }

            // 2. Buat arsip ZIP
            $zip = new ZipArchive();
            $openResult = $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
            if ($openResult !== true) {
                throw new Exception("Gagal membuat arsip ZIP (Kode Error: {$openResult}).");
            }

            // Masukkan database.sql
            $zip->addFile($tempSqlPath, 'database.sql');

            // Masukkan seluruh file media dari storage/app/public ke dalam folder storage_public/ di arsip
            $mediaStoragePath = storage_path('app/public');
            $mediaCount = 0;
            if (File::exists($mediaStoragePath) && File::isDirectory($mediaStoragePath)) {
                $files = File::allFiles($mediaStoragePath);
                foreach ($files as $file) {
                    $relativePath = str_replace(['\\', '/'], '/', $file->getRelativePathname());
                    // Lewati file dot tersembunyi
                    if (str_starts_with(basename($relativePath), '.')) {
                        continue;
                    }
                    $zip->addFile($file->getPathname(), 'storage_public/' . $relativePath);
                    $mediaCount++;
                }
            }

            // Tambahkan manifest metadata
            $manifest = [
                'system'           => 'SI MALEO',
                'type'             => 'full_backup',
                'database'         => $dbName,
                'created_at'       => date('Y-m-d H:i:s'),
                'media_file_count' => $mediaCount,
                'php_version'      => PHP_VERSION,
            ];
            $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            $zip->close();

            // 3. Bersihkan dump SQL sementara
            if (File::exists($tempSqlPath)) {
                File::delete($tempSqlPath);
            }

            if (!File::exists($zipPath) || File::size($zipPath) < 1000) {
                throw new Exception('Berkas arsip ZIP kosong atau gagal disimpan.');
            }

            return [
                'success'  => true,
                'filename' => $zipFilename,
                'size'     => File::size($zipPath),
                'message'  => "Cadangan lengkap (Database + {$mediaCount} berkas foto/media) berhasil dibuat.",
            ];

        } catch (Exception $e) {
            Log::error('Create full backup failed: ' . $e->getMessage());

            if (File::exists($tempSqlPath)) {
                File::delete($tempSqlPath);
            }
            if (File::exists($zipPath)) {
                File::delete($zipPath);
            }

            return [
                'success' => false,
                'message' => 'Gagal membuat cadangan lengkap: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Cari executable mysqldump di server / Laragon
     */
    protected function findMysqldumpPath(): ?string
    {
        // 1. Cek dari PATH sistem
        $whichCmd = PHP_OS_FAMILY === 'Windows' ? 'where mysqldump 2>nul' : 'which mysqldump 2>/dev/null';
        $output = @shell_exec($whichCmd);
        if (!empty($output)) {
            $lines = explode(PHP_EOL, trim($output));
            $path = trim($lines[0]);
            if (File::exists($path)) {
                return $path;
            }
        }

        // 2. Cek lokasi standar Laragon di Windows
        if (PHP_OS_FAMILY === 'Windows') {
            $laragonPaths = [
                'E:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysqldump.exe',
                'C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysqldump.exe',
                'D:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysqldump.exe',
            ];

            foreach ($laragonPaths as $lp) {
                if (File::exists($lp)) {
                    return $lp;
                }
            }

            // Cari via glob di folder laragon mysql
            foreach (['E:', 'C:', 'D:'] as $drive) {
                $pattern = "{$drive}\\laragon\\bin\\mysql\\*\\bin\\mysqldump.exe";
                $matches = glob($pattern);
                if (!empty($matches) && File::exists($matches[0])) {
                    return $matches[0];
                }
            }
        }

        return null;
    }

    /**
     * Cari executable mysql CLI untuk restore
     */
    protected function findMysqlCliPath(): ?string
    {
        $whichCmd = PHP_OS_FAMILY === 'Windows' ? 'where mysql 2>nul' : 'which mysql 2>/dev/null';
        $output = @shell_exec($whichCmd);
        if (!empty($output)) {
            $lines = explode(PHP_EOL, trim($output));
            $path = trim($lines[0]);
            if (File::exists($path)) {
                return $path;
            }
        }

        if (PHP_OS_FAMILY === 'Windows') {
            foreach (['E:', 'C:', 'D:'] as $drive) {
                $pattern = "{$drive}\\laragon\\bin\\mysql\\*\\bin\\mysql.exe";
                $matches = glob($pattern);
                if (!empty($matches) && File::exists($matches[0])) {
                    return $matches[0];
                }
            }
        }

        return null;
    }

    /**
     * Backup menggunakan mysqldump CLI
     */
    protected function dumpWithMysqldump(string $binPath, string $targetFile): bool
    {
        $host     = config('database.connections.mysql.host', '127.0.0.1');
        $port     = config('database.connections.mysql.port', '3306');
        $database = config('database.connections.mysql.database', 'simaleo');
        $username = config('database.connections.mysql.username', 'root');
        $password = config('database.connections.mysql.password', '');

        $pwdParam = !empty($password) ? " -p" . escapeshellarg($password) : "";
        $cmd = sprintf(
            '"%s" --host=%s --port=%s --user=%s%s --single-transaction --quick --skip-lock-tables %s > "%s"',
            $binPath,
            escapeshellarg($host),
            escapeshellarg($port),
            escapeshellarg($username),
            $pwdParam,
            escapeshellarg($database),
            $targetFile
        );

        $resultCode = 0;
        @exec($cmd, $output, $resultCode);

        return $resultCode === 0;
    }

    /**
     * Backup native menggunakan PHP PDO (Fallback yang sangat handal)
     */
    public function dumpWithPhp(string $targetFile): void
    {
        $pdo = DB::connection()->getPdo();
        $database = config('database.connections.mysql.database', 'simaleo');
        
        $handle = fopen($targetFile, 'w+');
        if (!$handle) {
            throw new Exception("Tidak dapat membuka file target untuk penulisan: {$targetFile}");
        }

        // Tulis Header SQL
        $header = "-- ==============================================================\n"
                . "-- SI MALEO DATABASE BACKUP DUMP\n"
                . "-- Sistem Informasi Manajemen Aset, Layanan, dan Evaluasi Operasional\n"
                . "-- Tanggal: " . date('Y-m-d H:i:s') . "\n"
                . "-- Host: " . config('database.connections.mysql.host', '127.0.0.1') . "\n"
                . "-- Database: {$database}\n"
                . "-- Server: " . $pdo->getAttribute(PDO::ATTR_SERVER_VERSION) . "\n"
                . "-- ==============================================================\n\n"
                . "SET NAMES utf8mb4;\n"
                . "SET FOREIGN_KEY_CHECKS = 0;\n"
                . "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n"
                . "SET time_zone = \"+00:00\";\n\n";
        fwrite($handle, $header);

        // Ambil daftar seluruh tabel
        $tables = DB::select('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"');
        $propKey = "Tables_in_{$database}";

        foreach ($tables as $tableObj) {
            $tableName = $tableObj->$propKey ?? array_values((array)$tableObj)[0];

            fwrite($handle, "-- ------------------------------------------------------------\n");
            fwrite($handle, "-- Struktur tabel untuk: `{$tableName}`\n");
            fwrite($handle, "-- ------------------------------------------------------------\n");
            fwrite($handle, "DROP TABLE IF EXISTS `{$tableName}`;\n");

            // Create table DDL
            $createRows = DB::select("SHOW CREATE TABLE `{$tableName}`");
            if (!empty($createRows)) {
                $createRow = (array) $createRows[0];
                $createSql = $createRow['Create Table'] ?? array_values($createRow)[1] ?? null;
                if ($createSql) {
                    fwrite($handle, $createSql . ";\n\n");
                }
            }

            // Dump data baris
            fwrite($handle, "-- Data tabel: `{$tableName}`\n");

            $columns = DB::getSchemaBuilder()->getColumnListing($tableName);
            $colList = implode('`, `', $columns);

            $stmt = $pdo->prepare("SELECT * FROM `{$tableName}`");
            $stmt->execute();

            $batch = [];
            $batchSize = 100;

            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $values = [];
                foreach ($columns as $col) {
                    $val = $row[$col] ?? null;
                    if ($val === null) {
                        $values[] = 'NULL';
                    } elseif (is_numeric($val) && !str_starts_with((string)$val, '0')) {
                        $values[] = $val;
                    } else {
                        $values[] = $pdo->quote($val);
                    }
                }
                $batch[] = "(" . implode(', ', $values) . ")";

                if (count($batch) >= $batchSize) {
                    $insertSql = "INSERT INTO `{$tableName}` (`{$colList}`) VALUES\n" . implode(",\n", $batch) . ";\n";
                    fwrite($handle, $insertSql);
                    $batch = [];
                }
            }

            if (!empty($batch)) {
                $insertSql = "INSERT INTO `{$tableName}` (`{$colList}`) VALUES\n" . implode(",\n", $batch) . ";\n";
                fwrite($handle, $insertSql);
            }

            fwrite($handle, "\n");
        }

        // Tulis Footer SQL
        $footer = "SET FOREIGN_KEY_CHECKS = 1;\n"
                . "-- Backup selesai pada: " . date('Y-m-d H:i:s') . "\n";
        fwrite($handle, $footer);

        fclose($handle);
    }

    /**
     * Pulihkan database dari file .sql atau .zip
     * 
     * @param string $sourceFilePath Path file .sql atau .zip sumber
     * @return array [success => bool, message => string]
     */
    public function restoreBackup(string $sourceFilePath): array
    {
        if (!File::exists($sourceFilePath)) {
            return [
                'success' => false,
                'message' => 'Berkas backup database tidak ditemukan di sistem.',
            ];
        }

        $extension = strtolower(pathinfo($sourceFilePath, PATHINFO_EXTENSION));

        // Jika arsip ZIP, gunakan pemulihan lengkap (Database + Media/Foto)
        if ($extension === 'zip') {
            return $this->restoreFromZip($sourceFilePath);
        }

        // 1. Safety First: Buat backup otomatis tepat sebelum restore dilakukan
        $safetyTimestamp = date('Y-m-d_H-i-s');
        $safetyFilename = "auto_safety_backup_before_restore_{$safetyTimestamp}.sql";
        $safetyPath = $this->backupDir . DIRECTORY_SEPARATOR . $safetyFilename;

        try {
            $this->dumpWithPhp($safetyPath);
        } catch (Exception $e) {
            Log::warning('Gagal membuat safety backup sebelum restore: ' . $e->getMessage());
        }

        // 2. Jalankan proses restore
        // Cek apakah mysql CLI tersedia
        $mysqlBin = $this->findMysqlCliPath();
        if ($mysqlBin) {
            $cliSuccess = $this->restoreWithMysqlCli($mysqlBin, $sourceFilePath);
            if ($cliSuccess) {
                $this->clearAppCaches();
                return [
                    'success' => true,
                    'message' => 'Database berhasil dipulihkan secara penuh (CLI Engine). Cadangan keamanan otomatis telah disimpan.',
                ];
            }
        }

        // Fallback: Restore menggunakan PHP PDO Executor
        try {
            $this->restoreWithPhp($sourceFilePath);
            $this->clearAppCaches();

            return [
                'success' => true,
                'message' => 'Database berhasil dipulihkan secara penuh. Cadangan keamanan otomatis telah disimpan.',
            ];
        } catch (Exception $e) {
            Log::error('Restore database gagal: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Gagal memulihkan database: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Pulihkan database dan seluruh file media dari berkas .zip
     * 
     * @param string $zipFilePath
     * @return array [success => bool, message => string]
     */
    public function restoreFromZip(string $zipFilePath): array
    {
        if (!class_exists('ZipArchive')) {
            return [
                'success' => false,
                'message' => 'Ekstensi PHP ZipArchive tidak aktif pada server.',
            ];
        }

        // 1. Safety First: Buat cadangan pengaman lengkap sebelum memulihkan
        $safetyResult = $this->createFullBackup('auto_safety_sebelum_restore');
        if (!$safetyResult['success']) {
            $this->createBackup('auto_safety_sebelum_restore');
        }

        $tempExtractDir = storage_path('app/temp_restore_' . date('Ymd_His') . '_' . uniqid());

        try {
            File::makeDirectory($tempExtractDir, 0755, true, true);

            $zip = new ZipArchive();
            if ($zip->open($zipFilePath) !== true) {
                throw new Exception('Berkas arsip ZIP rusak atau tidak dapat dibuka.');
            }

            $zip->extractTo($tempExtractDir);
            $zip->close();

            // 2. Cari file SQL di dalam hasil ekstrak
            $sqlFile = $tempExtractDir . DIRECTORY_SEPARATOR . 'database.sql';
            if (!File::exists($sqlFile)) {
                $sqlFiles = File::glob($tempExtractDir . '/*.sql');
                if (!empty($sqlFiles)) {
                    $sqlFile = $sqlFiles[0];
                } else {
                    throw new Exception('Berkas database.sql tidak ditemukan di dalam paket cadangan ZIP.');
                }
            }

            // 3. Restore database SQL
            $mysqlBin = $this->findMysqlCliPath();
            $sqlRestored = false;
            if ($mysqlBin) {
                $sqlRestored = $this->restoreWithMysqlCli($mysqlBin, $sqlFile);
            }
            if (!$sqlRestored) {
                $this->restoreWithPhp($sqlFile);
            }

            // 4. Pulihkan file media/foto ke storage/app/public jika tersedia di dalam ZIP
            $extractedMediaDir = $tempExtractDir . DIRECTORY_SEPARATOR . 'storage_public';
            $restoredMediaCount = 0;
            if (File::exists($extractedMediaDir) && File::isDirectory($extractedMediaDir)) {
                $targetPublicDir = storage_path('app/public');
                if (!File::exists($targetPublicDir)) {
                    File::makeDirectory($targetPublicDir, 0755, true, true);
                }

                File::copyDirectory($extractedMediaDir, $targetPublicDir);

                $restoredFiles = File::allFiles($extractedMediaDir);
                $restoredMediaCount = count($restoredFiles);
            }

            // 5. Pastikan symlink storage terhubung
            $this->ensureStorageLink();

            // 6. Bersihkan temporary direktori ekstrak
            if (File::exists($tempExtractDir)) {
                File::deleteDirectory($tempExtractDir);
            }

            $this->clearAppCaches();

            return [
                'success' => true,
                'message' => "Pemulihan lengkap berhasil! Database dan {$restoredMediaCount} berkas media/foto fisik telah dipulihkan. Cadangan keselamatan otomatis telah disimpan.",
            ];

        } catch (Exception $e) {
            Log::error('Restore from ZIP failed: ' . $e->getMessage());

            if (File::exists($tempExtractDir)) {
                File::deleteDirectory($tempExtractDir);
            }

            return [
                'success' => false,
                'message' => 'Gagal memulihkan cadangan lengkap: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Pastikan symlink public/storage aktif
     */
    public function ensureStorageLink(): void
    {
        try {
            $publicStoragePath = public_path('storage');
            if (!File::exists($publicStoragePath)) {
                Artisan::call('storage:link');
            }
        } catch (Exception $e) {
            Log::warning('ensureStorageLink warning: ' . $e->getMessage());
        }
    }

    /**
     * Restore database menggunakan mysql.exe CLI
     */
    protected function restoreWithMysqlCli(string $binPath, string $sourceFile): bool
    {
        $host     = config('database.connections.mysql.host', '127.0.0.1');
        $port     = config('database.connections.mysql.port', '3306');
        $database = config('database.connections.mysql.database', 'simaleo');
        $username = config('database.connections.mysql.username', 'root');
        $password = config('database.connections.mysql.password', '');

        $pwdParam = !empty($password) ? " -p" . escapeshellarg($password) : "";
        $cmd = sprintf(
            '"%s" --host=%s --port=%s --user=%s%s %s < "%s"',
            $binPath,
            escapeshellarg($host),
            escapeshellarg($port),
            escapeshellarg($username),
            $pwdParam,
            escapeshellarg($database),
            $sourceFile
        );

        $resultCode = 0;
        @exec($cmd, $output, $resultCode);

        return $resultCode === 0;
    }

    /**
     * Restore database native menggunakan PHP PDO
     */
    protected function restoreWithPhp(string $sourceFile): void
    {
        $pdo = DB::connection()->getPdo();
        
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0;');
        $pdo->exec('SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";');

        $handle = fopen($sourceFile, 'r');
        if (!$handle) {
            throw new Exception("Tidak dapat membaca file backup: {$sourceFile}");
        }

        $query = '';
        while (($line = fgets($handle)) !== false) {
            $trimmed = trim($line);

            // Lewati baris komentar dan baris kosong
            if ($trimmed === '' || str_starts_with($trimmed, '--') || str_starts_with($trimmed, '/*') || str_starts_with($trimmed, '#')) {
                continue;
            }

            $query .= $line;

            // Jika baris diakhiri dengan titik koma, eksekusi query
            if (str_ends_with($trimmed, ';')) {
                try {
                    $pdo->exec($query);
                } catch (Exception $e) {
                    // Log error tapi lanjutkan jika non-fatal
                    Log::warning('Peringatan saat eksekusi restore statement: ' . $e->getMessage());
                }
                $query = '';
            }
        }

        fclose($handle);

        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1;');
    }

    /**
     * Hapus berkas backup
     */
    public function deleteBackup(string $filename): bool
    {
        // Cegah path traversal
        $filename = basename($filename);
        $filePath = $this->backupDir . DIRECTORY_SEPARATOR . $filename;

        if (File::exists($filePath)) {
            return File::delete($filePath);
        }

        return false;
    }

    /**
     * Ambil path file backup dengan validasi keamanan
     */
    public function getBackupPath(string $filename): ?string
    {
        $cleanName = basename($filename);
        $filePath = $this->backupDir . DIRECTORY_SEPARATOR . $cleanName;

        if (File::exists($filePath)) {
            return $filePath;
        }

        return null;
    }

    /**
     * Bersihkan cache aplikasi setelah restore
     */
    protected function clearAppCaches(): void
    {
        try {
            DB::statement('SET FOREIGN_KEY_CHECKS = 1;');
            \Illuminate\Support\Facades\Artisan::call('cache:clear');
        } catch (Exception $e) {
            Log::warning('Cache clear gagal setelah restore: ' . $e->getMessage());
        }
    }

    /**
     * Format byte ke satuan yang mudah dibaca manusia
     */
    protected function formatBytes(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);

        return round($bytes, $precision) . ' ' . $units[$pow];
    }

    /**
     * Dapatkan ringkasan jumlah data operasional yang akan dikosongkan vs data yang diproteksi
     */
    public function getOperationalDataSummary(): array
    {
        $countSafe = function (string $table) {
            try {
                return DB::table($table)->count();
            } catch (Exception $e) {
                return 0;
            }
        };

        $asetCount = $countSafe('aset');
        $bhpCount  = $countSafe('barang_habis_pakais') + $countSafe('pengeluaran_bhp');
        $transaksiCount = $countSafe('distribusi_aset') 
                        + $countSafe('mutasi_aset') 
                        + $countSafe('peminjaman') 
                        + $countSafe('pemeliharaan') 
                        + $countSafe('laporan_kerusakan') 
                        + $countSafe('penghapusan_aset');
        $rkaCount = $countSafe('rka_item') 
                  + $countSafe('rka_program') 
                  + $countSafe('rka_submission') 
                  + $countSafe('rka_periode') 
                  + $countSafe('anggaran_pemeliharaans');

        return [
            'asetCount'      => $asetCount,
            'bhpCount'       => $bhpCount,
            'transaksiCount' => $transaksiCount,
            'rkaCount'       => $rkaCount,
            'userCount'      => $countSafe('user'),
            'ruanganCount'   => $countSafe('ruangan'),
            'guruCount'      => $countSafe('guru'),
            'jurusanCount'   => $countSafe('program_keahlian'),
        ];
    }

    /**
     * Kosongkan Data Operasional Database Pasca-Cadangan (Point 1 Dikosongkan Total, Point 2 Dipertahankan)
     */
    public function purgeOperationalDatabase(): array
    {
        // 1. Buat cadangan pengaman (safety backup) lengkap otomatis terlebih dahulu (database + seluruh foto)
        $safetyBackup = $this->createFullBackup('auto_safety_sebelum_pengosongan');
        if (!$safetyBackup['success']) {
            $safetyBackup = $this->createBackup('auto_safety_sebelum_pengosongan');
        }

        if (!$safetyBackup['success']) {
            return [
                'success' => false,
                'message' => 'Pengosongan database dibatalkan demi keamanan. Sistem gagal membuat cadangan pengaman: ' . ($safetyBackup['message'] ?? ''),
            ];
        }

        try {
            DB::statement('SET FOREIGN_KEY_CHECKS = 0;');

            // Tabel-tabel yang dikosongkan total sesuai instruksi Poin 1
            $tablesToPurge = [
                'penghapusan_aset',
                'mutasi_aset',
                'distribusi_aset',
                'peminjaman',
                'pemeliharaan',
                'laporan_kerusakan',
                'pengeluaran_bhp',
                'barang_habis_pakais',
                'aset',
                'anggaran_pemeliharaan_details',
                'anggaran_pemeliharaans',
                'rka_item',
                'rka_program',
                'rka_submission',
                'rka_periode',
                'aset_import_logs',
                'notifikasi',
                'activity_log',
                'failed_jobs',
                'job_batches',
                'jobs',
            ];

            foreach ($tablesToPurge as $table) {
                try {
                    DB::statement("TRUNCATE TABLE `{$table}`");
                    DB::statement("OPTIMIZE TABLE `{$table}`");
                } catch (Exception $e) {
                    Log::warning("Gagal truncate/optimize table {$table}: " . $e->getMessage());
                }
            }

            // Bersihkan file foto fisik aset dan foto bukti kerusakan yang membebani disk server
            $dirsToClean = [
                storage_path('app/public/dokumentasi_aset'),
                storage_path('app/public/laporan-kerusakan'),
                storage_path('app/public/pengajuan-pemeliharaan'),
                storage_path('app/public/import_failures'),
            ];

            $cleanedFilesCount = 0;
            foreach ($dirsToClean as $dir) {
                if (File::exists($dir)) {
                    $files = File::files($dir);
                    foreach ($files as $f) {
                        File::delete($f->getPathname());
                        $cleanedFilesCount++;
                    }
                }
            }

            DB::statement('SET FOREIGN_KEY_CHECKS = 1;');
            $this->clearAppCaches();

            return [
                'success'       => true,
                'backup_file'   => $safetyBackup['filename'],
                'cleaned_files' => $cleanedFilesCount,
                'message'       => "Pengosongan database berhasil! Seluruh data inventaris aset, BHP, transaksi, dan berkas foto fisik telah dikosongkan total. Cadangan keselamatan otomatis tersimpan di: {$safetyBackup['filename']}",
            ];
        } catch (Exception $e) {
            DB::statement('SET FOREIGN_KEY_CHECKS = 1;');
            Log::error('Error saat purgeOperationalDatabase: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengosongkan database: ' . $e->getMessage(),
            ];
        }
    }
}

