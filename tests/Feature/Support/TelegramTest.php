<?php

use App\Support\Telegram;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

test('keeps the bot token out of the error of a failed connection', function () {
    enableTelegramBot();
    Http::preventStrayRequests();
    Http::fake(['api.telegram.org/*' => Http::failedConnection('cURL error 7: Failed to connect for https://api.telegram.org/bot123456:test-token/getMe')]);

    expect(fn () => Telegram::call('getMe'))->toThrow(
        fn (ConnectionException $exception) => expect($exception->getMessage())->not->toContain('123456:test-token')->toContain('/bot***/getMe'),
    );
});
