<?php

use App\Enums\ContactMessageStatus;
use App\Enums\QuoteRequestStatus;
use App\Models\ContactMessage;
use App\Models\QuoteRequest;
use App\Models\User;
use App\Support\Telegram;
use App\Support\TelegramBot;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

use function Pest\Laravel\postJson;

/**
 * Post an update to the bot the way Telegram does, with the webhook secret.
 *
 * @param  array<string, mixed>  $update
 */
function postTelegramUpdate(array $update): TestResponse
{
    return postJson(route('telegram.webhook'), $update, ['X-Telegram-Bot-Api-Secret-Token' => Telegram::webhookSecret()]);
}

/**
 * An update with a text message a person sent the bot in a private chat.
 *
 * @return array<string, mixed>
 */
function telegramTextMessage(int $chatId, string $text, string $chatType = 'private'): array
{
    return [
        'update_id' => 1,
        'message' => [
            'message_id' => 10,
            'from' => ['id' => $chatId, 'username' => 'aziz_k'],
            'chat' => ['id' => $chatId, 'type' => $chatType],
            'text' => $text,
        ],
    ];
}

/**
 * An update with a press of a button under a message of the bot.
 *
 * @return array<string, mixed>
 */
function telegramButtonPress(int $chatId, string $data): array
{
    return [
        'update_id' => 2,
        'callback_query' => [
            'id' => 'callback-1',
            'from' => ['id' => $chatId],
            'message' => ['message_id' => 55, 'chat' => ['id' => $chatId, 'type' => 'private']],
            'data' => $data,
        ],
    ];
}

function fakeTelegramApi(): void
{
    Http::preventStrayRequests();
    Http::fake([
        'api.telegram.org/*/getMe' => Http::response(['ok' => true, 'result' => ['username' => 'egs_test_bot']]),
        'api.telegram.org/*/sendMessage' => Http::response(['ok' => true, 'result' => []]),
        'api.telegram.org/*/answerCallbackQuery' => Http::response(['ok' => true, 'result' => true]),
        'api.telegram.org/*/editMessageText' => Http::response(['ok' => true, 'result' => []]),
    ]);
}

test('rejects an update without the right secret with 403', function (array $headers) {
    enableTelegramBot();
    fakeTelegramApi();

    postJson(route('telegram.webhook'), telegramTextMessage(42, '/new'), $headers)->assertForbidden();

    Http::assertNothingSent();
})->with([
    'no secret' => [[]],
    'wrong secret' => [['X-Telegram-Bot-Api-Secret-Token' => 'guess']],
]);

test('rejects updates with 403 while the bot is not configured', function () {
    postTelegramUpdate(telegramTextMessage(42, '/new'))->assertForbidden();
});

test('connects the chat to the staff member who opened the link from the admin panel', function () {
    enableTelegramBot();
    fakeTelegramApi();
    $user = User::factory()->create(['name' => 'Aziz Karimov']);
    Str::createRandomStringsUsing(fn (): string => 'connect-code');
    Telegram::connectUrl($user);

    postTelegramUpdate(telegramTextMessage(42, '/start connect-code'))->assertNoContent();

    expect($user->fresh())
        ->telegram_chat_id->toBe(42)
        ->telegram_username->toBe('aziz_k')
        ->and(telegramRequests('sendMessage')[0]['text'])->toStartWith('Готово, Aziz Karimov! Telegram подключён.');
});

test('refuses a connect code that is unknown or already used', function () {
    enableTelegramBot();
    fakeTelegramApi();
    $user = User::factory()->create();
    Str::createRandomStringsUsing(fn (): string => 'connect-code');
    Telegram::connectUrl($user);
    postTelegramUpdate(telegramTextMessage(42, '/start connect-code'));

    postTelegramUpdate(telegramTextMessage(77, '/start connect-code'));

    expect($user->fresh())->telegram_chat_id->toBe(42)
        ->and(telegramRequests('sendMessage')[1]['text'])->toBe(TelegramBot::LINK_EXPIRED)
        ->and(User::query()->where('telegram_chat_id', 77)->exists())->toBeFalse();
});

test('moves a chat to the staff member who connected it last', function () {
    enableTelegramBot();
    fakeTelegramApi();
    $previousUser = User::factory()->create(['telegram_chat_id' => 42]);
    $user = User::factory()->create();
    Str::createRandomStringsUsing(fn (): string => 'connect-code');
    Telegram::connectUrl($user);

    postTelegramUpdate(telegramTextMessage(42, '/start connect-code'));

    expect($user->fresh())->telegram_chat_id->toBe(42)
        ->and($previousUser->fresh())->telegram_chat_id->toBeNull();
});

test('tells a person who is not connected how to connect, without any data', function () {
    enableTelegramBot();
    fakeTelegramApi();
    QuoteRequest::factory()->create();

    postTelegramUpdate(telegramTextMessage(42, '/new'))->assertNoContent();

    expect(telegramRequests('sendMessage'))->toHaveCount(1)
        ->and(telegramRequests('sendMessage')[0]['text'])->toBe(TelegramBot::NOT_CONNECTED);
});

test('lists the new quote requests and messages on /new', function () {
    enableTelegramBot();
    fakeTelegramApi();
    User::factory()->create(['telegram_chat_id' => 42]);
    $newRequests = QuoteRequest::factory()->count(2)->create();
    $takenRequest = QuoteRequest::factory()->create(['status' => QuoteRequestStatus::InProgress]);
    ContactMessage::factory()->create(['name' => 'Dilnoza Rahimova']);
    ContactMessage::factory()->create(['status' => ContactMessageStatus::Answered]);

    postTelegramUpdate(telegramTextMessage(42, '/new@egs_test_bot'));

    expect(telegramRequests('sendMessage')[0]['text'])
        ->toContain('<b>Новые заявки: 2</b>', $newRequests[0]->number(), $newRequests[1]->number(), '<b>Новые сообщения: 1</b>', 'Dilnoza Rahimova')
        ->not->toContain($takenRequest->number());
});

test('lists only the latest new requests and counts the rest', function () {
    enableTelegramBot();
    fakeTelegramApi();
    User::factory()->create(['telegram_chat_id' => 42]);
    $requests = QuoteRequest::factory()->count(TelegramBot::LIST_LIMIT + 2)->create();

    postTelegramUpdate(telegramTextMessage(42, '/new'));

    expect(telegramRequests('sendMessage')[0]['text'])
        ->toContain($requests->last()->number(), '…и ещё 2')
        ->not->toContain($requests->first()->number());
});

test('says so when nothing is new', function () {
    enableTelegramBot();
    fakeTelegramApi();
    User::factory()->create(['telegram_chat_id' => 42]);

    postTelegramUpdate(telegramTextMessage(42, '/new'));

    expect(telegramRequests('sendMessage')[0]['text'])->toBe('Новых заявок и сообщений нет.');
});

test('disconnects the chat on /stop', function () {
    enableTelegramBot();
    fakeTelegramApi();
    $user = User::factory()->create(['telegram_chat_id' => 42, 'telegram_username' => 'aziz_k']);

    postTelegramUpdate(telegramTextMessage(42, '/stop'));

    expect($user->fresh())->telegram_chat_id->toBeNull()->telegram_username->toBeNull()
        ->and(telegramRequests('sendMessage')[0]['text'])->toBe(TelegramBot::DISCONNECTED);
});

test('answers any other text of a staff member with the help', function () {
    enableTelegramBot();
    fakeTelegramApi();
    User::factory()->create(['telegram_chat_id' => 42]);

    postTelegramUpdate(telegramTextMessage(42, 'Hello'));

    expect(telegramRequests('sendMessage')[0]['text'])->toBe(TelegramBot::HELP);
});

test('ignores messages in groups', function () {
    enableTelegramBot();
    fakeTelegramApi();
    User::factory()->create(['telegram_chat_id' => -100500]);

    postTelegramUpdate(telegramTextMessage(-100500, '/new', chatType: 'group'))->assertNoContent();

    Http::assertNothingSent();
});

test('changes the status of a quote request with a button and redraws the message', function () {
    enableTelegramBot();
    fakeTelegramApi();
    User::factory()->create(['telegram_chat_id' => 42]);
    $quoteRequest = QuoteRequest::factory()->create();

    postTelegramUpdate(telegramButtonPress(42, "quote:{$quoteRequest->id}:in_progress"))->assertNoContent();

    expect($quoteRequest->fresh())->status->toBe(QuoteRequestStatus::InProgress)
        ->and(telegramRequests('answerCallbackQuery')[0]['text'])->toBe('Статус: В работе');

    [$edit] = telegramRequests('editMessageText');

    expect($edit['chat_id'])->toBe(42)
        ->and($edit['message_id'])->toBe(55)
        ->and($edit['text'])->toContain('<b>Статус:</b> В работе')
        ->and(array_column($edit['reply_markup']['inline_keyboard'][0], 'callback_data'))->toBe([
            "quote:{$quoteRequest->id}:new",
            "quote:{$quoteRequest->id}:completed",
            "quote:{$quoteRequest->id}:rejected",
        ]);
});

test('changes the status of a contact message with a button', function () {
    enableTelegramBot();
    fakeTelegramApi();
    User::factory()->create(['telegram_chat_id' => 42]);
    $contactMessage = ContactMessage::factory()->create();

    postTelegramUpdate(telegramButtonPress(42, "contact:{$contactMessage->id}:answered"));

    expect($contactMessage->fresh())->status->toBe(ContactMessageStatus::Answered)
        ->and(telegramRequests('editMessageText')[0]['text'])->toContain('<b>Статус:</b> Отвечено');
});

test('does not redraw the message when the status is already the pressed one', function () {
    enableTelegramBot();
    fakeTelegramApi();
    User::factory()->create(['telegram_chat_id' => 42]);
    $quoteRequest = QuoteRequest::factory()->create(['status' => QuoteRequestStatus::Completed]);

    postTelegramUpdate(telegramButtonPress(42, "quote:{$quoteRequest->id}:completed"));

    expect(telegramRequests('answerCallbackQuery'))->toHaveCount(1)
        ->and(telegramRequests('editMessageText'))->toBeEmpty();
});

test('refuses a button press from a person who is not connected', function () {
    enableTelegramBot();
    fakeTelegramApi();
    $quoteRequest = QuoteRequest::factory()->create();

    postTelegramUpdate(telegramButtonPress(42, "quote:{$quoteRequest->id}:rejected"));

    expect($quoteRequest->fresh())->status->toBe(QuoteRequestStatus::New)
        ->and(telegramRequests('answerCallbackQuery')[0]['show_alert'])->toBeTrue();
});

test('tells the staff member when the record or the status of a button is unknown', function (string $data) {
    enableTelegramBot();
    fakeTelegramApi();
    User::factory()->create(['telegram_chat_id' => 42]);

    postTelegramUpdate(telegramButtonPress(42, $data));

    expect(telegramRequests('answerCallbackQuery')[0]['text'])->toBe('Запись не найдена: возможно, её удалили.')
        ->and(telegramRequests('editMessageText'))->toBeEmpty();
})->with([
    'deleted request' => 'quote:999:completed',
    'unknown status' => fn (): string => 'contact:'.ContactMessage::factory()->create()->id.':deleted',
    'unknown type' => 'order:1:new',
]);

test('reports a failure but still answers Telegram with success, so the update is not resent', function () {
    enableTelegramBot();
    Exceptions::fake();
    Http::preventStrayRequests();
    Http::fake(['api.telegram.org/*/sendMessage' => Http::response(['ok' => false], 500)]);

    postTelegramUpdate(telegramTextMessage(42, '/new'))->assertNoContent();

    Exceptions::assertReported(RequestException::class);
});
