<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Starting job titles for the enrol form. Admins can rename, hide or add more later.
 */
return new class extends Migration
{
    private const TITLES = [
        ['Physician', 'طبيب بشري'],
        ['Dentist', 'طبيب أسنان'],
        ['Pharmacist', 'صيدلي'],
        ['Nurse', 'ممرض / ممرضة'],
        ['Physiotherapist', 'أخصائي علاج طبيعي'],
        ['Laboratory specialist', 'أخصائي مختبرات'],
        ['Radiology technician', 'فني أشعة'],
        ['Quality & patient safety specialist', 'أخصائي جودة وسلامة مرضى'],
        ['Healthcare administrator', 'إداري رعاية صحية'],
        ['Researcher', 'باحث'],
        ['University lecturer', 'عضو هيئة تدريس'],
        ['Student', 'طالب'],
        ['Other', 'أخرى'],
    ];

    public function up(): void
    {
        if (DB::table('job_titles')->exists()) {
            return;
        }

        $now = now();

        DB::table('job_titles')->insert(array_map(fn (array $title, int $index) => [
            'name_en' => $title[0],
            'name_ar' => $title[1],
            'sort_order' => $index + 1,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ], self::TITLES, array_keys(self::TITLES)));
    }

    public function down(): void
    {
        DB::table('job_titles')->whereIn('name_en', array_column(self::TITLES, 0))->delete();
    }
};
