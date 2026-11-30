<?php

namespace App\Console\Commands;

use App\Http\Controllers\PeminjamanController;
use Illuminate\Console\Command;

class SinkronBookingCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'peminjaman:sinkron-booking';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Otomatisasi pengaktifan jadwal booking aset/ruangan yang telah tiba waktunya ke peminjaman aktif';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Memulai sinkronisasi jadwal booking peminjaman...');
        $count = PeminjamanController::sinkronkanJadwalBookingOtomatis();
        $this->info("Sinkronisasi selesai. Sebanyak {$count} jadwal booking telah otomatis dialihkan ke status peminjaman aktif.");

        return Command::SUCCESS;
    }
}

