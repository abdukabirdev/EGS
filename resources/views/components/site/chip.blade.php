{{--
    A filter pill with an optional counter. Inside an Alpine `active` state it switches the filter on the page;
    with an `href` it is a link (e.g. a server-side filter) and `current` marks the chosen one.
--}}
@props(['filter' => null, 'count' => null, 'href' => null, 'current' => false])

@php
    $base = 'inline-flex h-[46px] shrink-0 cursor-pointer items-center gap-2 rounded-full border px-5 text-base leading-[1.3] tracking-[-0.02em] whitespace-nowrap transition';
    $active = 'border-night bg-night text-white';
    $inactive = 'border-line bg-white text-ink hover:border-faint';
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class([$base, $current ? $active : $inactive]) }} @if ($current) aria-current="page" @endif>
        {{ $slot }}
        @if ($count !== null)
            <span @class(['font-mono text-xs leading-none', 'text-white/60' => $current, 'text-muted' => ! $current])>{{ $count }}</span>
        @endif
    </a>
@else
    <button
        type="button"
        x-on:click="active = @js($filter)"
        x-bind:aria-pressed="(active === @js($filter)).toString()"
        x-bind:class="active === @js($filter) ? @js($active) : @js($inactive)"
        {{ $attributes->class($base) }}
    >
        {{ $slot }}
        @if ($count !== null)
            <span class="font-mono text-xs leading-none" x-bind:class="active === @js($filter) ? 'text-white/60' : 'text-muted'">{{ $count }}</span>
        @endif
    </button>
@endif
