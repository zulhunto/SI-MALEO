<?php

namespace Database\Seeders;

use App\Models\ProgramKeahlian;
use Illuminate\Database\Seeder;

class ProgramKeahlianSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $programKeahlians = [
            [
                'kode_program_keahlian'   => 'TKJ',
                'nama_program_keahlian'   => 'Teknik Komputer dan Jaringan',
                'kepala_program_keahlian' => 'Bpk. Ahmad TKJ',
                'deskripsi'               => 'Program Keahlian TKJ SMK Maleo',
            ],
            [
                'kode_program_keahlian'   => 'RPL',
                'nama_program_keahlian'   => 'Rekayasa Perangkat Lunak',
                'kepala_program_keahlian' => 'Ibu Sita RPL',
                'deskripsi'               => 'Program Keahlian RPL SMK Maleo',
            ],
            [
                'kode_program_keahlian'   => 'AKL',
                'nama_program_keahlian'   => 'Akuntansi dan Keuangan Lembaga',
                'kepala_program_keahlian' => 'Ibu Dina AKL',
                'deskripsi'               => 'Program Keahlian Akuntansi SMK Maleo',
            ],
        ];

        foreach ($programKeahlians as $programKeahlian) {
            ProgramKeahlian::updateOrCreate(
                ['kode_program_keahlian' => $programKeahlian['kode_program_keahlian']],
                $programKeahlian
            );
        }
    }
}
