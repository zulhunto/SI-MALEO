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
        Schema::create('laporan_kerusakan', function (Blueprint $table) {
            $table->id();
            $table->string('kode_laporan')->unique();
            $table->foreignId('pelapor_id')->nullable()->constrained('user')->nullOnDelete();
            $table->foreignId('aset_id')->constrained('aset')->restrictOnDelete();
            $table->text('deskripsi_kerusakan');
            $table->enum('tingkat_kerusakan', ['ringan', 'sedang', 'berat']);
            $table->string('foto_kerusakan')->nullable();
            $table->enum('status', ['dilaporkan', 'diverifikasi', 'dalam_perbaikan', 'selesai', 'tidak_dapat_diperbaiki'])->default('dilaporkan');
            $table->foreignId('ditangani_oleh')->nullable()->constrained('user')->nullOnDelete();
            $table->text('catatan_penanganan')->nullable();
            $table->date('tanggal_laporan');
            $table->date('tanggal_selesai')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('laporan_kerusakan');
    }
};