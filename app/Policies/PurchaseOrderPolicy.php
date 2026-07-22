<?php

namespace App\Policies;

use App\Models\PurchaseOrder;
use App\Models\User;

class PurchaseOrderPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, PurchaseOrder $po): bool
    {
        return $po->company_id === $user->company_id && $user->canAccessWarehouse($po->warehouse_id);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('company_owner', 'inventory_manager');
    }

    /** Draft -> pending: any manager-level user who can create can also submit. */
    public function submit(User $user, PurchaseOrder $po): bool
    {
        return $this->view($user, $po) && $user->hasRole('company_owner', 'inventory_manager');
    }

    /** Pending -> approved requires the higher trust level (owner or manager, not the submitter's own staff). */
    public function approve(User $user, PurchaseOrder $po): bool
    {
        return $this->view($user, $po) && $user->hasRole('company_owner', 'inventory_manager');
    }

    /** Receiving stock is a warehouse-floor action, so staff can do it too. */
    public function receive(User $user, PurchaseOrder $po): bool
    {
        return $this->view($user, $po)
            && $user->hasRole('company_owner', 'inventory_manager', 'warehouse_staff');
    }

    public function cancel(User $user, PurchaseOrder $po): bool
    {
        return $this->view($user, $po) && $user->hasRole('company_owner', 'inventory_manager');
    }
}
