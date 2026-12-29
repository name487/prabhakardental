<?php

namespace App\Models\Concerns;

use LogicException;

/**
 * Clinical records using this trait can never be changed or removed; corrections are new rows.
 */
trait AppendOnly
{
    public static function bootAppendOnly(): void
    {
        static::updating(fn () => throw new LogicException(static::class.' records are append-only.'));
        static::deleting(fn () => throw new LogicException(static::class.' records are append-only.'));
    }

    public function getUpdatedAtColumn(): ?string
    {
        return null;
    }
}
