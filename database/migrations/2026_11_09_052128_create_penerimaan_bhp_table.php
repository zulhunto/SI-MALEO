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
        Schema::create('penerimaan_bhp', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aset_id')->constrained('aset')->cascadeOnDelete();
            $table->date('tanggal_masuk');
            $table->string('no_dokumen')->nullable();
            $table->integer('jumlah_kemasan')->default(1);
            $table->string('satuan_kemasan')->nullable();
            $table->integer('isi_per_kemasan')->default(1);
            $table->integer('jumlah'); // Total unit terkecil (jumlah_kemasan * isi_per_kemasan)
            $table->string('satuan')->nullable();
            $table->decimal('harga_kemasan', 15, 2)->nullable();
            $table->decimal('harga_satuan', 15, 2)->nullable();
            $table->decimal('total_nilai', 15, 2)->nullable();
            $table->string('vendor')->nullable();
            $table->string('sumber_dana')->nullable();
            $table->text('keterangan')->nullable();
            $table->foreignId('dicatat_oleh')->nullable()->constrained('user')->nullOnDelete();
            $table->timestamps();
        });

        // Inisialisasi penerimaan awal untuk BHP yang sudah ada agar kartu stok langsung memiliki data awal
        $existingBhps = DB::table('aset')->where('jenis_aset', 'Barang Habis Pakai')->get();
        $adminId = DB::table('user')->where('role', 'admin')->value('id') ?? DB::table('user')->value('id');

        foreach ($existingBhps as $bhp) {
            $tgl = $bhp->tanggal_perolehan ?: ($bhp->created_at ? substr((string)$bhp->created_at, 0, 10) : now()->toDateString());
            $isi = (int)($bhp->isi_per_kemasan ?: 1);
            $jml = (int)($bhp->jumlah ?: 1);
            $jmlKemasan = (int)($bhp->jumlah_kemasan ?: ($isi > 0 ? ceil($jml / $isi) : $jml));

            DB::table('penerimaan_bhp')->insert([
                'aset_id'        => $bhp->id,
                'tanggal_masuk'  => $tgl,
                'no_dokumen'     => $bhp->ba,
                'jumlah_kemasan' => $jmlKemasan,
                'satuan_kemasan' => $bhp->satuan_kemasan ?: $bhp->satuan,
                'isi_per_kemasan'=> $isi,
                'jumlah'         => $jml,
                'satuan'         => $bhp->satuan ?: 'Pcs',
                'harga_kemasan'  => $bhp->harga_kemasan,
                'harga_satuan'   => $bhp->harga_satuan_perolehan,
                'total_nilai'    => $bhp->nilai_perolehan,
                'vendor'         => $bhp->cara_perolehan,
                'sumber_dana'    => $bhp->sumber_dana,
                'keterangan'     => 'Penerimaan Awal saat pendaftaran barang',
                'dicatat_oleh'   => $adminId,
                'created_at'     => now(),
                'updated_at'     => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('penerimaan_bhp');
    }
};
