{{-- The spam protection of a public form (see HandlesSiteForms): a honeypot field hidden from people and, when its keys are set, the Turnstile captcha. --}}
@use('App\Support\Turnstile')

<div class="absolute -left-[9999px] size-px overflow-hidden" aria-hidden="true">
    <label>
        Website
        <input type="text" wire:model="website" tabindex="-1" autocomplete="off">
    </label>
</div>

@if (Turnstile::enabled())
    <div {{ $attributes->class('flex flex-col gap-2') }}>
        <div wire:ignore x-data="captcha(@js(Turnstile::siteKey()), @js(Turnstile::language()))" class="min-h-[65px]"></div>

        @error('captchaToken')
            <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
        @enderror
    </div>
@endif
