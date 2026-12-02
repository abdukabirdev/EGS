<?php

use App\Models\Direction;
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
        return Setting::localizedGroup('directions_page');
    }

    /**
     * @return Collection<int, Direction>
     */
    #[Computed]
    public function directions(): Collection
    {
        return Direction::query()->visible()->get();
    }

    public function render(): View
    {
        return $this->view()
            ->title(Seo::title($this->content, __('Shipping directions')))
            ->layoutData([
                'description' => Seo::description($this->content),
                'structuredData' => [
                    StructuredData::breadcrumbs([localized_route('directions.index') => Seo::name($this->content, __('Shipping directions'))]),
                ],
            ]);
    }
};
?>

@php
    $content = $this->content;
@endphp

<div>
    <x-site.page-header
        :title="$content['title'] ?? __('Shipping directions')"
        :intro="$content['intro'] ?? null"
        :breadcrumbs="[__('Solutions') => localized_route('solutions.index'), __('Shipping directions') => localized_route('directions.index')]"
    />

    <x-site.direction-list :directions="$this->directions" class="pt-16 pb-16 md:pt-20 md:pb-20 lg:pt-24 lg:pb-32" />

    <x-site.quote-cta />
</div>
