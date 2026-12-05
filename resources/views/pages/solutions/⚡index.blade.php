<?php

use App\Models\Direction;
use App\Models\Setting;
use App\Models\ShippingRoute;
use App\Models\Solution;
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
        return Setting::localizedGroup('solutions_page');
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

    /**
     * @return Collection<int, ShippingRoute>
     */
    #[Computed]
    public function routes(): Collection
    {
        return ShippingRoute::query()->visible()->get();
    }

    public function render(): View
    {
        return $this->view()
            ->title(Seo::title($this->content, __('Solutions')))
            ->layoutData([
                'description' => Seo::description($this->content),
                'structuredData' => [
                    StructuredData::breadcrumbs([localized_route('solutions.index') => Seo::name($this->content, __('Solutions'))]),
                ],
            ]);
    }
};
?>

@php
    $content = $this->content;
@endphp

<div>
    <x-site.page-header
        :title="$content['title'] ?? __('Solutions')"
        :intro="$content['intro'] ?? null"
        :breadcrumbs="[__('Solutions') => localized_route('solutions.index')]"
    />

    {{-- Services: every row leads to the service page --}}
    @if ($this->solutions->isNotEmpty())
        <section class="container-page flex flex-col gap-6 pt-16 pb-16 md:gap-8 md:pt-20 md:pb-20 lg:pt-24 lg:pb-32">
            <div class="flex items-center justify-between gap-4">
                <x-site.section-label>{{ __('Our services') }}</x-site.section-label>
                <p class="font-mono text-xs leading-none text-muted uppercase">{{ trans_choice(':count service|:count services', $this->solutions->count()) }}</p>
            </div>

            <ul>
                @foreach ($this->solutions as $solution)
                    <li wire:key="solution-{{ $solution->id }}" x-data x-reveal class="group relative rounded-2xl transition-colors not-last:border-b not-last:border-line hover:border-transparent hover:bg-mist has-[+li:hover]:border-transparent">
                        <div class="grid grid-cols-[auto_1fr_auto] items-center gap-x-4 gap-y-5 px-0 py-6 md:grid-cols-[auto_auto_1fr_auto] md:gap-x-6 md:px-4 lg:grid-cols-[18px_56px_1fr_200px_56px] lg:gap-x-10 lg:px-6 lg:py-8 xl:grid-cols-[18px_56px_518px_1fr_240px_56px]">
                            <span class="font-mono text-sm leading-none text-muted max-md:hidden">{{ Str::padLeft($loop->iteration, 2, '0') }}</span>

                            <span class="flex size-12 items-center justify-center rounded-full bg-mist text-ink transition-colors group-hover:bg-brand group-hover:text-white md:size-14">
                                @if ($solution->icon)
                                    <x-dynamic-component :component="$solution->icon->component()" class="size-6" />
                                @endif
                            </span>

                            {{-- On a phone the text gets a row of its own under the icon and the arrow. --}}
                            <div class="flex min-w-0 flex-col gap-2.5 max-sm:col-span-full max-sm:row-start-2">
                                <h2 class="text-[28px] leading-[1.1] font-medium tracking-[-0.04em] hyphens-auto text-ink md:text-4xl lg:text-[44px]">
                                    <a href="{{ localized_route('solutions.show', $solution) }}" class="after:absolute after:inset-0">{{ $solution->translate('title') }}</a>
                                </h2>
                                <p class="text-sm leading-[1.5] text-muted md:text-base lg:max-w-[440px]">{{ $solution->translate('summary') }}</p>
                            </div>

                            <dl class="col-span-full flex flex-wrap gap-x-10 gap-y-3.5 md:col-span-1 md:col-start-3 lg:col-start-4 lg:flex-col">
                                @if (filled($transit = $solution->translate('transit_time')))
                                    <div class="flex flex-col gap-1">
                                        <dt class="font-mono text-xs leading-none text-muted uppercase">{{ __('Transit') }}</dt>
                                        <dd class="text-base leading-[1.2] tracking-[-0.02em] text-ink lg:text-lg">{{ $transit }}</dd>
                                    </div>
                                @endif
                                @if (filled($bestFor = $solution->translate('best_for')))
                                    <div class="flex flex-col gap-1">
                                        <dt class="font-mono text-xs leading-none text-muted uppercase">{{ __('Best for') }}</dt>
                                        <dd class="text-base leading-[1.2] tracking-[-0.02em] text-ink lg:text-lg">{{ $bestFor }}</dd>
                                    </div>
                                @endif
                            </dl>

                            <div class="reveal-open aspect-[3/2] overflow-hidden rounded-lg bg-mist max-xl:hidden">
                                @if ($image = $solution->fileUrl('image'))
                                    <div class="size-full transition duration-500 group-hover:scale-105">
                                        <x-site.img :src="$image" alt="{{ $solution->translate('title') }}" loading="lazy" class="reveal-zoom size-full object-cover" />
                                    </div>
                                @endif
                            </div>

                            <span class="col-start-3 row-start-1 flex size-12 items-center justify-center justify-self-end rounded-full border border-line bg-white text-ink transition-colors group-hover:border-heading group-hover:bg-heading group-hover:text-white md:col-start-4 md:size-14 lg:col-start-5 xl:col-start-6" aria-hidden="true">
                                <x-icons.arrow-up-right class="size-6" />
                            </span>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Shipping directions: a page for every country --}}
    <x-site.direction-list
        :directions="$this->directions"
        :heading="Setting::localizedGroup('directions_page')['list_heading'] ?? __('Shipping directions')"
        class="pb-16 md:pb-20 lg:pb-32"
    />

    {{-- How it works --}}
    @if (filled($content['steps'] ?? null))
        <section class="bg-mist py-16 md:py-20 lg:py-32">
            <div class="container-page flex flex-col gap-10 md:gap-12 lg:gap-16">
                <x-site.section-heading
                    :label="__('How it works')"
                    :title="$content['steps_heading'] ?? ''"
                    :description="$content['steps_text'] ?? null"
                />

                <ol class="grid gap-4 md:grid-cols-2 md:[--reveal-step:150ms] lg:grid-cols-4 lg:gap-6">
                    @foreach ($content['steps'] as $step)
                        <li wire:key="step-{{ $loop->index }}" x-data x-reveal style="--reveal-index: {{ $loop->index }}" class="reveal-rise flex flex-col justify-between gap-12 rounded-2xl bg-white p-6 md:p-8 lg:min-h-[271px] lg:gap-14">
                            <span @class([
                                'text-5xl leading-none font-medium tracking-[-0.04em] lg:text-[56px]',
                                'text-brand' => $loop->first,
                                'text-ink' => ! $loop->first,
                            ])>{{ Str::padLeft($loop->iteration, 2, '0') }}</span>
                            <div class="flex flex-col gap-3">
                                <p class="text-xl leading-[1.3] tracking-[-0.03em] text-ink lg:text-2xl">{{ $step['title'] ?? '' }}</p>
                                <p class="text-base leading-[1.4] tracking-[-0.02em] text-muted">{{ $step['text'] ?? '' }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>
    @endif

    {{-- Who is responsible for the cargo: the forwarder and the carriers, stage by stage --}}
    @if (filled($content['responsibility'] ?? null))
        <section class="container-page flex flex-col gap-10 pt-16 md:gap-12 md:pt-20 lg:gap-14 lg:pt-32">
            <x-site.section-heading
                :label="__('Who is responsible')"
                :title="$content['responsibility_heading'] ?? ''"
                :description="$content['responsibility_text'] ?? null"
            />

            <ol class="border-t border-line">
                @foreach ($content['responsibility'] as $stage)
                    <li wire:key="responsibility-{{ $loop->index }}" x-data x-reveal class="reveal-rise grid gap-x-10 gap-y-4 border-b border-line py-6 md:grid-cols-[48px_minmax(0,1fr)] lg:grid-cols-[48px_minmax(0,1fr)_260px_minmax(0,1.2fr)] lg:py-9">
                        <span class="font-mono text-xs leading-6 text-muted uppercase lg:leading-[1.6]">{{ Str::padLeft($loop->iteration, 2, '0') }}</span>
                        <h3 class="text-2xl leading-[1.2] tracking-[-0.03em] text-ink md:col-start-2 lg:col-start-auto lg:text-[28px]">{{ $stage['stage'] ?? '' }}</h3>
                        @if (filled($stage['performer'] ?? null))
                            <div class="flex flex-col gap-1 md:col-start-2 lg:col-start-auto">
                                <p class="font-mono text-xs leading-none text-muted uppercase">{{ __('Who does it') }}</p>
                                <p class="text-base leading-[1.4] tracking-[-0.02em] text-ink">{{ $stage['performer'] }}</p>
                            </div>
                        @endif
                        @if (filled($stage['egs_role'] ?? null))
                            <div class="flex flex-col gap-1 md:col-start-2 lg:col-start-auto">
                                <p class="font-mono text-xs leading-none text-muted uppercase">{{ __('EGS Group is responsible for') }}</p>
                                <p class="text-base leading-[1.4] tracking-[-0.02em] text-ink">{{ $stage['egs_role'] }}</p>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    {{-- Popular routes: the arrow opens the quote form with the route filled in --}}
    @if ($this->routes->isNotEmpty())
        <section class="container-page flex flex-col gap-10 pt-16 md:gap-12 md:pt-20 lg:gap-14 lg:pt-32">
            <x-site.section-heading
                :label="__('Popular routes')"
                :title="$content['routes_heading'] ?? ''"
                :description="$content['routes_text'] ?? null"
            />

            <ul class="border-t border-line">
                @foreach ($this->routes as $route)
                    @php
                        $origin = $route->translate('origin');
                        $destination = $route->translate('destination');
                    @endphp
                    <li wire:key="route-{{ $route->id }}" x-data x-reveal class="reveal-rise group relative grid grid-cols-[1fr_auto] items-center gap-x-6 gap-y-4 border-b border-line py-6 lg:grid-cols-[minmax(0,1fr)_220px_160px_auto] lg:gap-x-10 lg:py-9 xl:grid-cols-[700px_320px_1fr_auto]">
                        <p class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[28px] leading-[1.2] tracking-[-0.04em] text-ink md:gap-x-5 md:text-[40px]">
                            <span>{{ $origin }}</span>
                            <x-icons.arrow-right-small class="size-6 shrink-0 text-muted md:size-8" />
                            <span>{{ $destination }}</span>
                        </p>

                        <ul class="col-start-1 flex flex-wrap gap-2 lg:col-start-2 lg:row-start-1" aria-label="{{ __('Transport') }}">
                            @foreach ($route->transport_modes ?? [] as $mode)
                                <li class="inline-flex h-[26px] items-center rounded-[4px] border border-faint bg-mist px-3 font-mono text-xs leading-none text-ink uppercase">{{ $mode->getLabel() }}</li>
                            @endforeach
                        </ul>

                        @if (filled($transit = $route->translate('transit_time')))
                            <div class="col-start-1 flex flex-col gap-1 lg:col-start-3 lg:row-start-1">
                                <p class="font-mono text-xs leading-none text-muted uppercase">{{ __('Transit time') }}</p>
                                <p class="text-lg leading-[1.3] tracking-[-0.02em] text-ink lg:text-xl">{{ $transit }}</p>
                            </div>
                        @endif

                        <a
                            href="{{ localized_route('quote', ['from' => $origin, 'to' => $destination]) }}"
                            class="col-start-2 row-span-3 row-start-1 flex size-11 items-center justify-center rounded-full bg-mist text-ink transition after:absolute after:inset-0 group-hover:bg-brand group-hover:text-white lg:col-start-4 lg:row-span-1"
                            aria-label="{{ __('Request a quote for :route', ['route' => "{$origin} → {$destination}"]) }}"
                        >
                            <x-icons.arrow-up-right class="size-5" />
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <x-site.quote-cta />
</div>
