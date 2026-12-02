<?php

use App\Models\Setting;
use App\Support\Seo;
use App\Support\StructuredData;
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
        return Setting::localizedGroup('quote_page');
    }

    /**
     * A text parameter of the link that opened the page; anything else (e.g. `?from[]=…`) is ignored.
     */
    public function queryText(string $key): ?string
    {
        $value = request()->query($key);

        return is_string($value) ? $value : null;
    }

    public function render(): View
    {
        return $this->view()
            ->title(Seo::title($this->content, __('Get a shipping quote')))
            ->layoutData([
                'description' => Seo::description($this->content),
                'structuredData' => [
                    StructuredData::breadcrumbs([localized_route('quote') => Seo::name($this->content, __('Get a shipping quote'))]),
                ],
            ]);
    }
};
?>

@php
    $content = $this->content;
    $contacts = Setting::group('contacts');
@endphp

<div>
    <x-site.page-header
        :title="$content['title'] ?? __('Get a shipping quote')"
        :intro="$content['intro'] ?? null"
        :breadcrumbs="[__('Request a quote') => localized_route('quote')]"
        compact
    />

    <section class="container-page flex flex-col gap-10 py-16 md:gap-12 md:py-20 lg:flex-row lg:items-start lg:gap-10 lg:pt-12 lg:pb-32">
        <div class="min-w-0 lg:flex-1">
            <livewire:quote-request-form :from="$this->queryText('from')" :to="$this->queryText('to')" :service="$this->queryText('service')" />
        </div>

        <aside class="flex flex-col gap-6 lg:w-[496px] lg:shrink-0">
            @if (filled($content['steps'] ?? null))
                <div class="flex flex-col gap-6 rounded-2xl border border-line p-6 md:p-8">
                    <x-site.section-label>{{ __('What happens next') }}</x-site.section-label>
                    <ol class="flex flex-col gap-6">
                        @foreach ($content['steps'] as $step)
                            <li wire:key="next-step-{{ $loop->index }}" class="flex gap-4">
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-brand-soft font-mono text-sm leading-none text-brand">{{ $loop->iteration }}</span>
                                <div class="flex flex-col gap-1.5">
                                    <p class="text-lg leading-[1.3] tracking-[-0.02em] text-ink">{{ $step['title'] ?? '' }}</p>
                                    <p class="text-[15px] leading-[1.4] tracking-[-0.02em] text-muted">{{ $step['text'] ?? '' }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endif

            @if (filled($contacts['office_phone'] ?? null))
                <div class="flex flex-col gap-5 rounded-2xl bg-night p-6 text-white max-xs:p-5 md:p-8">
                    <x-site.section-label dark class="text-white/60!">{{ __('Prefer to talk?') }}</x-site.section-label>
                    <div class="flex flex-col gap-2">
                        <a href="tel:{{ preg_replace('/[^\d+]/', '', $contacts['office_phone']) }}" class="text-[28px] leading-[1.2] tracking-[-0.03em] transition hover:text-white/80 max-xs:text-2xl md:text-[32px]">{{ $contacts['office_phone'] }}</a>
                        @if (filled($content['talk_note'] ?? null))
                            <p class="text-[15px] leading-[1.4] tracking-[-0.02em] text-white/60">{{ $content['talk_note'] }}</p>
                        @endif
                    </div>
                    @if (filled($contacts['telegram'] ?? null))
                        <x-site.button :href="$contacts['telegram']" target="_blank" rel="noopener" variant="white" class="h-[58px] max-xs:px-4">
                            <x-icons.telegram class="size-[18px]" />
                            {{ __('Message us on Telegram') }}
                        </x-site.button>
                    @endif
                </div>
            @endif

            @if (filled($content['trust'] ?? null))
                <ul class="grid grid-cols-3">
                    @foreach ($content['trust'] as $figure)
                        <li wire:key="trust-{{ $loop->index }}" @class(['flex flex-col gap-1', 'border-l border-line pl-4' => ! $loop->first])>
                            <span x-data="countUp(@js($figure['value'] ?? ''))" x-intersect.once="start()" x-text="display" class="text-[28px] leading-[1.25] tracking-[-0.03em] text-ink md:text-[30px]">{{ $figure['value'] ?? '' }}</span>
                            <span class="text-sm leading-[1.3] tracking-[-0.02em] text-muted">{{ $figure['label'] ?? '' }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </aside>
    </section>
</div>
