{{-- Opens the "Request a quote" modal rendered by the quote-request-form Livewire component. --}}
<button type="button" x-data x-on:click="$dispatch('open-quote-request')" {{ $attributes->class('inline-flex cursor-pointer items-center justify-center rounded-lg transition') }}>
    {{ $slot->isEmpty() ? __('Request a quote') : $slot }}
</button>
