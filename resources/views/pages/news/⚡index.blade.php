<?php

use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Setting;
use App\Support\Localization;
use App\Support\Seo;
use App\Support\StructuredData;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public const int PER_PAGE = 9;

    /**
     * The slug of the chosen rubric, or an empty string for all news.
     */
    #[Url(as: 'category', except: '')]
    public string $category = '';

    /**
     * Texts of the page, already resolved to the current language.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function content(): array
    {
        return Setting::localizedGroup('news_page');
    }

    /**
     * Rubrics that have published posts.
     *
     * @return Collection<int, PostCategory>
     */
    #[Computed]
    public function categories(): Collection
    {
        return PostCategory::query()
            ->visible()
            ->whereHas('posts', fn (Builder $query) => $query->published())
            ->get();
    }

    /**
     * The pinned post, shown large above the list of all news.
     */
    #[Computed]
    public function featured(): ?Post
    {
        if ($this->category !== '') {
            return null;
        }

        return Post::query()->published()->where('is_featured', true)->with('category')->first();
    }

    /**
     * @return LengthAwarePaginator<int, Post>
     */
    #[Computed]
    public function posts(): LengthAwarePaginator
    {
        return Post::query()
            ->published()
            ->with('category')
            ->when($this->featured, fn (Builder $query, Post $featured) => $query->whereKeyNot($featured->getKey()))
            ->when($this->category !== '', fn (Builder $query) => $query->whereHas('category', fn (Builder $query) => $query->where('slug', $this->category)))
            ->paginate(self::PER_PAGE)
            ->withPath(localized_route('news.index'))
            ->appends(array_filter(['category' => $this->category]));
    }

    /**
     * Show all news when the link names a rubric that doesn't exist (any more). A page number past the last page is not
     * found, so search engines don't keep empty pages of the list.
     */
    public function mount(): void
    {
        if ($this->category !== '' && ! $this->categories->contains('slug', $this->category)) {
            $this->category = '';
        }

        abort_if($this->getPage() > max(1, $this->posts->lastPage()), 404);
    }

    public function filter(string $category): void
    {
        $this->category = $category;
        $this->resetPage();
    }

    /**
     * The page of the list in every language: a page past the first keeps its number. A rubric is a filter of the
     * list, so its pages point search engines to the whole list.
     *
     * @return array<string, string>
     */
    public function pageUrls(): array
    {
        $page = $this->category === '' && $this->getPage() > 1 ? ['page' => $this->getPage()] : [];

        return collect(Localization::locales())
            ->mapWithKeys(fn (string $locale): array => [$locale => Localization::route('news.index', $page, $locale)])
            ->all();
    }

    public function render(): View
    {
        $title = Seo::title($this->content, __('News & insights'));
        $page = $this->category === '' ? $this->getPage() : 1;

        return $this->view()
            ->title($page > 1 ? Str::replaceLast(Seo::TITLE_SUFFIX, '', $title).' — '.__('Page :page', ['page' => $page]).Seo::TITLE_SUFFIX : $title)
            ->layoutData([
                'description' => Seo::description($this->content),
                'canonical' => $this->pageUrls()[app()->getLocale()],
                'alternates' => $this->pageUrls(),
                'structuredData' => [
                    StructuredData::breadcrumbs([localized_route('news.index') => Seo::name($this->content, __('News & insights'))]),
                ],
            ]);
    }
};
?>

@php
    $content = $this->content;
    $featured = $this->featured;
    $telegram = \App\Models\Setting::group('contacts')['telegram_channel'] ?? null;
@endphp

<div>
    <x-site.page-header
        :title="$content['title'] ?? __('News & insights')"
        :intro="$content['intro'] ?? null"
        :breadcrumbs="[__('News') => localized_route('news.index')]"
    />

    <section id="news-list" class="container-page flex scroll-mt-28 flex-col gap-10 py-16 md:gap-12 md:py-20 lg:pt-24 lg:pb-32">
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 md:mx-0 md:flex-wrap md:px-0" role="group" aria-label="{{ __('Rubrics') }}">
                <button type="button" wire:click="filter('')" @class([
                    'inline-flex h-[46px] shrink-0 cursor-pointer items-center rounded-full border px-5 text-base leading-[1.3] tracking-[-0.02em] whitespace-nowrap transition',
                    'border-night bg-night text-white' => $category === '',
                    'border-line bg-white text-ink hover:border-faint' => $category !== '',
                ]) aria-pressed="{{ $category === '' ? 'true' : 'false' }}">{{ __('All') }}</button>
                @foreach ($this->categories as $rubric)
                    <button type="button" wire:key="rubric-{{ $rubric->id }}" wire:click="filter(@js($rubric->slug))" @class([
                        'inline-flex h-[46px] shrink-0 cursor-pointer items-center rounded-full border px-5 text-base leading-[1.3] tracking-[-0.02em] whitespace-nowrap transition',
                        'border-night bg-night text-white' => $category === $rubric->slug,
                        'border-line bg-white text-ink hover:border-faint' => $category !== $rubric->slug,
                    ]) aria-pressed="{{ $category === $rubric->slug ? 'true' : 'false' }}">{{ $rubric->translate('name') }}</button>
                @endforeach
            </div>
            @if ($this->posts->lastPage() > 1)
                <p class="shrink-0 font-mono text-xs leading-none text-muted uppercase">{{ __('Page :current of :last', ['current' => $this->posts->currentPage(), 'last' => $this->posts->lastPage()]) }}</p>
            @endif
        </div>

        <div wire:loading.class="opacity-60" wire:target="filter, gotoPage, nextPage, previousPage" class="flex flex-col gap-12 transition-opacity">
            @if ($featured && $this->posts->onFirstPage())
                <article wire:key="featured-{{ $featured->id }}" x-data x-reveal wire:ignore.self data-tactical-trigger class="group relative flex flex-col gap-6 lg:flex-row lg:items-center lg:gap-14">
                    <div class="reveal-open aspect-[820/500] overflow-hidden bg-mist lg:w-[59.6%] lg:shrink-0">
                        @if ($image = $featured->fileUrl('image'))
                            <div class="size-full transition duration-500 group-hover:scale-105">
                                <x-site.img :src="$image" sizes="(min-width: 1024px) 60vw, 100vw" alt="{{ $featured->translate('title') }}" class="reveal-zoom size-full object-cover" />
                            </div>
                        @endif
                    </div>
                    <div class="reveal-rise flex flex-col items-start gap-6">
                        <x-site.post-meta :post="$featured" featured />
                        <h2 class="text-[32px] leading-[1.15] font-medium tracking-[-0.04em] text-heading md:text-5xl">
                            <a href="{{ localized_route('news.show', $featured) }}" class="after:absolute after:inset-0">{{ $featured->translate('title') }}</a>
                        </h2>
                        @if (filled($excerpt = $featured->translate('excerpt')))
                            <p class="text-base leading-[1.4] tracking-[-0.02em] text-muted md:text-lg">{{ $excerpt }}</p>
                        @endif
                        <x-site.button as="span" icon="arrow-right-small" class="mt-2">{{ __('Read article') }}</x-site.button>
                    </div>
                </article>
            @endif

            @if ($this->posts->isNotEmpty())
                <div class="grid gap-x-6 gap-y-12 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($this->posts as $post)
                        <x-site.post-card wire:key="post-{{ $post->id }}" :post="$post" :index="$loop->index % 3" />
                    @endforeach
                </div>
            @elseif ($this->posts->currentPage() > 1)
                {{-- A page past the last one, e.g. from an old link. --}}
                <div class="flex flex-col items-center gap-4 rounded-2xl bg-mist px-6 py-16 text-center">
                    <p class="text-lg text-muted">{{ __('No posts on this page.') }}</p>
                    <a href="{{ localized_route('news.index', array_filter(['category' => $category])) }}" wire:click.prevent="gotoPage(1)" class="text-base text-brand transition hover:text-brand/80">{{ __('Show all news') }}</a>
                </div>
            @elseif (! $featured)
                <p class="rounded-2xl bg-mist px-6 py-16 text-center text-lg text-muted">{{ __('There are no posts here yet.') }}</p>
            @endif

            {{ $this->posts->links('components.site.pagination') }}
        </div>
    </section>

    {{-- Telegram channel --}}
    @if (filled($telegram) && filled($content['telegram_heading'] ?? null))
        <section class="container-page pb-16 md:pb-20 lg:pb-32">
            <div class="flex flex-col gap-6 rounded-2xl bg-mist p-6 md:flex-row md:items-center md:justify-between md:p-10 lg:px-14 lg:py-12">
                <div class="flex items-center gap-5 max-xs:flex-col max-xs:items-start md:gap-6">
                    <span class="flex size-14 shrink-0 items-center justify-center rounded-full bg-brand text-white md:size-[72px]">
                        <x-icons.telegram class="size-7 md:size-8" />
                    </span>
                    <div class="flex flex-col gap-2">
                        <p class="text-2xl leading-[1.2] tracking-[-0.03em] text-ink md:text-[32px]">{{ $content['telegram_heading'] }}</p>
                        @if (filled($content['telegram_text'] ?? null))
                            <p class="text-base leading-[1.4] tracking-[-0.02em] text-muted md:text-lg">{{ $content['telegram_text'] }}</p>
                        @endif
                    </div>
                </div>
                <x-site.button :href="$telegram" target="_blank" rel="noopener" class="shrink-0 self-start md:self-center">
                    <x-icons.telegram class="size-[18px]" />
                    {{ __('Subscribe') }}
                </x-site.button>
            </div>
        </section>
    @endif
</div>
