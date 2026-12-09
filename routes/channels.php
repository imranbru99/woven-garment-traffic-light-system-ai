<?php

use App\Models\Line;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('factory.{factoryId}', function (User $user, int $factoryId): bool {
    return $user->canAccessFactory($factoryId);
});

Broadcast::channel('factory.{factoryId}.line.{lineId}', function (User $user, int $factoryId, int $lineId): bool {
    if (! $user->canAccessFactory($factoryId)) {
        return false;
    }

    $line = Line::withoutGlobalScopes()
        ->where('factory_id', $factoryId)
        ->find($lineId);

    return $line ? $user->canAccessLine($line) : false;
});
