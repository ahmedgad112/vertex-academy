<?php

namespace Tests\Feature;

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\User;
use App\Support\Locale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class ArabicPagesTranslationTest extends TestCase
{
    use RefreshDatabase;

    public function test_arabic_and_english_locale_files_have_matching_keys(): void
    {
        $english = Locale::translations('en');
        $arabic = Locale::translations('ar');

        $this->assertNotEmpty($english);
        $this->assertSame(
            array_keys($english),
            array_keys($arabic),
            'Arabic locale file is missing or has extra keys compared to English.',
        );

        foreach ($english as $key => $englishValue) {
            $arabicValue = $arabic[$key] ?? null;

            $this->assertIsString($arabicValue);
            $this->assertNotSame('', trim($arabicValue), "Arabic translation for [{$key}] is empty.");

            if (in_array($key, [
                'home.contact.email_ph',
                'material.type.pdf',
                'nav.lang.english',
                'portal.profile.certificates_pdf',
                'student.certificates.download_pdf',
            ], true)) {
                continue;
            }

            if (preg_match('/[A-Za-z]{4,}/', (string) $englishValue)) {
                $this->assertNotSame(
                    $englishValue,
                    $arabicValue,
                    "Arabic translation for [{$key}] still matches the English string.",
                );
            }
        }
    }

    public function test_key_admin_pages_render_arabic_translations_without_english_fallback_keys(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create(['title' => 'Safety Course']);

        ActivityLog::factory()->create([
            'user_id' => $admin->id,
            'action' => ActivityAction::SiteTextsUpdated,
        ]);

        $pages = [
            ['route' => 'admin.dashboard', 'params' => [], 'keys' => [
                'admin.overview.title',
                'admin.overview.stats.learners',
                'admin.overview.flow_title',
                'admin.overview.activity_title',
                'portal.overview',
            ]],
            ['route' => 'admin.courses.index', 'params' => [], 'keys' => [
                'admin.courses.catalog',
                'admin.courses.add',
                'admin.courses.type',
                'admin.all',
            ]],
            ['route' => 'admin.courses.create', 'params' => [], 'keys' => [
                'admin.courses.create',
                'admin.courses.course_type',
                'admin.courses.price',
                'admin.courses.save',
            ]],
            ['route' => 'admin.courses.show', 'params' => [$course], 'keys' => [
                'admin.courses.edit',
                'admin.courses.content',
                'admin.courses.type',
                'admin.certificates.section_title',
            ]],
            ['route' => 'admin.activity-logs.index', 'params' => [], 'keys' => [
                'admin.activity.title',
                'admin.activity.col.action',
                'admin.activity.col.actor',
                'admin.activity.col.ip',
            ]],
            ['route' => 'admin.users.index', 'params' => [], 'keys' => [
                'portal.section.users',
                'admin.users.title',
                'admin.users.lead',
                'admin.add_user',
            ]],
            ['route' => 'admin.learners.index', 'params' => [], 'keys' => [
                'admin.learners.title',
                'admin.learners.lead',
                'admin.learners.col.academic_id',
            ]],
            ['route' => 'admin.roles.index', 'params' => [], 'keys' => [
                'admin.roles.title',
                'admin.roles.lead',
                'admin.roles.create',
                'admin.roles.role_name',
            ]],
            ['route' => 'admin.site.index', 'params' => [], 'keys' => [
                'admin.site.page_texts_title',
                'admin.site.sections',
                'portal.site',
            ]],
            ['route' => 'graduates.index', 'params' => [], 'keys' => [
                'graduates.title',
            ]],
            ['route' => 'admin.certificates.index', 'params' => [], 'keys' => [
                'certificates.head',
                'certificates.creatifex.editor.title',
                'certificates.creatifex.editor.element.learner_name',
                'auth.confirm.title',
                'auth.reset.title',
                'auth.verify.title',
                'certificates.pdf_failed',
            ]],
        ];

        foreach ($pages as $page) {
            $response = $this->actingAs($admin)
                ->withSession(['locale' => 'ar'])
                ->get(route($page['route'], $page['params']));

            $response->assertOk();
            $response->assertInertia(fn ($inertia) => $inertia
                ->where('locale', 'ar')
                ->where('direction', 'rtl')
                ->where('translations', function ($translations) use ($page) {
                    $items = $translations instanceof Collection
                        ? $translations->all()
                        : (array) $translations;

                    foreach ($page['keys'] as $key) {
                        $value = $items[$key] ?? null;

                        if (! is_string($value) || $value === '' || $value === $key) {
                            return false;
                        }

                        if (preg_match('/[A-Za-z]{4,}/', $value) && ! preg_match('/\p{Arabic}/u', $value)) {
                            return false;
                        }
                    }

                    return true;
                }));
        }
    }

    public function test_switching_to_arabic_updates_shared_course_and_activity_labels(): void
    {
        $this->from('/')
            ->post(route('locale.update', 'ar'))
            ->assertRedirect('/');

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('locale', 'ar')
                ->where('direction', 'rtl')
                ->where('translations', function ($translations) {
                    $items = $translations instanceof Collection
                        ? $translations->all()
                        : (array) $translations;

                    return ($items['course.type.short'] ?? null) === 'كورس قصير'
                        && ($items['admin.activity.title'] ?? null) === 'سجل النشاط'
                        && ($items['admin.courses.create'] ?? null) === 'إنشاء كورس'
                        && ($items['certificates.title'] ?? null) !== null
                        && ($items['certificates.title'] ?? null) !== 'certificates.title';
                }));
    }
}
