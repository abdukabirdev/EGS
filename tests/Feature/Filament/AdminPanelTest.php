<?php

use App\Filament\Resources\QuoteRequests\Pages\ViewQuoteRequest;
use App\Models\QuoteRequest;
use App\Models\User;
use Livewire\Livewire;

test('redirects guests to the admin login page', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
});

test('renders the admin pages in Russian for staff', function (string $url) {
    $this->actingAs(User::factory()->create())
        ->withSession(['locale' => 'en'])
        ->get($url)
        ->assertOk()
        ->assertSee('lang="ru"', false);
})->with([
    'dashboard' => '/admin',
    'site content' => '/admin/manage-site-content',
    'quote requests' => '/admin/quote-requests',
    'solutions' => '/admin/solutions',
    'statistics' => '/admin/statistics',
    'brands' => '/admin/brands',
    'advantages' => '/admin/advantages',
    'testimonials' => '/admin/testimonials',
    'posts' => '/admin/posts',
]);

test('does not offer a page for creating quote requests manually', function () {
    $this->actingAs(User::factory()->create())
        ->get('/admin/quote-requests/create')
        ->assertNotFound();
});

test('shows a submitted quote request to staff', function () {
    $this->actingAs(User::factory()->create());

    $quoteRequest = QuoteRequest::factory()->create(['name' => 'Alex Morgan', 'origin' => 'Tashkent']);

    Livewire::test(ViewQuoteRequest::class, ['record' => $quoteRequest->getRouteKey()])
        ->assertOk()
        ->assertSeeText('Alex Morgan')
        ->assertSeeText('Tashkent');
});
