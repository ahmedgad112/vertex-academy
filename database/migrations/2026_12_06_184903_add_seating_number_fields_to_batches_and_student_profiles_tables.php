<?php

use App\Support\SeatingNumber;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('batches', function (Blueprint $table) {
            $table->string('seating_format', 120)->nullable()->after('name');
            $table->unsignedInteger('seating_next')->default(1)->after('seating_format');
        });

        Schema::table('student_profiles', function (Blueprint $table) {
            $table->string('seating_number', 64)->nullable()->unique()->after('academic_id');
        });

        $defaultFormat = SeatingNumber::DEFAULT_FORMAT;

        DB::table('batches')->update([
            'seating_format' => $defaultFormat,
            'seating_next' => 1,
        ]);

        $now = now();

        DB::table('site_contents')->updateOrInsert(
            ['key' => SeatingNumber::SITE_DEFAULT_KEY],
            [
                'value_en' => $defaultFormat,
                'value_ar' => $defaultFormat,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        );
    }

    public function down(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->dropUnique(['seating_number']);
            $table->dropColumn('seating_number');
        });

        Schema::table('batches', function (Blueprint $table) {
            $table->dropColumn(['seating_format', 'seating_next']);
        });

        DB::table('site_contents')->where('key', SeatingNumber::SITE_DEFAULT_KEY)->delete();
    }
};
