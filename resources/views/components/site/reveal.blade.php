{{--
    Starts the scroll-reveal transitions of its content (`reveal-open`, `reveal-zoom`, `reveal-rise`) once it scrolls into view,
    like the cards of the home page. `index` is the position in a row: side by side (desktop) each item waits for the previous one.
    The observer sits on this wrapper because a fully clipped element does not count as visible.
--}}
@props(['index' => 0])

<div x-data x-reveal style="--reveal-index: {{ $index }}" {{ $attributes->class('lg:[--reveal-step:200ms]') }}>
    {{ $slot }}
</div>
