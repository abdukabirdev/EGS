{{--
    The button of the site. Its look is chosen in the admin panel (App\Enums\ButtonStyle, "Главная и контакты" → "Оформление"):
    - tactical (the default, recommended by the designer), after the "Tactical Button" of the Framer marketplace: a flat background inside
      four corner brackets with an uppercase monospaced label. On hover the brackets spread out, the background draws in and the label is
      decoded from random signs (the `tactical-button` utility and the `tacticalButton` Alpine component, resources/js/tactical-button.js);
    - fluid glass: the rounded button of the design; the primary and white ones are painted as liquid glass (x-site.fluid-glass);
    - classic: the rounded button of the design.

    Renders a link when an `href` is given, a `span` with `as="span"` (the button of a card that is a link itself; mark the card with
    `data-tactical-trigger` so hovering it plays the tactical effect). Variants for light backgrounds: `primary` (brand blue), `secondary`,
    `soft` and `outline`; `white` is for dark ones. `size="sm"` is the 40px button of the header.
--}}
@use('App\Enums\ButtonStyle')
@props(['href' => null, 'variant' => 'primary', 'icon' => null, 'size' => 'md', 'as' => null])

@php
    $style = ButtonStyle::current();
    $tag = $as ?? ($href ? 'a' : 'button');
    $isTactical = $style === ButtonStyle::Tactical;
    $isFluidGlass = $style === ButtonStyle::FluidGlass && ! in_array($variant, ['secondary', 'soft', 'outline'], true);

    $look = $isTactical ? [
        'tactical-button text-sm leading-none uppercase',
        $size === 'sm' ? 'px-5 py-[13px]' : 'px-5 py-5 md:px-7',
        match ($variant) {
            'secondary' => 'text-ink [--tactical-bg:var(--color-mist)] [--tactical-corner:rgb(51_51_51/0.35)]',
            'soft' => 'text-brand [--tactical-bg:var(--color-brand-soft)] [--tactical-corner:rgb(0_122_255/0.45)]',
            'outline' => 'text-ink [--tactical-bg:var(--color-white)] [--tactical-border:inset_0_0_0_1px_var(--color-line)] [--tactical-corner:rgb(51_51_51/0.35)]',
            'white' => 'text-ink [--tactical-bg:var(--color-white)] [--tactical-corner:rgb(51_51_51/0.35)] [--tactical-corner-spread:rgb(255_255_255/0.7)]',
            default => 'text-white [--tactical-bg:var(--color-brand)] [--tactical-corner:rgb(255_255_255/0.6)] [--tactical-corner-spread:var(--color-brand)]',
        },
    ] : [
        'font-medium transition',
        $size === 'sm' ? 'rounded-lg px-5 py-2.5 text-base leading-[1.2] tracking-[-0.02em]' : 'rounded-xl px-6 py-4 text-base leading-[1.4] md:px-8',
        $isFluidGlass ? match ($variant) {
            'white' => 'fluid-glass bg-white text-ink [--fluid-glow:var(--color-brand)]',
            default => 'fluid-glass bg-brand text-white [--fluid-glow:var(--color-white)]',
        } : match ($variant) {
            'secondary' => 'bg-mist text-ink hover:bg-line',
            'soft' => 'bg-brand-soft text-brand hover:bg-brand hover:text-white',
            'outline' => 'border border-line bg-white text-ink hover:bg-mist',
            'white' => 'bg-white text-ink hover:bg-white/85',
            default => 'bg-brand text-white hover:bg-brand/85',
        },
    ];

    $classes = Arr::toCssClasses([
        'inline-flex cursor-pointer items-center justify-center gap-2 whitespace-nowrap disabled:cursor-default disabled:opacity-60',
        ...$look,
    ]);
    $attributes = $attributes->merge(array_filter([
        'href' => $tag === 'a' ? $href : null,
        'type' => $tag === 'button' ? 'button' : null,
        'x-data' => match (true) {
            $isTactical => 'tacticalButton',
            $isFluidGlass => 'fluidGlass',
            default => null,
        },
    ]));
@endphp

<{{ $tag }} {{ $attributes->class($classes) }}>
    @if ($isTactical)
        <span data-tactical-bg aria-hidden="true"></span>
        @foreach (['top-left', 'bottom-left', 'bottom-right', 'top-right'] as $corner)
            <span data-tactical-corner="{{ $corner }}" aria-hidden="true"></span>
        @endforeach
        <span data-tactical-label>
            {{ $slot }}
            @if ($icon)
                <x-dynamic-component :component="'icons.'.$icon" class="size-[18px] shrink-0" />
            @endif
        </span>
    @else
        @if ($isFluidGlass)
            <x-site.fluid-glass />
        @endif
        {{ $slot }}
        @if ($icon)
            <x-dynamic-component :component="'icons.'.$icon" class="size-5 shrink-0" />
        @endif
    @endif
</{{ $tag }}>
