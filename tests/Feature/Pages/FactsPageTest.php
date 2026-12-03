<?php

use App\Filament\Pages\ManageAboutPage;
use App\Models\Direction;
use App\Models\Office;
use App\Models\Setting;
use App\Models\Solution;
use App\Models\Statistic;
use App\Models\User;
use Livewire\Livewire;

test('shows the company details, figures, offices, services and directions from the admin panel', function () {
    Setting::factory()->create(['key' => 'seo', 'value' => ['tax_id' => '301234567', 'customs_broker_license' => '№ 0001 от 01.01.2020']]);
    Setting::factory()->create(['key' => 'contacts', 'value' => ['phone' => '+998 94 660 26 96', 'linkedin' => 'https://www.linkedin.com/company/egs']]);
    Setting::factory()->create(['key' => 'facts_page', 'value' => ['title' => ['ru' => 'EGS Group: факты и реквизиты'], 'seo_title' => ['ru' => 'Факты о EGS Group']]]);
    Statistic::factory()->create(['value' => '150+', 'label' => ['ru' => 'сотрудников']]);
    Office::factory()->headOffice()->create(['city' => ['ru' => 'Ташкент']]);
    Office::factory()->inactive()->create(['city' => ['ru' => 'Скрытый офис']]);
    $solution = Solution::factory()->create(['title' => ['ru' => 'Автоперевозки']]);
    $direction = Direction::factory()->create(['title' => ['ru' => 'Грузоперевозки из Китая в Узбекистан']]);

    $this->get(route('facts'))
        ->assertOk()
        ->assertSee('<title>Факты о EGS Group</title>', false)
        ->assertSeeText('EGS Group: факты и реквизиты')
        ->assertSeeTextInOrder(['Юридическое название', 'Eastline General Services Group', 'Год основания', '2013', 'ИНН', '301234567'])
        ->assertSeeTextInOrder(['Лицензия таможенного брокера', '№ 0001 от 01.01.2020'])
        ->assertDontSeeText('ОКЭД')
        ->assertSeeText('+998 94 660 26 96')
        ->assertSeeTextInOrder(['сотрудников', '150+'])
        ->assertSeeText('Ташкент')
        ->assertDontSeeText('Скрытый офис')
        ->assertSee(route('solutions.show', $solution), false)
        ->assertSee(route('directions.show', $direction), false)
        ->assertSee('https://www.linkedin.com/company/egs', false);
});

test('is linked from the footer, the sitemap and llms.txt', function () {
    $this->get(route('home'))->assertOk()->assertSee(route('facts'), false);
    $this->get(route('sitemap'))->assertOk()->assertSee(route('facts'), false)->assertSee(route('en.facts'), false);
    $this->get(route('llms'))->assertOk()->assertSee('[Факты и реквизиты]('.route('facts').')', false);
    $this->get(route('en.facts'))->assertOk()->assertSeeText('Company details');
});

test('lets admins edit the header of the page on the About page, with an optional title', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(ManageAboutPage::class)
        ->fillForm([
            'about_page.title.en' => 'About EGS Group',
            'about_page.story_heading.en' => 'Cargo across three continents',
            'facts_page.title.ru' => 'EGS Group: факты',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Setting::group('facts_page')['title']['ru'])->toBe('EGS Group: факты');
});
