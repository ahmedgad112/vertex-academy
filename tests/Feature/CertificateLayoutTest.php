<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Certificate;
use App\Models\CertificateDesign;
use App\Models\Course;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class CertificateLayoutTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A complete, valid layout request (the QR fields are always required).
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function layout(array $overrides = []): array
    {
        return [
            'qr_x' => 62,
            'qr_y' => 87.4,
            'qr_size' => 6.2,
            ...$overrides,
        ];
    }

    private function studentInBatch(Batch $batch, string $name): User
    {
        $student = User::factory()->student()->create(['name' => $name]);

        StudentProfile::query()->create(['user_id' => $student->id, 'batch_id' => $batch->id]);

        return $student;
    }

    private function updateUrl(CertificateDesign $design): string
    {
        return route('admin.certificates.designs.layout.update', $design);
    }

    public function test_the_editor_starts_from_the_built_in_layout_with_everything_shown(): void
    {
        $admin = User::factory()->admin()->create();
        $design = CertificateDesign::factory()->create();

        $this->actingAs($admin)
            ->withSession(['locale' => 'en'])
            ->get(route('admin.certificates.designs.edit', $design))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Certificates/DesignEditor')
                ->where('design.student_name', ['x' => 24, 'y' => 36.6, 'size' => 52])
                ->where('design.course_title', ['x' => 12, 'y' => 56, 'size' => 76])
                ->where('design.serial', ['x' => 30, 'y' => 91.6, 'size' => 40])
                ->where('design.serial_text', null)
                ->where('design.elements', ['student_name' => true, 'course_title' => true, 'qr' => true, 'serial' => true])
                ->where('defaults.student_name', ['x' => 24, 'y' => 36.6, 'size' => 52])
                ->where('defaults.course_title', ['x' => 12, 'y' => 56, 'size' => 76])
                ->where('defaults.serial', ['x' => 30, 'y' => 91.6, 'size' => 40])
                ->where('limits.student_name.min', 15)
                ->where('limits.student_name.max', 100)
                ->where('limits.course_title.min', 20)
                ->where('limits.course_title.max', 100)
                ->where('limits.serial.min', 15)
                ->where('limits.serial.max', 100)
                ->where('translations', function ($translations) {
                    $items = $translations instanceof Collection
                        ? $translations->all()
                        : (array) $translations;

                    return ($items['certificates.creatifex.editor.element.learner_name'] ?? null) === 'Learner name'
                        && ($items['certificates.creatifex.editor.element.student_name'] ?? null) === 'Learner name'
                        && ($items['certificates.creatifex.editor.element.course_title'] ?? null) === 'Course title'
                        && ($items['certificates.creatifex.editor.element.qr'] ?? null) === 'QR code'
                        && ($items['certificates.creatifex.editor.element.serial'] ?? null) === 'Serial number';
                }));
    }

    public function test_certificate_editor_arabic_element_labels_are_translated(): void
    {
        $admin = User::factory()->admin()->create();
        $design = CertificateDesign::factory()->create();

        $this->actingAs($admin)
            ->withSession(['locale' => 'ar'])
            ->get(route('admin.certificates.designs.edit', $design))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Certificates/DesignEditor')
                ->where('locale', 'ar')
                ->where('translations', function ($translations) {
                    $items = $translations instanceof Collection
                        ? $translations->all()
                        : (array) $translations;

                    return ($items['certificates.creatifex.editor.element.learner_name'] ?? null) === 'اسم الدارس'
                        && ($items['certificates.creatifex.editor.element.student_name'] ?? null) === 'اسم الدارس'
                        && ($items['certificates.creatifex.editor.element.course_title'] ?? null) === 'عنوان الكورس'
                        && ($items['certificates.creatifex.editor.element.serial'] ?? null) === 'الرقم التسلسلي'
                        && ($items['certificates.creatifex.editor.element.qr'] ?? null) === 'رمز QR';
                }));
    }

    public function test_a_design_without_saved_text_positions_falls_back_to_the_built_in_ones(): void
    {
        $design = CertificateDesign::factory()->create();

        $this->assertFalse($design->hasCustomTextPosition('student_name'));
        $this->assertFalse($design->hasCustomTextPosition('course_title'));
        $this->assertFalse($design->hasCustomTextPosition('serial'));
        $this->assertSame(['x' => 24.0, 'y' => 36.6, 'size' => 52.0], $design->textPosition('student_name'));
        $this->assertSame(['x' => 12.0, 'y' => 56.0, 'size' => 76.0], $design->textPosition('course_title'));
        $this->assertSame(['x' => 30.0, 'y' => 91.6, 'size' => 40.0], $design->textPosition('serial'));
        $this->assertSame(['student_name' => true, 'course_title' => true, 'qr' => true, 'serial' => true], $design->visibleElements());
        $this->assertNull($design->customSerialText());
    }

    public function test_admin_saves_custom_name_and_course_positions_and_the_editor_loads_them_back(): void
    {
        $admin = User::factory()->admin()->create();
        $design = CertificateDesign::factory()->create();

        $this->actingAs($admin)
            ->patch($this->updateUrl($design), $this->layout([
                'student_name_x' => 10.5,
                'student_name_y' => 30.25,
                'student_name_size' => 40,
                'course_title_x' => 5,
                'course_title_y' => 55,
                'course_title_size' => 60.5,
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $design->refresh();

        $this->assertTrue($design->hasCustomTextPosition('student_name'));
        $this->assertTrue($design->hasCustomTextPosition('course_title'));
        $this->assertSame(['x' => 10.5, 'y' => 30.25, 'size' => 40.0], $design->textPosition('student_name'));
        $this->assertSame(['x' => 5.0, 'y' => 55.0, 'size' => 60.5], $design->textPosition('course_title'));

        $this->actingAs($admin)
            ->get(route('admin.certificates.designs.edit', $design))
            ->assertInertia(fn ($page) => $page
                ->where('design.student_name', ['x' => 10.5, 'y' => 30.25, 'size' => 40])
                ->where('design.course_title', ['x' => 5, 'y' => 55, 'size' => 60.5]));
    }

    public function test_one_text_element_can_be_moved_while_the_other_keeps_the_built_in_position(): void
    {
        $admin = User::factory()->admin()->create();
        $design = CertificateDesign::factory()->create();

        $this->actingAs($admin)
            ->patch($this->updateUrl($design), $this->layout(['student_name_x' => 20, 'student_name_y' => 20, 'student_name_size' => 30]))
            ->assertSessionHasNoErrors();

        $design->refresh();

        $this->assertSame(['x' => 20.0, 'y' => 20.0, 'size' => 30.0], $design->textPosition('student_name'));
        $this->assertFalse($design->hasCustomTextPosition('course_title'));
        $this->assertSame(['x' => 12.0, 'y' => 56.0, 'size' => 76.0], $design->textPosition('course_title'));
    }

    public function test_sending_a_text_element_empty_puts_it_back_to_the_built_in_position(): void
    {
        $admin = User::factory()->admin()->create();
        $design = CertificateDesign::factory()->create([
            'student_name_x' => 20,
            'student_name_y' => 20,
            'student_name_size' => 30,
        ]);

        $this->actingAs($admin)
            ->patch($this->updateUrl($design), $this->layout(['student_name_x' => null, 'student_name_y' => null, 'student_name_size' => null]))
            ->assertSessionHasNoErrors();

        $this->assertFalse($design->fresh()->hasCustomTextPosition('student_name'));
        $this->assertSame(['x' => 24.0, 'y' => 36.6, 'size' => 52.0], $design->fresh()->textPosition('student_name'));
    }

    public function test_text_positions_outside_the_page_or_with_a_bad_size_are_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $design = CertificateDesign::factory()->create();

        $reject = fn (array $fields, string|array $errors) => $this->actingAs($admin)
            ->patch($this->updateUrl($design), $this->layout($fields))
            ->assertSessionHasErrors($errors);

        $reject(['student_name_x' => 10, 'student_name_y' => 10], ['student_name_size']);
        $reject(['course_title_size' => 50], ['course_title_x', 'course_title_y']);
        $reject(['student_name_x' => 'left', 'student_name_y' => 10, 'student_name_size' => 30], 'student_name_x');
        $reject(['student_name_x' => -1, 'student_name_y' => 10, 'student_name_size' => 30], 'student_name_x');
        $reject(['student_name_x' => 10, 'student_name_y' => 101, 'student_name_size' => 30], 'student_name_y');
        $reject(['student_name_x' => 10, 'student_name_y' => 10, 'student_name_size' => 14], 'student_name_size');
        $reject(['course_title_x' => 10, 'course_title_y' => 10, 'course_title_size' => 19], 'course_title_size');
        $reject(['course_title_x' => 10, 'course_title_y' => 10, 'course_title_size' => 101], 'course_title_size');
        $reject(['student_name_x' => 60, 'student_name_y' => 10, 'student_name_size' => 50], 'student_name_x');
        $reject(['course_title_x' => 10, 'course_title_y' => 99, 'course_title_size' => 76], 'course_title_y');

        $design->refresh();

        $this->assertFalse($design->hasCustomTextPosition('student_name'));
        $this->assertFalse($design->hasCustomTextPosition('course_title'));

        $this->actingAs($admin)
            ->patch($this->updateUrl($design), $this->layout(['course_title_x' => 0, 'course_title_y' => 100 - 6.6, 'course_title_size' => 76]))
            ->assertSessionHasNoErrors();

        $this->assertTrue($design->fresh()->hasCustomTextPosition('course_title'));
    }

    public function test_generation_uses_the_saved_name_and_course_positions_of_the_design(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->free()->create();
        $batch = Batch::createNext($course->id);
        $design = CertificateDesign::factory()->create([
            'student_name_x' => 15,
            'student_name_y' => 25,
            'student_name_size' => 35,
            'course_title_x' => 8,
            'course_title_y' => 45,
            'course_title_size' => 50,
        ]);
        $this->studentInBatch($batch, 'Alice Example');
        $this->studentInBatch($batch, 'Bob Example');

        $this->actingAs($admin)->post(route('admin.certificates.generate'), ['batch_id' => $batch->id, 'design_id' => $design->id]);

        $this->actingAs($admin)
            ->get(route('admin.certificates.index', ['batch' => $batch->id]))
            ->assertInertia(fn ($page) => $page
                ->has('certificates', 2, fn ($certificate) => $certificate
                    ->where('name_position', ['x' => 15, 'y' => 25, 'size' => 35])
                    ->where('course_position', ['x' => 8, 'y' => 45, 'size' => 50])
                    ->etc()));

        $this->actingAs($admin)
            ->get(route('admin.certificates.print', ['batch' => $batch->id]))
            ->assertInertia(fn ($page) => $page
                ->has('certificates', 2, fn ($certificate) => $certificate
                    ->where('name_position.x', 15)
                    ->where('course_position.size', 50)
                    ->etc()));
    }

    public function test_moving_the_text_moves_it_on_every_certificate_of_the_design(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->free()->create();
        $batch = Batch::createNext($course->id);
        $design = CertificateDesign::factory()->create();
        $this->studentInBatch($batch, 'Alice Example');

        $this->actingAs($admin)->post(route('admin.certificates.generate'), ['batch_id' => $batch->id, 'design_id' => $design->id]);

        $this->actingAs($admin)
            ->get(route('admin.certificates.index', ['batch' => $batch->id]))
            ->assertInertia(fn ($page) => $page
                ->where('certificates.0.name_position', ['x' => 24, 'y' => 36.6, 'size' => 52])
                ->where('certificates.0.course_position', ['x' => 12, 'y' => 56, 'size' => 76]));

        $this->actingAs($admin)
            ->patch($this->updateUrl($design), $this->layout([
                'student_name_x' => 1,
                'student_name_y' => 2,
                'student_name_size' => 20,
                'course_title_x' => 3,
                'course_title_y' => 4,
                'course_title_size' => 30,
            ]));

        $this->actingAs($admin)
            ->get(route('admin.certificates.index', ['batch' => $batch->id]))
            ->assertInertia(fn ($page) => $page
                ->where('certificates.0.name_position', ['x' => 1, 'y' => 2, 'size' => 20])
                ->where('certificates.0.course_position', ['x' => 3, 'y' => 4, 'size' => 30]));
    }

    public function test_the_student_certificate_reads_the_text_layout_of_its_design(): void
    {
        $course = Course::factory()->free()->create();
        $batch = Batch::createNext($course->id);
        $design = CertificateDesign::factory()->create([
            'student_name_x' => 18,
            'student_name_y' => 28,
            'student_name_size' => 44,
            'course_title_x' => 9,
            'course_title_y' => 50,
            'course_title_size' => 66,
            'show_course_title' => false,
        ]);
        $student = $this->studentInBatch($batch, 'Alice Example');
        Certificate::factory()->published()->create([
            'user_id' => $student->id,
            'batch_id' => $batch->id,
            'course_id' => $course->id,
            'certificate_design_id' => $design->id,
        ]);

        $this->actingAs($student)
            ->get(route('student.courses.certificate', $course))
            ->assertInertia(fn ($page) => $page
                ->where('certificate.name_position', ['x' => 18, 'y' => 28, 'size' => 44])
                ->where('certificate.course_position', ['x' => 9, 'y' => 50, 'size' => 66])
                ->where('certificate.elements', ['student_name' => true, 'course_title' => false, 'qr' => true, 'serial' => true]));

        $this->actingAs($student)
            ->get(route('student.courses.certificate.pdf', $course))
            ->assertInertia(fn ($page) => $page
                ->where('certificates.0.name_position.x', 18)
                ->where('certificates.0.elements.course_title', false));
    }

    public function test_an_element_can_be_switched_off_and_the_editor_loads_the_switches_back(): void
    {
        $admin = User::factory()->admin()->create();
        $design = CertificateDesign::factory()->create();

        $this->actingAs($admin)
            ->patch($this->updateUrl($design), $this->layout(['show_student_name' => false, 'show_course_title' => true, 'show_qr' => false]))
            ->assertSessionHasNoErrors();

        $design->refresh();

        $this->assertFalse($design->show_student_name);
        $this->assertTrue($design->show_course_title);
        $this->assertFalse($design->show_qr);
        $this->assertSame(['student_name' => false, 'course_title' => true, 'qr' => false, 'serial' => true], $design->visibleElements());

        $this->actingAs($admin)
            ->get(route('admin.certificates.designs.edit', $design))
            ->assertInertia(fn ($page) => $page->where('design.elements', ['student_name' => false, 'course_title' => true, 'qr' => false, 'serial' => true]));

        $this->actingAs($admin)
            ->patch($this->updateUrl($design), $this->layout(['show_student_name' => true, 'show_course_title' => true, 'show_qr' => true]));

        $this->assertSame(['student_name' => true, 'course_title' => true, 'qr' => true, 'serial' => true], $design->fresh()->visibleElements());
    }

    public function test_switches_left_out_of_the_request_keep_their_saved_state(): void
    {
        $admin = User::factory()->admin()->create();
        $design = CertificateDesign::factory()->create(['show_course_title' => false]);

        $this->actingAs($admin)->patch($this->updateUrl($design), $this->layout())->assertSessionHasNoErrors();

        $this->assertFalse($design->fresh()->show_course_title);
        $this->assertTrue($design->fresh()->show_student_name);
        $this->assertTrue($design->fresh()->show_qr);
    }

    public function test_switches_must_be_true_or_false(): void
    {
        $admin = User::factory()->admin()->create();
        $design = CertificateDesign::factory()->create();

        $this->actingAs($admin)
            ->patch($this->updateUrl($design), $this->layout(['show_student_name' => 'maybe', 'show_qr' => 'later']))
            ->assertSessionHasErrors(['show_student_name', 'show_qr']);

        $this->assertSame(['student_name' => true, 'course_title' => true, 'qr' => true, 'serial' => true], $design->fresh()->visibleElements());
    }

    public function test_hidden_elements_are_passed_to_every_certificate_so_they_are_not_drawn(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->free()->create();
        $batch = Batch::createNext($course->id);
        $design = CertificateDesign::factory()->create(['show_student_name' => false, 'show_qr' => false]);
        $this->studentInBatch($batch, 'Alice Example');
        $this->studentInBatch($batch, 'Bob Example');

        $this->actingAs($admin)->post(route('admin.certificates.generate'), ['batch_id' => $batch->id, 'design_id' => $design->id]);

        $this->actingAs($admin)
            ->get(route('admin.certificates.index', ['batch' => $batch->id]))
            ->assertInertia(fn ($page) => $page
                ->has('certificates', 2, fn ($certificate) => $certificate
                    ->where('elements', ['student_name' => false, 'course_title' => true, 'qr' => false, 'serial' => true])
                    ->etc()));

        $this->actingAs($admin)
            ->get(route('admin.certificates.print', ['batch' => $batch->id]))
            ->assertInertia(fn ($page) => $page
                ->has('certificates', 2, fn ($certificate) => $certificate
                    ->where('elements.student_name', false)
                    ->where('elements.qr', false)
                    ->where('elements.course_title', true)
                    ->where('elements.serial', true)
                    ->etc()));
    }

    public function test_switching_an_element_off_applies_to_certificates_already_generated(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->free()->create();
        $batch = Batch::createNext($course->id);
        $design = CertificateDesign::factory()->create();
        $this->studentInBatch($batch, 'Alice Example');

        $this->actingAs($admin)->post(route('admin.certificates.generate'), ['batch_id' => $batch->id, 'design_id' => $design->id]);

        $this->actingAs($admin)
            ->get(route('admin.certificates.index', ['batch' => $batch->id]))
            ->assertInertia(fn ($page) => $page->where('certificates.0.elements.course_title', true));

        $this->actingAs($admin)->patch($this->updateUrl($design), $this->layout(['show_course_title' => false]));

        $this->actingAs($admin)
            ->get(route('admin.certificates.index', ['batch' => $batch->id]))
            ->assertInertia(fn ($page) => $page
                ->where('certificates.0.elements.course_title', false)
                ->where('certificates.0.elements.student_name', true));
    }

    public function test_certificates_on_the_default_template_carry_no_layout_so_everything_is_shown(): void
    {
        $course = Course::factory()->free()->create();
        $batch = Batch::createNext($course->id);
        $student = $this->studentInBatch($batch, 'Alice Example');
        Certificate::factory()->published()->create(['user_id' => $student->id, 'batch_id' => $batch->id, 'course_id' => $course->id]);

        $this->actingAs($student)
            ->get(route('student.courses.certificate', $course))
            ->assertInertia(fn ($page) => $page
                ->where('certificate.elements', null)
                ->where('certificate.name_position', null)
                ->where('certificate.course_position', null)
                ->where('certificate.serial_position', null));
    }

    public function test_admin_can_move_the_serial_number_and_save_custom_serial_text(): void
    {
        $admin = User::factory()->admin()->create();
        $design = CertificateDesign::factory()->create();

        $this->actingAs($admin)
            ->patch($this->updateUrl($design), $this->layout([
                'serial_x' => 20,
                'serial_y' => 70,
                'serial_size' => 50,
                'serial_text' => 'VIA-CUSTOM-42',
                'show_serial' => true,
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $design->refresh();

        $this->assertTrue($design->hasCustomTextPosition('serial'));
        $this->assertSame(['x' => 20.0, 'y' => 70.0, 'size' => 50.0], $design->textPosition('serial'));
        $this->assertSame('VIA-CUSTOM-42', $design->serial_text);
        $this->assertSame('VIA-CUSTOM-42', $design->customSerialText());

        $this->actingAs($admin)
            ->get(route('admin.certificates.designs.edit', $design))
            ->assertInertia(fn ($page) => $page
                ->where('design.serial', ['x' => 20, 'y' => 70, 'size' => 50])
                ->where('design.serial_text', 'VIA-CUSTOM-42')
                ->where('design.elements.serial', true));
    }

    public function test_custom_serial_text_and_position_are_used_on_generated_certificates(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->free()->create();
        $batch = Batch::createNext($course->id);
        $design = CertificateDesign::factory()->create([
            'serial_x' => 15,
            'serial_y' => 80,
            'serial_size' => 45,
            'serial_text' => 'ACADEMY-SN-001',
        ]);
        $this->studentInBatch($batch, 'Alice Example');

        $this->actingAs($admin)->post(route('admin.certificates.generate'), ['batch_id' => $batch->id, 'design_id' => $design->id]);

        $certificate = Certificate::query()->where('batch_id', $batch->id)->firstOrFail();

        $this->assertSame('ACADEMY-SN-001', $certificate->displaySerial());
        $this->assertNotSame('ACADEMY-SN-001', $certificate->serial);

        $this->actingAs($admin)
            ->get(route('admin.certificates.index', ['batch' => $batch->id]))
            ->assertInertia(fn ($page) => $page
                ->where('certificates.0.serial', 'ACADEMY-SN-001')
                ->where('certificates.0.serial_position', ['x' => 15, 'y' => 80, 'size' => 45]));
    }

    public function test_students_cannot_save_a_layout(): void
    {
        $student = User::factory()->student()->create();
        $design = CertificateDesign::factory()->create();

        $this->actingAs($student)
            ->patch($this->updateUrl($design), $this->layout(['show_qr' => false, 'student_name_x' => 1, 'student_name_y' => 1, 'student_name_size' => 30]))
            ->assertRedirect(route('student.dashboard'));

        $design->refresh();

        $this->assertTrue($design->show_qr);
        $this->assertFalse($design->hasCustomTextPosition('student_name'));
    }
}
