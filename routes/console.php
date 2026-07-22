<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// No scheduled tasks yet. Candidates once notifications/subscriptions grow:
// - a daily low-stock digest (in addition to the real-time LowStockDetected event)
// - subscription trial-expiry reminders
