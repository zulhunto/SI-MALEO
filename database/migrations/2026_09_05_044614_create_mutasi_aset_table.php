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
        Schema::create('mutasi_aset', function (Blueprint $table) {
            $table->id();
            $table->string('kode_mutasi')->unique();
            $table->foreignId('aset_id')->constrained('aset')->restrictOnDelete();
            $table->foreignId('dari_ruangan_id')->nullable()->constrained('ruangan')->nullOnDelete();
            $table->foreignId('ke_ruangan_id')->nullable()->constrained('ruangan')->nullOnDelete();
            $table->foreignId('dari_program_keahlian_id')->nullable()->constrained('program_keahlian')->nullOnDelete();
            $table->foreignId('ke_program_keahlian_id')->nullable()->constrained('program_keahlian')->nullOnDelete();
            $table->foreignId('diajukan_oleh')->nullable()->constrained('user')->nullOnDelete();
            $table->foreignId('disetujui_oleh')->nullable()->constrained('user')->nullOnDelete();
            $table->text('alasan');
            $table->enum('status', ['menunggu', 'disetujui', 'ditolak', 'selesai'])->default('menunggu');
            $table->date('tanggal_mutasi')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mutasi_aset');
    }
};