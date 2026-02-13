<?php

namespace App\Traits;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * AuditLogTrait
 *
 * Attach to models for automatic audit logging on create, update and delete.
 * This trait writes a simplified audit log record to `audit_logs` table.
 */
trait AuditLogTrait
{
    protected static $oldAuditData = [];

    public static function bootAuditLogTrait(): void
    {
        static::created(function ($model) {
            static::writeAudit($model, 'created', null, $model->getAttributes());
        });

        static::updating(function ($model) {
            static::$oldAuditData[$model->getKey()] = $model->getOriginal();
        });

        static::updated(function ($model) {
            $before = static::$oldAuditData[$model->getKey()] ?? null;
            static::writeAudit($model, 'updated', $before, $model->getChanges());
            unset(static::$oldAuditData[$model->getKey()]);
        });

      static::deleted(function ($model) {
    try {
        $model->timestamps = false;

        static::writeAudit(
            $model,
            'deleted',
            $model->getOriginal(),
            null
        );
    } catch (\Throwable $e) {
        logger()->error("Audit log failed on delete: " . $e->getMessage());
    }
});





    }
        public function recordAuditAction(string $action, $before = null, $after = null): void
    {
        static::writeAudit($this, $action, $before, $after);
    }


    protected static function writeAudit($model, string $action, $before = null, $after = null): void
{
    try {
        $user = Auth::user();
        $model->timestamps = false;

        $ignoreFields = ['payment_data', 'metadata', 'settings'];

        $cleanBefore = $before ? collect($before)->except($ignoreFields)->toArray() : null;
        $cleanAfter  = $after  ? collect($after)->except($ignoreFields)->toArray() : null;

        $diffBefore = [];
        $diffAfter  = [];

        if ($cleanBefore && $cleanAfter) {
            foreach ($cleanAfter as $key => $value) {
                if (!isset($cleanBefore[$key]) || $cleanBefore[$key] !== $value) {
                    $diffBefore[$key] = $cleanBefore[$key] ?? null;
                    $diffAfter[$key]  = $value;
                }
            }
        }

        AuditLog::create([
            'tenant_id'   => $model->tenant_id ?? ($user->tenant_id ?? null),
            'user_id'     => $user->id ?? null,
            'action'      => $action,
            'model'       => get_class($model),
            'model_id'    => $model->getKey(),
            'before_data' => $diffBefore ? json_encode($diffBefore) : null,
            'after_data'  => $diffAfter  ? json_encode($diffAfter)  : null,
        ]);

    } catch (\Throwable $e) {
        logger()->error('Audit log failed: '.$e->getMessage());
    }
}

}