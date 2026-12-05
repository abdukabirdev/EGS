{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach ($entries as $entry)
@foreach ($entry['urls'] as $url)
    <url>
        <loc>{{ $url }}</loc>
@foreach ($entry['urls'] as $locale => $alternate)
        <xhtml:link rel="alternate" hreflang="{{ $locale }}" href="{{ $alternate }}" />
@endforeach
        <xhtml:link rel="alternate" hreflang="x-default" href="{{ $entry['urls'][$defaultLocale] ?? reset($entry['urls']) }}" />
@if ($entry['updated_at'])
        <lastmod>{{ $entry['updated_at']->toAtomString() }}</lastmod>
@endif
    </url>
@endforeach
@endforeach
</urlset>
