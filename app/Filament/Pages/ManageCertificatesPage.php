<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Edits the title of the certificates page; the documents are in the certificates list.
 */
class ManageCertificatesPage extends ManageSettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationLabel = 'Сертификаты';

    protected static ?string $title = 'Страница «Сертификаты»';

    public static function groups(): array
    {
        return ['certificates_page'];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components($this->pageHeaderFields('certificates_page'));
    }
}
