<?php

namespace App\Console\Commands;

use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Models\Batch;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Support\SeatingNumber;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Signature('students:import {file : CSV with the columns name,email,id_passport,phone,country,affiliation} {--batch=1 : Batch number the students belong to} {--course= : Slug of the course the students are enrolled in} {--credentials= : Where to write the generated passwords (CSV)}')]
#[Description('Create student accounts from a CSV file, enrol them in a course and put them in a batch')]
class ImportStudents extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $file = (string) $this->argument('file');

        if (! is_file($file)) {
            $this->error("File not found: {$file}");

            return self::FAILURE;
        }

        $batch = Batch::query()->where('number', (int) $this->option('batch'))->first();

        if ($batch === null) {
            $this->error('Batch '.(int) $this->option('batch').' does not exist.');

            return self::FAILURE;
        }

        $course = null;

        if (filled($this->option('course'))) {
            $course = Course::query()->where('slug', $this->option('course'))->first();

            if ($course === null) {
                $this->error("Course not found: {$this->option('course')}");

                return self::FAILURE;
            }
        }

        $rows = $this->readRows($file);

        if ($rows === []) {
            $this->error('The file has no student rows.');

            return self::FAILURE;
        }

        $credentials = [];
        $created = 0;
        $existing = 0;

        DB::transaction(function () use ($rows, $batch, $course, &$credentials, &$created, &$existing): void {
            if ($course !== null && ! $batch->courses()->where('courses.id', $course->id)->exists()) {
                $batch->courses()->syncWithoutDetaching([$course->id]);
            }

            foreach ($rows as $row) {
                $user = User::query()->where('email', $row['email'])->first();

                if ($user === null) {
                    $idPassport = $row['id_passport'] !== '' ? mb_strtoupper($row['id_passport']) : '';
                    $password = $idPassport !== '' ? $idPassport : Str::password(10, symbols: false);

                    $user = new User;
                    $user->forceFill([
                        'name' => $row['name'],
                        'email' => $row['email'],
                        'password' => $password,
                        'role' => UserRole::Learner,
                        'is_active' => true,
                        'email_verified_at' => now(),
                    ])->save();

                    $credentials[] = [
                        'name' => $user->name,
                        'email' => $user->email,
                        'id_passport' => $idPassport,
                        'password' => $password,
                    ];

                    $created++;
                } else {
                    $existing++;
                }

                $profile = $user->studentProfile()->updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'batch_id' => $batch->id,
                        'id_passport' => $row['id_passport'] !== '' ? mb_strtoupper($row['id_passport']) : $user->studentProfile?->id_passport,
                        'phone' => $row['phone'] !== '' ? $row['phone'] : $user->studentProfile?->phone,
                        'country' => $row['country'] !== '' ? $row['country'] : $user->studentProfile?->country,
                        'affiliation' => $row['affiliation'] !== '' ? $row['affiliation'] : $user->studentProfile?->affiliation,
                    ],
                );

                SeatingNumber::assignTo($profile, $batch);

                if ($course !== null) {
                    Enrollment::query()->firstOrCreate(
                        ['user_id' => $user->id, 'course_id' => $course->id],
                        [
                            'status' => EnrollmentStatus::Active,
                            'amount_paid_cents' => 0,
                            'currency' => $course->currency,
                            'unlocked_at' => now(),
                        ],
                    );
                }
            }
        });

        $this->writeCredentials($credentials);

        $this->info("{$created} account(s) created, {$existing} already existed, all placed in {$batch->name}.");

        if ($course !== null) {
            $this->info("Enrolled in: {$course->title}");
        }

        return self::SUCCESS;
    }

    /**
     * @return list<array{name: string, email: string, id_passport: string, phone: string, country: string, affiliation: string}>
     */
    protected function readRows(string $file): array
    {
        $handle = fopen($file, 'r');
        $header = null;
        $rows = [];

        while (($line = fgetcsv($handle, escape: '\\')) !== false) {
            if ($header === null) {
                $header = array_map(fn (?string $column) => trim(str_replace("\xEF\xBB\xBF", '', (string) $column)), $line);

                continue;
            }

            if (count($line) !== count($header)) {
                continue;
            }

            $record = array_combine($header, array_map(fn (?string $value) => trim((string) $value), $line));

            if (($record['name'] ?? '') === '' || ($record['email'] ?? '') === '') {
                continue;
            }

            $rows[] = [
                'name' => $record['name'],
                'email' => Str::lower($record['email']),
                'id_passport' => $record['id_passport'] ?? '',
                'phone' => $record['phone'] ?? '',
                'country' => $record['country'] ?? '',
                'affiliation' => $record['affiliation'] ?? '',
            ];
        }

        fclose($handle);

        return $rows;
    }

    /**
     * @param  list<array{name: string, email: string, id_passport: string, password: string}>  $credentials
     */
    protected function writeCredentials(array $credentials): void
    {
        if ($credentials === []) {
            return;
        }

        $path = $this->option('credentials') ?: storage_path('app/imports/credentials-'.now()->format('Ymd-His').'.csv');

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }

        $handle = fopen($path, 'w');
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, ['name', 'email', 'id_passport', 'password'], escape: '\\');

        foreach ($credentials as $credential) {
            fputcsv($handle, $credential, escape: '\\');
        }

        fclose($handle);

        $this->info("Generated passwords saved to: {$path}");
    }
}
