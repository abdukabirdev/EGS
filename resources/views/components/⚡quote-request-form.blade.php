<?php

use App\Enums\CargoType;
use App\Enums\QuoteRequestSource;
use App\Livewire\Concerns\HandlesSiteForms;
use App\Models\QuoteRequest;
use App\Models\Solution;
use App\Notifications\QuoteRequestReceived;
use App\Support\Countries;
use Illuminate\Support\Number;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component
{
    use HandlesSiteForms;

    /**
     * 1 — route and cargo, 2 — contact details.
     */
    public int $step = 1;

    public string $originCountry = '';

    public string $originCity = '';

    public string $destinationCountry = '';

    public string $destinationCity = '';

    public string $cargoType = '';

    public string $cargoName = '';

    public string $weight = '';

    public string $places = '';

    public string $comment = '';

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $company = '';

    public bool $consent = false;

    /**
     * The service chosen on its page ("Use this service"), if any.
     */
    #[Locked]
    public ?int $solutionId = null;

    /**
     * The number of the request once it was sent.
     */
    #[Locked]
    public ?string $requestNumber = null;

    #[Locked]
    public string $requesterName = '';

    /**
     * Pre-fill the form from the link that opened it: a route ("?from=China&to=Uzbekistan") or a service ("?service=road-freight").
     */
    public function mount(?string $from = null, ?string $to = null, ?string $service = null): void
    {
        $this->originCountry = Countries::code($from) ?? '';
        $this->destinationCountry = Countries::code($to) ?? '';
        $this->solutionId = filled($service) ? Solution::query()->where('slug', $service)->where('is_active', true)->value('id') : null;
    }

    /**
     * @return array<string, string>
     */
    #[Computed]
    public function countries(): array
    {
        return Countries::options();
    }

    /**
     * @return array<string, mixed>
     */
    protected function routeRules(): array
    {
        return [
            'originCountry' => ['required', Rule::in(array_keys($this->countries))],
            'originCity' => ['required', 'string', 'max:120'],
            'destinationCountry' => ['required', Rule::in(array_keys($this->countries))],
            'destinationCity' => ['required', 'string', 'max:120'],
            'cargoType' => ['required', Rule::enum(CargoType::class)],
            'cargoName' => ['required', 'string', 'max:160'],
            'weight' => ['required', 'numeric', 'min:0.1', 'max:10000000'],
            'places' => ['required', 'integer', 'min:1', 'max:100000'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function contactRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:40', 'regex:/^[\d\s()+\-]{6,}$/'],
            'email' => ['required', 'email', 'max:160'],
            'company' => ['required', 'string', 'max:160'],
            'consent' => ['accepted'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [...$this->routeRules(), ...$this->contactRules()];
    }

    public function next(): void
    {
        $this->validate($this->routeRules());

        $this->step = 2;
    }

    public function back(): void
    {
        $this->resetValidation();
        $this->step = 1;
    }

    public function submit(): void
    {
        $this->validate($this->routeRules());
        $validated = $this->validate();

        if (! $this->attemptSubmission('quote-request')) {
            return;
        }

        $quoteRequest = QuoteRequest::query()->create([
            'source' => QuoteRequestSource::QuotePage,
            'solution_id' => $this->solutionId,
            'origin_country' => Countries::name($validated['originCountry'], 'en'),
            'origin_city' => $validated['originCity'],
            'destination_country' => Countries::name($validated['destinationCountry'], 'en'),
            'destination_city' => $validated['destinationCity'],
            'cargo_type' => $validated['cargoType'],
            'cargo_name' => $validated['cargoName'],
            'weight' => $validated['weight'],
            'places' => (int) $validated['places'],
            'comment' => $validated['comment'] ?: null,
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'],
            'company' => $validated['company'],
            'locale' => app()->getLocale(),
            'ip_address' => request()->ip(),
        ]);

        $this->notifyStaff(new QuoteRequestReceived($quoteRequest));
        $this->dispatch('lead-submitted', form: 'quote_request');

        $this->requestNumber = $quoteRequest->number();
        $this->requesterName = $validated['name'];
        $this->reset([
            'step', 'originCountry', 'originCity', 'destinationCountry', 'destinationCity', 'cargoType', 'cargoName',
            'weight', 'places', 'comment', 'name', 'phone', 'email', 'company', 'consent',
        ]);
    }

    /**
     * The route and cargo of step 1 in one line, e.g. "Guangzhou, China → Tashkent, Uzbekistan · Spare parts · 1 200 kg · 8 places".
     */
    public function summary(): string
    {
        $place = fn (string $city, string $country): string => collect([$city, $this->countries[$country] ?? null])->filter()->implode(', ');

        return collect([
            $place($this->originCity, $this->originCountry).' → '.$place($this->destinationCity, $this->destinationCountry),
            $this->cargoName,
            is_numeric($this->weight) ? __(':weight kg', ['weight' => Number::format((float) $this->weight, locale: app()->getLocale())]) : null,
            is_numeric($this->places) ? trans_choice(':count place|:count places', (int) $this->places) : null,
        ])->filter()->implode(' · ');
    }
};
?>

@php
    $contacts = \App\Models\Setting::group('contacts');
@endphp

<div>
    @if ($requestNumber)
        {{-- Success --}}
        <div class="flex flex-col items-center gap-6 rounded-2xl bg-mist px-6 py-12 text-center md:px-12 md:py-14" role="status">
            <span class="flex size-[72px] items-center justify-center rounded-full bg-brand text-white">
                <x-icons.check class="size-8" />
            </span>
            <div class="flex flex-col gap-3">
                <p class="text-[32px] leading-[1.2] font-medium tracking-[-0.04em] text-ink">{{ __('Request sent') }}</p>
                <p class="mx-auto max-w-[400px] text-base leading-[1.4] tracking-[-0.02em] text-muted">{{ __('Thank you, :name! Your manager will contact you within 2 working hours with a fixed quote.', ['name' => $requesterName]) }}</p>
            </div>
            <p class="inline-flex items-center gap-2 rounded-md border border-line bg-white px-3 py-2 font-mono text-xs leading-none uppercase">
                <span class="text-muted">{{ __('Request no.') }}</span>
                <span class="text-ink">{{ $requestNumber }}</span>
            </p>
            <div class="flex w-full max-w-[432px] flex-col gap-3">
                @if (filled($contacts['telegram'] ?? null))
                    <x-site.button :href="$contacts['telegram']" target="_blank" rel="noopener" class="h-[58px]">
                        <x-icons.telegram class="size-[18px]" />
                        {{ __('Message us on Telegram') }}
                    </x-site.button>
                @endif
                {{-- The success card is light grey, so the white button gets a rim (the `white` variant is for dark backgrounds). --}}
                <x-site.button :href="localized_route('home')" variant="outline" class="h-[58px]">{{ __('Back to home') }}</x-site.button>
            </div>
        </div>
    @else
        <div class="flex flex-col gap-8 rounded-2xl bg-mist p-5 md:p-10">
            {{-- Stepper --}}
            <div class="flex items-center gap-3 md:gap-4">
                <div class="flex shrink-0 items-center gap-3">
                    <span @class([
                        'flex size-8 items-center justify-center rounded-full font-mono text-sm leading-none',
                        'bg-brand text-white',
                    ])>
                        @if ($step > 1)
                            <x-icons.check class="size-4" />
                        @else
                            1
                        @endif
                    </span>
                    <span class="text-base leading-[1.4] tracking-[-0.02em] text-ink max-md:hidden">{{ __('Route & cargo') }}</span>
                </div>
                <span @class(['h-0.5 flex-1 rounded-full', 'bg-brand' => $step > 1, 'bg-line' => $step === 1])></span>
                <div class="flex shrink-0 items-center gap-3">
                    <span @class([
                        'flex size-8 items-center justify-center rounded-full font-mono text-sm leading-none',
                        'bg-brand text-white' => $step === 2,
                        'border border-line bg-white text-muted' => $step === 1,
                    ])>2</span>
                    <span @class(['text-base leading-[1.4] tracking-[-0.02em] max-md:hidden', 'text-ink' => $step === 2, 'text-muted' => $step === 1])>{{ __('Contact details') }}</span>
                </div>
                <span class="ml-auto shrink-0 font-mono text-xs leading-none text-muted uppercase md:ml-4">{{ __('Step :step of 2', ['step' => $step]) }}</span>
            </div>

            @if ($step === 1)
                <form wire:submit="next" class="flex flex-col gap-8" novalidate>
                    <div class="flex flex-col gap-2">
                        <h2 class="text-2xl leading-[1.2] font-medium tracking-[-0.03em] text-ink md:text-[32px]">{{ __('Where and what are we shipping?') }}</h2>
                        <p class="text-base leading-[1.4] tracking-[-0.02em] text-muted">{{ __('Approximate values are fine — your manager will confirm the details.') }}</p>
                    </div>

                    <fieldset class="flex flex-col gap-6">
                        <legend class="mb-6 flex w-full items-center gap-3 font-mono text-xs leading-none text-muted uppercase">{{ __('Route') }}<span class="h-px flex-1 bg-line"></span></legend>
                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2 md:gap-x-4">
                            <x-site.form.field :label="__('Country of departure')" for="quote-origin-country" error="originCountry" required>
                                <x-site.form.select id="quote-origin-country" wire:model="originCountry" tone="white" :invalid="$errors->has('originCountry')">
                                    <option value="">{{ __('Select country') }}</option>
                                    @foreach ($this->countries as $code => $country)
                                        <option value="{{ $code }}">{{ $country }}</option>
                                    @endforeach
                                </x-site.form.select>
                            </x-site.form.field>
                            <x-site.form.field :label="__('City of departure')" for="quote-origin-city" error="originCity" required>
                                <x-site.form.input id="quote-origin-city" wire:model="originCity" autocomplete="off" :placeholder="__('Enter city')" tone="white" :invalid="$errors->has('originCity')" />
                            </x-site.form.field>
                            <x-site.form.field :label="__('Country of destination')" for="quote-destination-country" error="destinationCountry" required>
                                <x-site.form.select id="quote-destination-country" wire:model="destinationCountry" tone="white" :invalid="$errors->has('destinationCountry')">
                                    <option value="">{{ __('Select country') }}</option>
                                    @foreach ($this->countries as $code => $country)
                                        <option value="{{ $code }}">{{ $country }}</option>
                                    @endforeach
                                </x-site.form.select>
                            </x-site.form.field>
                            <x-site.form.field :label="__('City of destination')" for="quote-destination-city" error="destinationCity" required>
                                <x-site.form.input id="quote-destination-city" wire:model="destinationCity" autocomplete="off" :placeholder="__('Enter city')" tone="white" :invalid="$errors->has('destinationCity')" />
                            </x-site.form.field>
                        </div>
                    </fieldset>

                    <fieldset class="flex flex-col gap-6">
                        <legend class="mb-6 flex w-full items-center gap-3 font-mono text-xs leading-none text-muted uppercase">{{ __('Cargo') }}<span class="h-px flex-1 bg-line"></span></legend>
                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2 md:gap-x-4">
                            <x-site.form.field :label="__('Cargo type')" for="quote-cargo-type" error="cargoType" required>
                                <x-site.form.select id="quote-cargo-type" wire:model="cargoType" tone="white" :invalid="$errors->has('cargoType')">
                                    <option value="">{{ __('Select cargo type') }}</option>
                                    @foreach (CargoType::cases() as $type)
                                        <option value="{{ $type->value }}">{{ $type->getLabel() }}</option>
                                    @endforeach
                                </x-site.form.select>
                            </x-site.form.field>
                            <x-site.form.field :label="__('Cargo name')" for="quote-cargo-name" error="cargoName" required>
                                <x-site.form.input id="quote-cargo-name" wire:model="cargoName" :placeholder="__('e.g. Spare parts, textiles')" tone="white" :invalid="$errors->has('cargoName')" />
                            </x-site.form.field>
                            <x-site.form.field :label="__('Weight, kg')" for="quote-weight" error="weight" required>
                                <x-site.form.input id="quote-weight" type="number" inputmode="decimal" min="0" step="any" wire:model="weight" placeholder="0" tone="white" :invalid="$errors->has('weight')" />
                            </x-site.form.field>
                            <x-site.form.field :label="__('Number of places')" for="quote-places" error="places" required>
                                <x-site.form.input id="quote-places" type="number" inputmode="numeric" min="1" step="1" wire:model="places" placeholder="0" tone="white" :invalid="$errors->has('places')" />
                            </x-site.form.field>
                            <x-site.form.field :label="__('Comment (optional)')" for="quote-comment" error="comment" class="md:col-span-2">
                                <x-site.form.textarea id="quote-comment" wire:model="comment" :placeholder="__('Dimensions, desired dates, special requirements…')" tone="white" :invalid="$errors->has('comment')" />
                            </x-site.form.field>
                        </div>
                    </fieldset>

                    <div class="flex flex-col-reverse gap-4 md:flex-row md:items-center md:justify-between">
                        <p class="flex items-center gap-2 text-sm leading-[1.4] tracking-[-0.02em] text-muted"><x-icons.lock class="size-4 shrink-0" />{{ __('Your data is used only to prepare the quote') }}</p>
                        {{-- The Uzbek label does not fit one line of a phone, so there it may wrap. --}}
                        <x-site.button type="submit" icon="arrow-right-small" class="min-h-[58px] max-md:py-3 max-md:leading-[1.3] max-md:whitespace-normal max-md:text-center" wire:loading.attr="disabled" wire:target="next">{{ __('Next: contact details') }}</x-site.button>
                    </div>
                </form>
            @else
                <form wire:submit="submit" class="flex flex-col gap-8" novalidate>
                    <div class="flex items-center justify-between gap-4 rounded-xl bg-white px-5 py-4">
                        <div class="flex min-w-0 flex-col gap-1.5">
                            <p class="font-mono text-xs leading-none text-muted uppercase">{{ __('Your shipment') }}</p>
                            <p class="text-sm leading-[1.4] tracking-[-0.02em] text-ink md:text-base">{{ $this->summary() }}</p>
                        </div>
                        <button type="button" wire:click="back" class="shrink-0 cursor-pointer text-base text-brand transition hover:text-brand/75">{{ __('Edit') }}</button>
                    </div>

                    <div class="flex flex-col gap-2">
                        <h2 class="text-2xl leading-[1.2] font-medium tracking-[-0.03em] text-ink md:text-[32px]">{{ __('How can we reach you?') }}</h2>
                        <p class="text-base leading-[1.4] tracking-[-0.02em] text-muted">{{ __('We will send the quote and call only about this shipment.') }}</p>
                    </div>

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2 md:gap-x-4">
                        <x-site.form.field :label="__('Full name')" for="quote-name" error="name" required>
                            <x-site.form.input id="quote-name" wire:model="name" autocomplete="name" :placeholder="__('Your full name')" tone="white" :invalid="$errors->has('name')" />
                        </x-site.form.field>
                        <x-site.form.field :label="__('Phone')" for="quote-phone" error="phone" required>
                            <x-site.form.input id="quote-phone" type="tel" wire:model="phone" autocomplete="tel" placeholder="+998 __ ___ __ __" tone="white" :invalid="$errors->has('phone')" />
                        </x-site.form.field>
                        <x-site.form.field :label="__('Email')" for="quote-email" error="email" required>
                            <x-site.form.input id="quote-email" type="email" wire:model="email" autocomplete="email" placeholder="name@company.com" tone="white" :invalid="$errors->has('email')" />
                        </x-site.form.field>
                        <x-site.form.field :label="__('Company name')" for="quote-company" error="company" required>
                            <x-site.form.input id="quote-company" wire:model="company" autocomplete="organization" :placeholder="__('Company')" tone="white" :invalid="$errors->has('company')" />
                        </x-site.form.field>
                    </div>

                    <div class="flex flex-col gap-2">
                        <label class="flex cursor-pointer items-start gap-3 text-sm leading-[1.4] tracking-[-0.02em] text-muted">
                            <input type="checkbox" wire:model="consent" class="mt-0.5 size-[18px] shrink-0 cursor-pointer rounded accent-brand">
                            <x-site.privacy-text :text="__('I agree to the processing of my personal data in accordance with the [Privacy policy]')" />
                        </label>
                        @error('consent')
                            <p class="text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <x-site.form.spam-protection />

                    @error('form')
                        <p class="text-sm text-red-600">{{ $message }}</p>
                    @enderror

                    <div class="flex items-center justify-between gap-4">
                        <x-site.button wire:click="back" variant="outline" class="h-[58px]">
                            <x-icons.arrow-left class="size-[18px]" />
                            {{ __('Back') }}
                        </x-site.button>
                        <x-site.button type="submit" icon="arrow-right-small" class="h-[58px]" wire:loading.attr="disabled" wire:target="submit">
                            <span wire:loading.remove wire:target="submit">{{ __('Send request') }}</span>
                            <span wire:loading wire:target="submit">{{ __('Sending…') }}</span>
                        </x-site.button>
                    </div>
                </form>
            @endif
        </div>
    @endif
</div>
