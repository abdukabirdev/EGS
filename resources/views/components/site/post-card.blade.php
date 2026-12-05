{{--
    A news card: photo, rubric and date, title (the whole card is the link) and the short description.
    The photo opens as it scrolls into view; `index` is the position in a row of cards. `wire:ignore.self` keeps
    an opened card open when the Livewire list around it re-renders (filter, pagination).
--}}
@props(['post', 'index' => 0])

<article x-data x-reveal wire:ignore.self style="--reveal-index: {{ $index }}" {{ $attributes->class('group relative flex flex-col gap-6 lg:[--reveal-step:250ms]') }}>
    <div class="reveal-open aspect-[443/400] overflow-hidden bg-mist">
        @if ($image = $post->fileUrl('image'))
            <div class="size-full transition duration-500 group-hover:scale-105">
                <x-site.img :src="$image" alt="{{ $post->translate('title') }}" loading="lazy" class="reveal-zoom size-full object-cover" />
            </div>
        @endif
    </div>
    <div class="reveal-rise flex flex-col gap-4">
        <x-site.post-meta :post="$post" />
        <div class="flex flex-col gap-3">
            <h2 class="text-2xl leading-[1.3] tracking-[-0.03em] text-heading transition-colors group-hover:text-brand lg:text-[30px]">
                <a href="{{ localized_route('news.show', $post) }}" class="after:absolute after:inset-0">{{ $post->translate('title') }}</a>
            </h2>
            @if (filled($excerpt = $post->translate('excerpt')))
                <p class="text-base leading-[1.4] tracking-[-0.02em] text-muted">{{ $excerpt }}</p>
            @endif
        </div>
    </div>
</article>
