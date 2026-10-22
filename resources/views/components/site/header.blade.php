<header
    x-data="{ menuOpen: false }"
    x-on:keydown.escape.window="menuOpen = false"
    class="absolute inset-x-0 top-0 z-30"
>
    <div class="container-page flex items-center justify-between pt-4 md:grid md:h-[68px] md:grid-cols-[1fr_auto_1fr] md:pt-6 lg:h-[72px] lg:pt-8">
        <a href="{{ route('home') }}" class="justify-self-start text-white" aria-label="EGS Group">
            <x-icons.logo class="h-9 w-auto" />
        </a>

        <button
            type="button"
            class="cursor-pointer justify-self-center text-white transition hover:opacity-70"
            x-on:click="menuOpen = true"
            aria-label="{{ __('Open menu') }}"
        >
            <x-icons.dots-grid class="size-7" />
        </button>

        <x-site.quote-button class="h-10 justify-self-end bg-white px-5 text-base leading-[1.2] tracking-[-0.02em] text-ink hover:bg-white/85 max-md:hidden" />
    </div>

    <x-site.menu />
</header>
