<?php

namespace Database\Seeders;

use App\Models\RkaPeriode;
use App\Models\User;
use Illuminate\Database\Seeder;

class RkaSeeder extends Seeder
{
    public function run(): void
    {
        $waka = User::where('role', 'waka')->first();

        // 1. Periode RKA Aktif TA 2027 (Dibuka oleh Waka Sarpras)
        RkaPeriode::updateOrCreate(
            ['tahun_anggaran' => 2027],
            [
                'nama_periode'    => 'Pengajuan RKA TA 2027',
                'tanggal_mulai'   => now()->subDays(5)->toDateString(),
                'tanggal_selesai' => now()->addDays(30)->toDateString(),
                'status'          => 'buka',
                'keterangan'      => 'Periode usulan Rencana Kegiatan dan Anggaran (RKA) untuk Tahun Anggaran 2027 resmi dibuka.',
                'created_by'      => $waka?->id,
            ]
        );

        // Tidak ada data dummy pengajuan/program/item yang di-seed di sini.
        // Data diinput secara mandiri dan riil oleh pengusul (Kaprog / Koordinator Mapel).
    }
}
