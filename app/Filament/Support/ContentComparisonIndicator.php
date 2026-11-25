<?php

namespace App\Filament\Support;

use App\Filament\Pages\ManageSettingsPage;
use App\Support\ContentComparison;
use Filament\Actions\Action;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Text;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

/**
 * Marks the text fields of the admin panel against the original content of the approved design: a green "as in the
 * design" badge when the text is unchanged, an orange "edited" badge with the original text and a button that puts it back
 * when it was edited. Shown on the pages of the website texts and on the edit pages of their lists.
 */
class ContentComparisonIndicator
{
    public const string SAME_COLOR = '#16a34a';

    public const string CHANGED_COLOR = '#ea580c';

    public static function register(): void
    {
        foreach ([TextInput::class, Textarea::class, RichEditor::class] as $fieldClass) {
            $fieldClass::configureUsing(static::attach(...));
        }
    }

    protected static function attach(Field $field): void
    {
        $field
            ->extraFieldWrapperAttributes(fn (Field $component): array => match (static::status($component)['changed'] ?? null) {
                true => ['style' => 'border-inline-start: 3px solid '.self::CHANGED_COLOR.'; padding-inline-start: 0.75rem;'],
                false => ['style' => 'border-inline-start: 3px solid '.self::SAME_COLOR.'; padding-inline-start: 0.75rem;'],
                null => [],
            }, merge: true)
            ->aboveContent(fn (Field $component): array => static::badges($component))
            ->hintAction(Action::make('restoreOriginalText')
                ->label('Вернуть исходный')
                ->icon(Heroicon::ArrowUturnLeft)
                ->color('gray')
                ->visible(fn (Field $component): bool => (static::status($component)['changed'] ?? false) && filled(static::status($component)['original']))
                ->action(fn (Field $component) => $component->state(static::status($component)['original'])));
    }

    /**
     * @return list<Text>
     */
    protected static function badges(Field $field): array
    {
        $status = static::status($field);

        if ($status === null) {
            return [];
        }

        if (! $status['changed']) {
            return [Text::make('Как в исходнике')->badge()->color('success')->icon(Heroicon::Check)];
        }

        $badge = Text::make('Изменено')->badge()->color('warning')->icon(Heroicon::PencilSquare);

        if (blank($status['original'])) {
            return [$badge->tooltip('Новый текст: в исходном контенте его не было.')];
        }

        $original = $field instanceof RichEditor
            ? html_entity_decode(strip_tags($status['original']))
            : $status['original'];

        return [$badge, Text::make('Исходный: '.Str::limit($original, 300))->color('gray')];
    }

    /**
     * Whether the field's text differs from the original content, and the original text at its place.
     *
     * @return array{changed: bool, original: string|null}|null null when the field has nothing to compare with
     */
    public static function status(Field $field): ?array
    {
        $livewire = $field->getLivewire();
        $statePath = (string) $field->getStatePath();

        if (! str_starts_with($statePath, 'data.') || ! ($livewire instanceof ManageSettingsPage || $livewire instanceof EditRecord)) {
            return null;
        }

        $segments = explode('.', Str::after($statePath, 'data.'));

        $hasOriginalContent = $livewire instanceof EditRecord
            ? in_array($livewire->getRecord()::class, ContentComparison::MODELS, true)
            : array_key_exists($segments[0], ContentComparison::originalSettings());

        $text = $hasOriginalContent ? static::text($field) : null;

        if ($text === null) {
            return null;
        }

        $original = ContentComparison::originalValueAt(
            $livewire instanceof EditRecord ? ContentComparison::originalRecord($livewire->getRecord()) : ContentComparison::originalSettings(),
            $livewire->data,
            $segments,
        );

        $original = is_string($original) && filled($original) ? $original : null;

        if (blank($text)) {
            return $original === null ? null : ['changed' => true, 'original' => $original];
        }

        $isHtml = $field instanceof RichEditor;

        $isUnchanged = ($original !== null && ContentComparison::isSameText($text, $original, $isHtml))
            || ContentComparison::isOriginalText($text, $isHtml);

        return ['changed' => ! $isUnchanged, 'original' => $original];
    }

    /**
     * The field's text, or null when its state is not a text (a rich editor holds a document of blocks).
     */
    protected static function text(Field $field): ?string
    {
        $state = $field->getState();

        if ($field instanceof RichEditor && is_array($state)) {
            return $field->getTipTapEditor()->setContent($state)->getHTML();
        }

        if ($state === null || is_string($state)) {
            return (string) $state;
        }

        return null;
    }
}
