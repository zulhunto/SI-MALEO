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
        Schema::table('mutasi_aset', function (Blueprint $table) {
            $table->dropUnique('mutasi_aset_kode_mutasi_unique');
            $table->index('kode_mutasi');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mutasi_aset', function (Blueprint $table) {
            $table->dropIndex(['kode_mutasi']);
            $table->unique('kode_mutasi');
        });
    }
};

