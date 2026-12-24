<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('rka_item', function (Blueprint $table) {
            if (!Schema::hasColumn('rka_item', 'wajib_analisis')) {
                $table->boolean('wajib_analisis')->default(false)->after('satuan_usulan');
            }
        });

        // Backfill: item 'disetujui_dengan_catatan' tanpa perubahan volume/satuan otomatis wajib analisis
        DB::table('rka_item')
            ->where('keputusan', 'disetujui_dengan_catatan')
            ->whereNull('volume_usulan')
            ->whereNull('satuan_usulan')
            ->update(['wajib_analisis' => true]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rka_item', function (Blueprint $table) {
            if (Schema::hasColumn('rka_item', 'wajib_analisis')) {
                $table->dropColumn('wajib_analisis');
            }
        });
    }
};
