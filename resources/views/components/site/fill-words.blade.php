{{--
    A two-tone text whose words fill with the bright colour one by one while it scrolls through the viewport (home "About us" heading, about page mission).
    Before that, and with reduced motion, it shows the design: the `lit` words in `litClass`, the `muted` words in the colour of the element.
    A `mutedClass` wraps the muted words in their own span, e.g. to set them on a new line in a smaller size.
--}}
@props(['tag' => 'h2', 'lit', 'muted' => null, 'litClass' => 'text-ink', 'mutedClass' => null])

@php
    $litWords = Str::of((string) $lit)->squish()->explode(' ')->filter()->values();
    $words = $litWords->merge(Str::of((string) $muted)->squish()->explode(' ')->filter());
@endphp

<{{ $tag }}
    x-data="{
        lit: {{ $litWords->count() }},
        update() {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                return;
            }

            const { top, height } = $el.getBoundingClientRect();
            const start = window.innerHeight * 0.9;
            const end = window.innerHeight * 0.4;
            const progress = Math.min(Math.max((start - top) / (start - end + height), 0), 1);

            this.lit = Math.round(progress * {{ $words->count() }});
        },
    }"
    x-init="update()"
    x-on:scroll.window.passive="update()"
    x-on:resize.window="update()"
    {{ $attributes }}
>@foreach ($words as $index => $word)@if ($mutedClass && $index === $litWords->count())<span class="{{ $mutedClass }}">@endif<span x-bind:class="{ '{{ $litClass }}': {{ $index }} < lit }" @class(['transition-colors duration-300', $litClass => $index < $litWords->count()])>{{ $word }}</span>{{ $loop->last ? '' : ' ' }}@endforeach@if ($mutedClass && $words->count() > $litWords->count())</span>@endif</{{ $tag }}>
