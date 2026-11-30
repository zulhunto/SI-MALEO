<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('aset', function (Blueprint $table) {
            if (!Schema::hasColumn('aset', 'kode_barang')) {
                $table->string('kode_barang', 100)->nullable()->after('kode_aset');
            }

            if (!Schema::hasColumn('aset', 'nomor_register')) {
                $table->string('nomor_register', 100)->nullable()->after('kode_barang');
            }
            if (!Schema::hasColumn('aset', 'merek_tipe')) {
                $table->string('merek_tipe', 255)->nullable()->after('merk');
            }
            if (!Schema::hasColumn('aset', 'spesifikasi')) {
                $table->text('spesifikasi')->nullable()->after('merek_tipe');
            }
            if (!Schema::hasColumn('aset', 'harga_satuan_perolehan')) {
                $table->decimal('harga_satuan_perolehan', 15, 2)->nullable()->after('harga_perolehan');
            }
            if (!Schema::hasColumn('aset', 'nilai_perolehan')) {
                $table->decimal('nilai_perolehan', 15, 2)->nullable()->after('harga_satuan_perolehan');
            }
            if (!Schema::hasColumn('aset', 'cara_perolehan')) {
                $table->enum('cara_perolehan', ['APBN', 'APBD', 'Komite Sekolah', 'Hibah', 'Lainnya'])->nullable()->after('sumber_dana');
            }
            if (!Schema::hasColumn('aset', 'tanggal_perolehan')) {
                $table->date('tanggal_perolehan')->nullable()->after('tahun_pengadaan');
            }
            if (!Schema::hasColumn('aset', 'penanggung_jawab')) {
                $table->string('penanggung_jawab', 255)->nullable()->after('ruangan_id');
            }
            if (!Schema::hasColumn('aset', 'ba')) {
                $table->string('ba', 255)->nullable()->after('penanggung_jawab');
            }
            if (!Schema::hasColumn('aset', 'kondisi_barang')) {
                $table->enum('kondisi_barang', ['Baik', 'Rusak Ringan', 'Rusak Berat'])->nullable()->after('kondisi');
            }
            if (!Schema::hasColumn('aset', 'catatan_lapangan')) {
                $table->string('catatan_lapangan', 255)->nullable()->after('kondisi_barang');
            }
            if (!Schema::hasColumn('aset', 'dokumentasi')) {
                $table->string('dokumentasi')->nullable()->after('foto');
            }
            if (!Schema::hasColumn('aset', 'keterangan')) {
                $table->text('keterangan')->nullable()->after('catatan_lapangan');
            }
        });

        // Migrasi data awal dari kondisi lama ke kondisi_barang
        DB::statement("UPDATE aset SET kondisi_barang = CASE 
            WHEN kondisi = 'rusak_ringan' THEN 'Rusak Ringan'
            WHEN kondisi = 'rusak_berat' THEN 'Rusak Berat'
            ELSE 'Baik'
        END WHERE kondisi_barang IS NULL;");

        // Migrasi data harga_perolehan lama jika ada
        DB::statement("UPDATE aset SET harga_satuan_perolehan = harga_perolehan, nilai_perolehan = (harga_perolehan * jumlah) WHERE harga_satuan_perolehan IS NULL AND harga_perolehan IS NOT NULL;");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('aset', function (Blueprint $table) {
            $columnsToDrop = [
                'kode_barang',
                'nomor_register',
                'merek_tipe',
                'harga_satuan_perolehan',
                'nilai_perolehan',
                'cara_perolehan',
                'tanggal_perolehan',
                'penanggung_jawab',
                'ba',
                'kondisi_barang',
                'catatan_lapangan',
                'dokumentasi',
                'keterangan'
            ];

            foreach ($columnsToDrop as $col) {
                if (Schema::hasColumn('aset', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
