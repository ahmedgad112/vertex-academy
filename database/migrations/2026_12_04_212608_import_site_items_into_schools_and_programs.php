<?php

use App\Actions\Site\ImportSchoolsAndPrograms;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Copies the schools and the program-like site content rows (certification programs,
     * training programs, short courses) into the new tables and links the ISO 15189 course to
     * its program. The old site content rows are kept untouched.
     */
    public function up(): void
    {
        app(ImportSchoolsAndPrograms::class)->handle();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('courses')->update(['program_id' => null]);
        DB::table('programs')->whereNotNull('legacy_site_item_id')->delete();
        DB::table('schools')->whereNotNull('legacy_site_item_id')->delete();
    }
};
