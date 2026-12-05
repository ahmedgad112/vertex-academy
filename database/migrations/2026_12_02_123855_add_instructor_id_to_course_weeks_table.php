<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('course_weeks', function (Blueprint $table) {
            $table->foreignId('instructor_id')->nullable()->after('course_id')->constrained('users')->nullOnDelete();
        });

        DB::table('course_weeks')->orderBy('id')->each(function ($week): void {
            $leadInstructorId = DB::table('courses')->where('id', $week->course_id)->value('instructor_id');

            DB::table('course_weeks')->where('id', $week->id)->update(['instructor_id' => $leadInstructorId]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('course_weeks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('instructor_id');
        });
    }
};
