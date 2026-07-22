<?php

namespace App\Policies;

use App\Models\User;

/**
 * Reports aren't tied to a single Eloquent model, so this isn't auto-registered
 * in AuthServiceProvider — it's invoked explicitly in ReportController via
 * $this->authorizeForUser(...), same pattern as StockMovementPolicy.
 */
class ReportPolicy
{
    public function view(User $user): bool
    {
        return $user->hasRole('company_owner', 'inventory_manager');
    }
}
