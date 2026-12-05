<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Each design decides which of the three movable elements are drawn on its certificates.
     * Everything is visible by default, so existing designs keep their current look.
     */
    public function up(): void
    {
        Schema::table('certificate_designs', function (Blueprint $table) {
            $table->boolean('show_student_name')->default(true)->after('qr_size');
            $table->boolean('show_course_title')->default(true)->after('show_student_name');
            $table->boolean('show_qr')->default(true)->after('show_course_title');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('certificate_designs', function (Blueprint $table) {
            $table->dropColumn(['show_student_name', 'show_course_title', 'show_qr']);
        });
    }
};
