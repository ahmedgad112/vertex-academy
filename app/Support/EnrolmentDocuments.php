<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * ID / passport scans and certificates uploaded on the enrol form. They hold personal data,
 * so they live on the private disk and are only streamed through authorised routes.
 */
class EnrolmentDocuments
{
    public const DISK = 'local';

    /** Largest upload, in kilobytes (5 MB). */
    public const MAX_KILOBYTES = 5120;

    public const MIMES = 'pdf,jpg,jpeg,png,webp';

    /**
     * @return list<string>
     */
    public static function rules(bool $required = true): array
    {
        return [$required ? 'required' : 'nullable', 'file', 'mimes:'.self::MIMES, 'max:'.self::MAX_KILOBYTES];
    }

    public static function store(UploadedFile $file, string $document): string
    {
        return $file->store("enrolment/{$document}s", self::DISK);
    }

    public static function delete(?string $path): void
    {
        if (filled($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    /**
     * Path of one of the user's documents ('id' or 'certificate'), from whichever profile they have.
     */
    public static function pathFor(User $user, string $document): ?string
    {
        $column = $document === 'id' ? 'id_document_path' : 'certificate_path';

        return $user->studentProfile?->{$column} ?? $user->instructorProfile?->{$column};
    }

    public static function respond(User $user, string $document): StreamedResponse
    {
        $path = self::pathFor($user, $document);

        abort_unless(filled($path) && Storage::disk(self::DISK)->exists($path), 404);

        $name = str($user->name)->slug()->append('-', $document, '.', pathinfo($path, PATHINFO_EXTENSION))->toString();

        return Storage::disk(self::DISK)->response($path, $name, [], 'inline');
    }
}
