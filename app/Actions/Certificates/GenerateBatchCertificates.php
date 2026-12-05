<?php

namespace App\Actions\Certificates;

use App\Models\Batch;
use App\Models\Certificate;
use App\Models\CertificateDesign;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class GenerateBatchCertificates
{
    /**
     * Issue a certificate to every student of the batch that does not hold one yet.
     * Students who already hold one keep their serial number.
     *
     * When a design is given, every certificate of the batch (new and existing) is printed on it;
     * without one, certificates keep the design they already have (the default template for new ones).
     *
     * @return Collection<int, Certificate>
     */
    public function handle(Batch $batch, ?CertificateDesign $design = null): Collection
    {
        DB::transaction(function () use ($batch, $design): void {
            $students = User::query()
                ->whereHas('studentProfile', fn ($profile) => $profile->where('batch_id', $batch->id))
                ->orderBy('name')
                ->get();

            $batch->loadMissing('courses:id');
            $courseIds = $batch->courseIds();

            if ($courseIds === []) {
                return;
            }

            foreach ($students as $student) {
                foreach ($courseIds as $courseId) {
                    $alreadyIssued = Certificate::query()
                        ->where('user_id', $student->id)
                        ->where('batch_id', $batch->id)
                        ->where('course_id', $courseId)
                        ->exists();

                    if ($alreadyIssued) {
                        continue;
                    }

                    $student->ensureCertificateToken();

                    $sequence = Certificate::nextSequence();

                    Certificate::query()->create([
                        'user_id' => $student->id,
                        'batch_id' => $batch->id,
                        'course_id' => $courseId,
                        'certificate_design_id' => $design?->id,
                        'sequence' => $sequence,
                        'serial' => Certificate::serialFor($sequence),
                        'issued_at' => now(),
                    ]);
                }
            }

            if ($design !== null) {
                Certificate::query()
                    ->where('batch_id', $batch->id)
                    ->update(['certificate_design_id' => $design->id]);
            }
        });

        return $this->forBatch($batch);
    }

    /**
     * @return Collection<int, Certificate>
     */
    public function forBatch(Batch $batch): Collection
    {
        return Certificate::query()
            ->with(['user:id,name,certificate_token', 'course:id,title', 'design'])
            ->where('batch_id', $batch->id)
            ->orderBy('sequence')
            ->get();
    }
}
