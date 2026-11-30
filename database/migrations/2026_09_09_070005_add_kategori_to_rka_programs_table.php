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
        Schema::table('rka_program', function (Blueprint $table) {
            if (!Schema::hasColumn('rka_program', 'kategori_program')) {
                $table->string('kategori_program')->nullable()->after('nama_program');
            }
            if (!Schema::hasColumn('rka_program', 'kategori_lainnya')) {
                $table->string('kategori_lainnya')->nullable()->after('kategori_program');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rka_program', function (Blueprint $table) {
            if (Schema::hasColumn('rka_program', 'kategori_lainnya')) {
                $table->dropColumn('kategori_lainnya');
            }
            if (Schema::hasColumn('rka_program', 'kategori_program')) {
                $table->dropColumn('kategori_program');
            }
        });
    }
};
