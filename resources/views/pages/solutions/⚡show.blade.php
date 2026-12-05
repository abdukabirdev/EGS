<?php

use App\Enums\FeatureIcon;
use App\Models\Direction;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Solution;
use App\Support\Seo;
use App\Support\StructuredData;
use App\Support\Translation;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public Solution $solution;

    public function mount(Solution $solution): void
    {
        abort_unless($solution->is_active, 404);
        Seo::redirectToOwnSlug('solution', $solution->slug, localized_route('solutions.show', $solution));

        $this->solution = $solution;
    }

    /**
     * Texts shared by all service pages, already resolved to the current language.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function content(): array
    {
        return Setting::localizedGroup('solution_page');
    }

    /**
     * The other services of the catalog.
     *
     * @return Collection<int, Solution>
     */
    #[Computed]
    public function otherSolutions(): Collection
    {
        return Solution::query()->visible()->whereKeyNot($this->solution->getKey())->limit(4)->get();
    }

    /**
     * The shipping directions, linked from the page.
     *
     * @return Collection<int, Direction>
     */
    #[Computed]
    public function directions(): Collection
    {
        return Direction::query()->visible()->get();
    }

    /**
     * The latest guides, linked from the page.
     *
     * @return Collection<int, Post>
     */
    #[Computed]
    public function guides(): Collection
    {
        return Post::query()->published()->guides()->with('category')->limit(3)->get();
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
     * The overview text split in two: the opening paragraphs, shown next to the photo, and the sections that start
     * with a subheading (a paragraph beginning with "## "), shown below as an article across the page.
     *
     * @return array{0: list<string>, 1: list<string>}
     */
    public function overviewParts(?string $text): array
    {
        $paragraphs = $this->paragraphs($text);
        $firstHeading = collect($paragraphs)->search(fn (string $paragraph): bool => str_starts_with($paragraph, '## '));

        if ($firstHeading === false) {
            return [$paragraphs, []];
        }

        return [array_slice($paragraphs, 0, $firstHeading), array_slice($paragraphs, $firstHeading)];
    }

    /**
     * The questions and answers about the service in the current language.
     *
     * @return list<array{question: string, answer: string}>
     */
    public function faqItems(): array
    {
        return collect($this->solution->faqs ?? [])
            ->map(fn (array $faq): array => ['question' => Translation::pick($faq['question'] ?? null), 'answer' => Translation::pick($faq['answer'] ?? null)])
            ->filter(fn (array $faq): bool => filled($faq['question']) && filled($faq['answer']))
            ->values()
            ->all();
    }

    public function render(): View
    {
        $solution = $this->solution;
        $url = localized_route('solutions.show', $solution);
        $content = ['title' => $solution->translate('title'), 'seo_title' => $solution->translate('seo_title'), 'seo_description' => $solution->translate('seo_description')];

        return $this->view()
            ->title(Seo::title($content, $content['title']))
            ->layoutData([
                'canonical' => $url,
                'noindex' => ! $solution->isTranslatedTo(app()->getLocale()),
                'alternateLocales' => $solution->translatedLocales(),
                'description' => Seo::description($content) ?? ($solution->translate('intro') ?: $solution->translate('summary')),
                'image' => $solution->fileUrl('image'),
                'structuredData' => [
                    StructuredData::breadcrumbs([
                        localized_route('solutions.index') => Seo::name(Setting::localizedGroup('solutions_page'), __('Solutions')),
                        $url => $content['title'],
                    ]),
                    StructuredData::service($solution, $url),
                    ...($this->faqItems() !== [] ? [StructuredData::faqPage($this->faqItems())] : []),
                ],
            ]);
    }
};
?>

@php
    $solution = $this->solution;
    $content = $this->content;
    $title = $solution->translate('title');
    $facts = $solution->translateList('facts');
    [$lead, $details] = $this->overviewParts($solution->translate('overview_body'));
    $advantages = $solution->translateList('advantages');
@endphp

<div>
    <x-site.page-header
        :title="$title"
        :intro="$solution->translate('intro')"
        :breadcrumbs="[__('Solutions') => localized_route('solutions.index'), $title => localized_route('solutions.show', $solution)]"
    />

    {{-- Service overview --}}
    <section @class([
        'container-page flex flex-col gap-10 pt-16 pb-16 md:gap-12 md:pt-20 md:pb-20 lg:flex-row lg:items-stretch lg:gap-10 lg:pt-24',
        'lg:pb-32' => blank($details),
    ])>
        <div class="flex flex-col gap-6 md:gap-8 lg:w-[655px] lg:max-w-[48%] lg:shrink-0">
            <x-site.section-label>{{ __('Service overview') }}</x-site.section-label>
            @if (filled($heading = $solution->translate('overview_heading')))
                <h2 class="text-[28px] leading-[1.2] font-medium tracking-[-0.04em] text-ink md:text-4xl lg:text-[40px]">{{ $heading }}</h2>
            @endif

            @if (filled($lead))
                <div class="flex flex-col gap-4 text-base leading-[1.6] tracking-[-0.02em] text-ink md:text-lg md:leading-[30px]">
                    @foreach ($lead as $paragraph)
                        <p>{{ $paragraph }}</p>
                    @endforeach
                </div>
            @endif

            @if (filled($facts))
                <dl class="grid grid-cols-2 gap-x-6">
                    @foreach ($facts as $fact)
                        <div wire:key="fact-{{ $loop->index }}" class="flex flex-col gap-2 border-t border-line py-5">
                            <dt class="font-mono text-xs leading-none text-muted uppercase">{{ $fact['label'] ?? '' }}</dt>
                            <dd class="text-lg leading-[1.2] tracking-[-0.03em] text-ink md:text-2xl">{{ $fact['value'] ?? '' }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif

            <div class="flex flex-wrap gap-3 md:gap-4">
                <x-site.button :href="localized_route('quote', ['service' => $solution->slug])" icon="arrow-right-small">{{ __('Use this service') }}</x-site.button>
                <x-site.button href="#quick-quote" variant="secondary">{{ __('Calculate cost') }}</x-site.button>
            </div>
        </div>

        @if ($image = $solution->fileUrl('image'))
            {{-- On desktop the photo takes the height of the text column instead of its own. --}}
            <x-site.reveal class="w-full lg:min-w-0 lg:flex-1">
                <div class="reveal-open relative aspect-[681/748] w-full overflow-hidden bg-mist lg:aspect-auto lg:h-full">
                    <x-site.img :src="$image" sizes="(min-width: 1024px) 50vw, 100vw" alt="{{ $title }}" class="reveal-zoom absolute inset-0 size-full object-cover" />
                </div>
            </x-site.reveal>
        @endif
    </section>

    {{-- The rest of the overview: sections with subheadings --}}
    @if (filled($details))
        <section class="container-page pb-16 md:pb-20 lg:pb-32">
            <div class="border-t border-line pt-10 md:pt-12 lg:pt-16">
                <div class="flex flex-col gap-4 text-base leading-[1.6] tracking-[-0.02em] text-ink md:text-lg md:leading-[30px] lg:max-w-[820px]">
                    @foreach ($details as $paragraph)
                        @if (str_starts_with($paragraph, '## '))
                            <h3 @class(['text-2xl leading-[1.2] font-medium tracking-[-0.03em] md:text-[28px]', 'pt-6 md:pt-8' => ! $loop->first])>{{ Str::after($paragraph, '## ') }}</h3>
                        @else
                            <p>{{ $paragraph }}</p>
                        @endif
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Advantages --}}
    @if (filled($advantages))
        <section class="bg-mist py-16 md:py-20 lg:py-32">
            <div class="container-page flex flex-col gap-10 md:gap-12 lg:gap-16">
                <x-site.section-heading
                    :label="__('Advantages')"
                    :title="$solution->translate('advantages_heading')"
                    :description="$solution->translate('advantages_intro')"
                />

                <ul class="grid gap-4 md:grid-cols-2 md:[--reveal-step:150ms] lg:grid-cols-3 lg:gap-6">
                    @foreach ($advantages as $advantage)
                        <li wire:key="advantage-{{ $loop->index }}" x-data x-reveal style="--reveal-index: {{ $loop->index % 3 }}" class="reveal-rise flex flex-col gap-12 rounded-2xl bg-white p-6 md:p-8 lg:min-h-[266px] lg:justify-between">
                            <span class="flex size-14 items-center justify-center rounded-full bg-brand-soft text-brand">
                                @if ($icon = FeatureIcon::tryFrom((string) ($advantage['icon'] ?? '')))
                                    <x-dynamic-component :component="$icon->component()" class="size-6" />
                                @endif
                            </span>
                            <div class="flex flex-col gap-3">
                                <p class="text-2xl leading-[1.2] tracking-[-0.03em] text-ink lg:text-[28px]">{{ $advantage['title'] ?? '' }}</p>
                                <p class="text-base leading-[1.4] tracking-[-0.02em] text-muted">{{ $advantage['text'] ?? '' }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- Questions about the service --}}
    <x-site.faq-section :heading="__('Questions and answers')" :items="$this->faqItems()" id="service-faq" background="bg-white" card-background="bg-mist" />

    {{-- Shipping directions --}}
    @if ($this->directions->isNotEmpty())
        <section class="container-page flex flex-col gap-6 pt-16 md:pt-20 lg:pt-32">
            <x-site.section-label>{{ __('Shipping directions') }}</x-site.section-label>
            <ul class="flex flex-wrap gap-3">
                @foreach ($this->directions as $direction)
                    <li wire:key="direction-{{ $direction->id }}">
                        <a href="{{ localized_route('directions.show', $direction) }}" class="inline-flex min-h-11 items-center rounded-full border border-line px-5 py-2 text-base leading-[1.2] tracking-[-0.02em] text-ink transition-colors hover:border-heading hover:bg-heading hover:text-white">{{ $direction->translate('title') }}</a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Guides --}}
    <x-site.guide-list :guides="$this->guides" class="pt-16 md:pt-20 lg:pt-32" />

    {{-- Other solutions --}}
    @if ($this->otherSolutions->isNotEmpty())
        <section class="container-page flex flex-col gap-10 pt-16 md:gap-12 md:pt-20 lg:gap-14 lg:pt-32">
            <x-site.section-heading :label="__('Other solutions')" :title="$content['other_heading'] ?? __('Explore more ways to ship.')" />

            <ul class="grid grid-cols-2 gap-x-4 gap-y-8 [--reveal-step:150ms] lg:grid-cols-4 lg:gap-6 lg:[--reveal-step:250ms]">
                @foreach ($this->otherSolutions as $other)
                    <li wire:key="other-solution-{{ $other->id }}" x-data x-reveal style="--reveal-index: {{ $loop->index }}" class="group relative flex min-w-0 flex-col gap-5">
                        <div class="reveal-open aspect-[326/260] overflow-hidden bg-mist">
                            @if ($image = $other->fileUrl('image'))
                                <div class="size-full transition duration-500 group-hover:scale-105">
                                    <x-site.img :src="$image" alt="" loading="lazy" class="reveal-zoom size-full object-cover" />
                                </div>
                            @endif
                        </div>
                        <div class="reveal-rise flex items-center justify-between gap-3">
                            <div class="flex min-w-0 flex-col gap-1.5">
                                <h3 class="text-lg leading-[1.2] tracking-[-0.03em] break-words hyphens-auto text-ink md:text-2xl">
                                    <a href="{{ localized_route('solutions.show', $other) }}" class="after:absolute after:inset-0">{{ $other->translate('title') }}</a>
                                </h3>
                                <span class="text-base leading-[1.4] text-brand">{{ __('Learn more') }}</span>
                            </div>
                            <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-mist text-ink transition-colors group-hover:bg-brand group-hover:text-white max-sm:hidden" aria-hidden="true">
                                <x-icons.arrow-up-right class="size-[18px]" />
                            </span>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Quick quote --}}
    <section id="quick-quote" class="container-page scroll-mt-24 py-16 md:py-20 lg:py-32">
        <div class="flex flex-col gap-10 rounded-2xl bg-night p-6 text-white md:p-10 lg:gap-12 lg:p-16 xl:flex-row xl:justify-between">
            <div class="flex flex-col gap-6 lg:max-w-[584px] xl:pt-2">
                <x-site.section-label dark class="text-white/60!">{{ __('Request a quote') }}</x-site.section-label>
                <h2 class="text-[32px] leading-[1.2] font-medium tracking-[-0.04em] md:text-5xl lg:text-[52px]">{{ $solution->translate('quote_heading') ?: __('Get a quote within 2 working hours.') }}</h2>
                @if (filled($content['quote_text'] ?? null))
                    <p class="text-base leading-[1.4] tracking-[-0.02em] text-white/60 md:text-lg">{{ $content['quote_text'] }}</p>
                @endif
                @if (filled($content['quote_points'] ?? null))
                    <ul class="mt-2 flex flex-col gap-3.5">
                        @foreach ($content['quote_points'] as $point)
                            <li wire:key="quote-point-{{ $loop->index }}" class="flex items-center gap-3 text-base leading-[1.4] tracking-[-0.02em]">
                                <x-icons.check class="size-5 shrink-0 text-brand" />
                                {{ $point['text'] ?? '' }}
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="xl:w-[600px] xl:shrink-0">
                <livewire:quick-quote-form :solution="$solution" />
            </div>
        </div>
    </section>
</div>
