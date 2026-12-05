{{-- A photo with smaller WebP copies in its srcset (App\Support\ResponsiveImage), so phones download a small file.
     `sizes` says how wide the photo is shown; a lazy photo without it lets the browser measure it ("auto"). --}}
@props(['src', 'sizes' => null])

@php
    $srcset = \App\Support\ResponsiveImage::srcset($src);
    $sizes ??= $attributes->get('loading') === 'lazy' ? 'auto, 100vw' : '100vw';
@endphp

<img src="{{ $src }}" @if ($srcset) srcset="{{ $srcset }}" sizes="{{ $sizes }}" @endif {{ $attributes }}>
