import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

/*
 * Frontend CreoCMS: SCSS + waniliowy JS.
 *
 * Tailwind celowo usunięty z buildu frontendu — panel Filamenta ma własny,
 * prekompilowany CSS w public/css/filament. Design realizacji piszemy w SCSS.
 */
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/scss/app.scss', 'resources/js/app.js'],
            refresh: true,
        }),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
