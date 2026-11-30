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
        Schema::table('rka_program', function (Blueprint $table) {
            if (!Schema::hasColumn('rka_program', 'estimasi_waktu')) {
                $table->json('estimasi_waktu')->nullable()->after('urutan');
            }
        });

        Schema::table('rka_item', function (Blueprint $table) {
            if (!Schema::hasColumn('rka_item', 'analisis_penggunaan')) {
                $table->text('analisis_penggunaan')->nullable()->after('spesifikasi');
            }
            if (!Schema::hasColumn('rka_item', 'catatan')) {
                $table->text('catatan')->nullable()->after('catatan_penolakan');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rka_program', function (Blueprint $table) {
            if (Schema::hasColumn('rka_program', 'estimasi_waktu')) {
                $table->dropColumn('estimasi_waktu');
            }
        });

        Schema::table('rka_item', function (Blueprint $table) {
            if (Schema::hasColumn('rka_item', 'catatan')) {
                $table->dropColumn('catatan');
            }
            if (Schema::hasColumn('rka_item', 'analisis_penggunaan')) {
                $table->dropColumn('analisis_penggunaan');
            }
        });
    }
};
