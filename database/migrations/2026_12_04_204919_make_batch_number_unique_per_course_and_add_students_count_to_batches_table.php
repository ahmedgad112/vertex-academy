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
     * The batch number stops being unique across the whole system and becomes unique inside one
     * course, so every course can start at Batch 1. Existing rows keep their number and course,
     * so they stay valid. The new column starts from the real number of students in each batch.
     */
    public function up(): void
    {
        Schema::table('batches', function (Blueprint $table) {
            $table->unsignedInteger('students_count')->default(0)->after('course_id');
        });

        DB::table('batches')->update([
            'students_count' => DB::raw('(select count(*) from student_profiles where student_profiles.batch_id = batches.id)'),
        ]);

        Schema::table('batches', function (Blueprint $table) {
            $table->unique(['course_id', 'number']);
        });

        Schema::table('batches', function (Blueprint $table) {
            $table->dropUnique(['number']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * Restoring the global unique number fails when two courses already use the same number.
     */
    public function down(): void
    {
        Schema::table('batches', function (Blueprint $table) {
            $table->unique('number');
        });

        Schema::table('batches', function (Blueprint $table) {
            $table->dropUnique(['course_id', 'number']);
            $table->dropColumn('students_count');
        });
    }
};
