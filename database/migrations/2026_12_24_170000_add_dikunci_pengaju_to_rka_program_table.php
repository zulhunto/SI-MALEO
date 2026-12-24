<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('rka_program', function (Blueprint $table) {
            if (!Schema::hasColumn('rka_program', 'dikunci_pengaju')) {
                $table->boolean('dikunci_pengaju')->default(false)->after('estimasi_waktu');
            }
        });

        // Kunci seluruh program pada pengajuan RKA yang sudah berstatus 'selesai'
        $finishedSubmissionIds = DB::table('rka_submission')
            ->where('status', 'selesai')
            ->pluck('id');

        if ($finishedSubmissionIds->isNotEmpty()) {
            DB::table('rka_program')
                ->whereIn('rka_submission_id', $finishedSubmissionIds)
                ->update(['dikunci_pengaju' => true]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rka_program', function (Blueprint $table) {
            if (Schema::hasColumn('rka_program', 'dikunci_pengaju')) {
                $table->dropColumn('dikunci_pengaju');
            }
        });
    }
};
