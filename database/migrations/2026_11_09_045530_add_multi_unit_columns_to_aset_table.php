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
            $table->integer('jumlah_kemasan')->nullable()->after('jumlah');
            $table->string('satuan_kemasan')->nullable()->after('jumlah_kemasan');
            $table->integer('isi_per_kemasan')->default(1)->after('satuan_kemasan');
            $table->decimal('harga_kemasan', 15, 2)->nullable()->after('harga_satuan_perolehan');
        });

        // Inisialisasi data BHP yang sudah ada agar backward-compatible
        DB::table('aset')
            ->where('jenis_aset', 'Barang Habis Pakai')
            ->update([
                'jumlah_kemasan'  => DB::raw('jumlah'),
                'satuan_kemasan'  => DB::raw('satuan'),
                'isi_per_kemasan' => 1,
                'harga_kemasan'   => DB::raw('harga_satuan_perolehan'),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('aset', function (Blueprint $table) {
            $table->dropColumn([
                'jumlah_kemasan',
                'satuan_kemasan',
                'isi_per_kemasan',
                'harga_kemasan',
            ]);
        });
    }
};
