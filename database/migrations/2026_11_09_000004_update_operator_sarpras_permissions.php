<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Cari tipe user Operator Sarpras (nama_tipe like '%SARPRAS%')
        $sarprasTipes = DB::table('tipe_users')
            ->where('role_utama', 'operator')
            ->where(function ($q) {
                $q->where('nama_tipe', 'like', '%SARPRAS%')
                  ->orWhere('id', 1);
            })
            ->get();

        foreach ($sarprasTipes as $tipe) {
            $perms = json_decode($tipe->permissions, true) ?: [];

            // Hapus izin kelola (CRUD) habis pakai dan modul pengeluaran BHP
            $filtered = array_values(array_filter($perms, function ($p) {
                return !in_array($p, ['inventaris_habis_pakai_kelola', 'pengeluaran_bhp']);
            }));

            // Pastikan izin melihat habis pakai (read-only) tetap ada
            if (!in_array('inventaris_habis_pakai', $filtered)) {
                $filtered[] = 'inventaris_habis_pakai';
            }

            // Pastikan izin kelola modal tetap ada
            if (!in_array('inventaris_modal_kelola', $filtered)) {
                $filtered[] = 'inventaris_modal_kelola';
            }
            if (!in_array('inventaris_modal', $filtered)) {
                $filtered[] = 'inventaris_modal';
            }

            DB::table('tipe_users')
                ->where('id', $tipe->id)
                ->update([
                    'permissions' => json_encode($filtered),
                    'updated_at'  => now(),
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Kembalikan jika di-rollback
        $tipe = DB::table('tipe_users')->where('id', 1)->first();
        if ($tipe) {
            $perms = json_decode($tipe->permissions, true) ?: [];
            if (!in_array('pengeluaran_bhp', $perms)) {
                $perms[] = 'pengeluaran_bhp';
            }
            if (!in_array('inventaris_habis_pakai_kelola', $perms)) {
                $perms[] = 'inventaris_habis_pakai_kelola';
            }
            DB::table('tipe_users')->where('id', 1)->update([
                'permissions' => json_encode(array_values(array_unique($perms))),
                'updated_at'  => now(),
            ]);
        }
    }
};

