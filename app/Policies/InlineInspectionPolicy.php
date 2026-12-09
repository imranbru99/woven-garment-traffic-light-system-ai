<?php

namespace App\Policies;

use App\Models\InlineInspection;
use App\Models\User;

class InlineInspectionPolicy extends FactoryScopedPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('inline.view');
    }

    public function view(User $user, InlineInspection $inspection): bool
    {
        return $user->can('inline.view') && $this->canAccessLineModel($user, $inspection);
    }

    public function create(User $user): bool
    {
        return $user->can('inline.create');
    }

    /**
     * Inline inspections are immutable; manual edits are always forbidden.
     */
    public function update(User $user, InlineInspection $inspection): bool
    {
        return false;
    }

    public function delete(User $user, InlineInspection $inspection): bool
    {
        return false;
    }
}
