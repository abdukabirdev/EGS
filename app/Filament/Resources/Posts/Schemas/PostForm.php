<?php

namespace App\Filament\Resources\Posts\Schemas;

use App\Filament\Support\ArticleEditor;
use App\Filament\Support\ImageUpload;
use App\Filament\Support\SeoFields;
use App\Filament\Support\TranslatableTabs;
use App\Models\Post;
use App\Models\PostCategory;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class PostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TranslatableTabs::make(fn (string $locale, bool $isRequired): array => [
                    TextInput::make("title.{$locale}")
                        ->label('Заголовок')
                        ->required($isRequired)
                        ->maxLength(200)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (?string $state, Set $set, string $operation) use ($isRequired): void {
                            if ($isRequired && $operation === 'create') {
                                $set('slug', Str::slug((string) $state));
                            }
                        }),
                    Textarea::make("excerpt.{$locale}")
                        ->label('Краткое описание')
                        ->rows(2)
                        ->maxLength(300),
                    ArticleEditor::make("content.{$locale}")
                        ->label('Текст статьи')
                        ->helperText('Первый абзац показывается крупнее (лид). Для цитаты используйте блок цитаты, а второй строкой в нём — автора.'),
                    TextInput::make("image_caption.{$locale}")
                        ->label('Подпись к обложке')
                        ->maxLength(200),
                ]),
                SeoFields::section(),
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('slug')
                            ->label('URL (slug)')
                            ->validationAttribute('URL (slug)')
                            ->required()
                            ->alphaDash()
                            ->maxLength(200)
                            ->unique(Post::class, 'slug', ignoreRecord: true),
                        Select::make('post_category_id')
                            ->label('Рубрика')
                            ->options(fn (): array => PostCategory::query()
                                ->orderBy('sort_order')
                                ->get()
                                ->mapWithKeys(fn (PostCategory $category): array => [$category->id => $category->translate('name')])
                                ->all())
                            ->searchable(),
                        DateTimePicker::make('published_at')
                            ->label('Дата публикации')
                            ->default(now()),
                        ImageUpload::make('image', 'posts')
                            ->label('Обложка')
                            ->maxSize(5120)
                            ->columnSpanFull(),
                        FileUpload::make('video')
                            ->label('Видео')
                            ->helperText('MP4 или WebM до 100 МБ. Показывается на странице новости вместо обложки, а обложка служит его заставкой и превью в списке новостей.')
                            ->acceptedFileTypes(['video/mp4', 'video/webm'])
                            ->disk('public')
                            ->directory('posts')
                            ->maxSize(102400)
                            ->columnSpanFull(),
                        Toggle::make('is_published')
                            ->label('Опубликовано')
                            ->default(true),
                        Toggle::make('is_featured')
                            ->label('Главная новость (крупно вверху страницы новостей)'),
                    ]),
            ]);
    }
}
