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
        // 1. Ubah tingkat_kerusakan agar bisa NULL (karena user tidak menentukan saat lapor)
        DB::statement("ALTER TABLE laporan_kerusakan MODIFY COLUMN tingkat_kerusakan ENUM('ringan', 'sedang', 'berat') NULL DEFAULT NULL");

        // 2. Perluas status penanganan laporan kerusakan
        DB::statement("ALTER TABLE laporan_kerusakan MODIFY COLUMN status ENUM('dilaporkan', 'diverifikasi', 'dalam_perbaikan', 'selesai', 'tidak_dapat_diperbaiki') DEFAULT 'dilaporkan'");

        // 3. Tambahkan kolom penanganan jika belum ada
        Schema::table('laporan_kerusakan', function (Blueprint $table) {
            if (!Schema::hasColumn('laporan_kerusakan', 'ditangani_oleh')) {
                $table->foreignId('ditangani_oleh')->nullable()->after('status')->constrained('user')->nullOnDelete();
            }
            if (!Schema::hasColumn('laporan_kerusakan', 'catatan_penanganan')) {
                $table->text('catatan_penanganan')->nullable()->after('ditangani_oleh');
            }
            if (!Schema::hasColumn('laporan_kerusakan', 'tanggal_selesai')) {
                $table->date('tanggal_selesai')->nullable()->after('catatan_penanganan');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('laporan_kerusakan', function (Blueprint $table) {
            if (Schema::hasColumn('laporan_kerusakan', 'ditangani_oleh')) {
                $table->dropForeign(['ditangani_oleh']);
                $table->dropColumn(['ditangani_oleh']);
            }
            if (Schema::hasColumn('laporan_kerusakan', 'catatan_penanganan')) {
                $table->dropColumn('catatan_penanganan');
            }
            if (Schema::hasColumn('laporan_kerusakan', 'tanggal_selesai')) {
                $table->dropColumn('tanggal_selesai');
            }
        });

        DB::statement("ALTER TABLE laporan_kerusakan MODIFY COLUMN status ENUM('dilaporkan', 'selesai') DEFAULT 'dilaporkan'");
    }
};
