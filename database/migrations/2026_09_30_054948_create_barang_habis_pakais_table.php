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
        Schema::create('barang_habis_pakais', function (Blueprint $table) {
            $table->id();
            $table->string('kode_barang')->nullable();
            $table->string('nama_barang');
            $table->string('kategori')->nullable(); // e.g., ATK, Kebersihan
            $table->string('satuan')->nullable(); // e.g., Pcs, Rim, Box
            $table->integer('jumlah')->default(0); // Current stock
            $table->decimal('harga_satuan', 15, 2)->nullable();
            $table->date('tanggal_masuk')->nullable();
            $table->string('vendor')->nullable();
            $table->date('tanggal_kadaluarsa')->nullable();
            $table->integer('batas_stok_minimum')->default(0);
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('barang_habis_pakais');
    }
};
