<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('peminjaman', function (Blueprint $table) {
            if (!Schema::hasColumn('peminjaman', 'jam_mulai')) {
                $table->string('jam_mulai', 10)->nullable()->after('tanggal_pinjam');
            }
            if (!Schema::hasColumn('peminjaman', 'jam_selesai')) {
                $table->string('jam_selesai', 10)->nullable()->after('tanggal_kembali_rencana');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('peminjaman', function (Blueprint $table) {
            if (Schema::hasColumn('peminjaman', 'jam_mulai')) {
                $table->dropColumn('jam_mulai');
            }
            if (Schema::hasColumn('peminjaman', 'jam_selesai')) {
                $table->dropColumn('jam_selesai');
            }
        });
    }
};

