<?php

use App\Enums\CargoType;
use App\Enums\ContactTopic;
use App\Models\ContactMessage;
use App\Models\QuoteRequest;
use App\Models\Solution;
use App\Support\Turnstile;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/**
 * A contact form filled in like a visitor would.
 */
function filledContactForm(): Testable
{
    return Livewire::test('contact-form')->set([
        'name' => 'Aziz Karimov',
        'phone' => '+998 90 123 45 67',
        'topic' => ContactTopic::General->value,
        'message' => 'Hello',
        'consent' => true,
    ]);
}

function enableTurnstile(): void
{
    config(['services.turnstile.site_key' => 'site-key', 'services.turnstile.secret_key' => 'secret-key']);
}

test('drops a submission whose hidden honeypot field was filled in', function () {
    filledContactForm()
        ->set('website', 'https://spam.example')
        ->call('submit')
        ->assertHasErrors(['form']);

    expect(ContactMessage::query()->count())->toBe(0);
});

test('accepts submissions without a captcha while its keys are not set', function () {
    Http::fake();

    filledContactForm()->call('submit')->assertHasNoErrors();

    expect(ContactMessage::query()->count())->toBe(1);
    Http::assertNothingSent();
});

test('shows the captcha widget only when its keys are set', function () {
    Livewire::test('contact-form')->assertDontSee('x-data="captcha(', false);

    enableTurnstile();

    Livewire::test('contact-form')->assertSee('x-data="captcha(', false);
});

test('stores the submission once Cloudflare confirms the captcha token', function () {
    enableTurnstile();
    Http::fake([Turnstile::VERIFY_URL => Http::response(['success' => true])]);

    filledContactForm()
        ->set('captchaToken', 'valid-token')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('captchaToken', '')
        ->assertDispatched('captcha-reset');

    expect(ContactMessage::query()->count())->toBe(1);
    Http::assertSent(fn (Request $request): bool => $request['secret'] === 'secret-key' && $request['response'] === 'valid-token');
});

test('rejects a submission whose captcha token Cloudflare does not confirm', function (string $token) {
    enableTurnstile();
    Http::fake([Turnstile::VERIFY_URL => Http::response(['success' => false])]);

    filledContactForm()
        ->set('captchaToken', $token)
        ->call('submit')
        ->assertHasErrors(['captchaToken'])
        ->assertSeeText('Please confirm that you are not a robot.')
        ->assertDispatched('captcha-reset');

    expect(ContactMessage::query()->count())->toBe(0);
})->with(['invalid token' => 'forged-token', 'no token' => '']);

test('lets the submission through when Cloudflare cannot be reached', function () {
    enableTurnstile();
    Http::fake(fn () => throw new ConnectionException('Timed out'));

    filledContactForm()->set('captchaToken', 'token')->call('submit')->assertHasNoErrors();

    expect(ContactMessage::query()->count())->toBe(1);
});

test('protects the quote forms with the captcha too', function () {
    enableTurnstile();
    Http::fake([Turnstile::VERIFY_URL => Http::response(['success' => false])]);

    Livewire::test('quick-quote-form', ['solution' => Solution::factory()->create()])
        ->set(['from' => 'China', 'to' => 'Tashkent', 'cargoType' => CargoType::Textiles->value, 'weight' => '500', 'phone' => '+998 90 123 45 67'])
        ->call('submit')
        ->assertHasErrors(['captchaToken']);

    Livewire::test('quote-request-form')
        ->set([
            'originCountry' => 'CN', 'originCity' => 'Guangzhou', 'destinationCountry' => 'UZ', 'destinationCity' => 'Tashkent',
            'cargoType' => CargoType::SpareParts->value, 'cargoName' => 'Spare parts', 'weight' => '1200', 'places' => '8',
        ])
        ->call('next')
        ->set(['name' => 'Aziz Karimov', 'phone' => '+998 90 123 45 67', 'email' => 'aziz@example.com', 'company' => 'Silk Road', 'consent' => true])
        ->call('submit')
        ->assertHasErrors(['captchaToken']);

    expect(QuoteRequest::query()->count())->toBe(0);
});
