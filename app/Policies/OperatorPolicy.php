<?php

namespace App\Policies;

use App\Models\Operator;
use App\Models\User;

class OperatorPolicy extends FactoryScopedPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('master.view');
    }

    public function view(User $user, Operator $operator): bool
    {
        return $user->can('master.view') && $this->sameFactory($user, $operator);
    }

    public function create(User $user): bool
    {
        return $user->can('master.manage');
    }

    public function update(User $user, Operator $operator): bool
    {
        return $user->can('master.manage') && $this->sameFactory($user, $operator);
    }

    public function delete(User $user, Operator $operator): bool
    {
        return $user->can('master.manage') && $this->sameFactory($user, $operator);
    }
}
