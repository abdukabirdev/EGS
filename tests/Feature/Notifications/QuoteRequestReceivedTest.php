<?php

use App\Enums\CargoType;
use App\Enums\QuoteRequestStatus;
use App\Models\QuoteRequest;
use App\Models\Solution;
use App\Models\User;
use App\Notifications\QuoteRequestReceived;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

test('sends the request with buttons for the other statuses to the chat of the staff member', function () {
    enableTelegramBot();
    Http::preventStrayRequests();
    Http::fake(['api.telegram.org/*/sendMessage' => Http::response(['ok' => true, 'result' => []])]);
    $user = User::factory()->connectedToTelegram()->create();
    $quoteRequest = QuoteRequest::factory()->create([
        'solution_id' => Solution::factory()->state(['title' => ['en' => 'Road freight', 'ru' => 'Автоперевозки']]),
        'origin_city' => 'Guangzhou',
        'origin_country' => 'China',
        'destination_city' => 'Tashkent',
        'destination_country' => 'Uzbekistan',
        'cargo_type' => CargoType::SpareParts,
        'weight' => 1200,
        'places' => 8,
        'name' => 'Aziz Karimov',
        'phone' => '+998 90 123 45 67',
        'locale' => 'uz',
    ]);

    $user->notify(new QuoteRequestReceived($quoteRequest));

    [$request] = telegramRequests('sendMessage');

    expect($request['chat_id'])->toBe($user->telegram_chat_id)
        ->and($request['parse_mode'])->toBe('HTML')
        ->and($request['text'])->toContain(
            '<b>Заявка '.$quoteRequest->number().'</b>',
            '<b>Откуда:</b> Guangzhou, China',
            '<b>Куда:</b> Tashkent, Uzbekistan',
            '<b>Услуга:</b> Автоперевозки',
            '<b>Тип груза:</b> Запчасти',
            "<b>Вес:</b> 1\u{a0}200 кг",
            '<b>Мест:</b> 8',
            '<b>Имя:</b> Aziz Karimov',
            '<b>Телефон:</b> +998 90 123 45 67',
            '<b>Язык сайта:</b> UZ',
            '<b>Статус:</b> Новая',
            '/admin/quote-requests/'.$quoteRequest->id,
        )
        ->and($request['reply_markup']['inline_keyboard'][0])->toBe([
            ['text' => 'В работе', 'callback_data' => "quote:{$quoteRequest->id}:in_progress"],
            ['text' => 'Завершена', 'callback_data' => "quote:{$quoteRequest->id}:completed"],
            ['text' => 'Отклонена', 'callback_data' => "quote:{$quoteRequest->id}:rejected"],
        ]);
});

test('leaves out the fields the quick form does not ask for', function () {
    enableTelegramBot();
    Http::preventStrayRequests();
    Http::fake(['api.telegram.org/*/sendMessage' => Http::response(['ok' => true, 'result' => []])]);
    $quoteRequest = QuoteRequest::factory()->fromServicePage()->create();

    User::factory()->connectedToTelegram()->create()->notify(new QuoteRequestReceived($quoteRequest));

    expect(telegramRequests('sendMessage')[0]['text'])
        ->toContain('Быстрая форма на странице услуги', '<b>Телефон:</b>')
        ->not->toContain('<b>Имя:</b>', '<b>Email:</b>', '<b>Мест:</b>', '<b>Комментарий:</b>');
});

test('escapes the HTML a visitor typed into the form', function () {
    enableTelegramBot();
    Http::preventStrayRequests();
    Http::fake(['api.telegram.org/*/sendMessage' => Http::response(['ok' => true, 'result' => []])]);
    $quoteRequest = QuoteRequest::factory()->create(['comment' => '<a href="https://spam.example">Tom & Jerry</a>']);

    User::factory()->connectedToTelegram()->create()->notify(new QuoteRequestReceived($quoteRequest));

    expect(telegramRequests('sendMessage')[0]['text'])
        ->toContain('&lt;a href=&quot;https://spam.example&quot;&gt;Tom &amp; Jerry&lt;/a&gt;')
        ->not->toContain('<a href="https://spam.example">');
});

test('shows the current status and offers the other ones', function () {
    $quoteRequest = QuoteRequest::factory()->create(['status' => QuoteRequestStatus::InProgress]);

    $message = (new QuoteRequestReceived($quoteRequest))->toTelegram(User::factory()->make());

    expect($message['text'])->toContain('<b>Статус:</b> В работе')
        ->and(array_column($message['reply_markup']['inline_keyboard'][0], 'text'))->toBe(['Новая', 'Завершена', 'Отклонена']);
});

test('disconnects a staff member who blocked the bot', function () {
    enableTelegramBot();
    Http::preventStrayRequests();
    Http::fake(['api.telegram.org/*/sendMessage' => Http::response(['ok' => false, 'error_code' => 403, 'description' => 'Forbidden: bot was blocked by the user'], 403)]);
    $user = User::factory()->connectedToTelegram()->create();

    $user->notify(new QuoteRequestReceived(QuoteRequest::factory()->create()));

    expect($user->fresh())->telegram_chat_id->toBeNull();
});

test('fails the delivery for a retry when Telegram has an error', function () {
    enableTelegramBot();
    Http::preventStrayRequests();
    Http::fake(['api.telegram.org/*/sendMessage' => Http::response(['ok' => false, 'error_code' => 502], 502)]);
    $user = User::factory()->connectedToTelegram()->create();

    expect(fn () => $user->notify(new QuoteRequestReceived(QuoteRequest::factory()->create())))->toThrow(RequestException::class)
        ->and($user->fresh())->telegram_chat_id->not->toBeNull();
});

test('sends nothing while the bot is not configured', function () {
    Http::preventStrayRequests();
    Http::fake();

    User::factory()->connectedToTelegram()->create()->notify(new QuoteRequestReceived(QuoteRequest::factory()->create()));

    Http::assertNothingSent();
});
