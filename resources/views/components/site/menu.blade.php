{{-- Full-screen menu, opened from the header. Expects the `menuOpen` Alpine state of the header. --}}
<div
    x-cloak
    x-show="menuOpen"
    x-transition.opacity.duration.300ms
    x-trap.noscroll="menuOpen"
    data-lenis-prevent
    class="fixed inset-0 z-50 overflow-y-auto bg-abyss text-white"
    role="dialog"
    aria-modal="true"
    aria-label="{{ __('Menu') }}"
>
    <div class="grid min-h-full lg:h-full lg:min-h-[760px] lg:grid-cols-2 lg:grid-rows-[auto_1fr]">
        <div class="flex items-center justify-between gap-4 px-4 pt-4 pb-6 md:px-6 md:pt-6 lg:col-start-2 lg:row-start-1 lg:pt-11 lg:pr-12 lg:pb-0 lg:pl-14">
            <p class="text-[32px] leading-none font-medium tracking-[-0.04em] whitespace-nowrap md:text-5xl lg:text-[72px] lg:leading-[76px]">EGS Group</p>

            <div class="flex items-center gap-4 md:gap-6">
                <div class="flex gap-3 font-mono text-sm uppercase md:text-base" role="group" aria-label="{{ __('Language') }}">
                    @foreach ($locales as $code => $language)
                        <a
                            href="{{ \App\Support\Localization::switchUrl($code) }}"
                            @class([
                                'transition hover:text-white',
                                'text-white' => app()->getLocale() === $code,
                                'text-white/40' => app()->getLocale() !== $code,
                            ])
                            title="{{ $language }}"
                            hreflang="{{ $code }}"
                        >{{ $code }}</a>
                    @endforeach
                </div>

                <button
                    type="button"
                    class="cursor-pointer rounded-xl bg-white px-6 py-2.5 text-base leading-[1.4] text-ink transition hover:bg-white/85 md:px-8 md:py-3 md:text-xl"
                    x-on:click="menuOpen = false"
                >{{ __('Close') }}</button>
            </div>
        </div>

        <nav
            x-data="{ hovered: null, current: @js(collect($menuNavigation)->search(fn (array $item): bool => $item['current'])) }"
            class="flex flex-col border-white/12 lg:col-start-1 lg:row-span-2 lg:row-start-1 lg:h-full lg:border-r"
            aria-label="{{ __('Main navigation') }}"
        >
            @foreach ($menuNavigation as $item)
                <a
                    href="{{ $item['url'] }}"
                    x-on:click="menuOpen = false"
                    x-on:mouseenter="hovered = {{ $loop->index }}"
                    x-on:mouseleave="hovered = null"
                    class="group flex flex-1 items-center justify-between border-white/12 py-5 pr-4 pl-4 transition-[background-color,padding] duration-300 not-last:border-b md:pr-6 md:pl-6 lg:py-0 lg:pr-12 lg:pl-14"
                    x-bind:class="(hovered ?? current) === {{ $loop->index }} ? 'bg-brand border-transparent md:!pl-16 lg:!pl-[140px]' : ''"
                    @if ($item['current']) aria-current="page" @endif
                >
                    <span
                        class="text-[40px] leading-[1.1] tracking-[-0.04em] text-white/92 transition-colors md:text-[64px] lg:text-[96px] lg:leading-[104px] lg:tracking-[-4px]"
                        x-bind:class="(hovered ?? current) === {{ $loop->index }} && '!text-white'"
                    >{{ $item['label'] }}</span>
                    <span
                        class="flex size-12 shrink-0 items-center justify-center rounded-full border border-white/35 transition-colors lg:size-16"
                        x-bind:class="(hovered ?? current) === {{ $loop->index }} && '!border-white'"
                    >
                        <x-icons.arrow-right-small class="size-5" />
                    </span>
                </a>
            @endforeach
        </nav>

        <div class="flex flex-col px-4 pt-10 pb-8 md:px-6 lg:col-start-2 lg:row-start-2 lg:pt-0 lg:pr-12 lg:pb-11 lg:pl-14">
            <div class="flex flex-col gap-3 pt-7 font-mono text-sm leading-[1.3] tracking-[-0.03em] uppercase md:text-base lg:leading-none">
                @if (filled($company['tagline'] ?? null))
                    <p>{{ $company['tagline'] }}</p>
                @endif
                @if (filled($company['address'] ?? null))
                    <p>{{ $company['address'] }}</p>
                @endif
                @if (filled($contacts['office_phone'] ?? null))
                    <a href="tel:{{ preg_replace('/[^\d+]/', '', $contacts['office_phone']) }}" class="text-white/60 transition hover:text-white">{{ $contacts['office_phone'] }}</a>
                @endif
            </div>

            <div class="pt-9">
                <a
                    href="{{ $contacts['account_url'] ?? localized_route('contacts') }}"
                    x-on:click="menuOpen = false"
                    class="group flex items-center gap-4 rounded-[20px] border border-white/14 bg-white/6 p-4 transition hover:bg-white/10"
                >
                    <span class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-brand">
                        <x-icons.user class="size-[30px]" />
                    </span>
                    <span class="flex min-w-0 flex-1 flex-col gap-1">
                        <span class="text-[22px] font-medium tracking-[-0.4px]">{{ __('Personal account') }}</span>
                        <span class="text-sm text-white/55">{{ __('Track shipments, documents and invoices') }}</span>
                    </span>
                    <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-white text-abyss transition group-hover:scale-105">
                        <x-icons.arrow-right-small class="size-5" />
                    </span>
                </a>
            </div>

            <div class="min-h-12 flex-1"></div>

            <div class="grid grid-cols-2 gap-x-6 gap-y-10">
                <div class="flex flex-col gap-3">
                    <p class="text-xl font-medium">{{ __('Business') }}</p>
                    @if (filled($contacts['sales_email'] ?? null))
                        <a href="mailto:{{ $contacts['sales_email'] }}" class="text-base break-all text-white/60 transition hover:text-white">{{ $contacts['sales_email'] }}</a>
                    @endif
                </div>
                <div class="flex flex-col gap-3">
                    <p class="text-xl font-medium">{{ __('Careers') }}</p>
                    @if (filled($contacts['careers_email'] ?? null))
                        <a href="mailto:{{ $contacts['careers_email'] }}" class="text-base break-all text-white/60 transition hover:text-white">{{ $contacts['careers_email'] }}</a>
                    @endif
                </div>
                <div class="flex flex-col gap-3">
                    <p class="text-xl font-medium">{{ __('Social') }}</p>
                    <ul class="flex flex-col gap-2.5 text-base text-white/60">
                        @foreach (['linkedin' => 'LinkedIn', 'instagram' => 'Instagram', 'telegram' => 'Telegram'] as $network => $label)
                            @if (filled($contacts[$network] ?? null))
                                <li><a href="{{ $contacts[$network] }}" target="_blank" rel="noopener" class="transition hover:text-white">{{ $label }}</a></li>
                            @endif
                        @endforeach
                    </ul>
                </div>
                <div class="flex flex-col gap-3">
                    <p class="text-xl font-medium">{{ __('Legal') }}</p>
                    <ul class="flex flex-col gap-2.5 text-base text-white/60">
                        <li><a href="{{ localized_route('privacy') }}" class="transition hover:text-white">{{ __('Privacy policy') }}</a></li>
                        <li><a href="{{ localized_route('terms') }}" class="transition hover:text-white">{{ __('Terms of use') }}</a></li>
                    </ul>
                </div>
            </div>

            <div class="min-h-12 flex-1"></div>

            <div class="flex items-end justify-between gap-4 border-t border-white/12 pt-7">
                <p class="text-[13px] tracking-[0.5px] text-white/55 uppercase">{{ __('Global cargo transportation') }}</p>
                <p class="text-[64px] leading-none tracking-[-0.05em] md:text-[96px] lg:text-[120px] lg:leading-[112px] lg:tracking-[-6px]">©{{ now()->year }}</p>
            </div>
        </div>
    </div>
</div>
