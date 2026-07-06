<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;

class ActivityLogger
{
    /**
     * Log an activity.
     */
    public static function log(
        string $action,
        ?Model $model = null,
        ?string $description = null,
        ?array $oldValues = null,
        ?array $newValues = null
    ): void {
        try {
            $user = Auth::user();

            ActivityLog::create([
                'company_id' => $user?->company_id,
                'user_id' => $user?->id,
                'action' => $action,
                'model_type' => $model ? get_class($model) : null,
                'model_id' => $model?->getKey(),
                'description' => $description,
                'old_values' => $oldValues,
                'new_values' => $newValues,
                'ip_address' => Request::ip(),
                'user_agent' => Request::userAgent(),
                'created_at' => now(),
            ]);
        } catch (\Exception $e) {
            // Silently fail — audit logging should never break the app
            Log::warning('ActivityLogger failed: ' . $e->getMessage());
        }
    }

    public static function logCreated(Model $model, ?string $description = null): void
    {
        $desc = $description ?? 'Created ' . class_basename($model) . ' #' . $model->getKey();
        self::log('created', $model, $desc, null, $model->getAttributes());
    }

    public static function logUpdated(Model $model, ?string $description = null, ?array $oldValues = null, ?array $newValues = null): void
    {
        $desc = $description ?? 'Updated ' . class_basename($model) . ' #' . $model->getKey();
        self::log('updated', $model, $desc, $oldValues, $newValues);
    }

    public static function logDeleted(Model $model, ?string $description = null): void
    {
        $desc = $description ?? 'Deleted ' . class_basename($model) . ' #' . $model->getKey();
        self::log('deleted', $model, $desc, $model->getAttributes(), null);
    }

    public static function logLogin(): void
    {
        self::log('login', null, 'User logged in');
    }

    public static function logLogout(): void
    {
        self::log('logout', null, 'User logged out');
    }

    public static function logPrinted(Model $model, ?string $description = null): void
    {
        $desc = $description ?? 'Printed ' . class_basename($model) . ' #' . $model->getKey();
        self::log('printed', $model, $desc);
    }

    public static function logLocked(Model $model, ?string $description = null): void
    {
        $desc = $description ?? 'Locked ' . class_basename($model) . ' #' . $model->getKey();
        self::log('locked', $model, $desc);
    }

    public static function logCancelled(Model $model, ?string $description = null): void
    {
        $desc = $description ?? 'Cancelled ' . class_basename($model) . ' #' . $model->getKey();
        self::log('cancelled', $model, $desc);
    }
}
