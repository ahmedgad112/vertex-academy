<?php

namespace Tests\Feature\Admin;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class AdminButtonedPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_key_admin_and_public_pages_still_render_after_button_component_migration(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();

        $this->actingAs($admin)
            ->withSession(['locale' => 'ar'])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Dashboard')
                ->where('locale', 'ar')
                ->where('translations', fn ($translations) => $this->translationIs(
                    $translations,
                    'admin.dashboard.add_course',
                    'إضافة كورس ←',
                )));

        $this->actingAs($admin)
            ->withSession(['locale' => 'ar'])
            ->get(route('admin.courses.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Courses/Index')
                ->where('translations', fn ($translations) => $this->translationIs(
                    $translations,
                    'admin.courses.add',
                    'إضافة كورس',
                )));

        $this->actingAs($admin)
            ->withSession(['locale' => 'ar'])
            ->get(route('admin.courses.show', $course))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Courses/Show')
                ->where('translations', fn ($translations) => $this->translationIs(
                    $translations,
                    'admin.courses.edit',
                    'تعديل الكورس',
                )));

        $this->withSession(['locale' => 'ar'])
            ->get(route('courses.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/CoursesIndex')
                ->where('translations', fn ($translations) => $this->translationIs(
                    $translations,
                    'home.courses.view',
                    'عرض الكورس',
                )));

        $this->withSession(['locale' => 'ar'])
            ->get(route('graduates.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/Graduates/Index')
                ->where('translations', fn ($translations) => $this->translationIs(
                    $translations,
                    'graduates.title',
                    'الخريجون',
                )));
    }

    /**
     * @param  array<string, string>|Collection<string, string>  $translations
     */
    private function translationIs(array|Collection $translations, string $key, string $expected): bool
    {
        $items = $translations instanceof Collection
            ? $translations->all()
            : $translations;

        return ($items[$key] ?? null) === $expected;
    }
}
