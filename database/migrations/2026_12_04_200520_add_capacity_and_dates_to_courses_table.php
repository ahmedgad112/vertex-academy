<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->unsignedInteger('capacity')->nullable()->after('duration_hours');
            $table->date('starts_at')->nullable()->after('capacity');
            $table->date('ends_at')->nullable()->after('starts_at');

            $table->index(['status', 'ends_at']);
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->string('status', 32)->default('published')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->string('status', 32)->default('draft')->change();
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropIndex(['status', 'ends_at']);
            $table->dropColumn(['capacity', 'starts_at', 'ends_at']);
        });
    }
};
