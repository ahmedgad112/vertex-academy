<?php

use App\Http\Controllers\Admin\ActivityLogController as AdminActivityLogController;
use App\Http\Controllers\Admin\AttendanceController as AdminAttendanceController;
use App\Http\Controllers\Admin\BatchController as AdminBatchController;
use App\Http\Controllers\Admin\CertificateController as AdminCertificateController;
use App\Http\Controllers\Admin\CertificateDesignController as AdminCertificateDesignController;
use App\Http\Controllers\Admin\ContactMessageController as AdminContactMessageController;
use App\Http\Controllers\Admin\CourseController as AdminCourseController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EmailController as AdminEmailController;
use App\Http\Controllers\Admin\FinanceController as AdminFinanceController;
use App\Http\Controllers\Admin\ImpersonationController as AdminImpersonationController;
use App\Http\Controllers\Admin\InstructorRequestController as AdminInstructorRequestController;
use App\Http\Controllers\Admin\JobTitleController as AdminJobTitleController;
use App\Http\Controllers\Admin\LearnerController as AdminLearnerController;
use App\Http\Controllers\Admin\MailLogController as AdminMailLogController;
use App\Http\Controllers\Admin\ProgramController as AdminProgramController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\RoleController as AdminRoleController;
use App\Http\Controllers\Admin\SchoolController as AdminSchoolController;
use App\Http\Controllers\Admin\SiteContentController as AdminSiteContentController;
use App\Http\Controllers\Admin\SiteItemController as AdminSiteItemController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\CertificateDesignFileController;
use App\Http\Controllers\ContactMessageSubmitController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\GraduateController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Instructor\AttendanceController as InstructorAttendanceController;
use App\Http\Controllers\Instructor\CourseController as InstructorCourseController;
use App\Http\Controllers\Instructor\CourseWeekController as InstructorCourseWeekController;
use App\Http\Controllers\Instructor\DashboardController as InstructorDashboardController;
use App\Http\Controllers\Instructor\LectureController as InstructorLectureController;
use App\Http\Controllers\Instructor\LectureMaterialController as InstructorLectureMaterialController;
use App\Http\Controllers\Instructor\ProfileController as InstructorProfileController;
use App\Http\Controllers\LeaveImpersonationController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MaterialFileController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfilePhotoController;
use App\Http\Controllers\SchoolController;
use App\Http\Controllers\SitePageController;
use App\Http\Controllers\Student\AttendanceController as StudentAttendanceController;
use App\Http\Controllers\Student\CertificateController as StudentCertificateController;
use App\Http\Controllers\Student\CourseCatalogController;
use App\Http\Controllers\Student\CourseCertificateController as StudentCourseCertificateController;
use App\Http\Controllers\Student\CourseLearningController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Student\EnrollmentController;
use App\Http\Controllers\Student\LibraryController;
use App\Http\Controllers\Student\ProfileController as StudentProfileController;
use App\Http\Controllers\Student\ProfileReminderController as StudentProfileReminderController;
use App\Http\Controllers\Student\StudentPhotoController;
use App\Http\Controllers\StudentCertificatesController;
use App\Support\Portal;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::post('/locale/{locale}', [LocaleController::class, 'update'])
    ->name('locale.update');

Route::get('/graduates', [GraduateController::class, 'index'])->name('graduates.index');
Route::get('/graduates/{token}', [GraduateController::class, 'show'])
    ->where('token', '[A-Za-z0-9]{32,64}')
    ->middleware('throttle:60,1')
    ->name('graduates.show');

Route::get('/certificates/student/{token}', StudentCertificatesController::class)
    ->where('token', '[A-Za-z0-9]{32,64}')
    ->middleware('throttle:60,1')
    ->name('certificates.student');

Route::get('/schools', [SchoolController::class, 'index'])->name('schools.index');
Route::get('/schools/{school}', [SchoolController::class, 'show'])->name('schools.show');
Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
Route::get('/courses/{course:slug}', [CourseController::class, 'show'])->name('courses.show');

Route::controller(SitePageController::class)->group(function () {
    Route::get('/about', 'about')->name('about');
    Route::get('/webinars', 'webinars')->name('webinars');
    Route::get('/leadership', 'leadership')->name('leadership');
    Route::get('/leadership/{person}', 'person')->whereNumber('person')->name('leadership.show');
    Route::get('/experience', 'experience')->name('experience');
    Route::get('/news', 'news')->name('news');
    Route::get('/contact', 'contact')->name('contact');
    Route::post('/contact', [ContactMessageSubmitController::class, 'store'])->middleware('throttle:5,10')->name('contact.store');
    Route::get('/faq', 'faq')->name('faq');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        return redirect()->route(Portal::homeRoute(auth()->user()));
    })->name('dashboard');

    Route::post('/impersonation/leave', LeaveImpersonationController::class)->name('impersonation.leave');

    Route::get('/materials/{material}', MaterialFileController::class)->name('materials.show');
    Route::get('/certificate-designs/{design}/file', CertificateDesignFileController::class)->name('certificate-designs.file');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/profile/photo', [ProfilePhotoController::class, 'store'])->name('profile.photo.store');
    Route::delete('/profile/photo', [ProfilePhotoController::class, 'destroy'])->name('profile.photo.destroy');

    Route::middleware(['role:learner', 'permission:access_student_portal'])
        ->prefix('student')
        ->name('student.')
        ->group(function () {
            Route::get('/', StudentDashboardController::class)->name('dashboard');

            Route::middleware('permission:update_own_profile')->group(function () {
                Route::get('/profile', [StudentProfileController::class, 'edit'])->name('profile.edit');
                Route::patch('/profile', [StudentProfileController::class, 'update'])->name('profile.update');
                Route::get('/profile/documents/{document}', [StudentProfileController::class, 'document'])
                    ->whereIn('document', ['id', 'certificate'])
                    ->name('profile.document');
                Route::post('/profile/photo', [StudentPhotoController::class, 'store'])->name('profile.photo.store');
                Route::delete('/profile/photo', [StudentPhotoController::class, 'destroy'])->name('profile.photo.destroy');
                Route::delete('/profile/reminder', [StudentProfileReminderController::class, 'destroy'])->name('profile.reminder.dismiss');
            });

            Route::middleware('permission:enroll_in_programs')->group(function () {
                Route::get('/courses', [CourseCatalogController::class, 'index'])->name('courses.index');
                Route::get('/courses/{course:slug}', [CourseCatalogController::class, 'show'])->name('courses.show');
                Route::post('/courses/{course:slug}/enroll', [EnrollmentController::class, 'store'])->name('courses.enroll');
                Route::get('/courses/{course:slug}/checkout', [EnrollmentController::class, 'checkout'])->name('courses.checkout');
                Route::post('/courses/{course:slug}/pay', [EnrollmentController::class, 'pay'])->name('courses.pay');
            });

            Route::middleware('permission:access_library')->group(function () {
                Route::get('/library', LibraryController::class)->name('library');
                Route::get('/attendance', StudentAttendanceController::class)->name('attendance');
                Route::get('/certificates', [StudentCertificateController::class, 'index'])->name('certificates.index');
                Route::get('/courses/{course:slug}/learn', CourseLearningController::class)->name('courses.learn');
                Route::get('/courses/{course:slug}/certificate', [StudentCourseCertificateController::class, 'show'])->name('courses.certificate');
                Route::get('/courses/{course:slug}/certificate/pdf', [StudentCourseCertificateController::class, 'pdf'])->name('courses.certificate.pdf');
            });
        });

    Route::middleware(['role:instructor', 'permission:access_instructor_portal'])
        ->prefix('instructor')
        ->name('instructor.')
        ->group(function () {
            Route::get('/', InstructorDashboardController::class)->name('dashboard');

            Route::middleware('permission:update_own_profile')->group(function () {
                Route::get('/profile', [InstructorProfileController::class, 'edit'])->name('profile.edit');
                Route::patch('/profile', [InstructorProfileController::class, 'update'])->name('profile.update');
                Route::get('/profile/documents/{document}', [InstructorProfileController::class, 'document'])
                    ->whereIn('document', ['id', 'certificate'])
                    ->name('profile.document');
                Route::post('/profile/photo', [ProfilePhotoController::class, 'store'])->name('profile.photo.store');
                Route::delete('/profile/photo', [ProfilePhotoController::class, 'destroy'])->name('profile.photo.destroy');
            });

            Route::middleware('permission:manage_own_courses')->group(function () {
                Route::get('/courses', [InstructorCourseController::class, 'index'])->name('courses.index');
                Route::get('/courses/{course}', [InstructorCourseController::class, 'show'])->name('courses.show');

                Route::post('/courses/{course}/weeks', [InstructorCourseWeekController::class, 'store'])->name('weeks.store');
                Route::patch('/weeks/{week}', [InstructorCourseWeekController::class, 'update'])->name('weeks.update');
                Route::delete('/weeks/{week}', [InstructorCourseWeekController::class, 'destroy'])->name('weeks.destroy');

                Route::post('/weeks/{week}/lectures', [InstructorLectureController::class, 'store'])->name('lectures.store');
                Route::patch('/lectures/{lecture}', [InstructorLectureController::class, 'update'])->name('lectures.update');
                Route::delete('/lectures/{lecture}', [InstructorLectureController::class, 'destroy'])->name('lectures.destroy');

                Route::post('/lectures/{lecture}/materials', [InstructorLectureMaterialController::class, 'store'])->name('materials.store');
                Route::delete('/materials/{material}', [InstructorLectureMaterialController::class, 'destroy'])->name('materials.destroy');
            });

            Route::middleware('permission:manage_own_sessions')->group(function () {
                Route::get('/courses/{course}/attendance', [InstructorAttendanceController::class, 'index'])->name('attendance.index');
                Route::get('/batches/{batch}/attendance', [InstructorAttendanceController::class, 'show'])->name('attendance.show');
                Route::post('/batches/{batch}/attendance', [InstructorAttendanceController::class, 'store'])->name('attendance.store');
                Route::patch('/batches/{batch}/attendance/record', [InstructorAttendanceController::class, 'upsert'])->name('attendance.upsert');
            });
        });

    Route::middleware(['role:admin', 'permission:access_admin_portal'])
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('/', AdminDashboardController::class)->name('dashboard');

            Route::get('/finances', [AdminFinanceController::class, 'index'])
                ->middleware('permission:view_finances')
                ->name('finances.index');

            Route::middleware('permission:view_reports')->group(function () {
                Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
                Route::get('/reports/{section}', [AdminReportController::class, 'show'])->name('reports.show')->where('section', '[a-zA-Z0-9\-]+');
            });

            Route::post('/enrollments/{enrollment}/mark-paid', [AdminFinanceController::class, 'markPaid'])
                ->middleware('permission:manage_payments')
                ->name('enrollments.mark-paid');
            Route::post('/enrollments/{enrollment}/revoke-paid', [AdminFinanceController::class, 'revokePaid'])
                ->middleware('permission:manage_payments')
                ->name('enrollments.revoke-paid');
            Route::post('/courses/{course}/enrollments/mark-paid-bulk', [AdminFinanceController::class, 'markPaidBulk'])
                ->middleware('permission:manage_payments')
                ->name('enrollments.mark-paid-bulk');
            Route::post('/courses/{course}/enrollments/revoke-paid-bulk', [AdminFinanceController::class, 'revokePaidBulk'])
                ->middleware('permission:manage_payments')
                ->name('enrollments.revoke-paid-bulk');

            Route::middleware('permission:view_users')->group(function () {
                Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
            });

            Route::middleware('permission:view_learners')->group(function () {
                Route::get('/learners', [AdminLearnerController::class, 'index'])->name('learners.index');
            });

            Route::middleware('permission:view_applicants')->group(function () {
                Route::get('/users/applicants', [AdminUserController::class, 'applicants'])->name('users.applicants');
                Route::get('/users/applicants/courses/{course}', [AdminUserController::class, 'courseApplicants'])->name('users.applicants.course');
            });

            Route::middleware('permission:manage_roles')->group(function () {
                Route::get('/roles', [AdminRoleController::class, 'index'])->name('roles.index');
                Route::post('/roles', [AdminRoleController::class, 'store'])->name('roles.store');
                Route::patch('/roles/{role}/permissions', [AdminRoleController::class, 'updatePermissions'])->name('roles.permissions.update');
            });

            Route::post('/users/{user}/impersonate', [AdminImpersonationController::class, 'store'])
                ->middleware('permission:impersonate_users')
                ->name('users.impersonate');

            Route::middleware('permission:create_users')->group(function () {
                Route::get('/users/create', [AdminUserController::class, 'create'])->name('users.create');
                Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
                Route::get('/learners/create', [AdminLearnerController::class, 'create'])->name('learners.create');
                Route::post('/learners', [AdminLearnerController::class, 'store'])->name('learners.store');
            });

            Route::middleware('permission:update_users')->group(function () {
                Route::get('/users/{user}/edit', [AdminUserController::class, 'edit'])->name('users.edit');
                Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
                Route::get('/learners/{user}/edit', [AdminLearnerController::class, 'edit'])->name('learners.edit');
                Route::put('/learners/{user}', [AdminLearnerController::class, 'update'])->name('learners.update');
            });

            Route::middleware('permission:manage_job_titles')->group(function () {
                Route::get('/job-titles', [AdminJobTitleController::class, 'index'])->name('job-titles.index');
                Route::post('/job-titles', [AdminJobTitleController::class, 'store'])->name('job-titles.store');
                Route::put('/job-titles/{jobTitle}', [AdminJobTitleController::class, 'update'])->name('job-titles.update');
                Route::patch('/job-titles/{jobTitle}/visibility', [AdminJobTitleController::class, 'toggle'])->name('job-titles.toggle');
                Route::patch('/job-titles/{jobTitle}/move', [AdminJobTitleController::class, 'move'])->name('job-titles.move');
                Route::delete('/job-titles/{jobTitle}', [AdminJobTitleController::class, 'destroy'])->name('job-titles.destroy');
            });

            Route::middleware('permission:send_emails')->group(function () {
                Route::get('/emails', [AdminEmailController::class, 'index'])->name('emails.index');
                Route::get('/emails/recipients', [AdminEmailController::class, 'recipients'])->name('emails.recipients');
                Route::post('/emails', [AdminEmailController::class, 'store'])->middleware('throttle:10,1')->name('emails.store');
                Route::get('/emails/{adminEmail}/sent-to', [AdminEmailController::class, 'sentTo'])->name('emails.sent-to');
                Route::delete('/emails/history', [AdminEmailController::class, 'clear'])->name('emails.clear');
                Route::delete('/emails/{adminEmail}', [AdminEmailController::class, 'destroy'])->name('emails.destroy');
                Route::post('/emails/templates', [AdminEmailController::class, 'storeTemplate'])->name('emails.templates.store');
                Route::delete('/emails/templates/{emailTemplate}', [AdminEmailController::class, 'destroyTemplate'])->name('emails.templates.destroy');
            });

            Route::middleware('permission:manage_messages')->group(function () {
                Route::get('/messages', [AdminContactMessageController::class, 'index'])->name('messages.index');
                Route::patch('/messages/{contactMessage}/read', [AdminContactMessageController::class, 'markRead'])->name('messages.read');
                Route::post('/messages/{contactMessage}/reply', [AdminContactMessageController::class, 'reply'])->middleware('throttle:20,1')->name('messages.reply');
                Route::delete('/messages/{contactMessage}', [AdminContactMessageController::class, 'destroy'])->name('messages.destroy');
            });

            Route::middleware('permission:manage_instructor_requests')->group(function () {
                Route::get('/instructor-requests', [AdminInstructorRequestController::class, 'index'])->name('instructor-requests.index');
                Route::patch('/instructor-requests/{instructorProfile}/approve', [AdminInstructorRequestController::class, 'approve'])->name('instructor-requests.approve');
                Route::patch('/instructor-requests/{instructorProfile}/reject', [AdminInstructorRequestController::class, 'reject'])->name('instructor-requests.reject');
            });

            Route::middleware('permission:delete_users')->group(function () {
                Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');
                Route::delete('/learners/{user}', [AdminLearnerController::class, 'destroy'])->name('learners.destroy');
            });

            Route::get('/learners/{user}', [AdminLearnerController::class, 'show'])
                ->middleware('permission:view_learners')
                ->name('learners.show');

            Route::middleware('permission:view_users')->group(function () {
                Route::get('/users/{user}/documents/{document}', [AdminInstructorRequestController::class, 'document'])
                    ->whereIn('document', ['id', 'certificate'])
                    ->name('users.document');
            });

            Route::middleware('permission:manage_courses')->group(function () {
                Route::get('/courses', [AdminCourseController::class, 'index'])->name('courses.index');
                Route::get('/courses/create', [AdminCourseController::class, 'create'])->name('courses.create');
                Route::post('/courses', [AdminCourseController::class, 'store'])->name('courses.store');
                Route::get('/courses/{course}', [AdminCourseController::class, 'show'])->name('courses.show');
                Route::post('/courses/{course}/enrollments', [AdminCourseController::class, 'enroll'])->name('courses.enroll');
                Route::delete('/courses/{course}/enrollments/{user}', [AdminCourseController::class, 'unenroll'])
                    ->name('courses.unenroll');
                Route::get('/courses/{course}/edit', [AdminCourseController::class, 'edit'])->name('courses.edit');
                Route::put('/courses/{course}', [AdminCourseController::class, 'update'])->name('courses.update');
                Route::delete('/courses/{course}', [AdminCourseController::class, 'destroy'])->name('courses.destroy');
                // Weeks, lectures and files of a course. They reuse the instructor controllers; the policy lets an admin manage every week.
                Route::post('/courses/{course}/weeks', [InstructorCourseWeekController::class, 'store'])->name('weeks.store');
                Route::patch('/weeks/{week}', [InstructorCourseWeekController::class, 'update'])->name('weeks.update');
                Route::delete('/weeks/{week}', [InstructorCourseWeekController::class, 'destroy'])->name('weeks.destroy');
                Route::post('/weeks/{week}/lectures', [InstructorLectureController::class, 'store'])->name('lectures.store');
                Route::patch('/lectures/{lecture}', [InstructorLectureController::class, 'update'])->name('lectures.update');
                Route::delete('/lectures/{lecture}', [InstructorLectureController::class, 'destroy'])->name('lectures.destroy');
                Route::post('/lectures/{lecture}/materials', [InstructorLectureMaterialController::class, 'store'])->name('materials.store');
                Route::delete('/materials/{material}', [InstructorLectureMaterialController::class, 'destroy'])->name('materials.destroy');
            });

            Route::middleware('permission:manage_batches')->group(function () {
                Route::get('/batches', [AdminBatchController::class, 'index'])->name('batches.index');
                Route::get('/batches/create', [AdminBatchController::class, 'create'])->name('batches.create');
                Route::post('/batches', [AdminBatchController::class, 'store'])->name('batches.store');
                Route::get('/batches/{batch}', [AdminBatchController::class, 'show'])->name('batches.show');
                Route::get('/batches/{batch}/edit', [AdminBatchController::class, 'edit'])->name('batches.edit');
                Route::put('/batches/{batch}', [AdminBatchController::class, 'update'])->name('batches.update');
                Route::get('/batches/{batch}/delete', [AdminBatchController::class, 'confirmDestroy'])->name('batches.delete');
                Route::delete('/batches/{batch}', [AdminBatchController::class, 'destroy'])->name('batches.destroy');
                Route::post('/batches/{batch}/students', [AdminBatchController::class, 'addStudent'])->name('batches.students.store');
                Route::get('/batches/{batch}/attendance', [AdminAttendanceController::class, 'show'])->name('batches.attendance');
                Route::get('/batches/{batch}/attendance/students/{user}', [AdminAttendanceController::class, 'student'])->name('batches.attendance.student');
            });

            Route::middleware('permission:manage_certificates')->prefix('certificates')->name('certificates.')->group(function () {
                Route::get('/', [AdminCertificateController::class, 'index'])->name('index');
                Route::post('/', [AdminCertificateController::class, 'generate'])->name('generate');
                Route::get('/print', [AdminCertificateController::class, 'print'])->name('print');
                Route::post('/designs', [AdminCertificateDesignController::class, 'store'])->name('designs.store');
                Route::get('/designs/{design}', [AdminCertificateDesignController::class, 'edit'])->name('designs.edit');
                Route::patch('/designs/{design}/layout', [AdminCertificateDesignController::class, 'updateLayout'])->name('designs.layout.update');
                Route::delete('/designs/{design}', [AdminCertificateDesignController::class, 'destroy'])->name('designs.destroy');
            });

            Route::post('/courses/{course}/certificates', [AdminCertificateController::class, 'generateForCourse'])
                ->middleware('permission:manage_certificates')
                ->name('courses.certificates.generate');

            Route::post('/courses/{course}/certificates/learners', [AdminCertificateController::class, 'generateForCourseLearner'])
                ->middleware('permission:manage_certificates')
                ->name('courses.certificates.generate-one');

            Route::patch('/courses/{course}/certificates/serial', [AdminCertificateController::class, 'setSerialForCourseLearner'])
                ->middleware('permission:manage_certificates')
                ->name('courses.certificates.serial');

            Route::post('/courses/{course}/certificates/publish', [AdminCertificateController::class, 'publishForCourse'])
                ->middleware('permission:manage_certificates')
                ->name('courses.certificates.publish');

            Route::post('/courses/{course}/certificates/unpublish', [AdminCertificateController::class, 'unpublishForCourse'])
                ->middleware('permission:manage_certificates')
                ->name('courses.certificates.unpublish');

            Route::post('/courses/{course}/certificates/graduates', [AdminCertificateController::class, 'updateGraduatesVisibilityForCourse'])
                ->middleware('permission:manage_certificates')
                ->name('courses.certificates.graduates');

            Route::get('/activity-logs', [AdminActivityLogController::class, 'index'])
                ->middleware('permission:view_activity_log')
                ->name('activity-logs.index');

            Route::get('/mail-log', [AdminMailLogController::class, 'index'])
                ->middleware('permission:view_mail_log')
                ->name('mail-log.index');

            Route::middleware('permission:manage_schools')->group(function () {
                Route::resource('schools', AdminSchoolController::class)->except('show');
                Route::patch('/schools/{school}/visibility', [AdminSchoolController::class, 'toggle'])->name('schools.toggle');
                Route::patch('/schools/{school}/move', [AdminSchoolController::class, 'move'])->name('schools.move');
            });

            Route::middleware('permission:manage_programs')->group(function () {
                Route::get('/schools/{school}/programs/create', [AdminProgramController::class, 'create'])->name('programs.create');
                Route::post('/schools/{school}/programs', [AdminProgramController::class, 'store'])->name('programs.store');
                Route::get('/programs/{program}/edit', [AdminProgramController::class, 'edit'])->name('programs.edit');
                Route::put('/programs/{program}', [AdminProgramController::class, 'update'])->name('programs.update');
                Route::delete('/programs/{program}', [AdminProgramController::class, 'destroy'])->name('programs.destroy');
                Route::patch('/programs/{program}/visibility', [AdminProgramController::class, 'toggle'])->name('programs.toggle');
                Route::patch('/programs/{program}/move', [AdminProgramController::class, 'move'])->name('programs.move');
            });

            Route::middleware('permission:manage_site_content')->prefix('site')->name('site.')->group(function () {
                Route::get('/', [AdminSiteContentController::class, 'index'])->name('index');
                Route::get('/texts', [AdminSiteContentController::class, 'editTexts'])->name('texts.edit');
                Route::put('/texts', [AdminSiteContentController::class, 'updateTexts'])->name('texts.update');
                Route::get('/photos', [AdminSiteContentController::class, 'editPhotos'])->name('photos.edit');
                Route::post('/photos/{slot}', [AdminSiteContentController::class, 'updatePhoto'])->name('photos.update');
                Route::delete('/photos/{slot}', [AdminSiteContentController::class, 'resetPhoto'])->name('photos.reset');
                Route::get('/wording', [AdminSiteContentController::class, 'editWording'])->name('wording.edit');
                Route::put('/wording', [AdminSiteContentController::class, 'updateWording'])->name('wording.update');
                Route::get('/seating', [AdminSiteContentController::class, 'editSeating'])->name('seating.edit');
                Route::put('/seating', [AdminSiteContentController::class, 'updateSeating'])->name('seating.update');
                Route::get('/sections/{section}', [AdminSiteItemController::class, 'index'])->name('items.index');
                Route::get('/sections/{section}/create', [AdminSiteItemController::class, 'create'])->name('items.create');
                Route::post('/sections/{section}', [AdminSiteItemController::class, 'store'])->name('items.store');
                Route::get('/items/{item}/edit', [AdminSiteItemController::class, 'edit'])->name('items.edit');
                Route::put('/items/{item}', [AdminSiteItemController::class, 'update'])->name('items.update');
                Route::delete('/items/{item}', [AdminSiteItemController::class, 'destroy'])->name('items.destroy');
                Route::patch('/items/{item}/visibility', [AdminSiteItemController::class, 'toggle'])->name('items.toggle');
                Route::patch('/items/{item}/move', [AdminSiteItemController::class, 'move'])->name('items.move');
            });
        });
});

require __DIR__.'/auth.php';
