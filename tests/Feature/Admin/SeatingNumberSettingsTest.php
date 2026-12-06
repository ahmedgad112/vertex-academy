<?php

namespace Tests\Feature\Admin;

use App\Models\Batch;
use App\Models\Course;
use App\Models\SiteContent;
use App\Models\StudentProfile;
use App\Models\User;
use App\Support\SeatingNumber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeatingNumberSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_seating_settings_with_default_and_batch_previews(): void
    {
        $admin = User::factory()->admin()->create();
        $batch = Batch::createNext(Course::factory()->create()->id, 'Clinical Batch');
        $batch->update([
            'seating_format' => 'CLN-{batch}-{seq:3}',
            'seating_next' => 7,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.site.seating.edit'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Site/Seating')
                ->where('defaultFormat', SeatingNumber::DEFAULT_FORMAT)
                ->where('batches', function ($batches) use ($batch) {
                    $items = collect($batches);
                    $match = $items->firstWhere('id', $batch->id);

                    return $match !== null
                        && ($match['name'] ?? null) === 'Clinical Batch'
                        && ($match['seating_format'] ?? null) === 'CLN-{batch}-{seq:3}'
                        && (int) ($match['seating_next'] ?? 0) === 7
                        && ($match['preview'] ?? null) === 'CLN-'.$batch->number.'-007';
                })
                ->where('translations', function ($translations) {
                    $items = is_array($translations) ? $translations : $translations->all();

                    return ($items['admin.site.seating.title'] ?? null) === 'Seating number formats'
                        && ($items['admin.learners.col.academic_id'] ?? null) === 'Serial number';
                }));
    }

    public function test_admin_can_save_default_and_per_batch_formats(): void
    {
        $admin = User::factory()->admin()->create();
        $alpha = Batch::createNext(Course::factory()->create()->id, 'Alpha');
        $beta = Batch::createNext(Course::factory()->create()->id, 'Beta');

        $this->actingAs($admin)
            ->put(route('admin.site.seating.update'), [
                'default_format' => 'VX-{year}-{seq:4}',
                'batches' => [
                    [
                        'id' => $alpha->id,
                        'seating_format' => 'A-{batch}-{seq:2}',
                        'seating_next' => 3,
                    ],
                    [
                        'id' => $beta->id,
                        'seating_format' => 'B-{batch}-{seq:2}',
                        'seating_next' => 10,
                    ],
                ],
            ])
            ->assertRedirect(route('admin.site.seating.edit'));

        $this->assertDatabaseHas('site_contents', [
            'key' => SeatingNumber::SITE_DEFAULT_KEY,
            'value_en' => 'VX-{year}-{seq:4}',
        ]);

        $this->assertDatabaseHas('batches', [
            'id' => $alpha->id,
            'seating_format' => 'A-{batch}-{seq:2}',
            'seating_next' => 3,
        ]);
        $this->assertDatabaseHas('batches', [
            'id' => $beta->id,
            'seating_format' => 'B-{batch}-{seq:2}',
            'seating_next' => 10,
        ]);
    }

    public function test_assigning_learners_to_different_batches_uses_each_batch_format(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();
        $batchA = Batch::createNext($course->id, 'Batch A');
        $batchB = Batch::createNext($course->id, 'Batch B');

        $batchA->update([
            'seating_format' => 'AA-{seq:3}',
            'seating_next' => 1,
        ]);
        $batchB->update([
            'seating_format' => 'BB-{year}-{seq:2}',
            'seating_next' => 5,
        ]);

        $learnerA = User::factory()->learner()->create();
        $learnerB = User::factory()->learner()->create();

        StudentProfile::query()->create(['user_id' => $learnerA->id]);
        StudentProfile::query()->create(['user_id' => $learnerB->id]);

        $this->actingAs($admin)
            ->post(route('admin.batches.students.store', $batchA), [
                'user_id' => $learnerA->id,
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('admin.batches.students.store', $batchB), [
                'user_id' => $learnerB->id,
            ])
            ->assertRedirect();

        $this->assertSame('AA-001', $learnerA->studentProfile()->value('seating_number'));
        $this->assertSame('BB-'.now()->format('Y').'-05', $learnerB->studentProfile()->value('seating_number'));

        $batchA->refresh();
        $batchB->refresh();

        $this->assertSame(2, $batchA->seating_next);
        $this->assertSame(6, $batchB->seating_next);
    }

    public function test_new_batches_inherit_site_default_seating_format(): void
    {
        SiteContent::query()->updateOrCreate(
            ['key' => SeatingNumber::SITE_DEFAULT_KEY],
            ['value_en' => 'NEW-{batch}-{seq:4}', 'value_ar' => 'NEW-{batch}-{seq:4}'],
        );

        $batch = Batch::createNext(Course::factory()->create()->id, 'Inherited');

        $this->assertSame('NEW-{batch}-{seq:4}', $batch->seating_format);
        $this->assertSame(1, $batch->seating_next);
        $this->assertSame(
            'NEW-'.$batch->number.'-0001',
            SeatingNumber::preview($batch->seating_format, $batch, 1),
        );
    }

    public function test_seating_settings_require_sequence_token(): void
    {
        $admin = User::factory()->admin()->create();
        $batch = Batch::createNext(Course::factory()->create()->id);

        $this->actingAs($admin)
            ->put(route('admin.site.seating.update'), [
                'default_format' => 'NO-SEQUENCE-{batch}',
                'batches' => [
                    [
                        'id' => $batch->id,
                        'seating_format' => 'STILL-BAD',
                        'seating_next' => 1,
                    ],
                ],
            ])
            ->assertSessionHasErrors(['default_format', 'batches.0.seating_format']);
    }
}
