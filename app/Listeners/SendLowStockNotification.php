<?php

namespace App\Listeners;

use App\Events\LowStockDetected;
use App\Models\User;
use App\Notifications\LowStockAlert;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendLowStockNotification implements ShouldQueue
{
    public function handle(LowStockDetected $event): void
    {
        // Notify anyone who can act on stock for this company: owners + inventory managers.
        $recipients = User::withoutTenantScope()
            ->where('company_id', $event->product->company_id)
            ->whereIn('role', ['company_owner', 'inventory_manager'])
            ->where('is_active', true)
            ->get();

        foreach ($recipients as $recipient) {
            $recipient->notify(new LowStockAlert($event->product, $event->warehouse, $event->currentQuantity));
        }
    }
}
