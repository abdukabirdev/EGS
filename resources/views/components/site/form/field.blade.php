{{-- A form field: the monospaced label, the control in the slot and its validation error (looked up by `error`).
     The error gets the id `{for}-error`, which the input, select and textarea components point to when they are invalid. --}}
@props(['label', 'for', 'error' => null, 'required' => false])

<div {{ $attributes->class('flex flex-col gap-2') }}>
    <label for="{{ $for }}" class="font-mono text-xs leading-[1.3] text-ink uppercase">{{ $label }}@if ($required) <span aria-hidden="true">*</span><span class="sr-only">({{ __('required field') }})</span>@endif</label>
    {{ $slot }}
    @if ($error)
        @error($error)
            <p id="{{ $for }}-error" class="text-sm leading-[1.3] text-red-600">{{ $message }}</p>
        @enderror
    @endif
</div>
