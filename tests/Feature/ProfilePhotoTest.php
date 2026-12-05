<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\ProfilePhotoProcessor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilePhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_upload_and_remove_a_profile_photo(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('profile.photo.store'), [
                'photo' => UploadedFile::fake()->image('avatar.jpg', 1200, 900),
            ])
            ->assertRedirect(route('profile.edit'));

        $admin->refresh();

        $this->assertSame(ProfilePhotoProcessor::DIRECTORY.'/'.$admin->id.'.jpg', $admin->photo_path);
        Storage::disk('public')->assertExists($admin->photo_path);
        $this->assertNotNull($admin->photoUrl());

        $this->actingAs($admin)
            ->delete(route('profile.photo.destroy'))
            ->assertRedirect(route('profile.edit'));

        $admin->refresh();

        $this->assertNull($admin->photo_path);
        Storage::disk('public')->assertMissing(ProfilePhotoProcessor::DIRECTORY.'/'.$admin->id.'.jpg');
    }

    public function test_instructor_can_upload_a_profile_photo(): void
    {
        Storage::fake('public');

        $instructor = User::factory()->instructor()->create();

        $this->actingAs($instructor)
            ->post(route('instructor.profile.photo.store'), [
                'photo' => UploadedFile::fake()->image('avatar.png', 800, 800),
            ])
            ->assertRedirect(route('instructor.profile.edit'));

        $instructor->refresh();

        $this->assertSame(ProfilePhotoProcessor::DIRECTORY.'/'.$instructor->id.'.jpg', $instructor->photo_path);
        Storage::disk('public')->assertExists($instructor->photo_path);
    }

    public function test_student_can_upload_a_profile_photo(): void
    {
        Storage::fake('public');

        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->post(route('student.profile.photo.store'), [
                'photo' => UploadedFile::fake()->image('avatar.jpg', 640, 640),
            ])
            ->assertRedirect(route('student.profile.edit'));

        $student->refresh();

        $this->assertSame(ProfilePhotoProcessor::DIRECTORY.'/'.$student->id.'.jpg', $student->photo_path);
        Storage::disk('public')->assertExists($student->photo_path);
    }

    public function test_profile_photo_upload_rejects_invalid_file_types(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('profile.photo.store'), [
                'photo' => UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('photo');

        $this->assertNull($admin->fresh()->photo_path);
    }

    public function test_shared_auth_payload_includes_photo_url_after_upload(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('profile.photo.store'), [
                'photo' => UploadedFile::fake()->image('avatar.jpg', 400, 400),
            ])
            ->assertRedirect(route('profile.edit'));

        $this->actingAs($admin)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('auth.user.photo_url', $admin->fresh()->photoUrl()));
    }
}
