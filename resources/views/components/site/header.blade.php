@props(['dark' => false])

{{--
    Dark: floats over the full-screen hero of the home page without a logo while the big wordmark at the bottom of the hero is in view;
    once the page scrolling over the hero covers the wordmark (or the 3D hero fades it out as its story starts), the logo shows up in the header. Past the top it gets a dark, blurred backdrop so the white icons stay readable.
    Light: the white bar of the inner pages, which stays on top while the page scrolls.
    Both slide out of view while the page scrolls down and come back as soon as it scrolls up (or a link in them gets the focus).
    The blur lives on a backdrop layer and the menu next to the header, not inside it: the slide (a transform) and a backdrop filter
    on the header would pin the fixed full-screen menu inside it. The wrapper uses `display: contents`, so the light header stays sticky to the page.
--}}
<div
    x-data="{
        menuOpen: false,
        scrolled: false,
        heroLogoCovered: false,
        hiddenByScroll: false,
        lastScrollY: 0,
        onScroll() {
            const scrollY = Math.max(window.scrollY, 0);

            this.scrolled = scrollY > 40;
            this.heroLogoCovered = this.isHeroLogoCovered();

            if (this.menuOpen || Math.abs(scrollY - this.lastScrollY) < 8) {
                return;
            }

            this.hiddenByScroll = scrollY > this.lastScrollY && scrollY > 120;
            this.lastScrollY = scrollY;
        },
        isHeroLogoCovered() {
            const heroLogo = document.querySelector('[data-hero-logo]');
            const heroCover = document.querySelector('[data-hero-cover]');

            if (! heroLogo || ! heroCover) {
                return false;
            }

            if (heroLogo.checkVisibility?.({ visibilityProperty: true }) === false) {
                return true;
            }

            return heroCover.getBoundingClientRect().top <= heroLogo.getBoundingClientRect().top;
        },
    }"
    x-init="onScroll()"
    x-on:scroll.window.passive="onScroll()"
    x-on:hero-logo-change.window="heroLogoCovered = isHeroLogoCovered()"
    x-on:keydown.escape.window="menuOpen = false"
    class="contents"
>
    <header
        @class([
            'inset-x-0 top-0 z-30 transition-transform duration-500 ease-[cubic-bezier(0.22,1,0.36,1)]',
            'fixed' => $dark,
            'sticky' => ! $dark,
        ])
        x-bind:class="hiddenByScroll && '-translate-y-[calc(100%+2rem)]'"
        x-on:focusin="hiddenByScroll = false"
    >
        @if ($dark)
            <div
                x-cloak
                class="pointer-events-none absolute inset-x-0 top-0 h-20 bg-linear-to-b from-black/85 to-black/30 mask-b-from-65% backdrop-blur-md transition-opacity duration-300 md:h-24 lg:h-[104px]"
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
            @if ($dark)
                {{-- Fades instead of leaving the layout, so the grid always keeps its three cells and the button never wraps to a second row. --}}
                <a
                    href="{{ localized_route('home') }}"
                    class="invisible justify-self-start text-white opacity-0 transition-[opacity,visibility] duration-300"
                    x-bind:class="{ 'invisible opacity-0': ! heroLogoCovered }"
                    aria-label="EGS Group"
                >
                    <x-icons.logo class="h-9 w-auto" />
                </a>
            @else
                <a href="{{ localized_route('home') }}" class="justify-self-start text-heading" aria-label="EGS Group">
                    <x-icons.logo class="h-9 w-auto" />
                </a>
            @endif

            <button
                type="button"
                @class(['cursor-pointer justify-self-center transition hover:opacity-70', 'text-white' => $dark, 'text-heading' => ! $dark])
                x-on:click="menuOpen = true"
                aria-label="{{ __('Open menu') }}"
            >
                <x-icons.dots-grid class="size-7" />
            </button>

            <x-site.quote-button :variant="$dark ? 'white' : 'primary'" size="sm" class="justify-self-end max-md:hidden" />
        </div>
    </header>

    <x-site.menu />
</div>
