<?php

namespace App\Policies;

use App\Models\EndlineInspection;
use App\Models\User;

class EndlineInspectionPolicy extends FactoryScopedPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('endline.view');
    }

    public function view(User $user, EndlineInspection $inspection): bool
    {
        return $user->can('endline.view') && $this->canAccessLineModel($user, $inspection);
    }

    public function create(User $user): bool
    {
        return $user->can('endline.create');
    }

    public function update(User $user, EndlineInspection $inspection): bool
    {
        return false;
    }

    public function delete(User $user, EndlineInspection $inspection): bool
    {
        return false;
    }
}
