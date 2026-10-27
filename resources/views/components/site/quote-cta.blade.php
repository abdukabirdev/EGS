{{-- The "Let's get your cargo moving" block that invites to request a quote (home and solutions pages); its texts come from the "quote" settings group. --}}
@php
    $quote = \App\Models\Setting::localizedGroup('quote');
    $image = filled($quote['image'] ?? null) ? Storage::disk('public')->url($quote['image']) : null;
@endphp

<section {{ $attributes->class('container-page flex flex-col gap-8 py-16 md:py-20 lg:flex-row lg:items-center lg:gap-4 lg:py-32') }}>
    <div class="flex flex-col gap-8 md:gap-9 lg:flex-1">
        <div class="flex flex-col gap-4 md:gap-6">
            <x-site.section-label>{{ __('Request a quote') }}</x-site.section-label>
            <div class="flex flex-col gap-6">
                <h2 class="text-4xl leading-[1.12] font-medium tracking-[-0.04em] text-ink md:text-6xl lg:max-w-[519px] lg:text-[64px] lg:leading-[1.1]">{{ $quote['heading'] ?? '' }}</h2>
                @if (filled($quote['text'] ?? null))
                    <p class="text-base leading-[1.4] tracking-[-0.02em] text-muted md:text-xl lg:max-w-[582px] lg:leading-8">{{ $quote['text'] }}</p>
                @endif
            </div>
        </div>
        <div class="flex gap-3 lg:gap-4">
            <x-site.quote-button class="flex-1 rounded-xl bg-brand px-6 py-4 text-base leading-[1.4] font-medium text-white hover:bg-brand/85 md:w-[190px] md:flex-none lg:w-auto lg:px-8">
                {{ __('Request a Quote') }}
            </x-site.quote-button>
            <a href="{{ filled($trackingUrl = \App\Models\Setting::group('contacts')['account_url'] ?? null) ? $trackingUrl : localized_route('contacts') }}" class="inline-flex flex-1 items-center justify-center rounded-xl bg-mist px-6 py-4 text-base leading-[1.4] font-medium text-ink transition hover:bg-line md:w-[190px] md:flex-none lg:w-auto lg:px-8">{{ __('Track Shipment') }}</a>
        </div>
    </div>

    @if ($image)
        <x-site.reveal class="w-full lg:w-auto lg:min-w-0 lg:flex-1">
            <div class="reveal-open overflow-hidden border border-mist">
                <img src="{{ $image }}" alt="" loading="lazy" class="reveal-zoom h-[400px] w-full object-cover md:h-[520px] lg:h-[740px]">
            </div>
        </x-site.reveal>
    @endif
</section>
