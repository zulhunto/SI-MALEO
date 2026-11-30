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
        if (!Schema::hasColumn('user', 'username')) {
            Schema::table('user', function (Blueprint $table) {
                $table->string('username', 100)->nullable()->unique()->after('name');
            });
        }

        // Isi username untuk seluruh pengguna yang sudah ada berdasarkan email prefix
        $users = DB::table('user')->whereNull('username')->orWhere('username', '')->get();
        foreach ($users as $user) {
            $base = strtolower(trim(explode('@', $user->email)[0]));
            if (empty($base)) {
                $base = 'user' . $user->id;
            }
            $username = $base;
            $counter = 1;
            while (DB::table('user')->where('username', $username)->where('id', '!=', $user->id)->exists()) {
                $username = $base . $counter;
                $counter++;
            }
            DB::table('user')->where('id', $user->id)->update(['username' => $username]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('user', 'username')) {
            Schema::table('user', function (Blueprint $table) {
                $table->dropColumn('username');
            });
        }
    }
};

