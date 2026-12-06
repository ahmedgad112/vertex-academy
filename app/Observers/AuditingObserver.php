<?php

namespace App\Observers;

use App\Support\ActivityLogger;
use Illuminate\Database\Eloquent\Model;

class AuditingObserver
{
    public function created(Model $model): void
    {
        ActivityLogger::auditModel($model, 'created');
    }

    public function updated(Model $model): void
    {
        if ($model->wasChanged()) {
            ActivityLogger::auditModel($model, 'updated');
        }
    }

    public function deleted(Model $model): void
    {
        ActivityLogger::auditModel($model, 'deleted');
    }
}
