<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('photo_path')->nullable()->after('permission_overrides');
        });

        if (Schema::hasColumn('student_profiles', 'photo_path')) {
            $profiles = DB::table('student_profiles')
                ->whereNotNull('photo_path')
                ->get(['user_id', 'photo_path']);

            foreach ($profiles as $profile) {
                DB::table('users')
                    ->where('id', $profile->user_id)
                    ->whereNull('photo_path')
                    ->update(['photo_path' => $profile->photo_path]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('photo_path');
        });
    }
};
