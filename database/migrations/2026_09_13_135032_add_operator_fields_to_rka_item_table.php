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
            $table->decimal('anggaran_barang_jasa', 15, 2)->default(0);
            $table->decimal('anggaran_modal', 15, 2)->default(0);
            $table->decimal('anggaran_jumlah', 15, 2)->default(0);
            $table->string('kode_rekening')->nullable();
            $table->string('kode_program')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rka_item', function (Blueprint $table) {
            $table->dropColumn([
                'anggaran_barang_jasa',
                'anggaran_modal',
                'anggaran_jumlah',
                'kode_rekening',
                'kode_program'
            ]);
        });
    }
};
