<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('company_owner', 'inventory_manager');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('company_owner');
    }

    public function update(User $user, User $target): bool
    {
        return $target->company_id === $user->company_id && $user->hasRole('company_owner');
    }

    public function delete(User $user, User $target): bool
    {
        // Can't remove yourself — a company must always retain at least its
        // acting owner able to log in and manage the account.
        return $this->update($user, $target) && $target->id !== $user->id;
    }
}
