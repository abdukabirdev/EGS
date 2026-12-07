<?php

use App\Models\Advantage;
use App\Models\Brand;
use App\Models\Setting;
use App\Models\Solution;
use App\Models\Statistic;
use App\Models\Testimonial;
use Database\Seeders\HomePageSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

test('can be run again without duplicating the home page content', function () {
    $this->seed(HomePageSeeder::class);
    $this->seed(HomePageSeeder::class);

    expect(Statistic::query()->count())->toBe(5)
        ->and(Solution::query()->count())->toBe(6)
        ->and(Brand::query()->count())->toBe(36)
        ->and(Advantage::query()->count())->toBe(3)
        ->and(Testimonial::query()->count())->toBe(3);
});

test('adds the clients figure for the facts page only, next to the top-3 claim', function () {
    $this->seed(HomePageSeeder::class);

    $clients = Statistic::query()->where('label->en', 'Clients')->sole();

    expect($clients->value)->toBe("100\u{a0}000+")
        ->and($clients)->show_on_home->toBeFalse()
        ->show_on_about->toBeFalse()
        ->and($clients->translate('caption', 'ru'))->toContain('ТОП-3');
});

test('keeps the texts edited in the admin panel and only adds missing keys', function () {
    Setting::factory()->create(['key' => 'hero', 'value' => ['title' => ['en' => 'Edited title']]]);
    Setting::factory()->create(['key' => 'contacts', 'value' => ['email' => 'office@egsgroup.com']]);

    $this->seed(HomePageSeeder::class);

    expect(Setting::group('hero')['title'])->toMatchArray(['en' => 'Edited title', 'ru' => 'EASTLINE GENERAL SERVICES GROUP'])
        ->and(Setting::group('contacts'))->toMatchArray(['email' => 'office@egsgroup.com', 'phone' => '+998 94 660 26 96']);
});

test('does not add demo records next to content created in the admin panel', function () {
    Solution::factory()->create(['title' => ['en' => 'Project cargo']]);

    $this->seed(HomePageSeeder::class);

    expect(Solution::query()->pluck('title')->pluck('en')->all())->toBe(['Project cargo']);
});

test('does not bring back demo records deleted in the admin panel', function () {
    $this->seed(HomePageSeeder::class);

    Brand::query()->first()->delete();

    $this->seed(HomePageSeeder::class);

    expect(Brand::query()->count())->toBe(35);
});

test('keeps the texts and images an admin cleared after the first seed', function () {
    $this->seed(HomePageSeeder::class);

    $hero = Setting::query()->where('key', 'hero')->sole();
    $hero->update(['value' => ['title' => ['en' => 'Edited title', 'ru' => null]] + $hero->value]);
    Solution::query()->where('slug', 'road-freight')->update(['image' => null]);

    $this->seed(HomePageSeeder::class);

    expect(Setting::group('hero')['title'])->toBe(['en' => 'Edited title', 'ru' => null])
        ->and(Solution::query()->where('slug', 'road-freight')->sole()->image)->toBeNull();
});

test('does not overwrite the images already on the public disk', function () {
    Storage::disk('public')->put('site/hero.mp4', 'edited video');

    $this->seed(HomePageSeeder::class);

    expect(Storage::disk('public')->get('site/hero.mp4'))->toBe('edited video');
});
