<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property int|null $telegram_chat_id
 * @property string|null $telegram_username
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'telegram_chat_id' => 'integer',
        ];
    }

    /**
     * Staff members who connected Telegram and get new quote requests and messages from the bot.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    #[Scope]
    protected function connectedToTelegram(Builder $query): Builder
    {
        return $query->whereNotNull('telegram_chat_id');
    }

    /**
     * The chat the Telegram bot sends the user's notifications to.
     */
    public function routeNotificationForTelegram(): ?int
    {
        return $this->telegram_chat_id;
    }

    /**
     * Send the bot's notifications to the given Telegram chat. A chat belongs to one staff member at a time.
     */
    public function connectTelegram(int $chatId, ?string $username): void
    {
        static::query()
            ->where('telegram_chat_id', $chatId)
            ->whereKeyNot($this->getKey())
            ->update(['telegram_chat_id' => null, 'telegram_username' => null]);

        $this->forceFill(['telegram_chat_id' => $chatId, 'telegram_username' => $username])->save();
    }

    public function disconnectTelegram(): void
    {
        $this->forceFill(['telegram_chat_id' => null, 'telegram_username' => null])->save();
    }

    /**
     * Only staff accounts exist (there is no public sign-up), so every user may use the admin panel.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return true;
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }
}
