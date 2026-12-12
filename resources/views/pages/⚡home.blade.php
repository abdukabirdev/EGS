<?php

use App\Enums\HeroStyle;
use App\Models\Advantage;
use App\Models\Brand;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Solution;
use App\Models\Statistic;
use App\Models\Testimonial;
use App\Support\Seo;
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
        return collect(['hero', 'about', 'services', 'advantages', 'news'])
            ->mapWithKeys(fn (string $group): array => [$group => Setting::localizedGroup($group)])
            ->all();
    }

    /**
     * @return Collection<int, Statistic>
     */
    #[Computed]
    public function statistics(): Collection
    {
        return Statistic::query()->visible()->where('show_on_home', true)->get();
    }

    /**
     * @return Collection<int, Solution>
     */
    #[Computed]
    public function solutions(): Collection
    {
        return Solution::query()->onHomePage()->get();
    }

    /**
     * @return Collection<int, Brand>
     */
    #[Computed]
    public function brands(): Collection
    {
        return Brand::query()->visible()->get();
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
        return Post::query()->published()->with('category')->limit(3)->get();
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

    /**
     * The first screen chosen in the admin panel: the globe (the video and the photo of the Earth), the photo animation or
     * the 3D animation.
     */
    #[Computed]
    public function heroStyle(): HeroStyle
    {
        return HeroStyle::current();
    }

    /**
     * The services named beside the steps of the animation (sea, then rail in the film or the port in the 3D scene, road,
     * air and the arrival in Tashkent with customs clearance), with their transit time (for customs, the time it takes),
     * and told in its closing words; a step whose service is switched off in the admin panel keeps only its label.
     *
     * @return array{
     *     steps: list<array{label: string, title: string, transit: string, transit_label: string, url: string|null}>,
     *     finale: array{title: string, summary: string, url: string|null}
     * }
     */
    #[Computed]
    public function journey(): array
    {
        $steps = [
            'ocean-freight' => __('Ocean'),
            ...($this->heroStyle === HeroStyle::Film ? ['rail-freight' => __('Rail')] : ['container-shipping' => __('Port')]),
            'road-freight' => __('Road'),
            'air-freight' => __('Air'),
            'customs-clearance' => __('Tashkent'),
        ];
        $solutions = Solution::query()->visible()->whereIn('slug', [...array_keys($steps), 'multimodal-logistics'])->get()->keyBy('slug');
        $finale = $solutions->get('multimodal-logistics');

        return [
            'steps' => collect($steps)->map(fn (string $label, string $slug): array => [
                'label' => $label,
                'title' => $solutions->get($slug)?->translate('title') ?: $label,
                'transit' => (string) $solutions->get($slug)?->translate('transit_time'),
                'transit_label' => $slug === 'customs-clearance' ? __('Clearance time') : __('Transit time'),
                'url' => $solutions->has($slug) ? localized_route('solutions.show', $solutions->get($slug)) : null,
            ])->values()->all(),
            'finale' => [
                'title' => (string) $finale?->translate('title'),
                'summary' => (string) $finale?->translate('summary'),
                'url' => $finale ? localized_route('solutions.show', $finale) : null,
            ],
        ];
    }

    public function render(): View
    {
        $hero = $this->content['hero'];

        return $this->view()
            ->title(Seo::oneLine($hero['seo_title'] ?? null) ?: __('EGS Group — Global cargo transportation'))
            ->layoutData([
                'description' => Seo::oneLine($hero['seo_description'] ?? null) ?: null,
                'darkHeader' => true,
            ]);
    }
};
?>

@php
    $hero = $this->content['hero'];
    $about = $this->content['about'];
    $services = $this->content['services'];
    $publicUrl = fn (?string $path): ?string => filled($path) ? Storage::disk('public')->url($path) : null;
    $video = $publicUrl($hero['video'] ?? null);
@endphp

<div>
    @if ($this->heroStyle->isAnimated())
        <x-site.hero-crane :story="$this->heroStyle === HeroStyle::Film ? 'film' : 'crane'" :hero="$hero" :journey="$this->journey" :image="$publicUrl($hero['image'] ?? null)" :video="$video" />
    @else
        {{-- Hero: the video plays muted (browsers block sound until a tap), so a tap anywhere outside the links and buttons toggles its sound.
             With reduced motion the video is neither loaded nor played; with the data saver on it waits for a tap on the sound button; it pauses once the page has covered the hero.
             The hero stays in place (sticky) while the rest of the page scrolls up over it like a sheet. When it is taller than the window (phones),
             it first scrolls until its bottom is in view, so the logo is seen before it gets covered.
             On load the texts and then the logo slide in from the right. --}}
        <section
            @if ($video)
                x-data="{
                    muted: true,
                    playing: false,
                    reducedMotion: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
                    saveData: navigator.connection?.saveData === true,
                    init() {
                        if (this.reducedMotion || this.saveData) {
                            return;
                        }

                        {{-- The video starts once the page has loaded, so its download doesn't hold back the photo and the texts of the first screen. --}}
                        document.readyState === 'complete' ? this.play() : window.addEventListener('load', () => this.play(), { once: true });
                    },
                    play() {
                        $refs.video.play().then(() => this.playing = true).catch(() => this.playing = false);
                    },
                    pause() {
                        $refs.video.pause();
                    },
                    covered: false,
                    watchCover() {
                        const covered = window.scrollY >= $el.offsetHeight;

                        if (covered === this.covered) {
                            return;
                        }

                        this.covered = covered;
                        covered ? this.pause() : this.playing && this.play();
                    },
                    toggleSound() {
                        if (this.reducedMotion) {
                            return;
                        }

                        $refs.video.muted = ! $refs.video.muted;
                        this.muted = $refs.video.muted;

                        if (! this.playing) {
                            this.play();
                        }
                    },
                }"
                x-on:scroll.window.passive="watchCover()"
                x-on:click="if (! $event.target.closest('a, button')) toggleSound()"
            @endif
            class="sticky top-[min(0px,calc(100svh_-_var(--hero-height)))] isolate h-(--hero-height) overflow-hidden bg-black text-white [--hero-height:700px] md:[--hero-height:850px] lg:[--hero-height:max(100svh,760px)]"
        >
            {{-- Below the desktop the hero is taller than wide, so the 16:9 photo is shown wider than the screen (700px / 850px high). --}}
            <x-site.img
                :src="$publicUrl($hero['image'] ?? null) ?? asset('images/hero-earth.jpg')"
                sizes="(max-width: 767px) 1250px, (max-width: 1023px) 1520px, 100vw"
                alt=""
                fetchpriority="high"
                class="absolute inset-0 -z-10 size-full object-cover object-[35%_center]"
            />
            @if ($video)
                <video
                    x-ref="video"
                    src="{{ $video }}"
                    muted
                    loop
                    playsinline
                    preload="none"
                    aria-hidden="true"
                    class="absolute inset-0 -z-10 size-full object-cover object-[35%_center] motion-reduce:hidden"
                ></video>
            @endif

            <div class="container-page h-full">
                {{-- On phones the texts and the wordmark stack from the bottom, so a longer heading grows upwards instead of running into the wordmark. --}}
                <div class="relative flex h-full flex-col justify-end gap-8 pb-10 md:block md:pb-0">
                    <div class="relative inset-x-0 md:absolute md:top-[220px] md:left-auto md:w-[420px] lg:top-auto lg:bottom-16 lg:w-[536px] lg:pr-16">
                        {{-- A soft patch of blur behind the texts calms the busy city lights under them; its edges fade out, so it has no visible border. --}}
                        <div class="pointer-events-none absolute -inset-x-10 -inset-y-12 -z-10 backdrop-blur-lg mask-radial-closest-side mask-radial-from-40% mask-radial-to-100% md:-inset-x-16 md:-inset-y-16" aria-hidden="true"></div>
                        <div class="flex items-start gap-2 md:gap-3 lg:gap-5">
                            <x-icons.arrow-up-right stroke-width="1.5" class="order-last size-8 shrink-0 motion-safe:animate-enter-right md:order-first lg:mt-[7px]" />
                            <div class="flex flex-1 flex-col gap-2 md:gap-3 lg:gap-6">
                                <h1 class="text-[32px] leading-[1.12] font-medium tracking-[-0.04em] text-shadow-soft motion-safe:animate-enter-right motion-safe:[animation-delay:120ms] md:text-[40px] lg:text-[52px] lg:leading-[1.1]">{{ $hero['title'] ?? '' }}</h1>
                                @if (filled($hero['text'] ?? null))
                                    <p class="max-w-[235px] text-sm leading-[1.4] tracking-[-0.02em] text-white/65 text-shadow-soft motion-safe:animate-enter-right motion-safe:[animation-delay:260ms] md:max-w-[405px] md:text-2xl lg:max-w-none lg:leading-8">{{ $hero['text'] }}</p>
                                @endif
                            </div>
                        </div>
                        <x-site.quote-button variant="white" size="sm" class="mt-4 motion-safe:animate-enter-right motion-safe:[animation-delay:400ms] md:hidden" />
                    </div>

                    <x-icons.logo data-hero-logo class="relative h-auto w-[72%] shrink-0 md:absolute md:bottom-10 md:left-0 md:w-[48%] lg:bottom-16 lg:w-[42%] motion-safe:animate-enter-right motion-safe:[animation-delay:500ms]" />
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
    @endif

    {{-- Everything below the hero is one opaque sheet that scrolls up over it; a soft shadow on the hero marks its edge. --}}
    <div data-hero-cover class="relative z-10 bg-white shadow-[0_-16px_48px_rgb(0_0_0/0.35)]">
        {{-- About --}}
        <section id="about" class="container-page flex scroll-mt-12 flex-col gap-16 py-16">
            <div class="flex flex-col gap-8 md:gap-12 lg:gap-24">
                <div class="flex flex-col gap-4 md:gap-6">
                    <x-site.section-label>{{ __('About us') }}</x-site.section-label>
                    {{-- Like the mission quote of the about page, the words fill from a pale grey to dark while the heading scrolls through the viewport;
                         the strong contrast makes the fill easy to follow. With reduced motion it keeps the two tones of the design. --}}
                    <x-site.fill-words
                        :lit="$about['heading'] ?? ''"
                        :muted="$about['heading_muted'] ?? ''"
                        lit-class="text-heading"
                        muted-class="mt-4 block text-2xl leading-[1.3] tracking-[-0.03em] md:mt-6 md:text-4xl lg:text-[40px]"
                        class="text-4xl leading-[1.12] font-medium tracking-[-0.04em] text-heading/20 motion-reduce:text-muted md:text-6xl lg:text-[64px] lg:leading-[1.2]"
                    />
                </div>

                <div class="flex flex-col gap-8 lg:flex-row lg:gap-20">
                    @if ($image = $publicUrl($about['image'] ?? null))
                        <x-site.img :src="$image" alt="{{ __('EGS team') }}" loading="lazy" class="aspect-[370/410] w-full border border-mist object-cover md:aspect-[762/820] lg:aspect-auto lg:h-[740px] lg:w-[655px] lg:shrink-0" />
                    @endif

                    <div class="flex flex-col items-start gap-8 lg:flex-1">
                        <div class="space-y-[1.4em] text-base leading-[1.4] text-ink md:text-2xl lg:text-[26px]">
                            @foreach ($this->paragraphs($about['body'] ?? null) as $paragraph)
                                <p>{{ $paragraph }}</p>
                            @endforeach
                        </div>

                        <x-site.button :href="localized_route('about')" variant="soft" icon="arrow-up-right">{{ __('More about EGS') }}</x-site.button>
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
                                <p x-data="countUp(@js($statistic->value))" x-intersect.once="start()" x-text="display" class="text-[80px] leading-[1.12] font-medium tracking-[-0.02em] text-black md:text-[120px] lg:leading-[1.1]">{{ $statistic->value }}</p>
                            </div>
                            @if ($statistic->icon)
                                <x-dynamic-component :component="$statistic->icon->component()" class="h-[300px] w-auto max-w-full text-brand md:h-[400px] lg:h-[240px]" />
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- What we move --}}
        <section class="pt-16 pb-8 md:pt-20 md:pb-12 lg:pt-32 lg:pb-24">
            <div class="container-page flex flex-col gap-8 md:gap-12 lg:gap-16">
                <h2 class="text-4xl leading-[1.12] font-medium tracking-[-0.04em] text-ink max-xs:text-[32px] md:text-6xl lg:max-w-[853px] lg:text-[64px] lg:leading-[1.2]">{{ $services['heading'] ?? '' }}</h2>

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
            {{-- The section is taller than its full-screen panel: the panel stays pinned while scrolling switches the solutions one by one.
                 Phones and tablets do the same with the image under the text (`pinnable:`); on screens too short for that the solutions are switched by tapping. --}}
            <div class="pb-16">
                <section
                    id="solutions"
                    class="relative pinnable:h-[calc(100svh+var(--steps)*50svh)] lg:h-[calc(100svh+var(--steps)*50svh)]"
                    style="--steps: {{ $this->solutions->count() }}"
                    x-data="scrollSteps({{ $this->solutions->count() }})"
                    x-on:scroll.window.passive="update()"
                    x-on:resize.window="update()"
                >
                    <div x-ref="panel" class="bg-night pinnable:sticky pinnable:top-0 pinnable:flex pinnable:h-svh pinnable:flex-col lg:sticky lg:top-0 lg:flex lg:h-svh lg:gap-16">
                        <div class="flex gap-4 px-4 py-8 pinnable:shrink-0 pinnable:pt-16 pinnable:pb-6 md:px-6 lg:min-w-0 lg:flex-1 lg:gap-8 lg:p-8 lg:pt-28">
                            <div class="relative w-px shrink-0 self-stretch overflow-hidden bg-white/30" aria-hidden="true">
                                <span class="absolute top-0 left-0 h-[69px] w-px bg-white transition-transform duration-300 max-md:pinnable:h-[61px] md:h-[125px]" x-bind:style="{ transform: `translateY(${markerOffset}px)` }"></span>
                            </div>

                            <div class="flex min-w-0 flex-1 flex-col gap-8 pinnable:gap-6 lg:justify-between">
                                <div class="flex flex-col gap-4 md:gap-6 lg:gap-8">
                                    <x-site.section-label dark>{{ __('Our solutions') }}</x-site.section-label>

                                    <ul class="flex flex-col gap-4 max-md:pinnable:gap-3">
                                        @foreach ($this->solutions as $solution)
                                            <li wire:key="solution-{{ $solution->id }}" x-ref="step{{ $loop->index }}">
                                                <button
                                                    type="button"
                                                    class="cursor-pointer text-left text-4xl leading-[1.12] font-medium tracking-[-0.04em] break-words transition-colors max-xs:text-[30px] max-md:pinnable:text-[28px] md:text-5xl lg:text-[clamp(40px,3.9vw,56px)] lg:leading-[1.1]"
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

                        <div class="relative h-[380px] overflow-hidden pinnable:h-auto pinnable:min-h-0 pinnable:flex-1 md:h-[685px] lg:h-full lg:w-[48.6%] lg:shrink-0">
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

        <x-site.brands-strip :brands="$this->brands" />

        {{-- Why EGS --}}
        @if ($this->advantages->isNotEmpty())
            <section class="flex flex-col gap-8 py-16 md:gap-12 md:py-20 lg:gap-16 lg:py-32">
                <div class="container-page flex flex-col gap-4 md:gap-6">
                    <x-site.section-label>{{ __('Why EGS') }}</x-site.section-label>
                    <h2 class="text-4xl leading-[1.12] font-medium tracking-[-0.04em] text-ink md:text-6xl lg:text-[64px] lg:leading-[1.2]">{{ $this->content['advantages']['heading'] ?? '' }}</h2>
                </div>

                {{-- The cards open one after another as they scroll into view; side by side (desktop) each waits for the previous one. --}}
                <div class="grid lg:grid-cols-3 lg:[--reveal-step:250ms]">
                    @foreach ($this->advantages as $advantage)
                        {{-- The observer sits on a wrapper: a fully clipped element does not count as visible. --}}
                        <div wire:key="advantage-{{ $advantage->id }}" x-data x-reveal style="--reveal-index: {{ $loop->index }}">
                            <article class="reveal-open relative isolate flex h-[480px] flex-col justify-end gap-8 overflow-hidden bg-night px-4 py-8 text-white md:h-[640px] md:px-6 lg:h-[600px] lg:p-8">
                                @if ($image = $advantage->fileUrl('image'))
                                    <x-site.img :src="$image" alt="" loading="lazy" class="reveal-zoom absolute inset-0 -z-20 size-full object-cover" />
                                @endif
                                <div class="absolute inset-0 -z-10 bg-black/50"></div>
                                <div class="scroll-edge-soft absolute inset-x-0 bottom-0 -z-10 h-1/2"></div>

                                @if ($advantage->icon)
                                    <x-dynamic-component :component="$advantage->icon->component()" class="reveal-rise size-[52px] md:size-16" />
                                @endif
                                <div class="reveal-rise flex flex-col gap-2 md:gap-4">
                                    <h3 class="text-2xl leading-[1.12] font-medium tracking-[-0.02em] md:text-4xl lg:text-[44px] lg:leading-[1.1]">{{ $advantage->translate('title') }}</h3>
                                    <p class="text-base leading-[1.4] tracking-[-0.5px] text-white/70 md:text-2xl lg:text-xl">{{ $advantage->translate('description') }}</p>
                                </div>
                            </article>
                        </div>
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
                            class="col-start-1 row-start-1 flex min-w-0 flex-col gap-8 transition-opacity duration-500 md:gap-16 lg:flex-row-reverse lg:gap-[165px]"
                            x-bind:class="current === {{ $loop->index }} ? 'opacity-100' : 'opacity-0 pointer-events-none'"
                            x-bind:aria-hidden="current !== {{ $loop->index }}"
                        >
                            <blockquote class="text-3xl leading-[1.3] font-medium tracking-[-0.04em] break-words hyphens-auto text-ink md:text-5xl md:leading-[1.15] lg:flex-1 lg:text-[56px] lg:leading-[1.2]">“{{ $testimonial->translate('quote') }}”</blockquote>
                            <figcaption class="flex flex-col gap-6 lg:w-[235px] lg:shrink-0">
                                @if ($photo = $testimonial->fileUrl('photo'))
                                    <x-site.img :src="$photo" alt="{{ $testimonial->author_name }}" loading="lazy" class="h-[100px] w-[84px] object-cover md:h-[200px] md:w-[168px] lg:h-[280px] lg:w-[235px]" />
                                @endif
                                <div class="flex flex-col gap-0.5 leading-[1.4] lg:leading-[1.3]">
                                    <p class="text-xl font-semibold tracking-[-0.04em] text-ink">{{ $testimonial->author_name }}</p>
                                    <p class="text-lg tracking-[-0.04em] text-muted">{{ $testimonial->translate('author_position') }}</p>
                                </div>
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- News --}}
        @if ($this->posts->isNotEmpty())
            <section id="news" class="container-page flex scroll-mt-12 flex-col gap-8 py-16 md:pt-20 lg:pt-32">
                <div class="flex flex-col gap-4 md:gap-6">
                    <x-site.section-label>{{ __('News & insights') }}</x-site.section-label>
                    <h2 class="text-4xl leading-[1.12] font-medium tracking-[-0.04em] text-ink md:text-6xl lg:text-[64px] lg:leading-[1.2]">{{ $this->content['news']['heading'] ?? '' }}</h2>
                </div>

                {{-- The photos open one after another as they scroll into view; side by side (desktop) each waits for the previous one. --}}
                <div class="grid gap-16 md:gap-10 lg:grid-cols-3 lg:gap-6 lg:[--reveal-step:250ms]">
                    @foreach ($this->posts as $post)
                        <article wire:key="post-{{ $post->id }}" x-data x-reveal style="--reveal-index: {{ $loop->index }}" class="group relative flex flex-col gap-6">
                            @if ($image = $post->fileUrl('image'))
                                <div class="reveal-open overflow-hidden">
                                    <x-site.img :src="$image" alt="" loading="lazy" class="reveal-zoom aspect-[370/360] w-full object-cover md:aspect-[762/440] lg:aspect-[442/477]" />
                                </div>
                            @endif
                            <div class="reveal-rise flex flex-col gap-2 md:gap-[19px]">
                                <div class="flex flex-wrap items-center gap-3 font-mono text-xs leading-[1.4] uppercase">
                                    @if ($post->category)
                                        <span class="flex items-center rounded-[4px] border border-faint bg-mist px-4 py-1.5 text-ink md:px-6 lg:h-6 lg:px-3 lg:py-0 lg:leading-3">{{ $post->category->translate('name') }}</span>
                                    @endif
                                    @if ($post->published_at)
                                        <time datetime="{{ $post->published_at->toDateString() }}" class="text-muted lg:leading-[1.2]">{{ $post->published_at->locale(\App\Support\Localization::dateLocale())->translatedFormat('j F Y') }}</time>
                                    @endif
                                </div>
                                <h3 class="text-2xl leading-[1.4] tracking-[-0.02em] text-heading transition-colors group-hover:text-brand md:tracking-[-0.04em] lg:text-[30px] lg:leading-[1.3]">
                                    <a href="{{ localized_route('news.show', $post) }}" class="after:absolute after:inset-0">{{ $post->translate('title') }}</a>
                                </h3>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <x-site.quote-cta />
    </div>
</div>
