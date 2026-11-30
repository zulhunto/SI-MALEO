<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Mengalihkan seluruh user guru dengan tipe 'Guru Wali' (workaround sebelumnya)
     * menjadi Guru murni (tipe_user_id = null) tanpa perlu input ulang data pengguna,
     * lalu menghapus tipe user dummy 'Guru Wali' tersebut.
     */
    public function up(): void
    {
        // Cari tipe user dengan nama yang mirip atau persis 'Guru Wali'
        $tipeUsers = DB::table('tipe_users')
            ->where(function ($query) {
                $query->where('nama_tipe', 'like', '%Guru Wali%')
                      ->orWhere('nama_tipe', 'like', '%guru wali%');
            })
            ->get();

        foreach ($tipeUsers as $tipe) {
            // Update semua user terkait agar menjadi Guru murni (tipe_user_id = null)
            DB::table('user')
                ->where('tipe_user_id', $tipe->id)
                ->where('role', 'guru')
                ->update(['tipe_user_id' => null]);

            // Hapus record tipe_user dummy Guru Wali
            DB::table('tipe_users')
                ->where('id', $tipe->id)
                ->delete();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Tidak perlu di-revert karena 'Guru Wali' adalah tipe dummy sementara
    }
};

