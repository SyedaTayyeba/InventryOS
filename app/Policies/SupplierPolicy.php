<?php

namespace App\Policies;

use App\Models\Supplier;
use App\Models\User;

class SupplierPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Supplier $supplier): bool
    {
        return $supplier->company_id === $user->company_id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole('company_owner', 'inventory_manager');
    }

    public function update(User $user, Supplier $supplier): bool
    {
        return $supplier->company_id === $user->company_id
            && $user->hasRole('company_owner', 'inventory_manager');
    }

    public function delete(User $user, Supplier $supplier): bool
    {
        return $this->update($user, $supplier);
    }
}
