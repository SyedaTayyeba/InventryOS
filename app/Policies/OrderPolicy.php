<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Order $order): bool
    {
        return $order->company_id === $user->company_id && $user->canAccessWarehouse($order->warehouse_id);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('company_owner', 'inventory_manager', 'sales_staff');
    }

    /** Deducting real stock is a step above just quoting, so keep it to inventory-trusted roles + sales. */
    public function process(User $user, Order $order): bool
    {
        return $this->view($user, $order) && $user->hasRole('company_owner', 'inventory_manager', 'sales_staff');
    }

    public function complete(User $user, Order $order): bool
    {
        return $this->view($user, $order) && $user->hasRole('company_owner', 'inventory_manager', 'warehouse_staff');
    }

    public function cancel(User $user, Order $order): bool
    {
        return $this->view($user, $order) && $user->hasRole('company_owner', 'inventory_manager', 'sales_staff');
    }
}
