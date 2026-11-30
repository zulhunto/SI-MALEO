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
        Schema::create('rka_submission', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_id')->constrained('rka_periode')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('user')->cascadeOnDelete();
            $table->foreignId('program_keahlian_id')->nullable()->constrained('program_keahlian')->nullOnDelete();
            $table->string('nama_mapel')->nullable();
            $table->integer('tahun_anggaran');
            $table->enum('status', ['draft', 'diajukan', 'diperiksa', 'selesai'])->default('draft');
            $table->text('catatan_waka')->nullable();
            $table->timestamp('tanggal_pengajuan')->nullable();
            $table->timestamp('tanggal_selesai')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rka_submission');
    }
};
