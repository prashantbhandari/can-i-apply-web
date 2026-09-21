import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        // Set in docker-compose.yml so the browser is pointed at localhost, not 0.0.0.0
        origin: process.env.VITE_DEV_SERVER_ORIGIN,
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
