<?php

namespace App\Notifications;

use App\Enums\ContactMessageStatus;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Models\ContactMessage;
use App\Notifications\Channels\TelegramChannel;
use App\Support\Telegram;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Tells the staff in Telegram about a new message from the "Write to us" form, with buttons that change its status.
 */
class ContactMessageReceived extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Telegram may be briefly unreachable or ask to slow down, so the message is retried a few times.
     */
    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [10, 60];

    public function __construct(public ContactMessage $contactMessage)
    {
        // The staff read the admin panel and the bot in Russian, whatever the language of the website.
        $this->locale('ru');
        $this->afterCommit();
    }

    /**
     * @return list<class-string>
     */
    public function via(object $notifiable): array
    {
        return [TelegramChannel::class];
    }

    /**
     * The message about the contact message. The bot also redraws it after the status is changed with a button.
     *
     * @return array{text: string, reply_markup: array{inline_keyboard: list<list<array{text: string, callback_data: string}>>}}
     */
    public function toTelegram(object $notifiable): array
    {
        $contactMessage = $this->contactMessage;

        $text = collect([
            '✉️ <b>Сообщение с сайта</b>'."\n".'Тема: '.e($contactMessage->topic->getLabel()),
            Telegram::fields([
                'Имя' => $contactMessage->name,
                'Телефон' => $contactMessage->phone,
                'Email' => $contactMessage->email,
                'Язык сайта' => Str::upper((string) $contactMessage->locale),
            ]),
            '<blockquote>'.e($contactMessage->message).'</blockquote>',
            '<b>Статус:</b> '.$contactMessage->status->getLabel()."\n"
                .'<a href="'.e(ContactMessageResource::getUrl('view', ['record' => $contactMessage])).'">Открыть в админ-панели</a>',
        ])->implode("\n\n");

        return [
            'text' => $text,
            'reply_markup' => Telegram::statusButtons('contact', $contactMessage->id, $contactMessage->status, ContactMessageStatus::cases()),
        ];
    }
}
