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
        Schema::create('tipe_operator', function (Blueprint $table) {
            $table->id();
            $table->string('nama_tipe');
            $table->text('deskripsi')->nullable();
            $table->json('permissions')->nullable();
            $table->timestamps();
        });

        Schema::table('user', function (Blueprint $table) {
            $table->foreignId('tipe_operator_id')
                ->nullable()
                ->after('role')
                ->constrained('tipe_operator')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tipe_operator_id');
        });

        Schema::dropIfExists('tipe_operator');
    }
};
