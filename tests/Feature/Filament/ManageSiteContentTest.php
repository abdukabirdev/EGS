<?php

use App\Filament\Pages\ManageSiteContent;
use App\Models\Setting;
use App\Models\User;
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

    $this->get(route('home'))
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
