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
            $table->dropUnique('distribusi_aset_kode_distribusi_unique');
            $table->index('kode_distribusi');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('distribusi_aset', function (Blueprint $table) {
            $table->dropIndex(['kode_distribusi']);
            $table->unique('kode_distribusi');
        });
    }
};
