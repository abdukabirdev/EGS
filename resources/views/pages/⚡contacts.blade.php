<?php

use App\Models\Office;
use App\Models\Setting;
use App\Support\Seo;
use App\Support\StructuredData;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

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
        return Setting::localizedGroup('contacts_page');
    }

    /**
     * Offices, the head office first.
     *
     * @return Collection<int, Office>
     */
    #[Computed]
    public function offices(): Collection
    {
        return Office::query()->where('is_active', true)->orderByDesc('is_head_office')->orderBy('sort_order')->orderBy('id')->get();
    }

    public function render(): View
    {
        return $this->view()
            ->title(Seo::title($this->content, __('Contacts')))
            ->layoutData([
                'description' => Seo::description($this->content),
                'structuredData' => [
                    StructuredData::breadcrumbs([localized_route('contacts') => Seo::name($this->content, __('Contacts'))]),
                ],
            ]);
    }
};
?>

@php
    $content = $this->content;
    $contacts = Setting::group('contacts');
    $company = Setting::localizedGroup('company');
    $dial = fn (?string $phone): string => preg_replace('/[^\d+]/', '', (string) $phone);
    $items = array_filter([
        ['icon' => 'phone', 'label' => __('Phone'), 'value' => $contacts['office_phone'] ?? null, 'href' => filled($contacts['office_phone'] ?? null) ? 'tel:'.$dial($contacts['office_phone']) : null],
        ['icon' => 'mail', 'label' => __('Email'), 'value' => $contacts['office_email'] ?? null, 'href' => filled($contacts['office_email'] ?? null) ? 'mailto:'.$contacts['office_email'] : null],
        ['icon' => 'feature.map-pin', 'label' => __('Head office'), 'value' => $company['office_address'] ?? null, 'href' => null],
        ['icon' => 'feature.clock', 'label' => __('Working hours'), 'value' => $company['working_hours'] ?? null, 'href' => null],
    ], fn (array $item): bool => filled($item['value']));
    $socials = array_filter(['telegram' => 'Telegram', 'instagram' => 'Instagram', 'facebook' => 'Facebook', 'linkedin' => 'LinkedIn'], fn (string $label, string $network): bool => filled($contacts[$network] ?? null), ARRAY_FILTER_USE_BOTH);
@endphp

<div>
    <x-site.page-header
        :title="$content['title'] ?? __('Contacts')"
        :intro="$content['intro'] ?? null"
        :breadcrumbs="[__('Contacts') => localized_route('contacts')]"
    />

    {{-- Contact details and the "Write to us" form --}}
    {{-- The details column is a third of the row (455px, as in the 1440 mockup), so on wide screens it grows with the form instead of leaving the form stretched alone. --}}
    <section class="container-page flex flex-col gap-10 py-16 md:gap-12 md:py-20 lg:flex-row lg:items-start lg:gap-10 lg:pt-24 lg:pb-32">
        <div class="flex flex-col gap-6 lg:w-[max(455px,33%)] lg:shrink-0">
            <x-site.section-label>{{ __('Get in touch') }}</x-site.section-label>

            <ul class="border-y border-line">
                @foreach ($items as $item)
                    <li wire:key="contact-{{ $loop->index }}" class="flex items-start gap-5 py-6 not-last:border-b not-last:border-line">
                        <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-mist text-ink">
                            <x-dynamic-component :component="'icons.'.$item['icon']" class="size-5" />
                        </span>
                        <div class="flex min-w-0 flex-col gap-1.5 pt-px">
                            <p class="font-mono text-xs leading-none text-muted uppercase">{{ $item['label'] }}</p>
                            @if ($item['href'])
                                <a href="{{ $item['href'] }}" class="text-xl leading-[1.2] tracking-[-0.03em] break-words text-ink transition hover:text-brand md:text-2xl">{{ $item['value'] }}</a>
                            @else
                                <p class="text-xl leading-[1.2] tracking-[-0.03em] text-ink md:text-2xl">{{ $item['value'] }}</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>

            @if (filled($contacts['telegram'] ?? null))
                <div class="flex flex-col gap-3">
                    <x-site.button :href="$contacts['telegram']" target="_blank" rel="noopener" class="h-[58px] w-full">
                        <x-icons.telegram class="size-[18px]" />
                        {{ __('Message us on Telegram') }}
                    </x-site.button>
                    @if (filled($company['telegram_note'] ?? null))
                        <p class="text-sm leading-[1.4] tracking-[-0.02em] text-muted">{{ $company['telegram_note'] }}</p>
                    @endif
                </div>
            @endif

            @if (filled($socials))
                <div class="flex flex-col gap-4">
                    <p class="font-mono text-xs leading-none text-muted uppercase">{{ __('Social media') }}</p>
                    <ul class="flex gap-3">
                        @foreach ($socials as $network => $label)
                            <li>
                                <a href="{{ $contacts[$network] }}" target="_blank" rel="noopener" class="flex size-12 items-center justify-center rounded-full bg-mist text-ink transition hover:bg-brand hover:text-white" aria-label="{{ $label }}">
                                    <x-dynamic-component :component="'icons.'.$network" class="size-5" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <div class="flex flex-1 flex-col gap-8 rounded-2xl bg-mist p-6 md:p-10 lg:p-12">
            <div class="flex flex-col gap-3">
                <h2 class="text-[32px] leading-[1.15] font-medium tracking-[-0.04em] text-ink md:text-[44px]">{{ $content['form_heading'] ?? __('Write to us') }}</h2>
                @if (filled($content['form_text'] ?? null))
                    <p class="text-base leading-[1.4] tracking-[-0.02em] text-muted">{{ $content['form_text'] }}</p>
                @endif
            </div>

            {{-- Next to the contact details (lg) the form is too narrow for the text and the button side by side, so there they stack. --}}
            <div class="flex flex-col gap-4 rounded-xl bg-brand-soft p-5 md:flex-row md:items-center md:justify-between lg:max-xl:flex-col lg:max-xl:items-start">
                <div class="flex items-center gap-4">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-brand text-white">
                        <x-icons.smartphone class="size-[22px]" />
                    </span>
                    <div class="flex flex-col gap-1">
                        <p class="text-base leading-[1.4] tracking-[-0.02em] text-ink">{{ $content['quote_heading'] ?? __('Need a price for a shipment?') }}</p>
                        @if (filled($content['quote_text'] ?? null))
                            <p class="text-sm leading-[1.4] tracking-[-0.02em] text-muted">{{ $content['quote_text'] }}</p>
                        @endif
                    </div>
                </div>
                <x-site.button :href="localized_route('quote')" icon="arrow-right-small" size="sm" class="h-[45px] shrink-0 self-start md:self-center lg:max-xl:self-start">{{ __('Request a quote') }}</x-site.button>
            </div>

            <livewire:contact-form />
        </div>
    </section>

    {{-- Offices: the tabs switch the map; "Show on map" in the list does the same --}}
    @if ($this->offices->isNotEmpty())
        <section
            x-data="{ active: 0, interactive: false, show(index) { this.active = index; $refs.map.scrollIntoView({ behavior: 'smooth', block: 'center' }) } }"
            class="container-page flex flex-col gap-10 pb-16 md:gap-12 md:pb-20 lg:gap-16 lg:pb-32"
        >
            <x-site.section-heading :label="__('Our offices')" :title="$content['offices_heading'] ?? ''" :description="$content['offices_text'] ?? null" />

            <div class="flex flex-col gap-6">
                <div class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 md:mx-0 md:flex-wrap md:px-0" role="group" aria-label="{{ __('Offices') }}">
                    @foreach ($this->offices as $office)
                        <x-site.chip wire:key="office-tab-{{ $office->id }}" :filter="$loop->index">{{ $office->translate('city') }}</x-site.chip>
                    @endforeach
                </div>

                {{-- The map only takes the mouse wheel and drags after a click, so scrolling the page over it keeps working. --}}
                <div
                    x-ref="map"
                    x-on:mouseleave="interactive = false"
                    class="group/map relative h-[460px] overflow-hidden rounded-2xl bg-mist md:h-[560px] lg:h-[640px]"
                >
                    @foreach ($this->offices as $office)
                        @if ($embed = $office->mapEmbedUrl())
                            <template x-if="active === {{ $loop->index }}">
                                <iframe src="{{ $embed }}" title="{{ __('Map: :city', ['city' => $office->translate('city')]) }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" class="absolute inset-0 size-full border-0 grayscale" x-bind:class="! interactive && 'pointer-events-none'"></iframe>
                            </template>
                        @endif

                        <div x-show="active === {{ $loop->index }}" @if (! $loop->first) x-cloak @endif class="absolute inset-x-4 bottom-4 z-10 flex flex-col gap-4 rounded-2xl bg-white p-6 shadow-[0_8px_32px_rgb(0_0_0/0.12)] md:inset-x-auto md:bottom-6 md:left-6 md:w-[360px] lg:bottom-8 lg:left-8">
                            <div class="flex items-center justify-between gap-3">
                                <p class="text-2xl leading-[1.2] tracking-[-0.03em] text-ink">{{ $office->translate('city') }}</p>
                                <x-site.office-badge :office="$office" />
                            </div>
                            <ul class="flex flex-col gap-3 text-sm leading-[1.4] tracking-[-0.02em] text-ink">
                                @if (filled($address = $office->translate('address')))
                                    <li class="flex gap-3"><x-icons.feature.map-pin class="mt-px size-4 shrink-0 text-muted" />{{ $address }}</li>
                                @endif
                                @if (filled($office->phone))
                                    <li class="flex gap-3"><x-icons.phone class="mt-px size-4 shrink-0 text-muted" /><a href="tel:{{ $dial($office->phone) }}" class="transition hover:text-brand">{{ $office->phone }}</a></li>
                                @endif
                                @if (filled($hours = $office->translate('working_hours')))
                                    <li class="flex gap-3"><x-icons.feature.clock class="mt-px size-4 shrink-0 text-muted" />{{ $hours }}</li>
                                @endif
                            </ul>
                        </div>
                    @endforeach

                    <button
                        type="button"
                        x-show="! interactive"
                        x-on:click="interactive = true"
                        class="absolute inset-0 flex cursor-pointer items-start justify-end p-4 md:p-6"
                        aria-label="{{ __('Use the map') }}"
                    >
                        <span class="rounded-full bg-white/90 px-4 py-2 text-sm leading-none text-ink opacity-0 shadow-sm transition group-hover/map:opacity-100">{{ __('Click to use the map') }}</span>
                    </button>
                </div>
            </div>

            <div class="flex flex-col gap-6">
                <x-site.section-label>{{ __('All offices') }}</x-site.section-label>
                <ul @class([
                    'grid gap-4 md:grid-cols-2 md:[--reveal-step:120ms] lg:gap-6 lg:[--reveal-step:180ms]',
                    'lg:grid-cols-5' => $this->offices->count() === 5,
                    'lg:grid-cols-4' => $this->offices->count() !== 5,
                ])>
                    @foreach ($this->offices as $office)
                        <li wire:key="office-{{ $office->id }}" x-data x-reveal style="--reveal-index: {{ $loop->index % 4 }}" class="reveal-rise flex flex-col gap-4 rounded-2xl bg-mist p-6 lg:p-7">
                            <div class="flex items-center justify-between gap-3">
                                <p class="text-2xl leading-[1.2] tracking-[-0.03em] text-ink">{{ $office->translate('city') }}</p>
                                <x-site.office-badge :office="$office" />
                            </div>
                            @if (filled($address = $office->translate('address')))
                                <p class="text-sm leading-[1.4] tracking-[-0.02em] text-muted">{{ $address }}</p>
                            @endif
                            <div class="flex flex-col gap-1 text-sm leading-[1.4] tracking-[-0.02em] text-ink">
                                @if (filled($office->phone))
                                    <a href="tel:{{ $dial($office->phone) }}" class="transition hover:text-brand">{{ $office->phone }}</a>
                                @endif
                                @if (filled($office->email))
                                    <a href="mailto:{{ $office->email }}" class="break-all transition hover:text-brand">{{ $office->email }}</a>
                                @endif
                            </div>
                            @if ($office->mapEmbedUrl())
                                <button type="button" x-on:click="show({{ $loop->index }})" class="mt-auto inline-flex cursor-pointer items-center gap-2 self-start pt-2 text-sm leading-none font-medium text-brand transition hover:text-brand/75">
                                    {{ __('Show on map') }}
                                    <x-icons.arrow-up-right class="size-4" />
                                </button>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif
</div>
