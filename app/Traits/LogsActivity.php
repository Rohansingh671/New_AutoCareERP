<?php

namespace App\Traits;

use App\Services\ActivityLogger;

trait LogsActivity
{
    /**
     * Temporary storage for old/new values between updating → updated events.
     * Stored outside Eloquent's $attributes to avoid being persisted to the DB.
     */
    protected array $logOldValues = [];
    protected array $logNewValues = [];

    public static function bootLogsActivity(): void
    {
        static::created(function ($model) {
            ActivityLogger::logCreated($model);
        });

        static::updating(function ($model) {
            $model->logNewValues = $model->getDirty();
            // Store original values of dirty fields
            $original = [];
            foreach (array_keys($model->getDirty()) as $key) {
                $original[$key] = $model->getOriginal($key);
            }
            $model->logOldValues = $original;
        });

        static::updated(function ($model) {
            $oldValues = $model->logOldValues;
            $newValues = $model->logNewValues;

            if (!empty($newValues)) {
                ActivityLogger::logUpdated($model, null, $oldValues, $newValues);
            }

            $model->logOldValues = [];
            $model->logNewValues = [];
        });

        static::deleting(function ($model) {
            ActivityLogger::logDeleted($model);
        });
    }
}
