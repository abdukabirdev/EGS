<?php

use App\Models\Setting;
use App\Support\Countries;

test('tells the way of the box in six sections', function () {
    $response = $this->get(route('multimodal'))
        ->assertOk()
        ->assertSeeTextInOrder(['Меняется всё, кроме груза', 'Фура', 'Контейнер', 'Вагон', 'Самолёт', 'Один договор']);

    expect(substr_count((string) $response->getContent(), '<section '))->toBe(6);
});

test('sends the route from the contract to the quote form with the multimodal service', function () {
    $this->get(route('multimodal'))
        ->assertSee('action="'.route('quote').'" method="get"', false)
        ->assertSee('<input type="hidden" name="service" value="multimodal-logistics">', false)
        ->assertSee('<select name="from" required>', false)
        ->assertSee('<select name="to" required>', false);
});

test('offers the countries by the names the quote form fills itself in from', function () {
    $this->get(route('multimodal'))->assertSeeInOrder(['<option>Узбекистан</option>', '<option>Китай</option>'], false);

    foreach (Countries::options('ru') as $code => $name) {
        expect(Countries::code($name))->toBe($code);
    }
});

test('shows the contacts from the admin panel', function () {
    Setting::factory()->create(['key' => 'contacts', 'value' => ['phone' => '+998 71 200 00 00', 'email' => 'hello@example.com']]);

    $this->get(route('multimodal'))
        ->assertSee('href="tel:+998712000000"', false)
        ->assertSee('href="mailto:hello@example.com"', false);
});

test('has every file the scene loads', function (string $file) {
    expect(public_path("multimodal/{$file}"))->toBeFile();
})->with([
    'container.glb', 'truck.glb', 'wagon.glb', 'plane.glb', 'cargo.glb',
    'container-ao.webp', 'truck-ao.webp', 'wagon-ao.webp', 'plane-ao.webp', 'rig-ao.webp', 'cargo-ao.webp',
    'container-side.webp', 'container-door.webp', 'container-ground.webp', 'truck-ground.webp', 'plane-ground.webp',
    'rail.webp', 'air.webp',
]);
