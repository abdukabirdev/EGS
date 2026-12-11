<?php

use App\Enums\BrandLogoStyle;
use App\Enums\ButtonStyle;
use App\Enums\HeroStyle;
use App\Filament\Pages\ManageSiteContent;
use App\Models\Setting;
use App\Models\User;
use App\Support\Turnstile;
use Livewire\Livewire;

test('saves the site texts and shows them on the home page', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(ManageSiteContent::class)
        ->fillForm([
            'hero.title.en' => 'Cargo without borders',
            'hero.title.ru' => 'Грузы без границ',
            'about.heading.en' => 'About heading',
            'services.heading.en' => 'Services heading',
            'advantages.heading.en' => 'Why heading',
            'news.heading.en' => 'News heading',
            'quote.heading.en' => 'Quote heading',
            'footer.heading.en' => 'Footer heading',
            'contacts.email' => 'sales@egsgroup.com',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Setting::group('hero')['title'])->toMatchArray(['en' => 'Cargo without borders', 'ru' => 'Грузы без границ'])
        ->and(Setting::group('contacts')['email'])->toBe('sales@egsgroup.com');

    $this->get(route('en.home'))
        ->assertSeeText('Cargo without borders')
        ->assertSeeText('sales@egsgroup.com');
});

test('saves the company details shown in the menu', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(ManageSiteContent::class)
        ->fillForm([
            'hero.title.en' => 'Hero',
            'about.heading.en' => 'About heading',
            'services.heading.en' => 'Services heading',
            'advantages.heading.en' => 'Why heading',
            'news.heading.en' => 'News heading',
            'quote.heading.en' => 'Quote heading',
            'footer.heading.en' => 'Footer heading',
            'company.tagline.en' => 'Freight forwarding',
            'company.address.ru' => 'Ташкент, ул. Навои, 21',
            'contacts.careers_email' => 'hr@egsgroup.com',
            'contacts.telegram' => 'https://t.me/egsgroup',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Setting::group('company'))->toMatchArray([
        'tagline' => ['en' => 'Freight forwarding', 'ru' => null, 'uz' => null],
        'address' => ['en' => null, 'ru' => 'Ташкент, ул. Навои, 21', 'uz' => null],
    ])->and(Setting::group('contacts'))->toMatchArray([
        'careers_email' => 'hr@egsgroup.com',
        'telegram' => 'https://t.me/egsgroup',
    ]);
});

test('requires the English version of each heading', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(ManageSiteContent::class)
        ->fillForm(['hero.title.en' => ''])
        ->call('save')
        ->assertHasFormErrors(['hero.title.en' => 'required']);

    expect(Setting::query()->count())->toBe(0);
});

test('keeps the tactical buttons until another style is chosen', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(ManageSiteContent::class)
        ->assertSchemaStateSet(['appearance.button_style' => ButtonStyle::Tactical])
        ->fillForm([
            'hero.title.en' => 'Hero',
            'about.heading.en' => 'About heading',
            'services.heading.en' => 'Services heading',
            'advantages.heading.en' => 'Why heading',
            'news.heading.en' => 'News heading',
            'quote.heading.en' => 'Quote heading',
            'footer.heading.en' => 'Footer heading',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Setting::group('appearance')['button_style'])->toBe(ButtonStyle::Tactical->value)
        ->and(ButtonStyle::current())->toBe(ButtonStyle::Tactical);
});

test('switches every button of the site to the style chosen in the admin panel', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(ManageSiteContent::class)
        ->fillForm([
            'hero.title.en' => 'Hero',
            'about.heading.en' => 'About heading',
            'services.heading.en' => 'Services heading',
            'advantages.heading.en' => 'Why heading',
            'news.heading.en' => 'News heading',
            'quote.heading.en' => 'Quote heading',
            'footer.heading.en' => 'Footer heading',
            'appearance.button_style' => ButtonStyle::FluidGlass->value,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(ButtonStyle::current())->toBe(ButtonStyle::FluidGlass);

    $this->get(route('en.home'))
        ->assertSee('x-data="fluidGlass"', false)
        ->assertDontSee('x-data="tacticalButton"', false);
});

test('keeps the photo animation as the first screen until another one is chosen', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(ManageSiteContent::class)
        ->assertSchemaStateSet(['appearance.hero_style' => HeroStyle::Film])
        ->fillForm([
            'hero.title.en' => 'Hero',
            'about.heading.en' => 'About heading',
            'services.heading.en' => 'Services heading',
            'advantages.heading.en' => 'Why heading',
            'news.heading.en' => 'News heading',
            'quote.heading.en' => 'Quote heading',
            'footer.heading.en' => 'Footer heading',
            'appearance.hero_style' => HeroStyle::Globe->value,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Setting::group('appearance')['hero_style'])->toBe(HeroStyle::Globe->value)
        ->and(HeroStyle::current())->toBe(HeroStyle::Globe);

    $this->get(route('en.home'))
        ->assertDontSee('x-data="heroCrane"', false)
        ->assertSee('data-hero-logo', false);
});

test('switches the first screen to the 3D animation', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(ManageSiteContent::class)
        ->fillForm([
            'hero.title.en' => 'Hero',
            'about.heading.en' => 'About heading',
            'services.heading.en' => 'Services heading',
            'advantages.heading.en' => 'Why heading',
            'news.heading.en' => 'News heading',
            'quote.heading.en' => 'Quote heading',
            'footer.heading.en' => 'Footer heading',
            'appearance.hero_style' => HeroStyle::Animation->value,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(HeroStyle::current())->toBe(HeroStyle::Animation);

    $this->get(route('en.home'))
        ->assertSee('x-data="heroCrane"', false)
        ->assertSee('data-story="crane"', false)
        ->assertDontSee('data-photos=', false);
});

test('accepts only the known first screens', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(ManageSiteContent::class)
        ->fillForm(['appearance.hero_style' => 'video'])
        ->call('save')
        ->assertHasFormErrors(['appearance.hero_style']);
});

test('switches the trusted brands logos between colour and grey', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(ManageSiteContent::class)
        ->assertSchemaStateSet(['appearance.brand_logo_style' => BrandLogoStyle::Colour])
        ->fillForm([
            'hero.title.en' => 'Hero',
            'about.heading.en' => 'About heading',
            'services.heading.en' => 'Services heading',
            'advantages.heading.en' => 'Why heading',
            'news.heading.en' => 'News heading',
            'quote.heading.en' => 'Quote heading',
            'footer.heading.en' => 'Footer heading',
            'appearance.brand_logo_style' => BrandLogoStyle::Grey->value,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Setting::group('appearance')['brand_logo_style'])->toBe(BrandLogoStyle::Grey->value)
        ->and(BrandLogoStyle::current())->toBe(BrandLogoStyle::Grey);
});

test('accepts only the known looks of the trusted brands logos', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(ManageSiteContent::class)
        ->fillForm(['appearance.brand_logo_style' => 'sepia'])
        ->call('save')
        ->assertHasFormErrors(['appearance.brand_logo_style']);
});

test('accepts only the known button styles', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(ManageSiteContent::class)
        ->fillForm(['appearance.button_style' => 'neon'])
        ->call('save')
        ->assertHasFormErrors(['appearance.button_style']);
});

test('keeps the captcha on until it is switched off in the admin panel', function () {
    config(['services.turnstile.site_key' => 'site-key', 'services.turnstile.secret_key' => 'secret-key']);
    $this->actingAs(User::factory()->create());

    expect(Turnstile::enabled())->toBeTrue();

    Livewire::test(ManageSiteContent::class)
        ->assertSchemaStateSet(['protection.captcha_disabled' => false])
        ->fillForm([
            'hero.title.en' => 'Hero',
            'about.heading.en' => 'About heading',
            'services.heading.en' => 'Services heading',
            'advantages.heading.en' => 'Why heading',
            'news.heading.en' => 'News heading',
            'quote.heading.en' => 'Quote heading',
            'footer.heading.en' => 'Footer heading',
            'protection.captcha_disabled' => true,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Turnstile::enabled())->toBeFalse();

    Livewire::test('contact-form')->assertDontSee('x-data="captcha(', false);
});
