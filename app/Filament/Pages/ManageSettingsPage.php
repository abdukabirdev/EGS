<?php

namespace App\Filament\Pages;

use App\Filament\Support\ContentReviewStatus;
use App\Filament\Support\ImageUpload;
use App\Filament\Support\SeoFields;
use App\Filament\Support\TranslatableTabs;
use App\Models\ContentReview;
use App\Models\Setting;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use UnitEnum;

/**
 * An admin page that edits settings groups (texts and images of a website page), stored in the `settings` table.
 *
 * @property-read Schema $form
 */
abstract class ManageSettingsPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = null;

    protected static string|UnitEnum|null $navigationGroup = 'Страницы сайта';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * The review keys of the tabs of every page, collected while their forms are built.
     *
     * @var array<class-string, list<string>>
     */
    protected static array $reviewTabSections = [];

    /**
     * The settings groups edited on the page.
     *
     * @return list<string>
     */
    abstract public static function groups(): array;

    public function mount(): void
    {
        $this->form->fill(collect(static::groups())
            ->mapWithKeys(fn (string $group): array => [$group => Setting::group($group)])
            ->all());
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getFormContentComponent(),
            ]);
    }

    public function getFormContentComponent(): Component
    {
        return Form::make([EmbeddedSchema::make('form')])
            ->id('form')
            ->livewireSubmitHandler('save')
            ->footer([
                Actions::make([
                    Action::make('save')
                        ->label('Сохранить')
                        ->submit('save')
                        ->keyBindings(['mod+s']),
                    ...(static::hasReviewTabs() ? [] : [ContentReviewStatus::sectionAction(static::pageReviewSection())]),
                ])->sticky(),
            ]);
    }

    public function save(bool $shouldSendSavedNotification = true): void
    {
        $data = $this->form->getState();

        DB::transaction(function () use ($data): void {
            foreach (static::groups() as $group) {
                Setting::query()->updateOrCreate(['key' => $group], ['value' => $data[$group] ?? []]);
            }
        });

        if ($shouldSendSavedNotification) {
            Notification::make()
                ->success()
                ->title('Сохранено')
                ->send();
        }
    }

    public static function getNavigationBadge(): ?string
    {
        return ContentReviewStatus::navigationBadge(static::pendingReviewCount());
    }

    public static function getNavigationBadgeColor(): string
    {
        return ContentReviewStatus::navigationBadgeColor(static::pendingReviewCount());
    }

    public static function getNavigationBadgeTooltip(): string
    {
        return ContentReviewStatus::navigationBadgeTooltip(static::pendingReviewCount(), count(static::reviewSections()));
    }

    /**
     * The review keys of the page: one per tab, or a single one for a page without tabs.
     *
     * @return list<string>
     */
    public static function reviewSections(): array
    {
        if (! array_key_exists(static::class, static::$reviewTabSections)) {
            $page = app(static::class);
            $page->form(Schema::make($page));

            static::$reviewTabSections[static::class] ??= [];
        }

        return static::$reviewTabSections[static::class] ?: [static::pageReviewSection()];
    }

    public static function pendingReviewCount(): int
    {
        return count(array_diff(static::reviewSections(), ContentReview::readySections()));
    }

    protected static function hasReviewTabs(): bool
    {
        return static::reviewSections() !== [static::pageReviewSection()];
    }

    protected static function pageReviewSection(): string
    {
        return static::getSlug().'.page';
    }

    /**
     * Give the tabs of the page their review badge and "Ready" button.
     *
     * @param  list<Tab>  $tabs
     * @return list<Tab>
     */
    protected function reviewTabs(array $tabs): array
    {
        static::$reviewTabSections[static::class] = array_map(
            fn (Tab $tab): string => ContentReviewStatus::tabSection(static::getSlug(), (string) $tab->getLabel()),
            $tabs,
        );

        return ContentReviewStatus::tabs(static::getSlug(), $tabs);
    }

    protected function imageUpload(string $name, string $label): FileUpload
    {
        return ImageUpload::make($name, 'site')
            ->label($label)
            ->maxSize(5120);
    }

    /**
     * The title and the short description at the top of the page. A page whose template has its own default title
     * can leave the title optional, so the form saves before the title is written.
     *
     * @return list<Component>
     */
    protected function pageHeaderFields(string $group, bool $isTitleRequired = true): array
    {
        return [
            TranslatableTabs::make(fn (string $locale, bool $isRequired): array => [
                Textarea::make("{$group}.title.{$locale}")
                    ->label('Заголовок страницы')
                    ->helperText('Перенос строки сохраняется на сайте.')
                    ->rows(2)
                    ->required($isTitleRequired && $isRequired)
                    ->maxLength(120),
                Textarea::make("{$group}.intro.{$locale}")
                    ->label('Описание под заголовком')
                    ->rows(3)
                    ->maxLength(300),
            ], "{$group}-header"),
            SeoFields::section("{$group}.", "{$group}-seo"),
        ];
    }

    /**
     * A list of items (steps, values, ...) whose fields are given for every language side by side.
     *
     * @param  Closure(): list<Component>  $fields
     */
    protected function itemsRepeater(string $name, string $label, Closure $fields, string $itemTitle = 'title'): Repeater
    {
        return Repeater::make($name)
            ->label($label)
            ->schema($fields())
            ->reorderable()
            ->collapsible()
            ->itemLabel(fn (array $state): ?string => $state[$itemTitle]['en'] ?? (is_string($state[$itemTitle] ?? null) ? $state[$itemTitle] : null))
            ->addActionLabel('Добавить');
    }

    /**
     * A row with one field per website language, for repeater items.
     *
     * @param  Closure(string $locale, bool $isFallbackLocale): Field  $field
     */
    protected function languages(Closure $field): Grid
    {
        return Grid::make(3)->schema(TranslatableTabs::inline($field));
    }
}
