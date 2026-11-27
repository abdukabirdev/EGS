<?php

use App\Models\Brand;
use App\Models\Faq;
use App\Models\Setting;
use App\Models\Statistic;
use App\Models\TeamMember;
use App\Support\Headline;
use App\Support\VideoEmbed;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    /**
     * Texts and images of the page, already resolved to the current language.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function content(): array
    {
        return Setting::localizedGroup('about_page');
    }

    /**
     * @return Collection<int, Statistic>
     */
    #[Computed]
    public function statistics(): Collection
    {
        return Statistic::query()->visible()->where('show_on_about', true)->get();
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
     * @return Collection<int, TeamMember>
     */
    #[Computed]
    public function leaders(): Collection
    {
        return TeamMember::query()->visible()->where('is_leader', true)->get();
    }

    /**
     * @return Collection<int, Faq>
     */
    #[Computed]
    public function faqs(): Collection
    {
        return Faq::query()->visible()->get();
    }

    public function render(): View
    {
        return $this->view()
            ->title(($this->content['title'] ?? __('About EGS Group')).' — EGS Group')
            ->layoutData(['description' => $this->content['intro'] ?? null]);
    }
};
?>

@php
    $content = $this->content;
    $publicUrl = fn (?string $path): ?string => filled($path) ? Storage::disk('public')->url($path) : null;
    $videoEmbed = VideoEmbed::youtube($content['video_url'] ?? null);
    $milestones = $content['milestones'] ?? [];
@endphp

<div>
    <x-site.page-header
        :title="$content['title'] ?? __('About EGS Group')"
        :intro="$content['intro'] ?? null"
        :breadcrumbs="[__('About us') => localized_route('about')]"
    />

    {{-- Who we are --}}
    <section class="container-page flex flex-col gap-10 pt-16 pb-16 md:gap-12 md:pt-24 md:pb-20 lg:flex-row lg:items-stretch lg:gap-16 lg:pt-48 lg:pb-32">
        <div class="flex flex-col gap-6 md:gap-8 lg:w-[600px] lg:shrink-0">
            <x-site.section-label>{{ __('Who we are') }}</x-site.section-label>
            <h2 class="text-[32px] leading-[1.15] font-medium tracking-[-0.04em] text-ink md:text-[40px] lg:text-5xl">{{ Headline::html($content['story_heading'] ?? '') }}</h2>
            @if (filled($content['story_text'] ?? null))
                <p class="text-base leading-[1.5] tracking-[-0.02em] text-muted md:text-xl md:leading-8">{{ $content['story_text'] }}</p>
            @endif

            @if (filled($content['story_points'] ?? null))
                <ul class="border-y border-line">
                    @foreach ($content['story_points'] as $point)
                        <li wire:key="story-point-{{ $loop->index }}" class="flex items-center gap-4 py-4 text-base leading-[1.3] tracking-[-0.02em] text-ink not-last:border-b not-last:border-line md:text-xl md:leading-[1.15]">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-brand-soft text-brand">
                                <x-icons.check class="size-[18px]" />
                            </span>
                            {{ $point['text'] ?? '' }}
                        </li>
                    @endforeach
                </ul>
            @endif

            <div class="flex flex-wrap gap-3 md:gap-4">
                <x-site.button :href="localized_route('quote')" icon="arrow-right-small">{{ __('Request a quote') }}</x-site.button>
                <x-site.button :href="localized_route('solutions.index')" variant="secondary">{{ __('Our solutions') }}</x-site.button>
            </div>
        </div>

        @if ($poster = $publicUrl($content['video_poster'] ?? null))
            {{-- The YouTube player is only loaded when the visitor presses play. --}}
            <x-site.reveal class="w-full lg:flex-1">
            <div x-data="{ playing: false }" class="reveal-open relative isolate aspect-[712/663] w-full overflow-hidden bg-night text-white lg:aspect-auto lg:h-full">
                <template x-if="playing">
                    <iframe
                        src="{{ $videoEmbed }}"
                        title="{{ $content['video_title'] ?? '' }}"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                        allowfullscreen
                        class="absolute inset-0 z-10 size-full"
                    ></iframe>
                </template>

                <img src="{{ $poster }}" alt="" loading="lazy" class="reveal-zoom absolute inset-0 -z-20 size-full object-cover">
                <div class="absolute inset-0 -z-10 bg-linear-to-t from-black/60 via-black/0 via-40% to-black/10"></div>

                @if (filled($content['video_duration'] ?? null))
                    <span class="absolute top-4 right-4 rounded-md bg-black/45 px-2 py-1.5 font-mono text-xs leading-none backdrop-blur md:top-6 md:right-6">{{ $content['video_duration'] }}</span>
                @endif

                @if ($videoEmbed)
                    <button
                        type="button"
                        x-on:click="playing = true"
                        class="absolute top-1/2 left-1/2 flex size-16 -translate-1/2 cursor-pointer items-center justify-center rounded-full bg-white text-brand shadow-lg transition hover:scale-105 md:size-[104px]"
                        aria-label="{{ __('Play video') }}"
                    >
                        <x-icons.play class="ml-1 size-6 md:size-7" />
                    </button>
                @elseif (filled($content['video_url'] ?? null))
                    <a
                        href="{{ $content['video_url'] }}"
                        target="_blank"
                        rel="noopener"
                        class="absolute top-1/2 left-1/2 flex size-16 -translate-1/2 items-center justify-center rounded-full bg-white text-brand shadow-lg transition hover:scale-105 md:size-[104px]"
                        aria-label="{{ __('Play video') }}"
                    >
                        <x-icons.play class="ml-1 size-6 md:size-7" />
                    </a>
                @endif

                <div class="reveal-rise absolute inset-x-4 bottom-4 flex flex-col gap-2 md:inset-x-6 md:bottom-6 lg:inset-x-8 lg:bottom-8">
                    @if (filled($content['video_caption'] ?? null))
                        <p class="font-mono text-xs leading-none text-white/70 uppercase">{{ $content['video_caption'] }}</p>
                    @endif
                    @if (filled($content['video_title'] ?? null))
                        <p class="text-2xl leading-[1.2] font-medium tracking-[-0.03em] md:text-[32px]">{{ $content['video_title'] }}</p>
                    @endif
                </div>
            </div>
            </x-site.reveal>
        @endif
    </section>

    <x-site.brands-strip :brands="$this->brands" class="md:py-16" />

    {{-- EGS in numbers --}}
    @if ($this->statistics->isNotEmpty())
        <section class="container-page flex flex-col gap-12 pt-8 pb-16 md:gap-16 md:pb-20 lg:gap-20 lg:pt-0 lg:pb-32">
            <x-site.section-heading
                :label="__('EGS Group in numbers')"
                :title="$content['numbers_heading'] ?? ''"
                :description="$content['numbers_text'] ?? null"
            />

            <div class="grid gap-x-6 gap-y-12 md:grid-cols-2 lg:flex lg:gap-10">
                @foreach ($this->statistics as $statistic)
                    @unless ($loop->first)
                        <div class="w-px shrink-0 bg-divider max-lg:hidden" aria-hidden="true"></div>
                    @endunless
                    <div wire:key="statistic-{{ $statistic->id }}" class="flex flex-col gap-4 border-t border-divider pt-6 lg:flex-1 lg:gap-6 lg:border-0 lg:pt-0">
                        <p class="text-2xl leading-[1.3] tracking-[-0.03em] text-ink lg:text-[28px]">{{ $statistic->translate('label') }}</p>
                        <p x-data="countUp(@js($statistic->value))" x-intersect.once="start()" x-text="display" class="text-7xl leading-none font-medium tracking-[-0.04em] text-heading md:text-8xl lg:text-[112px]">{{ $statistic->value }}</p>
                        @if (filled($caption = $statistic->translate('caption')))
                            <p class="text-base leading-[1.4] tracking-[-0.02em] text-muted">{{ $caption }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Milestones --}}
    @if (filled($milestones))
        <section class="container-page flex flex-col gap-12 py-16 md:gap-16 md:py-20 lg:gap-20 lg:pt-24 lg:pb-32">
            <x-site.section-heading
                :label="__('Our journey')"
                :title="$content['milestones_heading'] ?? ''"
                :description="$content['milestones_text'] ?? null"
            />

            {{-- The last milestone is the present day and stands out in the brand colour. --}}
            <ol class="grid gap-10 md:grid-cols-2 md:gap-y-12 lg:grid-cols-5 lg:gap-0 lg:[--reveal-step:150ms]">
                @foreach ($milestones as $milestone)
                    <li wire:key="milestone-{{ $loop->index }}" x-data x-reveal style="--reveal-index: {{ $loop->index }}" class="reveal-rise flex flex-col gap-6">
                        <div class="flex items-center" aria-hidden="true">
                            <span @class([
                                'size-3.5 shrink-0 rounded-full border-2 border-brand',
                                'bg-brand' => $loop->last,
                                'bg-white' => ! $loop->last,
                            ])></span>
                            <span class="h-px flex-1 bg-line"></span>
                        </div>
                        <div class="flex flex-col gap-3 lg:pr-8">
                            <p @class([
                                'text-5xl leading-none font-medium tracking-[-0.04em] lg:text-[60px]',
                                'text-brand' => $loop->last,
                                'text-ink' => ! $loop->last,
                            ])>{{ $milestone['year'] ?? '' }}</p>
                            <p class="mt-1 text-xl leading-[1.3] tracking-[-0.02em] text-ink">{{ $milestone['title'] ?? '' }}</p>
                            @if (filled($milestone['text'] ?? null))
                                <p class="text-base leading-[1.4] tracking-[-0.02em] text-muted">{{ $milestone['text'] }}</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    {{-- Mission --}}
    @if (filled($content['mission_quote'] ?? null))
        <section class="bg-night py-16 text-white md:py-20 lg:pt-32 lg:pb-24">
            <div class="container-page flex flex-col gap-12 md:gap-16 lg:gap-28">
                <div class="flex flex-col gap-8 lg:flex-row lg:gap-0">
                    <div class="flex flex-col justify-between gap-8 lg:w-[403px] lg:shrink-0">
                        <x-site.section-label dark class="text-white/60!">{{ __('Our mission') }}</x-site.section-label>
                        @if (filled($content['mission_author'] ?? null))
                            <div class="flex flex-col gap-1.5 max-lg:order-last">
                                <p class="text-lg leading-[1.3] tracking-[-0.02em]">{{ $content['mission_author'] }}</p>
                                <p class="text-base leading-[1.3] text-white/60">{{ $content['mission_author_note'] ?? '' }}</p>
                            </div>
                        @endif
                    </div>
                    {{-- Like the "About us" heading of the home page, the grey words fill with white while the quote scrolls into view. --}}
                    <x-site.fill-words
                        tag="blockquote"
                        :lit="'“'.$content['mission_quote'].(filled($content['mission_quote_muted'] ?? null) ? '' : '”')"
                        :muted="filled($content['mission_quote_muted'] ?? null) ? $content['mission_quote_muted'].'”' : null"
                        lit-class="text-white"
                        class="text-[28px] leading-[1.2] font-medium tracking-[-0.04em] text-white/45 md:text-[40px] lg:flex-1 lg:text-[52px] lg:leading-[1.15]"
                    />
                </div>

                @if (filled($content['values'] ?? null))
                    <ul class="grid gap-8 md:grid-cols-3 md:gap-6 md:[--reveal-step:150ms] lg:gap-10">
                        @foreach ($content['values'] as $value)
                            <li wire:key="value-{{ $loop->index }}" x-data x-reveal style="--reveal-index: {{ $loop->index }}" class="reveal-rise flex flex-col border-t border-white/15 pt-6">
                                <span class="font-mono text-xs leading-none text-white/60">{{ Str::padLeft($loop->iteration, 2, '0') }}</span>
                                <p class="mt-4 text-2xl leading-[1.2] tracking-[-0.03em] lg:text-[28px]">{{ $value['title'] ?? '' }}</p>
                                <p class="mt-4 text-base leading-[1.4] tracking-[-0.02em] text-white/60">{{ $value['text'] ?? '' }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
    @endif

    {{-- Leadership --}}
    @if ($this->leaders->isNotEmpty())
        <section class="container-page py-16 md:py-20 lg:pt-16 lg:pb-32">
            <div class="flex flex-col gap-12 border-t border-line pt-16 md:gap-16 md:pt-20 lg:gap-16 lg:pt-16">
                <x-site.section-heading
                    :label="__('Leadership')"
                    :title="$content['leadership_heading'] ?? ''"
                    :description="$content['leadership_text'] ?? null"
                />

                <ul @class([
                    'grid grid-cols-2 gap-x-4 gap-y-10 [--reveal-step:150ms] lg:gap-6 lg:[--reveal-step:250ms]',
                    'lg:grid-cols-5' => $this->leaders->count() === 5,
                    'lg:grid-cols-4' => $this->leaders->count() !== 5,
                ])>
                    @foreach ($this->leaders as $leader)
                        <li wire:key="leader-{{ $leader->id }}" x-data x-reveal style="--reveal-index: {{ $loop->index % 4 }}" class="flex flex-col gap-4 md:gap-5">
                            <div class="reveal-open aspect-[326/420] overflow-hidden bg-mist">
                                @if ($photo = $leader->fileUrl('photo'))
                                    <img src="{{ $photo }}" alt="{{ $leader->name }}" loading="lazy" class="reveal-zoom size-full object-cover">
                                @else
                                    <div class="flex size-full items-center justify-center text-faint"><x-icons.user-outline class="size-10" /></div>
                                @endif
                            </div>
                            <div class="reveal-rise flex items-start justify-between gap-3">
                                <div class="flex min-w-0 flex-col gap-1.5">
                                    <p class="text-lg leading-[1.2] tracking-[-0.03em] text-ink md:text-2xl">{{ $leader->name }}</p>
                                    <p class="text-sm leading-[1.3] tracking-[-0.02em] text-muted md:text-base">{{ $leader->translate('position') }}</p>
                                </div>
                                @if (filled($leader->linkedin_url))
                                    <a href="{{ $leader->linkedin_url }}" target="_blank" rel="noopener" class="flex size-11 shrink-0 items-center justify-center rounded-full bg-mist text-ink transition hover:bg-brand hover:text-white" aria-label="{{ __(':name on LinkedIn (opens in a new tab)', ['name' => $leader->name]) }}">
                                        <x-icons.linkedin class="size-[18px]" />
                                    </a>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>

                <div>
                    <x-site.button :href="localized_route('team')" variant="secondary" icon="arrow-right-small">{{ __('Meet the whole team') }}</x-site.button>
                </div>
            </div>
        </section>
    @endif

    {{-- FAQ: one answer is open at a time, the first one to begin with. --}}
    @if ($this->faqs->isNotEmpty())
        <section class="bg-mist py-16 md:py-20 lg:py-32">
            <div class="container-page flex flex-col gap-10 md:gap-12 lg:flex-row lg:items-start lg:justify-between lg:gap-10">
                <div class="flex flex-col items-start gap-6 lg:sticky lg:top-32 lg:w-[455px]">
                    <x-site.section-label>{{ __('FAQ') }}</x-site.section-label>
                    <h2 class="text-4xl leading-[1.12] font-medium tracking-[-0.04em] text-ink md:text-6xl lg:text-[64px] lg:leading-[1.2]">{{ Headline::html($content['faq_heading'] ?? '') }}</h2>
                    @if (filled($content['faq_text'] ?? null))
                        <p class="text-base leading-[1.4] tracking-[-0.02em] text-muted md:text-lg md:leading-[1.3]">{{ $content['faq_text'] }}</p>
                    @endif
                    <x-site.button :href="localized_route('contacts')" class="mt-2">{{ __('Contact us') }}</x-site.button>
                </div>

                <div x-data="{ open: 0 }" class="flex flex-col gap-3 lg:w-[881px] lg:max-w-[64%]">
                    @foreach ($this->faqs as $faq)
                        <div wire:key="faq-{{ $faq->id }}" class="rounded-2xl bg-white px-5 py-5 md:px-8 md:py-7">
                            <h3>
                                <button
                                    type="button"
                                    class="flex w-full cursor-pointer items-center justify-between gap-6 text-left text-lg leading-[1.2] tracking-[-0.02em] text-ink md:text-2xl"
                                    x-on:click="open = open === {{ $loop->index }} ? null : {{ $loop->index }}"
                                    x-bind:aria-expanded="(open === {{ $loop->index }}).toString()"
                                    aria-controls="faq-answer-{{ $faq->id }}"
                                >
                                    <span>{{ $faq->translate('question') }}</span>
                                    <span
                                        class="flex size-10 shrink-0 items-center justify-center rounded-full transition-colors"
                                        x-bind:class="open === {{ $loop->index }} ? 'bg-brand text-white' : 'bg-mist text-ink'"
                                    >
                                        <x-icons.minus x-show="open === {{ $loop->index }}" class="size-5" />
                                        <x-icons.plus x-show="open !== {{ $loop->index }}" x-cloak class="size-4" />
                                    </span>
                                </button>
                            </h3>
                            <div id="faq-answer-{{ $faq->id }}" x-show="open === {{ $loop->index }}" x-collapse @if (! $loop->first) x-cloak @endif>
                                <p class="max-w-[720px] pt-4 text-base leading-[1.55] tracking-[-0.02em] text-muted md:text-lg">{{ $faq->translate('answer') }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</div>
