<?php

namespace App\Jobs;

use App\Exports\AsetFailedImportExport;
use App\Imports\AsetImport;
use App\Models\AsetImportLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class ProcessAsetImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 1800; // 30 minutes for large datasets
    public int $tries = 3;

    protected int $importLogId;
    protected string $storedFilePath;
    protected ?int $userId;
    protected ?int $programKeahlianId;
    protected array $columnMapping;
    protected array $defaultValues;
    protected int $headerRowIndex;

    public function __construct(
        int $importLogId, 
        string $storedFilePath, 
        ?int $userId = null, 
        ?int $programKeahlianId = null,
        array $columnMapping = [],
        array $defaultValues = [],
        int $headerRowIndex = 1
    ) {
        $this->importLogId = $importLogId;
        $this->storedFilePath = $storedFilePath;
        $this->userId = $userId;
        $this->programKeahlianId = $programKeahlianId;
        $this->columnMapping = $columnMapping;
        $this->defaultValues = $defaultValues;
        $this->headerRowIndex = $headerRowIndex;
    }

    public function handle(): void
    {
        $log = AsetImportLog::find($this->importLogId);
        if (!$log) {
            return;
        }

        $log->update(['status' => 'processing']);

        try {
            $fullPath = Storage::disk('local')->path($this->storedFilePath);

            $import = new AsetImport(
                $this->importLogId, 
                $this->userId, 
                $this->programKeahlianId,
                $this->columnMapping,
                $this->defaultValues,
                $this->headerRowIndex
            );

            // Jalankan import
            Excel::import($import, $fullPath);

            // Pastikan counter terakhir di-flush ke database
            $import->flushCounters();

            // Refresh log data setelah import selesai
            $log->refresh();

            // Jika ada baris yang gagal, generate file log kegagalan untuk diunduh operator
            $allFailures = $import->getAllFailures();
            if (count($allFailures) > 0) {
                $failureFileName = 'import_failures/log_gagal_' . $this->importLogId . '_' . time() . '.xlsx';
                
                // Pastikan direktori ada
                Storage::disk('public')->makeDirectory('import_failures');

                Excel::store(
                    new AsetFailedImportExport($allFailures),
                    $failureFileName,
                    'public'
                );

                $log->failed_file_path = $failureFileName;
            }

            $log->status = 'completed';
            $log->save();

            // Hapus file temporary upload
            if (Storage::disk('local')->exists($this->storedFilePath)) {
                Storage::disk('local')->delete($this->storedFilePath);
            }

        } catch (Throwable $e) {
            $log->status = 'failed';
            $currentErrors = is_array($log->errors_json) ? $log->errors_json : [];
            $currentErrors[] = [
                'baris' => '-',
                'nama_barang' => '-',
                'alasan' => 'Gagal memproses file import: ' . $e->getMessage()
            ];
            $log->errors_json = $currentErrors;
            $log->save();
        }
    }
}
