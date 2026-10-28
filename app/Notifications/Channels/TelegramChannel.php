<?php

namespace App\Notifications\Channels;

use App\Models\User;
use App\Support\Telegram;
use Illuminate\Http\Client\RequestException;
use Illuminate\Notifications\Notification;

/**
 * Sends a notification as a message of the Telegram bot to the chat the staff member connected in the admin panel.
 * The notification describes the message with toTelegram(): its HTML text and the buttons under it.
 */
class TelegramChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        $chatId = $notifiable instanceof User ? $notifiable->routeNotificationFor('telegram', $notification) : null;

        if (! Telegram::enabled() || ! is_int($chatId) || ! method_exists($notification, 'toTelegram')) {
            return;
        }

        /** @var array{text: string, reply_markup: array<string, mixed>} $message */
        $message = $notification->toTelegram($notifiable);

        try {
            Telegram::sendMessage($chatId, $message['text'], ['reply_markup' => $message['reply_markup']]);
        } catch (RequestException $exception) {
            if (! $exception->response->forbidden()) {
                throw $exception;
            }

            // The person blocked the bot or deleted their Telegram account: stop sending there.
            $notifiable->disconnectTelegram();
        }
    }
}
