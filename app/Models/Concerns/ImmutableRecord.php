<?php

namespace App\Models\Concerns;

use DomainException;

trait ImmutableRecord
{
    public static function bootImmutableRecord(): void
    {
        static::updating(function (): void {
            throw new DomainException('Inspection history is immutable and cannot be modified. Record an audit log entry instead.');
        });

        static::deleting(function (): void {
            throw new DomainException('Inspection history is immutable and cannot be deleted.');
        });
    }
}
