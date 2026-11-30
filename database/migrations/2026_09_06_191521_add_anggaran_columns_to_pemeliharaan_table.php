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
            $table->enum('sumber_dana', ['BOS', 'APBN', 'APBD', 'Lainnya'])->nullable()->after('biaya');
            $table->text('catatan_anggaran')->nullable()->after('sumber_dana');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pemeliharaan', function (Blueprint $table) {
            $table->dropColumn(['sumber_dana', 'catatan_anggaran']);
        });
    }
};
