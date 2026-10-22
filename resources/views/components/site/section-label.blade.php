@props(['dark' => false])

<p {{ $attributes->class([
    'flex items-center gap-3 font-mono text-xs uppercase tracking-[0.08em]',
    'text-white' => $dark,
    'text-muted' => ! $dark,
]) }}>
    <x-icons.plus class="size-3 shrink-0" />
    <span>{{ $slot }}</span>
</p>
