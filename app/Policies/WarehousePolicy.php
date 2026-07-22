<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Warehouse;

class WarehousePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Warehouse $warehouse): bool
    {
        return $warehouse->company_id === $user->company_id && $user->canAccessWarehouse($warehouse->id);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('company_owner');
    }

    public function update(User $user, Warehouse $warehouse): bool
    {
        return $warehouse->company_id === $user->company_id && $user->hasRole('company_owner');
    }

    public function delete(User $user, Warehouse $warehouse): bool
    {
        return $this->update($user, $warehouse);
    }

    public function assignStaff(User $user, Warehouse $warehouse): bool
    {
        return $this->update($user, $warehouse);
    }
}
