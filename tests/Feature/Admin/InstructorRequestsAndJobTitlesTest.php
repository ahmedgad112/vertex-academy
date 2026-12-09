<?php

namespace Tests\Feature\Admin;

use App\Enums\InstructorRequestStatus;
use App\Models\InstructorProfile;
use App\Models\JobTitle;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InstructorRequestsAndJobTitlesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_pending_requests_and_can_accept_one(): void
    {
        $admin = User::factory()->admin()->create();
        $request = InstructorProfile::factory()->create();

        $this->actingAs($admin)
            ->get(route('admin.instructor-requests.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/InstructorRequests/Index')
                ->where('counts.pending', 1)
                ->where('requests.0.id', $request->id)
                ->where('pendingInstructorRequests', 1));

        $this->actingAs($admin)->patch(route('admin.instructor-requests.approve', $request))->assertRedirect();

        $request->refresh();
        $this->assertSame(InstructorRequestStatus::Approved, $request->status);
        $this->assertSame($admin->id, $request->reviewed_by);
        $this->assertTrue($request->user->is_active);
    }

    public function test_admin_can_decline_a_request_with_a_reason(): void
    {
        $admin = User::factory()->admin()->create();
        $request = InstructorProfile::factory()->create();

        $this->actingAs($admin)
            ->patch(route('admin.instructor-requests.reject', $request), ['note' => 'Missing licence'])
            ->assertRedirect();

        $request->refresh();
        $this->assertSame(InstructorRequestStatus::Rejected, $request->status);
        $this->assertSame('Missing licence', $request->review_note);
        $this->assertFalse($request->user->is_active);
    }

    public function test_uploaded_documents_are_private_to_admins_and_their_owner(): void
    {
        Storage::fake('local');
        $path = UploadedFile::fake()->create('id.pdf', 10, 'application/pdf')->store('enrolment/ids', 'local');
        $learner = User::factory()->student()->create();
        StudentProfile::query()->create(['user_id' => $learner->id, 'id_document_path' => $path]);
        $otherLearner = User::factory()->student()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.users.document', [$learner, 'id']))
            ->assertOk();

        $this->actingAs($learner)->get(route('student.profile.document', 'id'))->assertOk();
        $this->actingAs($otherLearner)->get(route('student.profile.document', 'id'))->assertNotFound();
        $this->actingAs($otherLearner)->get(route('admin.users.document', [$learner, 'id']))->assertRedirect();
    }

    public function test_admin_manages_the_job_titles_list(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.job-titles.store'), ['name_en' => 'Midwife', 'name_ar' => 'قابلة']);
        $title = JobTitle::query()->where('name_en', 'Midwife')->firstOrFail();

        $this->actingAs($admin)->put(route('admin.job-titles.update', $title), ['name_en' => 'Midwife (RN)', 'name_ar' => 'قابلة']);
        $this->assertSame('Midwife (RN)', $title->fresh()->name_en);

        $this->actingAs($admin)->patch(route('admin.job-titles.toggle', $title));
        $this->assertFalse($title->fresh()->is_active);

        $this->actingAs($admin)->delete(route('admin.job-titles.destroy', $title));
        $this->assertModelMissing($title);
    }

    public function test_a_job_title_in_use_is_hidden_instead_of_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $title = JobTitle::factory()->create();
        InstructorProfile::factory()->create(['job_title_id' => $title->id]);

        $this->actingAs($admin)->delete(route('admin.job-titles.destroy', $title));

        $this->assertModelExists($title);
        $this->assertFalse($title->fresh()->is_active);
    }

    public function test_reports_count_people_by_nationality_and_job_title(): void
    {
        $admin = User::factory()->admin()->create();
        $nurse = JobTitle::factory()->create(['name_en' => 'Nurse']);
        foreach (['Egypt', 'Egypt', 'Sudan'] as $nationality) {
            StudentProfile::query()->create([
                'user_id' => User::factory()->student()->create()->id,
                'nationality' => $nationality,
                'job_title_id' => $nurse->id,
            ]);
        }
        InstructorProfile::factory()->approved()->create(['nationality' => 'Egypt', 'job_title_id' => $nurse->id]);
        InstructorProfile::factory()->create(['nationality' => 'Jordan']);

        $this->actingAs($admin)
            ->get(route('admin.reports.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('people.nationalities.0.key', 'Egypt')
                ->where('people.nationalities.0.learners', 2)
                ->where('people.nationalities.0.instructors', 1)
                ->has('people.nationalities', 2)
                ->where('people.job_titles.0.label', 'Nurse')
                ->where('people.job_titles.0.total', 4));
    }
}
