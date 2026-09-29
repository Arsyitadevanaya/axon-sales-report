import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: 'resources/js/app.js',
            refresh: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
        tailwindcss(),
    ],
    server: {
        // Di dalam Docker, Vite hanya bisa bind ke 0.0.0.0, tapi browser
        // membuka localhost. VITE_DEV_HOST dipakai untuk menulis public/hot
        // dan alamat HMR supaya halaman tetap bisa diakses dari host.
        ...(process.env.VITE_DEV_HOST ? { hmr: { host: process.env.VITE_DEV_HOST } } : {}),
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
