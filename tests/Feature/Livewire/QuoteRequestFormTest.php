<?php

use App\Enums\CargoType;
use App\Enums\QuoteRequestSource;
use App\Enums\QuoteRequestStatus;
use App\Models\QuoteRequest;
use App\Models\Solution;
use App\Models\User;
use App\Notifications\QuoteRequestReceived;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

/**
 * @return array<string, mixed>
 */
function quoteRoute(array $overrides = []): array
{
    return array_merge([
        'originCountry' => 'CN',
        'originCity' => 'Guangzhou',
        'destinationCountry' => 'UZ',
        'destinationCity' => 'Tashkent',
        'cargoType' => CargoType::SpareParts->value,
        'cargoName' => 'Spare parts',
        'weight' => '1200',
        'places' => '8',
        'comment' => 'Needs to arrive before March',
    ], $overrides);
}

/**
 * @return array<string, mixed>
 */
function quoteContacts(array $overrides = []): array
{
    return array_merge([
        'name' => 'Aziz Karimov',
        'phone' => '+998 90 123 45 67',
        'email' => 'aziz@example.com',
        'company' => 'Silk Road Trading',
        'consent' => true,
    ], $overrides);
}

test('stores the request after both steps and shows its number', function () {
    Livewire::test('quote-request-form')
        ->set(quoteRoute())
        ->call('next')
        ->assertHasNoErrors()
        ->assertSet('step', 2)
        ->assertSeeText('Guangzhou, China → Tashkent, Uzbekistan · Spare parts · 1,200 kg · 8 places')
        ->set(quoteContacts())
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSeeText('Request sent')
        ->assertSeeText('Thank you, Aziz Karimov!')
        ->assertSeeText(QuoteRequest::query()->sole()->number());

    expect(QuoteRequest::query()->sole())
        ->source->toBe(QuoteRequestSource::QuotePage)
        ->origin_country->toBe('China')
        ->origin_city->toBe('Guangzhou')
        ->destination_country->toBe('Uzbekistan')
        ->destination_city->toBe('Tashkent')
        ->cargo_type->toBe(CargoType::SpareParts)
        ->weight->toBe('1200.00')
        ->places->toBe(8)
        ->name->toBe('Aziz Karimov')
        ->company->toBe('Silk Road Trading')
        ->status->toBe(QuoteRequestStatus::New)
        ->locale->toBe('en');
});

test('keeps the visitor on the first step until the route and cargo are filled in', function () {
    Livewire::test('quote-request-form')
        ->set(['comment' => 'Fragile'])
        ->call('next')
        ->assertHasErrors(['originCountry', 'originCity', 'destinationCountry', 'destinationCity', 'cargoType', 'cargoName', 'weight', 'places'])
        ->assertHasNoErrors(['comment'])
        ->assertSet('step', 1)
        ->assertSeeText('Please fill in this field.');
});

test('rejects a country that is not in the list', function () {
    Livewire::test('quote-request-form')
        ->set(quoteRoute(['originCountry' => 'XX']))
        ->call('next')
        ->assertHasErrors(['originCountry'])
        ->assertSeeText('Please choose a value from the list.');
});

test('requires the contact details and the consent on the second step', function () {
    Livewire::test('quote-request-form')
        ->set(quoteRoute())
        ->call('next')
        ->call('submit')
        ->assertHasErrors(['name', 'phone', 'email', 'company', 'consent'])
        ->assertSeeText('Please confirm that you agree.');

    expect(QuoteRequest::query()->count())->toBe(0);
});

test('rejects an invalid email or phone number', function (array $input, string $field, string $message) {
    Livewire::test('quote-request-form')
        ->set(quoteRoute())
        ->call('next')
        ->set(quoteContacts($input))
        ->call('submit')
        ->assertHasErrors([$field])
        ->assertSeeText($message);

    expect(QuoteRequest::query()->count())->toBe(0);
})->with([
    'email without domain' => [['email' => 'aziz@'], 'email', 'Please enter a valid email address.'],
    'phone with letters' => [['phone' => 'call me'], 'phone', 'Please enter a valid phone number.'],
]);

test('goes back to the first step with the entered values kept', function () {
    Livewire::test('quote-request-form')
        ->set(quoteRoute())
        ->call('next')
        ->call('back')
        ->assertSet('step', 1)
        ->assertSet('originCity', 'Guangzhou');
});

test('fills in the route and the service from the link that opened the form', function () {
    $solution = Solution::factory()->create(['slug' => 'rail-freight']);

    Livewire::test('quote-request-form', ['from' => 'China', 'to' => 'uzbekistan', 'service' => 'rail-freight'])
        ->assertSet('originCountry', 'CN')
        ->assertSet('destinationCountry', 'UZ')
        ->assertSet('solutionId', $solution->id);
});

test('ignores a service that is not in the catalog', function () {
    Solution::factory()->homeOnly()->create(['slug' => 'multimodal-logistics']);

    Livewire::test('quote-request-form', ['service' => 'multimodal-logistics'])
        ->assertSet('solutionId', null);
});

test('stops accepting requests from one visitor after the limit is reached', function () {
    RateLimiter::clear('quote-request:127.0.0.1');

    foreach (range(1, 5) as $attempt) {
        Livewire::test('quote-request-form')->set(quoteRoute())->call('next')->set(quoteContacts())->call('submit')->assertHasNoErrors();
    }

    Livewire::test('quote-request-form')
        ->set(quoteRoute())
        ->call('next')
        ->set(quoteContacts())
        ->call('submit')
        ->assertHasErrors(['form'])
        ->assertSeeText('Too many requests. Please try again in a few minutes.');

    expect(QuoteRequest::query()->count())->toBe(5);
});

test('stores the countries in English whatever the language of the page', function () {
    app()->setLocale('ru');

    Livewire::test('quote-request-form')->set(quoteRoute())->call('next')->set(quoteContacts())->call('submit')->assertHasNoErrors();

    expect(QuoteRequest::query()->sole())
        ->origin_country->toBe('China')
        ->destination_country->toBe('Uzbekistan')
        ->locale->toBe('ru');
});

test('notifies the staff who connected Telegram about the request', function () {
    Notification::fake();
    enableTelegramBot();
    $connectedUser = User::factory()->connectedToTelegram()->create();
    $otherUser = User::factory()->create();

    Livewire::test('quote-request-form')
        ->set(quoteRoute())
        ->call('next')
        ->set(quoteContacts())
        ->call('submit')
        ->assertHasNoErrors();

    Notification::assertSentTo(
        $connectedUser,
        QuoteRequestReceived::class,
        fn (QuoteRequestReceived $notification): bool => $notification->quoteRequest->is(QuoteRequest::query()->sole()),
    );
    Notification::assertNotSentTo($otherUser, QuoteRequestReceived::class);
});

test('notifies nobody while the Telegram bot is not configured', function () {
    Notification::fake();
    User::factory()->connectedToTelegram()->create();

    Livewire::test('quote-request-form')
        ->set(quoteRoute())
        ->call('next')
        ->set(quoteContacts())
        ->call('submit')
        ->assertHasNoErrors();

    Notification::assertNothingSent();
});
