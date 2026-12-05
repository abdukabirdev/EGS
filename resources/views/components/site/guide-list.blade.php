{{--
    The latest articles of the "Guides" rubric as news cards, with a link to all of them: the service and direction
    pages link to the guides this way, and the guides link back to the pages in their texts.
--}}
@props(['guides'])

@if ($guides->isNotEmpty())
    <section {{ $attributes->class('container-page flex flex-col gap-10 md:gap-12') }}>
        <div class="flex flex-col gap-6 md:flex-row md:items-end md:justify-between">
            <x-site.section-heading :label="__('Logistics guides')" :title="__('Read before you ship.')" />
            <x-site.button :href="localized_route('news.index', ['category' => App\Models\PostCategory::GUIDES])" variant="secondary" icon="arrow-right-small" class="shrink-0">{{ __('All guides') }}</x-site.button>
        </div>

        <div class="grid gap-x-6 gap-y-12 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($guides as $guide)
                <x-site.post-card wire:key="guide-{{ $guide->id }}" :post="$guide" :index="$loop->index % 3" />
            @endforeach
        </div>
    </section>
@endif
