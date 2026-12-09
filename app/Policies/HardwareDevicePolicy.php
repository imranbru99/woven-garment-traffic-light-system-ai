<?php

namespace App\Policies;

use App\Models\HardwareDevice;
use App\Models\User;

class HardwareDevicePolicy extends FactoryScopedPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('hardware.view');
    }

    public function view(User $user, HardwareDevice $device): bool
    {
        return $user->can('hardware.view') && $this->sameFactory($user, $device);
    }

    public function create(User $user): bool
    {
        return $user->can('hardware.manage');
    }

    public function update(User $user, HardwareDevice $device): bool
    {
        return $user->can('hardware.manage') && $this->sameFactory($user, $device);
    }

    public function delete(User $user, HardwareDevice $device): bool
    {
        return $user->can('hardware.manage') && $this->sameFactory($user, $device);
    }
}
