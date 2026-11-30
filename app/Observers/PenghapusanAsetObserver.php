<?php

namespace App\Observers;

use App\Models\PenghapusanAset;

class PenghapusanAsetObserver
{
    /**
     * Handle the PenghapusanAset "created" event.
     */
    public function created(PenghapusanAset $penghapusanAset): void
    {
        //
    }

    /**
     * Handle the PenghapusanAset "updated" event.
     */
    public function updated(PenghapusanAset $penghapusanAset): void
    {
        if ($penghapusanAset->wasChanged('status') && $penghapusanAset->status === 'selesai') {
            $penghapusanAset->aset->update([
                'status' => 'dihapus',
            ]);
        }
    }

    /**
     * Handle the PenghapusanAset "deleted" event.
     */
    public function deleted(PenghapusanAset $penghapusanAset): void
    {
        //
    }

    /**
     * Handle the PenghapusanAset "restored" event.
     */
    public function restored(PenghapusanAset $penghapusanAset): void
    {
        //
    }

    /**
     * Handle the PenghapusanAset "force deleted" event.
     */
    public function forceDeleted(PenghapusanAset $penghapusanAset): void
    {
        //
    }
}