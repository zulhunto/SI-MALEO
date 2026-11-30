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
        Schema::create('pemeliharaan', function (Blueprint $table) {
            $table->id();
            $table->string('kode_pemeliharaan')->unique();
            $table->foreignId('aset_id')->constrained('aset')->restrictOnDelete();
            $table->foreignId('laporan_kerusakan_id')->nullable()->constrained('laporan_kerusakan')->nullOnDelete();
            $table->enum('jenis_pemeliharaan', ['preventif', 'korektif']);
            $table->foreignId('petugas_id')->nullable()->constrained('user')->nullOnDelete();
            $table->text('deskripsi_pekerjaan');
            $table->decimal('biaya', 15, 2)->nullable();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable();
            $table->enum('status', ['dijadwalkan', 'berlangsung', 'selesai', 'dibatalkan'])->default('dijadwalkan');
            $table->text('hasil_pemeliharaan')->nullable();
            $table->enum('kondisi_setelah', ['baik', 'rusak_ringan', 'rusak_berat'])->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pemeliharaan');
    }
};