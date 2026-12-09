<?php

namespace App\Providers;

use App\Enums\Permission;
use App\Models\Batch;
use App\Models\CertificateDesign;
use App\Models\Course;
use App\Models\CourseWeek;
use App\Models\JobTitle;
use App\Models\Lecture;
use App\Models\LectureMaterial;
use App\Models\Program;
use App\Models\Role;
use App\Models\School;
use App\Models\User;
use App\Observers\AuditingObserver;
use App\Support\ActivityEvents;
use App\Support\MailLogger;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        foreach (Permission::cases() as $permission) {
            Gate::define(
                $permission->value,
                fn (User $user): bool => $user->hasPermission($permission),
            );
        }

        $observer = AuditingObserver::class;

        foreach ([
            Course::class,
            Batch::class,
            User::class,
            Role::class,
            CertificateDesign::class,
            CourseWeek::class,
            Lecture::class,
            LectureMaterial::class,
            School::class,
            Program::class,
            JobTitle::class,
        ] as $model) {
            $model::observe($observer);
        }

        ActivityEvents::register();
        MailLogger::register();
    }
}
