<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Where the student name and the course title sit on a design, in percent: x and y are the
     * left and top edge of the text box as a share of the certificate width and height, size is
     * the width of the box as a share of the certificate width (the text scales with it).
     * Null means the built-in position.
     */
    public function up(): void
    {
        Schema::table('certificate_designs', function (Blueprint $table) {
            $table->float('student_name_x')->nullable()->after('show_qr');
            $table->float('student_name_y')->nullable()->after('student_name_x');
            $table->float('student_name_size')->nullable()->after('student_name_y');
            $table->float('course_title_x')->nullable()->after('student_name_size');
            $table->float('course_title_y')->nullable()->after('course_title_x');
            $table->float('course_title_size')->nullable()->after('course_title_y');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('certificate_designs', function (Blueprint $table) {
            $table->dropColumn([
                'student_name_x',
                'student_name_y',
                'student_name_size',
                'course_title_x',
                'course_title_y',
                'course_title_size',
            ]);
        });
    }
};
