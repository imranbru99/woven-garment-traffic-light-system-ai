<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Workstation;

class WorkstationPolicy extends FactoryScopedPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('master.view') || $user->can('board.view');
    }

    public function view(User $user, Workstation $workstation): bool
    {
        return ($user->can('master.view') || $user->can('board.view')) && $this->canAccessLineModel($user, $workstation);
    }

    public function create(User $user): bool
    {
        return $user->can('master.manage');
    }

    public function update(User $user, Workstation $workstation): bool
    {
        return $user->can('master.manage') && $this->canAccessLineModel($user, $workstation);
    }

    public function delete(User $user, Workstation $workstation): bool
    {
        return $user->can('master.manage') && $this->sameFactory($user, $workstation);
    }
}
