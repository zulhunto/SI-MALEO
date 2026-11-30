<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Jadwal otomatis sinkronisasi booking yang sudah tiba waktunya menjadi peminjaman aktif
Schedule::command('peminjaman:sinkron-booking')->everyMinute();
