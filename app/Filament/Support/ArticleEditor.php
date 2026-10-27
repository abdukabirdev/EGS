<?php

namespace App\Filament\Support;

use Filament\Forms\Components\RichEditor;

/**
 * The rich text editor for long texts shown as an article on the site: news posts and the legal pages.
 */
class ArticleEditor
{
    public static function make(string $name): RichEditor
    {
        return RichEditor::make($name)
            ->toolbarButtons([
                ['bold', 'italic', 'link'],
                ['h2', 'h3', 'blockquote'],
                ['bulletList', 'orderedList'],
                ['undo', 'redo'],
            ]);
    }
}
