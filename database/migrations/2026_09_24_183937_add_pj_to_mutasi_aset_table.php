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
            $table->string('penanggung_jawab_sebelumnya')->nullable()->after('ke_ruangan_id');
            $table->string('penanggung_jawab_baru')->nullable()->after('penanggung_jawab_sebelumnya');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mutasi_aset', function (Blueprint $table) {
            $table->dropColumn(['penanggung_jawab_sebelumnya', 'penanggung_jawab_baru']);
        });
    }
};
