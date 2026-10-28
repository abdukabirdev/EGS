<?php

use App\Filament\Pages\ManageTelegramBot;
use App\Models\User;
use App\Support\Telegram;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Livewire;

test('explains how to set up the bot while its token is missing', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(ManageTelegramBot::class)
        ->assertSeeText('Бот не настроен')
        ->assertActionHidden('connect')
        ->assertActionHidden('sendTest');
});

test('opens the bot with a one-time link that connects the staff member', function () {
    enableTelegramBot();
    Http::preventStrayRequests();
    Http::fake(['api.telegram.org/*/getMe' => Http::response(['ok' => true, 'result' => ['username' => 'egs_test_bot']])]);
    $user = User::factory()->create();
    $this->actingAs($user);
    Str::createRandomStringsUsing(fn (): string => 'connect-code');

    Livewire::test(ManageTelegramBot::class)
        ->assertActionHidden('disconnect')
        ->callAction('connect')
        ->assertRedirect('https://t.me/egs_test_bot?start=connect-code');

    expect(Telegram::userForConnectCode('connect-code'))->toBeInstanceOf(User::class)->id->toBe($user->id);
});

test('shows an error instead of the link when Telegram is unreachable', function () {
    enableTelegramBot();
    Http::preventStrayRequests();
    Http::fake(['api.telegram.org/*/getMe' => Http::failedConnection()]);
    $this->actingAs(User::factory()->create());

    Livewire::test(ManageTelegramBot::class)
        ->callAction('connect')
        ->assertNoRedirect()
        ->assertNotified('Не удалось связаться с Telegram');
});

test('sends a test message to the connected chat', function () {
    enableTelegramBot();
    Http::preventStrayRequests();
    Http::fake(['api.telegram.org/*/sendMessage' => Http::response(['ok' => true, 'result' => []])]);
    $this->actingAs(User::factory()->create(['telegram_chat_id' => 42, 'telegram_username' => 'aziz_k']));

    Livewire::test(ManageTelegramBot::class)
        ->assertSeeText('Telegram подключён (@aziz_k)')
        ->assertActionHidden('connect')
        ->callAction('sendTest')
        ->assertNotified('Сообщение отправлено');

    expect(telegramRequests('sendMessage')[0]['chat_id'])->toBe(42);
});

test('disconnects the Telegram of the staff member', function () {
    enableTelegramBot();
    $user = User::factory()->create(['telegram_chat_id' => 42, 'telegram_username' => 'aziz_k']);
    $this->actingAs($user);

    Livewire::test(ManageTelegramBot::class)
        ->callAction('disconnect')
        ->assertNotified('Уведомления в Telegram отключены');

    expect($user->fresh())->telegram_chat_id->toBeNull()->telegram_username->toBeNull();
});
