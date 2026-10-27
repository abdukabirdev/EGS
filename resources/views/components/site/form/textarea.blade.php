{{-- A multi-line field of the site forms; `tone` is its fill: "mist" on a white card, "white" on a grey one. When `invalid`, it points to the error of its field. --}}
@props(['invalid' => false, 'tone' => 'mist'])

<textarea {{ $attributes->merge(['rows' => 4])->merge($invalid ? ['aria-invalid' => 'true', 'aria-describedby' => $attributes->get('id').'-error'] : [])->class([
    'min-h-[120px] w-full resize-y rounded-lg border px-4 py-3.5 text-base leading-[1.4] tracking-[-0.02em] text-ink outline-none transition placeholder:text-muted focus:border-brand focus:ring-2 focus:ring-brand/15',
    'bg-mist' => $tone === 'mist',
    'bg-white' => $tone === 'white',
    'border-red-500' => $invalid,
    'border-transparent' => ! $invalid,
]) }}></textarea>
