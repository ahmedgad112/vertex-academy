<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ProfilePhotoProcessor
{
    public const DISK = 'public';

    public const DIRECTORY = 'profile-photos';

    public const MAX_DIMENSION = 800;

    public const JPEG_QUALITY = 82;

    /**
     * Compress and store a profile photo as a JPEG under the public disk.
     */
    public function store(UploadedFile $file, int $userId, ?string $previousPath = null): string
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
            throw new RuntimeException('Unable to encode the profile photo.');
        }

        $path = self::DIRECTORY.'/'.$userId.'.jpg';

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
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: '');
        $mime = (string) $file->getMimeType();

        if (in_array($extension, ['heic', 'heif'], true) || str_contains($mime, 'heic') || str_contains($mime, 'heif')) {
            return $this->loadHeic($file);
        }

        $contents = file_get_contents($file->getRealPath());

        if ($contents === false) {
            throw ValidationException::withMessages([
                'photo' => __('portal.profile.photo_invalid'),
            ]);
        }

        $image = @imagecreatefromstring($contents);

        if ($image === false) {
            throw ValidationException::withMessages([
                'photo' => __('portal.profile.photo_invalid'),
            ]);
        }

        return $this->applyExifOrientation($image, $file->getRealPath());
    }

    protected function loadHeic(UploadedFile $file): \GdImage
    {
        if (! extension_loaded('imagick')) {
            throw ValidationException::withMessages([
                'photo' => __('portal.profile.photo_heic_unavailable'),
            ]);
        }

        try {
            $imagick = new \Imagick($file->getRealPath());
            $imagick->setImageFormat('jpeg');
            $blob = $imagick->getImageBlob();
            $imagick->clear();
            $imagick->destroy();
        } catch (\Throwable) {
            throw ValidationException::withMessages([
                'photo' => __('portal.profile.photo_heic_unavailable'),
            ]);
        }

        $image = @imagecreatefromstring($blob);

        if ($image === false) {
            throw ValidationException::withMessages([
                'photo' => __('portal.profile.photo_invalid'),
            ]);
        }

        return $image;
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
