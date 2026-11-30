<?php

namespace Database\Seeders;

use App\Models\TipeOperator;
use App\Models\User;
use Illuminate\Database\Seeder;

class TipeOperatorSeeder extends Seeder
{
    public function run(): void
    {
        $allPerms = [
            'dashboard',
            'inventaris_modal',
            'inventaris_habis_pakai',
            'mutasi_aset',
            'ruangan',
            'distribusi_aset',
            'pemeliharaan',
            'kertas_kerja_rka',
            'anggaran_pemeliharaan',
            'peminjaman',
            'laporan_kerusakan',
            'laporan',
            'log_aktivitas',
        ];

        $tipe1 = TipeOperator::firstOrCreate(
            ['nama_tipe' => 'Operator Sarpras Lengkap'],
            [
                'deskripsi'   => 'Memiliki akses menyeluruh ke seluruh menu pengelolaan aset, penganggaran, peminjaman, dan pelaporan sarpras.',
                'permissions' => $allPerms,
            ]
        );

        TipeOperator::firstOrCreate(
            ['nama_tipe' => 'Operator Inventaris & Aset'],
            [
                'deskripsi'   => 'Fokus pada pencatatan, mutasi, ruangan, distribusi, pemeliharaan fisik, dan buku laporan aset.',
                'permissions' => ['dashboard', 'inventaris_modal', 'inventaris_habis_pakai', 'mutasi_aset', 'ruangan', 'distribusi_aset', 'pemeliharaan', 'laporan'],
            ]
        );

        TipeOperator::firstOrCreate(
            ['nama_tipe' => 'Operator Perencanaan & RKA'],
            [
                'deskripsi'   => 'Fokus pada pengelolaan kertas kerja RKA dan rancangan anggaran pemeliharaan.',
                'permissions' => ['dashboard', 'kertas_kerja_rka', 'anggaran_pemeliharaan', 'laporan'],
            ]
        );

        TipeOperator::firstOrCreate(
            ['nama_tipe' => 'Operator Layanan & Peminjaman'],
            [
                'deskripsi'   => 'Fokus pada pelayanan peminjaman sarana prasarana dan pemantauan laporan kerusakan.',
                'permissions' => ['dashboard', 'peminjaman', 'laporan_kerusakan'],
            ]
        );

        // Pasangkan operator yang belum memiliki tipe ke tipe sarpras lengkap
        User::where('role', 'operator')->whereNull('tipe_operator_id')->update(['tipe_operator_id' => $tipe1->id]);
    }
}
