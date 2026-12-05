<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The ID / passport number doubles as a student login identifier, so it
     * has to be stored in one normalized form and be unique.
     */
    public function up(): void
    {
        DB::table('student_profiles')
            ->whereNotNull('id_passport')
            ->orderBy('id')
            ->each(function (object $profile): void {
                DB::table('student_profiles')
                    ->where('id', $profile->id)
                    ->update(['id_passport' => mb_strtoupper(trim($profile->id_passport))]);
            });

        Schema::table('student_profiles', function (Blueprint $table) {
            $table->unique('id_passport');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->dropUnique(['id_passport']);
        });
    }
};
