import { ref, computed, watchEffect, h, defineComponent } from 'vue';
import { RouterLink, RouterView, useRoute } from 'vue-router';
import AuthLayout from '~/layouts/auth.vue';
import DashboardLayout from '~/layouts/dashboard.vue';
import DefaultLayout from '~/layouts/default.vue';
export * from './composables/useNuxtCompat';

export const NuxtLink = defineComponent({
    name: 'NuxtLink',
    props: {
        to: [String, Object],
        href: [String, Object],
    },
    setup(props, { slots, attrs }) {
        return () => {
            const target = props.to || props.href || '/';
            if (typeof target === 'string' && (target.startsWith('#') || target.startsWith('http') || target.startsWith('//'))) {
                return h('a', { ...attrs, href: target }, slots.default ? slots.default() : []);
            }
            return h(RouterLink, { ...attrs, to: target }, slots);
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
