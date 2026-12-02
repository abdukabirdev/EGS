{{--
    Questions and answers: the heading with a contact button on the left (sticky on desktop), the questions on the right.
    One answer is open at a time, the first one to begin with; the answers stay in the page for search engines and AI assistants.
    `items` is a list of ['question' => ..., 'answer' => ...]; `id` keeps the answer ids unique on the page.
--}}
@use('App\Support\Headline')

@props(['heading' => null, 'text' => null, 'items' => [], 'id' => 'faq', 'background' => 'bg-mist', 'cardBackground' => 'bg-white'])

@if (filled($items))
    <section {{ $attributes->class([$background, 'py-16 md:py-20 lg:py-32']) }}>
        <div class="container-page flex flex-col gap-10 md:gap-12 lg:flex-row lg:items-start lg:justify-between lg:gap-10">
            <div class="flex flex-col items-start gap-6 lg:sticky lg:top-32 lg:w-[455px]">
                <x-site.section-label>{{ __('FAQ') }}</x-site.section-label>
                @if (filled($heading))
                    <h2 class="text-4xl leading-[1.12] font-medium tracking-[-0.04em] text-ink md:text-6xl lg:text-[64px] lg:leading-[1.2]">{{ Headline::html($heading) }}</h2>
                @endif
                @if (filled($text))
                    <p class="text-base leading-[1.4] tracking-[-0.02em] text-muted md:text-lg md:leading-[1.3]">{{ $text }}</p>
                @endif
                <x-site.button :href="localized_route('contacts')" class="mt-2">{{ __('Contact us') }}</x-site.button>
            </div>

            <div x-data="{ open: 0 }" class="flex flex-col gap-3 lg:w-[881px] lg:max-w-[64%]">
                @foreach ($items as $item)
                    <div wire:key="{{ $id }}-{{ $loop->index }}" @class([$cardBackground, 'rounded-2xl px-5 py-5 md:px-8 md:py-7'])>
                        <h3>
                            <button
                                type="button"
                                class="flex w-full cursor-pointer items-center justify-between gap-6 text-left text-lg leading-[1.2] tracking-[-0.02em] text-ink md:text-2xl"
                                x-on:click="open = open === {{ $loop->index }} ? null : {{ $loop->index }}"
                                x-bind:aria-expanded="(open === {{ $loop->index }}).toString()"
                                aria-controls="{{ $id }}-answer-{{ $loop->index }}"
                            >
                                <span>{{ $item['question'] }}</span>
                                <span
                                    class="flex size-10 shrink-0 items-center justify-center rounded-full transition-colors"
                                    x-bind:class="open === {{ $loop->index }} ? 'bg-brand text-white' : 'bg-mist text-ink'"
                                >
                                    <x-icons.minus x-show="open === {{ $loop->index }}" class="size-5" />
                                    <x-icons.plus x-show="open !== {{ $loop->index }}" x-cloak class="size-4" />
                                </span>
                            </button>
                        </h3>
                        <div id="{{ $id }}-answer-{{ $loop->index }}" x-show="open === {{ $loop->index }}" x-collapse @if (! $loop->first) x-cloak @endif>
                            <p class="max-w-[720px] pt-4 text-base leading-[1.55] tracking-[-0.02em] text-muted md:text-lg">{{ $item['answer'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endif
