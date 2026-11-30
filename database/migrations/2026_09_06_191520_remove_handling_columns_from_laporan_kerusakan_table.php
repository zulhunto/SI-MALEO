<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Because dropping enum and foreign keys can be tricky in SQLite (or MySQL depending on versions), 
        // we first drop the foreign keys, then the columns.
        Schema::table('laporan_kerusakan', function (Blueprint $table) {
            $table->dropForeign(['ditangani_oleh']);
            $table->dropColumn(['ditangani_oleh', 'catatan_penanganan', 'tanggal_selesai']);
        });

        // Modifying ENUM by creating a temporary column is safer or we can just redefine using statement if it's MySQL.
        // Assuming MySQL/MariaDB:
        DB::statement("ALTER TABLE laporan_kerusakan MODIFY COLUMN status ENUM('dilaporkan', 'selesai') DEFAULT 'dilaporkan'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('laporan_kerusakan', function (Blueprint $table) {
            $table->foreignId('ditangani_oleh')->nullable()->constrained('user')->nullOnDelete();
            $table->text('catatan_penanganan')->nullable();
            $table->date('tanggal_selesai')->nullable();
        });

        DB::statement("ALTER TABLE laporan_kerusakan MODIFY COLUMN status ENUM('dilaporkan', 'diverifikasi', 'dalam_perbaikan', 'selesai', 'tidak_dapat_diperbaiki') DEFAULT 'dilaporkan'");
    }
};
