<?php

namespace App\Enums;

enum MaterialType: string
{
    case Video = 'video';
    case Pdf = 'pdf';

    /**
     * @return list<string>
     */
    public static function allowedExtensions(): array
    {
        return ['pdf', 'mp4', 'webm', 'mov'];
    }

    public static function fromExtension(string $extension): self
    {
        return strtolower($extension) === 'pdf' ? self::Pdf : self::Video;
    }

    public function label(): string
    {
        return match ($this) {
            self::Video => __('material.type.video'),
            self::Pdf => __('material.type.pdf'),
        };
    }
}
