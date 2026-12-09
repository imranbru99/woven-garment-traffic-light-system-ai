<?php

namespace App\Policies;

use App\Models\Line;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

abstract class FactoryScopedPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return null;
    }

    protected function sameFactory(User $user, Model $model): bool
    {
        if (! isset($model->factory_id)) {
            return false;
        }

        return $user->canAccessFactory((int) $model->factory_id);
    }

    protected function canAccessLineModel(User $user, Model $model): bool
    {
        if (! $this->sameFactory($user, $model)) {
            return false;
        }

        if ($model instanceof Line) {
            return $user->canAccessLine($model);
        }

        if (isset($model->line_id) && $model->line_id !== null) {
            $line = $model->relationLoaded('line') ? $model->line : Line::withoutGlobalScopes()->find($model->line_id);

            return $line ? $user->canAccessLine($line) : false;
        }

        return true;
    }
}
