<?php

use App\Support\Telegram;
use Illuminate\Support\Facades\Http;

test('points the bot at the webhook of the website and sets its command menu', function () {
    enableTelegramBot();
    Http::preventStrayRequests();
    Http::fake([
        'api.telegram.org/*/setWebhook' => Http::response(['ok' => true, 'result' => true]),
        'api.telegram.org/*/setMyCommands' => Http::response(['ok' => true, 'result' => true]),
        'api.telegram.org/*/getMe' => Http::response(['ok' => true, 'result' => ['username' => 'egs_test_bot']]),
    ]);

    $this->artisan('telegram:webhook')
        ->expectsOutputToContain('@egs_test_bot')
        ->assertSuccessful();

    [$webhook] = telegramRequests('setWebhook');

    expect($webhook['url'])->toBe(route('telegram.webhook'))
        ->and($webhook['secret_token'])->toBe(Telegram::webhookSecret())
        ->and(array_column(telegramRequests('setMyCommands')[0]['commands'], 'command'))->toBe(['new', 'stop', 'help']);
});

test('shows why Telegram refused the webhook', function () {
    enableTelegramBot();
    Http::preventStrayRequests();
    Http::fake([
        'api.telegram.org/*/setWebhook' => Http::response(['ok' => false, 'description' => 'Bad Request: bad webhook: An HTTPS URL must be provided for webhook'], 400),
    ]);

    $this->artisan('telegram:webhook')
        ->expectsOutputToContain('An HTTPS URL must be provided for webhook')
        ->assertFailed();
});

test('stops sending updates to the website with --remove', function () {
    enableTelegramBot();
    Http::preventStrayRequests();
    Http::fake(['api.telegram.org/*/deleteWebhook' => Http::response(['ok' => true, 'result' => true])]);

    $this->artisan('telegram:webhook --remove')->assertSuccessful();

    expect(telegramRequests('deleteWebhook'))->toHaveCount(1);
});

test('asks for the bot token first', function () {
    Http::preventStrayRequests();

    $this->artisan('telegram:webhook')
        ->expectsOutputToContain('TELEGRAM_BOT_TOKEN')
        ->assertFailed();
});
