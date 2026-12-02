<?php

use App\Models\Setting;
use App\Support\Seo;
use App\Support\StructuredData;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The privacy policy and the terms of use: the route passes which document to show, the texts are edited in the admin panel.
 */
new class extends Component
{
    /**
     * The documents and their fallback titles.
     *
     * @var array<string, string>
     */
    public const array DOCUMENTS = [
        'privacy' => 'Privacy policy',
        'terms' => 'Terms of use',
    ];

    #[Locked]
    public string $document;

    public function mount(string $document): void
    {
        abort_unless(array_key_exists($document, self::DOCUMENTS), 404);

        $this->document = $document;
    }

    /**
     * Texts of the legal pages, already resolved to the current language.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function content(): array
    {
        return Setting::localizedGroup('legal_page');
    }

    #[Computed]
    public function title(): string
    {
        $title = $this->content["{$this->document}_title"] ?? null;

        return filled($title) ? (string) $title : __(self::DOCUMENTS[$this->document]);
    }

    #[Computed]
    public function updatedAt(): ?Carbon
    {
        $date = $this->content['updated_at'] ?? null;

        return filled($date) ? Carbon::parse($date) : null;
    }

    public function render(): View
    {
        return $this->view()
            ->title($this->title.Seo::TITLE_SUFFIX)
            ->layoutData([
                'description' => $this->content["{$this->document}_content"] ?? null,
                'noindex' => (bool) ($this->content['noindex'] ?? true),
                'structuredData' => [
                    StructuredData::breadcrumbs([localized_route($this->document) => $this->title]),
                ],
            ]);
    }
};
?>

<div>
    <x-site.page-header
        :title="$this->title"
        :breadcrumbs="[$this->title => localized_route($this->document)]"
        compact
    />

    <section class="container-page pt-10 pb-16 md:pt-12 md:pb-20 lg:pb-32">
        @if ($this->updatedAt)
            <p class="font-mono text-xs leading-none text-muted uppercase">
                {{ __('Last updated') }}:
                <time datetime="{{ $this->updatedAt->toDateString() }}">{{ $this->updatedAt->locale(\App\Support\Localization::dateLocale())->translatedFormat('j F Y') }}</time>
            </p>
        @endif

        {{-- The document text comes from the rich editor of the admin panel. --}}
        <div class="article-content mt-8 max-w-[840px]">{!! str($this->content["{$this->document}_content"] ?? '')->sanitizeHtml() !!}</div>
    </section>
</div>
