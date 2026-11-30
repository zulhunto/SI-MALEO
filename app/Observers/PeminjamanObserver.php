<?php

namespace App\Observers;

use App\Models\Peminjaman;

class PeminjamanObserver
{
    /**
     * Handle the Peminjaman "created" event.
     */
    public function created(Peminjaman $peminjaman): void
    {
        //
    }

    /**
     * Handle the Peminjaman "updated" event.
     */
    public function updated(Peminjaman $peminjaman): void
    {
        if ($peminjaman->tipe !== 'aset' || ! $peminjaman->wasChanged('status')) {
            return;
        }

        if ($peminjaman->status === 'disetujui') {
            $peminjaman->aset->update(['status' => 'dipinjam']);
        }

        if ($peminjaman->status === 'dikembalikan') {
            $peminjaman->aset->update(['status' => 'tersedia']);
        }
    }

    /**
     * Handle the Peminjaman "deleted" event.
     */
    public function deleted(Peminjaman $peminjaman): void
    {
        //
    }

    /**
     * Handle the Peminjaman "restored" event.
     */
    public function restored(Peminjaman $peminjaman): void
    {
        //
    }

    /**
     * Handle the Peminjaman "force deleted" event.
     */
    public function forceDeleted(Peminjaman $peminjaman): void
    {
        //
    }
}