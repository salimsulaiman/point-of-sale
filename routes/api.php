<?php

use App\Http\Controllers\XenditWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Xendit Webhook Callback (External integration endpoint called by Xendit servers)
Route::post('/webhooks/xendit', [XenditWebhookController::class, 'handleCallback']);
