<?php

namespace App\Observers;

use App\Models\Pemeliharaan;

class PemeliharaanObserver
{
    /**
     * Handle the Pemeliharaan "created" event.
     */
    public function created(Pemeliharaan $pemeliharaan): void
    {
        if ($pemeliharaan->laporan_kerusakan_id) {
            $pemeliharaan->aset->update([
                'status' => 'dalam_pemeliharaan',
            ]);
        }
    }

    /**
     * Handle the Pemeliharaan "updated" event.
     */
    public function updated(Pemeliharaan $pemeliharaan): void
    {
        if ($pemeliharaan->wasChanged('status') && $pemeliharaan->status === 'selesai') {
            $pemeliharaan->aset->update([
                'status' => 'tersedia',
                'kondisi' => $pemeliharaan->kondisi_setelah ?? $pemeliharaan->aset->kondisi,
            ]);
        }
    }

    /**
     * Handle the Pemeliharaan "deleted" event.
     */
    public function deleted(Pemeliharaan $pemeliharaan): void
    {
        //
    }

    /**
     * Handle the Pemeliharaan "restored" event.
     */
    public function restored(Pemeliharaan $pemeliharaan): void
    {
        //
    }

    /**
     * Handle the Pemeliharaan "force deleted" event.
     */
    public function forceDeleted(Pemeliharaan $pemeliharaan): void
    {
        //
    }
}