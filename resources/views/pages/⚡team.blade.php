<?php

use App\Models\Department;
use App\Models\Setting;
use App\Models\TeamMember;
use App\Support\Headline;
use App\Support\Seo;
use App\Support\StructuredData;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    /**
     * Texts and photos of the page, already resolved to the current language.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function content(): array
    {
        return Setting::localizedGroup('team_page');
    }

    /**
     * Departments that have someone to show, each with its people.
     *
     * @return Collection<int, Department>
     */
    #[Computed]
    public function departments(): Collection
    {
        return Department::query()
            ->visible()
            ->whereHas('teamMembers', fn (Builder $query) => $query->where('is_active', true))
            ->with(['teamMembers' => fn ($query) => $query->visible()])
            ->get();
    }

    public function render(): View
    {
        return $this->view()
            ->title(Seo::title($this->content, __('Our team')))
            ->layoutData([
                'description' => Seo::description($this->content),
                'structuredData' => [
                    StructuredData::breadcrumbs([localized_route('team') => Seo::name($this->content, __('Our team'))]),
                ],
            ]);
    }
};
?>

@php
    $content = $this->content;
    $photos = collect($content['life_photos'] ?? [])->filter()->map(fn (string $path): string => Storage::disk('public')->url($path))->values();
    $joinImage = filled($content['join_image'] ?? null) ? Storage::disk('public')->url($content['join_image']) : null;
@endphp

<div>
    <x-site.page-header
        :title="$content['title'] ?? __('Our team')"
        :intro="$content['intro'] ?? null"
        :breadcrumbs="[__('Our team') => localized_route('team')]"
    />

    {{-- Company life: two rows of three photos, the first row taller --}}
    @if ($photos->isNotEmpty())
        <section class="container-page flex flex-col gap-8 py-16 md:gap-10 md:py-20 lg:gap-14 lg:pt-24 lg:pb-32">
            <x-site.section-heading :label="__('Company life')" :title="$content['life_heading'] ?? ''" :description="$content['life_text'] ?? null" class="lg:mb-0" />

            <ul class="grid grid-cols-2 gap-3 [--reveal-step:150ms] md:gap-4 lg:grid-cols-3 lg:[--reveal-step:250ms]">
                @foreach ($photos as $photo)
                    <li wire:key="life-photo-{{ $loop->index }}" x-data x-reveal style="--reveal-index: {{ $loop->index % 3 }}">
                        <div @class([
                            'reveal-open overflow-hidden rounded-lg bg-mist',
                            'aspect-[448/440]' => $loop->index < 3,
                            'aspect-[448/360]' => $loop->index >= 3,
                        ])>
                            <x-site.img :src="$photo" alt="{{ __('Life at EGS Group') }}" loading="lazy" class="reveal-zoom size-full object-cover" />
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Team by department, filtered on the page --}}
    @if ($this->departments->isNotEmpty())
        <section x-data="{ active: 'all' }" class="bg-mist py-16 md:py-20 lg:py-32">
            <div class="container-page flex flex-col gap-10 md:gap-12 lg:gap-14">
                <x-site.section-heading :label="__('Team by department')" :title="$content['people_heading'] ?? ''" />

                <div class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 md:mx-0 md:flex-wrap md:px-0" role="group" aria-label="{{ __('Departments') }}">
                    <x-site.chip filter="all" :count="$this->departments->sum(fn ($department) => $department->teamMembers->count())">{{ __('All') }}</x-site.chip>
                    @foreach ($this->departments as $department)
                        <x-site.chip wire:key="department-tab-{{ $department->id }}" :filter="$department->slug" :count="$department->teamMembers->count()">{{ $department->translate('name') }}</x-site.chip>
                    @endforeach
                </div>

                <div class="border-t border-line">
                    @foreach ($this->departments as $department)
                        <div
                            wire:key="department-{{ $department->id }}"
                            x-show="active === 'all' || active === @js($department->slug)"
                            class="flex flex-col gap-6 border-b border-line py-8 md:py-10 lg:flex-row lg:gap-10"
                        >
                            <div class="flex flex-col gap-3 lg:w-[296px] lg:shrink-0">
                                <h3 class="text-2xl leading-[1.2] tracking-[-0.03em] text-ink md:text-[32px]">{{ $department->translate('name') }}</h3>
                                <p class="font-mono text-xs leading-none text-muted uppercase">{{ trans_choice(':count person|:count people', $department->teamMembers->count(), ['count' => Str::padLeft($department->teamMembers->count(), 2, '0')]) }}</p>
                            </div>

                            <ul @class([
                                'grid flex-1 grid-cols-2 gap-3 [--reveal-step:120ms] md:gap-4 md:[--reveal-step:180ms]',
                                'md:grid-cols-3 xl:grid-cols-5' => $department->teamMembers->count() === 5,
                                'md:grid-cols-4' => $department->teamMembers->count() !== 5,
                            ])>
                                @foreach ($department->teamMembers as $member)
                                    <li wire:key="member-{{ $member->id }}" x-data x-reveal style="--reveal-index: {{ $loop->index % 4 }}" class="flex flex-col gap-4 rounded-xl bg-white p-2 pb-4">
                                        <div class="reveal-open flex aspect-[232/280] items-center justify-center overflow-hidden rounded-lg bg-[#ececee] text-muted">
                                            @if ($photo = $member->fileUrl('photo'))
                                                <x-site.img :src="$photo" alt="{{ $member->name }}" loading="lazy" class="reveal-zoom size-full object-cover" />
                                            @else
                                                <x-icons.user-outline class="size-7" />
                                            @endif
                                        </div>
                                        <div class="reveal-rise flex flex-col gap-1 px-2">
                                            <p class="text-base leading-[1.3] tracking-[-0.03em] text-ink md:text-xl">{{ $member->name }}</p>
                                            <p class="text-[13px] leading-[1.3] tracking-[-0.02em] text-muted md:text-sm">{{ $member->translate('position') }}</p>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Join us --}}
    @if (filled($content['join_heading'] ?? null))
        <x-site.reveal class="container-page py-16 md:py-20 lg:py-32">
            <div class="reveal-open relative isolate flex min-h-[440px] flex-col justify-end gap-8 overflow-hidden rounded-2xl bg-night p-6 text-white md:p-10 lg:flex-row lg:items-end lg:justify-between lg:p-16">
                @if ($joinImage)
                    <x-site.img :src="$joinImage" alt="" loading="lazy" class="reveal-zoom absolute inset-0 -z-20 size-full object-cover" />
                @endif
                <div class="absolute inset-0 -z-10 bg-linear-to-r from-black/70 via-black/45 to-black/20"></div>

                <div class="reveal-rise flex flex-col gap-6 lg:max-w-[560px]">
                    <x-site.section-label dark class="text-white/80!">{{ __('Careers') }}</x-site.section-label>
                    <h2 class="text-4xl leading-[1.12] font-medium tracking-[-0.04em] md:text-6xl lg:text-[64px] lg:leading-[1.2]">{{ Headline::html($content['join_heading']) }}</h2>
                    @if (filled($content['join_text'] ?? null))
                        <p class="text-base leading-[1.4] tracking-[-0.02em] text-white/75 md:text-lg">{{ $content['join_text'] }}</p>
                    @endif
                </div>

                <div class="reveal-rise self-start lg:self-end">
                    <x-site.button :href="Setting::vacanciesUrl()" target="_blank" rel="noopener" variant="white" icon="arrow-up-right">{{ __('Open vacancies') }}</x-site.button>
                </div>
            </div>
        </x-site.reveal>
    @endif
</div>
