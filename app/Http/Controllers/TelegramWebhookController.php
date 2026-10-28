<?php

namespace App\Http\Controllers;

use App\Support\Telegram;
use App\Support\TelegramBot;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Receives the updates of the Telegram bot (messages and button presses) that Telegram posts to the webhook.
 * The webhook is set with `php artisan telegram:webhook`, together with the secret every request must carry.
 */
class TelegramWebhookController extends Controller
{
    public function __invoke(Request $request, TelegramBot $bot): Response
    {
        abort_unless(
            Telegram::enabled() && hash_equals(Telegram::webhookSecret(), (string) $request->header('X-Telegram-Bot-Api-Secret-Token')),
            403,
        );

        // Telegram resends an update until it gets a success response, so a failure is only reported.
        rescue(fn () => $bot->handle($request->all()));

        return response()->noContent();
    }
}
