<?php

use App\Models\Setting;

test('sends the old vacancies page to the careers site in every language', function (string $url) {
    $this->get($url)->assertRedirect('https://candidate.websol.uz/');
})->with([
    'english' => '/vacancies',
    'russian' => '/ru/vacancies',
    'uzbek' => '/uz/vacancies',
]);

test('sends the old vacancies page to the careers site set in the admin panel', function () {
    Setting::factory()->create(['key' => 'contacts', 'value' => ['vacancies_url' => 'https://jobs.example.com/']]);

    $this->get(route('ru.vacancies'))->assertRedirect('https://jobs.example.com/');
});

test('links no page of the website to the old vacancies page', function (string $route) {
    $this->get(route($route))
        ->assertOk()
        ->assertDontSee(url('/vacancies'), false)
        ->assertDontSee(url('/ru/vacancies'), false);
})->with(['home', 'ru.home', 'about', 'team', 'ru.team', 'contacts']);
