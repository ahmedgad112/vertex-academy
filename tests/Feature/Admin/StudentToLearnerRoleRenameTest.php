<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class StudentToLearnerRoleRenameTest extends TestCase
{
    use RefreshDatabase;

    public function test_system_learner_role_is_named_learner_not_student(): void
    {
        $role = Role::query()->where('key', UserRole::Learner->value)->firstOrFail();

        $this->assertSame('Learner', $role->name);
        $this->assertSame('learner', $role->base_role);
        $this->assertNull(Role::query()->where('key', 'student')->first());
    }

    public function test_users_index_and_roles_page_show_learner_labels(): void
    {
        $admin = User::factory()->admin()->create();
        $learner = User::factory()->learner()->create(['name' => 'Nour Hassan']);

        $this->actingAs($admin)
            ->withSession(['locale' => 'en'])
            ->get(route('admin.learners.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Learners/Index')
                ->where('learners.data', function ($learners) use ($learner) {
                    $items = $learners instanceof Collection ? $learners->values() : array_values((array) $learners);
                    $match = collect($items)->firstWhere('id', $learner->id);

                    return ($match['name'] ?? null) === 'Nour Hassan';
                })
                ->where('translations', function ($translations) {
                    $items = $translations instanceof Collection ? $translations->all() : (array) $translations;

                    return ($items['roles.learner'] ?? null) === 'Learner'
                        && ($items['portal.learners'] ?? null) === 'Learners';
                }));

        $this->actingAs($admin)
            ->withSession(['locale' => 'en'])
            ->get(route('admin.roles.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Roles/Index')
                ->where('roles', function ($roles) {
                    $items = $roles instanceof Collection ? $roles->values() : array_values((array) $roles);
                    $systemLearner = collect($items)->firstWhere('key', 'learner');

                    return ($systemLearner['name'] ?? null) === 'Learner'
                        && ($systemLearner['base_role'] ?? null) === 'learner';
                })
                ->where('baseRoles', function ($roles) {
                    $items = $roles instanceof Collection ? $roles->values() : array_values((array) $roles);
                    $labels = collect($items)->pluck('label')->all();
                    $values = collect($items)->pluck('value')->all();

                    return in_array('Learner', $labels, true)
                        && in_array('learner', $values, true)
                        && ! in_array('Student', $labels, true)
                        && ! in_array('student', $values, true);
                })
                ->where('permissions', function ($permissions) {
                    $items = $permissions instanceof Collection ? $permissions->values() : array_values((array) $permissions);
                    $groups = collect($items)->pluck('group')->unique()->all();
                    $labels = collect($items)->pluck('label')->all();

                    return in_array('Learner', $groups, true)
                        && ! in_array('Student', $groups, true)
                        && in_array('Access learner portal', $labels, true)
                        && ! in_array('Access student portal', $labels, true);
                }));
    }

    public function test_arabic_roles_page_uses_learner_role_translation(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->withSession(['locale' => 'ar'])
            ->get(route('admin.roles.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Roles/Index')
                ->where('baseRoles', function ($roles) {
                    $items = $roles instanceof Collection ? $roles->values() : array_values((array) $roles);
                    $learner = collect($items)->firstWhere('value', 'learner');

                    return ($learner['label'] ?? null) === 'دارس';
                })
                ->where('roles', function ($roles) {
                    $items = $roles instanceof Collection ? $roles->values() : array_values((array) $roles);
                    $learner = collect($items)->firstWhere('key', 'learner');

                    return ($learner['name'] ?? null) === 'دارس';
                })
                ->where('translations', function ($translations) {
                    $items = $translations instanceof Collection ? $translations->all() : (array) $translations;

                    return ($items['roles.learner'] ?? null) === 'دارس'
                        && ($items['portal.learners'] ?? null) === 'الدارسين'
                        && ! str_contains((string) ($items['roles.learner'] ?? ''), 'طالب');
                }));
    }
}
