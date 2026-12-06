<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Support\Locale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class AdminSidebarSectionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_arabic_sidebar_section_labels_are_available_on_admin_pages(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->withSession(['locale' => 'ar'])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Dashboard')
                ->where('locale', 'ar')
                ->where('translations', function ($translations) {
                    $items = $translations instanceof Collection
                        ? $translations->all()
                        : (array) $translations;

                    return ($items['portal.section.overview'] ?? null) === 'نظرة عامة'
                        && ($items['portal.section.courses'] ?? null) === 'الكورسات والشهادات'
                        && ($items['portal.section.finances'] ?? null) === 'المالية والطلبات'
                        && ($items['portal.section.reports'] ?? null) === 'التقارير'
                        && ($items['portal.section.users'] ?? null) === 'المستخدمون والأدوار'
                        && ($items['portal.section.content'] ?? null) === 'المحتوى والموقع'
                        && ($items['portal.section.activity'] ?? null) === 'سجل النشاط'
                        && ($items['portal.courses'] ?? null) === 'الكورسات'
                        && ($items['portal.finances'] ?? null) === 'المالية'
                        && ($items['portal.reports'] ?? null) === 'التقارير'
                        && ($items['portal.activity_logs'] ?? null) === 'سجل النشاط'
                        && ($items['portal.users_list'] ?? null) !== null
                        && ($items['portal.learners'] ?? null) === 'الدارسين'
                        && ($items['portal.users_list'] ?? null) === 'المستخدمون'
                        && ($items['portal.roles'] ?? null) === 'الأدوار'
                        && ($items['portal.site'] ?? null) !== null
                        && ($items['admin.dashboard.learners'] ?? null) === 'الدارسين'
                        && ($items['admin.roles.lead'] ?? null) !== null
                        && ($items['admin.users.lead'] ?? null) !== null;
                }));
    }

    public function test_english_and_arabic_sidebar_section_keys_stay_in_sync(): void
    {
        $english = Locale::translations('en');
        $arabic = Locale::translations('ar');

        $sectionKeys = [
            'portal.section.overview',
            'portal.section.courses',
            'portal.section.finances',
            'portal.section.reports',
            'portal.section.users',
            'portal.section.content',
            'portal.section.activity',
            'portal.section.settings',
        ];

        foreach ($sectionKeys as $key) {
            $this->assertArrayHasKey($key, $english);
            $this->assertArrayHasKey($key, $arabic);
            $this->assertNotSame('', trim((string) $arabic[$key]));
            $this->assertNotSame($english[$key], $arabic[$key]);
            $this->assertMatchesRegularExpression('/\p{Arabic}/u', $arabic[$key]);
        }
    }
}
