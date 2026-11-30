<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Pemeliharaan;
use App\Models\Aset;
use App\Models\User;

class PemeliharaanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first() ?? User::first();
        $asets = Aset::take(4)->get();

        if ($asets->isEmpty()) {
            return;
        }

        $sampleData = [
            [
                'kode_pemeliharaan'   => 'PML-001',
                'aset_id'             => $asets[0]->id,
                'jenis_pemeliharaan'  => 'korektif',
                'petugas_id'          => $admin?->id,
                'deskripsi_pekerjaan' => 'Perbaikan keyboard laptop dan penggantian pasta termal prosesor.',
                'biaya'               => 350000,
                'sumber_dana'         => 'BOS',
                'catatan_anggaran'    => 'Biaya servis sparepart keyboard dan thermal paste.',
                'tanggal_mulai'       => now()->subDays(5)->toDateString(),
                'status'              => 'berlangsung',
            ],
            [
                'kode_pemeliharaan'   => 'PML-002',
                'aset_id'             => $asets[1]?->id ?? $asets[0]->id,
                'jenis_pemeliharaan'  => 'preventif',
                'petugas_id'          => $admin?->id,
                'deskripsi_pekerjaan' => 'Pembersihan filter udara proyektor dan penggantian lampu proyektor cadangan.',
                'biaya'               => 750000,
                'sumber_dana'         => 'BOS',
                'catatan_anggaran'    => 'Lampu proyektor original dan cleaning kit.',
                'tanggal_mulai'       => now()->subDays(2)->toDateString(),
                'status'              => 'dijadwalkan',
            ],
            [
                'kode_pemeliharaan'   => 'PML-003',
                'aset_id'             => $asets[3]?->id ?? $asets[0]->id,
                'jenis_pemeliharaan'  => 'preventif',
                'petugas_id'          => $admin?->id,
                'deskripsi_pekerjaan' => 'Servis rutin cuci AC ruangan Lab dan penambahan freon R32.',
                'biaya'               => 200000,
                'sumber_dana'         => 'APBD',
                'catatan_anggaran'    => 'Isi freon dan pembersihan indoor/outdoor.',
                'tanggal_mulai'       => now()->toDateString(),
                'status'              => 'dijadwalkan',
            ],
        ];

        foreach ($sampleData as $data) {
            Pemeliharaan::firstOrCreate(
                ['kode_pemeliharaan' => $data['kode_pemeliharaan']],
                $data
            );
        }
    }
}
