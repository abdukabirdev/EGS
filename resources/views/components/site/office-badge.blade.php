{{-- "Head office" or "Branch" badge of an office card. --}}
@props(['office'])

@if ($office->is_head_office)
    <span {{ $attributes->class('inline-flex h-6 shrink-0 items-center rounded-[4px] bg-brand-soft px-2.5 font-mono text-[11px] leading-none text-brand uppercase') }}>{{ __('Head office') }}</span>
@else
    <span {{ $attributes->class('inline-flex h-6 shrink-0 items-center rounded-[4px] border border-faint bg-white px-2.5 font-mono text-[11px] leading-none text-ink uppercase') }}>{{ __('Branch') }}</span>
@endif
