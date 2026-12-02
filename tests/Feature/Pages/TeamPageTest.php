<?php

use App\Models\Department;
use App\Models\Setting;
use App\Models\TeamMember;

test('groups the active employees by department with their counts', function () {
    $logistics = Department::factory()->create(['name' => ['en' => 'Logistics'], 'slug' => 'logistics', 'sort_order' => 2]);
    $finance = Department::factory()->create(['name' => ['en' => 'Finance'], 'slug' => 'finance', 'sort_order' => 1]);
    TeamMember::factory()->for($logistics)->create(['name' => 'Farrukh Aliev', 'position' => ['en' => 'Head of Logistics'], 'sort_order' => 1]);
    TeamMember::factory()->for($logistics)->create(['name' => 'Ivan Morozov', 'sort_order' => 2]);
    TeamMember::factory()->for($finance)->create(['name' => 'Oleg Kim']);
    TeamMember::factory()->for($finance)->inactive()->create(['name' => 'Former Accountant']);

    $this->get(route('en.team'))
        ->assertOk()
        ->assertSeeTextInOrder(['Finance', 'Oleg Kim', 'Logistics', 'Farrukh Aliev', 'Head of Logistics', 'Ivan Morozov'])
        ->assertSeeText('02 people')
        ->assertSeeText('01 person')
        ->assertDontSeeText('Former Accountant');
});

test('leaves out departments without anyone to show', function () {
    Department::factory()->create(['name' => ['en' => 'Empty department']]);

    $this->get(route('en.team'))
        ->assertOk()
        ->assertDontSeeText('Empty department');
});

test('shows the company life photos and the link to the careers site', function () {
    Setting::factory()->create(['key' => 'team_page', 'value' => [
        'life_heading' => ['en' => 'Life at EGS.'],
        'life_photos' => ['team-life/office.jpg', 'team-life/trip.jpg'],
        'join_heading' => ['en' => 'Want to join EGS Group?'],
    ]]);

    $this->get(route('en.team'))
        ->assertOk()
        ->assertSeeText('Life at EGS.')
        ->assertSee('team-life/office.jpg', false)
        ->assertSee('team-life/trip.jpg', false)
        ->assertSeeText('Want to join EGS Group?')
        ->assertSee('href="https://candidate.websol.uz/" target="_blank" rel="noopener"', false);
});
