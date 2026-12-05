{{-- The "Trusted brands" marquee: the logos run in a seamless loop and pause on hover; they are shown in their own colours and scroll at the same pace however many there are. --}}
@props(['brands'])

@php
    // Repeat the logos enough times to fill a seamless marquee loop.
    $marqueeBrands = $brands->isEmpty() ? collect() : collect(array_fill(0, (int) ceil(8 / $brands->count()), $brands))->flatten(1);
@endphp

@if ($marqueeBrands->isNotEmpty())
    <section {{ $attributes->class('container-page flex flex-col items-center gap-2 py-4 md:gap-4 md:py-16 lg:flex-row lg:justify-between lg:gap-8') }}>
        <x-site.section-label class="shrink-0">{{ __('Trusted brands') }}</x-site.section-label>

        <div class="group mask-fade-x relative h-[96px] w-full overflow-hidden md:h-32 lg:w-[84.7%]">
            <div class="flex h-full w-max animate-marquee items-center group-hover:[animation-play-state:paused] motion-reduce:animate-none" style="animation-duration: {{ $marqueeBrands->count() * 3 }}s">
                @foreach ([0, 1] as $copy)
                    <ul class="flex shrink-0 items-center" @if ($copy) aria-hidden="true" @endif>
                        @foreach ($marqueeBrands as $brand)
                            <li wire:key="brand-{{ $copy }}-{{ $loop->index }}" class="px-[27px] md:px-16">
                                <x-site.img :src="$brand->fileUrl('logo')" alt="{{ $copy ? '' : $brand->name }}" loading="lazy" class="h-[44px] w-auto max-w-[220px] object-contain md:h-[64px] md:max-w-[280px]" />
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </div>
        </div>
    </section>
@endif
