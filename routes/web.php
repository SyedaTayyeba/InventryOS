<?php

use Illuminate\Support\Facades\Route;

// This is an API-only backend — the React frontend talks to routes/api.php
// exclusively. This file exists because Laravel's routing bootstrap expects
// it, not because there's a server-rendered web UI.
Route::get('/', function () {
    return response()->json(['name' => 'InventoryOS API', 'status' => 'ok']);
});
