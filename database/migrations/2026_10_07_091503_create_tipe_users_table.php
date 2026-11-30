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
        Schema::create('tipe_users', function (Blueprint $table) {
            $table->id();
            $table->string('role_utama')->comment('guru, waka, dll');
            $table->string('nama_tipe')->comment('Contoh: Koordinator Mapel, Waka Kesiswaan');
            $table->json('permissions')->nullable();
            $table->timestamps();
        });

        Schema::table('user', function (Blueprint $table) {
            $table->foreignId('tipe_user_id')->nullable()->constrained('tipe_users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user', function (Blueprint $table) {
            $table->dropForeign(['tipe_user_id']);
            $table->dropColumn('tipe_user_id');
        });
        Schema::dropIfExists('tipe_users');
    }
};
