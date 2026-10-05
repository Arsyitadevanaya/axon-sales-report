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
    resolve: {
        alias: {
            '../../vendor/tightenco/ziggy': 'ziggy-js',
        },
    },
    server: {
        host: '0.0.0.0',
        hmr:{
            host: 'localhost',
            protocol: 'http'
        },
        // https: {
        //     key: fs.readFileSync('/var/www/html/docker/certs/privkey.pem'),
        //     cert: fs.readFileSync('/var/www/html/docker/certs/fullchain.pem'),
        // },
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
        // ...(process.env.VITE_DEV_HOST ? { hmr: { host: process.env.VITE_DEV_HOST, protocol: 'https' } } : {}),
        // watch: {
        //     ignored: ['**/storage/framework/views/**'],
        // },
    },
});