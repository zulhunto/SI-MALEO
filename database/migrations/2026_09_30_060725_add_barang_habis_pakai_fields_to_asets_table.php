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
        Schema::table('aset', function (Blueprint $table) {
            $table->date('tanggal_kadaluarsa')->nullable()->after('tanggal_perolehan');
            $table->integer('batas_stok_minimum')->default(0)->after('tanggal_kadaluarsa');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('aset', function (Blueprint $table) {
            $table->dropColumn(['tanggal_kadaluarsa', 'batas_stok_minimum']);
        });
    }
};
