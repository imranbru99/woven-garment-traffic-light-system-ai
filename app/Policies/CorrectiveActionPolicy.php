<?php

namespace App\Policies;

use App\Models\CorrectiveAction;
use App\Models\User;

class CorrectiveActionPolicy extends FactoryScopedPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('alerts.view') || $user->can('capa.create') || $user->can('capa.manage');
    }

    public function view(User $user, CorrectiveAction $action): bool
    {
        return $this->viewAny($user) && $this->sameFactory($user, $action);
    }

    public function create(User $user): bool
    {
        return $user->can('capa.create') || $user->can('capa.manage');
    }

    public function update(User $user, CorrectiveAction $action): bool
    {
        return $user->can('capa.manage') && $this->sameFactory($user, $action);
    }
}
