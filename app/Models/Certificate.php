<?php

namespace App\Models;

use Database\Factories\CertificateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'batch_id',
    'course_id',
    'certificate_design_id',
    'sequence',
    'serial',
    'issued_at',
    'published_at',
    'show_on_graduates',
])]
class Certificate extends Model
{
    /** @use HasFactory<CertificateFactory> */
    use HasFactory;

    public const SERIAL_PREFIX = 'VIA';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'issued_at' => 'datetime',
            'published_at' => 'datetime',
            'show_on_graduates' => 'boolean',
        ];
    }

    /**
     * @param  Builder<Certificate>  $query
     * @return Builder<Certificate>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at');
    }

    /**
     * @param  Builder<Certificate>  $query
     * @return Builder<Certificate>
     */
    public function scopeVisibleOnGraduates(Builder $query): Builder
    {
        return $query->published()->where('show_on_graduates', true);
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null;
    }

    public function isVisibleOnGraduates(): bool
    {
        return $this->isPublished() && $this->show_on_graduates;
    }

    public static function serialFor(int $sequence, ?int $year = null): string
    {
        return sprintf('%s-%d-%04d', self::SERIAL_PREFIX, $year ?? now()->year, $sequence);
    }

    public static function nextSequence(): int
    {
        return ((int) static::query()->max('sequence')) + 1;
    }

    /**
     * The public graduate profile the QR code of the certificate opens (no login needed).
     */
    public function verificationUrl(): string
    {
        return route('graduates.show', ['token' => $this->user->ensureCertificateToken()]);
    }

    /**
     * The uploaded design this certificate is printed on, or null for the default template.
     */
    public function designUrl(): ?string
    {
        return $this->certificate_design_id
            ? route('certificate-designs.file', $this->certificate_design_id)
            : null;
    }

    /**
     * What the page needs to draw this certificate on its design: where the QR code, the name and
     * the course title go, and which of them are shown. Everything is null on the default template,
     * where the built-in layout applies.
     *
     * @return array{qr: array{x: float, y: float, size: float}|null, elements: array{student_name: bool, course_title: bool, qr: bool, serial: bool}|null, name_position: array{x: float, y: float, size: float}|null, course_position: array{x: float, y: float, size: float}|null, serial_position: array{x: float, y: float, size: float}|null}
     */
    public function designLayout(): array
    {
        $design = $this->design;

        return [
            'qr' => $design?->qrPosition(),
            'elements' => $design?->visibleElements(),
            'name_position' => $design?->textPosition('student_name'),
            'course_position' => $design?->textPosition('course_title'),
            'serial_position' => $design?->textPosition('serial'),
        ];
    }

    /**
     * Text drawn on the certificate: design custom serial text when set, otherwise the issued serial.
     */
    public function displaySerial(): string
    {
        return $this->design?->customSerialText() ?? $this->serial;
    }

    /**
     * @return BelongsTo<CertificateDesign, $this>
     */
    public function design(): BelongsTo
    {
        return $this->belongsTo(CertificateDesign::class, 'certificate_design_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Batch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
