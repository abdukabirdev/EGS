@props(['story' => 'crane', 'hero' => [], 'journey' => ['steps' => [], 'finale' => []], 'image' => null, 'video' => null])

{{--
    The animated first screen of the home page, played by the scroll (resources/js/hero-crane.js): the 3D scene
    (`story` "crane", App\Enums\HeroStyle::Animation) or the photos (`story` "film", HeroStyle::Film, public/images/hero).
    It opens as the classic first screen: the photo and the video of the Earth (`image`, `video`), the texts and the big
    wordmark. The scroll takes the texts away and dives into the coast of the photo, which melts into the story: one EGS box
    on its way by sea, rail, road and air to Tashkent. The photos tell it like a slideshow film over one day, in ten stills
    of the real work, each a stop of the wheel, and cuts between them that go with the scroll: down from above the port
    at dawn to the crane lifting the box, in through the glass of its cab and round to the crane driver's view, into the
    blue of the box and out on a container train in the steppe, the box on a truck, in at its windscreen and round to
    the driver's view of the road to the airport at sunset, into the airport's lights where a freighter is loaded through
    its nose, up with the take-off, a dark flight, the box at customs in Tashkent at sunrise and at a warehouse. The 3D
    scene plays it moving: the ship comes into the port, a crane sets the
    box on a truck, the truck drives to the airfield (most of the road is cut out under a time-lapse with a counter of the
    kilometres), the box goes into the freighter and the plane takes off, and in Tashkent the box is on a truck again.
    From Tashkent the view zooms out to the whole Earth again, and the scroll goes straight on to the rest of the page.

    Beside the scene a panel tells about the service of each step (from the solutions in the admin panel), a rail at the bottom
    shows the steps and jumps to them, and the Earth at the end carries the multimodal summary and the quote button. Until
    the scene is ready, and for good with reduced motion (or, for the 3D scene, without WebGL), it is the classic first
    screen. The scene's
    elements are driven by inline styles, so none of them uses Tailwind's translate or scale utilities.

    A reload (or a step back to the page) in the middle of the story opens the page at its start; a reload under the story,
    where the rest of the page is read, comes back to the same place. The browser does not put the scroll back itself: the
    story makes the section tall only once its script runs, so the page stays hidden until the script has scrolled it back.
--}}
<script>
    (() => {
        try {
            history.scrollRestoration = 'manual';
            const saved = JSON.parse(sessionStorage.getItem('egs.hero.scroll') ?? 'null');
            const type = performance.getEntriesByType('navigation')[0]?.type;

            if (saved?.path === location.pathname && (type === 'reload' || type === 'back_forward')) {
                const root = document.documentElement;
                root.dataset.heroRestore = String(saved.offset);
                root.style.opacity = '0';
                setTimeout(() => root.style.removeProperty('opacity'), 2500);
            }
        } catch {}
    })();
</script>
<section
    x-data="heroCrane"
    x-on:scroll.window.passive="measure()"
    x-on:resize.window="measure(); placeSnaps()"
    class="group/hero relative isolate bg-[#0d1a33] text-white"
    x-bind:class="live && '{{ $story === 'film' ? 'h-[1375svh]' : 'h-[1000svh]' }} -mb-[100svh]'"
    x-bind:data-live="live"
    data-story="{{ $story }}"
    @if ($story === 'film')
        data-photos="{{ asset('images/hero') }}"
    @endif
    aria-labelledby="hero-title"
>
    @if ($story === 'film')
        {{-- The stops of a swipe on a touch screen, one at each still (placed by the script). --}}
        <div x-ref="snaps" class="pointer-events-none absolute inset-x-0 top-0" aria-hidden="true"></div>
    @endif
    <div
        x-ref="stage"
        class="relative h-(--hero-height) overflow-clip [--hero-height:700px] group-data-live/hero:sticky group-data-live/hero:top-0 group-data-live/hero:h-dvh md:[--hero-height:850px] lg:[--hero-height:max(100svh,760px)]"
    >
        <div x-ref="scene" class="absolute inset-0 -z-10 opacity-0 transition-opacity duration-1000">
            <canvas x-ref="canvas" class="size-full" aria-hidden="true"></canvas>

            @if ($story === 'film')
                {{-- The darker edges of the photos. --}}
                <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_center,transparent_50%,rgb(0_0_0/0.45))]" aria-hidden="true"></div>
            @endif
        </div>

        {{-- The dark veil the scene fades through while the plane flies to Tashkent. --}}
        <div x-ref="blackout" class="pointer-events-none absolute inset-0 -z-10 bg-[#050c1d] opacity-0" aria-hidden="true"></div>

        {{-- The time-lapse over the cut in the road: light trails stream past and the counter of the kilometres runs.
             The counter stands beside the panel of texts on wide screens, over it on phones. --}}
        <div x-ref="warp" class="pointer-events-none absolute inset-0 -z-10" style="opacity: 0; visibility: hidden" aria-hidden="true">
            <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_60%_45%,rgb(5_12_29/0.25),rgb(5_12_29/0.75))]"></div>
            <canvas x-ref="streaks" class="absolute inset-0 size-full"></canvas>
            <div class="absolute inset-x-0 top-0 flex h-[58%] items-center justify-center md:inset-y-0 md:left-[38%] md:h-auto">
                <p class="flex flex-col items-center gap-3 text-center">
                    <span class="font-mono text-xs leading-none text-white/70 uppercase md:text-sm">{{ __('On the road') }}</span>
                    <span class="flex items-baseline gap-3 text-[72px] leading-none font-medium tracking-[-0.06em] tabular-nums text-shadow-soft md:text-[120px] lg:text-[168px]">
                        <span x-ref="odometer">0</span>
                        <span class="font-mono text-lg tracking-normal text-white/70 md:text-2xl">{{ __('km') }}</span>
                    </span>
                </p>
            </div>
        </div>

        {{-- Shade where the texts are: on the left on wide screens, at the bottom on phones, and a little under the header. --}}
        <div class="pointer-events-none absolute inset-0 -z-10 bg-[linear-gradient(to_bottom,rgb(0_0_0/0.4),transparent_22%)]" aria-hidden="true"></div>
        <div x-show="live" x-cloak class="pointer-events-none absolute inset-0 -z-10 bg-[linear-gradient(to_top,rgb(4_10_22/0.85),rgb(4_10_22/0.45)_38%,transparent_62%)] md:bg-[linear-gradient(to_right,rgb(4_10_22/0.78),rgb(4_10_22/0.4)_34%,transparent_58%)]" aria-hidden="true"></div>

        {{-- The photo and the video of the Earth of the classic first screen, over the scene until the opening dives into them.
             Below the desktop the stage is taller than wide, so the 16:9 photo is shown wider than the screen. --}}
        <div x-ref="earth" class="absolute inset-0 -z-10 overflow-hidden bg-black" aria-hidden="true">
            <x-site.img
                x-ref="photo"
                :src="$image ?? asset('images/hero-earth.jpg')"
                sizes="(max-width: 767px) 1250px, (max-width: 1023px) 1520px, 100vw"
                alt=""
                fetchpriority="high"
                class="absolute inset-0 size-full object-cover object-[35%_center]"
            />
            @if ($video)
                <video
                    x-ref="video"
                    src="{{ $video }}"
                    muted
                    loop
                    playsinline
                    preload="none"
                    class="absolute inset-0 size-full object-cover object-[35%_center] motion-reduce:hidden"
                ></video>
            @endif
        </div>

        {{-- The source of the logo art painted in the scene; invisible, but laid out, so its letters can be measured. --}}
        <div x-ref="wordmark" class="pointer-events-none absolute top-0 left-0 w-40 opacity-0" aria-hidden="true">
            <x-icons.wordmark />
        </div>

        {{-- The opening: the texts and the big wordmark of the classic first screen. --}}
        <div x-ref="intro" class="absolute inset-0">
            <div class="container-page h-full">
                {{-- On phones the texts and the wordmark stack from the bottom, so a longer heading grows upwards instead of running into the wordmark. --}}
                <div class="relative flex h-full flex-col justify-end gap-8 pb-10 md:block md:pb-0">
                    <div class="relative inset-x-0 md:absolute md:top-[220px] md:left-auto md:w-[420px] lg:top-auto lg:bottom-16 lg:w-[536px] lg:pr-16">
                        {{-- A soft patch of blur behind the texts calms the busy city lights under them; its edges fade out, so it has no visible border. --}}
                        <div class="pointer-events-none absolute -inset-x-10 -inset-y-12 -z-10 backdrop-blur-lg mask-radial-closest-side mask-radial-from-40% mask-radial-to-100% md:-inset-x-16 md:-inset-y-16" aria-hidden="true"></div>
                        <div class="flex items-start gap-2 md:gap-3 lg:gap-5">
                            <x-icons.arrow-up-right stroke-width="1.5" class="order-last size-8 shrink-0 motion-safe:animate-enter-right md:order-first lg:mt-[7px]" />
                            <div class="flex flex-1 flex-col gap-2 md:gap-3 lg:gap-6">
                                <h1 id="hero-title" class="text-[32px] leading-[1.12] font-medium tracking-[-0.04em] text-shadow-soft motion-safe:animate-enter-right motion-safe:[animation-delay:120ms] md:text-[40px] lg:text-[52px] lg:leading-[1.1]">{{ $hero['title'] ?? '' }}</h1>
                                @if (filled($hero['text'] ?? null))
                                    <p class="max-w-[235px] text-sm leading-[1.4] tracking-[-0.02em] text-white/70 text-shadow-soft motion-safe:animate-enter-right motion-safe:[animation-delay:260ms] md:max-w-[405px] md:text-2xl lg:max-w-none lg:leading-8">{{ $hero['text'] }}</p>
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

            <p x-show="live" x-cloak class="absolute bottom-6 left-1/2 hidden -translate-x-1/2 flex-col items-center gap-3 font-mono text-[11px] leading-none text-white/60 uppercase lg:flex" aria-hidden="true">
                <span>{{ __('Scroll to explore') }}</span>
                <span class="h-8 w-px origin-top bg-current motion-safe:animate-pulse"></span>
            </p>
        </div>

        {{-- While the scene loads, the scroll waits at the photo of the Earth: how far the loading has come. --}}
        <div x-show="holding" x-cloak x-transition.opacity.duration.300ms class="pointer-events-none absolute inset-x-0 bottom-0 flex justify-center pb-10 lg:pb-16" role="status">
            <p class="flex flex-col items-center gap-3 font-mono text-[11px] leading-none text-white/75 uppercase">
                <span>{{ __('Loading the route') }}<span x-show="loaded > 0" x-text="` ${Math.round(loaded * 100)}%`"></span></span>
                <span class="relative block h-0.5 w-40 overflow-hidden rounded-full bg-white/20">
                    <span class="absolute inset-0 origin-left bg-white transition-transform duration-300" x-bind:class="{ 'motion-safe:animate-pulse': loaded === 0 }" x-bind:style="{ transform: `scaleX(${loaded > 0 ? loaded : 1})` }"></span>
                </span>
            </p>
        </div>

        {{-- The service of each step of the story, one at a time: on the left on wide screens, above the rail on phones. --}}
        <div x-show="live" x-cloak class="pointer-events-none absolute inset-0">
            {{-- The panels share one cell of a grid, so they take the place of the tallest and need no positioning of their own. --}}
            <div class="container-page flex h-full items-end pb-[88px] md:pb-[120px] lg:items-center lg:pb-0">
                <div class="grid w-full md:max-w-[480px] lg:max-w-[500px]">
                @foreach ($journey['steps'] as $step)
                    <article
                        x-ref="step{{ $loop->index }}"
                        class="col-start-1 row-start-1 flex flex-col items-start gap-3 self-end md:gap-4 lg:gap-5 lg:self-center"
                        style="opacity: 0; visibility: hidden"
                    >
                        <p class="font-mono text-xs leading-none text-white/65 uppercase">{{ Str::padLeft($loop->iteration, 2, '0') }} / {{ Str::padLeft($loop->count, 2, '0') }} · {{ $step['label'] }}</p>
                        <h2 class="text-[28px] leading-[1.1] font-medium tracking-[-0.04em] text-shadow-soft md:text-[40px] lg:text-[48px]">{{ $step['title'] }}</h2>
                        @if (filled($step['transit']))
                            <dl class="border-t border-white/15 pt-3 md:pt-4">
                                <div class="flex flex-col gap-2">
                                    <dt class="font-mono text-[11px] leading-none text-white/55 uppercase">{{ $step['transit_label'] }}</dt>
                                    <dd class="text-2xl leading-none tracking-[-0.03em] text-shadow-soft md:text-[32px]">{{ $step['transit'] }}</dd>
                                </div>
                            </dl>
                        @endif
                        @if ($step['url'])
                            <a href="{{ $step['url'] }}" class="pointer-events-auto inline-flex items-center gap-2 border-b border-white/40 pb-1 text-sm leading-none transition hover:border-white md:text-base">
                                {{ __('Learn more') }}
                                <x-icons.arrow-up-right class="size-4" />
                            </a>
                        @endif
                    </article>
                @endforeach
                </div>
            </div>
        </div>

        {{-- The rail of the steps: how far the story has come; a step's button scrolls to it. --}}
        <div x-show="live" x-cloak class="pointer-events-none absolute inset-x-0 bottom-0">
            <div class="container-page">
                <ol x-ref="rail" class="pointer-events-auto grid grid-cols-5 gap-2 pb-5 md:gap-4 md:pb-8 lg:max-w-[860px] lg:pb-10" style="opacity: 0; visibility: hidden" aria-label="{{ __('Route') }}">
                    @foreach ($journey['steps'] as $step)
                        <li>
                            <button
                                type="button"
                                x-on:click="goTo({{ $loop->index }})"
                                class="flex w-full cursor-pointer flex-col gap-2.5 pt-3 text-left font-mono text-[11px] leading-none uppercase transition-colors md:text-xs"
                                x-bind:class="step === {{ $loop->index }} ? 'text-white' : 'text-white/50 hover:text-white/80'"
                                x-bind:aria-current="step === {{ $loop->index }} ? 'step' : null"
                            >
                                <span class="relative block h-0.5 w-full overflow-hidden rounded-full bg-white/20">
                                    <span class="absolute inset-0 origin-left bg-current" style="transform: scaleX(var(--fill, 0))"></span>
                                </span>
                                <span><span class="hidden md:inline">{{ Str::padLeft($loop->iteration, 2, '0') }} </span>{{ $step['label'] }}</span>
                            </button>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>

        {{-- The closing words: every step in one route, and the quote. --}}
        <div x-ref="finale" x-show="live" x-cloak class="absolute inset-x-0 bottom-0" style="opacity: 0; visibility: hidden">
            <div class="container-page flex flex-col items-start gap-5 pb-10 md:gap-6 lg:pb-16">
                @if (filled($journey['finale']['title'] ?? null))
                    <p class="font-mono text-xs leading-none text-white/65 uppercase">{{ $journey['finale']['title'] }}</p>
                @endif
                <p class="max-w-[17ch] text-[32px] leading-[1.1] font-medium tracking-[-0.04em] text-shadow-soft md:text-[40px] lg:text-[52px]">{{ __('Get a quote for your route within 2 working hours.') }}</p>
                @if (filled($journey['finale']['summary'] ?? null))
                    <p class="max-w-[440px] text-sm leading-[1.45] text-white/75 text-shadow-soft md:text-lg">{{ $journey['finale']['summary'] }}</p>
                @endif
                <div class="flex flex-wrap items-center gap-x-6 gap-y-4">
                    <x-site.quote-button variant="white" size="sm" />
                    @if ($journey['finale']['url'] ?? null)
                        <a href="{{ $journey['finale']['url'] }}" class="inline-flex items-center gap-2 border-b border-white/40 pb-1 text-sm leading-none transition hover:border-white md:text-base">
                            {{ __('Learn more') }}
                            <x-icons.arrow-up-right class="size-4" />
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
