<?php

use App\Models\Advantage;
use App\Models\Brand;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Solution;
use App\Models\Statistic;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    /**
     * Texts and images of the page blocks, already resolved to the current language.
     *
     * @return array<string, array<string, mixed>>
     */
    #[Computed]
    public function content(): array
    {
        return collect(['hero', 'about', 'services', 'advantages', 'news', 'quote'])
            ->mapWithKeys(fn (string $group): array => [$group => Setting::localizedGroup($group)])
            ->all();
    }

    /**
     * @return Collection<int, Statistic>
     */
    #[Computed]
    public function statistics(): Collection
    {
        return Statistic::query()->visible()->get();
    }

    /**
     * @return Collection<int, Solution>
     */
    #[Computed]
    public function solutions(): Collection
    {
        return Solution::query()->visible()->get();
    }

    /**
     * The brand logos repeated enough times to fill a seamless marquee loop.
     *
     * @return \Illuminate\Support\Collection<int, Brand>
     */
    #[Computed]
    public function marqueeBrands(): \Illuminate\Support\Collection
    {
        $brands = Brand::query()->visible()->get();

        if ($brands->isEmpty()) {
            return collect();
        }

        return collect(array_fill(0, (int) ceil(8 / $brands->count()), $brands))->flatten(1);
    }

    /**
     * @return Collection<int, Advantage>
     */
    #[Computed]
    public function advantages(): Collection
    {
        return Advantage::query()->visible()->get();
    }

    /**
     * @return Collection<int, Testimonial>
     */
    #[Computed]
    public function testimonials(): Collection
    {
        return Testimonial::query()->visible()->get();
    }

    /**
     * @return Collection<int, Post>
     */
    #[Computed]
    public function posts(): Collection
    {
        return Post::query()->published()->limit(3)->get();
    }

    /**
     * Split a multi-paragraph text from the admin panel into paragraphs.
     *
     * @return list<string>
     */
    public function paragraphs(?string $text): array
    {
        return Str::of((string) $text)->explode("\n\n")->map(fn (string $paragraph): string => trim($paragraph))->filter()->values()->all();
    }

    public function render(): View
    {
        return $this->view()->title(__('EGS Group — Global cargo transportation'));
    }
};
?>

@php
    $hero = $this->content['hero'];
    $about = $this->content['about'];
    $services = $this->content['services'];
    $quote = $this->content['quote'];
    $publicUrl = fn (?string $path): ?string => filled($path) ? Storage::disk('public')->url($path) : null;
    $video = $publicUrl($hero['video'] ?? null);
    $darkWords = Str::of($about['heading'] ?? '')->squish()->explode(' ')->filter()->values();
    $aboutWords = $darkWords->merge(Str::of($about['heading_muted'] ?? '')->squish()->explode(' ')->filter());
@endphp

<div>
    {{-- Hero: the video autoplays muted (browsers block sound until a tap), so a tap anywhere outside the links and buttons toggles its sound. --}}
    <section
        @if ($video)
            x-data="{
                muted: true,
                toggleSound() {
                    $refs.video.muted = ! $refs.video.muted;
                    this.muted = $refs.video.muted;
                    $refs.video.play();
                },
            }"
            x-on:click="if (! $event.target.closest('a, button')) toggleSound()"
        @endif
        class="relative isolate h-[700px] overflow-hidden bg-black text-white md:h-[850px] lg:h-svh lg:min-h-[760px]"
    >
        <img
            src="{{ $publicUrl($hero['image'] ?? null) ?? asset('images/hero-earth.jpg') }}"
            alt=""
            fetchpriority="high"
            class="absolute inset-0 -z-10 size-full object-cover object-[35%_center]"
        >
        @if ($video)
            <video
                x-ref="video"
                src="{{ $video }}"
                autoplay
                muted
                loop
                playsinline
                preload="auto"
                aria-hidden="true"
                class="absolute inset-0 -z-10 size-full object-cover object-[35%_center] motion-reduce:hidden"
            ></video>
        @endif

        <div class="container-page h-full">
            <div class="relative h-full">
                <div class="absolute inset-x-0 top-[264px] md:top-[220px] md:left-auto lg:top-[295px] lg:w-[472px]">
                    <div class="flex items-start gap-2 md:gap-3 lg:gap-5">
                        <x-icons.arrow-up-right stroke-width="1.5" class="order-last size-8 shrink-0 md:order-first lg:mt-[7px]" />
                        <div class="flex flex-1 flex-col gap-2 md:gap-3 lg:gap-6">
                            <h1 class="text-[32px] leading-[1.12] font-medium tracking-[-0.04em] md:w-[306px] md:text-5xl lg:w-auto lg:text-[52px] lg:leading-[1.1]">{{ $hero['title'] ?? '' }}</h1>
                            @if (filled($hero['text'] ?? null))
                                <p class="max-w-[235px] text-sm leading-[1.4] tracking-[-0.02em] md:max-w-[405px] md:text-2xl lg:max-w-none lg:leading-8">{{ $hero['text'] }}</p>
                            @endif
                        </div>
                    </div>
                    <x-site.quote-button class="mt-4 h-10 bg-white px-3.5 text-sm leading-[1.2] tracking-[-0.02em] text-ink hover:bg-white/85 md:hidden" />
                </div>

                <x-icons.wordmark class="absolute bottom-10 left-0 h-auto w-full lg:bottom-16 lg:w-[75.4%]" />
                <p class="sr-only">EGS Group</p>

                @if ($video)
                    <button
                        type="button"
                        x-on:click="toggleSound()"
                        x-bind:aria-label="muted ? @js(__('Turn sound on')) : @js(__('Turn sound off'))"
                        x-bind:aria-pressed="(! muted).toString()"
                        aria-label="{{ __('Turn sound on') }}"
                        class="absolute right-0 bottom-1 flex size-8 cursor-pointer items-center justify-center rounded-full bg-white/15 backdrop-blur transition hover:bg-white/30 motion-reduce:hidden lg:bottom-16 lg:size-11"
                    >
                        <x-icons.sound-off x-show="muted" class="size-5 lg:size-6" />
                        <x-icons.sound-on x-show="! muted" x-cloak class="size-5 lg:size-6" />
                    </button>
                @endif
            </div>
        </div>
    </section>

    {{-- About --}}
    <section id="about" class="container-page flex scroll-mt-8 flex-col gap-16 py-16">
        <div class="flex flex-col gap-8 md:gap-12 lg:gap-24">
            <div class="flex flex-col gap-4 md:gap-6">
                <x-site.section-label>{{ __('About us') }}</x-site.section-label>
                {{-- Words fill from grey to dark while the heading scrolls through the viewport; before that (and with reduced motion) it shows the two-tone design. --}}
                <h2
                    x-data="{
                        lit: {{ $darkWords->count() }},
                        update() {
                            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                                return;
                            }

                            const { top, height } = $el.getBoundingClientRect();
                            const start = window.innerHeight * 0.9;
                            const end = window.innerHeight * 0.4;
                            const progress = Math.min(Math.max((start - top) / (start - end + height), 0), 1);

                            this.lit = Math.round(progress * {{ $aboutWords->count() }});
                        },
                    }"
                    x-init="update()"
                    x-on:scroll.window.passive="update()"
                    x-on:resize.window="update()"
                    class="text-4xl leading-[1.12] font-medium tracking-[-0.04em] text-muted md:text-6xl lg:text-[64px] lg:leading-[1.2]"
                >@foreach ($aboutWords as $index => $word)<span x-bind:class="{ 'text-ink': {{ $index }} < lit }" @class(['transition-colors duration-300', 'text-ink' => $index < $darkWords->count()])>{{ $word }}</span>{{ $loop->last ? '' : ' ' }}@endforeach</h2>
            </div>

            <div class="flex flex-col gap-8 lg:flex-row lg:gap-20">
                @if ($image = $publicUrl($about['image'] ?? null))
                    <img src="{{ $image }}" alt="{{ __('EGS team') }}" loading="lazy" class="aspect-[370/410] w-full border border-mist object-cover md:aspect-[762/820] lg:aspect-auto lg:h-[740px] lg:w-[655px] lg:shrink-0">
                @endif

                <div class="flex flex-col items-start gap-8 lg:flex-1">
                    <div class="space-y-[1.4em] text-base leading-[1.4] text-ink md:text-2xl lg:text-[26px]">
                        @foreach ($this->paragraphs($about['body'] ?? null) as $paragraph)
                            <p>{{ $paragraph }}</p>
                        @endforeach
                    </div>

                    <a href="#solutions" class="inline-flex items-center gap-3 rounded-xl bg-brand-soft px-5 py-4 text-xl leading-[1.4] font-medium text-brand transition hover:bg-brand hover:text-white lg:pr-4 lg:pl-8">
                        {{ __('More about EGS') }}
                        <x-icons.arrow-up-right class="size-6" />
                    </a>
                </div>
            </div>
        </div>

        @if ($this->statistics->isNotEmpty())
            <div class="flex flex-col gap-16 pt-8 md:gap-24 lg:flex-row lg:gap-20 lg:pt-16">
                @foreach ($this->statistics as $statistic)
                    @unless ($loop->first)
                        <div class="h-px shrink-0 bg-divider lg:h-auto lg:w-px" aria-hidden="true"></div>
                    @endunless
                    <div wire:key="statistic-{{ $statistic->id }}" class="flex flex-col items-center gap-16 md:gap-24 lg:flex-1 lg:items-start">
                        <div class="flex w-full flex-col gap-3 md:gap-4">
                            <p class="text-2xl leading-[1.12] tracking-[-0.5px] text-ink md:text-[40px] lg:leading-[1.4]">{{ $statistic->translate('label') }}</p>
                            <p class="text-[80px] leading-[1.12] font-medium tracking-[-0.02em] text-black md:text-[120px] lg:leading-[1.1]">{{ $statistic->value }}</p>
                        </div>
                        @if ($statistic->icon)
                            <x-dynamic-component :component="$statistic->icon->component()" class="h-[300px] w-auto text-brand md:h-[400px] lg:h-[240px]" />
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- What we move --}}
    <section class="pt-16 pb-8 md:pt-20 md:pb-12 lg:pt-32 lg:pb-24">
        <div class="container-page flex flex-col gap-8 md:gap-12 lg:gap-16">
            <h2 class="text-4xl leading-[1.12] font-medium tracking-[-0.04em] text-ink md:text-6xl lg:max-w-[853px] lg:text-[64px] lg:leading-[1.2]">{{ $services['heading'] ?? '' }}</h2>

            <div class="h-px bg-line" aria-hidden="true"></div>

            <div class="flex flex-col gap-4 md:gap-6 lg:flex-row lg:items-start lg:justify-between">
                <x-site.section-label class="lg:flex-1">{{ __('What we move') }}</x-site.section-label>
                <div class="flex flex-col gap-8 text-base leading-[1.4] text-muted md:gap-12 md:text-2xl lg:w-[65.3%] lg:flex-row lg:gap-[75px] lg:text-xl lg:leading-[1.3]">
                    <p class="lg:flex-1">{{ $services['intro_left'] ?? '' }}</p>
                    <p class="lg:flex-1">{{ $services['intro_right'] ?? '' }}</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Solutions --}}
    @if ($this->solutions->isNotEmpty())
        {{-- On desktop the section is taller than its panel: the panel stays pinned while scrolling switches the solutions one by one. --}}
        <div class="pb-16">
            <section
                id="solutions"
                class="relative scroll-mt-8 lg:h-[calc(min(832px,100svh)+var(--steps)*50svh)]"
                style="--steps: {{ $this->solutions->count() }}"
                x-data="scrollSteps({{ $this->solutions->count() }})"
                x-on:scroll.window.passive="update()"
                x-on:resize.window="update()"
            >
                <div x-ref="panel" class="bg-night lg:sticky lg:top-[max(0px,calc((100svh-832px)/2))] lg:flex lg:h-[min(832px,100svh)] lg:gap-16">
                    <div class="flex gap-4 px-4 py-8 md:px-6 lg:flex-1 lg:gap-8 lg:p-8">
                        <div class="relative w-px shrink-0 self-stretch overflow-hidden bg-white/30" aria-hidden="true">
                            <span class="absolute top-0 left-0 h-[69px] w-px bg-white transition-transform duration-300 md:h-[125px]" x-bind:style="{ transform: `translateY(${markerOffset}px)` }"></span>
                        </div>

                        <div class="flex min-w-0 flex-1 flex-col gap-8 lg:justify-between">
                            <div class="flex flex-col gap-4 md:gap-6 lg:gap-8">
                                <x-site.section-label dark>{{ __('Our solutions') }}</x-site.section-label>

                                <ul class="flex flex-col gap-4">
                                    @foreach ($this->solutions as $solution)
                                        <li wire:key="solution-{{ $solution->id }}" x-ref="step{{ $loop->index }}">
                                            <button
                                                type="button"
                                                class="cursor-pointer text-left text-4xl leading-[1.12] font-medium tracking-[-0.04em] transition-colors md:text-5xl lg:text-[56px] lg:leading-[1.1]"
                                                x-bind:class="active === {{ $loop->index }} ? 'text-white' : 'text-white/30 hover:text-white/60'"
                                                x-on:click="go({{ $loop->index }})"
                                                x-bind:aria-current="active === {{ $loop->index }}"
                                            >{{ $solution->translate('title') }}</button>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>

                            <div class="grid">
                                @foreach ($this->solutions as $solution)
                                    <div
                                        wire:key="solution-description-{{ $solution->id }}"
                                        class="col-start-1 row-start-1 flex items-start justify-between gap-6 text-white transition-opacity duration-300 lg:items-center"
                                        x-bind:class="active === {{ $loop->index }} ? 'opacity-100' : 'opacity-0 pointer-events-none'"
                                    >
                                        <p class="max-w-[277px] text-base leading-[1.4] md:max-w-[457px] md:text-2xl lg:max-w-[342px] lg:text-base lg:leading-[1.2]">{{ $solution->translate('description') }}</p>
                                        <span class="text-[28px] leading-[1.12] md:text-[32px] lg:text-5xl lg:leading-[1.2]">{{ Str::padLeft($loop->iteration, 2, '0') }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="relative h-[380px] overflow-hidden md:h-[685px] lg:h-full lg:w-[48.6%] lg:shrink-0">
                        @foreach ($this->solutions as $solution)
                            @if ($image = $solution->fileUrl('image'))
                                <img
                                    wire:key="solution-image-{{ $solution->id }}"
                                    src="{{ $image }}"
                                    alt="{{ $solution->translate('title') }}"
                                    loading="lazy"
                                    class="absolute inset-0 size-full object-cover transition-opacity duration-500"
                                    x-bind:class="active === {{ $loop->index }} ? 'opacity-100' : 'opacity-0'"
                                >
                            @endif
                        @endforeach
                    </div>
                </div>
            </section>
        </div>
    @endif

    {{-- Trusted brands --}}
    @if ($this->marqueeBrands->isNotEmpty())
        <section class="container-page flex flex-col items-center gap-2 py-4 md:gap-4 md:py-16 lg:flex-row lg:justify-between lg:gap-8">
            <x-site.section-label class="shrink-0">{{ __('Trusted brands') }}</x-site.section-label>

            <div class="group mask-fade-x relative h-[82px] w-full overflow-hidden md:h-28 lg:w-[84.7%]">
                <div class="flex h-full w-max animate-marquee items-center group-hover:[animation-play-state:paused]">
                    @foreach ([0, 1] as $copy)
                        <ul class="flex shrink-0 items-center" @if ($copy) aria-hidden="true" @endif>
                            @foreach ($this->marqueeBrands as $brand)
                                <li wire:key="brand-{{ $copy }}-{{ $loop->index }}" class="px-[27px] md:px-16">
                                    <img src="{{ $brand->fileUrl('logo') }}" alt="{{ $copy ? '' : $brand->name }}" loading="lazy" class="h-[22px] w-auto max-w-[140px] object-contain md:h-[31px]">
                                </li>
                            @endforeach
                        </ul>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Why EGS --}}
    @if ($this->advantages->isNotEmpty())
        <section class="flex flex-col gap-8 py-16 md:gap-12 md:py-20 lg:gap-16 lg:py-32">
            <div class="container-page flex flex-col gap-4 md:gap-6">
                <x-site.section-label>{{ __('Why EGS') }}</x-site.section-label>
                <h2 class="text-4xl leading-[1.12] font-medium tracking-[-0.04em] text-ink md:text-6xl lg:text-[64px] lg:leading-[1.2]">{{ $this->content['advantages']['heading'] ?? '' }}</h2>
            </div>

            <div class="grid lg:grid-cols-3">
                @foreach ($this->advantages as $advantage)
                    <article wire:key="advantage-{{ $advantage->id }}" class="relative isolate flex h-[480px] flex-col justify-end gap-8 overflow-hidden bg-night px-4 py-8 text-white md:h-[640px] md:px-6 lg:h-[600px] lg:p-8">
                        @if ($image = $advantage->fileUrl('image'))
                            <img src="{{ $image }}" alt="" loading="lazy" class="absolute inset-0 -z-20 size-full object-cover">
                        @endif
                        <div class="absolute inset-0 -z-10 bg-black/50"></div>
                        <div class="scroll-edge-soft absolute inset-x-0 bottom-0 -z-10 h-1/2"></div>

                        @if ($advantage->icon)
                            <x-dynamic-component :component="$advantage->icon->component()" class="size-[52px] md:size-16" />
                        @endif
                        <div class="flex flex-col gap-2 md:gap-4">
                            <h3 class="text-2xl leading-[1.12] font-medium tracking-[-0.02em] md:text-4xl lg:text-[44px] lg:leading-[1.1]">{{ $advantage->translate('title') }}</h3>
                            <p class="text-base leading-[1.4] tracking-[-0.5px] text-white/70 md:text-2xl lg:text-xl">{{ $advantage->translate('description') }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Testimonials --}}
    @if ($this->testimonials->isNotEmpty())
        <section class="flex flex-col gap-4 py-16 md:gap-12 md:pb-20 lg:gap-24 lg:pb-32" x-data="{ current: 0, total: {{ $this->testimonials->count() }} }">
            <div class="flex flex-col gap-8">
                <div class="h-px bg-line" aria-hidden="true"></div>

                <div class="container-page flex items-center justify-between">
                    <x-site.section-label>{{ __('What our clients say') }}</x-site.section-label>

                    @if ($this->testimonials->count() > 1)
                        <div class="flex gap-1.5 md:gap-3">
                            <button type="button" class="flex size-[34px] cursor-pointer items-center justify-center rounded-full bg-mist text-ink transition hover:bg-line md:size-16" x-on:click="current = (current - 1 + total) % total" aria-label="{{ __('Previous testimonial') }}">
                                <x-icons.arrow-left class="size-[15px] md:size-7" />
                            </button>
                            <button type="button" class="flex size-[34px] cursor-pointer items-center justify-center rounded-full bg-mist text-ink transition hover:bg-line md:size-16" x-on:click="current = (current + 1) % total" aria-label="{{ __('Next testimonial') }}">
                                <x-icons.arrow-right class="size-[15px] md:size-7" />
                            </button>
                        </div>
                    @endif
                </div>
            </div>

            <div class="container-page grid">
                @foreach ($this->testimonials as $testimonial)
                    <figure
                        wire:key="testimonial-{{ $testimonial->id }}"
                        class="col-start-1 row-start-1 flex flex-col gap-8 transition-opacity duration-500 md:gap-16 lg:flex-row-reverse lg:gap-[165px]"
                        x-bind:class="current === {{ $loop->index }} ? 'opacity-100' : 'opacity-0 pointer-events-none'"
                        x-bind:aria-hidden="current !== {{ $loop->index }}"
                    >
                        <blockquote class="text-4xl leading-[1.3] font-medium tracking-[-0.04em] text-ink md:text-6xl md:leading-[1.12] lg:flex-1 lg:text-[64px] lg:leading-[1.2]">“{{ $testimonial->translate('quote') }}”</blockquote>
                        <figcaption class="flex flex-col gap-6 lg:w-[235px] lg:shrink-0">
                            @if ($photo = $testimonial->fileUrl('photo'))
                                <img src="{{ $photo }}" alt="{{ $testimonial->author_name }}" loading="lazy" class="h-[100px] w-[84px] object-cover md:h-[200px] md:w-[168px] lg:h-[280px] lg:w-[235px]">
                            @endif
                            <div class="flex flex-col gap-0.5 leading-[1.4] lg:leading-[1.3]">
                                <p class="text-xl font-semibold tracking-[-0.04em] text-ink">{{ $testimonial->author_name }}</p>
                                <p class="text-lg tracking-[-0.04em] text-muted lg:whitespace-nowrap">{{ $testimonial->translate('author_position') }}</p>
                            </div>
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        </section>
    @endif

    {{-- News --}}
    @if ($this->posts->isNotEmpty())
        <section id="news" class="container-page flex scroll-mt-8 flex-col gap-8 py-16 md:pt-20 lg:pt-32">
            <div class="flex flex-col gap-4 md:gap-6">
                <x-site.section-label>{{ __('News & insights') }}</x-site.section-label>
                <h2 class="text-4xl leading-[1.12] font-medium tracking-[-0.04em] text-ink md:text-6xl lg:text-[64px] lg:leading-[1.2]">{{ $this->content['news']['heading'] ?? '' }}</h2>
            </div>

            <div class="grid gap-16 md:gap-10 lg:grid-cols-3 lg:gap-6">
                @foreach ($this->posts as $post)
                    <article wire:key="post-{{ $post->id }}" class="flex flex-col gap-6">
                        @if ($image = $post->fileUrl('image'))
                            <img src="{{ $image }}" alt="" loading="lazy" class="aspect-[370/360] w-full object-cover md:aspect-[762/440] lg:aspect-[442/477]">
                        @endif
                        <div class="flex flex-col gap-2 md:gap-[19px]">
                            <div class="flex flex-wrap items-center gap-3 font-mono text-xs leading-[1.4] uppercase">
                                @if (filled($category = $post->translate('category')))
                                    <span class="flex items-center rounded-[4px] border border-faint bg-mist px-4 py-1.5 text-ink md:px-6 lg:h-6 lg:px-3 lg:py-0 lg:leading-3">{{ $category }}</span>
                                @endif
                                @if ($post->published_at)
                                    <time datetime="{{ $post->published_at->toDateString() }}" class="text-muted lg:leading-[1.2]">{{ $post->published_at->locale(app()->getLocale())->translatedFormat('j F Y') }}</time>
                                @endif
                            </div>
                            <h3 class="text-2xl leading-[1.4] tracking-[-0.02em] text-heading md:tracking-[-0.04em] lg:text-[30px] lg:leading-[1.3]">{{ $post->translate('title') }}</h3>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Request a quote --}}
    <section class="container-page flex flex-col gap-8 py-16 md:py-20 lg:flex-row lg:items-center lg:gap-4 lg:py-32">
        <div class="flex flex-col gap-8 md:gap-9 lg:flex-1">
            <div class="flex flex-col gap-4 md:gap-6">
                <x-site.section-label>{{ __('Request a quote') }}</x-site.section-label>
                <div class="flex flex-col gap-6">
                    <h2 class="text-4xl leading-[1.12] font-medium tracking-[-0.04em] text-ink md:text-6xl lg:max-w-[519px] lg:text-[64px] lg:leading-[1.1]">{{ $quote['heading'] ?? '' }}</h2>
                    @if (filled($quote['text'] ?? null))
                        <p class="text-base leading-[1.4] tracking-[-0.02em] text-muted md:text-xl lg:max-w-[582px] lg:leading-8">{{ $quote['text'] }}</p>
                    @endif
                </div>
            </div>
            <div class="flex gap-3 lg:gap-4">
                <x-site.quote-button class="flex-1 rounded-xl bg-brand px-6 py-4 text-base leading-[1.4] font-medium text-white hover:bg-brand/85 md:w-[190px] md:flex-none lg:w-auto lg:px-8">
                    {{ __('Request a Quote') }}
                </x-site.quote-button>
                <a href="#contact" class="inline-flex flex-1 items-center justify-center rounded-xl bg-mist px-6 py-4 text-base leading-[1.4] font-medium text-ink transition hover:bg-line md:w-[190px] md:flex-none lg:w-auto lg:px-8">{{ __('Track Shipment') }}</a>
            </div>
        </div>

        @if ($image = $publicUrl($quote['image'] ?? null))
            <img src="{{ $image }}" alt="" loading="lazy" class="h-[400px] w-full border border-mist object-cover md:h-[520px] lg:h-[740px] lg:w-auto lg:min-w-0 lg:flex-1">
        @endif
    </section>
</div>
