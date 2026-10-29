import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import tailwindcss from '@tailwindcss/vite';
import AutoImport from 'unplugin-auto-import/vite';
import Components from 'unplugin-vue-components/vite';
import path from 'path';

export default defineConfig({
    plugins: [
        /**
         * `define` (below) covers `vite build`, but the **dev server** still hands
         * `import.meta.client` / `import.meta.server` to the browser untouched,
         * where they read as `undefined`. Anything guarded by them then skipped
         * its browser branch under `npm run dev` only - the KHQR auto-check never
         * armed, `window.print()` did nothing, focus listeners never attached -
         * while the built site behaved correctly. Rewriting the two flags during
         * dev transforms makes both modes agree.
         */
        {
            name: 'dormpay:nuxt-meta-flags',
            apply: 'serve',
            enforce: 'post',
            transform(code) {
                if (!code.includes('import.meta.client') && !code.includes('import.meta.server')) {
                    return null;
                }

                return {
                    code: code
                        .replace(/\bimport\.meta\.client\b/g, 'true')
                        .replace(/\bimport\.meta\.server\b/g, 'false'),
                    map: null,
                };
            },
        },
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
            ],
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
        AutoImport({
            imports: [
                'vue',
                'vue-router',
                'pinia',
                {
                    '~/composables/useNuxtCompat': [
                        'useState',
                        'useRuntimeConfig',
                        'definePageMeta',
                        'useHead',
                        'useSeoMeta',
                        'navigateTo',
                        '$fetch',
                    ],
                    '~/composables/useApi': ['useApi', 'apiErrorMessage', 'authToken', 'isUnauthenticated'],
                    '~/composables/useConfirm': ['useConfirm'],
                    '~/composables/useDropdown': ['useDropdown'],
                    '~/composables/useFormat': ['useFormat'],
                    '~/composables/useLayout': ['useLayout'],
                    '~/composables/useLocale': ['useLocale'],
                    '~/composables/usePageTitle': ['usePageTitle'],
                    '~/composables/useResource': ['useResource'],
                    '~/composables/useRoles': ['useRoles'],
                    '~/composables/useSettings': ['useSettings'],
                    '~/composables/useTable': ['useTable'],
                    '~/composables/useTheme': ['useTheme'],
                    '~/composables/useToast': ['useToast'],
                    '~/stores/auth': ['useAuthStore'],
                    '~/stores/notifications': ['useNotificationsStore'],
                },
            ],
            dts: false,
        }),
        Components({
            dirs: [path.resolve(import.meta.dirname, 'resources/js/components')],
            deep: true,
            dts: false,
        }),
    ],

    resolve: {
        alias: {
            '~': path.resolve(import.meta.dirname, 'resources/js'),
            '@': path.resolve(import.meta.dirname, 'resources/js'),
            '@lucide/vue': 'lucide-vue-next',
        },
    },

    define: {
        'import.meta.server': 'false',
        'import.meta.client': 'true',
    },

    server: {
        host: '127.0.0.1',
        port: 5173,
        hmr: {
            host: '127.0.0.1',
        },
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});