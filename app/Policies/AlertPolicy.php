<?php

namespace App\Policies;

use App\Models\Alert;
use App\Models\User;

class AlertPolicy extends FactoryScopedPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('alerts.view');
    }

    public function view(User $user, Alert $alert): bool
    {
        return $user->can('alerts.view') && $this->canAccessLineModel($user, $alert);
    }

    public function update(User $user, Alert $alert): bool
    {
        return ($user->can('alerts.acknowledge') || $user->can('alerts.resolve'))
            && $this->canAccessLineModel($user, $alert);
    }
}
