<?php

use App\Filament\Resources\ContactMessages\Pages\ViewContactMessage;
use App\Filament\Resources\QuoteRequests\Pages\ViewQuoteRequest;
use App\Models\ContactMessage;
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
    'about page' => '/admin/manage-about-page',
    'solutions pages' => '/admin/manage-solutions-page',
    'team page' => '/admin/manage-team-page',
    'certificates page' => '/admin/manage-certificates-page',
    'news page' => '/admin/manage-news-page',
    'contacts page' => '/admin/manage-contacts-page',
    'quote page' => '/admin/manage-quote-page',
    'quote requests' => '/admin/quote-requests',
    'contact messages' => '/admin/contact-messages',
    'telegram bot' => '/admin/telegram-bot',
    'solutions' => '/admin/solutions',
    'shipping routes' => '/admin/shipping-routes',
    'statistics' => '/admin/statistics',
    'brands' => '/admin/brands',
    'advantages' => '/admin/advantages',
    'testimonials' => '/admin/testimonials',
    'certificates' => '/admin/certificates',
    'faqs' => '/admin/faqs',
    'offices' => '/admin/offices',
    'departments' => '/admin/departments',
    'team members' => '/admin/team-members',
    'posts' => '/admin/posts',
    'post categories' => '/admin/post-categories',
]);

test('hides the vacancies, which are published on the careers site', function (string $url) {
    $this->actingAs(User::factory()->create())
        ->get('/admin')
        ->assertOk()
        ->assertDontSee($url, false);

    $this->get($url)->assertForbidden();
})->with([
    'vacancies page' => '/admin/manage-vacancies-page',
    'vacancies' => '/admin/vacancies',
]);

test('does not offer a page for creating requests or messages manually', function (string $url) {
    $this->actingAs(User::factory()->create())
        ->get($url)
        ->assertNotFound();
})->with([
    'quote request' => '/admin/quote-requests/create',
    'contact message' => '/admin/contact-messages/create',
]);

test('shows a submitted quote request to staff', function () {
    $this->actingAs(User::factory()->create());

    $quoteRequest = QuoteRequest::factory()->create(['name' => 'Alex Morgan', 'origin_city' => 'Guangzhou', 'origin_country' => 'China']);

    Livewire::test(ViewQuoteRequest::class, ['record' => $quoteRequest->getRouteKey()])
        ->assertOk()
        ->assertSeeText('Alex Morgan')
        ->assertSeeText('Guangzhou, China')
        ->assertSeeText($quoteRequest->number());
});

test('shows a contact message to staff', function () {
    $this->actingAs(User::factory()->create());

    $message = ContactMessage::factory()->create(['name' => 'Aziz Karimov', 'message' => 'Please call me back.']);

    Livewire::test(ViewContactMessage::class, ['record' => $message->getRouteKey()])
        ->assertOk()
        ->assertSeeText('Aziz Karimov')
        ->assertSeeText('Please call me back.');
});
