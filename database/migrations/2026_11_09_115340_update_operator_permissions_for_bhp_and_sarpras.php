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
        // 1. Tambahkan 'histori_penerimaan_bhp' ke Operator Barang Habis Pakai (ID 4 atau nama like '%Habis Pakai%')
        $bhpTipes = DB::table('tipe_users')
            ->where('role_utama', 'operator')
            ->where(function ($q) {
                $q->where('nama_tipe', 'like', '%Habis Pakai%')
                  ->orWhere('nama_tipe', 'like', '%BHP%')
                  ->orWhere('id', 4);
            })
            ->get();

        foreach ($bhpTipes as $tipe) {
            $perms = json_decode($tipe->permissions, true) ?: [];
            if (!in_array('histori_penerimaan_bhp', $perms)) {
                $perms[] = 'histori_penerimaan_bhp';
            }
            DB::table('tipe_users')->where('id', $tipe->id)->update([
                'permissions' => json_encode(array_values(array_unique($perms))),
                'updated_at'  => now(),
            ]);
        }

        // 2. Hapus 'histori_penerimaan_bhp' dari Operator Sarpras (ID 1 atau nama like '%SARPRAS%')
        $sarprasTipes = DB::table('tipe_users')
            ->where('role_utama', 'operator')
            ->where(function ($q) {
                $q->where('nama_tipe', 'like', '%SARPRAS%')
                  ->orWhere('id', 1);
            })
            ->get();

        foreach ($sarprasTipes as $tipe) {
            $perms = json_decode($tipe->permissions, true) ?: [];
            $filtered = array_values(array_filter($perms, function ($p) {
                return $p !== 'histori_penerimaan_bhp';
            }));
            DB::table('tipe_users')->where('id', $tipe->id)->update([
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
        //
    }
};
