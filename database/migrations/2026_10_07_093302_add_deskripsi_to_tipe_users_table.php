<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Add deskripsi to tipe_users
        if (!Schema::hasColumn('tipe_users', 'deskripsi')) {
            Schema::table('tipe_users', function (Blueprint $table) {
                $table->text('deskripsi')->nullable()->after('nama_tipe');
            });
        }

        // Migrate data from tipe_operator to tipe_users
        $operators = DB::table('tipe_operator')->get();
        
        foreach ($operators as $op) {
            $newId = DB::table('tipe_users')->insertGetId([
                'role_utama' => 'operator',
                'nama_tipe'  => $op->nama_tipe,
                'deskripsi'  => $op->deskripsi,
                'permissions'=> $op->permissions,
                'created_at' => $op->created_at,
                'updated_at' => $op->updated_at,
            ]);

            // Update users that have this tipe_operator_id
            DB::table('user')
                ->where('role', 'operator')
                ->where('tipe_operator_id', $op->id)
                ->update(['tipe_user_id' => $newId]);
        }
    }

    public function down(): void
    {
        // Revert users tipe_user_id for operators (Optional, skipping complex reverse data mapping)
        DB::table('user')->where('role', 'operator')->update(['tipe_user_id' => null]);
        
        DB::table('tipe_users')->where('role_utama', 'operator')->delete();

        Schema::table('tipe_users', function (Blueprint $table) {
            $table->dropColumn('deskripsi');
        });
    }
};
