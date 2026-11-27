{{-- Breadcrumbs, the page title and its short description, as at the top of every inner page. `breadcrumbs` maps labels to URLs; the last one is the current page; `compact` sets a smaller title. --}}
@props(['title', 'intro' => null, 'breadcrumbs' => [], 'compact' => false])
@use('App\Support\Headline')

<section {{ $attributes->class('container-page pt-6 md:pt-12 lg:pt-24') }}>
    <nav aria-label="{{ __('Breadcrumbs') }}">
        <ol class="flex flex-wrap items-center gap-3 font-mono text-xs leading-none text-muted uppercase">
            <li><a href="{{ localized_route('home') }}" class="transition hover:text-ink">{{ __('Home') }}</a></li>
            @foreach ($breadcrumbs as $label => $url)
                <li aria-hidden="true">/</li>
                <li>
                    @if ($loop->last)
                        <span class="text-ink" aria-current="page">{{ $label }}</span>
                    @else
                        <a href="{{ $url }}" class="transition hover:text-ink">{{ $label }}</a>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>

    <div class="mt-6 flex flex-col gap-4 border-b border-line pb-8 md:mt-8 md:gap-6 md:pb-10 lg:mt-10 lg:flex-row lg:flex-wrap lg:items-end lg:justify-between lg:gap-x-16 lg:gap-y-6">
        <h1 @class([
            'text-5xl leading-[1.05] font-medium tracking-[-0.04em] text-ink max-xs:text-[40px] max-md:hyphens-auto max-sm:text-[42px] md:text-7xl lg:grow lg:basis-[min-content]',
            'lg:text-[96px]' => ! $compact,
            'lg:text-[80px]' => $compact,
        ])>{{ Headline::html($title) }}</h1>
        @if (filled($intro))
            <p class="text-base leading-[1.5] tracking-[-0.02em] text-muted md:max-w-[560px] md:text-xl md:leading-8 lg:mb-0.5 lg:w-[560px] lg:shrink-0">{{ $intro }}</p>
        @endif
    </div>
</section>
