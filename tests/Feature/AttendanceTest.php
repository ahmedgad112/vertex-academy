<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Models\AttendanceRecord;
use App\Models\Batch;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_instructor_can_save_batch_attendance_and_progress_updates(): void
    {
        $instructor = User::factory()->instructor()->create();
        $course = Course::factory()->create();
        $course->assignInstructors([$instructor->id]);
        $batch = Batch::factory()->withCourses($course)->create();

        $present = User::factory()->student()->create();
        $absent = User::factory()->student()->create();
        $late = User::factory()->student()->create();

        foreach ([$present, $absent, $late] as $student) {
            $student->studentProfile()->create(['batch_id' => $batch->id]);
            Enrollment::factory()->create([
                'user_id' => $student->id,
                'course_id' => $course->id,
                'status' => EnrollmentStatus::Active,
                'progress_percent' => 0,
            ]);
        }

        $this->actingAs($instructor)
            ->post(route('instructor.attendance.store', $batch), [
                'session_date' => '2026-12-01',
                'records' => [
                    ['user_id' => $present->id, 'status' => AttendanceStatus::Present->value],
                    ['user_id' => $absent->id, 'status' => AttendanceStatus::Absent->value],
                    ['user_id' => $late->id, 'status' => AttendanceStatus::Late->value],
                ],
            ])
            ->assertRedirect();

        $this->assertTrue(
            AttendanceRecord::query()
                ->where('user_id', $present->id)
                ->where('batch_id', $batch->id)
                ->whereDate('session_date', '2026-12-01')
                ->where('status', AttendanceStatus::Present)
                ->exists(),
        );

        $this->assertSame(100, Enrollment::query()->where('user_id', $present->id)->value('progress_percent'));
        $this->assertSame(0, Enrollment::query()->where('user_id', $absent->id)->value('progress_percent'));
        $this->assertSame(100, Enrollment::query()->where('user_id', $late->id)->value('progress_percent'));
        $this->assertSame(EnrollmentStatus::Completed, Enrollment::query()->where('user_id', $present->id)->first()->status);
        $this->assertSame(EnrollmentStatus::Active, Enrollment::query()->where('user_id', $absent->id)->first()->status);
    }

    public function test_progress_uses_attendance_ratio_across_sessions(): void
    {
        $instructor = User::factory()->instructor()->create();
        $course = Course::factory()->create();
        $course->assignInstructors([$instructor->id]);
        $batch = Batch::factory()->withCourses($course)->create();
        $student = User::factory()->student()->create();
        $student->studentProfile()->create(['batch_id' => $batch->id]);
        Enrollment::factory()->create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => EnrollmentStatus::Active,
            'progress_percent' => 0,
        ]);

        foreach (['2026-12-01' => AttendanceStatus::Present, '2026-12-02' => AttendanceStatus::Absent] as $date => $status) {
            $this->actingAs($instructor)
                ->post(route('instructor.attendance.store', $batch), [
                    'session_date' => $date,
                    'records' => [
                        ['user_id' => $student->id, 'status' => $status->value],
                    ],
                ])
                ->assertRedirect();
        }

        $this->assertSame(50, Enrollment::query()->where('user_id', $student->id)->value('progress_percent'));
        $this->assertSame(2, AttendanceRecord::query()->where('batch_id', $batch->id)->count());
    }

    public function test_unassigned_instructor_cannot_mark_attendance(): void
    {
        $instructor = User::factory()->instructor()->create();
        $other = User::factory()->instructor()->create();
        $course = Course::factory()->create();
        $course->assignInstructors([$other->id]);
        $batch = Batch::factory()->withCourses($course)->create();
        $student = User::factory()->student()->create();
        $student->studentProfile()->create(['batch_id' => $batch->id]);

        $this->actingAs($instructor)
            ->post(route('instructor.attendance.store', $batch), [
                'session_date' => '2026-12-01',
                'records' => [
                    ['user_id' => $student->id, 'status' => AttendanceStatus::Present->value],
                ],
            ])
            ->assertForbidden();
    }

    public function test_instructor_can_autosave_single_attendance_record(): void
    {
        $instructor = User::factory()->instructor()->create();
        $course = Course::factory()->create();
        $course->assignInstructors([$instructor->id]);
        $batch = Batch::factory()->withCourses($course)->create();
        $student = User::factory()->student()->create();
        $student->studentProfile()->create(['batch_id' => $batch->id]);
        Enrollment::factory()->create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => EnrollmentStatus::Active,
            'progress_percent' => 0,
        ]);

        $this->actingAs($instructor)
            ->patchJson(route('instructor.attendance.upsert', $batch), [
                'session_date' => '2026-12-03',
                'user_id' => $student->id,
                'status' => AttendanceStatus::Late->value,
            ])
            ->assertOk()
            ->assertJson([
                'saved' => 1,
                'user_id' => $student->id,
                'status' => AttendanceStatus::Late->value,
                'session_date' => '2026-12-03',
            ]);

        $this->assertTrue(
            AttendanceRecord::query()
                ->where('user_id', $student->id)
                ->where('batch_id', $batch->id)
                ->whereDate('session_date', '2026-12-03')
                ->where('status', AttendanceStatus::Late)
                ->exists(),
        );

        $this->assertSame(100, Enrollment::query()->where('user_id', $student->id)->value('progress_percent'));

        $this->actingAs($instructor)
            ->patchJson(route('instructor.attendance.upsert', $batch), [
                'session_date' => '2026-12-03',
                'user_id' => $student->id,
                'status' => AttendanceStatus::Absent->value,
            ])
            ->assertOk()
            ->assertJsonPath('status', AttendanceStatus::Absent->value);

        $this->assertSame(1, AttendanceRecord::query()->where('batch_id', $batch->id)->count());
        $this->assertSame(0, Enrollment::query()->where('user_id', $student->id)->value('progress_percent'));
    }

    public function test_student_can_view_own_attendance_summary(): void
    {
        $student = User::factory()->student()->create();
        $course = Course::factory()->create();
        $batch = Batch::factory()->withCourses($course)->create();
        $student->studentProfile()->create(['batch_id' => $batch->id]);
        Enrollment::factory()->create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'progress_percent' => 50,
        ]);
        AttendanceRecord::factory()->create([
            'user_id' => $student->id,
            'batch_id' => $batch->id,
            'session_date' => '2026-12-01',
            'status' => AttendanceStatus::Present,
        ]);
        AttendanceRecord::factory()->absent()->create([
            'user_id' => $student->id,
            'batch_id' => $batch->id,
            'session_date' => '2026-12-02',
        ]);

        $this->actingAs($student)
            ->get(route('student.attendance'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Student/Attendance/Index')
                ->where('summary.attended', 1)
                ->where('summary.total_sessions', 2)
                ->where('summary.absent', 1)
                ->has('records', 2));
    }

    public function test_admin_can_view_batch_attendance(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();
        $batch = Batch::factory()->withCourses($course)->create();
        $student = User::factory()->student()->create();
        $student->studentProfile()->create(['batch_id' => $batch->id]);
        AttendanceRecord::factory()->create([
            'user_id' => $student->id,
            'batch_id' => $batch->id,
            'session_date' => '2026-12-01',
            'status' => AttendanceStatus::Present,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.batches.attendance', $batch))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Attendance/Show')
                ->where('summary.sessions', 1)
                ->has('students', 1)
                ->where('students.0.attendance_percent', 100));
    }

    public function test_admin_can_view_student_attendance_profile_in_batch(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();
        $batch = Batch::factory()->withCourses($course)->create();
        $student = User::factory()->student()->create(['name' => 'Profile Student']);
        $student->studentProfile()->create(['batch_id' => $batch->id]);

        AttendanceRecord::factory()->create([
            'user_id' => $student->id,
            'batch_id' => $batch->id,
            'session_date' => '2026-12-01',
            'status' => AttendanceStatus::Present,
        ]);
        AttendanceRecord::factory()->create([
            'user_id' => $student->id,
            'batch_id' => $batch->id,
            'session_date' => '2026-12-02',
            'status' => AttendanceStatus::Absent,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.batches.attendance.student', [$batch, $student]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Attendance/Student')
                ->where('student.name', 'Profile Student')
                ->where('summary.total_sessions', 2)
                ->where('summary.attended', 1)
                ->where('summary.progress_percent', 50)
                ->has('records', 2));
    }

    public function test_admin_cannot_open_student_attendance_outside_batch(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();
        $batch = Batch::factory()->withCourses($course)->create();
        $outsider = User::factory()->student()->create();
        $outsider->studentProfile()->create(['batch_id' => null]);

        $this->actingAs($admin)
            ->get(route('admin.batches.attendance.student', [$batch, $outsider]))
            ->assertNotFound();
    }
}
