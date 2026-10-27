{{-- The rubric and publication date of a post; `featured` adds the "Featured" badge, `readingTime` the "6 min read" estimate. --}}
@props(['post', 'featured' => false, 'readingTime' => false])

<div {{ $attributes->class('flex flex-wrap items-center gap-3 font-mono text-xs leading-none uppercase') }}>
    @if ($featured)
        <span class="inline-flex h-6 items-center rounded-[4px] bg-brand-soft px-3 text-brand">{{ __('Featured') }}</span>
    @endif
    @if ($post->category)
        <x-site.tag class="h-[26px]">{{ $post->category->translate('name') }}</x-site.tag>
    @endif
    @if ($post->published_at)
        <time datetime="{{ $post->published_at->toDateString() }}" class="text-muted">{{ $post->published_at->locale(\App\Support\Localization::dateLocale())->translatedFormat('j F Y') }}</time>
    @endif
    @if ($readingTime)
        <span class="text-faint" aria-hidden="true">·</span>
        <span class="text-muted">{{ trans_choice(':count min read', $post->readingMinutes()) }}</span>
    @endif
</div>
