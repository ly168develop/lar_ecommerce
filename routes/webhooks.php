<?php

use App\Http\Controllers\Webhook\PaymentWebhookController;
use Illuminate\Support\Facades\Route;

// Loaded without the web middleware group (no session, no CSRF): signature verification is the auth.
// VNPay delivers its IPN as a GET request; the other gateways POST.
Route::match(['get', 'post'], 'webhooks/payments/{driver}', PaymentWebhookController::class)->name('webhooks.payments');
