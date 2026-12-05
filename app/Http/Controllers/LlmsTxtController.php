<?php

namespace App\Http\Controllers;

use App\Models\Direction;
use App\Models\Faq;
use App\Models\Office;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Solution;
use App\Models\Statistic;
use App\Support\Localization;
use App\Support\Seo;
use App\Support\StructuredData;
use Illuminate\Http\Response;

/**
 * llms.txt: a short Markdown summary of the company for AI assistants and AI search (llmstxt.org) — who EGS Group is,
 * the key facts, the services with links and the offices. Written in Russian, the main language of the website, with
 * the English pages linked; built from the admin panel content, so it stays in line with the website.
 */
class LlmsTxtController extends Controller
{
    public function __invoke(): Response
    {
        app()->setLocale(Localization::defaultLocale());

        $facts = StructuredData::companyFacts();
        $contacts = Setting::group('contacts');
        $company = Setting::localizedGroup('company');

        $lines = [
            '# EGS Group',
            '',
            '> '.(Seo::oneLine($company['tagline'] ?? null) ?: 'Международная логистика и экспедирование грузов').'. '
                .'EGS Group ('.$facts['legal_name'].') — логистическая компания из Ташкента, работает с '.$facts['founding_year'].' года: '
                .'автомобильные, железнодорожные, авиа-, морские, контейнерные и мультимодальные перевозки между Узбекистаном, СНГ, Китаем, Турцией, Кореей и Европой.',
            '',
            '## Факты',
            '',
            '- Юридическое название: '.$facts['legal_name'],
            '- Год основания: '.$facts['founding_year'],
            ...(filled($facts['tax_id'] ?? null) ? ['- ИНН: '.$facts['tax_id']] : []),
            ...(filled($facts['activity_code'] ?? null) ? ['- ОКЭД: '.$facts['activity_code']] : []),
            ...(filled($facts['customs_broker_license'] ?? null) ? ['- Лицензия таможенного брокера: '.$facts['customs_broker_license']] : []),
            ...(filled($company['address'] ?? null) ? ['- Головной офис: '.Seo::oneLine($company['address'])] : []),
            ...(filled($contacts['phone'] ?? null) ? ['- Телефон: '.$contacts['phone']] : []),
            ...(filled($contacts['email'] ?? null) ? ['- Email: '.$contacts['email']] : []),
            ...Statistic::query()->where('is_active', true)->orderBy('sort_order')->get()
                ->map(fn (Statistic $statistic): string => '- '.$statistic->translate('label').': '.$statistic->value)->all(),
            '- Языки сайта: русский ('.localized_route('home').'), узбекский ('.localized_route('home', locale: 'uz').'), английский ('.localized_route('home', locale: 'en').')',
            '',
            '## Услуги',
            '',
            ...Solution::query()->visible()->get()->map(fn (Solution $solution): string => '- ['.$solution->translate('title').']('.localized_route('solutions.show', $solution).')'
                .(filled($summary = Seo::oneLine($solution->translate('summary') ?: $solution->translate('intro'))) ? ': '.$summary : ''))->all(),
            '',
            '## Направления',
            '',
            ...Direction::query()->visible()->get()->map(fn (Direction $direction): string => '- ['.$direction->translate('title').']('.localized_route('directions.show', $direction).')'
                .(filled($summary = Seo::oneLine($direction->translate('summary') ?: $direction->translate('intro'))) ? ': '.$summary : '')
                .(filled($transitTime = Seo::oneLine($direction->translate('transit_time'))) ? ' Сроки: '.$transitTime.'.' : ''))->all(),
            '',
            '## Гайды',
            '',
            ...Post::query()->published()->guides()->get()->map(fn (Post $post): string => '- ['.$post->translate('title').']('.localized_route('news.show', $post).')'
                .(filled($excerpt = Seo::oneLine($post->translate('excerpt'))) ? ': '.$excerpt : ''))->all(),
            '',
            '## Офисы',
            '',
            ...Office::query()->visible()->get()->map(fn (Office $office): string => '- '.$office->translate('city')
                .(filled($office->translate('address')) ? ': '.Seo::oneLine($office->translate('address')) : '')
                .($office->phone ? ', '.$office->phone : ''))->all(),
            '',
            '## Частые вопросы',
            '',
            ...Faq::query()->visible()->get()->map(fn (Faq $faq): string => '- '.$faq->translate('question').' — '.Seo::oneLine($faq->translate('answer')))->all(),
            '',
            '## Страницы',
            '',
            '- [О компании]('.localized_route('about').')',
            '- [Факты и реквизиты]('.localized_route('facts').')',
            '- [Услуги]('.localized_route('solutions.index').')',
            '- [Направления]('.localized_route('directions.index').')',
            '- [Сертификаты и лицензии]('.localized_route('certificates').')',
            '- [Новости и статьи]('.localized_route('news.index').')',
            '- [Контакты]('.localized_route('contacts').')',
            '- [Рассчитать стоимость перевозки]('.localized_route('quote').')',
            '- [Oʻzbekcha versiya]('.localized_route('home', locale: 'uz').')',
            '- [English version]('.localized_route('home', locale: 'en').')',
        ];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/markdown; charset=UTF-8');
    }
}
