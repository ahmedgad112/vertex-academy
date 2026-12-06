<?php

namespace App\Support;

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use App\Models\Batch;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ActivityLogBackfill
{
    /**
     * Rebuild historical activity from existing records when the log is empty or sparse.
     *
     * @return array{created: int, skipped: bool}
     */
    public static function run(bool $onlyIfEmpty = true): array
    {
        if ($onlyIfEmpty && ActivityLog::query()->exists()) {
            return ['created' => 0, 'skipped' => true];
        }

        $created = 0;

        DB::transaction(function () use (&$created): void {
            ActivityLogger::withoutAuditing(function () use (&$created): void {
                foreach (Course::query()->orderBy('id')->cursor() as $course) {
                    self::insert(
                        ActivityAction::CourseCreated,
                        'course',
                        (string) $course->id,
                        (string) $course->title,
                        $course->created_at,
                        $course->instructor_id,
                    );
                    $created++;
                }

                foreach (Batch::query()->orderBy('id')->cursor() as $batch) {
                    self::insert(
                        ActivityAction::BatchCreated,
                        'batch',
                        (string) $batch->id,
                        (string) $batch->name,
                        $batch->created_at,
                    );
                    $created++;
                }

                foreach (Enrollment::query()->with(['user:id,name', 'course:id,title'])->orderBy('id')->cursor() as $enrollment) {
                    self::insert(
                        ActivityAction::EnrollmentCreated,
                        'course',
                        (string) $enrollment->course_id,
                        trim(($enrollment->user?->name ?? 'user').' · '.($enrollment->course?->title ?? 'course')),
                        $enrollment->created_at,
                        $enrollment->user_id,
                        [
                            'student_id' => $enrollment->user_id,
                            'student_name' => $enrollment->user?->name,
                            'status' => $enrollment->status?->value,
                            'backfilled' => true,
                        ],
                    );
                    $created++;
                }

                foreach (Certificate::query()->whereNotNull('published_at')->with(['user:id,name', 'course:id,title'])->orderBy('id')->cursor() as $certificate) {
                    self::insert(
                        ActivityAction::CertificatesPublished,
                        'course',
                        (string) $certificate->course_id,
                        trim(($certificate->user?->name ?? 'learner').' · '.($certificate->course?->title ?? 'course')),
                        $certificate->published_at,
                        null,
                        [
                            'certificate_id' => $certificate->id,
                            'student_id' => $certificate->user_id,
                            'backfilled' => true,
                        ],
                    );
                    $created++;
                }

                foreach (Certificate::query()->where('show_on_graduates', false)->whereNotNull('published_at')->with(['user:id,name', 'course:id,title'])->orderBy('id')->cursor() as $certificate) {
                    self::insert(
                        ActivityAction::CertificateGraduatesVisibilityUpdated,
                        'course',
                        (string) $certificate->course_id,
                        trim(($certificate->user?->name ?? 'learner').' · '.($certificate->course?->title ?? 'course')),
                        $certificate->updated_at,
                        null,
                        [
                            'certificate_id' => $certificate->id,
                            'show_on_graduates' => false,
                            'backfilled' => true,
                        ],
                    );
                    $created++;
                }

                foreach (DB::table('site_items')->orderBy('id')->cursor() as $item) {
                    $label = (string) ($item->title_en ?: $item->title_ar ?: $item->section);
                    self::insert(
                        ActivityAction::SiteItemCreated,
                        'section',
                        (string) $item->section,
                        $label,
                        $item->created_at,
                        null,
                        [
                            'item_id' => $item->id,
                            'backfilled' => true,
                        ],
                    );
                    $created++;
                }
            });
        });

        return ['created' => $created, 'skipped' => false];
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    private static function insert(
        ActivityAction $action,
        string $targetType,
        string $targetKey,
        string $targetLabel,
        mixed $at,
        ?int $userId = null,
        array $properties = [],
    ): void {
        $timestamp = $at instanceof Carbon ? $at : Carbon::parse($at ?? now());

        ActivityLog::query()->create([
            'user_id' => $userId,
            'action' => $action,
            'target_type' => $targetType,
            'target_key' => $targetKey,
            'target_label' => $targetLabel,
            'properties' => $properties === [] ? ['backfilled' => true] : $properties,
            'ip_address' => null,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);
    }
}
