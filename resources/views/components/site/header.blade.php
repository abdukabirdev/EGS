<header
    x-data="{ menuOpen: false }"
    x-on:keydown.escape.window="menuOpen = false"
    class="absolute inset-x-0 top-0 z-30"
>
    <div class="container-page grid grid-cols-[1fr_auto_1fr] items-center pt-4 md:pt-6 xl:pt-8">
        <a href="{{ route('home') }}" class="justify-self-start text-white" aria-label="EGS Group">
            <x-icons.logo class="h-7 w-auto md:h-9" />
        </a>

        <button
            type="button"
            class="cursor-pointer justify-self-center p-2 text-white transition hover:opacity-70 max-md:col-start-3 max-md:justify-self-end"
            x-on:click="menuOpen = true"
            aria-label="{{ __('Open menu') }}"
        >
            <x-icons.dots-grid class="size-6" />
        </button>

        <x-site.quote-button class="justify-self-end bg-white px-5 py-2.5 text-base text-ink hover:bg-white/85 max-md:hidden" />
    </div>

    {{-- Full-screen menu --}}
    <div
        x-cloak
        x-show="menuOpen"
        x-transition.opacity.duration.300ms
        x-trap.noscroll="menuOpen"
        class="fixed inset-0 z-50 overflow-y-auto bg-night text-white"
        role="dialog"
        aria-modal="true"
        aria-label="{{ __('Menu') }}"
    >
        <div class="container-page flex min-h-full flex-col pt-4 pb-8 md:pt-6 xl:pt-8">
            <div class="grid grid-cols-[1fr_auto_1fr] items-center">
                <a href="{{ route('home') }}" class="justify-self-start" aria-label="EGS Group">
                    <x-icons.logo class="h-7 w-auto md:h-9" />
                </a>
                <button
                    type="button"
                    class="cursor-pointer justify-self-center p-2 transition hover:opacity-70 max-md:col-start-3 max-md:justify-self-end"
                    x-on:click="menuOpen = false"
                    aria-label="{{ __('Close menu') }}"
                >
                    <x-icons.close class="size-6" />
                </button>
            </div>

            <div class="mt-16 grid flex-1 gap-12 md:mt-24 md:grid-cols-2">
                <nav aria-label="{{ __('Main navigation') }}">
                    <ul class="flex flex-col gap-2">
                        @foreach ($navigation as $item)
                            <li>
                                <a
                                    href="{{ $item['url'] }}"
                                    x-on:click="menuOpen = false"
                                    class="text-4xl tracking-tight text-white/40 transition hover:text-white md:text-6xl"
                                >{{ $item['label'] }}</a>
                            </li>
                        @endforeach
                    </ul>
                </nav>

                <div class="flex flex-col justify-end gap-10 md:items-end md:text-right">
                    <div class="flex gap-2" aria-label="{{ __('Language') }}">
                        @foreach ($locales as $code => $language)
                            <a
                                href="{{ route('locale.switch', $code) }}"
                                @class([
                                    'rounded-lg border px-4 py-2 font-mono text-sm uppercase transition',
                                    'border-white bg-white text-night' => app()->getLocale() === $code,
                                    'border-white/20 text-white/70 hover:border-white hover:text-white' => app()->getLocale() !== $code,
                                ])
                                title="{{ $language }}"
                                hreflang="{{ $code }}"
                            >{{ $code }}</a>
                        @endforeach
                    </div>

                    <div class="flex flex-col gap-2 text-2xl md:text-3xl">
                        @if (filled($contacts['email'] ?? null))
                            <a href="mailto:{{ $contacts['email'] }}" class="transition hover:text-white/70">{{ $contacts['email'] }}</a>
                        @endif
                        @if (filled($contacts['phone'] ?? null))
                            <a href="tel:{{ preg_replace('/[^\d+]/', '', $contacts['phone']) }}" class="transition hover:text-white/70">{{ $contacts['phone'] }}</a>
                        @endif
                    </div>

                    <x-site.quote-button
                        x-on:click.capture="menuOpen = false"
                        class="bg-white px-8 py-4 text-base text-ink hover:bg-white/85"
                    />
                </div>
            </div>
        </div>
    </div>
</header>
