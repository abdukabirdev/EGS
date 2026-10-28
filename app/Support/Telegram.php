<?php

namespace App\Support;

use App\Enums\ContactMessageStatus;
use App\Enums\QuoteRequestStatus;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * The Bot API of the Telegram bot that sends new quote requests and messages to the staff.
 * It is off until the bot token (from @BotFather) is set in the environment.
 */
class Telegram
{
    public const string API_URL = 'https://api.telegram.org';

    /**
     * How long the "Connect Telegram" link of the admin panel stays valid.
     */
    public const int CONNECT_LINK_MINUTES = 30;

    public static function enabled(): bool
    {
        return filled(config('services.telegram.bot_token'));
    }

    /**
     * Call a Bot API method and get its result, e.g. call('sendMessage', ['chat_id' => 42, 'text' => 'Hello']).
     *
     * @param  array<string, mixed>  $parameters
     *
     * @throws ConnectionException
     * @throws RequestException
     */
    public static function call(string $method, array $parameters = []): mixed
    {
        $token = (string) config('services.telegram.bot_token');

        try {
            return Http::baseUrl(self::API_URL."/bot{$token}")
                ->connectTimeout(3)
                ->timeout(10)
                ->post($method, $parameters)
                ->throw()
                ->json('result');
        } catch (ConnectionException $exception) {
            // The token is part of the URL, which the error message repeats; keep it out of the logs.
            throw new ConnectionException(str_replace($token, '***', $exception->getMessage()), (int) $exception->getCode());
        }
    }

    /**
     * Send an HTML-formatted message to a chat.
     *
     * @param  array<string, mixed>  $parameters  more sendMessage parameters, e.g. reply_markup
     */
    public static function sendMessage(int|string $chatId, string $text, array $parameters = []): void
    {
        static::call('sendMessage', [
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'HTML',
            'link_preview_options' => ['is_disabled' => true],
            ...$parameters,
        ]);
    }

    /**
     * The secret Telegram sends with every webhook request, so that only Telegram can post updates to the bot.
     * It is derived from the application key: after changing APP_KEY, run `php artisan telegram:webhook` again.
     */
    public static function webhookSecret(): string
    {
        return hash_hmac('sha256', 'telegram-webhook', (string) config('app.key'));
    }

    /**
     * The bot's username, e.g. "egs_group_bot", asked from Telegram once per bot and remembered.
     */
    public static function botUsername(): string
    {
        return Cache::rememberForever(static::botUsernameCacheKey(), function (): string {
            /** @var array{username: string} $bot */
            $bot = static::call('getMe');

            return $bot['username'];
        });
    }

    public static function forgetBotUsername(): void
    {
        Cache::forget(static::botUsernameCacheKey());
    }

    /**
     * A link that opens the bot and connects the chat to the staff member once they press "Start".
     * The one-time code in it is valid for CONNECT_LINK_MINUTES.
     */
    public static function connectUrl(User $user): string
    {
        $code = Str::random(32);

        Cache::put("telegram:connect:{$code}", $user->id, now()->addMinutes(self::CONNECT_LINK_MINUTES));

        return 'https://t.me/'.static::botUsername().'?start='.$code;
    }

    /**
     * The staff member the code of a "Connect Telegram" link was made for. A code works only once.
     */
    public static function userForConnectCode(string $code): ?User
    {
        $userId = Cache::pull("telegram:connect:{$code}");

        return is_int($userId) ? User::query()->find($userId) : null;
    }

    /**
     * "Label: value" lines of a message, without the empty values. The labels are HTML, the values are escaped.
     *
     * @param  array<string, string|int|null>  $fields
     */
    public static function fields(array $fields): string
    {
        return collect($fields)
            ->filter(fn (string|int|null $value): bool => filled($value))
            ->map(fn (string|int|null $value, string $label): string => "<b>{$label}:</b> ".e((string) $value))
            ->implode("\n");
    }

    /**
     * Buttons under a message that switch a record to each of its other statuses. A button sends the bot
     * the callback data "<type>:<id>:<status>", e.g. "quote:15:completed".
     *
     * @param  list<QuoteRequestStatus>|list<ContactMessageStatus>  $statuses
     * @return array{inline_keyboard: list<list<array{text: string, callback_data: string}>>}
     */
    public static function statusButtons(string $type, int $id, QuoteRequestStatus|ContactMessageStatus $current, array $statuses): array
    {
        $buttons = [];

        foreach ($statuses as $status) {
            if ($status !== $current) {
                $buttons[] = ['text' => $status->getLabel(), 'callback_data' => "{$type}:{$id}:{$status->value}"];
            }
        }

        return ['inline_keyboard' => [$buttons]];
    }

    protected static function botUsernameCacheKey(): string
    {
        // A token starts with the bot's id ("123456:ABC..."), so another token gets its own entry.
        return 'telegram:bot-username:'.Str::before((string) config('services.telegram.bot_token'), ':');
    }
}
