import { ref, reactive, computed, watch, watchEffect, onMounted, onUnmounted, nextTick, toRef, toRefs } from 'vue';
import { ofetch } from 'ofetch';

export const $fetch = ofetch;

const stateMap = new Map();

export function useState(key, init) {
    if (!stateMap.has(key)) {
        const val = typeof init === 'function' ? init() : init;
        stateMap.set(key, ref(val));
    }
    return stateMap.get(key);
}

export function useRuntimeConfig() {
    return {
        public: {
            apiBase: import.meta.env.VITE_API_BASE || '/api',
            siteUrl: typeof window !== 'undefined' ? window.location.origin : 'http://localhost:8000',
            appName: 'GSCDorm',
        },
    };
}

export function definePageMeta(meta) {
    return meta;
}

export function useHead(meta) {
    if (typeof window === 'undefined' || !meta) return;
    if (meta.title) {
        if (typeof meta.title === 'function') {
            watchEffect(() => {
                document.title = meta.title();
            });
        } else {
            document.title = meta.title;
        }
    }
}

export function useSeoMeta(meta) {
    if (typeof window === 'undefined' || !meta) return;
    if (meta.title) {
        if (typeof meta.title === 'function') {
            watchEffect(() => {
                document.title = meta.title();
            });
        } else {
            document.title = meta.title;
        }
    }
}

let _router = null;
export function setCompatRouter(r) {
    _router = r;
}

export function navigateTo(to) {
    if (_router) return _router.push(to);
    if (typeof window !== 'undefined') {
        window.location.href = typeof to === 'string' ? to : (to.path || '/');
    }
}

import * as Constants from '~/utils/constants';

// Attach all Vue and Nuxt essentials to globalThis
if (typeof window !== 'undefined') {
    Object.assign(window, {
        ref,
        reactive,
        computed,
        watch,
        watchEffect,
        onMounted,
        onUnmounted,
        nextTick,
        toRef,
        toRefs,
        useState,
        useRuntimeConfig,
        definePageMeta,
        useHead,
        useSeoMeta,
        navigateTo,
        $fetch,
        ...Constants,
    });
}
