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
        Schema::table('peminjaman', function (Blueprint $table) {
            $table->enum('kategori_peminjam', ['internal', 'eksternal'])->default('internal')->after('user_id');
            $table->string('nama_peminjam')->nullable()->after('kategori_peminjam');
            $table->string('instansi_nama')->nullable()->after('nama_peminjam');
            $table->text('instansi_alamat')->nullable()->after('instansi_nama');
            $table->string('instansi_penanggung_jawab')->nullable()->after('instansi_alamat');
            $table->string('dokumen_pendukung')->nullable()->after('instansi_penanggung_jawab');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('peminjaman', function (Blueprint $table) {
            $table->dropColumn([
                'kategori_peminjam', 
                'nama_peminjam', 
                'instansi_nama', 
                'instansi_alamat', 
                'instansi_penanggung_jawab', 
                'dokumen_pendukung'
            ]);
        });
    }
};
