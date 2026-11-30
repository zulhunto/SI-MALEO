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
        Schema::table('rka_periode', function (Blueprint $table) {
            $table->timestamp('finalisasi_operator_at')->nullable()->after('keterangan');
            $table->foreignId('finalisasi_operator_by')->nullable()->after('finalisasi_operator_at')->constrained('user')->nullOnDelete();
            $table->text('catatan_operator')->nullable()->after('finalisasi_operator_by');
        });

        Schema::table('rka_submission', function (Blueprint $table) {
            $table->timestamp('finalisasi_operator_at')->nullable()->after('tanggal_selesai');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rka_submission', function (Blueprint $table) {
            $table->dropColumn('finalisasi_operator_at');
        });

        Schema::table('rka_periode', function (Blueprint $table) {
            $table->dropForeign(['finalisasi_operator_by']);
            $table->dropColumn(['finalisasi_operator_at', 'finalisasi_operator_by', 'catatan_operator']);
        });
    }
};
