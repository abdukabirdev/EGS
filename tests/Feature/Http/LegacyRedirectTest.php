<?php

use App\Models\Solution;

test('sends the old service pages to the new ones in their language', function (string $oldUrl, string $newUrl) {
    Solution::factory()->create(['slug' => 'road-freight']);
    Solution::factory()->create(['slug' => 'rail-freight']);

    $this->get($oldUrl)->assertStatus(301)->assertRedirect(url($newUrl));
})->with([
    'russian without a prefix' => ['/page/avtoperevozki', '/solutions/road-freight'],
    'russian with the old prefix' => ['/ru/page/avtoperevozki', '/solutions/road-freight'],
    'english' => ['/en/page/railway', '/en/solutions/rail-freight'],
    'uzbek' => ['/uz/page/railway', '/uz/solutions/rail-freight'],
]);

test('sends an old service page to the catalog while its new page is not published', function () {
    Solution::factory()->create(['slug' => 'customs-clearance', 'is_active' => false]);

    $this->get('/page/declaration-delivery')->assertStatus(301)->assertRedirect(url('/solutions'));
});

test('sends the old sections, contacts and vacancies to their new pages', function (string $oldUrl, string $newUrl) {
    $this->get($oldUrl)->assertStatus(301)->assertRedirect(url($newUrl));
})->with([
    'about' => ['/page/about', '/about'],
    'services' => ['/pages/services', '/solutions'],
    'certificates' => ['/en/pages/certificates', '/en/certificates'],
    'news, which listed the vacancies' => ['/uz/pages/news', '/uz/vacancies'],
    'vacancies' => ['/pages/vacancies', '/vacancies'],
    'feedback' => ['/feedback', '/contacts'],
    'english feedback' => ['/en/feedback', '/en/contacts'],
    'a vacancy' => ['/ru/page/logist-dispetcher', '/vacancies'],
    'an unknown page' => ['/page/no-such-page', '/'],
]);

test('drops the old russian prefix from any other address', function () {
    $this->get('/ru/')->assertStatus(301)->assertRedirect(url('/'));
    $this->get('/ru/news?category=customs')->assertStatus(301)->assertRedirect(url('/news?category=customs'));
});

test('sends the www address to the main domain', function () {
    config(['app.url' => 'https://egsgroup.uz']);

    $this->get('http://www.egsgroup.uz/en/about?x=1')->assertStatus(301)->assertRedirect('https://egsgroup.uz/en/about?x=1');
    $this->get('https://egsgroup.uz/sitemap.xml')->assertOk();
});

test('drops the front controller from the address', function () {
    $this->get('/index.php/en/about?x=1')->assertStatus(301)->assertRedirect(url('/en/about?x=1'));
    $this->get('/index.php')->assertStatus(301)->assertHeader('Location', url('/').'/');
});
