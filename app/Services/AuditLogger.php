<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;

/**
 * Writes the append-only audit trail (who did what, when, to which entity).
 */
class AuditLogger
{
    /** Attributes that must never be written to the log. */
    protected const HIDDEN = ['password', 'remember_token'];

    public function log(
        string $action,
        Model $entity,
        string $description,
        array $old = [],
        array $new = [],
        ?User $actor = null,
    ): AuditLog {
        $actor ??= Auth::user();
        $request = request();

        return AuditLog::create([
            'user_id' => $actor?->id,
            'action' => $action,
            'entity_type' => class_basename($entity),
            'entity_id' => $entity->getKey(),
            'description' => mb_substr($description, 0, 500),
            'old_values' => $old ? Arr::except($old, self::HIDDEN) : null,
            'new_values' => $new ? Arr::except($new, self::HIDDEN) : null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 255) : null,
            'created_at' => now(),
        ]);
    }

    /**
     * Log the attributes changed by the last save() on $model.
     */
    public function logChanges(string $action, Model $model, string $description, ?User $actor = null): ?AuditLog
    {
        $new = Arr::except($model->getChanges(), ['updated_at']);

        if ($new === []) {
            return null;
        }

        $old = Arr::only($model->getPrevious(), array_keys($new));

        return $this->log($action, $model, $description, $this->scalarize($old), $this->scalarize($new), $actor);
    }

    /** Convert enums / dates to plain scalars so they can be stored as JSON. */
    protected function scalarize(array $values): array
    {
        return array_map(function ($v) {
            return match (true) {
                $v instanceof \BackedEnum => $v->value,
                $v instanceof \DateTimeInterface => $v->format('Y-m-d H:i:s'),
                default => $v,
            };
        }, $values);
    }
}
