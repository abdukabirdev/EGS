<?php

use App\Enums\CargoType;
use App\Enums\QuoteRequestSource;
use App\Livewire\Concerns\HandlesSiteForms;
use App\Models\QuoteRequest;
use App\Models\Solution;
use App\Notifications\QuoteRequestReceived;
use App\Support\Countries;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component
{
    use HandlesSiteForms;

    /**
     * The service whose page shows the form.
     */
    #[Locked]
    public int $solutionId;

    public string $from = '';

    public string $to = '';

    public string $cargoType = '';

    public string $weight = '';

    public string $phone = '';

    public bool $submitted = false;

    public function mount(Solution $solution): void
    {
        $this->solutionId = $solution->id;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'from' => ['required', 'string', 'max:160'],
            'to' => ['required', 'string', 'max:160'],
            'cargoType' => ['required', Rule::enum(CargoType::class)],
            'weight' => ['required', 'numeric', 'min:0.1', 'max:10000000'],
            'phone' => ['required', 'string', 'max:40', 'regex:/^[\d\s()+\-]{6,}$/'],
        ];
    }

    public function submit(): void
    {
        $validated = $this->validate();

        if (! $this->attemptSubmission('quote-request')) {
            return;
        }

        $quoteRequest = QuoteRequest::query()->create([
            'source' => QuoteRequestSource::ServicePage,
            'solution_id' => $this->solutionId,
            'origin_country' => $validated['from'],
            'destination_country' => $validated['to'],
            'cargo_type' => $validated['cargoType'],
            'weight' => $validated['weight'],
            'phone' => $validated['phone'],
            'locale' => app()->getLocale(),
            'ip_address' => request()->ip(),
        ]);

        $this->notifyStaff(new QuoteRequestReceived($quoteRequest));
        $this->dispatch('lead-submitted', form: 'quick_quote');

        $this->reset(['from', 'to', 'cargoType', 'weight', 'phone']);
        $this->submitted = true;
    }
};
?>

<div class="rounded-2xl bg-white p-6 text-ink md:p-8">
    @if ($submitted)
        <div class="flex min-h-[380px] flex-col items-center justify-center gap-4 text-center" role="status">
            <span class="flex size-16 items-center justify-center rounded-full bg-brand text-white">
                <x-icons.check class="size-7" />
            </span>
            <p class="text-[28px] leading-[1.2] font-medium tracking-[-0.03em]">{{ __('Request sent') }}</p>
            <p class="max-w-[360px] text-base leading-[1.4] tracking-[-0.02em] text-muted">{{ __('Your manager will call you back within 2 working hours with a fixed price.') }}</p>
            <button type="button" wire:click="$set('submitted', false)" class="mt-2 cursor-pointer text-base text-brand transition hover:text-brand/80">{{ __('Send another request') }}</button>
        </div>
    @else
        <form wire:submit="submit" class="grid grid-cols-1 gap-5 md:grid-cols-2 md:gap-x-4" novalidate>
            <datalist id="quick-quote-countries">
                @foreach (Countries::options() as $country)
                    <option value="{{ $country }}"></option>
                @endforeach
            </datalist>

            <x-site.form.field :label="__('From')" for="quick-quote-from" error="from" required>
                <div class="relative">
                    <x-site.form.input id="quick-quote-from" wire:model="from" list="quick-quote-countries" autocomplete="off" :placeholder="__('Country, city')" :invalid="$errors->has('from')" class="pr-11" />
                    <x-icons.chevron-down class="pointer-events-none absolute top-1/2 right-4 size-4 -translate-y-1/2 text-muted" />
                </div>
            </x-site.form.field>

            <x-site.form.field :label="__('To')" for="quick-quote-to" error="to" required>
                <div class="relative">
                    <x-site.form.input id="quick-quote-to" wire:model="to" list="quick-quote-countries" autocomplete="off" :placeholder="__('Country, city')" :invalid="$errors->has('to')" class="pr-11" />
                    <x-icons.chevron-down class="pointer-events-none absolute top-1/2 right-4 size-4 -translate-y-1/2 text-muted" />
                </div>
            </x-site.form.field>

            <x-site.form.field :label="__('Cargo type')" for="quick-quote-cargo-type" error="cargoType" required>
                <x-site.form.select id="quick-quote-cargo-type" wire:model="cargoType" :invalid="$errors->has('cargoType')">
                    <option value="">{{ __('Select') }}</option>
                    @foreach (CargoType::cases() as $type)
                        <option value="{{ $type->value }}">{{ $type->getLabel() }}</option>
                    @endforeach
                </x-site.form.select>
            </x-site.form.field>

            <x-site.form.field :label="__('Weight, kg')" for="quick-quote-weight" error="weight" required>
                <x-site.form.input id="quick-quote-weight" type="number" inputmode="decimal" min="0" step="any" wire:model="weight" placeholder="0" :invalid="$errors->has('weight')" />
            </x-site.form.field>

            <x-site.form.field :label="__('Phone')" for="quick-quote-phone" error="phone" required class="md:col-span-2">
                <x-site.form.input id="quick-quote-phone" type="tel" wire:model="phone" autocomplete="tel" placeholder="+998 __ ___ __ __" :invalid="$errors->has('phone')" />
            </x-site.form.field>

            <x-site.form.spam-protection class="md:col-span-2" />

            @error('form')
                <p class="text-sm text-red-600 md:col-span-2">{{ $message }}</p>
            @enderror

            <div class="flex flex-col gap-4 md:col-span-2">
                <x-site.button type="submit" icon="arrow-right-small" class="h-[62px] w-full" wire:loading.attr="disabled" wire:target="submit">
                    <span wire:loading.remove wire:target="submit">{{ __('Get a quote') }}</span>
                    <span wire:loading wire:target="submit">{{ __('Sending…') }}</span>
                </x-site.button>
                <x-site.privacy-text :text="__('By sending the form you agree to the [Privacy policy].')" class="text-[13px] leading-[1.4] text-muted" />
            </div>
        </form>
    @endif
</div>
