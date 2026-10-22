@props(['dark' => false])

<p {{ $attributes->class([
    'flex items-center gap-2 font-mono text-xs leading-[1.4] uppercase lg:leading-none',
    'text-white' => $dark,
    'text-muted' => ! $dark,
]) }}>
    <x-icons.plus class="size-4 shrink-0" />
    <span>{{ $slot }}</span>
</p>
