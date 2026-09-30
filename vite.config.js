import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import tailwindcss from '@tailwindcss/vite';

// =============================================================================
//  Konfigurasi Vite — tanpa asumsi environment.
//
//  Build ini dijalankan di tiga tempat tanpa konfigurasi berbeda:
//
//    - laptop, `npm run dev`  : dev server HMR di localhost:5173
//    - laptop/server, `npm run build` : aset statis ke public/build
//    - container node saat deploy : `npm run build`, sekali jalan
//
//  Tidak ada TLS, tidak ada path sertifikat, tidak ada host yang ditulis
//  manual. Sebelumnya semua itu ada karena Vite ikut serve HTTPS di domain
//  publik; sekarang TLS diurus nginx host + certbot, dan Vite hanya perlu
//  menghasilkan berkas. Vite tidak pernah pegang sertifikat.
// =============================================================================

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
    resolve: {
        alias: {
            '../../vendor/tightenco/ziggy': 'ziggy-js',
        },
    },
    server: {
        // Blade view di-render tiap request saat dev, dan sering menulisi
        // storage/framework/views. Tanpa ini Vite memicu reload berulang.
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});