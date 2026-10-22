<?php

use App\Models\QuoteRequest;
use App\Models\Solution;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    /**
     * How many requests one visitor may send within the decay window.
     */
    public const int MAX_ATTEMPTS = 5;

    public const int DECAY_SECONDS = 600;

    public string $name = '';

    public string $company = '';

    public string $email = '';

    public string $phone = '';

    public string $origin = '';

    public string $destination = '';

    public ?int $solutionId = null;

    public string $cargoDetails = '';

    public bool $submitted = false;

    /**
     * @return Collection<int, Solution>
     */
    #[Computed]
    public function solutions(): Collection
    {
        return Solution::query()->visible()->get();
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'company' => ['nullable', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:160'],
            'phone' => ['required', 'string', 'max:40', 'regex:/^[\d\s()+\-]{6,}$/'],
            'origin' => ['required', 'string', 'max:160'],
            'destination' => ['required', 'string', 'max:160'],
            'solutionId' => ['nullable', 'integer', Rule::exists(Solution::class, 'id')->where('is_active', true)],
            'cargoDetails' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'required' => __('Please fill in this field.'),
            'email' => __('Please enter a valid email address.'),
            'phone.regex' => __('Please enter a valid phone number.'),
            'max' => __('This value is too long.'),
            'solutionId.exists' => __('Please choose a service from the list.'),
        ];
    }

    public function submit(): void
    {
        $rateLimitKey = 'quote-request:'.request()->ip();

        if (RateLimiter::tooManyAttempts($rateLimitKey, self::MAX_ATTEMPTS)) {
            $this->addError('form', __('Too many requests. Please try again in a few minutes.'));

            return;
        }

        $validated = $this->validate();

        RateLimiter::hit($rateLimitKey, self::DECAY_SECONDS);

        QuoteRequest::query()->create([
            'name' => $validated['name'],
            'company' => $validated['company'] ?: null,
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'origin' => $validated['origin'],
            'destination' => $validated['destination'],
            'solution_id' => $validated['solutionId'],
            'cargo_details' => $validated['cargoDetails'] ?: null,
            'locale' => app()->getLocale(),
            'ip_address' => request()->ip(),
        ]);

        $this->reset(['name', 'company', 'email', 'phone', 'origin', 'destination', 'solutionId', 'cargoDetails']);
        $this->submitted = true;
    }

    public function startOver(): void
    {
        $this->submitted = false;
        $this->resetValidation();
    }
};
?>

<div
    x-data="{ open: false }"
    x-on:open-quote-request.window="open = true; if ($wire.submitted) { $wire.startOver() }"
    x-on:keydown.escape.window="open = false"
>
    <div
        x-cloak
        x-show="open"
        x-transition.opacity.duration.200ms
        class="fixed inset-0 z-50 flex items-end justify-center bg-black/60 p-0 md:items-center md:p-6"
        x-on:click.self="open = false"
    >
        <div
            x-show="open"
            x-transition.duration.200ms
            x-trap.noscroll="open"
            class="relative max-h-[95svh] w-full max-w-2xl overflow-y-auto rounded-t-2xl bg-white p-6 shadow-2xl md:rounded-2xl md:p-10"
            role="dialog"
            aria-modal="true"
            aria-labelledby="quote-request-title"
        >
            <button
                type="button"
                class="absolute top-4 right-4 flex size-10 cursor-pointer items-center justify-center rounded-full bg-mist text-ink transition hover:bg-line md:top-6 md:right-6"
                x-on:click="open = false"
                aria-label="{{ __('Close') }}"
            >
                <x-icons.close class="size-5" />
            </button>

            @if ($submitted)
                <div class="py-10 text-center">
                    <div class="mx-auto flex size-16 items-center justify-center rounded-full bg-brand-soft text-brand">
                        <svg class="size-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>
                    </div>
                    <h2 id="quote-request-title" class="mt-6 text-3xl tracking-tight text-ink">{{ __('Thank you!') }}</h2>
                    <p class="mt-3 text-lg text-muted">{{ __('We have received your request and will contact you shortly.') }}</p>
                    <button type="button" class="mt-8 cursor-pointer rounded-lg bg-mist px-8 py-4 text-base text-ink transition hover:bg-line" x-on:click="open = false">
                        {{ __('Close') }}
                    </button>
                </div>
            @else
                <x-site.section-label>{{ __('Request a quote') }}</x-site.section-label>
                <h2 id="quote-request-title" class="mt-4 pr-12 text-3xl leading-tight tracking-tight text-ink md:text-4xl">{{ __('Tell us about your cargo') }}</h2>
                <p class="mt-3 text-base text-muted">{{ __('We will estimate the cost and get back to you within one business day.') }}</p>

                <form wire:submit="submit" class="mt-8 grid gap-5 md:grid-cols-2" novalidate>
                    @php
                        $fields = [
                            ['model' => 'name', 'label' => __('Your name'), 'type' => 'text', 'autocomplete' => 'name', 'required' => true],
                            ['model' => 'company', 'label' => __('Company'), 'type' => 'text', 'autocomplete' => 'organization', 'required' => false],
                            ['model' => 'email', 'label' => __('Email'), 'type' => 'email', 'autocomplete' => 'email', 'required' => true],
                            ['model' => 'phone', 'label' => __('Phone'), 'type' => 'tel', 'autocomplete' => 'tel', 'required' => true],
                            ['model' => 'origin', 'label' => __('From (city, country)'), 'type' => 'text', 'autocomplete' => 'off', 'required' => true],
                            ['model' => 'destination', 'label' => __('To (city, country)'), 'type' => 'text', 'autocomplete' => 'off', 'required' => true],
                        ];
                    @endphp

                    @foreach ($fields as $field)
                        <div wire:key="quote-field-{{ $field['model'] }}">
                            <label for="quote-{{ $field['model'] }}" class="text-sm text-ink">
                                {{ $field['label'] }}@if ($field['required'])<span class="text-brand"> *</span>@endif
                            </label>
                            <input
                                id="quote-{{ $field['model'] }}"
                                type="{{ $field['type'] }}"
                                wire:model="{{ $field['model'] }}"
                                autocomplete="{{ $field['autocomplete'] }}"
                                @class([
                                    'mt-2 w-full rounded-lg border bg-white px-4 py-3 text-base text-ink outline-none transition focus:border-brand focus:ring-2 focus:ring-brand/20',
                                    'border-red-500' => $errors->has($field['model']),
                                    'border-line' => ! $errors->has($field['model']),
                                ])
                            >
                            @error($field['model'])
                                <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach

                    <div class="md:col-span-2">
                        <label for="quote-solution" class="text-sm text-ink">{{ __('Type of transport') }}</label>
                        <select
                            id="quote-solution"
                            wire:model="solutionId"
                            class="mt-2 w-full rounded-lg border border-line bg-white px-4 py-3 text-base text-ink outline-none transition focus:border-brand focus:ring-2 focus:ring-brand/20"
                        >
                            <option value="">{{ __('Not sure yet') }}</option>
                            @foreach ($this->solutions as $solution)
                                <option wire:key="quote-solution-{{ $solution->id }}" value="{{ $solution->id }}">{{ $solution->translate('title') }}</option>
                            @endforeach
                        </select>
                        @error('solutionId')
                            <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label for="quote-cargo-details" class="text-sm text-ink">{{ __('Cargo details') }}</label>
                        <textarea
                            id="quote-cargo-details"
                            wire:model="cargoDetails"
                            rows="3"
                            placeholder="{{ __('Type of goods, weight, volume, desired dates…') }}"
                            class="mt-2 w-full resize-y rounded-lg border border-line bg-white px-4 py-3 text-base text-ink outline-none transition focus:border-brand focus:ring-2 focus:ring-brand/20"
                        ></textarea>
                        @error('cargoDetails')
                            <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    @error('form')
                        <p class="text-sm text-red-600 md:col-span-2">{{ $message }}</p>
                    @enderror

                    <div class="md:col-span-2">
                        <button
                            type="submit"
                            class="inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-brand px-8 py-4 text-base text-white transition hover:bg-brand/85 disabled:opacity-60 md:w-auto"
                            wire:loading.attr="disabled"
                            wire:target="submit"
                        >
                            <span wire:loading.remove wire:target="submit">{{ __('Send request') }}</span>
                            <span wire:loading wire:target="submit">{{ __('Sending…') }}</span>
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</div>
