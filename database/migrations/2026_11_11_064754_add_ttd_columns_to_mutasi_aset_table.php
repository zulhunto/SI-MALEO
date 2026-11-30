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
            $table->longText('ttd_penanggung_jawab_sebelumnya')->nullable()->after('penanggung_jawab_sebelumnya');
            $table->longText('ttd_penanggung_jawab_baru')->nullable()->after('penanggung_jawab_baru');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mutasi_aset', function (Blueprint $table) {
            $table->dropColumn(['ttd_penanggung_jawab_sebelumnya', 'ttd_penanggung_jawab_baru']);
        });
    }
};
