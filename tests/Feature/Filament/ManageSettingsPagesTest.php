<?php

use App\Filament\Pages\ManageAboutPage;
use App\Filament\Pages\ManageQuotePage;
use App\Filament\Pages\ManageSolutionsPage;
use App\Filament\Support\TranslatableTabs;
use App\Models\Setting;
use App\Models\User;
use Livewire\Livewire;

test('saves the texts and lists of the about page and shows them on the site', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(ManageAboutPage::class)
        ->fillForm([
            'about_page.title.en' => 'About EGS Group',
            'about_page.title.ru' => 'О компании',
            'about_page.story_heading.en' => 'Cargo across three continents',
            'about_page.milestones' => [
                ['year' => '2014', 'title' => ['en' => 'Company founded', 'ru' => 'Основание', 'uz' => ''], 'text' => ['en' => 'First office.']],
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Setting::group('about_page'))
        ->title->toMatchArray(['en' => 'About EGS Group', 'ru' => 'О компании'])
        ->and(array_values(Setting::group('about_page')['milestones'])[0])->toMatchArray(['year' => '2014']);

    $this->get(route('en.about'))
        ->assertSeeText('About EGS Group')
        ->assertSeeText('Cargo across three continents')
        ->assertSeeTextInOrder(['2014', 'Company founded']);
});

test('requires the English page title', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(ManageQuotePage::class)
        ->fillForm(['quote_page.title.en' => ''])
        ->call('save')
        ->assertHasFormErrors(['quote_page.title.en' => 'required']);
});

test('opens the language tabs on the language chosen last', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('filament.admin.pages.manage-about-page'))
        ->assertOk()
        ->assertDontSee('activeTab: 2,', escape: false);

    $this->withUnencryptedCookie(TranslatableTabs::LANGUAGE_COOKIE, 'ru')
        ->get(route('filament.admin.pages.manage-about-page'))
        ->assertOk()
        ->assertSee('activeTab: 2,', escape: false);
});

test('saves the line breaks of a one-line list text as spaces', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(ManageAboutPage::class)
        ->fillForm([
            'about_page.title.en' => 'About EGS Group',
            'about_page.story_heading.en' => 'Cargo across three continents',
            'about_page.story_points' => [
                ['text' => ['en' => "One manager\nfor every shipment", 'ru' => '', 'uz' => '']],
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(array_values(Setting::group('about_page')['story_points'])[0]['text']['en'])->toBe('One manager for every shipment');
});

test('saves the stages of who is responsible for the cargo and shows them on the solutions page', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(ManageSolutionsPage::class)
        ->fillForm([
            'solutions_page.title.en' => 'Solutions',
            'directions_page.title.en' => 'Shipping directions',
            'solutions_page.responsibility_heading.en' => 'Who is responsible for your cargo',
            'solutions_page.responsibility' => [
                ['stage' => ['en' => 'Pickup from the supplier', 'ru' => '', 'uz' => ''], 'performer' => ['en' => 'A carrier chosen by EGS Group'], 'egs_role' => ['en' => 'A vehicle on time.']],
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->get(route('en.solutions.index'))
        ->assertSeeTextInOrder(['Who is responsible for your cargo', 'Pickup from the supplier', 'A carrier chosen by EGS Group', 'A vehicle on time.']);
});
