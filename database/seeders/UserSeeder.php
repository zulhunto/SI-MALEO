<?php

namespace Database\Seeders;

use App\Models\ProgramKeahlian;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Ambil salah satu program keahlian untuk testing relasi Kaprog & PJ
        $programKeahlianTkj = ProgramKeahlian::where('kode_program_keahlian', 'TKJ')->first();

        $users = [
            [
                'name' => 'Super Administrator',
                'email' => 'admin@maleo.local',
                'role' => 'admin',
            ],
            [
                'name' => 'Wakil Kepala Sekolah',
                'email' => 'waka@maleo.local',
                'role' => 'waka',
            ],
            [
                'name' => 'Kepala Sekolah',
                'email' => 'kepsek@maleo.local',
                'role' => 'kepsek',
            ],
            [
                'name' => 'Kepala Program Keahlian TKJ',
                'email' => 'kaprog@maleo.local',
                'role' => 'kaprog',
                'program_keahlian_id' => $programKeahlianTkj?->id,
            ],
            [
                'name' => 'Koordinator Mapel Matematika',
                'email' => 'koordinator.mapel@maleo.local',
                'role' => 'koordinator_mapel',
                'mapel' => 'Matematika',
            ],
            [
                'name' => 'Operator Distribusi',
                'email' => 'operator@maleo.local',
                'role' => 'operator',
            ],
            [
                'name' => 'Guru SMK',
                'email' => 'guru@maleo.local',
                'role' => 'guru',
                'program_keahlian_id' => $programKeahlianTkj?->id,
            ],
        ];

        // Buat semua user dengan password default "password"
        foreach ($users as $userData) {
            User::updateOrCreate(
                ['email' => $userData['email']],
                array_merge($userData, [
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                    'is_active' => true,
                ])
            );
        }
    }
}
