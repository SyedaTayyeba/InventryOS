<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Warehouse;

class StockMovementPolicy
{
    /** Can this user create movements at this specific warehouse? */
    public function createAt(User $user, Warehouse $warehouse): bool
    {
        if ($warehouse->company_id !== $user->company_id) {
            return false; // belt-and-braces on top of the global tenant scope
        }

        if (!$user->hasRole('company_owner', 'inventory_manager', 'warehouse_staff')) {
            return false;
        }

        return $user->canAccessWarehouse($warehouse->id);
    }

    /** Adjustments (as opposed to receiving/selling) require manager approval level. */
    public function adjust(User $user, Warehouse $warehouse): bool
    {
        return $this->createAt($user, $warehouse)
            && $user->hasRole('company_owner', 'inventory_manager');
    }

    public function viewHistory(User $user, Warehouse $warehouse): bool
    {
        return $warehouse->company_id === $user->company_id
            && $user->canAccessWarehouse($warehouse->id);
    }
}
