<?php

use App\Http\Controllers\TelegramWebhookController;
use App\Http\Middleware\SetAdminLocale;
use Illuminate\Support\Facades\Route;

// The bot answers the staff in Russian, like the admin panel.
Route::post('/telegram/webhook', TelegramWebhookController::class)
    ->middleware(SetAdminLocale::class)
    ->name('telegram.webhook');
