<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Pindahkan seluruh TipeUser dengan role_utama 'waka' (Waka bidang lainnya)
     * menjadi role_utama 'guru', karena role utama 'waka' hanya untuk Waka Sarpras paten.
     */
    public function up(): void
    {
        DB::table('tipe_users')
            ->where('role_utama', 'waka')
            ->update(['role_utama' => 'guru']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('tipe_users')
            ->where('role_utama', 'guru')
            ->where(function ($query) {
                $query->where('nama_tipe', 'like', '%waka%')
                      ->orWhere('nama_tipe', 'like', '%wakil%');
            })
            ->update(['role_utama' => 'waka']);
    }
};
