<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pengeluaran_bhp', function (Blueprint $table) {
            $table->string('kode_pengeluaran', 50)->nullable()->after('no_urut')->index();
            $table->string('jabatan_penerima', 255)->nullable()->after('penerima');
        });

        // Backfill kode_pengeluaran untuk data yang sudah ada sebelumnya
        $existing = DB::table('pengeluaran_bhp')->whereNull('kode_pengeluaran')->get();
        foreach ($existing as $row) {
            DB::table('pengeluaran_bhp')->where('id', $row->id)->update([
                'kode_pengeluaran' => 'KLR-' . strtoupper(Str::random(6)),
                'jabatan_penerima' => 'Guru / Pegawai Sekolah',
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengeluaran_bhp', function (Blueprint $table) {
            $table->dropIndex(['kode_pengeluaran']);
            $table->dropColumn(['kode_pengeluaran', 'jabatan_penerima']);
        });
    }
};
