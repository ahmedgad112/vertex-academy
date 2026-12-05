<?php

namespace App\Actions\Site;

use App\Enums\ProgramKind;
use App\Enums\SiteSection;
use App\Models\Course;
use App\Models\Program;
use App\Models\School;
use App\Models\SiteItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Copy the schools and the program-like site content rows into the schools and programs tables.
 * The old rows are kept (the divisions and the waves are still their children) and every copy
 * remembers its source in legacy_site_item_id, so running this again never creates duplicates.
 */
class ImportSchoolsAndPrograms
{
    /**
     * The school each known program belongs to, by the English title of the program.
     * Programs that are not listed here stay without a school.
     *
     * @var array<string, string>
     */
    public const PROGRAM_SCHOOLS = [
        // Accreditation and quality systems.
        'Quality Management and Accreditation Diploma' => 'quality-patient-safety-accreditation',
        'Comprehensive ISO 15189:22 Accreditation Program' => 'quality-patient-safety-accreditation',
        'External Quality Assessment Based on Accreditation Standards ISO 15189, CAP, GAHAR' => 'quality-patient-safety-accreditation',
        'Facility Design and Standards' => 'quality-patient-safety-accreditation',
        // Laboratory practice and diagnostics.
        'Laboratory Diploma for Quality and Blood Bank' => 'laboratory-medicine',
        'Hands-on Verification Workshop for Quantitative and Qualitative Analysis' => 'laboratory-medicine',
        'Measurement Uncertainty in Medical Laboratories' => 'laboratory-medicine',
        'Flow Cytometry from Basic to Clinical Practice' => 'laboratory-medicine',
        'Clinical Parasitology' => 'laboratory-medicine',
        'Computerized Assisted Semen Analysis' => 'laboratory-medicine',
    ];

    public const ISO_PROGRAM = 'Comprehensive ISO 15189:22 Accreditation Program';

    public const ISO_COURSE_SLUG = 'comprehensive-accreditation-program-iso-15189';

    /**
     * @return array{schools: int, programs: int, courses_linked: int}
     */
    public function handle(): array
    {
        return DB::transaction(function (): array {
            $schools = $this->importSchools();
            $programs = $this->importPrograms();

            return [
                'schools' => $schools,
                'programs' => $programs,
                'courses_linked' => $this->linkIsoCourse(),
            ];
        });
    }

    protected function importSchools(): int
    {
        $created = 0;

        SiteItem::query()
            ->where('section', SiteSection::Schools->value)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->each(function (SiteItem $item) use (&$created): void {
                $school = School::query()->firstOrCreate(
                    ['legacy_site_item_id' => $item->id],
                    [
                        'slug' => $item->slug,
                        'name_en' => $item->title_en ?: (string) $item->title_ar,
                        'name_ar' => $item->title_ar,
                        'description_en' => $item->body_en,
                        'description_ar' => $item->body_ar,
                        'image_path' => $item->image_path,
                        'sort_order' => $item->sort_order,
                        'is_published' => $item->is_published,
                    ],
                );

                $created += $school->wasRecentlyCreated ? 1 : 0;
            });

        return $created;
    }

    protected function importPrograms(): int
    {
        $created = 0;

        $kinds = [
            SiteSection::CertificationPrograms->value => ProgramKind::Certification,
            SiteSection::TrainingPrograms->value => ProgramKind::Training,
            SiteSection::ShortCourses->value => ProgramKind::ShortCourse,
        ];

        SiteItem::query()
            ->whereIn('section', array_keys($kinds))
            ->orderBy('section')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->each(function (SiteItem $item) use ($kinds, &$created): void {
                $schoolSlug = self::PROGRAM_SCHOOLS[$item->title_en] ?? null;

                $nameEn = $item->title_en ?: (string) $item->title_ar;
                $slug = filled($item->slug)
                    ? (string) $item->slug
                    : (Str::slug($nameEn) ?: Str::slug((string) $item->title_ar) ?: 'program-'.$item->id);

                $program = Program::query()->firstOrCreate(
                    ['legacy_site_item_id' => $item->id],
                    [
                        'school_id' => $schoolSlug ? School::query()->where('slug', $schoolSlug)->value('id') : null,
                        'kind' => $kinds[$item->section->value],
                        'slug' => $slug,
                        'name_en' => $nameEn,
                        'name_ar' => $item->title_ar,
                        'subtitle_en' => $item->subtitle_en,
                        'subtitle_ar' => $item->subtitle_ar,
                        'description_en' => $item->body_en,
                        'description_ar' => $item->body_ar,
                        'image_path' => $item->image_path,
                        'link_url' => $item->link_url,
                        'video_url' => $item->video_url,
                        'sort_order' => $item->sort_order,
                        'is_published' => $item->is_published,
                    ],
                );

                $created += $program->wasRecentlyCreated ? 1 : 0;
            });

        return $created;
    }

    /**
     * The ISO 15189 course belongs to the comprehensive ISO 15189 accreditation program.
     */
    protected function linkIsoCourse(): int
    {
        $programId = Program::query()->where('name_en', self::ISO_PROGRAM)->value('id');

        if ($programId === null) {
            return 0;
        }

        return Course::query()
            ->where('slug', self::ISO_COURSE_SLUG)
            ->whereNull('program_id')
            ->update(['program_id' => $programId]);
    }
}
