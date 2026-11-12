{{--
    The "Request a quote" button that leads to the "Request a quote" page; a route or a service can be passed on to pre-fill the form.
    Brand blue on light backgrounds, `white` on dark ones (see x-site.button).
--}}
@props(['query' => [], 'variant' => 'primary', 'size' => 'md'])

<x-site.button :href="localized_route('quote', $query)" :variant="$variant" :size="$size" {{ $attributes }}>
    {{ $slot->isEmpty() ? __('Request a quote') : $slot }}
</x-site.button>
