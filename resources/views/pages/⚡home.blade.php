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
@endphp

<div>
    {{-- Hero --}}
    <section class="relative isolate flex h-svh min-h-[600px] flex-col overflow-hidden bg-black text-white lg:min-h-[760px]">
        <img
            src="{{ $publicUrl($hero['image'] ?? null) ?? asset('images/hero-earth.jpg') }}"
            alt=""
            fetchpriority="high"
            class="absolute inset-0 -z-10 size-full object-cover object-[35%_center]"
        >
        <div class="absolute inset-0 -z-10 bg-gradient-to-b from-black/30 via-transparent to-black/20 lg:hidden"></div>

        <div class="container-page flex flex-1 flex-col justify-between pt-28 pb-6 md:pb-8 lg:pt-[27vh]">
            <div class="flex justify-end">
                <div class="relative w-full max-w-md lg:max-w-[420px]">
                    <x-icons.arrow-up-right class="absolute top-1 right-0 size-7 lg:-left-12 lg:right-auto lg:size-8" />
                    <h1 class="pr-12 text-4xl leading-[1.1] font-medium tracking-tight md:text-5xl lg:pr-0 lg:text-[3.25rem]">{{ $hero['title'] ?? '' }}</h1>
                    @if (filled($hero['text'] ?? null))
                        <p class="mt-5 text-base leading-snug text-white/90 md:text-xl lg:mt-7 lg:text-2xl lg:leading-[1.35]">{{ $hero['text'] }}</p>
                    @endif
                    <x-site.quote-button class="mt-6 bg-white px-4 py-2.5 text-sm text-ink hover:bg-white/85 md:hidden" />
                </div>
            </div>

            <p class="flex items-baseline gap-3 font-medium select-none md:gap-6" aria-hidden="true">
                <span class="-ml-[0.07em] text-[clamp(7rem,25vw,23rem)] leading-[0.75] tracking-[-0.06em] text-[#f0f0f0]">EGS</span>
                <span class="text-[clamp(2.25rem,8vw,7.5rem)] leading-[0.75] font-light tracking-[-0.04em]">GROUP</span>
            </p>
        </div>
    </section>

    {{-- About --}}
    <section id="about" class="container-page scroll-mt-8 py-16 md:py-24 xl:pt-16 xl:pb-32">
        <x-site.section-label>{{ __('About us') }}</x-site.section-label>

        <h2 class="mt-6 text-4xl leading-[1.2] font-medium tracking-[-0.02em] md:text-5xl xl:text-[4rem]">
            <span class="text-ink">{{ $about['heading'] ?? '' }}</span>
            <span class="text-muted">{{ $about['heading_muted'] ?? '' }}</span>
        </h2>

        <div class="mt-12 grid gap-10 md:mt-20 lg:grid-cols-2 lg:gap-20">
            @if ($image = $publicUrl($about['image'] ?? null))
                <img src="{{ $image }}" alt="{{ __('EGS team') }}" loading="lazy" class="aspect-[655/979] w-full object-cover lg:max-w-[655px]">
            @endif

            <div class="flex flex-col items-start gap-8 lg:pt-2">
                @foreach ($this->paragraphs($about['body'] ?? null) as $paragraph)
                    <p class="text-xl leading-snug text-ink md:text-[1.625rem] md:leading-[1.38]">{{ $paragraph }}</p>
                @endforeach

                <a href="#solutions" class="mt-4 inline-flex items-center gap-4 rounded-lg bg-brand-soft px-8 py-4 text-lg text-brand transition hover:bg-brand hover:text-white md:text-xl">
                    {{ __('More about EGS') }}
                    <x-icons.arrow-up-right class="size-5" />
                </a>
            </div>
        </div>
    </section>

    {{-- Statistics --}}
    @if ($this->statistics->isNotEmpty())
        <section class="container-page pb-16 md:pb-28 xl:pb-48">
            <dl class="grid md:grid-cols-3">
                @foreach ($this->statistics as $statistic)
                    <div
                        wire:key="statistic-{{ $statistic->id }}"
                        class="flex flex-col gap-6 border-line py-10 max-md:border-t md:gap-8 md:py-0 md:pr-6 md:not-first:border-l md:not-first:pl-10 xl:not-first:pl-20"
                    >
                        <dt class="text-2xl text-ink md:text-3xl xl:text-[2.5rem]">{{ $statistic->translate('label') }}</dt>
                        <dd class="text-7xl leading-none font-medium tracking-tight text-black xl:text-[7.5rem]">{{ $statistic->value }}</dd>
                        @if ($statistic->icon)
                            <x-dynamic-component :component="$statistic->icon->component()" class="mt-6 h-28 w-auto self-start text-brand md:mt-20 xl:mt-36 xl:h-36" />
                        @endif
                    </div>
                @endforeach
            </dl>
        </section>
    @endif

    {{-- What we move --}}
    <section class="container-page pb-16 md:pb-24">
        <h2 class="max-w-[900px] text-4xl leading-[1.2] font-medium tracking-[-0.02em] text-ink md:text-5xl xl:text-[4rem]">{{ $services['heading'] ?? '' }}</h2>

        <div class="mt-10 grid items-start gap-6 border-t border-line pt-10 md:mt-16 md:grid-cols-3 md:gap-8 md:pt-16">
            <x-site.section-label>{{ __('What we move') }}</x-site.section-label>
            <p class="text-lg leading-snug text-muted md:text-xl md:leading-[1.3]">{{ $services['intro_left'] ?? '' }}</p>
            <p class="text-lg leading-snug text-muted md:text-xl md:leading-[1.3]">{{ $services['intro_right'] ?? '' }}</p>
        </div>
    </section>

    {{-- Solutions --}}
    @if ($this->solutions->isNotEmpty())
        {{-- The section is taller than the screen: its content stays pinned while scrolling switches the solutions one by one. --}}
        <section
            id="solutions"
            class="relative bg-night"
            style="height: calc(100svh + {{ $this->solutions->count() * 50 }}svh)"
            x-data="scrollSteps({{ $this->solutions->count() }})"
            x-on:scroll.window.passive="update()"
            x-on:resize.window="update()"
        >
            <div class="sticky top-0 grid h-svh grid-rows-[auto_1fr] overflow-hidden lg:grid-cols-[740fr_700fr] lg:grid-rows-1">
                <div class="px-4 py-6 md:px-6 md:py-8 xl:px-8">
                    <div class="flex h-full flex-col border-l border-white/20 pl-4 md:pl-8">
                        <x-site.section-label dark>{{ __('Our solutions') }}</x-site.section-label>
    
                        <ul class="mt-8 flex flex-col">
                            @foreach ($this->solutions as $solution)
                                <li wire:key="solution-{{ $solution->id }}" class="relative">
                                    <span
                                        class="absolute top-0 -left-[calc(1rem+1px)] h-full w-px bg-white transition-opacity md:-left-[calc(2rem+1px)]"
                                        x-bind:class="active === {{ $loop->index }} ? 'opacity-100' : 'opacity-0'"
                                    ></span>
                                    <button
                                        type="button"
                                        class="cursor-pointer py-1 text-left text-4xl leading-[1.15] font-medium tracking-[-0.03em] transition-colors md:text-5xl xl:text-[3.5rem]"
                                        x-bind:class="active === {{ $loop->index }} ? 'text-white' : 'text-white/30 hover:text-white/60'"
                                        x-on:click="go({{ $loop->index }})"
                                        x-bind:aria-current="active === {{ $loop->index }}"
                                    >{{ $solution->translate('title') }}</button>
                                </li>
                            @endforeach
                        </ul>
    
                        <div class="mt-6 grid flex-1 items-end md:mt-10 lg:mt-24">
                            @foreach ($this->solutions as $solution)
                                <div
                                    wire:key="solution-description-{{ $solution->id }}"
                                    class="col-start-1 row-start-1 flex items-start justify-between gap-8 text-white transition-opacity duration-300"
                                    x-bind:class="active === {{ $loop->index }} ? 'opacity-100' : 'opacity-0 pointer-events-none'"
                                >
                                    <p class="max-w-[340px] text-base leading-snug">{{ $solution->translate('description') }}</p>
                                    <span class="text-5xl leading-none font-light">{{ Str::padLeft($loop->iteration, 2, '0') }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
    
                <div class="relative overflow-hidden">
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
    @endif

    {{-- Trusted brands --}}
    @if ($this->marqueeBrands->isNotEmpty())
        <section class="container-page flex flex-col gap-8 py-20 md:flex-row md:items-center md:py-40 xl:py-48">
            <x-site.section-label class="shrink-0">{{ __('Trusted brands') }}</x-site.section-label>

            <div class="group mask-fade-x relative flex-1 overflow-hidden">
                <div class="flex w-max animate-marquee items-center group-hover:[animation-play-state:paused]">
                    @foreach ([0, 1] as $copy)
                        <ul class="flex shrink-0 items-center" @if ($copy) aria-hidden="true" @endif>
                            @foreach ($this->marqueeBrands as $brand)
                                <li wire:key="brand-{{ $copy }}-{{ $loop->index }}" class="px-8 md:px-14">
                                    <img src="{{ $brand->fileUrl('logo') }}" alt="{{ $copy ? '' : $brand->name }}" loading="lazy" class="h-7 w-auto max-w-[140px] object-contain opacity-80 md:h-11">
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
        <section class="pb-20 md:pb-32 xl:pb-48">
            <div class="container-page">
                <x-site.section-label>{{ __('Why EGS') }}</x-site.section-label>
                <h2 class="mt-6 text-4xl leading-[1.2] font-medium tracking-[-0.02em] text-ink md:text-5xl xl:text-[4rem]">{{ $this->content['advantages']['heading'] ?? '' }}</h2>
            </div>

            <div class="mt-12 grid md:mt-16 md:grid-cols-3">
                @foreach ($this->advantages as $advantage)
                    <article wire:key="advantage-{{ $advantage->id }}" class="relative isolate flex aspect-[480/600] flex-col justify-end overflow-hidden bg-night p-6 text-white max-md:aspect-[4/5] xl:p-8">
                        @if ($image = $advantage->fileUrl('image'))
                            <img src="{{ $image }}" alt="" loading="lazy" class="absolute inset-0 -z-20 size-full object-cover">
                        @endif
                        <div class="absolute inset-0 -z-10 bg-gradient-to-b from-black/10 via-black/30 to-black/60"></div>

                        @if ($advantage->icon)
                            <x-dynamic-component :component="$advantage->icon->component()" class="size-14" />
                        @endif
                        <h3 class="mt-10 text-3xl leading-[1.1] font-medium tracking-tight xl:text-[2.75rem]">{{ $advantage->translate('title') }}</h3>
                        <p class="mt-6 text-base leading-snug text-white/80 xl:text-xl">{{ $advantage->translate('description') }}</p>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Testimonials --}}
    @if ($this->testimonials->isNotEmpty())
        <section class="border-t border-line" x-data="{ current: 0, total: {{ $this->testimonials->count() }} }">
            <div class="container-page py-8">
                <div class="flex items-center justify-between">
                    <x-site.section-label>{{ __('What our clients say') }}</x-site.section-label>

                    @if ($this->testimonials->count() > 1)
                        <div class="flex gap-3">
                            <button type="button" class="flex size-12 cursor-pointer items-center justify-center rounded-full bg-mist text-ink transition hover:bg-line md:size-16" x-on:click="current = (current - 1 + total) % total" aria-label="{{ __('Previous testimonial') }}">
                                <x-icons.arrow-left class="size-6" />
                            </button>
                            <button type="button" class="flex size-12 cursor-pointer items-center justify-center rounded-full bg-mist text-ink transition hover:bg-line md:size-16" x-on:click="current = (current + 1) % total" aria-label="{{ __('Next testimonial') }}">
                                <x-icons.arrow-right class="size-6" />
                            </button>
                        </div>
                    @endif
                </div>

                <div class="grid pt-10 pb-12 md:pt-14 md:pb-24 xl:pb-48">
                    @foreach ($this->testimonials as $testimonial)
                        <figure
                            wire:key="testimonial-{{ $testimonial->id }}"
                            class="col-start-1 row-start-1 grid gap-8 transition-opacity duration-500 lg:grid-cols-[435px_1fr] lg:gap-0"
                            x-bind:class="current === {{ $loop->index }} ? 'opacity-100' : 'opacity-0 pointer-events-none'"
                            x-bind:aria-hidden="current !== {{ $loop->index }}"
                        >
                            <figcaption class="flex items-center gap-4 lg:flex-col lg:items-start">
                                @if ($photo = $testimonial->fileUrl('photo'))
                                    <img src="{{ $photo }}" alt="{{ $testimonial->author_name }}" loading="lazy" class="aspect-[235/295] w-20 object-cover lg:w-[235px]">
                                @endif
                                <div class="lg:mt-6">
                                    <p class="text-lg font-medium text-ink md:text-xl">{{ $testimonial->author_name }}</p>
                                    <p class="text-base text-muted md:text-lg">{{ $testimonial->translate('author_position') }}</p>
                                </div>
                            </figcaption>
                            <blockquote class="text-3xl leading-[1.2] font-medium tracking-[-0.02em] text-ink md:text-5xl xl:text-[4rem]">“{{ $testimonial->translate('quote') }}”</blockquote>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- News --}}
    @if ($this->posts->isNotEmpty())
        <section id="news" class="container-page scroll-mt-8 pb-20 md:pb-32 xl:pb-48">
            <x-site.section-label>{{ __('News & insights') }}</x-site.section-label>
            <h2 class="mt-6 text-4xl leading-[1.2] font-medium tracking-[-0.02em] text-ink md:text-5xl xl:text-[4rem]">{{ $this->content['news']['heading'] ?? '' }}</h2>

            <div class="mt-10 grid gap-10 md:mt-12 md:grid-cols-3 md:gap-6">
                @foreach ($this->posts as $post)
                    <article wire:key="post-{{ $post->id }}">
                        @if ($image = $post->fileUrl('image'))
                            <img src="{{ $image }}" alt="" loading="lazy" class="aspect-[442/477] w-full object-cover">
                        @endif
                        <div class="mt-6 flex flex-wrap items-center gap-3 font-mono text-xs uppercase">
                            @if (filled($category = $post->translate('category')))
                                <span class="rounded-sm border border-line bg-mist px-3 py-1 text-ink">{{ $category }}</span>
                            @endif
                            @if ($post->published_at)
                                <time datetime="{{ $post->published_at->toDateString() }}" class="text-muted">{{ $post->published_at->locale(app()->getLocale())->translatedFormat('j F Y') }}</time>
                            @endif
                        </div>
                        <h3 class="mt-5 text-2xl leading-[1.3] font-medium tracking-[-0.01em] text-ink md:text-[1.875rem]">{{ $post->translate('title') }}</h3>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Request a quote --}}
    <section class="container-page grid gap-12 pb-20 md:pb-32 lg:grid-cols-2 lg:gap-10">
        <div>
            <x-site.section-label>{{ __('Request a quote') }}</x-site.section-label>
            <h2 class="mt-6 max-w-md text-4xl leading-[1.1] font-medium tracking-[-0.02em] text-ink md:text-5xl xl:text-[4rem]">{{ $quote['heading'] ?? '' }}</h2>
            @if (filled($quote['text'] ?? null))
                <p class="mt-8 max-w-xl text-lg leading-normal text-muted md:text-xl md:leading-[1.6]">{{ $quote['text'] }}</p>
            @endif
            <div class="mt-10 flex flex-wrap gap-4">
                <x-site.quote-button class="bg-brand px-8 py-4 text-base text-white hover:bg-brand/85">
                    {{ __('Request a Quote') }}
                </x-site.quote-button>
                <a href="#contact" class="inline-flex items-center justify-center rounded-lg bg-mist px-8 py-4 text-base text-ink transition hover:bg-line">{{ __('Track Shipment') }}</a>
            </div>
        </div>

        @if ($image = $publicUrl($quote['image'] ?? null))
            <img src="{{ $image }}" alt="" loading="lazy" class="aspect-[681/851] w-full object-cover lg:max-w-[681px] lg:justify-self-end">
        @endif
    </section>
</div>
