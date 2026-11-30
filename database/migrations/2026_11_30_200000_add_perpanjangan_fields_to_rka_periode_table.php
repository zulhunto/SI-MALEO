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
        Schema::table('rka_periode', function (Blueprint $table) {
            $table->timestamp('ditutup_otomatis_at')->nullable()->after('status');
            $table->date('tanggal_selesai_awal')->nullable()->after('tanggal_selesai');
            $table->unsignedInteger('jumlah_perpanjangan')->default(0)->after('tanggal_selesai_awal');
            $table->text('alasan_perpanjangan')->nullable()->after('jumlah_perpanjangan');
            $table->timestamp('diperpanjang_terakhir_at')->nullable()->after('alasan_perpanjangan');
            $table->foreignId('diperpanjang_oleh')->nullable()->after('diperpanjang_terakhir_at')
                ->constrained('user')->nullOnDelete();
            $table->json('riwayat_perpanjangan')->nullable()->after('diperpanjang_oleh');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rka_periode', function (Blueprint $table) {
            $table->dropForeign(['diperpanjang_oleh']);
            $table->dropColumn([
                'ditutup_otomatis_at',
                'tanggal_selesai_awal',
                'jumlah_perpanjangan',
                'alasan_perpanjangan',
                'diperpanjang_terakhir_at',
                'diperpanjang_oleh',
                'riwayat_perpanjangan',
            ]);
        });
    }
};
