@use('App\Support\ContentComparison')

{{-- The content comparison mode: texts that match the original content turn green, texts edited in the admin panel turn red. --}}
@php
    $entries = collect(ContentComparison::entries())
        ->map(fn (array $entry): array => [
            'text' => html_entity_decode(strip_tags($entry['text'])),
            'original' => $entry['original'] === null ? null : html_entity_decode(strip_tags($entry['original'])),
            'changed' => $entry['changed'],
            'interface' => $entry['interface'],
        ])
        ->values();
@endphp

<script type="application/json" id="content-comparison">@json($entries)</script>

<style>
    [data-compare='same'] {
        outline: 2px solid #16a34a !important;
        outline-offset: 2px;
        background-color: rgb(22 163 74 / 0.14) !important;
    }

    [data-compare='changed'] {
        outline: 2px solid #dc2626 !important;
        outline-offset: 2px;
        background-color: rgb(220 38 38 / 0.18) !important;
    }
</style>

<div data-compare-panel class="fixed bottom-4 left-4 z-[9999] max-w-[calc(100vw-2rem)] rounded-lg bg-white p-4 font-sans text-sm text-neutral-900 shadow-2xl ring-1 ring-black/10">
    <p class="font-semibold">Сравнение текстов ({{ mb_strtoupper(app()->getLocale()) }})</p>
    <p class="mt-2 flex items-center gap-2"><span class="size-3 rounded-sm bg-green-600"></span> совпадает с исходником — <b data-compare-count="same">0</b></p>
    <p class="mt-1 flex items-center gap-2"><span class="size-3 rounded-sm bg-red-600"></span> изменено в админке — <b data-compare-count="changed">0</b></p>
    <p class="mt-2 text-xs text-neutral-500">Наведите на красный текст, чтобы увидеть исходный.</p>
    <a href="{{ request()->fullUrlWithQuery(['compare' => 0]) }}" class="mt-2 inline-block text-xs underline">Выключить</a>
</div>
