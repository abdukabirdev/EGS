<?php

use App\Models\Advantage;
use App\Models\Brand;
use App\Models\Post;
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

    expect(Statistic::query()->count())->toBe(3)
        ->and(Solution::query()->count())->toBe(5)
        ->and(Brand::query()->count())->toBe(4)
        ->and(Advantage::query()->count())->toBe(3)
        ->and(Testimonial::query()->count())->toBe(1)
        ->and(Post::query()->count())->toBe(3);
});

test('keeps the texts edited in the admin panel and only adds missing keys', function () {
    Setting::factory()->create(['key' => 'hero', 'value' => ['title' => ['en' => 'Edited title']]]);
    Setting::factory()->create(['key' => 'contacts', 'value' => ['email' => 'office@egsgroup.com']]);

    $this->seed(HomePageSeeder::class);

    expect(Setting::group('hero')['title'])->toMatchArray(['en' => 'Edited title', 'ru' => 'Международные грузоперевозки'])
        ->and(Setting::group('contacts'))->toMatchArray(['email' => 'office@egsgroup.com', 'phone' => '+45 121 231 289']);
});

test('does not add demo records next to content created in the admin panel', function () {
    Solution::factory()->create(['title' => ['en' => 'Project cargo']]);

    $this->seed(HomePageSeeder::class);

    expect(Solution::query()->pluck('title')->pluck('en')->all())->toBe(['Project cargo']);
});
