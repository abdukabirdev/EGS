<?php

use App\Enums\TransportMode;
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
        ->assertSee(e(route('quote', ['service' => 'road-freight'])), false);
});

test('returns not found for a service that is not in the catalog', function () {
    $solution = Solution::factory()->homeOnly()->create(['slug' => 'multimodal-logistics']);

    $this->get(route('solutions.show', $solution))->assertNotFound();
    $this->get('/solutions/unknown-service')->assertNotFound();
});
