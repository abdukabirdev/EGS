<?php

use App\Models\Office;
use App\Models\Setting;

test('shows the head office contacts and the form', function () {
    Setting::factory()->create(['key' => 'contacts', 'value' => [
        'office_phone' => '+998 71 200 00 00',
        'office_email' => 'info@egsgroup.uz',
        'telegram' => 'https://t.me/egsgroup',
    ]]);
    Setting::factory()->create(['key' => 'company', 'value' => [
        'office_address' => ['en' => 'Tashkent, Amir Temur Ave. 107B'],
        'working_hours' => ['en' => 'Mon–Sat, 09:00–18:00'],
    ]]);

    $this->get(route('en.contacts'))
        ->assertOk()
        ->assertSee('href="tel:+998712000000"', false)
        ->assertSee('href="mailto:info@egsgroup.uz"', false)
        ->assertSeeText('Tashkent, Amir Temur Ave. 107B')
        ->assertSeeText('Mon–Sat, 09:00–18:00')
        ->assertSee('href="https://t.me/egsgroup"', false)
        ->assertSeeLivewire('contact-form');
});

test('lists the active offices with the head office first and their maps', function () {
    Office::factory()->create(['city' => ['en' => 'Dubai'], 'latitude' => 25.1857, 'longitude' => 55.2797, 'sort_order' => 0]);
    Office::factory()->headOffice()->create(['city' => ['en' => 'Tashkent'], 'sort_order' => 5]);
    Office::factory()->inactive()->create(['city' => ['en' => 'Closed office']]);

    $this->get(route('en.contacts'))
        ->assertOk()
        ->assertSeeTextInOrder(['Tashkent', 'Dubai'])
        ->assertSeeText('Head office')
        ->assertSee('https://maps.google.com/maps?q=25.1857000%2C55.2797000', false)
        ->assertDontSeeText('Closed office');
});
