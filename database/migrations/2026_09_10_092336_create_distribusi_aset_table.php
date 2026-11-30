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
        Schema::create('distribusi_aset', function (Blueprint $table) {
            $table->id();
            $table->string('kode_distribusi')->unique();
            $table->foreignId('aset_id')->constrained('aset')->onDelete('cascade');
            $table->foreignId('ke_ruangan_id')->constrained('ruangan')->onDelete('cascade');
            $table->integer('jumlah')->default(1);
            $table->date('tanggal_distribusi')->nullable();
            $table->text('keterangan')->nullable();
            $table->foreignId('dicatat_oleh')->nullable()->constrained('user')->onDelete('set null');
            $table->string('nama_pihak_kedua')->nullable();
            $table->string('jabatan_pihak_kedua')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('distribusi_aset');
    }
};
