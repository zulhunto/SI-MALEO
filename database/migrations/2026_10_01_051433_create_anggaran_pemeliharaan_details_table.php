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
        Schema::create('anggaran_pemeliharaan_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anggaran_pemeliharaan_id')->constrained()->cascadeOnDelete();
            $table->string('detail_kegiatan');
            $table->decimal('anggaran', 15, 2)->default(0);
            $table->decimal('anggaran_terpakai', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('anggaran_pemeliharaan_details');
    }
};
