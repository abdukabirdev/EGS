<?php

use App\Models\Setting;
use App\Models\Solution;

test('shows the two-step form next to the next steps and the phone', function () {
    Setting::factory()->create(['key' => 'quote_page', 'value' => [
        'title' => ['en' => 'Get a shipping quote'],
        'steps' => [['title' => ['en' => 'We review your request'], 'text' => ['en' => 'A manager checks the route.']]],
        'trust' => [['value' => '640+', 'label' => ['en' => 'clients served']]],
    ]]);
    Setting::factory()->create(['key' => 'contacts', 'value' => ['office_phone' => '+998 71 200 00 00']]);

    $this->get(route('en.quote'))
        ->assertOk()
        ->assertSeeText('Get a shipping quote')
        ->assertSeeLivewire('quote-request-form')
        ->assertSeeText('Where and what are we shipping?')
        ->assertSeeText('We review your request')
        ->assertSeeTextInOrder(['640+', 'clients served'])
        ->assertSeeText('+998 71 200 00 00');
});

test('passes the route and the service of the link on to the form', function () {
    $solution = Solution::factory()->create(['slug' => 'road-freight']);

    $this->get(route('en.quote', ['from' => 'Turkey', 'to' => 'Uzbekistan', 'service' => 'road-freight']))
        ->assertOk()
        ->assertSee('&quot;originCountry&quot;:&quot;TR&quot;', false)
        ->assertSee('&quot;destinationCountry&quot;:&quot;UZ&quot;', false)
        ->assertSee("&quot;solutionId&quot;:{$solution->id}", false);
});

test('is linked from the request buttons of the site', function () {
    $this->get(route('en.home'))
        ->assertOk()
        ->assertSee('href="'.route('en.quote').'"', false);
});

test('ignores route parameters of the link that are not plain text', function () {
    $this->get('/request-a-quote?from[]=Turkey&to[]=x&service[]=road-freight')
        ->assertOk()
        ->assertSee('&quot;originCountry&quot;:&quot;&quot;', false);
});
