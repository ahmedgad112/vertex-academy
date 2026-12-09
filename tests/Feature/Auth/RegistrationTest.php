<?php

namespace Tests\Feature\Auth;

use App\Enums\InstructorRequestStatus;
use App\Enums\UserRole;
use App\Models\JobTitle;
use App\Models\User;
use App\Support\EnrolmentEmailCodes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function enrolData(array $overrides = []): array
    {
        $this->withSession([EnrolmentEmailCodes::SESSION_KEY => [
            'email' => $overrides['email'] ?? 'student@example.com',
            'expires_at' => now()->addHour()->getTimestamp(),
        ]]);

        return [
            'role' => 'learner',
            'name' => 'Test Student',
            'email' => 'student@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'id_passport' => 'p998877',
            'id_document' => UploadedFile::fake()->create('id.pdf', 300, 'application/pdf'),
            'nationality' => 'Sudan',
            'country' => 'Egypt',
            'phone' => '+201111111111',
            'job_title_id' => JobTitle::factory()->create()->id,
            'workplace' => 'Demo Hospital',
            'certificate' => UploadedFile::fake()->image('certificate.jpg'),
            'photo' => UploadedFile::fake()->image('me.jpg', 3000, 4000),
            ...$overrides,
        ];
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        JobTitle::factory()->create(['name_en' => 'Pharmacist']);
        JobTitle::factory()->inactive()->create(['name_en' => 'Old title']);

        $this->get('/register?as=instructor')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Auth/Register')
                ->where('countries.0.name', 'Egypt')
                ->where('initialRole', 'instructor')
                ->where('jobTitles', fn ($titles) => collect($titles)->pluck('label')->contains('Pharmacist')
                    && ! collect($titles)->pluck('label')->contains('Old title')));
    }

    public function test_new_learners_can_enrol_with_their_documents(): void
    {
        $response = $this->post('/register', $this->enrolData());

        $this->assertAuthenticated();
        $response->assertRedirect(route('student.dashboard', absolute: false));

        $user = User::query()->where('email', 'student@example.com')->firstOrFail();
        $profile = $user->studentProfile;

        $this->assertSame(UserRole::Learner, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertSame('P998877', $profile->id_passport);
        $this->assertSame('Sudan', $profile->nationality);
        $this->assertSame('Egypt', $profile->country);
        $this->assertSame('Demo Hospital', $profile->affiliation);
        $this->assertNotNull($profile->job_title_id);
        Storage::disk('local')->assertExists($profile->id_document_path);
        Storage::disk('local')->assertExists($profile->certificate_path);
        $this->assertSame('profile-photos/'.$user->id.'.jpg', $user->photo_path);
        $this->assertSame($user->photo_path, $profile->photo_path);
        Storage::disk('public')->assertExists($user->photo_path);
    }

    public function test_the_profile_photo_is_shrunk_and_compressed(): void
    {
        $this->post('/register', $this->enrolData());

        $user = User::query()->where('email', 'student@example.com')->firstOrFail();
        [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($user->photo_path));

        $this->assertLessThanOrEqual(800, max($width, $height));
    }

    public function test_instructors_must_upload_a_profile_photo_too(): void
    {
        $this->from('/register')
            ->post('/register', $this->enrolData(['role' => 'instructor', 'email' => 'teacher@example.com', 'photo' => null]))
            ->assertSessionHasErrors('photo');

        $this->assertDatabaseMissing('users', ['email' => 'teacher@example.com']);
    }

    public function test_instructors_enrol_as_a_pending_request_and_cannot_sign_in_yet(): void
    {
        $this->post('/register', $this->enrolData(['role' => 'instructor', 'email' => 'teacher@example.com']))
            ->assertRedirect(route('instructor.login'))
            ->assertSessionHas('status');

        $this->assertGuest();

        $user = User::query()->where('email', 'teacher@example.com')->firstOrFail();
        $this->assertSame(UserRole::Instructor, $user->role);
        $this->assertFalse($user->is_active);
        $this->assertSame(InstructorRequestStatus::Pending, $user->instructorProfile->status);
        $this->assertSame('Demo Hospital', $user->instructorProfile->workplace);
        $this->assertNotNull($user->photo_path);
        $this->assertNull($user->studentProfile);

        $this->post(route('instructor.login'), ['login' => 'teacher@example.com', 'password' => 'password'])
            ->assertSessionHasErrors(['login' => __('auth.enrol.instructor_pending')]);
        $this->assertGuest();
    }

    public function test_every_enrol_field_is_required(): void
    {
        $this->from('/register')->post('/register', ['role' => 'learner'])
            ->assertRedirect('/register')
            ->assertSessionHasErrors([
                'name', 'email', 'password', 'id_passport', 'id_document', 'nationality',
                'country', 'phone', 'job_title_id', 'workplace', 'certificate', 'photo',
            ]);

        $this->assertGuest();
    }

    public function test_documents_must_be_pdf_or_images_up_to_five_megabytes(): void
    {
        $this->post('/register', $this->enrolData([
            'id_document' => UploadedFile::fake()->create('id.pdf', 6000, 'application/pdf'),
            'certificate' => UploadedFile::fake()->create('cert.exe', 10, 'application/octet-stream'),
        ]))->assertSessionHasErrors(['id_document', 'certificate']);

        $this->assertGuest();
    }

    public function test_hidden_job_titles_cannot_be_chosen(): void
    {
        $hidden = JobTitle::factory()->inactive()->create();

        $this->post('/register', $this->enrolData(['job_title_id' => $hidden->id]))
            ->assertSessionHasErrors('job_title_id');
    }

    public function test_nationality_must_come_from_the_list(): void
    {
        $this->post('/register', $this->enrolData(['nationality' => 'Atlantis']))
            ->assertSessionHasErrors('nationality');
    }

    public function test_the_email_must_be_confirmed_with_a_code_before_enrolling(): void
    {
        $data = $this->enrolData();
        $this->flushSession();

        $this->post('/register', $data)->assertSessionHasErrors(['email' => __('auth.enrol.code.required')]);

        $this->assertDatabaseMissing('users', ['email' => 'student@example.com']);
    }

    public function test_a_confirmed_email_only_counts_for_that_address(): void
    {
        $data = $this->enrolData();
        $data['email'] = 'someone-else@example.com';

        $this->post('/register', $data)->assertSessionHasErrors(['email' => __('auth.enrol.code.required')]);
    }
}
