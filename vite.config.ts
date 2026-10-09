import inertia from '@inertiajs/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig } from 'vite';

export default defineConfig({
    server: {
        host: true,
        cors: true,
        // `host: true` makes Vite bind the IPv6 any-address, which would write
        // "http://[::]:5173" into public/hot and break every module/font URL in
        // the browser. Pin the dev origin instead; set VITE_ORIGIN to reach the
        // dev server from another device on the LAN.
        origin: process.env.VITE_ORIGIN ?? 'http://localhost:5173',
    },
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.tsx'],
            refresh: true,
            fonts: [
                bunny('Plus Jakarta Sans', {
                    weights: [400, 500, 600, 700, 800],
                    styles: ['normal', 'italic'],
                }),
                bunny('Playfair Display', {
                    weights: [400, 500, 600, 700],
                    styles: ['normal', 'italic'],
                }),
            ],
        }),
        inertia(),
        react({
            babel: {
                plugins: ['babel-plugin-react-compiler'],
            },
        }),
        tailwindcss(),
        wayfinder({
            formVariants: true,
        }),
    ],
});
