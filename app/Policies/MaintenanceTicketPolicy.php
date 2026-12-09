<?php

namespace App\Policies;

use App\Models\MaintenanceTicket;
use App\Models\User;

class MaintenanceTicketPolicy extends FactoryScopedPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('maintenance.view');
    }

    public function view(User $user, MaintenanceTicket $ticket): bool
    {
        return $user->can('maintenance.view') && $this->canAccessLineModel($user, $ticket);
    }

    public function create(User $user): bool
    {
        return $user->can('maintenance.create');
    }

    public function update(User $user, MaintenanceTicket $ticket): bool
    {
        return $user->can('maintenance.manage') && $this->sameFactory($user, $ticket);
    }
}
