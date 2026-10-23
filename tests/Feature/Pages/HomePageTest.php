<?php

use App\Models\Advantage;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Solution;
use App\Models\Statistic;
use App\Models\Testimonial;

test('renders the content managed in the admin panel', function () {
    Setting::factory()->create(['key' => 'hero', 'value' => ['title' => ['en' => 'Global cargo transportation']]]);
    Statistic::factory()->create(['label' => ['en' => 'Clients Served'], 'value' => '640+']);
    Solution::factory()->create(['title' => ['en' => 'Road Freight']]);
    Advantage::factory()->create(['title' => ['en' => 'International experience']]);
    Testimonial::factory()->create(['author_name' => 'Alex Morgan']);
    Post::factory()->create(['title' => ['en' => 'Why Central Asia is becoming a key logistics corridor']]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSeeText('Global cargo transportation')
        ->assertSeeText('Clients Served')
        ->assertSeeText('640+')
        ->assertSeeText('Road Freight')
        ->assertSeeText('International experience')
        ->assertSeeText('Alex Morgan')
        ->assertSeeText('Why Central Asia is becoming a key logistics corridor');
});

test('plays the hero background video uploaded in the admin panel', function () {
    $this->get(route('home'))->assertDontSee('<video', false);

    Setting::factory()->create(['key' => 'hero', 'value' => ['title' => ['en' => 'Hero'], 'video' => 'site/hero.mp4']]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('<video', false)
        ->assertSee('site/hero.mp4', false)
        ->assertSee('toggleSound()', false)
        ->assertSee('Turn sound on');
});

test('splits the about heading into words that fill with colour on scroll', function () {
    Setting::factory()->create(['key' => 'about', 'value' => [
        'heading' => ['en' => 'EGS connects businesses.'],
        'heading_muted' => ['en' => 'We make logistics simple.'],
    ]]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSeeText('EGS connects businesses. We make logistics simple.')
        ->assertSee('lit: 3,', false)
        ->assertSee('Math.round(progress * 7)', false)
        ->assertSee('<span x-bind:class="{ \'text-ink\': 2 < lit }" class="transition-colors duration-300 text-ink">businesses.</span>', false)
        ->assertSee('<span x-bind:class="{ \'text-ink\': 3 < lit }" class="transition-colors duration-300">We</span>', false);
});

test('shows the company details and contacts in the menu', function () {
    Setting::factory()->create(['key' => 'company', 'value' => [
        'tagline' => ['en' => 'International logistics & freight forwarding'],
        'address' => ['en' => 'Head office — Uzbekistan, Tashkent'],
    ]]);
    Setting::factory()->create(['key' => 'contacts', 'value' => [
        'office_phone' => '+998 71 200 00 00',
        'sales_email' => 'sales@egsgroup.com',
        'careers_email' => 'hr@egsgroup.com',
        'account_url' => 'https://my.egsgroup.com',
        'telegram' => 'https://t.me/egsgroup',
    ]]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSeeText('International logistics & freight forwarding')
        ->assertSeeText('Head office — Uzbekistan, Tashkent')
        ->assertSee('tel:+998712000000', false)
        ->assertSee('mailto:sales@egsgroup.com', false)
        ->assertSee('mailto:hr@egsgroup.com', false)
        ->assertSee('href="https://my.egsgroup.com"', false)
        ->assertSee('href="https://t.me/egsgroup"', false);
});

test('does not render content hidden in the admin panel', function () {
    Statistic::factory()->inactive()->create(['label' => ['en' => 'Hidden statistic']]);
    Solution::factory()->inactive()->create(['title' => ['en' => 'Hidden solution']]);
    Advantage::factory()->inactive()->create(['title' => ['en' => 'Hidden advantage']]);
    Testimonial::factory()->inactive()->create(['author_name' => 'Hidden Author']);

    $this->get(route('home'))
        ->assertOk()
        ->assertDontSeeText('Hidden statistic')
        ->assertDontSeeText('Hidden solution')
        ->assertDontSeeText('Hidden advantage')
        ->assertDontSeeText('Hidden Author');
});

test('shows only the three latest published posts', function () {
    Post::factory()->draft()->create(['title' => ['en' => 'Draft post']]);
    Post::factory()->scheduled()->create(['title' => ['en' => 'Scheduled post']]);
    Post::factory()->create(['title' => ['en' => 'Oldest post'], 'published_at' => now()->subDays(10)]);
    Post::factory()->count(3)->sequence(
        ['title' => ['en' => 'Recent post one'], 'published_at' => now()->subDays(3)],
        ['title' => ['en' => 'Recent post two'], 'published_at' => now()->subDays(2)],
        ['title' => ['en' => 'Recent post three'], 'published_at' => now()->subDay()],
    )->create();

    $this->get(route('home'))
        ->assertOk()
        ->assertSeeTextInOrder(['Recent post three', 'Recent post two', 'Recent post one'])
        ->assertDontSeeText('Oldest post')
        ->assertDontSeeText('Draft post')
        ->assertDontSeeText('Scheduled post');
});

test('renders content in the language chosen by the visitor', function () {
    Solution::factory()->create(['title' => ['en' => 'Road Freight', 'ru' => 'Автоперевозки', 'uz' => 'Avtomobil tashuvi']]);

    $this->withSession(['locale' => 'ru'])
        ->get(route('home'))
        ->assertOk()
        ->assertSeeText('Автоперевозки')
        ->assertSeeText('Наши услуги')
        ->assertDontSeeText('Road Freight');
});

test('falls back to English when a translation is missing', function () {
    Solution::factory()->create(['title' => ['en' => 'Rail Freight', 'uz' => '']]);

    $this->withSession(['locale' => 'uz'])
        ->get(route('home'))
        ->assertOk()
        ->assertSeeText('Rail Freight');
});
