<?php

namespace App\Notifications;

use App\Enums\QuoteRequestStatus;
use App\Filament\Resources\QuoteRequests\QuoteRequestResource;
use App\Models\QuoteRequest;
use App\Notifications\Channels\TelegramChannel;
use App\Support\Telegram;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

/**
 * Tells the staff in Telegram about a new quote request from the website, with buttons that change its status.
 */
class QuoteRequestReceived extends Notification implements ShouldQueue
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

    public function __construct(public QuoteRequest $quoteRequest)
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
     * The message about the request. The bot also redraws it after the status is changed with a button.
     *
     * @return array{text: string, reply_markup: array{inline_keyboard: list<list<array{text: string, callback_data: string}>>}}
     */
    public function toTelegram(object $notifiable): array
    {
        $quoteRequest = $this->quoteRequest;

        $text = collect([
            '📦 <b>Заявка '.$quoteRequest->number().'</b>'."\n".e($quoteRequest->source->getLabel()),
            Telegram::fields([
                'Откуда' => $quoteRequest->origin(),
                'Куда' => $quoteRequest->destination(),
                'Услуга' => $quoteRequest->solution?->translate('title'),
                'Тип груза' => $quoteRequest->cargo_type?->getLabel(),
                'Груз' => $quoteRequest->cargo_name,
                'Вес' => $quoteRequest->weight !== null ? Number::format((float) $quoteRequest->weight, locale: 'ru').' кг' : null,
                'Мест' => $quoteRequest->places,
                'Комментарий' => $quoteRequest->comment,
            ]),
            Telegram::fields([
                'Имя' => $quoteRequest->name,
                'Компания' => $quoteRequest->company,
                'Телефон' => $quoteRequest->phone,
                'Email' => $quoteRequest->email,
                'Язык сайта' => Str::upper((string) $quoteRequest->locale),
            ]),
            '<b>Статус:</b> '.$quoteRequest->status->getLabel()."\n"
                .'<a href="'.e(QuoteRequestResource::getUrl('view', ['record' => $quoteRequest])).'">Открыть в админ-панели</a>',
        ])->filter()->implode("\n\n");

        return [
            'text' => $text,
            'reply_markup' => Telegram::statusButtons('quote', $quoteRequest->id, $quoteRequest->status, QuoteRequestStatus::cases()),
        ];
    }
}
