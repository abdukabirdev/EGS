{{-- Leads to the "Request a quote" page; a route or a service can be passed on to pre-fill the form. --}}
@props(['query' => []])

<a href="{{ localized_route('quote', $query) }}" {{ $attributes->class('inline-flex cursor-pointer items-center justify-center rounded-lg transition') }}>
    {{ $slot->isEmpty() ? __('Request a quote') : $slot }}
</a>
