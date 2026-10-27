<?php

use App\Enums\ContactMessageStatus;
use App\Enums\ContactTopic;
use App\Models\ContactMessage;
use App\Models\User;
use App\Notifications\ContactMessageReceived;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

test('stores the message and shows the confirmation', function () {
    Livewire::test('contact-form')
        ->set([
            'name' => 'Aziz Karimov',
            'phone' => '+998 90 123 45 67',
            'topic' => ContactTopic::Partnership->value,
            'message' => 'We would like to discuss a partnership.',
            'consent' => true,
        ])
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('submitted', true)
        ->assertSeeText('Message sent');

    expect(ContactMessage::query()->sole())
        ->name->toBe('Aziz Karimov')
        ->email->toBeNull()
        ->topic->toBe(ContactTopic::Partnership)
        ->status->toBe(ContactMessageStatus::New)
        ->locale->toBe('en');
});

test('requires the name, phone, message and consent', function () {
    Livewire::test('contact-form')
        ->call('submit')
        ->assertHasErrors(['name', 'phone', 'message', 'consent'])
        ->assertHasNoErrors(['email'])
        ->assertSeeText('Please fill in this field.')
        ->assertSeeText('Please confirm that you agree.');

    expect(ContactMessage::query()->count())->toBe(0);
});

test('rejects an invalid email address', function () {
    Livewire::test('contact-form')
        ->set('email', 'aziz@')
        ->call('submit')
        ->assertHasErrors(['email'])
        ->assertSeeText('Please enter a valid email address.');
});

test('notifies the staff who connected Telegram about the message', function () {
    Notification::fake();
    enableTelegramBot();
    $user = User::factory()->connectedToTelegram()->create();

    Livewire::test('contact-form')
        ->set([
            'name' => 'Aziz Karimov',
            'phone' => '+998 90 123 45 67',
            'topic' => ContactTopic::General->value,
            'message' => 'Hello',
            'consent' => true,
        ])
        ->call('submit')
        ->assertHasNoErrors();

    Notification::assertSentTo(
        $user,
        ContactMessageReceived::class,
        fn (ContactMessageReceived $notification): bool => $notification->contactMessage->is(ContactMessage::query()->sole()),
    );
});
