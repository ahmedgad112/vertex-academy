<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->string('academic_id', 32)->nullable()->unique()->after('user_id');
        });

        $profiles = DB::table('student_profiles')->orderBy('id')->get(['id', 'user_id']);
        $year = now()->format('Y');
        $sequence = 1;

        foreach ($profiles as $profile) {
            $academicId = sprintf('VA-%s-%06d', $year, $sequence);
            $sequence++;

            DB::table('student_profiles')
                ->where('id', $profile->id)
                ->update(['academic_id' => $academicId]);
        }
    }

    public function down(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->dropUnique(['academic_id']);
            $table->dropColumn('academic_id');
        });
    }
};
