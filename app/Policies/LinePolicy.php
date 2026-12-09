<?php

namespace App\Policies;

use App\Models\Line;
use App\Models\User;

class LinePolicy extends FactoryScopedPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('master.view') || $user->can('board.view');
    }

    public function view(User $user, Line $line): bool
    {
        return ($user->can('master.view') || $user->can('board.view')) && $this->canAccessLineModel($user, $line);
    }

    public function create(User $user): bool
    {
        return $user->can('master.manage');
    }

    public function update(User $user, Line $line): bool
    {
        return $user->can('master.manage') && $this->canAccessLineModel($user, $line);
    }

    public function delete(User $user, Line $line): bool
    {
        return $user->can('master.manage') && $this->sameFactory($user, $line);
    }
}
