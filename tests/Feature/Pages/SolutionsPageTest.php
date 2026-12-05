<?php

use App\Enums\TransportMode;
use App\Models\Direction;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Setting;
use App\Models\ShippingRoute;
use App\Models\Solution;

test('lists the services of the catalog with links to their pages', function () {
    $solution = Solution::factory()->create(['title' => ['en' => 'Road Freight'], 'slug' => 'road-freight', 'transit_time' => ['en' => '5–14 days']]);
    Solution::factory()->homeOnly()->create(['title' => ['en' => 'Multimodal Logistics']]);
    Solution::factory()->inactive()->create(['title' => ['en' => 'Hidden Freight']]);

    $this->get(route('en.solutions.index'))
        ->assertOk()
        ->assertSeeText('Road Freight')
        ->assertSeeText('5–14 days')
        ->assertSee(route('en.solutions.show', $solution), false)
        ->assertSeeText('1 service')
        ->assertDontSeeText('Multimodal Logistics')
        ->assertDontSeeText('Hidden Freight');
});

test('shows the steps and the regular routes with a link to a pre-filled quote', function () {
    Setting::factory()->create(['key' => 'solutions_page', 'value' => [
        'steps' => [['title' => ['en' => 'Send a request'], 'text' => ['en' => 'Tell us the route.']]],
    ]]);
    ShippingRoute::factory()->create([
        'origin' => ['en' => 'China'],
        'destination' => ['en' => 'Uzbekistan'],
        'transport_modes' => [TransportMode::Road, TransportMode::Rail],
    ]);
    ShippingRoute::factory()->inactive()->create(['origin' => ['en' => 'Hidden origin']]);

    $this->get(route('en.solutions.index'))
        ->assertOk()
        ->assertSeeText('Send a request')
        ->assertSeeTextInOrder(['China', 'Uzbekistan', 'Road', 'Rail'])
        ->assertSee(e(route('en.quote', ['from' => 'China', 'to' => 'Uzbekistan'])), false)
        ->assertDontSeeText('Hidden origin');
});

test('shows who is responsible for the cargo at every stage, and hides the block without stages', function () {
    $setting = Setting::factory()->create(['key' => 'solutions_page', 'value' => [
        'responsibility_heading' => ['ru' => 'Кто отвечает за груз на каждом этапе'],
        'responsibility' => [[
            'stage' => ['ru' => 'Забор груза у поставщика'],
            'performer' => ['ru' => 'Перевозчик, которого подбирает EGS Group'],
            'egs_role' => ['ru' => 'Подача машины в срок'],
        ]],
    ]]);

    $this->get(route('solutions.index'))
        ->assertOk()
        ->assertSeeTextInOrder(['Кто отвечает за груз на каждом этапе', '01', 'Забор груза у поставщика', 'Кто выполняет', 'Перевозчик, которого подбирает EGS Group', 'За что отвечает EGS Group', 'Подача машины в срок']);

    $setting->update(['value' => ['responsibility_heading' => ['ru' => 'Кто отвечает за груз на каждом этапе']]]);

    $this->get(route('solutions.index'))->assertOk()->assertDontSeeText('Кто отвечает за груз на каждом этапе');
});

test('shows a service page with its facts, advantages and the quick quote form', function () {
    $solution = Solution::factory()->create([
        'title' => ['en' => 'Road Freight'],
        'slug' => 'road-freight',
        'overview_body' => ['en' => "First paragraph.\n\nSecond paragraph."],
        'facts' => [['label' => ['en' => 'Coverage'], 'value' => ['en' => '30+ countries']]],
        'advantages' => [['icon' => 'bolt', 'title' => ['en' => 'Fast delivery'], 'text' => ['en' => 'Express lines.']]],
    ]);
    Solution::factory()->create(['title' => ['en' => 'Air Freight']]);

    $this->get(route('en.solutions.show', $solution))
        ->assertOk()
        ->assertSeeText('Road Freight')
        ->assertSee('<p>First paragraph.</p>', false)
        ->assertSee('<p>Second paragraph.</p>', false)
        ->assertSeeTextInOrder(['Coverage', '30+ countries'])
        ->assertSeeText('Fast delivery')
        ->assertSeeText('Air Freight')
        ->assertSeeLivewire('quick-quote-form')
        ->assertSee(e(route('en.quote', ['service' => 'road-freight'])), false);
});

test('splits a long overview into the opening next to the photo and sections with subheadings, and links the directions', function () {
    $solution = Solution::factory()->create([
        'overview_body' => ['en' => "Opening paragraph.\n\n## Routes and transit times\n\nFrom China in 10 days.\n\n## Documents\n\nCMR and invoice."],
    ]);
    $china = Direction::factory()->create(['title' => ['en' => 'Freight from China to Uzbekistan']]);
    $hidden = Direction::factory()->inactive()->create();

    $this->get(route('en.solutions.show', $solution))
        ->assertOk()
        ->assertSeeInOrder(['<p>Opening paragraph.</p>', 'Routes and transit times</h3>', '<p>From China in 10 days.</p>', 'Documents</h3>'], false)
        ->assertDontSee('## ', false)
        ->assertSee(route('en.directions.show', $china), false)
        ->assertSeeText('Freight from China to Uzbekistan')
        ->assertDontSee(route('en.directions.show', $hidden), false);
});

test('returns not found for a service that is not in the catalog', function () {
    $solution = Solution::factory()->homeOnly()->create(['slug' => 'multimodal-logistics']);

    $this->get(route('en.solutions.show', $solution))->assertNotFound();
    $this->get('/solutions/unknown-service')->assertNotFound();
});

test('links the latest published guides from the service and direction pages', function () {
    $guides = PostCategory::factory()->create(['slug' => PostCategory::GUIDES]);
    Post::factory()->for($guides, 'category')->create(['title' => ['en' => 'Oldest guide'], 'published_at' => now()->subDays(10)]);
    foreach (['Guide one', 'Guide two', 'Guide three'] as $index => $title) {
        Post::factory()->for($guides, 'category')->create(['title' => ['en' => $title], 'published_at' => now()->subDays($index + 1)]);
    }
    Post::factory()->for($guides, 'category')->draft()->create(['title' => ['en' => 'Draft guide']]);
    Post::factory()->create(['title' => ['en' => 'Company news story']]);

    $solution = Solution::factory()->create();
    $direction = Direction::factory()->create();

    foreach ([route('en.solutions.show', $solution), route('en.directions.show', $direction)] as $url) {
        $this->get($url)
            ->assertOk()
            ->assertSeeText('Read before you ship.')
            ->assertSeeTextInOrder(['Guide one', 'Guide two', 'Guide three'])
            ->assertSee(e(route('en.news.index', ['category' => PostCategory::GUIDES])), false)
            ->assertDontSeeText('Oldest guide')
            ->assertDontSeeText('Draft guide')
            ->assertDontSeeText('Company news story');
    }
});
