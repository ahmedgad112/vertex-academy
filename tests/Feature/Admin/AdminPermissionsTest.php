<?php

namespace Tests\Feature\Admin;

use App\Enums\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminPermissionsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string, 1: Permission}>
     */
    public static function protectedPages(): array
    {
        return [
            'send emails' => ['admin.emails.index', Permission::SendEmails],
            'messages' => ['admin.messages.index', Permission::ManageMessages],
            'activity log' => ['admin.activity-logs.index', Permission::ViewActivityLog],
            'email log' => ['admin.mail-log.index', Permission::ViewMailLog],
            'job titles' => ['admin.job-titles.index', Permission::ManageJobTitles],
            'instructor requests' => ['admin.instructor-requests.index', Permission::ManageInstructorRequests],
            'roles' => ['admin.roles.index', Permission::ManageRoles],
            'learners' => ['admin.learners.index', Permission::ViewLearners],
            'applicants' => ['admin.users.applicants', Permission::ViewApplicants],
            'finances' => ['admin.finances.index', Permission::ViewFinances],
            'batches' => ['admin.batches.index', Permission::ManageBatches],
            'schools' => ['admin.schools.index', Permission::ManageSchools],
        ];
    }

    /**
     * @dataProvider protectedPages
     */
    #[DataProvider('protectedPages')]
    public function test_each_page_needs_its_own_permission(string $routeName, Permission $permission): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route($routeName))->assertOk();

        $admin->forceFill(['permission_overrides' => [$permission->value => false]])->save();

        $this->actingAs($admin->fresh())->get(route($routeName))->assertRedirect();
    }

    public function test_the_side_menu_only_lists_pages_the_user_may_open(): void
    {
        $admin = User::factory()->admin()->create(['permission_overrides' => [
            Permission::SendEmails->value => false,
            Permission::ViewMailLog->value => false,
        ]]);

        $permissions = $this->actingAs($admin)->get(route('admin.dashboard'))->viewData('page')['props']['auth']['user']['permissions'];
        $permissions = collect($permissions)->values()->all();

        $this->assertNotContains('send_emails', $permissions);
        $this->assertNotContains('view_mail_log', $permissions);
        $this->assertContains('manage_messages', $permissions);
    }

    public function test_the_roles_page_lists_the_new_permissions_in_groups(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.roles.index'))->assertInertia(fn (Assert $page) => $page
            ->where('permissions', fn ($permissions) => collect($permissions)->pluck('value')->contains('send_emails')
                && collect($permissions)->firstWhere('value', 'view_activity_log')['group'] === 'Logs'
                && collect($permissions)->firstWhere('value', 'manage_messages')['group'] === 'Communication'));
    }

    public function test_changing_role_permissions_needs_the_manage_roles_permission(): void
    {
        $admin = User::factory()->admin()->create(['permission_overrides' => [Permission::ManageRoles->value => false]]);
        $role = Role::query()->where('key', 'admin')->firstOrFail();

        $this->actingAs($admin)->patch(route('admin.roles.permissions.update', $role), ['permissions' => []])->assertRedirect();

        $this->assertNotEmpty($role->fresh()->permissions);
    }

    public function test_a_role_is_created_with_exactly_the_chosen_permissions(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.roles.store'), [
            'name' => 'Messages desk',
            'base_role' => 'admin',
            'permissions' => ['manage_messages', 'view_mail_log'],
        ])->assertRedirect();

        $role = Role::query()->where('name', 'Messages desk')->firstOrFail();
        $this->assertEqualsCanonicalizing(
            ['access_admin_portal', 'update_own_profile', 'manage_messages', 'view_mail_log'],
            $role->permissions,
        );
    }

    public function test_a_role_cannot_get_permissions_of_another_portal(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.roles.store'), [
            'name' => 'Odd role',
            'base_role' => 'learner',
            'permissions' => ['send_emails'],
        ])->assertSessionHasErrors('permissions.0');

        $this->assertDatabaseMissing('roles', ['name' => 'Odd role']);
    }

    public function test_the_roles_page_offers_the_permissions_each_portal_can_pick(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.roles.index'))->assertInertia(fn (Assert $page) => $page
            ->where('assignable.admin', fn ($values) => collect($values)->contains('send_emails') && ! collect($values)->contains('access_admin_portal'))
            ->where('assignable.instructor', fn ($values) => collect($values)->contains('manage_own_courses') && ! collect($values)->contains('send_emails')));
    }
}
