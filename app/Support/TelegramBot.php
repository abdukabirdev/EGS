<?php

namespace App\Support;

use App\Enums\ContactMessageStatus;
use App\Enums\QuoteRequestStatus;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Resources\QuoteRequests\QuoteRequestResource;
use App\Models\ContactMessage;
use App\Models\QuoteRequest;
use App\Models\User;
use App\Notifications\ContactMessageReceived;
use App\Notifications\QuoteRequestReceived;

/**
 * Answers the updates Telegram posts to the webhook: the commands staff send the bot in a private chat
 * and the status buttons under the messages about new quote requests and contact messages.
 *
 * Only staff members who connected their chat in the admin panel ("Connect Telegram" opens the bot with
 * "/start <one-time code>") can use it; everyone else is told how to connect.
 */
class TelegramBot
{
    /**
     * How many new quote requests and messages /new lists.
     */
    public const int LIST_LIMIT = 10;

    public const string HELP = "Сюда приходят новые заявки и сообщения с сайта, а кнопки под ними меняют статус.\n\n"
        ."/new — новые заявки и сообщения\n"
        .'/stop — отключить уведомления';

    public const string NOT_CONNECTED = "Этот бот присылает сотрудникам EGS Group заявки и сообщения с сайта.\n\n"
        .'Чтобы подключиться, откройте админ-панель → «Telegram-бот» и нажмите «Подключить Telegram».';

    public const string LINK_EXPIRED = 'Ссылка устарела или уже использована. Откройте админ-панель → «Telegram-бот» '
        .'и нажмите «Подключить Telegram» ещё раз.';

    public const string DISCONNECTED = 'Уведомления отключены. Подключить их снова можно в админ-панели → «Telegram-бот».';

    /**
     * @param  array<string, mixed>  $update
     */
    public function handle(array $update): void
    {
        if (is_array($update['callback_query'] ?? null)) {
            $this->changeStatus($update['callback_query']);

            return;
        }

        $message = $update['message'] ?? null;

        // Groups and channels the bot may have been added to are ignored.
        if (! is_array($message) || data_get($message, 'chat.type') !== 'private') {
            return;
        }

        $chatId = (int) data_get($message, 'chat.id');
        [$command, $argument] = $this->parseCommand((string) data_get($message, 'text', ''));

        if ($command === '/start' && $argument !== '') {
            $this->connect($chatId, $argument, data_get($message, 'from.username'));

            return;
        }

        $user = $this->staffMember($chatId);

        if ($user === null) {
            Telegram::sendMessage($chatId, self::NOT_CONNECTED);

            return;
        }

        match ($command) {
            '/new' => Telegram::sendMessage($chatId, $this->newSubmissions()),
            '/stop' => $this->disconnect($user, $chatId),
            default => Telegram::sendMessage($chatId, self::HELP),
        };
    }

    /**
     * Split "/start abc" or "/new@egs_bot" into the command and its argument.
     *
     * @return array{string, string}
     */
    protected function parseCommand(string $text): array
    {
        if (! preg_match('/^(\/\w+)(?:@\w+)?(?:\s+(.*))?$/su', trim($text), $matches)) {
            return ['', ''];
        }

        return [mb_strtolower($matches[1]), trim($matches[2] ?? '')];
    }

    protected function staffMember(int $chatId): ?User
    {
        return User::query()->where('telegram_chat_id', $chatId)->first();
    }

    protected function connect(int $chatId, string $code, mixed $username): void
    {
        $user = Telegram::userForConnectCode($code);

        if ($user === null) {
            Telegram::sendMessage($chatId, self::LINK_EXPIRED);

            return;
        }

        $user->connectTelegram($chatId, is_string($username) ? $username : null);

        Telegram::sendMessage($chatId, 'Готово, '.e($user->name)."! Telegram подключён.\n\n".self::HELP);
    }

    protected function disconnect(User $user, int $chatId): void
    {
        $user->disconnectTelegram();

        Telegram::sendMessage($chatId, self::DISCONNECTED);
    }

    /**
     * The answer to /new: the latest quote requests and contact messages nobody has taken yet.
     */
    protected function newSubmissions(): string
    {
        $quoteRequests = QuoteRequest::query()->where('status', QuoteRequestStatus::New);
        $contactMessages = ContactMessage::query()->where('status', ContactMessageStatus::New);

        $quoteRequestsCount = $quoteRequests->count();
        $contactMessagesCount = $contactMessages->count();

        if ($quoteRequestsCount === 0 && $contactMessagesCount === 0) {
            return 'Новых заявок и сообщений нет.';
        }

        $quoteRequestLines = $quoteRequests->latest('id')->limit(self::LIST_LIMIT)->get()
            ->map(fn (QuoteRequest $quoteRequest): string => '• <a href="'.e(QuoteRequestResource::getUrl('view', ['record' => $quoteRequest])).'">'
                .$quoteRequest->number().'</a> — '
                .e(collect([$quoteRequest->name, $quoteRequest->phone, $quoteRequest->created_at?->format('d.m H:i')])->filter()->implode(', ')));

        $contactMessageLines = $contactMessages->latest('id')->limit(self::LIST_LIMIT)->get()
            ->map(fn (ContactMessage $contactMessage): string => '• <a href="'.e(ContactMessageResource::getUrl('view', ['record' => $contactMessage])).'">'
                .e($contactMessage->name).'</a> — '
                .e(collect([$contactMessage->topic->getLabel(), $contactMessage->phone, $contactMessage->created_at?->format('d.m H:i')])->filter()->implode(', ')));

        return collect([
            $quoteRequestsCount > 0 ? $this->section("Новые заявки: {$quoteRequestsCount}", $quoteRequestLines->all(), $quoteRequestsCount) : null,
            $contactMessagesCount > 0 ? $this->section("Новые сообщения: {$contactMessagesCount}", $contactMessageLines->all(), $contactMessagesCount) : null,
        ])->filter()->implode("\n\n");
    }

    /**
     * A titled list; when it shows only part of the records, the last line says how many more there are.
     *
     * @param  array<int, string>  $lines
     */
    protected function section(string $title, array $lines, int $total): string
    {
        if ($total > count($lines)) {
            $lines[] = '…и ещё '.($total - count($lines));
        }

        return "<b>{$title}</b>\n".implode("\n", $lines);
    }

    /**
     * A status button under a message was pressed: change the status of the record and redraw the message.
     *
     * @param  array<string, mixed>  $callbackQuery
     */
    protected function changeStatus(array $callbackQuery): void
    {
        $user = $this->staffMember((int) data_get($callbackQuery, 'from.id'));

        if ($user === null) {
            $this->answerButton($callbackQuery, 'Нет доступа. Подключите Telegram в админ-панели.', alert: true);

            return;
        }

        [$type, $id, $value] = array_pad(explode(':', (string) data_get($callbackQuery, 'data', ''), 3), 3, '');

        [$record, $status] = match ($type) {
            'quote' => [QuoteRequest::query()->find((int) $id), QuoteRequestStatus::tryFrom($value)],
            'contact' => [ContactMessage::query()->find((int) $id), ContactMessageStatus::tryFrom($value)],
            default => [null, null],
        };

        if ($record === null || $status === null) {
            $this->answerButton($callbackQuery, 'Запись не найдена: возможно, её удалили.', alert: true);

            return;
        }

        $record->update(['status' => $status]);

        $this->answerButton($callbackQuery, 'Статус: '.$status->getLabel());

        if (! $record->wasChanged('status') || ! is_array($callbackQuery['message'] ?? null)) {
            return;
        }

        $message = ($record instanceof QuoteRequest ? new QuoteRequestReceived($record) : new ContactMessageReceived($record))->toTelegram($user);

        Telegram::call('editMessageText', [
            'chat_id' => data_get($callbackQuery, 'message.chat.id'),
            'message_id' => data_get($callbackQuery, 'message.message_id'),
            'text' => $message['text'],
            'parse_mode' => 'HTML',
            'link_preview_options' => ['is_disabled' => true],
            'reply_markup' => $message['reply_markup'],
        ]);
    }

    /**
     * Stop the loading indicator of a pressed button, with a short note on top of the chat (or in a popup).
     *
     * @param  array<string, mixed>  $callbackQuery
     */
    protected function answerButton(array $callbackQuery, string $text, bool $alert = false): void
    {
        Telegram::call('answerCallbackQuery', [
            'callback_query_id' => data_get($callbackQuery, 'id'),
            'text' => $text,
            'show_alert' => $alert,
        ]);
    }
}
