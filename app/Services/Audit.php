<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/** audit_logs (docs/06 Auditoria): who changed what, before/after, IP. */
class Audit
{
    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public static function log(string $action, ?Model $subject = null, array $before = [], array $after = []): void
    {
        AuditLog::query()->create([
            'user_id' => auth()->id(),
            'action' => $action,
            'auditable_type' => $subject?->getMorphClass(),
            'auditable_id' => $subject?->getKey(),
            'before' => $before ?: null,
            'after' => $after ?: null,
            'ip' => request()->ip(),
        ]);
    }

    /** Saves the model and logs only the attributes that changed. */
    public static function save(string $action, Model $model): void
    {
        $dirty = $model->getDirty();
        if ($model->exists && $dirty === []) {
            return;
        }
        $before = $model->exists ? array_intersect_key($model->getOriginal(), $dirty) : [];
        $model->save();
        self::log($action, $model, $before, array_intersect_key($model->getAttributes(), $dirty));
    }
}
