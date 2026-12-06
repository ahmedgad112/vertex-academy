<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use App\Models\CertificateDesign;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Saves how a design is laid out: where the QR code, the student name and the course title go,
 * and which of them are shown. The text elements and the toggles are optional, so a request that
 * only moves the QR code keeps working; a text element needs its x, y and size together, and
 * sending all three empty puts it back to the built-in position.
 */
class UpdateCertificateDesignLayoutRequest extends FormRequest
{
    /**
     * A little slack so an element dragged right to the edge is not rejected by rounding.
     */
    private const TOLERANCE = 0.05;

    public function authorize(): bool
    {
        return $this->user()?->hasPermission(Permission::ManageCertificates) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'qr_x' => ['required', 'numeric', 'between:0,100'],
            'qr_y' => ['required', 'numeric', 'between:0,100'],
            'qr_size' => ['required', 'numeric', 'between:'.CertificateDesign::QR_MIN_SIZE.','.CertificateDesign::QR_MAX_SIZE],
            'show_student_name' => ['sometimes', 'boolean'],
            'show_course_title' => ['sometimes', 'boolean'],
            'show_qr' => ['sometimes', 'boolean'],
            'show_serial' => ['sometimes', 'boolean'],
            'serial_text' => ['nullable', 'string', 'max:120'],
        ];

        foreach (CertificateDesign::TEXT_ELEMENTS as $element => $limits) {
            $others = collect(['x', 'y', 'size'])->map(fn (string $field) => "{$element}_{$field}");

            foreach ($others as $field) {
                $together = $others->reject(fn (string $other) => $other === $field)->implode(',');

                $rules[$field] = ['nullable', 'required_with:'.$together, 'numeric'];
            }

            $rules["{$element}_x"][] = 'between:0,100';
            $rules["{$element}_y"][] = 'between:0,100';
            $rules["{$element}_size"][] = 'between:'.$limits['min'].','.$limits['max'];
        }

        return $rules;
    }

    /**
     * Every element has to stay on the page.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $this->checkOnPage($validator, 'qr', CertificateDesign::PAGE_ASPECT);

                foreach (CertificateDesign::TEXT_ELEMENTS as $element => $limits) {
                    if ($this->filled("{$element}_x")) {
                        $this->checkOnPage($validator, $element, $limits['height'] / $limits['size']);
                    }
                }
            },
        ];
    }

    /**
     * @param  float  $heightRatio  The height of the element (percent of the page height) per percent of its width.
     */
    private function checkOnPage(Validator $validator, string $prefix, float $heightRatio): void
    {
        $size = (float) $this->input("{$prefix}_size");

        if ((float) $this->input("{$prefix}_x") + $size > 100 + self::TOLERANCE) {
            $validator->errors()->add("{$prefix}_x", 'This element would go past the right edge of the certificate.');
        }

        if ((float) $this->input("{$prefix}_y") + $size * $heightRatio > 100 + self::TOLERANCE) {
            $validator->errors()->add("{$prefix}_y", 'This element would go past the bottom edge of the certificate.');
        }
    }
}
