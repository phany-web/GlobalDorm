import { ref, computed, watchEffect, h, defineComponent } from 'vue';
import { RouterLink, RouterView, useRoute } from 'vue-router';
import { adminPath } from '~/utils/constants';
import AuthLayout from '~/layouts/auth.vue';
import DashboardLayout from '~/layouts/dashboard.vue';
import DefaultLayout from '~/layouts/default.vue';
export * from './composables/useNuxtCompat';

/*
|--------------------------------------------------------------------------
| Where a link really points
|--------------------------------------------------------------------------
| Every page in this tree writes its links the way Nuxt did - `to="/dashboard
| /billing"` - while the dashboard answers on its own random segment (see
| utils/constants.js). Translating here means a page is never aware of the
| address it ends up at, and there is one place to look when a link is wrong.
*/
function resolveTarget(target) {
    if (typeof target === 'string') return adminPath(target);
    if (target && typeof target === 'object' && typeof target.path === 'string') {
        return { ...target, path: adminPath(target.path) };
    }

    return target;
}

export const NuxtLink = defineComponent({
    name: 'NuxtLink',
    props: {
        to: [String, Object],
        href: [String, Object],
    },
    setup(props, { slots, attrs }) {
        return () => {
            const raw = props.to || props.href || '/';
            if (typeof raw === 'string' && (raw.startsWith('#') || raw.startsWith('http') || raw.startsWith('//'))) {
                return h('a', { ...attrs, href: raw }, slots.default ? slots.default() : []);
            }
            return h(RouterLink, { ...attrs, to: resolveTarget(raw) }, slots);
        };
    },
});

export const NuxtPage = RouterView;

export const NuxtLayout = defineComponent({
    name: 'NuxtLayout',
    setup(_, { slots }) {
        const route = useRoute();
        const layoutComponent = computed(() => {
            const name = route.meta?.layout || 'default';
            if (name === 'auth') return AuthLayout;
            if (name === 'dashboard') return DashboardLayout;
            return DefaultLayout;
        });

        return () => h(layoutComponent.value, null, slots);
    },
});

export const NuxtLoadingIndicator = defineComponent({
    name: 'NuxtLoadingIndicator',
    props: {
        height: { type: Number, default: 3 },
        color: { type: String, default: 'repeating-linear-gradient(to right,#4f46e5,#8b5cf6,#d946ef)' },
    },
    setup(props) {
        return () => null;
    },
});
