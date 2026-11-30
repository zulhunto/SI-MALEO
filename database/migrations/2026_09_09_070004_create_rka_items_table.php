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
        Schema::create('rka_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rka_program_id')->constrained('rka_program')->cascadeOnDelete();
            $table->text('kebutuhan');
            $table->text('spesifikasi')->nullable();
            $table->integer('volume');
            $table->string('satuan');
            $table->text('link_referensi')->nullable();
            $table->text('keterangan')->nullable();
            
            // Validasi oleh Waka
            $table->string('keputusan')->nullable(); // 'disetujui' / 'ditolak'
            $table->text('catatan_penolakan')->nullable();
            $table->string('status_tindak_lanjut')->nullable(); // 'Diprioritaskan' / 'Pertimbangan Tahun Berikutnya'
            $table->decimal('harga_satuan', 15, 2)->nullable();
            $table->decimal('total_harga', 15, 2)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rka_item');
    }
};
