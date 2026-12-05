@component('layouts.app', ['title' => __('Page not found').' — EGS Group', 'noindex' => true])
    <section class="container-page flex flex-col items-start gap-6 py-24 md:py-32 lg:py-40">
        <p class="font-mono text-xs leading-none text-muted uppercase">404</p>
        <h1 class="text-5xl leading-[1.05] font-medium tracking-[-0.04em] text-ink md:text-7xl lg:text-[96px]">{{ __('Page not found') }}</h1>
        <p class="max-w-[560px] text-base leading-[1.5] tracking-[-0.02em] text-muted md:text-xl md:leading-8">{{ __('The page you are looking for doesn’t exist or has been moved.') }}</p>
        <x-site.button :href="localized_route('home')" icon="arrow-right-small" class="mt-4">{{ __('Go to the home page') }}</x-site.button>
    </section>
@endcomponent
