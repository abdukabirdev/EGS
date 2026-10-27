{{-- A small monospaced badge, e.g. the rubric of a post or the department of a vacancy. --}}
<span {{ $attributes->class('inline-flex h-6 items-center rounded-[4px] border border-faint bg-mist px-3 font-mono text-xs leading-none text-ink uppercase') }}>{{ $slot }}</span>
