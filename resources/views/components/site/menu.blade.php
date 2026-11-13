{{-- Menu, opened from the header: a white panel that drops over the top of the page, with a numbered row and a short note for every page. Expects the `menuOpen` Alpine state of the header. --}}
<div
    x-cloak
    x-show="menuOpen"
    x-transition.opacity.duration.300ms
    x-trap.noscroll="menuOpen"
    class="fixed inset-0 z-50"
    role="dialog"
    aria-modal="true"
    aria-label="{{ __('Menu') }}"
>
    <div class="absolute inset-0 bg-black/55" x-on:click="menuOpen = false" aria-hidden="true"></div>

    <div
        x-show="menuOpen"
        x-transition:enter="transition-transform duration-500 ease-[cubic-bezier(0.22,1,0.36,1)]"
        x-transition:enter-start="-translate-y-full"
        x-transition:enter-end="translate-y-0"
        x-transition:leave="transition-transform duration-300 ease-in"
        x-transition:leave-start="translate-y-0"
        x-transition:leave-end="-translate-y-full"
        data-lenis-prevent
        class="relative max-h-svh overflow-y-auto bg-white text-heading shadow-[0_24px_60px_rgb(0_0_0/0.25)]"
    >
        <div class="container-page flex h-16 items-center justify-between md:h-20 lg:h-[88px]">
            <a href="{{ localized_route('home') }}" x-on:click="menuOpen = false" aria-label="EGS Group">
                <x-icons.logo class="h-9 w-auto" />
            </a>

            <div class="flex items-center gap-5 font-mono text-xs tracking-[0.08em] uppercase md:gap-8">
                <div class="flex gap-3" role="group" aria-label="{{ __('Language') }}">
                    @foreach ($locales as $code => $language)
                        <a
                            href="{{ \App\Support\Localization::switchUrl($code) }}"
                            @class([
                                'transition hover:text-heading',
                                'text-heading' => app()->getLocale() === $code,
                                'text-heading/35' => app()->getLocale() !== $code,
                            ])
                            title="{{ $language }}"
                            hreflang="{{ $code }}"
                        >{{ $code }}</a>
                    @endforeach
                </div>

                <button type="button" class="flex cursor-pointer items-center gap-2 uppercase transition hover:text-brand" x-on:click="menuOpen = false">
                    {{ __('Close') }}
                    <x-icons.close class="size-3.5" />
                </button>
            </div>
        </div>

        <nav aria-label="{{ __('Main navigation') }}">
            <ul>
                @foreach ($menuNavigation as $item)
                    <li class="border-t border-black/8">
                        <a
                            href="{{ $item['url'] }}"
                            x-on:click="menuOpen = false"
                            class="group container-page flex items-center gap-4 py-4 md:py-5"
                            @if ($item['current']) aria-current="page" @endif
                            @if ($item['external']) target="_blank" rel="noopener" @endif
                        >
                            <span @class([
                                'w-10 shrink-0 font-mono text-[11px] tracking-[0.08em] transition-colors group-hover:text-brand md:w-16 lg:w-[108px]',
                                'text-brand' => $item['current'],
                                'text-heading/35' => ! $item['current'],
                            ])>{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <span @class([
                                'min-w-0 flex-1 text-[22px] leading-[1.15] tracking-[-0.03em] transition-[color,translate] duration-300 group-hover:translate-x-2 group-hover:text-brand md:text-[28px] lg:text-[32px]',
                                'text-brand' => $item['current'],
                            ])>{{ $item['label'] }}@if ($item['external'])<x-icons.arrow-up-right class="ml-2 inline-block size-[0.6em] align-[0.1em]" />@endif</span>
                            <span class="shrink-0 text-right font-mono text-[11px] tracking-[0.04em] text-heading/50 transition-colors group-hover:text-heading max-xs:hidden">{{ $item['note'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
    </div>
</div>
