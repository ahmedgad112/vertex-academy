<?php

namespace App\Support;

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use App\Models\Batch;
use App\Models\CertificateDesign;
use App\Models\Course;
use App\Models\CourseWeek;
use App\Models\Enrollment;
use App\Models\JobTitle;
use App\Models\Lecture;
use App\Models\LectureMaterial;
use App\Models\Program;
use App\Models\Role;
use App\Models\School;
use App\Models\SiteItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ActivityLogger
{
    private static bool $quiet = false;

    /**
     * @param  array<string, mixed>  $properties
     */
    public static function record(
        ActivityAction $action,
        ?string $targetType = null,
        ?string $targetKey = null,
        ?string $targetLabel = null,
        array $properties = [],
        ?User $actor = null,
    ): ?ActivityLog {
        if (self::$quiet) {
            return null;
        }

        $user = $actor ?? Auth::user();

        return ActivityLog::query()->create([
            'user_id' => $user?->id,
            'action' => $action,
            'target_type' => $targetType,
            'target_key' => $targetKey,
            'target_label' => $targetLabel,
            'properties' => $properties === [] ? null : $properties,
            'ip_address' => request()->ip(),
        ]);
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public static function withoutAuditing(callable $callback): mixed
    {
        $previous = self::$quiet;
        self::$quiet = true;

        try {
            return $callback();
        } finally {
            self::$quiet = $previous;
        }
    }

    public static function isQuiet(): bool
    {
        return self::$quiet;
    }

    public static function auditModel(Model $model, string $event): ?ActivityLog
    {
        if (self::$quiet || ! Auth::check()) {
            return null;
        }

        $fields = $event === 'updated' ? self::changedFields($model) : [];

        if ($event === 'updated' && $fields === []) {
            return null;
        }

        $action = self::actionFor($model, $event);

        if ($model instanceof User && $event === 'updated' && Auth::id() === $model->getKey()) {
            $action = $fields === ['password'] ? ActivityAction::PasswordChanged : ActivityAction::ProfileUpdated;
        }

        if ($action === null) {
            return null;
        }

        return self::record(
            $action,
            self::typeFor($model),
            (string) $model->getKey(),
            self::labelFor($model),
            array_filter([
                'model' => $model::class,
                'event' => $event,
                'fields' => $fields,
            ]),
        );
    }

    /**
     * Names of the columns that changed in the last save, without bookkeeping and secret columns.
     *
     * @return list<string>
     */
    private static function changedFields(Model $model): array
    {
        $ignored = ['updated_at', 'created_at', 'remember_token', 'admin_password', 'two_factor_secret', 'two_factor_recovery_codes', 'certificate_token'];

        return array_values(array_diff(array_keys($model->getChanges()), $ignored));
    }

    private static function actionFor(Model $model, string $event): ?ActivityAction
    {
        $map = match (true) {
            $model instanceof Course => [
                'created' => ActivityAction::CourseCreated,
                'updated' => ActivityAction::CourseUpdated,
                'deleted' => ActivityAction::CourseDeleted,
            ],
            $model instanceof Batch => [
                'created' => ActivityAction::BatchCreated,
                'updated' => ActivityAction::BatchUpdated,
                'deleted' => ActivityAction::BatchDeleted,
            ],
            $model instanceof User => [
                'created' => ActivityAction::UserCreated,
                'updated' => ActivityAction::UserUpdated,
                'deleted' => ActivityAction::UserDeleted,
            ],
            $model instanceof Role => [
                'created' => ActivityAction::RoleCreated,
            ],
            $model instanceof Enrollment => [
                'created' => ActivityAction::EnrollmentCreated,
                'updated' => ActivityAction::EnrollmentUpdated,
            ],
            $model instanceof SiteItem => [
                'created' => ActivityAction::SiteItemCreated,
                'updated' => ActivityAction::SiteItemUpdated,
                'deleted' => ActivityAction::SiteItemDeleted,
            ],
            $model instanceof CertificateDesign => [
                'created' => ActivityAction::CertificateDesignCreated,
                'updated' => ActivityAction::CertificateDesignUpdated,
                'deleted' => ActivityAction::CertificateDesignDeleted,
            ],
            $model instanceof CourseWeek => [
                'created' => ActivityAction::WeekCreated,
                'updated' => ActivityAction::WeekUpdated,
                'deleted' => ActivityAction::WeekDeleted,
            ],
            $model instanceof Lecture => [
                'created' => ActivityAction::LectureCreated,
                'updated' => ActivityAction::LectureUpdated,
                'deleted' => ActivityAction::LectureDeleted,
            ],
            $model instanceof LectureMaterial => [
                'created' => ActivityAction::MaterialCreated,
                'deleted' => ActivityAction::MaterialDeleted,
            ],
            $model instanceof School => [
                'created' => ActivityAction::SchoolCreated,
                'updated' => ActivityAction::SchoolUpdated,
                'deleted' => ActivityAction::SchoolDeleted,
            ],
            $model instanceof JobTitle => [
                'created' => ActivityAction::JobTitleCreated,
                'updated' => ActivityAction::JobTitleUpdated,
                'deleted' => ActivityAction::JobTitleDeleted,
            ],
            $model instanceof Program => [
                'created' => ActivityAction::ProgramCreated,
                'updated' => ActivityAction::ProgramUpdated,
                'deleted' => ActivityAction::ProgramDeleted,
            ],
            default => [],
        };

        return $map[$event] ?? null;
    }

    private static function typeFor(Model $model): string
    {
        return match (true) {
            $model instanceof Course => 'course',
            $model instanceof Batch => 'batch',
            $model instanceof User => 'user',
            $model instanceof Role => 'role',
            $model instanceof Enrollment => 'enrollment',
            $model instanceof SiteItem => 'site_item',
            $model instanceof CertificateDesign => 'certificate_design',
            $model instanceof CourseWeek => 'week',
            $model instanceof Lecture => 'lecture',
            $model instanceof LectureMaterial => 'material',
            $model instanceof School => 'school',
            $model instanceof Program => 'program',
            $model instanceof JobTitle => 'job_title',
            default => strtolower(class_basename($model)),
        };
    }

    private static function labelFor(Model $model): string
    {
        return match (true) {
            $model instanceof Course => (string) $model->title,
            $model instanceof Batch => (string) $model->name,
            $model instanceof User => (string) $model->name,
            $model instanceof Role => (string) ($model->name ?? $model->key),
            $model instanceof Enrollment => (static function (Enrollment $enrollment): string {
                $enrollment->loadMissing(['user:id,name', 'course:id,title']);

                return trim(($enrollment->user?->name ?? 'user').' · '.($enrollment->course?->title ?? 'course'));
            })($model),
            $model instanceof SiteItem => (string) ($model->title_en ?: $model->title_ar ?: $model->section?->value),
            $model instanceof CertificateDesign => (string) ($model->name ?? ('#'.$model->getKey())),
            $model instanceof CourseWeek => (string) ($model->title ?? ('#'.$model->getKey())),
            $model instanceof Lecture => (string) ($model->title ?? ('#'.$model->getKey())),
            $model instanceof LectureMaterial => (string) ($model->original_name ?? $model->title ?? ('#'.$model->getKey())),
            $model instanceof School => (string) ($model->title_en ?: $model->title_ar ?: ('#'.$model->getKey())),
            $model instanceof Program => (string) ($model->title_en ?: $model->title_ar ?: ('#'.$model->getKey())),
            $model instanceof JobTitle => (string) ($model->name_en ?: $model->name_ar),
            default => class_basename($model).' #'.$model->getKey(),
        };
    }
}
