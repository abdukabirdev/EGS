{{-- A drop-down of the site forms with the chevron of the design; the options go in the slot. When `invalid`, it points to the error of its field. --}}
@props(['invalid' => false, 'tone' => 'mist'])

<div class="relative">
    <select {{ $attributes->merge($invalid ? ['aria-invalid' => 'true', 'aria-describedby' => $attributes->get('id').'-error'] : [])->class([
        'h-[50px] w-full cursor-pointer appearance-none rounded-lg border pr-11 pl-4 text-base leading-[1.4] tracking-[-0.02em] text-ink outline-none transition focus:border-brand focus:ring-2 focus:ring-brand/15 has-[option[value=\'\']:checked]:text-muted',
        'bg-mist' => $tone === 'mist',
        'bg-white' => $tone === 'white',
        'border-red-500' => $invalid,
        'border-transparent' => ! $invalid,
    ]) }}>
        {{ $slot }}
    </select>
    <x-icons.chevron-down class="pointer-events-none absolute top-1/2 right-4 size-4 -translate-y-1/2 text-muted" />
</div>
