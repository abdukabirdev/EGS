<?php

use App\Models\Setting;

test('shows the privacy policy and the terms of use edited in the admin panel', function () {
    Setting::factory()->create(['key' => 'legal_page', 'value' => [
        'updated_at' => '2026-10-28',
        'privacy_title' => ['en' => 'Privacy policy', 'ru' => 'Политика конфиденциальности'],
        'privacy_content' => ['en' => '<h2>What data we collect</h2><p>Your name.</p>', 'ru' => '<h2>Какие данные мы собираем</h2>'],
        'terms_title' => ['en' => 'Terms of use'],
        'terms_content' => ['en' => '<p>These terms apply.</p>'],
    ]]);

    $this->get('/privacy')
        ->assertOk()
        ->assertSee('<h2>What data we collect</h2>', false)
        ->assertSeeText('28 October 2026');

    $this->get('/ru/privacy')
        ->assertOk()
        ->assertSeeText('Политика конфиденциальности')
        ->assertSee('<h2>Какие данные мы собираем</h2>', false);

    $this->get('/uz/terms')
        ->assertOk()
        ->assertSeeText('These terms apply.');
});

test('removes scripts from the legal texts', function () {
    Setting::factory()->create(['key' => 'legal_page', 'value' => [
        'privacy_content' => ['en' => '<p>Text</p><script>alert(1)</script>'],
    ]]);

    $this->get('/privacy')
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false);
});

test('falls back to the default title before the texts are filled in', function () {
    $this->get('/terms')->assertOk()->assertSeeText('Terms of use');
});

test('is linked from the footer and the consent of the forms', function () {
    $this->get('/ru/contacts')
        ->assertOk()
        ->assertSee('href="'.url('/ru/privacy').'"', false)
        ->assertSee('href="'.url('/ru/terms').'"', false);
});
