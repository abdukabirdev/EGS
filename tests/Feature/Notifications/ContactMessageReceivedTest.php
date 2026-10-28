<?php

use App\Enums\ContactTopic;
use App\Models\ContactMessage;
use App\Models\User;
use App\Notifications\ContactMessageReceived;
use Illuminate\Support\Facades\Http;

test('sends the message with buttons for the other statuses to the chat of the staff member', function () {
    enableTelegramBot();
    Http::preventStrayRequests();
    Http::fake(['api.telegram.org/*/sendMessage' => Http::response(['ok' => true, 'result' => []])]);
    $user = User::factory()->connectedToTelegram()->create();
    $contactMessage = ContactMessage::factory()->create([
        'name' => 'Aziz Karimov',
        'phone' => '+998 90 123 45 67',
        'email' => null,
        'topic' => ContactTopic::Partnership,
        'message' => 'We would like to discuss a partnership & more.',
    ]);

    $user->notify(new ContactMessageReceived($contactMessage));

    [$request] = telegramRequests('sendMessage');

    expect($request['chat_id'])->toBe($user->telegram_chat_id)
        ->and($request['text'])->toContain(
            'Тема: Партнёрство',
            '<b>Имя:</b> Aziz Karimov',
            '<b>Телефон:</b> +998 90 123 45 67',
            '<blockquote>We would like to discuss a partnership &amp; more.</blockquote>',
            '<b>Статус:</b> Новое',
            '/admin/contact-messages/'.$contactMessage->id,
        )
        ->not->toContain('<b>Email:</b>')
        ->and($request['reply_markup']['inline_keyboard'][0])->toBe([
            ['text' => 'Отвечено', 'callback_data' => "contact:{$contactMessage->id}:answered"],
            ['text' => 'В архиве', 'callback_data' => "contact:{$contactMessage->id}:archived"],
        ]);
});
