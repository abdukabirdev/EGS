{{-- A translated sentence whose [bracketed] part links to the privacy policy; the link opens in a new tab so a form keeps what was typed. --}}
@props(['text'])

<span {{ $attributes }}>{!! preg_replace(
    '/\[(.+?)\]/u',
    '<a href="'.e(localized_route('privacy')).'" target="_blank" class="text-brand underline-offset-2 hover:underline">$1</a>',
    e($text),
) !!}</span>
