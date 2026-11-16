<?php

use App\Models\Faq;
use App\Models\Setting;
use App\Models\User;
use App\Support\ContentComparison;

test('marks the texts edited in the admin panel as changed and the original ones as unchanged', function () {
    Setting::factory()->create(['key' => 'hero', 'value' => [
        'title' => ['en' => 'Global cargo transportation', 'ru' => 'Международные грузоперевозки'],
        'text' => ['en' => 'Edited in the admin panel', 'ru' => "Текст, изменённый\r\nв админке"],
    ]]);
    Faq::factory()->create(['question' => ['en' => 'A question added in the admin panel', 'ru' => 'Новый вопрос']]);

    $entries = collect(ContentComparison::entries('ru'))->keyBy('text');

    expect($entries['Международные грузоперевозки'])->toMatchArray(['changed' => false])
        ->and($entries["Текст, изменённый\r\nв админке"])->toMatchArray([
            'changed' => true,
            'original' => 'Расстояния, таможня, меняющиеся маршруты — логистика никогда не бывает простой. Мы больше 15 лет делаем так, чтобы она такой казалась.',
        ])
        ->and($entries['Новый вопрос'])->toMatchArray(['changed' => true, 'original' => null]);
});

test('shows the comparison to signed-in admins who switch it on until they switch it off', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('home', ['compare' => 1]))->assertOk()->assertSee('id="content-comparison"', escape: false);
    $this->get(route('about'))->assertOk()->assertSee('id="content-comparison"', escape: false);
    $this->get(route('about', ['compare' => 0]))->assertOk()->assertDontSee('id="content-comparison"', escape: false);
});

test('never shows the comparison to visitors', function () {
    $this->get(route('home', ['compare' => 1]))->assertOk()->assertDontSee('id="content-comparison"', escape: false);
});
