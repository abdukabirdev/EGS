<?php

use App\Enums\CargoType;
use App\Enums\QuoteRequestSource;
use App\Models\QuoteRequest;
use App\Models\Solution;
use App\Models\User;
use App\Notifications\QuoteRequestReceived;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

test('stores a quick request for the service of the page', function () {
    $solution = Solution::factory()->create();

    Livewire::test('quick-quote-form', ['solution' => $solution])
        ->set([
            'from' => 'Guangzhou, China',
            'to' => 'Tashkent',
            'cargoType' => CargoType::Textiles->value,
            'weight' => '500',
            'phone' => '+998 90 123 45 67',
        ])
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('submitted', true)
        ->assertSeeText('Request sent');

    expect(QuoteRequest::query()->sole())
        ->source->toBe(QuoteRequestSource::ServicePage)
        ->solution_id->toBe($solution->id)
        ->origin_country->toBe('Guangzhou, China')
        ->destination_country->toBe('Tashkent')
        ->cargo_type->toBe(CargoType::Textiles)
        ->phone->toBe('+998 90 123 45 67')
        ->name->toBeNull();
});

test('requires the route, cargo and phone', function () {
    Livewire::test('quick-quote-form', ['solution' => Solution::factory()->create()])
        ->call('submit')
        ->assertHasErrors(['from', 'to', 'cargoType', 'weight', 'phone'])
        ->assertSeeText('Please fill in this field.');

    expect(QuoteRequest::query()->count())->toBe(0);
});

test('rejects a weight that is not a positive number', function () {
    Livewire::test('quick-quote-form', ['solution' => Solution::factory()->create()])
        ->set('weight', '0')
        ->call('submit')
        ->assertHasErrors(['weight'])
        ->assertSeeText('This value is too small.');
});

test('notifies the staff who connected Telegram about the quick request', function () {
    Notification::fake();
    enableTelegramBot();
    $user = User::factory()->connectedToTelegram()->create();

    Livewire::test('quick-quote-form', ['solution' => Solution::factory()->create()])
        ->set([
            'from' => 'Guangzhou, China',
            'to' => 'Tashkent',
            'cargoType' => CargoType::Textiles->value,
            'weight' => '500',
            'phone' => '+998 90 123 45 67',
        ])
        ->call('submit')
        ->assertHasNoErrors();

    Notification::assertSentTo(
        $user,
        QuoteRequestReceived::class,
        fn (QuoteRequestReceived $notification): bool => $notification->quoteRequest->is(QuoteRequest::query()->sole()),
    );
});
