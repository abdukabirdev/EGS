{{-- Round page links of the news list, used by Livewire's paginator (`$posts->links('components.site.pagination')`).
     They are real links (so search engines can follow them) that Livewire switches in place. --}}
@php
    $scrollIntoView = "document.getElementById('news-list')?.scrollIntoView({ behavior: 'smooth' })";
    $button = 'flex size-12 cursor-pointer items-center justify-center rounded-full font-mono text-sm leading-none transition';
    $pageName = $paginator->getPageName();
@endphp

<div>
    @if ($paginator->hasPages())
        <nav class="flex items-center justify-center gap-2" aria-label="{{ __('Page navigation') }}">
            @if ($paginator->onFirstPage())
                <span class="{{ $button }} cursor-default bg-mist text-faint" aria-hidden="true"><x-icons.arrow-left class="size-5" /></span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" wire:click.prevent="previousPage('{{ $pageName }}')" x-on:click="{{ $scrollIntoView }}" class="{{ $button }} bg-mist text-ink hover:bg-line" aria-label="{{ __('Previous page') }}"><x-icons.arrow-left class="size-5" /></a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="{{ $button }} cursor-default text-muted" aria-hidden="true">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span wire:key="page-{{ $page }}" class="{{ $button }} cursor-default bg-night text-white" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" wire:key="page-{{ $page }}" wire:click.prevent="gotoPage({{ $page }}, '{{ $pageName }}')" x-on:click="{{ $scrollIntoView }}" class="{{ $button }} bg-mist text-ink hover:bg-line" aria-label="{{ __('Page :page', ['page' => $page]) }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" wire:click.prevent="nextPage('{{ $pageName }}')" x-on:click="{{ $scrollIntoView }}" class="{{ $button }} bg-mist text-ink hover:bg-line" aria-label="{{ __('Next page') }}"><x-icons.arrow-right class="size-5" /></a>
            @else
                <span class="{{ $button }} cursor-default bg-mist text-faint" aria-hidden="true"><x-icons.arrow-right class="size-5" /></span>
            @endif
        </nav>
    @endif
</div>
