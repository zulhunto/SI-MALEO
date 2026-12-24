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
        Schema::table('rka_item', function (Blueprint $table) {
            if (!Schema::hasColumn('rka_item', 'volume_usulan')) {
                $table->integer('volume_usulan')->nullable()->after('volume');
            }
            if (!Schema::hasColumn('rka_item', 'satuan_usulan')) {
                $table->string('satuan_usulan', 50)->nullable()->after('satuan');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rka_item', function (Blueprint $table) {
            if (Schema::hasColumn('rka_item', 'satuan_usulan')) {
                $table->dropColumn('satuan_usulan');
            }
            if (Schema::hasColumn('rka_item', 'volume_usulan')) {
                $table->dropColumn('volume_usulan');
            }
        });
    }
};
