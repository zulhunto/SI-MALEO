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
        Schema::table('peminjaman', function (Blueprint $table) {
            if (!Schema::hasColumn('peminjaman', 'kondisi_awal')) {
                $table->string('kondisi_awal')->default('Baik')->after('kondisi_kembali');
            }
            if (!Schema::hasColumn('peminjaman', 'catatan_pengembalian')) {
                $table->text('catatan_pengembalian')->nullable()->after('kondisi_awal');
            }
            if (!Schema::hasColumn('peminjaman', 'diterima_oleh')) {
                $table->foreignId('diterima_oleh')->nullable()->after('catatan_pengembalian')->constrained('user')->nullOnDelete();
            }
            if (!Schema::hasColumn('peminjaman', 'is_booking')) {
                $table->boolean('is_booking')->default(false)->after('diterima_oleh');
            }
            // Ubah status ke string agar fleksibel menampung booking, dipinjam, dikembalikan, dll.
            $table->string('status', 50)->default('menunggu')->change();
            // Ubah kondisi_kembali ke string agar konsisten ('Baik', 'Rusak Ringan', 'Rusak Berat')
            $table->string('kondisi_kembali', 50)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('peminjaman', function (Blueprint $table) {
            if (Schema::hasColumn('peminjaman', 'diterima_oleh')) {
                $table->dropForeign(['diterima_oleh']);
                $table->dropColumn('diterima_oleh');
            }
            if (Schema::hasColumn('peminjaman', 'kondisi_awal')) {
                $table->dropColumn('kondisi_awal');
            }
            if (Schema::hasColumn('peminjaman', 'catatan_pengembalian')) {
                $table->dropColumn('catatan_pengembalian');
            }
            if (Schema::hasColumn('peminjaman', 'is_booking')) {
                $table->dropColumn('is_booking');
            }
        });
    }
};
