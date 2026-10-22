<?php

use App\Enums\QuoteRequestStatus;
use App\Models\QuoteRequest;
use App\Models\Solution;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

/**
 * @return array<string, mixed>
 */
function validQuoteRequest(array $overrides = []): array
{
    return array_merge([
        'name' => 'Alex Morgan',
        'company' => 'Northline Studio',
        'email' => 'alex@example.com',
        'phone' => '+998 90 123 45 67',
        'origin' => 'Tashkent, Uzbekistan',
        'destination' => 'Hamburg, Germany',
        'cargoDetails' => '2 pallets, 800 kg',
    ], $overrides);
}

test('stores a new quote request and shows the confirmation', function () {
    $solution = Solution::factory()->create();

    Livewire::test('quote-request-form')
        ->set(validQuoteRequest(['solutionId' => $solution->id]))
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('submitted', true)
        ->assertSet('name', '')
        ->assertSeeText('Thank you!');

    $quoteRequest = QuoteRequest::query()->sole();

    expect($quoteRequest)
        ->name->toBe('Alex Morgan')
        ->email->toBe('alex@example.com')
        ->origin->toBe('Tashkent, Uzbekistan')
        ->destination->toBe('Hamburg, Germany')
        ->solution_id->toBe($solution->id)
        ->status->toBe(QuoteRequestStatus::New)
        ->locale->toBe('en');
});

test('requires the contact and route fields', function () {
    Livewire::test('quote-request-form')
        ->call('submit')
        ->assertHasErrors(['name', 'email', 'phone', 'origin', 'destination'])
        ->assertSeeText('Please fill in this field.');

    expect(QuoteRequest::query()->count())->toBe(0);
});

test('rejects an invalid email or phone number', function (array $input, string $field, string $message) {
    Livewire::test('quote-request-form')
        ->set(validQuoteRequest($input))
        ->call('submit')
        ->assertHasErrors([$field])
        ->assertSeeText($message);

    expect(QuoteRequest::query()->count())->toBe(0);
})->with([
    'email without domain' => [['email' => 'alex@'], 'email', 'Please enter a valid email address.'],
    'phone with letters' => [['phone' => 'call me'], 'phone', 'Please enter a valid phone number.'],
]);

test('rejects a service that is hidden from the website', function () {
    $hiddenSolution = Solution::factory()->inactive()->create();

    Livewire::test('quote-request-form')
        ->set(validQuoteRequest(['solutionId' => $hiddenSolution->id]))
        ->call('submit')
        ->assertHasErrors(['solutionId']);

    expect(QuoteRequest::query()->count())->toBe(0);
});

test('stops accepting requests from one visitor after the limit is reached', function () {
    RateLimiter::clear('quote-request:127.0.0.1');

    $component = Livewire::test('quote-request-form');

    foreach (range(1, 5) as $attempt) {
        $component->call('startOver')->set(validQuoteRequest())->call('submit')->assertHasNoErrors();
    }

    $component->call('startOver')
        ->set(validQuoteRequest())
        ->call('submit')
        ->assertHasErrors(['form'])
        ->assertSeeText('Too many requests. Please try again in a few minutes.');

    expect(QuoteRequest::query()->count())->toBe(5);
});
