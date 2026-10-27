<?php

namespace App\Livewire\Concerns;

use App\Models\User;
use App\Support\Telegram;
use App\Support\Turnstile;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notifications;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Shared by the public forms (quote requests, contact messages): spam protection, the validation messages and
 * the Telegram notification of the staff about a new submission.
 * Spam protection is a hidden honeypot field, a rate limit per visitor and the Turnstile captcha.
 */
trait HandlesSiteForms
{
    /**
     * How many submissions one visitor may send within the decay window.
     */
    public const int MAX_ATTEMPTS = 5;

    public const int DECAY_SECONDS = 600;

    /**
     * The token the Turnstile widget gives the visitor once the captcha is passed.
     */
    public string $captchaToken = '';

    /**
     * A field hidden from people; only bots fill it in.
     */
    public string $website = '';

    /**
     * Count a submission of the form; false (with an error shown above the button) when it looks like spam
     * or the visitor sent too many.
     */
    protected function attemptSubmission(string $form): bool
    {
        if ($this->website !== '') {
            $this->addError('form', __('Something went wrong. Please try again.'));

            return false;
        }

        $key = "{$form}:".request()->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $this->addError('form', __('Too many requests. Please try again in a few minutes.'));

            return false;
        }

        RateLimiter::hit($key, self::DECAY_SECONDS);

        $isHuman = Turnstile::verify($this->captchaToken, request()->ip());

        // A token is good for one check only, so the widget gives the visitor a new one.
        $this->captchaToken = '';
        $this->dispatch('captcha-reset');

        if (! $isHuman) {
            $this->addError('captchaToken', __('Please confirm that you are not a robot.'));

            return false;
        }

        return true;
    }

    /**
     * Tell the staff members who connected the Telegram bot about a new submission.
     */
    protected function notifyStaff(Notification $notification): void
    {
        if (Telegram::enabled()) {
            Notifications::send(User::query()->connectedToTelegram()->get(), $notification);
        }
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'required' => __('Please fill in this field.'),
            'accepted' => __('Please confirm that you agree.'),
            'email' => __('Please enter a valid email address.'),
            'phone.regex' => __('Please enter a valid phone number.'),
            'numeric' => __('Please enter a number.'),
            'integer' => __('Please enter a whole number.'),
            'min' => __('This value is too small.'),
            'max' => __('This value is too long.'),
            'in' => __('Please choose a value from the list.'),
            'enum' => __('Please choose a value from the list.'),
        ];
    }
}
