import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
            ],
            refresh: true,
        }),
        vue(),
        tailwindcss(),
    ],

    server: {
        // Running the dev server inside Docker (docker-compose.dev.yml) changes
        // two things, and both are opt-in through environment variables, so a
        // plain "npm run dev" on the machine behaves exactly as it always has:
        //
        //   VITE_HMR_HOST     the address the *browser* uses for hot reload.
        //                     The container listens on 0.0.0.0 (so the port can
        //                     be published) but no browser can connect to
        //                     "0.0.0.0" - laravel-vite-plugin is therefore told
        //                     to write http://localhost:5173 into public/hot.
        //   VITE_USE_POLLING  a change has to travel through Windows, the VM
        //                     and the container; polling never misses it.
        hmr: process.env.VITE_HMR_HOST
            ? { host: process.env.VITE_HMR_HOST }
            : undefined,

        watch: {
            ...(process.env.VITE_USE_POLLING === 'true' ? { usePolling: true } : {}),
            ignored: ['**/storage/framework/views/**'],
        },
    },
});