<?php

use App\Models\Post;
use App\Models\PostCategory;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

test('shows the featured post above the list of the other published posts', function () {
    Post::factory()->featured()->create(['title' => ['en' => 'Featured story'], 'published_at' => now()->subDays(5)]);
    Post::factory()->create(['title' => ['en' => 'Latest story'], 'published_at' => now()->subDay()]);
    Post::factory()->draft()->create(['title' => ['en' => 'Draft story']]);
    Post::factory()->scheduled()->create(['title' => ['en' => 'Scheduled story']]);

    $this->get(route('en.news.index'))
        ->assertOk()
        ->assertSeeTextInOrder(['Featured', 'Featured story', 'Read article', 'Latest story'])
        ->assertDontSeeText('Draft story')
        ->assertDontSeeText('Scheduled story');
});

test('filters the posts by rubric', function () {
    $guides = PostCategory::factory()->create(['name' => ['en' => 'Guides'], 'slug' => 'guides']);
    Post::factory()->for($guides, 'category')->create(['title' => ['en' => 'How to pack cargo']]);
    Post::factory()->featured()->create(['title' => ['en' => 'Company story']]);

    Livewire::test('pages::news.index')
        ->call('filter', 'guides')
        ->assertSet('category', 'guides')
        ->assertSeeText('How to pack cargo')
        ->assertDontSeeText('Company story');

    $this->get(route('en.news.index', ['category' => 'guides']))
        ->assertOk()
        ->assertSeeText('How to pack cargo')
        ->assertDontSeeText('Company story');
});

test('splits the list into pages of nine posts', function () {
    Post::factory()->count(10)->sequence(fn ($sequence) => [
        'title' => ['en' => 'Story '.($sequence->index + 1)],
        'published_at' => now()->subDays($sequence->index + 1),
    ])->create();

    Livewire::test('pages::news.index')
        ->assertSeeText('Page 1 of 2')
        ->assertSeeText('Story 9')
        ->assertDontSeeText('Story 10')
        ->call('gotoPage', 2)
        ->assertSeeText('Story 10')
        ->assertDontSeeText('Story 9');
});

test('shows an article with its rubric, reading time and other news', function () {
    $category = PostCategory::factory()->create(['name' => ['en' => 'Trade routes'], 'slug' => 'trade-routes']);
    $post = Post::factory()->for($category, 'category')->create([
        'title' => ['en' => 'How trade routes change'],
        'content' => ['en' => '<p>'.str_repeat('word ', 450).'</p><blockquote><p>A quote.</p><p>Timur Abdullaev</p></blockquote>'],
    ]);
    Post::factory()->create(['title' => ['en' => 'Another story']]);

    $this->get(route('en.news.show', $post))
        ->assertOk()
        ->assertSeeText('How trade routes change')
        ->assertSeeText('3 min read')
        ->assertSee('<blockquote><p>A quote.</p><p>Timur Abdullaev</p></blockquote>', false)
        ->assertSee(e(route('en.news.index', ['category' => 'trade-routes'])), false)
        ->assertSeeText('Another story');
});

test('counts the reading time of an article in Russian and Uzbek words too', function () {
    $post = Post::factory()->create([
        'content' => [
            'en' => '<p>Short.</p>',
            'ru' => '<p>'.str_repeat('слово ', 450).'</p>',
            'uz' => '<p>'.str_repeat('oʻzbekcha ', 450).'</p>',
        ],
    ]);

    expect($post->readingMinutes())->toBe(1);

    app()->setLocale('ru');
    expect($post->readingMinutes())->toBe(3);

    app()->setLocale('uz');
    expect($post->readingMinutes())->toBe(3);
});

test('plays the video of an article in place of its cover, with the cover as its poster', function () {
    $post = Post::factory()->create(['image' => 'posts/cover.jpg', 'video' => 'posts/review.mp4']);

    $this->get(route('en.news.show', $post))
        ->assertOk()
        ->assertSeeInOrder(['<video src="'.Storage::disk('public')->url('posts/review.mp4').'"', 'poster="'.Storage::disk('public')->url('posts/cover.jpg').'"', 'preload="none"'], false)
        ->assertDontSee('<img src="'.Storage::disk('public')->url('posts/cover.jpg').'"', false);
});

test('removes scripts from the article text', function () {
    $post = Post::factory()->create(['content' => ['en' => '<p>Safe text</p><script>alert(1)</script>']]);

    $this->get(route('en.news.show', $post))
        ->assertOk()
        ->assertSee('<p>Safe text</p>', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});

test('returns not found for a post that is not published yet', function () {
    $this->get(route('en.news.show', Post::factory()->draft()->create()))->assertNotFound();
    $this->get(route('en.news.show', Post::factory()->scheduled()->create()))->assertNotFound();
});

test('links the pages of the list so search engines can follow them', function () {
    Post::factory()->count(10)->create();

    $this->get('/news')
        ->assertOk()
        ->assertSee('href="'.url('/news?page=2').'"', false)
        ->assertSee('<link rel="canonical" href="'.url('/news').'">', false);

    $this->get('/news?page=2')
        ->assertOk()
        ->assertSee('<link rel="canonical" href="'.url('/news?page=2').'">', false);
});

test('is not found past the last page, so search engines keep no empty pages of the list', function () {
    Post::factory()->featured()->create();
    Post::factory()->count(2)->create();

    $this->get(route('en.news.index', ['page' => 5]))->assertNotFound();
    $this->get(route('en.news.index', ['page' => 1]))->assertOk();
});

test('keeps the page number in the canonical address, the translations and the title', function () {
    Post::factory()->count(10)->create();

    $this->get(route('en.news.index', ['page' => 2]))
        ->assertOk()
        ->assertSee('<link rel="canonical" href="'.url('/en/news?page=2').'">', false)
        ->assertSee('<link rel="alternate" hreflang="ru" href="'.url('/news?page=2').'">', false)
        ->assertSee('Page 2 — EGS Group</title>', false);
});

test('shows all news when the link names a rubric that does not exist', function () {
    Post::factory()->create(['title' => ['en' => 'Visible story']]);

    Livewire::withQueryParams(['category' => 'no-such-rubric'])
        ->test('pages::news.index')
        ->assertSet('category', '')
        ->assertSeeText('Visible story');
});

test('dates a post published without a date with the moment it was published', function () {
    $this->freezeSecond();

    $post = Post::factory()->create(['published_at' => null]);

    expect($post->published_at->equalTo(now()))->toBeTrue();
});
