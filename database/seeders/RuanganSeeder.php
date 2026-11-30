<?php

namespace Database\Seeders;

use App\Models\ProgramKeahlian;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Database\Seeder;

class RuanganSeeder extends Seeder
{
    public function run(): void
    {
        $programKeahlianTkj = ProgramKeahlian::where('kode_program_keahlian', 'TKJ')->first();
        $programKeahlianRpl = ProgramKeahlian::where('kode_program_keahlian', 'RPL')->first();

        $ruangans = [
            [
                'kode_ruangan'        => 'RNG-LAB-001',
                'nama_ruangan'        => 'Lab Komputer TKJ 1',
                'program_keahlian_id' => $programKeahlianTkj->id,
                'kapasitas'           => 36,
                'lantai'              => 'Lantai 1',
            ],
            [
                'kode_ruangan'        => 'RNG-LAB-002',
                'nama_ruangan'        => 'Lab Komputer TKJ 2',
                'program_keahlian_id' => $programKeahlianTkj->id,
                'kapasitas'           => 36,
                'lantai'              => 'Lantai 1',
            ],
            [
                'kode_ruangan'        => 'RNG-KEL-001',
                'nama_ruangan'        => 'Ruang Teori 01',
                'program_keahlian_id' => $programKeahlianTkj->id,
                'kapasitas'           => 40,
                'lantai'              => 'Lantai 2',
            ],
            [
                'kode_ruangan'        => 'RNG-UMM-001',
                'nama_ruangan'        => 'Ruang Guru Utama',
                'program_keahlian_id' => $programKeahlianTkj->id,
                'kapasitas'           => 50,
                'lantai'              => 'Lantai 1',
            ],
            [
                'kode_ruangan'        => 'RNG-UMM-002',
                'nama_ruangan'        => 'Ruang Server Sentral',
                'program_keahlian_id' => $programKeahlianTkj->id,
                'kapasitas'           => 5,
                'lantai'              => 'Lantai 2',
            ],
        ];

        foreach ($ruangans as $ruangan) {
            Ruangan::create($ruangan);
        }
    }
}
