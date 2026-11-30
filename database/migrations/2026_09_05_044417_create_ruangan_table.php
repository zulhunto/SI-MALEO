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
        Schema::create('ruangan', function (Blueprint $table) {
            $table->id();
            $table->string('kode_ruangan')->unique();
            $table->string('nama_ruangan');
            $table->foreignId('program_keahlian_id')->nullable()->constrained('program_keahlian')->nullOnDelete();
            $table->integer('kapasitas')->nullable();
            $table->string('lantai')->nullable();
            $table->string('foto')->nullable();
            $table->json('fasilitas')->nullable();
            $table->enum('status', ['tersedia', 'digunakan', 'perbaikan'])->default('tersedia');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ruangan');
    }
};