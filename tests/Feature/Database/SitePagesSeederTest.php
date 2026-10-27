<?php

use App\Models\Certificate;
use App\Models\Department;
use App\Models\Faq;
use App\Models\Office;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Setting;
use App\Models\ShippingRoute;
use App\Models\Solution;
use App\Models\Statistic;
use App\Models\TeamMember;
use App\Models\Vacancy;
use Database\Seeders\HomePageSeeder;
use Database\Seeders\NewsSeeder;
use Database\Seeders\SitePagesSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

test('can be run again without duplicating the content of the inner pages', function () {
    $this->seed([SitePagesSeeder::class, NewsSeeder::class]);
    $this->seed([SitePagesSeeder::class, NewsSeeder::class]);

    expect(Faq::query()->count())->toBe(6)
        ->and(Department::query()->count())->toBe(6)
        ->and(TeamMember::query()->count())->toBe(24)
        ->and(TeamMember::query()->where('is_leader', true)->count())->toBe(4)
        ->and(Vacancy::query()->count())->toBe(5)
        ->and(Certificate::query()->count())->toBe(8)
        ->and(Office::query()->count())->toBe(9)
        ->and(ShippingRoute::query()->count())->toBe(4)
        ->and(PostCategory::query()->count())->toBe(5)
        ->and(Post::query()->count())->toBe(10)
        ->and(Post::query()->where('is_featured', true)->count())->toBe(1);
});

test('keeps the page texts and lists edited in the admin panel', function () {
    Setting::factory()->create(['key' => 'about_page', 'value' => [
        'title' => ['en' => 'Edited title'],
        'milestones' => [['year' => '2030', 'title' => ['en' => 'Only milestone']]],
    ]]);

    $this->seed(SitePagesSeeder::class);

    expect(Setting::group('about_page'))
        ->title->toMatchArray(['en' => 'Edited title', 'ru' => 'О компании EGS Group'])
        ->milestones->toHaveCount(1)
        ->story_heading->toHaveKey('en');
});

test('fills the fields added later on the demo records of an earlier seed', function () {
    Solution::factory()->create(['slug' => 'road-freight', 'title' => ['en' => 'Road Freight'], 'summary' => null, 'facts' => null]);
    Statistic::factory()->create(['label' => ['en' => 'Clients Served'], 'value' => '700+', 'caption' => null]);

    $this->seed(HomePageSeeder::class);

    expect(Solution::query()->where('slug', 'road-freight')->sole())
        ->summary->toHaveKey('en')
        ->facts->toHaveCount(4)
        ->and(Statistic::query()->count())->toBe(4)
        ->and(Statistic::query()->where('value', '700+')->sole()->caption)->toHaveKey('en');
});

test('does not add demo records next to content created in the admin panel', function () {
    Office::factory()->create(['city' => ['en' => 'Samarkand']]);

    $this->seed(SitePagesSeeder::class);

    expect(Office::query()->pluck('city')->pluck('en')->all())->toBe(['Samarkand']);
});
