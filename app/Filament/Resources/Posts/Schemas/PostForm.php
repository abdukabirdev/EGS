<?php

namespace App\Filament\Resources\Posts\Schemas;

use App\Filament\Support\TranslatableTabs;
use App\Models\Post;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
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
                    TextInput::make("category.{$locale}")
                        ->label('Рубрика')
                        ->placeholder('Trade routes')
                        ->maxLength(50),
                    Textarea::make("excerpt.{$locale}")
                        ->label('Краткое описание')
                        ->rows(2)
                        ->maxLength(300),
                    RichEditor::make("content.{$locale}")
                        ->label('Текст статьи'),
                ]),
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('slug')
                            ->label('URL (slug)')
                            ->required()
                            ->alphaDash()
                            ->maxLength(200)
                            ->unique(Post::class, 'slug', ignoreRecord: true),
                        DateTimePicker::make('published_at')
                            ->label('Дата публикации')
                            ->default(now()),
                        FileUpload::make('image')
                            ->label('Обложка')
                            ->image()
                            ->disk('public')
                            ->directory('posts')
                            ->maxSize(5120)
                            ->columnSpanFull(),
                        Toggle::make('is_published')
                            ->label('Опубликовано')
                            ->default(true),
                    ]),
            ]);
    }
}
