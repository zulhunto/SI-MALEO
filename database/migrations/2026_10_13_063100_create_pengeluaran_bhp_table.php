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
        Schema::create('pengeluaran_bhp', function (Blueprint $table) {
            $table->id();
            $table->integer('no_urut');
            $table->date('tanggal_keluar');
            $table->foreignId('aset_id')->constrained('aset')->cascadeOnDelete();
            $table->integer('jumlah');
            $table->string('satuan')->nullable();
            $table->string('penerima');
            $table->text('keterangan')->nullable();
            $table->foreignId('dicatat_oleh')->constrained('user')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengeluaran_bhp');
    }
};
