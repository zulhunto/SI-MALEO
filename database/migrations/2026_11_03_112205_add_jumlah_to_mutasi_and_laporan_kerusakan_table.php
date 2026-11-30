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
        Schema::table('mutasi_aset', function (Blueprint $table) {
            if (!Schema::hasColumn('mutasi_aset', 'jumlah')) {
                $table->integer('jumlah')->default(1)->after('aset_id');
            }
        });

        Schema::table('laporan_kerusakan', function (Blueprint $table) {
            if (!Schema::hasColumn('laporan_kerusakan', 'jumlah_rusak')) {
                $table->integer('jumlah_rusak')->default(1)->after('aset_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mutasi_aset', function (Blueprint $table) {
            if (Schema::hasColumn('mutasi_aset', 'jumlah')) {
                $table->dropColumn('jumlah');
            }
        });

        Schema::table('laporan_kerusakan', function (Blueprint $table) {
            if (Schema::hasColumn('laporan_kerusakan', 'jumlah_rusak')) {
                $table->dropColumn('jumlah_rusak');
            }
        });
    }
};
