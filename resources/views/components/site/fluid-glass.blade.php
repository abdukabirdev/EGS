{{--
    The WebGL layer of a "fluid glass" CTA button (the `fluidGlass` Alpine component on the button, resources/js/fluid-glass.js).
    It fades in over the plain background once it has drawn; Livewire leaves it alone, so a re-render of a form keeps the drawing.
--}}
<canvas
    x-ref="fluidGlass"
    wire:ignore
    aria-hidden="true"
    class="pointer-events-none absolute inset-0 -z-10 size-full opacity-0 transition-opacity duration-700 data-ready:opacity-100"
></canvas>
