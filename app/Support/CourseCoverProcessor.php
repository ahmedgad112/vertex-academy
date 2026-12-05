<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class CourseCoverProcessor
{
    public const DISK = 'public';

    public const DIRECTORY = 'course-covers';

    public const MAX_DIMENSION = 1200;

    public const JPEG_QUALITY = 82;

    public function store(UploadedFile $file, int $courseId, ?string $previousPath = null): string
    {
        $image = $this->loadImage($file);
        $resized = $this->resizeToMaxDimension($image, self::MAX_DIMENSION);

        ob_start();
        imagejpeg($resized, null, self::JPEG_QUALITY);
        $binary = ob_get_clean();

        imagedestroy($image);
        if ($resized !== $image) {
            imagedestroy($resized);
        }

        if ($binary === false || $binary === '') {
            throw new RuntimeException('Unable to encode the course cover.');
        }

        $path = self::DIRECTORY.'/'.$courseId.'.jpg';

        Storage::disk(self::DISK)->put($path, $binary);

        if ($previousPath && $previousPath !== $path) {
            Storage::disk(self::DISK)->delete($previousPath);
        }

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    protected function loadImage(UploadedFile $file): \GdImage
    {
        $contents = file_get_contents($file->getRealPath());

        if ($contents === false) {
            throw ValidationException::withMessages([
                'cover' => __('course.cover.invalid'),
            ]);
        }

        $image = @imagecreatefromstring($contents);

        if ($image === false) {
            throw ValidationException::withMessages([
                'cover' => __('course.cover.invalid'),
            ]);
        }

        return $this->applyExifOrientation($image, $file->getRealPath());
    }

    protected function resizeToMaxDimension(\GdImage $image, int $maxDimension): \GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);

        if ($width <= $maxDimension && $height <= $maxDimension) {
            return $image;
        }

        $scale = $maxDimension / max($width, $height);
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));

        $resized = imagecreatetruecolor($targetWidth, $targetHeight);
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        return $resized;
    }

    protected function applyExifOrientation(\GdImage $image, string $path): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($path);

        if (! is_array($exif) || ! isset($exif['Orientation'])) {
            return $image;
        }

        $rotated = match ((int) $exif['Orientation']) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => null,
        };

        if ($rotated instanceof \GdImage) {
            imagedestroy($image);

            return $rotated;
        }

        return $image;
    }
}
