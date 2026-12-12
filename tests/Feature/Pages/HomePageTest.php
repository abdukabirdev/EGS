<?php

use App\Enums\BrandLogoStyle;
use App\Enums\ButtonStyle;
use App\Enums\HeroStyle;
use App\Models\Advantage;
use App\Models\Brand;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Solution;
use App\Models\Statistic;
use App\Models\Testimonial;
use Illuminate\Support\Str;

test('renders the content managed in the admin panel', function () {
    Setting::factory()->create(['key' => 'hero', 'value' => ['title' => ['en' => 'Global cargo transportation']]]);
    Statistic::factory()->create(['label' => ['en' => 'Clients Served'], 'value' => '640+']);
    Solution::factory()->create(['title' => ['en' => 'Road Freight']]);
    Advantage::factory()->create(['title' => ['en' => 'International experience']]);
    Testimonial::factory()->create(['author_name' => 'Alex Morgan']);
    Post::factory()->create(['title' => ['en' => 'Why Central Asia is becoming a key logistics corridor']]);

    $this->get(route('en.home'))
        ->assertOk()
        ->assertSeeText('Global cargo transportation')
        ->assertSeeText('Clients Served')
        ->assertSeeText('640+')
        ->assertSeeText('Road Freight')
        ->assertSeeText('International experience')
        ->assertSeeText('Alex Morgan')
        ->assertSeeText('Why Central Asia is becoming a key logistics corridor');
});

test('opens the photo animation with the photo and the video of the Earth until another first screen is chosen', function () {
    Setting::factory()->create(['key' => 'hero', 'value' => [
        'title' => ['en' => 'International freight to and from Uzbekistan'],
        'text' => ['en' => 'No borders, only solutions.'],
        'video' => 'site/hero.mp4',
    ]]);

    expect(HeroStyle::current())->toBe(HeroStyle::Film);

    $this->get(route('en.home'))
        ->assertOk()
        ->assertSee('x-data="heroCrane"', false)
        ->assertSee('data-story="film"', false)
        ->assertSee('data-photos="'.asset('images/hero').'"', false)
        ->assertSee('x-ref="warp"', false)
        ->assertSee('x-ref="odometer"', false)
        ->assertSee('<h1 id="hero-title"', false)
        ->assertSeeText('International freight to and from Uzbekistan')
        ->assertSeeText('No borders, only solutions.')
        ->assertSee('<canvas x-ref="canvas"', false)
        ->assertSee('x-ref="wordmark"', false)
        ->assertSee('x-ref="earth"', false)
        ->assertSee('images/hero-earth.jpg', false)
        ->assertSee('site/hero.mp4', false)
        ->assertSee('toggleSound()', false);
});

test('tells the services of sea, rail, road, air and the arrival in Tashkent beside the steps of the film', function () {
    $ocean = Solution::factory()->create([
        'slug' => 'ocean-freight',
        'title' => ['en' => 'Ocean Freight'],
        'summary' => ['en' => 'FCL and LCL via the ports.'],
        'transit_time' => ['en' => '30–45 days'],
        'best_for' => ['en' => 'Large volumes'],
    ]);
    Solution::factory()->create(['slug' => 'road-freight', 'title' => ['en' => 'Road Freight']]);
    Solution::factory()->create(['slug' => 'air-freight', 'title' => ['en' => 'Air Freight']]);
    Solution::factory()->create(['slug' => 'customs-clearance', 'title' => ['en' => 'Customs Clearance'], 'transit_time' => ['en' => '1–2 working days']]);
    Solution::factory()->create(['slug' => 'rail-freight', 'title' => ['en' => 'Rail Freight'], 'is_active' => false]);
    Solution::factory()->create([
        'slug' => 'multimodal-logistics',
        'title' => ['en' => 'Multimodal Logistics'],
        'summary' => ['en' => 'One contract, one manager and one price.'],
    ]);

    $response = $this->get(route('en.home'))
        ->assertOk()
        ->assertSeeInOrder([
            'x-ref="step0"', '01 / 05 · Ocean', 'Ocean Freight', 'Transit time', '30–45 days',
            'x-ref="step1"', '02 / 05 · Rail',
            'x-ref="step2"', 'Road Freight',
            'x-ref="step3"', 'Air Freight',
            'x-ref="step4"', '05 / 05 · Tashkent', 'Customs Clearance', 'Clearance time', '1–2 working days',
            'x-ref="rail"', 'x-ref="finale"', 'Multimodal Logistics', 'Get a quote for your route within 2 working hours.', 'One contract, one manager and one price.',
        ], false);

    $content = $response->getContent();
    $rail = Str::betweenFirst($content, '02 / 05 · Rail', 'x-ref="step2"');
    $sea = Str::betweenFirst($content, '01 / 05 · Ocean', 'x-ref="step1"');

    expect($sea)->toContain('href="'.route('en.solutions.show', $ocean).'"')
        ->and($sea)->not->toContain('FCL and LCL via the ports.')
        ->and($sea)->not->toContain('Large volumes')
        ->and($rail)->not->toContain('Rail Freight')
        ->and($rail)->not->toContain('href=');
});

test('names the port as the second step of the 3D animation, which has no train', function () {
    Setting::factory()->create(['key' => 'appearance', 'value' => ['hero_style' => HeroStyle::Animation->value]]);

    $this->get(route('en.home'))
        ->assertOk()
        ->assertSeeInOrder(['x-ref="step1"', '02 / 05 · Port', 'x-ref="step2"'], false)
        ->assertDontSee('02 / 05 · Rail');
});

test('plays the hero background video uploaded in the admin panel', function () {
    Setting::factory()->create(['key' => 'appearance', 'value' => ['hero_style' => HeroStyle::Globe->value]]);

    $this->get(route('en.home'))->assertDontSee('toggleSound()', false);

    Setting::factory()->create(['key' => 'hero', 'value' => ['title' => ['en' => 'Hero'], 'video' => 'site/hero.mp4']]);

    $this->get(route('en.home'))
        ->assertOk()
        ->assertSee('<video', false)
        ->assertSee('site/hero.mp4', false)
        ->assertSee('toggleSound()', false)
        ->assertSee('Turn sound on')
        ->assertSee('preload="none"', false)
        ->assertSee('if (this.reducedMotion || this.saveData)', false)
        ->assertSee("window.addEventListener('load', () => this.play(), { once: true })", false);
});

test('splits the about heading into words that fill with colour on scroll', function () {
    Setting::factory()->create(['key' => 'about', 'value' => [
        'heading' => ['en' => 'EGS connects businesses.'],
        'heading_muted' => ['en' => 'We make logistics simple.'],
    ]]);

    $this->get(route('en.home'))
        ->assertOk()
        ->assertSeeText('EGS connects businesses. We make logistics simple.')
        ->assertSee('lit: 3,', false)
        ->assertSee('Math.round(progress * 7)', false)
        ->assertSee('<span x-bind:class="{ \'text-heading\': 2 < lit }" class="transition-colors duration-300 text-heading">businesses.</span>', false)
        ->assertSee('<span x-bind:class="{ \'text-heading\': 3 < lit }" class="transition-colors duration-300">We</span>', false);
});

test('sets the muted part of the about heading on its own smaller line', function () {
    Setting::factory()->create(['key' => 'about', 'value' => [
        'heading' => ['en' => 'EGS connects businesses.'],
        'heading_muted' => ['en' => 'We make logistics simple.'],
    ]]);

    $this->get(route('en.home'))
        ->assertOk()
        ->assertSeeInOrder(['duration-300 text-heading">businesses.</span>', '<span class="mt-4 block text-2xl', '>We</span>', '>simple.</span>', '</span>', '</h2>'], false);
});

test('renders the request a quote buttons as tactical buttons with corner brackets by default', function () {
    $this->get(route('en.home'))
        ->assertOk()
        ->assertSee('href="'.route('en.quote').'"', false)
        ->assertSee('x-data="tacticalButton"', false)
        ->assertSee(' tactical-button ', false)
        ->assertSee('data-tactical-corner="top-left"', false)
        ->assertSee('data-tactical-corner="bottom-right"', false)
        ->assertSee('<span data-tactical-label>', false)
        ->assertDontSee('x-data="fluidGlass"', false);
});

test('renders the buttons as fluid glass when that style is chosen in the admin panel', function () {
    Setting::factory()->create(['key' => 'appearance', 'value' => ['button_style' => ButtonStyle::FluidGlass->value]]);

    $this->get(route('en.home'))
        ->assertOk()
        ->assertSee('href="'.route('en.quote').'"', false)
        ->assertSee('x-data="fluidGlass"', false)
        ->assertSee('x-ref="fluidGlass"', false)
        ->assertSee(' fluid-glass ', false)
        ->assertDontSee('x-data="tacticalButton"', false)
        ->assertDontSee('data-tactical-corner', false);
});

test('renders plain rounded buttons when the classic style is chosen in the admin panel', function () {
    Setting::factory()->create(['key' => 'appearance', 'value' => ['button_style' => ButtonStyle::Classic->value]]);

    $this->get(route('en.home'))
        ->assertOk()
        ->assertSee('href="'.route('en.quote').'"', false)
        ->assertSee('font-medium transition rounded-xl px-6 py-4', false)
        ->assertDontSee('x-data="tacticalButton"', false)
        ->assertDontSee('x-data="fluidGlass"', false)
        ->assertDontSee('data-tactical-corner', false);
});

test('keeps the hero in place while the rest of the page scrolls over it', function () {
    Setting::factory()->create(['key' => 'appearance', 'value' => ['hero_style' => HeroStyle::Globe->value]]);

    $this->get(route('en.home'))
        ->assertOk()
        ->assertSee('sticky top-[min(0px,calc(100svh_-_var(--hero-height)))]', false)
        ->assertSee('relative z-10 bg-white', false)
        ->assertSee('relative h-auto w-[72%] shrink-0 md:absolute md:bottom-10 md:left-0', false);
});

test('shows the logo in the home header only once the page covers the wordmark of the hero', function () {
    Setting::factory()->create(['key' => 'appearance', 'value' => ['hero_style' => HeroStyle::Globe->value]]);

    $this->get(route('en.home'))
        ->assertOk()
        ->assertDontSee('justify-self-start text-heading', false)
        ->assertDontSee('wordmark-enter', false)
        ->assertSee("x-bind:class=\"{ 'invisible opacity-0': ! heroLogoCovered }\"", false)
        ->assertSee('data-hero-logo', false)
        ->assertSee('data-hero-cover', false);

    $this->get(route('en.about'))
        ->assertOk()
        ->assertSee('justify-self-start text-heading', false);
});

test('lists the numbered pages with a short note in the menu', function () {
    $this->get(route('en.home'))
        ->assertOk()
        ->assertSeeTextInOrder(['01', 'Home', 'Overview', '02', 'About', 'Company', '03', 'Solutions', 'Services', '04', 'Vacancies', 'candidate.websol.uz', '05', 'News', 'Journal', '06', 'Contacts', 'Get in touch']);
});

test('links the careers site as vacancies in the menu and the footer', function () {
    $this->get(route('en.home'))
        ->assertOk()
        ->assertSee('href="https://candidate.websol.uz/" target="_blank" rel="noopener"', false);

    Setting::factory()->create(['key' => 'contacts', 'value' => ['vacancies_url' => 'https://jobs.example.com/']]);

    $this->get(route('en.home'))
        ->assertOk()
        ->assertSee('href="https://jobs.example.com/"', false)
        ->assertDontSee('candidate.websol.uz', false);
});

test('plays the earth video behind the footer only while it is on screen', function () {
    $this->get(route('en.home'))
        ->assertOk()
        ->assertSee('videos/footer-earth.mp4', false)
        ->assertSee('x-intersect:leave="$refs.video.pause()"', false)
        ->assertSee('images/footer-earth.jpg', false);
});

test('shows the company details in the footer', function () {
    Setting::factory()->create(['key' => 'company', 'value' => [
        'tagline' => ['en' => 'International logistics & freight forwarding'],
        'address' => ['en' => 'Head office — Uzbekistan, Tashkent'],
    ]]);
    Setting::factory()->create(['key' => 'contacts', 'value' => [
        'sales_email' => 'sales@egsgroup.com',
        'careers_email' => 'hr@egsgroup.com',
    ]]);

    $this->get(route('en.home'))
        ->assertOk()
        ->assertSeeText('International logistics & freight forwarding')
        ->assertSeeText('Head office — Uzbekistan, Tashkent')
        ->assertSee('mailto:sales@egsgroup.com', false)
        ->assertSee('mailto:hr@egsgroup.com', false);
});

test('translates the notes of the menu', function () {
    $this->get('/')
        ->assertOk()
        ->assertSeeTextInOrder(['Обзор', 'Услуги', 'Вакансии', 'Журнал']);
});

test('does not render content hidden in the admin panel', function () {
    Statistic::factory()->inactive()->create(['label' => ['en' => 'Hidden statistic']]);
    Solution::factory()->inactive()->create(['title' => ['en' => 'Hidden solution']]);
    Advantage::factory()->inactive()->create(['title' => ['en' => 'Hidden advantage']]);
    Testimonial::factory()->inactive()->create(['author_name' => 'Hidden Author']);

    $this->get(route('en.home'))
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

    $this->get(route('en.home'))
        ->assertOk()
        ->assertSeeTextInOrder(['Recent post three', 'Recent post two', 'Recent post one'])
        ->assertDontSeeText('Oldest post')
        ->assertDontSeeText('Draft post')
        ->assertDontSeeText('Scheduled post');
});

test('renders content in the language of the URL', function () {
    Solution::factory()->create(['title' => ['en' => 'Road Freight', 'ru' => 'Автоперевозки', 'uz' => 'Avtomobil tashuvi']]);

    $this->get(localized_route('home', locale: 'ru'))
        ->assertOk()
        ->assertSeeText('Автоперевозки')
        ->assertSeeText('Наши услуги')
        ->assertDontSeeText('Road Freight');
});

test('falls back to English when a translation is missing', function () {
    Solution::factory()->create(['title' => ['en' => 'Rail Freight', 'uz' => '']]);

    $this->get(localized_route('home', locale: 'uz'))
        ->assertOk()
        ->assertSeeText('Rail Freight');
});

test('scrolls the brands strip at the same pace however many logos there are', function () {
    Brand::factory()->count(12)->create();

    $this->get(route('en.home'))
        ->assertOk()
        ->assertSee('x-data="brandMarquee(36)"', false);
});

test('shows the trusted brands in their own colours until grey logos are chosen in the admin panel', function () {
    Brand::factory()->create();

    $this->get(route('en.home'))
        ->assertOk()
        ->assertSee('x-data="brandMarquee(', false)
        ->assertDontSee('grayscale', false);

    Setting::factory()->create(['key' => 'appearance', 'value' => ['brand_logo_style' => BrandLogoStyle::Grey->value]]);

    $this->get(route('en.home'))
        ->assertOk()
        ->assertSee('opacity-60 grayscale transition duration-300 hover:opacity-100 hover:grayscale-0', false);
});
