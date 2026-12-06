<?php

namespace Tests\Feature\Admin;

use App\Enums\ActivityAction;
use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Models\ActivityLog;
use App\Models\AttendanceRecord;
use App\Models\Batch;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\StudentProfile;
use App\Models\User;
use App\Support\AcademicId;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class LearnerProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_learner_profile_with_academic_id_and_enrollments(): void
    {
        $admin = User::factory()->admin()->create();
        $learner = User::factory()->student()->create(['name' => 'Nour Hassan']);
        $course = Course::factory()->paid()->create(['title' => 'Clinical Chemistry']);
        $batch = Batch::createNext($course->id, 'Profile Batch');

        StudentProfile::query()->create([
            'user_id' => $learner->id,
            'academic_id' => 'VA-2026-000042',
            'affiliation' => 'Cairo University',
            'country' => 'Egypt',
            'governorate' => 'Cairo',
            'date_of_birth' => '2000-05-15',
            'phone' => '+201000000042',
            'batch_id' => $batch->id,
        ]);

        Enrollment::factory()->paid(9900)->create([
            'user_id' => $learner->id,
            'course_id' => $course->id,
            'created_at' => now()->subDays(3),
        ]);

        AttendanceRecord::factory()->create([
            'user_id' => $learner->id,
            'batch_id' => $batch->id,
            'session_date' => now()->subDays(2)->toDateString(),
            'status' => AttendanceStatus::Present,
        ]);
        AttendanceRecord::factory()->create([
            'user_id' => $learner->id,
            'batch_id' => $batch->id,
            'session_date' => now()->subDay()->toDateString(),
            'status' => AttendanceStatus::Absent,
        ]);

        Certificate::factory()->create([
            'user_id' => $learner->id,
            'course_id' => $course->id,
            'batch_id' => $batch->id,
            'published_at' => now()->subHour(),
        ]);

        $this->actingAs($admin)
            ->withSession(['locale' => 'en'])
            ->get(route('admin.learners.show', $learner))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Learners/Show')
                ->where('learner.name', 'Nour Hassan')
                ->where('learner.academic_id', 'VA-2026-000042')
                ->where('learner.governorate', 'Cairo')
                ->where('learner.country', 'Egypt')
                ->where('learner.date_of_birth', '2000-05-15')
                ->where('learner.phone', '+201000000042')
                ->where('learner.batch_name', 'Profile Batch')
                ->has('enrollments', 1)
                ->where('enrollments.0.course_title', 'Clinical Chemistry')
                ->where('enrollments.0.status', EnrollmentStatus::Active->value)
                ->where('enrollments.0.is_paid', true)
                ->has('attendance', 2)
                ->where('attendance.0.status', AttendanceStatus::Absent->value)
                ->where('attendance.1.status', AttendanceStatus::Present->value)
                ->has('certificates', 1)
                ->where('certificates.0.is_published', true)
                ->has('activityLogs')
                ->where('translations', function ($translations) {
                    $items = $translations instanceof Collection
                        ? $translations->all()
                        : (array) $translations;

                    return ($items['admin.learners.col.academic_id'] ?? null) === 'Serial number'
                        && ($items['admin.learners.col.governorate'] ?? null) === 'Governorate'
                        && ($items['admin.learners.section.attendance'] ?? null) === 'Attendance records'
                        && ($items['portal.learners'] ?? null) === 'Learners';
                }));
    }

    public function test_learners_listing_can_search_by_serial_number(): void
    {
        $admin = User::factory()->admin()->create();

        $match = User::factory()->student()->create(['name' => 'Match Learner']);
        $other = User::factory()->student()->create(['name' => 'Other Learner']);

        StudentProfile::query()->create([
            'user_id' => $match->id,
            'academic_id' => 'VA-2026-000777',
        ]);
        StudentProfile::query()->create([
            'user_id' => $other->id,
            'academic_id' => 'VA-2026-000888',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.learners.index', ['search' => '000777']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Learners/Index')
                ->has('learners.data', 1)
                ->where('filters.search', '000777')
                ->where('learners.data.0.name', 'Match Learner')
                ->where('learners.data.0.academic_id', 'VA-2026-000777'));
    }

    public function test_learners_listing_unified_search_matches_name_and_email(): void
    {
        $admin = User::factory()->admin()->create();
        $match = User::factory()->student()->create([
            'name' => 'Nour Hassan',
            'email' => 'nour.hassan@example.com',
        ]);
        User::factory()->student()->create([
            'name' => 'Omar Ali',
            'email' => 'omar.ali@example.com',
        ]);
        StudentProfile::query()->create(['user_id' => $match->id, 'academic_id' => 'VA-2026-000301']);

        $this->actingAs($admin)
            ->get(route('admin.learners.index', ['search' => 'Nour']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('learners.data', 1)
                ->where('filters.search', 'Nour')
                ->where('learners.data.0.name', 'Nour Hassan'));

        $this->actingAs($admin)
            ->get(route('admin.learners.index', ['search' => 'nour.hassan']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('learners.data', 1)
                ->where('filters.search', 'nour.hassan')
                ->where('learners.data.0.email', 'nour.hassan@example.com'));
    }

    public function test_learners_listing_unified_search_matches_phone(): void
    {
        $admin = User::factory()->admin()->create();
        $match = User::factory()->student()->create(['name' => 'Phone Match']);
        $match->studentProfile()->create([
            'academic_id' => 'VA-2026-000111',
            'phone' => '+201111111111',
        ]);
        $other = User::factory()->student()->create(['name' => 'Other Phone']);
        $other->studentProfile()->create([
            'academic_id' => 'VA-2026-000222',
            'phone' => '+202222222222',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.learners.index', ['search' => '111111']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Learners/Index')
                ->has('learners.data', 1)
                ->where('filters.search', '111111')
                ->where('learners.data.0.name', 'Phone Match'));
    }

    public function test_learner_profile_assigns_academic_id_when_missing(): void
    {
        $admin = User::factory()->admin()->create();
        $learner = User::factory()->student()->create();

        StudentProfile::query()->create([
            'user_id' => $learner->id,
            'academic_id' => null,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.learners.show', $learner))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('learner.academic_id', function ($value) {
                    return is_string($value) && preg_match('/^VA-\d{4}-\d{6}$/', $value) === 1;
                }));

        $this->assertNotNull($learner->studentProfile()->value('academic_id'));
        $this->assertTrue(str_starts_with((string) $learner->studentProfile()->value('academic_id'), 'VA-'));
    }

    public function test_academic_id_generator_creates_unique_values(): void
    {
        $first = AcademicId::next();
        StudentProfile::query()->create([
            'user_id' => User::factory()->student()->create()->id,
            'academic_id' => $first,
        ]);

        $second = AcademicId::next();

        $this->assertNotSame($first, $second);
        $this->assertMatchesRegularExpression('/^VA-\d{4}-\d{6}$/', $first);
        $this->assertMatchesRegularExpression('/^VA-\d{4}-\d{6}$/', $second);
    }

    public function test_admin_can_manually_mark_enrollment_as_paid_from_learner_profile(): void
    {
        $admin = User::factory()->admin()->create();
        $learner = User::factory()->student()->create(['name' => 'Unpaid Profile Learner']);
        $course = Course::factory()->paid()->create([
            'title' => 'Paid Lab Course',
            'price_cents' => 99000,
        ]);

        StudentProfile::query()->create([
            'user_id' => $learner->id,
            'academic_id' => 'VA-2026-000555',
        ]);

        $enrollment = Enrollment::factory()->create([
            'user_id' => $learner->id,
            'course_id' => $course->id,
            'status' => EnrollmentStatus::Completed,
            'amount_paid_cents' => 0,
            'paid_at' => null,
            'payment_reference' => null,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.learners.show', $learner))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Learners/Show')
                ->where('enrollments.0.can_mark_paid', true)
                ->where('enrollments.0.is_paid', false)
                ->where('enrollments.0.suggested_amount', 990));

        $this->actingAs($admin)
            ->from(route('admin.learners.show', $learner))
            ->post(route('admin.enrollments.mark-paid', $enrollment), [
                'amount' => 990,
                'paid_at' => now()->subDay()->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect(route('admin.learners.show', $learner));

        $enrollment->refresh();

        $this->assertSame(99000, $enrollment->amount_paid_cents);
        $this->assertNotNull($enrollment->paid_at);
        $this->assertSame(EnrollmentStatus::Completed, $enrollment->status);
        $this->assertNotNull($enrollment->payment_reference);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => ActivityAction::EnrollmentPaymentMarked->value,
            'target_key' => (string) $enrollment->id,
        ]);

        $this->assertSame(
            1,
            ActivityLog::query()
                ->where('action', ActivityAction::EnrollmentPaymentMarked->value)
                ->where('target_key', (string) $enrollment->id)
                ->count(),
        );

        $this->actingAs($admin)
            ->get(route('admin.learners.show', $learner))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('enrollments.0.is_paid', true)
                ->where('enrollments.0.can_mark_paid', false)
                ->where('enrollments.0.can_revoke_paid', true));

        $this->actingAs($admin)
            ->from(route('admin.learners.show', $learner))
            ->post(route('admin.enrollments.revoke-paid', $enrollment), [
                'note' => 'refund',
            ])
            ->assertRedirect(route('admin.learners.show', $learner));

        $enrollment->refresh();
        $this->assertSame(0, $enrollment->amount_paid_cents);
        $this->assertNull($enrollment->paid_at);
        $this->assertSame('refund', $enrollment->payment_revocation_note);
        $this->assertNotNull($enrollment->payment_revoked_at);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => ActivityAction::EnrollmentPaymentRevoked->value,
            'target_key' => (string) $enrollment->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.learners.show', $learner))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('enrollments.0.is_paid', false)
                ->where('enrollments.0.can_mark_paid', true)
                ->where('enrollments.0.can_revoke_paid', false)
                ->where('enrollments.0.payment_revocation_note', 'refund'));
    }
}
