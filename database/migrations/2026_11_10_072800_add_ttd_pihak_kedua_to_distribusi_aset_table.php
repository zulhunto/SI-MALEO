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
        Schema::table('distribusi_aset', function (Blueprint $table) {
            $table->longText('ttd_pihak_kedua')->nullable()->after('jabatan_pihak_kedua');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('distribusi_aset', function (Blueprint $table) {
            $table->dropColumn('ttd_pihak_kedua');
        });
    }
};

