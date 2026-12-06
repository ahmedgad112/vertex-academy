<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LearnerCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_learners_index_with_card_and_table_payload(): void
    {
        $admin = User::factory()->admin()->create();
        $learner = User::factory()->learner()->create(['name' => 'Listed Learner']);
        StudentProfile::query()->create([
            'user_id' => $learner->id,
            'academic_id' => 'VA-2026-000101',
            'id_passport' => 'A1111111',
            'affiliation' => 'Vertex Lab',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.learners.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Learners/Index')
                ->has('learners.data', 1)
                ->where('learners.data.0.name', 'Listed Learner')
                ->where('learners.data.0.academic_id', 'VA-2026-000101')
                ->where('can.create', true)
                ->where('can.impersonate', true));
    }

    public function test_admin_can_create_learner_with_auto_serial_number(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.learners.store'), [
                'name' => 'New Learner',
                'email' => 'new.learner@example.com',
                'password' => 'password',
                'password_confirmation' => 'password',
                'is_active' => true,
                'id_passport' => 'B2222222',
                'affiliation' => 'Cairo University',
                'phone' => '+201111111111',
                'country' => 'Egypt',
            ])
            ->assertRedirect(route('admin.learners.index'));

        $learner = User::query()->where('email', 'new.learner@example.com')->first();

        $this->assertNotNull($learner);
        $this->assertSame(UserRole::Learner->value, $learner->roleKey());
        $this->assertNotNull($learner->studentProfile?->academic_id);
        $this->assertMatchesRegularExpression('/^VA-\d{4}-\d{6}$/', (string) $learner->studentProfile->academic_id);
        $this->assertSame('B2222222', $learner->studentProfile->id_passport);
    }

    public function test_admin_can_create_learner_with_manual_serial_number(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.learners.store'), [
                'name' => 'Manual ID Learner',
                'email' => 'manual.id@example.com',
                'password' => 'password',
                'password_confirmation' => 'password',
                'is_active' => true,
                'academic_id' => 'VA-2026-000999',
                'id_passport' => 'C3333333',
                'affiliation' => 'Alexandria University',
            ])
            ->assertRedirect(route('admin.learners.index'));

        $this->assertDatabaseHas('student_profiles', [
            'academic_id' => 'VA-2026-000999',
            'id_passport' => 'C3333333',
        ]);
    }

    public function test_admin_can_update_and_delete_learner(): void
    {
        $admin = User::factory()->admin()->create();
        $learner = User::factory()->learner()->create(['name' => 'Editable Learner']);
        StudentProfile::query()->create([
            'user_id' => $learner->id,
            'academic_id' => 'VA-2026-000555',
            'id_passport' => 'D4444444',
            'affiliation' => 'Old Affiliation',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.learners.edit', $learner))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Learners/Form')
                ->where('learner.academic_id', 'VA-2026-000555'));

        $this->actingAs($admin)
            ->put(route('admin.learners.update', $learner), [
                'name' => 'Updated Learner',
                'email' => $learner->email,
                'is_active' => false,
                'academic_id' => 'VA-2026-000556',
                'id_passport' => 'D4444444',
                'affiliation' => 'New Affiliation',
                'phone' => '+201222222222',
                'country' => 'Egypt',
            ])
            ->assertRedirect(route('admin.learners.index'));

        $this->assertDatabaseHas('users', [
            'id' => $learner->id,
            'name' => 'Updated Learner',
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('student_profiles', [
            'user_id' => $learner->id,
            'academic_id' => 'VA-2026-000556',
            'affiliation' => 'New Affiliation',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.learners.destroy', $learner))
            ->assertRedirect(route('admin.learners.index'));

        $this->assertDatabaseMissing('users', ['id' => $learner->id]);
    }

    public function test_staff_users_cannot_be_edited_via_learners_routes(): void
    {
        $admin = User::factory()->admin()->create();
        $instructor = User::factory()->instructor()->create();

        $this->actingAs($admin)
            ->get(route('admin.learners.edit', $instructor))
            ->assertNotFound();
    }

    public function test_learners_index_unified_search_matches_name_serial_email_and_phone(): void
    {
        $admin = User::factory()->admin()->create();

        $match = User::factory()->learner()->create([
            'name' => 'Sara Ahmed',
            'email' => 'sara.ahmed@example.com',
        ]);
        StudentProfile::query()->create([
            'user_id' => $match->id,
            'academic_id' => 'VA-2026-000444',
            'phone' => '+201000000444',
        ]);

        User::factory()->learner()->create([
            'name' => 'Other Person',
            'email' => 'other@example.com',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.learners.index', ['search' => 'Sara']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('learners.data', 1)
                ->where('filters.search', 'Sara')
                ->where('learners.data.0.name', 'Sara Ahmed'));

        $this->actingAs($admin)
            ->get(route('admin.learners.index', ['search' => '000444']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('learners.data', 1)
                ->where('filters.search', '000444')
                ->where('learners.data.0.academic_id', 'VA-2026-000444'));

        $this->actingAs($admin)
            ->get(route('admin.learners.index', ['search' => 'sara.ahmed']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('learners.data', 1)
                ->where('filters.search', 'sara.ahmed')
                ->where('learners.data.0.email', 'sara.ahmed@example.com'));

        $this->actingAs($admin)
            ->get(route('admin.learners.index', ['search' => '000000444']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('learners.data', 1)
                ->where('filters.search', '000000444')
                ->where('learners.data.0.name', 'Sara Ahmed')
                ->where('translations', function ($translations) {
                    $items = is_array($translations) ? $translations : $translations->all();

                    return ($items['admin.learners.search_ph'] ?? null) === 'Search by name, serial number, email, or phone';
                }));
    }
}
