<?php

use App\Models\Post;
use App\Models\Setting;
use App\Support\Seo;
use App\Support\StructuredData;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public Post $post;

    public function mount(Post $post): void
    {
        abort_unless($post->isVisible(), 404);
        Seo::redirectToOwnSlug('post', $post->slug, localized_route('news.show', $post));

        $this->post = $post->load('category');
    }

    /**
     * Texts shared by all articles, already resolved to the current language.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function content(): array
    {
        return Setting::localizedGroup('news_page');
    }

    /**
     * The latest other posts for the sidebar.
     *
     * @return Collection<int, Post>
     */
    #[Computed]
    public function otherPosts(): Collection
    {
        return Post::query()->published()->whereKeyNot($this->post->getKey())->limit(4)->get();
    }

    public function render(): View
    {
        $post = $this->post;
        $url = localized_route('news.show', $post);
        $content = ['title' => $post->translate('title'), 'seo_title' => $post->translate('seo_title'), 'seo_description' => $post->translate('seo_description')];

        return $this->view()
            ->title(Seo::title($content, $content['title']))
            ->layoutData([
                'canonical' => $url,
                'noindex' => ! $post->isTranslatedTo(app()->getLocale()),
                'alternateLocales' => $post->translatedLocales(),
                'description' => Seo::description($content) ?? $post->translate('excerpt'),
                'image' => $post->fileUrl('image'),
                'ogType' => 'article',
                'structuredData' => [
                    StructuredData::breadcrumbs([
                        localized_route('news.index') => Seo::name(Setting::localizedGroup('news_page'), __('News & insights')),
                        $url => $content['title'],
                    ]),
                    StructuredData::article($post, $url),
                ],
            ]);
    }
};
?>

@php
    $post = $this->post;
    $content = $this->content;
    $title = $post->translate('title');
    $url = localized_route('news.show', $post);
    $breadcrumbs = [__('News') => localized_route('news.index')];

    if ($post->category) {
        $breadcrumbs[$post->category->translate('name')] = localized_route('news.index', ['category' => $post->category->slug]);
    }

    $shareLinks = [
        'telegram' => ['Telegram', 'https://t.me/share/url?'.http_build_query(['url' => $url, 'text' => $title])],
        'facebook' => ['Facebook', 'https://www.facebook.com/sharer/sharer.php?'.http_build_query(['u' => $url])],
        'linkedin' => ['LinkedIn', 'https://www.linkedin.com/sharing/share-offsite/?'.http_build_query(['url' => $url])],
    ];
@endphp

<div>
    {{-- Article header --}}
    <section class="container-page pt-6 md:pt-12 lg:pt-24">
        <nav aria-label="{{ __('Breadcrumbs') }}">
            <ol class="flex flex-wrap items-center gap-3 font-mono text-xs leading-none text-muted uppercase">
                <li><a href="{{ localized_route('home') }}" class="transition hover:text-ink">{{ __('Home') }}</a></li>
                @foreach ($breadcrumbs as $label => $link)
                    <li aria-hidden="true">/</li>
                    <li>
                        @if ($loop->last)
                            <a href="{{ $link }}" class="text-ink transition hover:text-brand">{{ $label }}</a>
                        @else
                            <a href="{{ $link }}" class="transition hover:text-ink">{{ $label }}</a>
                        @endif
                    </li>
                @endforeach
            </ol>
        </nav>

        <x-site.post-meta :post="$post" reading-time class="mt-8 lg:mt-8" />

        <h1 class="mt-6 max-w-[1040px] text-4xl leading-[1.12] font-medium tracking-[-0.04em] text-ink md:text-6xl lg:mt-8 lg:text-7xl lg:leading-[1.1]">{{ $title }}</h1>
    </section>

    <div class="container-page flex flex-col gap-16 pt-10 pb-16 md:pt-12 md:pb-20 lg:flex-row lg:items-start lg:justify-between lg:gap-16 lg:pt-14 lg:pb-32">
        <article class="min-w-0 lg:w-[900px]">
            @php($image = $post->fileUrl('image'))
            @php($video = $post->fileUrl('video'))

            @if ($video || $image)
                <figure x-data x-reveal class="flex flex-col gap-4">
                    <div @class(['reveal-open overflow-hidden', 'bg-black' => $video])>
                        @if ($video)
                            {{-- The video plays in place of the cover, which stays its poster; it is only loaded once it is played. --}}
                            <video src="{{ $video }}" @if ($image) poster="{{ $image }}" @endif controls playsinline preload="none" class="aspect-[900/540] w-full object-contain"></video>
                        @else
                            <x-site.img :src="$image" sizes="(min-width: 1024px) 900px, 100vw" alt="{{ $title }}" class="reveal-zoom aspect-[900/540] w-full object-cover" />
                        @endif
                    </div>
                    @if (filled($caption = $post->translate('image_caption')))
                        <figcaption class="text-sm leading-[1.4] tracking-[-0.02em] text-muted">{{ $caption }}</figcaption>
                    @endif
                </figure>
            @endif

            {{-- The article text comes from the rich editor of the admin panel. --}}
            <div class="article-content mt-10 max-w-[840px]">{!! str($post->translate('content'))->sanitizeHtml() !!}</div>

            <div
                x-data="{
                    copied: false,
                    copy() {
                        {{-- The Clipboard API needs HTTPS; elsewhere the link is copied from a temporary text field. --}}
                        const copying = navigator.clipboard?.writeText(@js($url)) ?? new Promise((resolve, reject) => {
                            const field = Object.assign(document.createElement('textarea'), { value: @js($url) });
                            document.body.append(field);
                            field.select();
                            document.execCommand('copy') ? resolve() : reject();
                            field.remove();
                        });

                        copying.then(() => { this.copied = true; setTimeout(() => this.copied = false, 2000) }).catch(() => {});
                    },
                }"
                class="mt-8 flex max-w-[840px] flex-wrap items-center gap-3 border-t border-line pt-8"
            >
                <span class="mr-1 font-mono text-xs leading-none text-muted uppercase">{{ __('Share') }}</span>
                @foreach ($shareLinks as $network => [$label, $shareUrl])
                    <a href="{{ $shareUrl }}" target="_blank" rel="noopener" class="inline-flex h-[43px] items-center gap-2 rounded-full bg-mist px-4 text-[15px] leading-none text-ink transition hover:bg-line">
                        <x-dynamic-component :component="'icons.'.$network" class="size-[18px]" />
                        {{ $label }}
                    </a>
                @endforeach
                <button type="button" x-on:click="copy()" class="inline-flex h-[43px] cursor-pointer items-center gap-2 rounded-full bg-mist px-4 text-[15px] leading-none text-ink transition hover:bg-line">
                    <x-icons.link class="size-[18px]" />
                    <span x-text="copied ? @js(__('Link copied')) : @js(__('Copy link'))">{{ __('Copy link') }}</span>
                </button>
            </div>
        </article>

        <aside class="flex flex-col gap-6 lg:sticky lg:top-28 lg:w-[412px] lg:shrink-0">
            @if ($this->otherPosts->isNotEmpty())
                <div class="flex flex-col gap-6">
                    <x-site.section-label>{{ __('Other news') }}</x-site.section-label>
                    <ul class="border-t border-line">
                        @foreach ($this->otherPosts as $other)
                            <li wire:key="other-post-{{ $other->id }}" class="group relative flex gap-5 border-b border-line py-5">
                                <div class="h-[104px] w-[120px] shrink-0 overflow-hidden bg-mist">
                                    @if ($thumbnail = $other->fileUrl('image'))
                                        <x-site.img :src="$thumbnail" alt="" loading="lazy" class="size-full object-cover" />
                                    @endif
                                </div>
                                <div class="flex flex-col gap-2.5">
                                    @if ($other->published_at)
                                        <time datetime="{{ $other->published_at->toDateString() }}" class="font-mono text-xs leading-none text-muted uppercase">{{ $other->published_at->locale(\App\Support\Localization::dateLocale())->translatedFormat('j M Y') }}</time>
                                    @endif
                                    <a href="{{ localized_route('news.show', $other) }}" class="text-lg leading-[1.3] tracking-[-0.02em] text-heading transition-colors after:absolute after:inset-0 group-hover:text-brand">{{ $other->translate('title') }}</a>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <x-site.button :href="localized_route('news.index')" variant="secondary" class="w-full">
                <x-icons.arrow-left class="size-[18px]" />
                {{ __('Back to all news') }}
            </x-site.button>

            <div class="relative isolate flex flex-col items-start gap-6 overflow-hidden rounded-2xl bg-night p-6 text-white md:p-8">
                <x-site.img :src="asset('images/footer-earth.jpg')" alt="" loading="lazy" class="absolute inset-0 -z-20 size-full object-cover object-right opacity-70" />
                <div class="absolute inset-0 -z-10 bg-linear-to-r from-night via-night/80 to-night/30"></div>
                <div class="flex flex-col gap-3">
                    <p class="font-mono text-xs leading-none text-white/60 uppercase">{{ $content['cta_label'] ?? __('Shipping on this route?') }}</p>
                    <p class="text-2xl leading-[1.25] tracking-[-0.03em] md:text-[28px]">{{ $content['cta_heading'] ?? __('Get a quote for your route within 2 working hours.') }}</p>
                </div>
                <x-site.button :href="localized_route('quote')" variant="white" icon="arrow-up-right">{{ __('Request a quote') }}</x-site.button>
            </div>
        </aside>
    </div>
</div>
