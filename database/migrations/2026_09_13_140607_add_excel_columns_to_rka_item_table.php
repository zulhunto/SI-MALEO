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
        Schema::table('rka_item', function (Blueprint $table) {
            $table->string('kode_prog')->nullable();
            $table->string('kode_sub_prog')->nullable();
            $table->string('kode_kegiatan')->nullable();
            $table->string('lokasi_kegiatan')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rka_item', function (Blueprint $table) {
            $table->dropColumn([
                'kode_prog',
                'kode_sub_prog',
                'kode_kegiatan',
                'lokasi_kegiatan'
            ]);
        });
    }
};
