<?php

namespace App\Policies;

use App\Models\TlsRule;
use App\Models\User;

class TlsRulePolicy extends FactoryScopedPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('rules.view');
    }

    public function view(User $user, TlsRule $rule): bool
    {
        return $user->can('rules.view') && $this->sameFactory($user, $rule);
    }

    public function create(User $user): bool
    {
        return $user->can('rules.manage');
    }

    public function update(User $user, TlsRule $rule): bool
    {
        return $user->can('rules.manage') && $this->sameFactory($user, $rule);
    }

    public function delete(User $user, TlsRule $rule): bool
    {
        return $user->can('rules.manage') && $this->sameFactory($user, $rule);
    }
}
