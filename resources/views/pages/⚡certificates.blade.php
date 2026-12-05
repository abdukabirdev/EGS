<?php

use App\Models\Certificate;
use App\Models\Setting;
use App\Support\Seo;
use App\Support\StructuredData;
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
        return Setting::localizedGroup('certificates_page');
    }

    /**
     * @return Collection<int, Certificate>
     */
    #[Computed]
    public function certificates(): Collection
    {
        return Certificate::query()->visible()->get();
    }

    public function render(): View
    {
        return $this->view()
            ->title(Seo::title($this->content, __('Certificates & licenses')))
            ->layoutData([
                'description' => Seo::description($this->content),
                'structuredData' => [
                    StructuredData::breadcrumbs([localized_route('certificates') => Seo::name($this->content, __('Certificates & licenses'))]),
                ],
            ]);
    }
};
?>

@php
    $content = $this->content;
    $slides = $this->certificates->map(fn (Certificate $certificate): array => [
        'image' => $certificate->fileUrl('image'),
        'download' => $certificate->downloadUrl(),
        'title' => $certificate->translate('title'),
        'caption' => collect([$certificate->translate('description'), $certificate->issuer])->filter()->implode(' · '),
    ])->values();
@endphp

<div>
    <x-site.page-header
        :title="$content['title'] ?? __('Certificates & licenses')"
        :intro="$content['intro'] ?? null"
        :breadcrumbs="[__('Certificates') => localized_route('certificates')]"
    />

    @if ($this->certificates->isNotEmpty())
        {{-- A click on a certificate opens it full size; the arrows (or the keyboard) move through all of them. --}}
        <section
            x-data="{
                slides: @js($slides),
                current: null,
                open(index) { this.current = index },
                close() { this.current = null },
                step(offset) { this.current = (this.current + offset + this.slides.length) % this.slides.length },
            }"
            x-on:keydown.escape.window="close()"
            x-on:keydown.arrow-left.window="current !== null && step(-1)"
            x-on:keydown.arrow-right.window="current !== null && step(1)"
            class="container-page flex flex-col gap-6 py-16 md:gap-8 md:py-20 lg:pt-24 lg:pb-32"
        >
            <div class="flex items-center justify-between gap-4">
                <x-site.section-label>{{ __('Licenses & memberships') }}</x-site.section-label>
                <p class="font-mono text-xs leading-none text-muted uppercase">{{ trans_choice(':count document|:count documents', $this->certificates->count()) }}</p>
            </div>

            <ul class="grid grid-cols-2 gap-x-4 gap-y-10 [--reveal-step:150ms] md:gap-x-6 lg:grid-cols-4 lg:[--reveal-step:250ms]">
                @foreach ($this->certificates as $certificate)
                    <li wire:key="certificate-{{ $certificate->id }}" x-data x-reveal style="--reveal-index: {{ $loop->index % 4 }}" class="group flex flex-col gap-6">
                        <div class="reveal-open overflow-hidden rounded-2xl">
                            <button type="button" x-on:click="open({{ $loop->index }})" class="flex aspect-[326/400] w-full cursor-zoom-in items-center justify-center bg-mist p-[16%_19%] transition-colors hover:bg-line" aria-label="{{ __('View :title full size', ['title' => $certificate->translate('title')]) }}">
                                <span class="reveal-zoom flex size-full items-center justify-center">
                                    <x-site.img :src="$certificate->fileUrl('image')" alt="{{ $certificate->translate('title') }}" loading="lazy" class="max-h-full max-w-full shadow-[0_8px_24px_rgb(0_0_0/0.08)] transition duration-300 group-hover:-translate-y-1" />
                                </span>
                            </button>
                        </div>
                        <div class="reveal-rise flex flex-col items-start gap-2">
                            <h2 class="text-lg leading-[1.2] tracking-[-0.03em] text-ink md:text-2xl">{{ $certificate->translate('title') }}</h2>
                            @if (filled($description = $certificate->translate('description')))
                                <p class="text-sm leading-[1.4] tracking-[-0.02em] text-muted md:text-base">{{ $description }}</p>
                            @endif
                            <button type="button" x-on:click="open({{ $loop->index }})" class="mt-1 inline-flex cursor-pointer items-center gap-2 text-base leading-[1.4] text-brand transition hover:text-brand/75">
                                <x-icons.zoom-in class="size-4" />
                                {{ __('View full size') }}
                            </button>
                        </div>
                    </li>
                @endforeach
            </ul>

            {{-- Lightbox --}}
            <div
                x-cloak
                x-show="current !== null"
                x-transition.opacity.duration.200ms
                x-trap.noscroll="current !== null"
                data-lenis-prevent
                class="fixed inset-0 z-50 flex flex-col bg-night/95 p-4 text-white backdrop-blur md:p-8"
                role="dialog"
                aria-modal="true"
                aria-label="{{ __('Certificate') }}"
                x-on:click.self="close()"
            >
                <div class="flex items-center justify-between">
                    <p class="font-mono text-sm leading-none text-white/70" x-text="`${current + 1} / ${slides.length}`"></p>
                    <div class="flex gap-3">
                        <a x-bind:href="slides[current]?.download" download target="_blank" rel="noopener" class="flex size-12 items-center justify-center rounded-full bg-white/10 transition hover:bg-white/20" aria-label="{{ __('Download') }}">
                            <x-icons.download class="size-5" />
                        </a>
                        <button type="button" x-on:click="close()" class="flex size-12 cursor-pointer items-center justify-center rounded-full bg-white/10 transition hover:bg-white/20" aria-label="{{ __('Close') }}">
                            <x-icons.close class="size-5" />
                        </button>
                    </div>
                </div>

                <div class="flex min-h-0 flex-1 items-center justify-center gap-4 py-6 md:gap-8" x-on:click.self="close()">
                    <button type="button" x-on:click="step(-1)" class="flex size-12 shrink-0 cursor-pointer items-center justify-center rounded-full bg-white/10 transition hover:bg-white/20 max-md:absolute max-md:bottom-24 max-md:left-4 md:size-16" aria-label="{{ __('Previous') }}">
                        <x-icons.arrow-left class="size-6" />
                    </button>
                    <img x-bind:src="slides[current]?.image" x-bind:alt="slides[current]?.title" class="max-h-full w-auto max-w-full object-contain md:max-w-[500px]">
                    <button type="button" x-on:click="step(1)" class="flex size-12 shrink-0 cursor-pointer items-center justify-center rounded-full bg-white text-night transition hover:bg-white/85 max-md:absolute max-md:right-4 max-md:bottom-24 md:size-16" aria-label="{{ __('Next') }}">
                        <x-icons.arrow-right class="size-6" />
                    </button>
                </div>

                <div class="flex flex-col items-center gap-2 text-center">
                    <p class="text-xl leading-[1.2] tracking-[-0.03em] md:text-2xl" x-text="slides[current]?.title"></p>
                    <p class="text-sm leading-[1.4] text-white/60 md:text-base" x-text="slides[current]?.caption"></p>
                </div>
            </div>
        </section>
    @endif
</div>
