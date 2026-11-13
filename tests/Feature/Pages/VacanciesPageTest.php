<?php

use App\Models\Department;
use App\Models\Setting;
use App\Models\Vacancy;

test('lists the open positions with their department filter and application link', function () {
    $sales = Department::factory()->create(['name' => ['en' => 'Sales'], 'slug' => 'sales']);
    Vacancy::factory()->for($sales)->create([
        'title' => ['en' => 'Sales Manager'],
        'location' => ['en' => 'Tashkent'],
        'apply_url' => 'https://hh.uz/vacancy/123',
    ]);
    Vacancy::factory()->inactive()->create(['title' => ['en' => 'Closed position']]);

    $this->get(route('vacancies'))
        ->assertOk()
        ->assertSeeText('Sales Manager')
        ->assertSeeText('Tashkent')
        ->assertSee('href="https://hh.uz/vacancy/123"', false)
        ->assertSeeText('1 open position')
        ->assertSee("active === 'sales'", false)
        ->assertDontSeeText('Closed position')
        ->assertDontSeeText('No open positions right now');
});

test('invites to send a CV when there are no open positions', function () {
    Setting::factory()->create(['key' => 'vacancies_page', 'value' => [
        'empty_heading' => ['en' => 'No open positions right now'],
        'cv_url' => 'https://hh.uz/employer/1',
    ]]);

    $this->get(route('vacancies'))
        ->assertOk()
        ->assertSeeText('No open positions right now')
        ->assertSee('href="https://hh.uz/employer/1"', false);
});

test('links all the vacancies on the careers site', function () {
    $this->get(route('vacancies'))
        ->assertOk()
        ->assertSeeText('All vacancies')
        ->assertSee('href="https://candidate.websol.uz/"', false);
});
