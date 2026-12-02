<?php

use App\Enums\ContactTopic;
use App\Livewire\Concerns\HandlesSiteForms;
use App\Models\ContactMessage;
use App\Notifications\ContactMessageReceived;
use Illuminate\Validation\Rule;
use Livewire\Component;

new class extends Component
{
    use HandlesSiteForms;

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $topic = 'general';

    public string $message = '';

    public bool $consent = false;

    public bool $submitted = false;

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:40', 'regex:/^[\d\s()+\-]{6,}$/'],
            'email' => ['nullable', 'email', 'max:160'],
            'topic' => ['required', Rule::enum(ContactTopic::class)],
            'message' => ['required', 'string', 'max:3000'],
            'consent' => ['accepted'],
        ];
    }

    public function submit(): void
    {
        $validated = $this->validate();

        if (! $this->attemptSubmission('contact-message')) {
            return;
        }

        $contactMessage = ContactMessage::query()->create([
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?: null,
            'topic' => $validated['topic'],
            'message' => $validated['message'],
            'locale' => app()->getLocale(),
            'ip_address' => request()->ip(),
        ]);

        $this->notifyStaff(new ContactMessageReceived($contactMessage));
        $this->dispatch('lead-submitted', form: 'contact');

        $this->reset(['name', 'phone', 'email', 'topic', 'message', 'consent']);
        $this->submitted = true;
    }
};
?>

<div>
    @if ($submitted)
        <div class="flex flex-col items-center gap-4 rounded-2xl bg-white px-6 py-16 text-center" role="status">
            <span class="flex size-16 items-center justify-center rounded-full bg-brand text-white">
                <x-icons.check class="size-7" />
            </span>
            <p class="text-[28px] leading-[1.2] font-medium tracking-[-0.03em] text-ink">{{ __('Message sent') }}</p>
            <p class="max-w-[420px] text-base leading-[1.4] tracking-[-0.02em] text-muted">{{ __('Thank you! We will reply within one business day.') }}</p>
            <button type="button" wire:click="$set('submitted', false)" class="mt-2 cursor-pointer text-base text-brand transition hover:text-brand/80">{{ __('Write another message') }}</button>
        </div>
    @else
        <form wire:submit="submit" class="grid grid-cols-1 gap-6 md:grid-cols-2 md:gap-x-4" novalidate>
            <x-site.form.field :label="__('Full name')" for="contact-name" error="name" required>
                <x-site.form.input id="contact-name" wire:model="name" autocomplete="name" :placeholder="__('Your full name')" tone="white" :invalid="$errors->has('name')" />
            </x-site.form.field>

            <x-site.form.field :label="__('Phone')" for="contact-phone" error="phone" required>
                <x-site.form.input id="contact-phone" type="tel" wire:model="phone" autocomplete="tel" placeholder="+998 __ ___ __ __" tone="white" :invalid="$errors->has('phone')" />
            </x-site.form.field>

            <x-site.form.field :label="__('Email')" for="contact-email" error="email">
                <x-site.form.input id="contact-email" type="email" wire:model="email" autocomplete="email" placeholder="name@company.com" tone="white" :invalid="$errors->has('email')" />
            </x-site.form.field>

            <x-site.form.field :label="__('Topic')" for="contact-topic" error="topic" required>
                <x-site.form.select id="contact-topic" wire:model="topic" tone="white" :invalid="$errors->has('topic')">
                    @foreach (ContactTopic::cases() as $option)
                        <option value="{{ $option->value }}">{{ $option->getLabel() }}</option>
                    @endforeach
                </x-site.form.select>
            </x-site.form.field>

            <x-site.form.field :label="__('Message')" for="contact-message" error="message" required class="md:col-span-2">
                <x-site.form.textarea id="contact-message" wire:model="message" :placeholder="__('How can we help?')" tone="white" :invalid="$errors->has('message')" />
            </x-site.form.field>

            <div class="flex flex-col gap-2 md:col-span-2">
                <label class="flex cursor-pointer items-start gap-3 text-sm leading-[1.4] tracking-[-0.02em] text-muted">
                    <input type="checkbox" wire:model="consent" class="mt-0.5 size-[18px] shrink-0 cursor-pointer rounded accent-brand">
                    <x-site.privacy-text :text="__('I agree to the processing of my personal data in accordance with the [Privacy policy]')" />
                </label>
                @error('consent')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <x-site.form.spam-protection class="md:col-span-2" />

            @error('form')
                <p class="text-sm text-red-600 md:col-span-2">{{ $message }}</p>
            @enderror

            <x-site.button type="submit" icon="arrow-right-small" class="h-[62px] w-full md:col-span-2" wire:loading.attr="disabled" wire:target="submit">
                <span wire:loading.remove wire:target="submit">{{ __('Send message') }}</span>
                <span wire:loading wire:target="submit">{{ __('Sending…') }}</span>
            </x-site.button>
        </form>
    @endif
</div>
