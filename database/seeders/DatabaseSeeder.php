<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            ProgramKeahlianSeeder::class,
            UserSeeder::class,
            RkaSeeder::class,
            RuanganSeeder::class,
            AsetSeeder::class,
        ]);
    }
}
