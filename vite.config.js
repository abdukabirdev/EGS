import tailwindcss from '@tailwindcss/vite';
import laravel from 'laravel-vite-plugin';
import { google } from 'laravel-vite-plugin/fonts';
import { defineConfig, lazyPlugins } from 'vite-plus';

export default defineConfig({
    plugins: lazyPlugins(() => [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/css/multimodal.css', 'resources/js/multimodal/index.js'],
            refresh: true,
            fonts: [
                google('Geist', {
                    weights: [300, 400, 500, 600],
                    subsets: ['latin', 'latin-ext', 'cyrillic'],
                    optimizedFallbacks: false,
                }),
                google('Geist Mono', {
                    weights: [400],
                    subsets: ['latin', 'latin-ext', 'cyrillic'],
                    optimizedFallbacks: false,
                    preload: false,
                }),
                google('Fragment Mono', {
                    weights: [400],
                    subsets: ['latin', 'latin-ext'],
                    optimizedFallbacks: false,
                    preload: false,
                }),
            ],
        }),
        tailwindcss(),
    ]),
    server: {
        cors: true,
        watch: {
            ignored: [
                '**/.agents/**',
                '**/.claude/**',
                '**/.cursor/**',
                '**/.junie/**',
                '**/storage/framework/views/**',
                '**/vendor/**',
            ],
        },
    },
});
