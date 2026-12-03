<?php

use App\Models\Direction;
use App\Models\Office;
use App\Models\Setting;
use App\Models\Solution;
use App\Models\Statistic;
use App\Support\Seo;
use App\Support\StructuredData;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * "EGS Group: facts and company details": one page with the verified facts about the company for search engines,
 * AI assistants and partners. Everything comes from the admin panel (the SEO facts, the contacts and the lists of
 * offices, figures, services and directions), so it never contradicts the rest of the website; empty facts are left out.
 */
new class extends Component
{
    /**
     * Texts of the page, already resolved to the current language.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function content(): array
    {
        return Setting::localizedGroup('facts_page');
    }

    /**
     * The company details that are filled in, as label => value.
     *
     * @return array<string, string>
     */
    #[Computed]
    public function details(): array
    {
        $facts = StructuredData::companyFacts();
        $contacts = Setting::group('contacts');
        $company = Setting::localizedGroup('company');

        return array_filter([
            __('Brand name') => 'EGS Group',
            __('Legal name') => $facts['legal_name'] ?? null,
            __('Year founded') => $facts['founding_year'] ?? null,
            __('Taxpayer ID (INN)') => $facts['tax_id'] ?? null,
            __('Main activity (OKED)') => $facts['activity_code'] ?? null,
            __('Customs broker licence') => $facts['customs_broker_license'] ?? null,
            __('Head office') => Seo::oneLine($company['address'] ?? null),
            __('Phone') => $contacts['phone'] ?? null,
            __('Email') => $contacts['email'] ?? null,
            __('Working hours') => Seo::oneLine($company['working_hours'] ?? null),
            __('Company website') => preg_replace('#^https?://#', '', rtrim(localized_route('home'), '/')),
        ], fn (?string $value): bool => filled($value));
    }

    /**
     * @return Collection<int, Statistic>
     */
    #[Computed]
    public function statistics(): Collection
    {
        return Statistic::query()->visible()->get();
    }

    /**
     * @return Collection<int, Office>
     */
    #[Computed]
    public function offices(): Collection
    {
        return Office::query()->visible()->get();
    }

    /**
     * @return Collection<int, Solution>
     */
    #[Computed]
    public function solutions(): Collection
    {
        return Solution::query()->visible()->get();
    }

    /**
     * @return Collection<int, Direction>
     */
    #[Computed]
    public function directions(): Collection
    {
        return Direction::query()->visible()->get();
    }

    public function render(): View
    {
        return $this->view()
            ->title(Seo::title($this->content, __('Company facts')))
            ->layoutData([
                'description' => Seo::description($this->content),
                'structuredData' => [
                    StructuredData::breadcrumbs([
                        localized_route('about') => __('About'),
                        localized_route('facts') => Seo::name($this->content, __('Company facts')),
                    ]),
                ],
            ]);
    }
};
?>

@php
    $content = $this->content;
    $title = $content['title'] ?? __('Company facts');
    $profiles = StructuredData::profileUrls();
@endphp

<div>
    <x-site.page-header
        :title="$title"
        :intro="$content['intro'] ?? null"
        :breadcrumbs="[__('About') => localized_route('about'), __('Company facts') => localized_route('facts')]"
    />

    <div class="container-page flex flex-col pt-16 pb-16 md:pt-20 md:pb-20 lg:pt-24 lg:pb-32">
        {{-- Company details --}}
        <section class="grid gap-6 pb-10 md:pb-12 lg:grid-cols-[minmax(0,360px)_minmax(0,1fr)] lg:gap-10">
            <h2 class="text-2xl leading-[1.2] font-medium tracking-[-0.03em] text-ink md:text-[28px]">{{ __('Company details') }}</h2>
            <dl class="grid gap-x-6 md:grid-cols-2">
                @foreach ($this->details as $label => $value)
                    <div wire:key="detail-{{ $loop->index }}" class="flex flex-col gap-2 border-t border-line py-5 first:border-t-0 md:nth-2:border-t-0 max-md:first:pt-0">
                        <dt class="font-mono text-xs leading-none text-muted uppercase">{{ $label }}</dt>
                        <dd class="text-lg leading-[1.3] tracking-[-0.02em] break-words text-ink">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        {{-- Figures --}}
        @if ($this->statistics->isNotEmpty())
            <section class="grid gap-6 border-t border-line py-10 md:py-12 lg:grid-cols-[minmax(0,360px)_minmax(0,1fr)] lg:gap-10">
                <h2 class="text-2xl leading-[1.2] font-medium tracking-[-0.03em] text-ink md:text-[28px]">{{ __('EGS Group in numbers') }}</h2>
                <dl class="grid grid-cols-2 gap-x-6 gap-y-8 md:grid-cols-3">
                    @foreach ($this->statistics as $statistic)
                        <div wire:key="statistic-{{ $statistic->id }}" class="flex flex-col gap-2">
                            <dt class="order-2 text-base leading-[1.3] tracking-[-0.02em] text-ink">{{ $statistic->translate('label') }}</dt>
                            <dd class="order-1 text-4xl leading-none tracking-[-0.04em] text-ink md:text-5xl">{{ $statistic->value }}</dd>
                            @if (filled($caption = $statistic->translate('caption')))
                                <dd class="order-3 text-sm leading-[1.4] text-muted">{{ $caption }}</dd>
                            @endif
                        </div>
                    @endforeach
                </dl>
            </section>
        @endif

        {{-- Offices --}}
        @if ($this->offices->isNotEmpty())
            <section class="grid gap-6 border-t border-line py-10 md:py-12 lg:grid-cols-[minmax(0,360px)_minmax(0,1fr)] lg:gap-10">
                <h2 class="text-2xl leading-[1.2] font-medium tracking-[-0.03em] text-ink md:text-[28px]">{{ __('Our offices') }}</h2>
                <ul class="grid gap-x-6 gap-y-8 md:grid-cols-2">
                    @foreach ($this->offices as $office)
                        <li wire:key="office-{{ $office->id }}" class="flex flex-col gap-2 text-base leading-[1.4] tracking-[-0.02em] text-ink">
                            <p class="text-lg leading-[1.2] font-medium">
                                {{ $office->translate('city') }}
                                @if ($office->is_head_office)
                                    <span class="ml-1 font-mono text-xs font-normal text-muted uppercase">{{ __('Head office') }}</span>
                                @endif
                            </p>
                            @if (filled($address = $office->translate('address')))
                                <p class="text-muted">{{ $address }}</p>
                            @endif
                            @if ($office->phone)
                                <a href="tel:{{ preg_replace('/[^\d+]/', '', $office->phone) }}" class="w-fit transition hover:text-brand">{{ $office->phone }}</a>
                            @endif
                            @if ($office->email)
                                <a href="mailto:{{ $office->email }}" class="w-fit transition hover:text-brand">{{ $office->email }}</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- Services and directions --}}
        @foreach ([[__('Our services'), $this->solutions, 'solutions.show'], [__('Shipping directions'), $this->directions, 'directions.show']] as [$heading, $records, $route])
            @if ($records->isNotEmpty())
                <section wire:key="links-{{ $route }}" class="grid gap-6 border-t border-line py-10 md:py-12 lg:grid-cols-[minmax(0,360px)_minmax(0,1fr)] lg:gap-10">
                    <h2 class="text-2xl leading-[1.2] font-medium tracking-[-0.03em] text-ink md:text-[28px]">{{ $heading }}</h2>
                    <ul class="flex flex-wrap gap-3">
                        @foreach ($records as $record)
                            <li wire:key="{{ $route }}-{{ $record->id }}">
                                <a href="{{ localized_route($route, $record) }}" class="inline-flex min-h-11 items-center rounded-full border border-line px-5 py-2 text-base leading-[1.2] tracking-[-0.02em] text-ink transition-colors hover:border-heading hover:bg-heading hover:text-white">{{ $record->translate('title') }}</a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        @endforeach

        {{-- Profiles elsewhere --}}
        @if ($profiles !== [])
            <section class="grid gap-6 border-t border-line py-10 md:py-12 lg:grid-cols-[minmax(0,360px)_minmax(0,1fr)] lg:gap-10">
                <h2 class="text-2xl leading-[1.2] font-medium tracking-[-0.03em] text-ink md:text-[28px]">{{ __('Company profiles') }}</h2>
                <ul class="flex flex-col gap-3 text-base leading-[1.4] tracking-[-0.02em]">
                    @foreach ($profiles as $url)
                        <li wire:key="profile-{{ $loop->index }}">
                            <a href="{{ $url }}" target="_blank" rel="noopener" class="break-all text-ink underline-offset-4 transition hover:text-brand hover:underline">{{ preg_replace('#^www\.#', '', (string) parse_url($url, PHP_URL_HOST)).rtrim((string) parse_url($url, PHP_URL_PATH), '/') }}</a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>

    <x-site.quote-cta />
</div>
