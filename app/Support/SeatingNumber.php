<?php

namespace App\Support;

use App\Models\Batch;
use App\Models\SiteContent;
use App\Models\StudentProfile;
use Illuminate\Support\Facades\DB;

class SeatingNumber
{
    public const DEFAULT_FORMAT = 'B{batch}-{year}-{seq:4}';

    public const SITE_DEFAULT_KEY = 'seating.default_format';

    /**
     * Tokens available in seating format templates.
     *
     * @return list<array{token: string, label: string}>
     */
    public static function tokens(): array
    {
        return [
            ['token' => '{batch}', 'label' => 'Batch number'],
            ['token' => '{year}', 'label' => 'Current year'],
            ['token' => '{seq}', 'label' => 'Sequence (unpadded)'],
            ['token' => '{seq:4}', 'label' => 'Sequence padded to 4 digits'],
            ['token' => '{seq:6}', 'label' => 'Sequence padded to 6 digits'],
        ];
    }

    public static function defaultFormat(): string
    {
        $stored = SiteContent::query()->where('key', self::SITE_DEFAULT_KEY)->value('value_en');

        return filled($stored) ? (string) $stored : self::DEFAULT_FORMAT;
    }

    public static function formatFor(Batch $batch): string
    {
        return filled($batch->seating_format)
            ? (string) $batch->seating_format
            : self::defaultFormat();
    }

    /**
     * Preview a seating number without consuming the batch sequence.
     */
    public static function preview(?string $format, Batch|int|null $batch = null, ?int $sequence = null): string
    {
        $template = filled($format) ? (string) $format : self::defaultFormat();
        $batchNumber = 1;
        $seq = $sequence ?? 1;

        if ($batch instanceof Batch) {
            $batchNumber = (int) $batch->number;
            $seq = $sequence ?? max(1, (int) ($batch->seating_next ?: 1));
        } elseif (is_int($batch)) {
            $batchNumber = $batch;
        }

        return self::render($template, $batchNumber, $seq);
    }

    /**
     * Assign the next seating number for a learner in a batch.
     * Regenerates when the learner moves to a different batch.
     */
    public static function assignTo(StudentProfile $profile, Batch $batch): string
    {
        return DB::transaction(function () use ($profile, $batch) {
            /** @var Batch $locked */
            $locked = Batch::query()->whereKey($batch->id)->lockForUpdate()->firstOrFail();
            $profile->refresh();

            if (
                filled($profile->seating_number)
                && (int) $profile->batch_id === (int) $locked->id
            ) {
                return (string) $profile->seating_number;
            }

            $sequence = max(1, (int) ($locked->seating_next ?: 1));
            $format = self::formatFor($locked);

            do {
                $candidate = self::render($format, (int) $locked->number, $sequence);
                $exists = StudentProfile::query()
                    ->where('seating_number', $candidate)
                    ->whereKeyNot($profile->id)
                    ->exists();
                $sequence++;
            } while ($exists);

            $locked->forceFill([
                'seating_format' => $format,
                'seating_next' => $sequence,
            ])->save();

            $profile->forceFill([
                'batch_id' => $locked->id,
                'seating_number' => $candidate,
            ])->save();

            return $candidate;
        });
    }

    public static function render(string $format, int $batchNumber, int $sequence): string
    {
        $replacements = [
            '{batch}' => (string) $batchNumber,
            '{year}' => now()->format('Y'),
            '{seq}' => (string) $sequence,
        ];

        $rendered = strtr($format, $replacements);

        return (string) preg_replace_callback(
            '/\{seq:(\d+)\}/',
            fn (array $matches) => str_pad((string) $sequence, (int) $matches[1], '0', STR_PAD_LEFT),
            $rendered,
        );
    }
}
