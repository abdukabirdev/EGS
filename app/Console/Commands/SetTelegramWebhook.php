<?php

namespace App\Console\Commands;

use App\Support\Telegram;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;

#[Signature('telegram:webhook {--remove : Stop sending the bot\'s updates to this website}')]
#[Description('Point the Telegram bot at this website (APP_URL must be public HTTPS) and set its command menu')]
class SetTelegramWebhook extends Command
{
    public function handle(): int
    {
        if (! Telegram::enabled()) {
            $this->components->error('Set TELEGRAM_BOT_TOKEN in .env first (the token comes from @BotFather).');

            return self::FAILURE;
        }

        try {
            if ($this->option('remove')) {
                Telegram::call('deleteWebhook');
                $this->components->info('The bot no longer sends updates to this website.');

                return self::SUCCESS;
            }

            $url = route('telegram.webhook');

            Telegram::call('setWebhook', [
                'url' => $url,
                'secret_token' => Telegram::webhookSecret(),
                'allowed_updates' => ['message', 'callback_query'],
            ]);

            Telegram::call('setMyCommands', [
                'commands' => [
                    ['command' => 'new', 'description' => 'Новые заявки и сообщения'],
                    ['command' => 'stop', 'description' => 'Отключить уведомления'],
                    ['command' => 'help', 'description' => 'Что умеет бот'],
                ],
            ]);

            Telegram::forgetBotUsername();
            $username = Telegram::botUsername();
        } catch (RequestException $exception) {
            $this->components->error('Telegram refused: '.$exception->response->json('description', $exception->getMessage()));

            return self::FAILURE;
        } catch (ConnectionException $exception) {
            $this->components->error('Telegram is unreachable: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info("The bot @{$username} now sends its updates to {$url}");

        return self::SUCCESS;
    }
}
