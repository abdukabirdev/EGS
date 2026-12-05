{{--
    Cards of the shipping directions, each leading to its page: the country, the page heading, a short description and
    the typical transit time. `heading` adds a section heading above the cards (the solutions page); without it the cards
    are the page's own sections, so their titles are second-level headings.
--}}
@props(['directions', 'heading' => null])

@php($cardHeading = filled($heading) ? 'h3' : 'h2')

@if ($directions->isNotEmpty())
    <section {{ $attributes->class('container-page flex flex-col gap-10 md:gap-12') }}>
        @if (filled($heading))
            <x-site.section-heading :label="__('Shipping directions')" :title="$heading" />
        @endif

        <ul class="grid gap-4 md:grid-cols-2 md:[--reveal-step:150ms] lg:grid-cols-3 lg:gap-6">
            @foreach ($directions as $direction)
                <li wire:key="direction-{{ $direction->id }}" x-data x-reveal style="--reveal-index: {{ $loop->index % 3 }}" class="reveal-rise group relative flex flex-col justify-between gap-10 rounded-2xl bg-mist p-6 transition-colors hover:bg-brand-soft md:p-8 lg:min-h-[300px]">
                    <div class="flex items-start justify-between gap-4">
                        <span class="font-mono text-xs leading-none text-muted uppercase">{{ $direction->translate('country') }}</span>
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-white text-ink transition-colors group-hover:bg-brand group-hover:text-white" aria-hidden="true">
                            <x-icons.arrow-up-right class="size-5" />
                        </span>
                    </div>
                    <div class="flex flex-col gap-3">
                        <{{ $cardHeading }} class="text-2xl leading-[1.2] tracking-[-0.03em] text-ink lg:text-[28px]">
                            <a href="{{ localized_route('directions.show', $direction) }}" class="after:absolute after:inset-0">{{ $direction->translate('title') }}</a>
                        </{{ $cardHeading }}>
                        @if (filled($summary = $direction->translate('summary')))
                            <p class="text-base leading-[1.4] tracking-[-0.02em] text-muted">{{ $summary }}</p>
                        @endif
                        @if (filled($transit = $direction->translate('transit_time')))
                            <p class="mt-2 font-mono text-xs leading-none text-ink uppercase">{{ __('Transit') }}: {{ $transit }}</p>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    </section>
@endif
