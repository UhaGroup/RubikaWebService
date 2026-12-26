<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use RubikaWS\Http\Controllers\WebhookController;

Route::middleware(config('rubika-ws.webhook.middleware', ['api']))
    ->post(config('rubika-ws.webhook.path', 'api/rubika/webhook'), WebhookController::class)
    ->name('rubika-ws.webhook');
