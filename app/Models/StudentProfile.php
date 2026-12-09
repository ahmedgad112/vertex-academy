<?php

namespace App\Models;

use App\Support\AcademicId;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'batch_id',
    'academic_id',
    'seating_number',
    'id_passport',
    'phone',
    'affiliation',
    'country',
    'nationality',
    'job_title_id',
    'governorate',
    'date_of_birth',
    'certificates_note',
    'photo_path',
    'id_document_path',
    'certificate_path',
])]
class StudentProfile extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ensureAcademicId(): string
    {
        return AcademicId::assignTo($this);
    }

    /**
     * @return BelongsTo<Batch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    /**
     * @return BelongsTo<JobTitle, $this>
     */
    public function jobTitle(): BelongsTo
    {
        return $this->belongsTo(JobTitle::class);
    }

    public function photoUrl(): ?string
    {
        $userUrl = $this->user?->photoUrl();

        if ($userUrl) {
            return $userUrl;
        }

        if (! $this->photo_path) {
            return null;
        }

        return asset('storage/'.$this->photo_path);
    }
}
