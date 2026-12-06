<?php

namespace App\Models;

use Database\Factories\CertificateDesignFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;

#[Fillable([
    'name',
    'path',
    'original_name',
    'size_bytes',
    'qr_x',
    'qr_y',
    'qr_size',
    'show_student_name',
    'show_course_title',
    'show_qr',
    'show_serial',
    'student_name_x',
    'student_name_y',
    'student_name_size',
    'course_title_x',
    'course_title_y',
    'course_title_size',
    'serial_x',
    'serial_y',
    'serial_size',
    'serial_text',
    'uploaded_by',
])]
class CertificateDesign extends Model
{
    /** @use HasFactory<CertificateDesignFactory> */
    use HasFactory;

    /**
     * Designs live on the private disk and are only served through an authorized controller.
     */
    public const DISK = 'local';

    public const DIRECTORY = 'certificate-designs';

    /**
     * The certificate page is A4 landscape: width divided by height.
     */
    public const PAGE_ASPECT = 841.89 / 595.28;

    /**
     * Where the QR code goes when the admin has not placed it: left and top in percent of the
     * page width and height, size in percent of the page width.
     *
     * @var array{x: float, y: float, size: float}
     */
    public const DEFAULT_QR = ['x' => 62.0, 'y' => 87.4, 'size' => 6.2];

    public const QR_MIN_SIZE = 3.0;

    public const QR_MAX_SIZE = 25.0;

    /**
     * The text elements an admin can move and resize. x and y are the left and top edge of the
     * text box in percent of the page width and height, size is the box width in percent of the
     * page width. height is the box height (percent of the page height) at the default size; it
     * grows with the width so the box (and the text inside it) scales evenly. min and max limit
     * the width. Course title defaults sit just below the gold divider on the attendance template.
     *
     * @var array<string, array{x: float, y: float, size: float, height: float, min: float, max: float}>
     */
    public const TEXT_ELEMENTS = [
        'student_name' => ['x' => 24.0, 'y' => 36.6, 'size' => 52.0, 'height' => 4.6, 'min' => 15.0, 'max' => 100.0],
        'course_title' => ['x' => 12.0, 'y' => 56.0, 'size' => 76.0, 'height' => 6.6, 'min' => 20.0, 'max' => 100.0],
        // Y sits above the attendance template’s bottom border so the editor chrome stays on-canvas.
        'serial' => ['x' => 30.0, 'y' => 87.5, 'size' => 40.0, 'height' => 3.2, 'min' => 15.0, 'max' => 100.0],
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'qr_x' => 'float',
            'qr_y' => 'float',
            'qr_size' => 'float',
            'show_student_name' => 'boolean',
            'show_course_title' => 'boolean',
            'show_qr' => 'boolean',
            'show_serial' => 'boolean',
            'student_name_x' => 'float',
            'student_name_y' => 'float',
            'student_name_size' => 'float',
            'course_title_x' => 'float',
            'course_title_y' => 'float',
            'course_title_size' => 'float',
            'serial_x' => 'float',
            'serial_y' => 'float',
            'serial_size' => 'float',
        ];
    }

    public function hasCustomQrPosition(): bool
    {
        return $this->qr_x !== null && $this->qr_y !== null && $this->qr_size !== null;
    }

    /**
     * The saved QR code position, or the default one when none was saved.
     *
     * @return array{x: float, y: float, size: float}
     */
    public function qrPosition(): array
    {
        if (! $this->hasCustomQrPosition()) {
            return self::DEFAULT_QR;
        }

        return ['x' => $this->qr_x, 'y' => $this->qr_y, 'size' => $this->qr_size];
    }

    /**
     * Whether the admin saved a position for one of the text elements.
     *
     * @param  'student_name'|'course_title'|'serial'  $element
     */
    public function hasCustomTextPosition(string $element): bool
    {
        return $this->getAttribute("{$element}_x") !== null
            && $this->getAttribute("{$element}_y") !== null
            && $this->getAttribute("{$element}_size") !== null;
    }

    /**
     * The saved position of a text element, or the built-in one when none was saved.
     *
     * @param  'student_name'|'course_title'|'serial'  $element
     * @return array{x: float, y: float, size: float}
     */
    public function textPosition(string $element): array
    {
        if (! $this->hasCustomTextPosition($element)) {
            $default = self::TEXT_ELEMENTS[$element];

            return ['x' => $default['x'], 'y' => $default['y'], 'size' => $default['size']];
        }

        return [
            'x' => (float) $this->getAttribute("{$element}_x"),
            'y' => (float) $this->getAttribute("{$element}_y"),
            'size' => (float) $this->getAttribute("{$element}_size"),
        ];
    }

    /**
     * Which elements are drawn on certificates of this design. All of them by default.
     *
     * @return array{student_name: bool, course_title: bool, qr: bool, serial: bool}
     */
    public function visibleElements(): array
    {
        return [
            'student_name' => (bool) ($this->show_student_name ?? true),
            'course_title' => (bool) ($this->show_course_title ?? true),
            'qr' => (bool) ($this->show_qr ?? true),
            'serial' => (bool) ($this->show_serial ?? true),
        ];
    }

    /**
     * Custom serial label saved on the design, or null to use each certificate's real serial.
     */
    public function customSerialText(): ?string
    {
        $text = trim((string) ($this->serial_text ?? ''));

        return $text !== '' ? $text : null;
    }

    /**
     * @return HasMany<Certificate, $this>
     */
    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function url(): string
    {
        return route('certificate-designs.file', $this);
    }

    public function sizeLabel(): string
    {
        return Number::fileSize($this->size_bytes);
    }

    public function deleteFile(): void
    {
        Storage::disk(self::DISK)->delete($this->path);
    }
}
