<?php

use App\Filament\Pages\ManageSiteContent;
use App\Filament\Resources\Faqs\Pages\EditFaq;
use App\Models\Faq;
use App\Models\Setting;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('marks the unchanged texts of a settings page green and the edited ones orange with their original', function () {
    Setting::factory()->create(['key' => 'hero', 'value' => [
        'title' => ['en' => 'Global cargo transportation', 'ru' => 'Международные грузоперевозки'],
        'text' => ['ru' => 'Текст, изменённый в админке'],
    ]]);

    $this->get(route('filament.admin.pages.manage-site-content'))
        ->assertOk()
        ->assertSeeText('Как в исходнике')
        ->assertSeeText('Изменено')
        ->assertSeeText('Исходный: Расстояния, таможня, меняющиеся маршруты')
        ->assertSeeText('Вернуть исходный');
});

test('puts the original text back into an edited field', function () {
    Setting::factory()->create(['key' => 'hero', 'value' => [
        'title' => ['en' => 'Global cargo transportation'],
        'text' => ['ru' => 'Текст, изменённый в админке'],
    ]]);

    Livewire::test(ManageSiteContent::class)
        ->callAction(TestAction::make('restoreOriginalText')->schemaComponent('hero-ru.hero.text.ru'))
        ->assertSchemaStateSet(['hero.text.ru' => 'Расстояния, таможня, меняющиеся маршруты — логистика никогда не бывает простой. Мы больше 15 лет делаем так, чтобы она такой казалась.']);
});

test('marks the edited texts of a list record against its original', function () {
    $faq = Faq::factory()->create([
        'question' => ['en' => 'How do I calculate the cost of shipping?', 'ru' => 'Как рассчитать стоимость перевозки?'],
        'answer' => ['en' => 'Call us.', 'ru' => 'Позвоните нам.'],
    ]);

    $this->get(route('filament.admin.resources.faqs.edit', $faq))
        ->assertOk()
        ->assertSeeText('Как в исходнике')
        ->assertSeeText('Исходный: Send us the route, cargo type');

    Livewire::test(EditFaq::class, ['record' => $faq->getRouteKey()])
        ->callAction(TestAction::make('restoreOriginalText')->schemaComponent('translations-ru.answer.ru'))
        ->assertSchemaStateSet(['answer.ru' => 'Отправьте маршрут, тип груза, вес и габариты через форму расчёта или позвоните менеджеру. Мы сравним перевозчиков и виды транспорта и пришлём подробный расчёт — обычно в течение нескольких часов в рабочие дни.']);
});

test('leaves the fields of other admin pages unmarked', function () {
    $this->get(route('filament.admin.pages.telegram-bot'))
        ->assertOk()
        ->assertDontSeeText('Как в исходнике')
        ->assertDontSeeText('Изменено');
});
