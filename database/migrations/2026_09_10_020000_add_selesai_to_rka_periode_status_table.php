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
        // Ubah enum status pada tabel rka_periode agar mencakup 'selesai'
        DB::statement("ALTER TABLE rka_periode MODIFY COLUMN status ENUM('buka', 'tutup', 'selesai') NOT NULL DEFAULT 'buka'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE rka_periode MODIFY COLUMN status ENUM('buka', 'tutup') NOT NULL DEFAULT 'buka'");
    }
};
