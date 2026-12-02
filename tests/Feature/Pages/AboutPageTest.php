<?php

use App\Models\Faq;
use App\Models\Setting;
use App\Models\Statistic;
use App\Models\TeamMember;

test('renders the texts, lists and figures managed in the admin panel', function () {
    Setting::factory()->create(['key' => 'about_page', 'value' => [
        'title' => ['en' => 'About EGS Group'],
        'story_heading' => ['en' => 'Cargo across three continents'],
        'story_points' => [['text' => ['en' => 'One dedicated manager for every shipment']]],
        'milestones' => [
            ['year' => '2014', 'title' => ['en' => 'Company founded'], 'text' => ['en' => 'First office in Tashkent.']],
            ['year' => '2026', 'title' => ['en' => '9 offices worldwide'], 'text' => ['en' => 'Multimodal logistics.']],
        ],
        'mission_quote' => ['en' => 'To make international logistics simple'],
        'values' => [['title' => ['en' => 'Reliability'], 'text' => ['en' => 'We deliver what we commit to.']]],
    ]]);
    Statistic::factory()->create(['label' => ['en' => 'Shipments delivered'], 'value' => '10K+', 'caption' => ['en' => 'By road, air, sea and rail']]);
    Faq::factory()->create(['question' => ['en' => 'Can my cargo be insured?']]);

    $this->get(route('en.about'))
        ->assertOk()
        ->assertSeeText('About EGS Group')
        ->assertSeeText('Cargo across three continents')
        ->assertSeeText('One dedicated manager for every shipment')
        ->assertSeeTextInOrder(['2014', 'Company founded', '2026', '9 offices worldwide'])
        ->assertSeeText('To make international logistics simple')
        ->assertSeeText('Reliability')
        ->assertSeeText('Shipments delivered')
        ->assertSeeText('By road, air, sea and rail')
        ->assertSeeText('Can my cargo be insured?');
});

test('shows only the active leaders in the leadership block', function () {
    TeamMember::factory()->leader()->create(['name' => 'Rustam Karimov']);
    TeamMember::factory()->leader()->inactive()->create(['name' => 'Former Director']);
    TeamMember::factory()->create(['name' => 'Kamila Yusupova']);

    $this->get(route('en.about'))
        ->assertOk()
        ->assertSeeText('Rustam Karimov')
        ->assertDontSeeText('Former Director')
        ->assertDontSeeText('Kamila Yusupova');
});

test('hides figures meant only for the home page and hidden questions', function () {
    Statistic::factory()->create(['label' => ['en' => 'Home only figure'], 'show_on_about' => false]);
    Faq::factory()->inactive()->create(['question' => ['en' => 'Hidden question?']]);

    $this->get(route('en.about'))
        ->assertOk()
        ->assertDontSeeText('Home only figure')
        ->assertDontSeeText('Hidden question?');
});

test('loads the YouTube player only from a YouTube link', function (?string $url, bool $hasPlayer) {
    Setting::factory()->create(['key' => 'about_page', 'value' => ['video_url' => $url, 'video_poster' => 'site/poster.jpg']]);

    $response = $this->get(route('en.about'))->assertOk();

    $hasPlayer
        ? $response->assertSee('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?autoplay=1', false)
        : $response->assertDontSee('youtube-nocookie.com', false);
})->with([
    'watch link' => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ', true],
    'short link' => ['https://youtu.be/dQw4w9WgXcQ', true],
    'other site' => ['https://vimeo.com/123456', false],
    'no link' => [null, false],
]);

test('keeps the line breaks of a heading for desktop and escapes its text', function () {
    Setting::factory()->create(['key' => 'about_page', 'value' => [
        'numbers_heading' => ['en' => "Scale you can\nrely on <b>always</b>."],
    ]]);
    Statistic::factory()->create();

    $this->get(route('en.about'))
        ->assertOk()
        ->assertSee('Scale you can<br class="max-lg:hidden"> rely on &lt;b&gt;always&lt;/b&gt;.', false);
});

test('fills the grey words of the mission with white on scroll', function () {
    Setting::factory()->create(['key' => 'about_page', 'value' => [
        'mission_quote' => ['en' => 'To make logistics simple —'],
        'mission_quote_muted' => ['en' => 'so clients can grow.'],
    ]]);

    $this->get(route('en.about'))
        ->assertOk()
        ->assertSeeText('“To make logistics simple — so clients can grow.”')
        ->assertSee('lit: 5,', false)
        ->assertSee('Math.round(progress * 9)', false)
        ->assertSee('<span x-bind:class="{ \'text-white\': 5 < lit }" class="transition-colors duration-300">so</span>', false);
});

test('breaks a Cyrillic heading only where a line break was typed', function () {
    Setting::factory()->create(['key' => 'about_page', 'value' => [
        'milestones_heading' => ['en' => 'Milestones', 'ru' => "Вехи, которые\nсформировали EGS."],
        'milestones' => [['year' => '2014', 'title' => ['en' => 'Company founded']]],
    ]]);

    $this->get(localized_route('about', locale: 'ru'))
        ->assertOk()
        ->assertSee('Вехи, которые<br class="max-lg:hidden"> сформировали EGS.', false);
});

test('renders the page texts in the language of the URL', function () {
    Setting::factory()->create(['key' => 'about_page', 'value' => [
        'title' => ['en' => 'About EGS Group', 'ru' => 'О компании EGS Group'],
        'values' => [['title' => ['en' => 'Reliability', 'ru' => 'Надёжность'], 'text' => ['en' => 'Text']]],
        'mission_quote' => ['en' => 'Mission', 'ru' => 'Миссия'],
    ]]);

    $this->get(localized_route('about', locale: 'ru'))
        ->assertOk()
        ->assertSeeText('О компании EGS Group')
        ->assertSeeText('Надёжность')
        ->assertDontSeeText('Reliability');
});
