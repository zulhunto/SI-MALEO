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
        Schema::create('penghapusan_aset', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aset_id')->constrained('aset')->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained('user')->onDelete('set null'); // yang mengajukan
            $table->text('alasan');
            $table->string('status', 50)->default('menunggu'); // menunggu, disetujui, ditolak
            $table->foreignId('waka_id')->nullable()->constrained('user')->onDelete('set null'); // waka yang memproses
            $table->text('keterangan_waka')->nullable();
            $table->date('tanggal_pengajuan');
            $table->date('tanggal_persetujuan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('penghapusan_aset');
    }
};
