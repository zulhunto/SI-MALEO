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
        Schema::table('ruangan', function (Blueprint $table) {
            $table->boolean('bisa_dipinjam')->default(true)->after('status');
            $table->string('jenis_ruangan', 50)->default('fasilitas')->after('bisa_dipinjam'); // 'fasilitas' atau 'penempatan'
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ruangan', function (Blueprint $table) {
            $table->dropColumn(['bisa_dipinjam', 'jenis_ruangan']);
        });
    }
};
