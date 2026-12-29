<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use BackedEnum;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * Records every create, update and delete, with old and new values, in the audit log.
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(fn (Model $model) => $model->writeAudit('created', array_keys($model->getAttributes()), false));
        static::updated(fn (Model $model) => $model->writeAudit('updated', array_keys($model->getChanges()), true));
        static::deleted(fn (Model $model) => $model->writeAudit('deleted', array_keys($model->getAttributes()), false));
    }

    /** @param list<string> $keys */
    protected function writeAudit(string $action, array $keys, bool $withOld): void
    {
        $ignored = ['id', 'created_at', 'updated_at', 'password', 'remember_token', 'last_login_at', 'deleted_at'];
        $changes = [];

        foreach (array_diff($keys, $ignored) as $key) {
            $new = $this->auditValue($this->getAttribute($key));
            if ($withOld) {
                $changes[$key] = ['old' => $this->auditValue($this->getOriginal($key)), 'new' => $new];
            } elseif ($new !== null) {
                $changes[$key] = ['new' => $new];
            }
        }

        if (in_array('password', $keys, true) && $withOld) {
            $changes['password'] = ['old' => '[hidden]', 'new' => '[changed]'];
        }

        if ($changes === []) {
            return;
        }

        $type = class_basename($this);
        AuditLog::record(
            $action,
            $type.' '.$action,
            $this,
            $type === 'Patient' ? $this->getKey() : ($this->getAttributes()['patient_id'] ?? null),
            $changes,
        );
    }

    private function auditValue(mixed $value): mixed
    {
        return match (true) {
            $value instanceof BackedEnum => $value->value,
            $value instanceof DateTimeInterface => $value->format('Y-m-d H:i:s'),
            default => $value,
        };
    }
}
