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
        Schema::table('pemeliharaan', function (Blueprint $table) {
            $table->unsignedBigInteger('aset_id')->nullable()->change();
            $table->foreignId('ruangan_id')->nullable()->constrained('ruangan')->nullOnDelete()->after('aset_id');
            
            // Tambahkan flag untuk mengidentifikasi tipe (opsional, tapi mempermudah)
            $table->enum('target_tipe', ['aset', 'ruangan'])->default('aset')->after('kode_pemeliharaan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pemeliharaan', function (Blueprint $table) {
            $table->unsignedBigInteger('aset_id')->nullable(false)->change();
            $table->dropForeign(['ruangan_id']);
            $table->dropColumn('ruangan_id');
            $table->dropColumn('target_tipe');
        });
    }
};
