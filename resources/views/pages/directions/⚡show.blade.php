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
    public Direction $direction;

    public function mount(Direction $direction): void
    {
        abort_unless($direction->is_active, 404);
        Seo::redirectToOwnSlug('direction', $direction->slug, localized_route('directions.show', $direction));

        $this->direction = $direction;
    }

    /**
     * The other directions, for the links at the bottom of the page.
     *
     * @return Collection<int, Direction>
     */
    #[Computed]
    public function otherDirections(): Collection
    {
        return Direction::query()->visible()->whereKeyNot($this->direction->getKey())->get();
    }

    /**
     * The services of the catalog, linked from the page.
     *
     * @return Collection<int, Solution>
     */
    #[Computed]
    public function solutions(): Collection
    {
        return Solution::query()->visible()->get();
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
     * The questions and answers about the direction in the current language.
     *
     * @return list<array{question: string, answer: string}>
     */
    public function faqItems(): array
    {
        return collect($this->direction->faqs ?? [])
            ->map(fn (array $faq): array => ['question' => Translation::pick($faq['question'] ?? null), 'answer' => Translation::pick($faq['answer'] ?? null)])
            ->filter(fn (array $faq): bool => filled($faq['question']) && filled($faq['answer']))
            ->values()
            ->all();
    }

    public function render(): View
    {
        $direction = $this->direction;
        $url = localized_route('directions.show', $direction);
        $content = ['title' => $direction->translate('title'), 'seo_title' => $direction->translate('seo_title'), 'seo_description' => $direction->translate('seo_description')];

        return $this->view()
            ->title(Seo::title($content, $content['title']))
            ->layoutData([
                'canonical' => $url,
                'noindex' => ! $direction->isTranslatedTo(app()->getLocale()),
                'alternateLocales' => $direction->translatedLocales(),
                'description' => Seo::description($content) ?? ($direction->translate('intro') ?: $direction->translate('summary')),
                'image' => $direction->fileUrl('image'),
                'structuredData' => [
                    StructuredData::breadcrumbs([
                        localized_route('directions.index') => Seo::name(Setting::localizedGroup('directions_page'), __('Shipping directions')),
                        $url => $content['title'],
                    ]),
                    StructuredData::direction($direction, $url),
                    ...($this->faqItems() !== [] ? [StructuredData::faqPage($this->faqItems())] : []),
                ],
            ]);
    }
};
?>

@php
    $direction = $this->direction;
    $title = $direction->translate('title');
    $country = $direction->translate('country');
    $facts = $direction->translateList('facts');
    $options = $direction->translateList('options');
@endphp

<div>
    <x-site.page-header
        :title="$title"
        :intro="$direction->translate('intro')"
        :breadcrumbs="[__('Shipping directions') => localized_route('directions.index'), $country => localized_route('directions.show', $direction)]"
    />

    {{-- Overview --}}
    <section class="container-page flex flex-col gap-10 pt-16 pb-16 md:gap-12 md:pt-20 md:pb-20 lg:flex-row lg:items-stretch lg:gap-10 lg:pt-24 lg:pb-32">
        <div class="flex flex-col gap-6 md:gap-8 lg:w-[655px] lg:max-w-[48%] lg:shrink-0">
            <x-site.section-label>{{ $country }}</x-site.section-label>
            @if (filled($heading = $direction->translate('overview_heading')))
                <h2 class="text-[28px] leading-[1.2] font-medium tracking-[-0.04em] text-ink md:text-4xl lg:text-[40px]">{{ $heading }}</h2>
            @endif

            @if (filled($body = $this->paragraphs($direction->translate('overview_body'))))
                <div class="flex flex-col gap-4 text-base leading-[1.6] tracking-[-0.02em] text-ink md:text-lg md:leading-[30px]">
                    @foreach ($body as $paragraph)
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
                <x-site.button :href="localized_route('quote', ['from' => $country])" icon="arrow-right-small">{{ __('Calculate cost') }}</x-site.button>
                <x-site.button :href="localized_route('contacts')" variant="secondary">{{ __('Contact us') }}</x-site.button>
            </div>
        </div>

        @if ($image = $direction->fileUrl('image'))
            {{-- On desktop the photo takes the height of the text column instead of its own. --}}
            <x-site.reveal class="w-full lg:min-w-0 lg:flex-1">
                <div class="reveal-open relative aspect-[681/748] w-full overflow-hidden bg-mist lg:aspect-auto lg:h-full">
                    <x-site.img :src="$image" sizes="(min-width: 1024px) 50vw, 100vw" alt="{{ $title }}" class="reveal-zoom absolute inset-0 size-full object-cover" />
                </div>
            </x-site.reveal>
        @endif
    </section>

    {{-- Ways to ship --}}
    @if (filled($options))
        <section class="bg-mist py-16 md:py-20 lg:py-32">
            <div class="container-page flex flex-col gap-10 md:gap-12 lg:gap-16">
                <x-site.section-heading
                    :label="__('Ways to ship')"
                    :title="$direction->translate('options_heading')"
                    :description="$direction->translate('options_intro')"
                />

                <ul class="grid gap-4 md:grid-cols-2 md:[--reveal-step:150ms] lg:grid-cols-3 lg:gap-6">
                    @foreach ($options as $option)
                        <li wire:key="option-{{ $loop->index }}" x-data x-reveal style="--reveal-index: {{ $loop->index % 3 }}" class="reveal-rise flex flex-col gap-12 rounded-2xl bg-white p-6 md:p-8 lg:min-h-[266px] lg:justify-between">
                            <span class="flex size-14 items-center justify-center rounded-full bg-brand-soft text-brand">
                                @if ($icon = FeatureIcon::tryFrom((string) ($option['icon'] ?? '')))
                                    <x-dynamic-component :component="$icon->component()" class="size-6" />
                                @endif
                            </span>
                            <div class="flex flex-col gap-3">
                                <p class="text-2xl leading-[1.2] tracking-[-0.03em] text-ink lg:text-[28px]">{{ $option['title'] ?? '' }}</p>
                                <p class="text-base leading-[1.4] tracking-[-0.02em] text-muted">{{ $option['text'] ?? '' }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- Questions about the direction --}}
    <x-site.faq-section :heading="__('Questions and answers')" :items="$this->faqItems()" id="direction-faq" background="bg-white" card-background="bg-mist" />

    {{-- Services used on the route --}}
    @if ($this->solutions->isNotEmpty())
        <section class="container-page flex flex-col gap-6 pt-16 md:pt-20 lg:pt-32">
            <x-site.section-label>{{ __('Our services') }}</x-site.section-label>
            <ul class="flex flex-wrap gap-3">
                @foreach ($this->solutions as $solution)
                    <li wire:key="solution-{{ $solution->id }}">
                        <a href="{{ localized_route('solutions.show', $solution) }}" class="inline-flex h-11 items-center rounded-full border border-line px-5 text-base leading-none tracking-[-0.02em] text-ink transition-colors hover:border-heading hover:bg-heading hover:text-white">{{ $solution->translate('title') }}</a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Guides --}}
    <x-site.guide-list :guides="$this->guides" class="pt-16 md:pt-20 lg:pt-32" />

    {{-- Other directions --}}
    <x-site.direction-list :directions="$this->otherDirections" :heading="__('Other directions')" class="pt-16 md:pt-20 lg:pt-32" />

    <x-site.quote-cta />
</div>
