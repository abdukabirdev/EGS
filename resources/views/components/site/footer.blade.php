{{-- The earth video behind the footer loads and plays only while the footer is on screen; with reduced motion, on phones
     and with the data saver on only the still photo shows (the video is a large file and only decorates the footer). --}}
<footer
    id="contact"
    x-data="{
        stillOnly: window.matchMedia('(prefers-reduced-motion: reduce), (max-width: 767px)').matches || navigator.connection?.saveData === true,
    }"
    x-intersect:enter="stillOnly || $refs.video.play().catch(() => {})"
    x-intersect:leave="$refs.video.pause()"
    class="relative isolate overflow-hidden bg-black text-white"
>
    <x-site.img
        :src="asset('images/footer-earth.jpg')"
        alt=""
        loading="lazy"
        class="absolute inset-0 -z-20 size-full object-cover object-center lg:object-top"
    />
    <video
        x-ref="video"
        src="{{ asset('videos/footer-earth.mp4') }}"
        muted
        loop
        playsinline
        preload="none"
        aria-hidden="true"
        class="absolute inset-0 -z-20 size-full object-cover object-center motion-reduce:hidden"
    ></video>
    {{-- The photo is darkened all over (most behind the heading at the top) so the white text stays readable on the bright parts of the earth. --}}
    <div class="absolute inset-0 -z-10 bg-[linear-gradient(to_bottom,rgb(0_0_0/0.7),rgb(0_0_0/0.45)_45%,rgb(0_0_0/0.6))]"></div>

    {{-- On desktop the footer is as tall as the design (about 990px) but never taller than the window: on shorter screens
         the empty space in the middle shrinks, so the heading isn't cut off at the top when the page is scrolled to the end. --}}
    <div class="container-page flex flex-col gap-16 pt-8 pb-8 md:pt-16 lg:min-h-[min(100svh,62rem)] lg:justify-between">
        <div class="flex flex-col gap-12 lg:h-[280px] lg:flex-row lg:justify-between lg:gap-0">
            <div class="flex flex-col items-start gap-6 lg:w-[612px]">
                <div class="flex flex-col gap-3 lg:w-[411px]">
                    <h2 class="text-[32px] leading-[1.2] font-medium tracking-[-0.03em] md:max-w-[589px] md:text-5xl md:leading-[1.4] md:tracking-[-0.04em] lg:text-[32px] lg:leading-[1.2] lg:font-normal lg:tracking-[-0.02em]">{{ $footerContent['heading'] ?? '' }}</h2>
                    @if (filled($footerContent['text'] ?? null))
                        <p class="max-w-[317px] text-base leading-[1.4] tracking-[-0.02em] text-white/65 md:max-w-[601px] md:text-2xl lg:text-xl lg:leading-[1.3]">{{ $footerContent['text'] }}</p>
                    @endif
                </div>
                <x-site.quote-button variant="white">
                    {{ __('Request a Quote') }}
                </x-site.quote-button>
            </div>

            <div class="flex text-2xl leading-[1.4] tracking-[-0.04em] max-md:hidden md:gap-16 lg:justify-end lg:gap-32 lg:text-xl lg:leading-[1.2]">
                <nav class="flex flex-col gap-6 max-lg:flex-1 lg:gap-8" aria-label="{{ __('Footer navigation') }}">
                    <p>{{ __('Navigation') }}</p>
                    <ul class="flex flex-col gap-3 lg:gap-4">
                        @foreach ($navigation as $item)
                            <li><a href="{{ $item['url'] }}" class="transition hover:text-white/70">{{ $item['label'] }}</a></li>
                        @endforeach
                    </ul>
                </nav>

                <div class="flex flex-col gap-6 max-lg:flex-1 lg:gap-8">
                    <p>{{ __('Links') }}</p>
                    <ul class="flex flex-col gap-3 lg:gap-4">
                        <li><a href="{{ $vacanciesUrl }}" target="_blank" rel="noopener" class="transition hover:text-white/70">{{ __('Vacancies') }}</a></li>
                        @foreach (['instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'twitter' => 'Twitter', 'facebook' => 'Facebook'] as $network => $label)
                            @if (filled($contacts[$network] ?? null))
                                <li><a href="{{ $contacts[$network] }}" target="_blank" rel="noopener" class="transition hover:text-white/70">{{ $label }}</a></li>
                            @endif
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>

        <div class="flex flex-col gap-8 md:gap-11">
            @php($emails = array_filter([__('Business') => $contacts['sales_email'] ?? null, __('Careers') => $contacts['careers_email'] ?? null]))
            @if (filled($company['address'] ?? null) || $emails !== [])
                <dl class="grid gap-6 text-base leading-[1.4] tracking-[-0.02em] md:grid-cols-3 md:gap-8 lg:flex lg:gap-x-32 lg:text-xl lg:leading-[1.3]">
                    @if (filled($company['address'] ?? null))
                        <div class="flex flex-col gap-1.5 lg:mr-auto lg:max-w-[612px]">
                            <dt class="text-sm text-white/60 lg:text-base">{{ __('Head office') }}</dt>
                            <dd>{{ $company['address'] }}</dd>
                        </div>
                    @endif
                    @foreach ($emails as $label => $email)
                        <div class="flex flex-col gap-1.5 lg:shrink-0">
                            <dt class="text-sm text-white/60 lg:text-base">{{ $label }}</dt>
                            <dd><a href="mailto:{{ $email }}" class="break-all transition hover:text-white/70">{{ $email }}</a></dd>
                        </div>
                    @endforeach
                </dl>
            @endif

            <div class="flex flex-col-reverse gap-8 md:flex-row md:items-center md:justify-between">
                <x-icons.logo class="h-auto w-full md:w-[220px] lg:w-[266px]" />

                <div class="flex flex-wrap justify-between gap-x-4 gap-y-2 text-base leading-[1.4] tracking-[-0.04em] md:flex-col md:gap-3 md:text-right md:text-2xl lg:text-left lg:text-[32px] lg:leading-[1.3]">
                    @if (filled($contacts['email'] ?? null))
                        <a href="mailto:{{ $contacts['email'] }}" class="transition hover:text-white/70">{{ $contacts['email'] }}</a>
                    @endif
                    @if (filled($contacts['phone'] ?? null))
                        <a href="tel:{{ preg_replace('/[^\d+]/', '', $contacts['phone']) }}" class="transition hover:text-white/70">{{ $contacts['phone'] }}</a>
                    @endif
                </div>
            </div>

            <div class="flex flex-col gap-2 border-t border-white/30 pt-8 text-base leading-[1.4] tracking-[-0.04em] md:flex-row md:items-end md:justify-between md:pt-11 lg:leading-[1.2]">
                <div class="flex flex-col gap-1 text-center md:text-left">
                    @if (filled($company['tagline'] ?? null))
                        <p class="text-white/60">{{ $company['tagline'] }}</p>
                    @endif
                    <p>© {{ now()->year }} EGS Group. {{ __('All rights reserved.') }}</p>
                </div>
                <div class="flex flex-wrap justify-between gap-x-4 gap-y-2 md:gap-6 lg:gap-x-20">
                    <a href="{{ localized_route('facts') }}" class="transition hover:text-white/70">{{ __('Company details') }}</a>
                    <a href="{{ localized_route('terms') }}" class="transition hover:text-white/70">{{ __('Terms of use') }}</a>
                    <a href="{{ localized_route('privacy') }}" class="transition hover:text-white/70">{{ __('Privacy Policy') }}</a>
                </div>
            </div>
        </div>
    </div>
</footer>
