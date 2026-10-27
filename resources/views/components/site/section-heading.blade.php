{{-- The head of a page section: a small label and a large heading on the left, an optional description on the right. Line breaks typed in the admin panel are kept on desktop. --}}
@props(['label' => null, 'title', 'description' => null, 'dark' => false])
@use('App\Support\Headline')

<div {{ $attributes->class('flex flex-col gap-4 md:gap-6 lg:flex-row lg:items-end lg:justify-between lg:gap-16') }}>
    <div class="flex flex-col gap-4 md:gap-6">
        @if (filled($label))
            <x-site.section-label :dark="$dark">{{ $label }}</x-site.section-label>
        @endif
        <h2 @class([
            'text-4xl leading-[1.12] font-medium tracking-[-0.04em] md:text-6xl lg:text-[64px] lg:leading-[1.2]',
            'text-white' => $dark,
            'text-ink' => ! $dark,
        ])>{{ Headline::html($title) }}</h2>
    </div>

    @if (filled($description))
        <p @class([
            'text-base leading-[1.4] tracking-[-0.02em] md:max-w-[440px] md:text-lg lg:mb-1 lg:w-[440px] lg:shrink-0 lg:leading-[1.3]',
            'text-white/60' => $dark,
            'text-muted' => ! $dark,
        ])>{{ $description }}</p>
    @endif
</div>
