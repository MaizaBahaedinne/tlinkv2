import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import vue from '@vitejs/plugin-vue';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/css/site.css', 'resources/css/admin-icons.css', 'resources/js/main.ts', 'resources/js/site.js', 'resources/js/site-map.js', 'resources/js/messenger.js', 'resources/js/messenger-dock.js', 'resources/js/native-push.js', 'resources/js/web-push.js', 'resources/js/app-setup.js', 'resources/js/app-links.js', 'resources/js/install-app.js', 'resources/js/native-auth.js', 'resources/js/qr.js', 'resources/js/scan.js', 'resources/js/member-card.js', 'resources/js/sponsorship.js', 'resources/js/guides.js', 'resources/js/office-calendar.js', 'resources/js/checkpoint.js'],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        vue(),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
