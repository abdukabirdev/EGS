<?php

use App\Enums\FeatureIcon;
use App\Models\Setting;
use App\Models\Vacancy;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    /**
     * Texts of the page, already resolved to the current language.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function content(): array
    {
        return Setting::localizedGroup('vacancies_page');
    }

    /**
     * @return Collection<int, Vacancy>
     */
    #[Computed]
    public function vacancies(): Collection
    {
        return Vacancy::query()->visible()->with('department')->get();
    }

    public function render(): View
    {
        return $this->view()
            ->title(($this->content['title'] ?? __('Vacancies')).' — EGS Group')
            ->layoutData(['description' => $this->content['intro'] ?? null]);
    }
};
?>

@php
    $content = $this->content;
    $departments = $this->vacancies->pluck('department')
        ->filter(fn (?\App\Models\Department $department): bool => (bool) $department?->is_active)
        ->unique('id')
        ->sortBy([['sort_order', 'asc'], ['id', 'asc']]);
@endphp

<div>
    <x-site.page-header
        :title="$content['title'] ?? __('Vacancies')"
        :intro="$content['intro'] ?? null"
        :breadcrumbs="[__('Vacancies') => localized_route('vacancies')]"
    />

    {{-- Open positions, filtered by department on the page --}}
    <section x-data="{ active: 'all' }" class="container-page flex flex-col gap-8 py-16 md:gap-10 md:py-20 lg:pt-24 lg:pb-32">
        @if ($this->vacancies->isNotEmpty())
            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 md:mx-0 md:flex-wrap md:px-0" role="group" aria-label="{{ __('Departments') }}">
                    <x-site.chip filter="all" :count="$this->vacancies->count()">{{ __('All') }}</x-site.chip>
                    @foreach ($departments as $department)
                        <x-site.chip wire:key="vacancy-tab-{{ $department->id }}" :filter="$department->slug" :count="$this->vacancies->where('department_id', $department->id)->count()">{{ $department->translate('name') }}</x-site.chip>
                    @endforeach
                </div>
                <p class="shrink-0 font-mono text-xs leading-none text-muted uppercase">{{ trans_choice(':count open position|:count open positions', $this->vacancies->count()) }}</p>
            </div>

            <ul class="border-t border-line">
                @foreach ($this->vacancies as $vacancy)
                    <li
                        wire:key="vacancy-{{ $vacancy->id }}"
                        x-show="active === 'all' || active === @js($vacancy->department?->slug)"
                        x-data
                        x-reveal
                        class="reveal-rise flex flex-col gap-5 border-b border-line py-8 lg:flex-row lg:items-center lg:gap-10 lg:py-10"
                    >
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-2.5 lg:w-[240px] lg:shrink-0 lg:flex-col lg:items-start">
                            @if ($vacancy->department)
                                <x-site.tag class="h-[26px]">{{ $vacancy->department->translate('name') }}</x-site.tag>
                            @endif
                            @if (filled($location = $vacancy->translate('location')))
                                <span class="flex items-center gap-1.5 text-sm leading-[1.3] text-muted"><x-icons.feature.map-pin class="size-4 shrink-0" />{{ $location }}</span>
                            @endif
                            @if (filled($type = $vacancy->translate('employment_type')))
                                <span class="flex items-center gap-1.5 text-sm leading-[1.3] text-muted"><x-icons.feature.clock class="size-4 shrink-0" />{{ $type }}</span>
                            @endif
                        </div>

                        <div class="flex flex-1 flex-col gap-3">
                            <h2 class="text-[28px] leading-[1.2] font-medium tracking-[-0.04em] text-ink md:text-[40px]">{{ $vacancy->translate('title') }}</h2>
                            @if (filled($description = $vacancy->translate('description')))
                                <p class="text-base leading-[1.4] tracking-[-0.02em] text-muted md:text-lg">{{ $description }}</p>
                            @endif
                        </div>

                        @if (filled($vacancy->apply_url))
                            <x-site.button :href="$vacancy->apply_url" target="_blank" rel="noopener" variant="soft" icon="arrow-up-right" class="self-start lg:self-center">{{ __('Apply on hh.uz') }}</x-site.button>
                        @endif
                    </li>
                @endforeach
            </ul>
        @else
            <div class="flex flex-col items-center gap-6 rounded-2xl bg-mist px-6 py-16 text-center md:py-24">
                <span class="flex size-20 items-center justify-center rounded-full bg-white text-brand">
                    <x-icons.feature.briefcase class="size-8" />
                </span>
                <div class="flex max-w-[480px] flex-col gap-3">
                    <h2 class="text-[28px] leading-[1.2] font-medium tracking-[-0.04em] text-ink md:text-[40px]">{{ $content['empty_heading'] ?? __('No open positions right now') }}</h2>
                    @if (filled($content['empty_text'] ?? null))
                        <p class="text-base leading-[1.4] tracking-[-0.02em] text-muted md:text-lg">{{ $content['empty_text'] }}</p>
                    @endif
                </div>
                @if (filled($content['cv_url'] ?? null))
                    <x-site.button :href="$content['cv_url']" target="_blank" rel="noopener" icon="arrow-up-right" class="mt-4">{{ __('Send your CV') }}</x-site.button>
                @endif
            </div>
        @endif

        <x-site.button :href="Setting::vacanciesUrl()" target="_blank" rel="noopener" variant="outline" icon="arrow-up-right" class="self-start">{{ __('All vacancies') }}</x-site.button>
    </section>

    {{-- Why work at EGS --}}
    @if (filled($content['perks'] ?? null))
        <section class="bg-mist py-16 md:py-20 lg:py-32">
            <div class="container-page flex flex-col gap-10 md:gap-12 lg:gap-16">
                <x-site.section-heading :label="__('Why work at EGS')" :title="$content['perks_heading'] ?? ''" :description="$content['perks_text'] ?? null" />

                <ul class="grid gap-4 md:grid-cols-2 md:[--reveal-step:150ms] lg:grid-cols-4 lg:gap-6">
                    @foreach ($content['perks'] as $perk)
                        <li wire:key="perk-{{ $loop->index }}" x-data x-reveal style="--reveal-index: {{ $loop->index }}" class="reveal-rise flex flex-col gap-10 rounded-2xl bg-white p-6 md:p-8 lg:min-h-[255px]">
                            <span class="flex size-14 items-center justify-center rounded-full bg-brand-soft text-brand">
                                @if ($icon = FeatureIcon::tryFrom((string) ($perk['icon'] ?? '')))
                                    <x-dynamic-component :component="$icon->component()" class="size-6" />
                                @endif
                            </span>
                            <div class="flex flex-col gap-3">
                                <p class="text-xl leading-[1.3] tracking-[-0.03em] text-ink lg:text-2xl">{{ $perk['title'] ?? '' }}</p>
                                <p class="text-base leading-[1.4] tracking-[-0.02em] text-muted">{{ $perk['text'] ?? '' }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif
</div>
