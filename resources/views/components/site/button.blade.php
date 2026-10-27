{{-- The rounded button of the design; renders a link when an `href` is given. --}}
@props(['href' => null, 'variant' => 'primary', 'icon' => null])

@php
    $classes = Arr::toCssClasses([
        'inline-flex cursor-pointer items-center justify-center gap-2 rounded-xl px-8 py-4 text-base leading-[1.4] font-medium whitespace-nowrap transition disabled:cursor-default disabled:opacity-60',
        match ($variant) {
            'secondary' => 'bg-mist text-ink hover:bg-line',
            'soft' => 'bg-brand-soft text-brand hover:bg-brand hover:text-white',
            'white' => 'bg-white text-ink hover:bg-white/85',
            'outline' => 'border border-line bg-white text-ink hover:bg-mist',
            default => 'bg-brand text-white hover:bg-brand/85',
        },
    ]);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
        {{ $slot }}
        @if ($icon)
            <x-dynamic-component :component="'icons.'.$icon" class="size-5 shrink-0" />
        @endif
    </a>
@else
    <button {{ $attributes->merge(['type' => 'button'])->class($classes) }}>
        {{ $slot }}
        @if ($icon)
            <x-dynamic-component :component="'icons.'.$icon" class="size-5 shrink-0" />
        @endif
    </button>
@endif
