@props(['dark' => false])

{{--
    Dark: floats over the full-screen hero of the home page; past the hero it gets a dark, blurred backdrop so the white logo and icons stay readable.
    Light: the white bar of the inner pages, which stays on top while the page scrolls.
    The blur lives on a backdrop layer, not on the header itself: a backdrop filter on the header would pin the fixed full-screen menu inside it.
--}}
<header
    x-data="{ menuOpen: false, scrolled: false }"
    x-init="scrolled = window.scrollY > 40"
    x-on:scroll.window.passive="scrolled = window.scrollY > 40"
    x-on:keydown.escape.window="menuOpen = false"
    @class([
        'inset-x-0 top-0 z-30',
        'fixed' => $dark,
        'sticky' => ! $dark,
    ])
>
    @if ($dark)
        <div
            x-cloak
            class="pointer-events-none absolute inset-x-0 top-0 h-20 bg-linear-to-b from-black/60 to-transparent mask-b-from-40% backdrop-blur-md transition-opacity duration-300 md:h-24 lg:h-[104px]"
            x-bind:class="scrolled ? 'opacity-100' : 'opacity-0'"
            aria-hidden="true"
        ></div>
    @else
        <div
            class="pointer-events-none absolute inset-0 bg-white/90 backdrop-blur-md transition-shadow duration-300"
            x-bind:class="scrolled && 'shadow-[0_1px_0_rgb(0_0_0/0.08)]'"
            aria-hidden="true"
        ></div>
    @endif

    <div @class([
        'relative container-page flex items-center justify-between md:grid md:grid-cols-[1fr_auto_1fr]',
        'pt-4 md:h-[68px] md:pt-6 lg:h-[72px] lg:pt-8' => $dark,
        'h-16 md:h-20 lg:h-[88px]' => ! $dark,
    ])>
        <a href="{{ localized_route('home') }}" @class(['justify-self-start', 'text-white' => $dark, 'text-heading' => ! $dark]) aria-label="EGS Group">
            <x-icons.logo class="h-9 w-auto" />
        </a>

        <button
            type="button"
            @class(['cursor-pointer justify-self-center transition hover:opacity-70', 'text-white' => $dark, 'text-heading' => ! $dark])
            x-on:click="menuOpen = true"
            aria-label="{{ __('Open menu') }}"
        >
            <x-icons.dots-grid class="size-7" />
        </button>

        <x-site.quote-button @class([
            'h-10 justify-self-end px-5 text-base leading-[1.2] tracking-[-0.02em] max-md:hidden',
            'bg-white text-ink hover:bg-white/85' => $dark,
            'bg-brand text-white hover:bg-brand/85' => ! $dark,
        ]) />
    </div>

    <x-site.menu />
</header>
