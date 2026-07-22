<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

class CategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // any authenticated tenant member can browse categories
    }

    public function create(User $user): bool
    {
        return $user->hasRole('company_owner', 'inventory_manager');
    }

    public function update(User $user, Category $category): bool
    {
        return $category->company_id === $user->company_id
            && $user->hasRole('company_owner', 'inventory_manager');
    }

    public function delete(User $user, Category $category): bool
    {
        return $this->update($user, $category);
    }
}
