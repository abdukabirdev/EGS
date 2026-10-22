<footer id="contact" class="relative isolate overflow-hidden bg-black text-white">
    <img
        src="{{ asset('images/footer-earth.jpg') }}"
        alt=""
        loading="lazy"
        class="absolute inset-0 -z-10 size-full object-cover object-[70%_top]"
    >

    <div class="container-page flex flex-col gap-16 pt-16 pb-8 md:pt-20 md:pb-10">
        <div class="flex flex-col justify-between gap-12 lg:flex-row">
            <div class="max-w-md">
                <h2 class="max-w-xs text-3xl leading-tight md:text-[2rem]">{{ $footerContent['heading'] ?? '' }}</h2>
                @if (filled($footerContent['text'] ?? null))
                    <p class="mt-4 text-lg leading-snug md:text-xl">{{ $footerContent['text'] }}</p>
                @endif
                <x-site.quote-button class="mt-8 bg-white px-8 py-4 text-base text-ink hover:bg-white/85">
                    {{ __('Request a Quote') }}
                </x-site.quote-button>
            </div>

            <div class="flex gap-16 text-lg md:gap-32 md:text-xl">
                <nav aria-label="{{ __('Footer navigation') }}">
                    <p>{{ __('Navigation') }}</p>
                    <ul class="mt-6 flex flex-col gap-3 md:mt-8 md:gap-4">
                        @foreach ($navigation as $item)
                            <li><a href="{{ $item['url'] }}" class="transition hover:text-white/70">{{ $item['label'] }}</a></li>
                        @endforeach
                    </ul>
                </nav>

                <div>
                    <p>{{ __('Links') }}</p>
                    <ul class="mt-6 flex flex-col gap-3 md:mt-8 md:gap-4">
                        @foreach (['linkedin' => 'LinkedIn', 'twitter' => 'Twitter', 'facebook' => 'Facebook'] as $network => $label)
                            @if (filled($contacts[$network] ?? null))
                                <li><a href="{{ $contacts[$network] }}" target="_blank" rel="noopener" class="transition hover:text-white/70">{{ $label }}</a></li>
                            @endif
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>

        <div class="mt-8 flex flex-col justify-between gap-10 md:mt-40 md:flex-row md:items-end">
            <x-icons.logo class="h-16 w-auto self-start md:h-[100px]" />

            <div class="flex flex-col gap-2 text-2xl md:text-[2rem] md:leading-tight">
                @if (filled($contacts['email'] ?? null))
                    <a href="mailto:{{ $contacts['email'] }}" class="transition hover:text-white/70">{{ $contacts['email'] }}</a>
                @endif
                @if (filled($contacts['phone'] ?? null))
                    <a href="tel:{{ preg_replace('/[^\d+]/', '', $contacts['phone']) }}" class="transition hover:text-white/70">{{ $contacts['phone'] }}</a>
                @endif
            </div>
        </div>

        <div class="flex flex-col justify-between gap-4 border-t border-white/25 pt-8 text-sm md:flex-row md:text-base">
            <p>© {{ now()->year }} EGS Group, Inc. {{ __('All rights reserved.') }}</p>
            <div class="flex gap-8 md:gap-32">
                <a href="#" class="transition hover:text-white/70">{{ __('Terms of use') }}</a>
                <a href="#" class="transition hover:text-white/70">{{ __('Privacy Policy') }}</a>
            </div>
        </div>
    </div>
</footer>
