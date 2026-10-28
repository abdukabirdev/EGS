<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Support\Telegram;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Support\HtmlString;
use UnitEnum;

/**
 * Connects the staff member's Telegram to the bot that sends new quote requests and messages from the website.
 */
class ManageTelegramBot extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaperAirplane;

    protected static string|UnitEnum|null $navigationGroup = 'Заявки';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Telegram-бот';

    protected static ?string $title = 'Уведомления в Telegram';

    protected static ?string $slug = 'telegram-bot';

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->schema([
                        Text::make(fn (): HtmlString => $this->status()),
                    ]),
            ]);
    }

    protected function status(): HtmlString
    {
        $user = $this->user();

        $text = match (true) {
            ! Telegram::enabled() => 'Бот не настроен. Разработчику: укажите токен бота от @BotFather в <code>TELEGRAM_BOT_TOKEN</code> '
                .'файла .env и выполните <code>php artisan telegram:webhook</code>.',
            $user->telegram_chat_id === null => 'Бот присылает в Telegram новые заявки и сообщения с сайта, а кнопки под ними меняют статус. '
                .'Нажмите «Подключить Telegram», в открывшемся боте нажмите «Старт» — и уведомления начнут приходить. '
                .'Ссылка действует '.Telegram::CONNECT_LINK_MINUTES.' минут.',
            default => 'Telegram подключён'.($user->telegram_username ? ' (@'.e($user->telegram_username).')' : '').'. '
                .'Новые заявки и сообщения с сайта приходят в чат с ботом; команда /new покажет все необработанные.',
        };

        return new HtmlString($text);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('connect')
                ->label('Подключить Telegram')
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->visible(fn (): bool => Telegram::enabled() && $this->user()->telegram_chat_id === null)
                ->action(function (): void {
                    try {
                        $this->redirect(Telegram::connectUrl($this->user()));
                    } catch (HttpClientException) {
                        $this->telegramUnreachable();
                    }
                }),
            Action::make('sendTest')
                ->label('Отправить тестовое сообщение')
                ->color('gray')
                ->visible(fn (): bool => Telegram::enabled() && $this->user()->telegram_chat_id !== null)
                ->action(function (): void {
                    try {
                        Telegram::sendMessage((int) $this->user()->telegram_chat_id, 'Проверка: уведомления с сайта EGS Group приходят сюда.');
                    } catch (HttpClientException) {
                        $this->telegramUnreachable();

                        return;
                    }

                    Notification::make()->success()->title('Сообщение отправлено')->send();
                }),
            Action::make('disconnect')
                ->label('Отключить')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Отключить уведомления в Telegram?')
                ->visible(fn (): bool => $this->user()->telegram_chat_id !== null)
                ->action(function (): void {
                    $this->user()->disconnectTelegram();

                    Notification::make()->success()->title('Уведомления в Telegram отключены')->send();
                }),
        ];
    }

    protected function telegramUnreachable(): void
    {
        Notification::make()
            ->danger()
            ->title('Не удалось связаться с Telegram')
            ->body('Попробуйте ещё раз через минуту. Если не поможет — проверьте токен бота.')
            ->send();
    }

    protected function user(): User
    {
        $user = Filament::auth()->user();

        assert($user instanceof User);

        return $user;
    }
}
