{{-- Site verification tags and the analytics counters set on the admin "SEO и аналитика" tab; nothing is loaded while they are empty.
     A sent form (the `lead-submitted` event of the contact, quick quote and quote request forms) is reported as a lead to both. --}}
@php
    $seo = \App\Models\Setting::group('seo');
    $ga4Id = preg_match('/^G-[A-Z0-9]+$/', (string) ($seo['ga4_id'] ?? '')) ? $seo['ga4_id'] : null;
    $metrikaId = preg_match('/^\d+$/', (string) ($seo['yandex_metrika_id'] ?? '')) ? (int) $seo['yandex_metrika_id'] : null;
@endphp

@if (filled($seo['google_site_verification'] ?? null))
    <meta name="google-site-verification" content="{{ $seo['google_site_verification'] }}">
@endif
@if (filled($seo['yandex_verification'] ?? null))
    <meta name="yandex-verification" content="{{ $seo['yandex_verification'] }}">
@endif

@if ($ga4Id)
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $ga4Id }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag() { dataLayer.push(arguments); }
        gtag('js', new Date());
        gtag('config', @js($ga4Id));
    </script>
@endif

@if ($metrikaId)
    <script>
        (function (m, e, t, r, i, k, a) {
            m[i] = m[i] || function () { (m[i].a = m[i].a || []).push(arguments); };
            m[i].l = 1 * new Date();
            k = e.createElement(t); a = e.getElementsByTagName(t)[0]; k.async = 1; k.src = r; a.parentNode.insertBefore(k, a);
        })(window, document, 'script', 'https://mc.yandex.ru/metrika/tag.js', 'ym');
        ym({{ $metrikaId }}, 'init', { clickmap: true, trackLinks: true, accurateTrackBounce: true, webvisor: true });
    </script>
@endif

@if ($ga4Id || $metrikaId)
    <script>
        window.addEventListener('lead-submitted', (event) => {
            const form = event.detail?.form ?? 'form';

            @if ($ga4Id)
                gtag('event', 'generate_lead', { form_name: form });
            @endif
            @if ($metrikaId)
                ym({{ $metrikaId }}, 'reachGoal', 'lead_' + form);
            @endif
        });
    </script>
@endif
