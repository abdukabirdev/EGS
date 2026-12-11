{{-- The "Trusted brands" marquee: the logos run in a seamless loop at the same pace however many there are, stop under the mouse
     and can be wound by hand both ways (resources/js/brand-marquee.js). They are shown in their own colours or grey until hovered,
     as chosen in the admin panel (App\Enums\BrandLogoStyle, "Главная и контакты" → "Оформление"). --}}
@props(['brands'])

@use('App\Enums\BrandLogoStyle')

@php
    // Repeat the logos enough times to fill a seamless marquee loop.
    $marqueeBrands = $brands->isEmpty() ? collect() : collect(array_fill(0, (int) ceil(8 / $brands->count()), $brands))->flatten(1);
    $isGrey = BrandLogoStyle::current() === BrandLogoStyle::Grey;
@endphp

@if ($marqueeBrands->isNotEmpty())
    <section {{ $attributes->class('container-page flex flex-col items-center gap-2 py-4 md:gap-4 md:py-16 lg:flex-row lg:justify-between lg:gap-8') }}>
        <x-site.section-label class="shrink-0">{{ __('Trusted brands') }}</x-site.section-label>

        {{-- wire:ignore: a Livewire update of the page must not reset the position the script gave the logos.
             data-lenis-prevent-horizontal leaves sideways swipes to the strip; Lenis' CSS then sets `overscroll-behavior: contain` on it,
             which would stop a vertical swipe on a phone from scrolling the page, hence `overscroll-auto!`. --}}
        <div x-data="brandMarquee({{ $marqueeBrands->count() * 3 }})" wire:ignore data-lenis-prevent-horizontal class="mask-fade-x relative h-[96px] w-full cursor-grab touch-pan-y overflow-hidden overscroll-auto! select-none active:cursor-grabbing md:h-32 lg:w-[84.7%]">
            <div x-ref="track" class="flex h-full w-max items-center will-change-transform">
                @foreach ([0, 1] as $copy)
                    <ul class="flex shrink-0 items-center" @if ($copy) aria-hidden="true" @endif>
                        @foreach ($marqueeBrands as $brand)
                            <li wire:key="brand-{{ $copy }}-{{ $loop->index }}" @class(['px-[27px] md:px-16', 'opacity-60 grayscale transition duration-300 hover:opacity-100 hover:grayscale-0' => $isGrey])>
                                <x-site.img :src="$brand->fileUrl('logo')" alt="{{ $copy ? '' : $brand->name }}" loading="lazy" draggable="false" class="h-[44px] w-auto max-w-[220px] object-contain md:h-[64px] md:max-w-[280px]" />
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </div>
        </div>
    </section>
@endif
