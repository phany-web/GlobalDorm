<template>
    <!-- min-h-dvh for the same reason as the scanner: `screen` is the height the
         page would have with the address bar hidden, and the check-in button is
         the last thing on it. -->
    <div class="flex min-h-dvh flex-col items-center justify-center bg-slate-50 p-4 dark:bg-slate-950">
        <div class="w-full max-w-md">
            <!-- The language first: these links are opened on a phone, often by
                 someone who reads Khmer. -->
            <div class="fixed top-3 right-3 z-50">
                <AppLocaleSwitch />
            </div>

            <!-- Header Brand -->
            <div class="mb-6 text-center">
                <div class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-600 text-white shadow-lg shadow-brand-500/25 mb-3">
                    <CalendarCheck class="h-6 w-6" />
                </div>
                <h1 class="text-xl font-extrabold text-slate-900 dark:text-white">GSCDorm Attendance</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400">Meeting Check-in Verification</p>
            </div>

            <!-- Loading / Acquiring State -->
            <div v-if="processing" class="card card-body text-center py-10 space-y-4">
                <div class="relative mx-auto h-16 w-16">
                    <div class="absolute inset-0 rounded-full border-4 border-brand-200 dark:border-brand-900/50" />
                    <div class="absolute inset-0 rounded-full border-4 border-brand-600 border-t-transparent animate-spin" />
                    <div class="absolute inset-0 flex items-center justify-center text-brand-600">
                        <MapPin class="h-6 w-6 animate-pulse" />
                    </div>
                </div>
                <div>
                    <h2 class="text-base font-bold text-slate-800 dark:text-white">{{ statusText }}</h2>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        {{ subStatusText }}
                    </p>
                </div>
            </div>

            <!-- Success State -->
            <div v-else-if="result && result.success" class="card card-body text-center py-8 space-y-4 border-emerald-500/30">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400 shadow-md">
                    <CheckCircle class="h-10 w-10" />
                </div>

                <div>
                    <AppBadge :tone="result.status === 'late' ? 'amber' : 'emerald'" class="text-xs px-3 py-1 font-bold">
                        {{ result.status === 'late' ? 'Marked Late (យឺត)' : 'Marked On Time (ទាន់ពេល)' }}
                    </AppBadge>
                    <h2 class="mt-3 text-lg font-bold text-slate-900 dark:text-white">
                        {{ result.meeting?.title || 'Check-in Recorded' }}
                    </h2>
                    <p class="mt-1 text-xs text-slate-600 dark:text-slate-300">
                        {{ result.message }}
                    </p>
                </div>

                <!-- Distance / Protected Location badge -->
                <div v-if="result.distance_meters !== null && result.distance_meters !== undefined" class="rounded-xl border border-teal-200/80 bg-teal-50/70 p-2.5 text-xs text-teal-800 dark:border-teal-800/40 dark:bg-teal-950/30 dark:text-teal-300">
                    <div class="flex items-center justify-center gap-1.5 font-semibold">
                        <ShieldCheck class="h-4 w-4 text-teal-600 dark:text-teal-400" />
                        Protected Location Verified: {{ result.distance_meters }}m from meeting center
                    </div>
                </div>

                <div class="pt-2 flex flex-col gap-2">
                    <RouterLink :to="adminPath('/dashboard/meetings')" class="btn btn-primary w-full">
                        View Meetings
                    </RouterLink>
                    <RouterLink :to="adminPath('/dashboard')" class="btn btn-ghost btn-sm w-full">
                        Go to Dashboard
                    </RouterLink>
                </div>
            </div>

            <!-- Error / Outside Zone / Location Required State -->
            <div v-else class="card card-body text-center py-8 space-y-4 border-rose-500/30">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-rose-100 text-rose-600 dark:bg-rose-950/60 dark:text-rose-400 shadow-md">
                    <AlertTriangle class="h-10 w-10" />
                </div>

                <div>
                    <h2 class="text-base font-bold text-rose-700 dark:text-rose-400">
                        Check-in Failed
                    </h2>
                    <p class="mt-1 text-xs text-slate-600 dark:text-slate-300 max-w-sm mx-auto">
                        {{ errorMessage }}
                    </p>
                </div>

                <div v-if="distanceInfo" class="rounded-xl bg-slate-100 p-3 text-xs text-slate-700 dark:bg-white/5 dark:text-slate-300">
                    <p class="font-semibold">GPS Distance Check:</p>
                    <p class="mt-0.5">Your distance: <strong class="text-rose-600">{{ distanceInfo.distance }}m</strong> away</p>
                    <p>Maximum allowed: <strong>{{ distanceInfo.radius_meters }}m</strong></p>
                </div>

                <div class="pt-2 flex flex-col gap-2">
                    <button type="button" class="btn btn-primary w-full" @click="checkIn">
                        <RefreshCw class="h-4 w-4" /> Try Check-in Again
                    </button>
                    <RouterLink :to="adminPath('/dashboard/meetings')" class="btn btn-ghost btn-sm w-full">
                        Return to Meetings
                    </RouterLink>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import {
    AlertTriangle,
    CalendarCheck,
    CheckCircle,
    MapPin,
    RefreshCw,
    ShieldCheck,
} from '@lucide/vue';

import { adminPath } from '~/utils/constants';

const route = useRoute();
const router = useRouter();
const api = useApi();
const auth = useAuthStore();

const processing = ref(true);
const statusText = ref('Checking your check-in code…');
const subStatusText = ref('Please wait while we verify your session.');
const result = ref(null);
const errorMessage = ref('');
const distanceInfo = ref(null);

async function checkIn() {
    processing.value = true;
    errorMessage.value = '';
    distanceInfo.value = null;

    if (!auth.user) {
        // Redirect to login, then come back here
        router.push({ path: adminPath('/login'), query: { redirect: route.fullPath } });
        return;
    }

    const token = route.params.token;
    if (!token) {
        processing.value = false;
        errorMessage.value = 'Invalid or missing check-in QR token.';
        return;
    }

    statusText.value = 'Verifying Location…';
    subStatusText.value = 'Acquiring GPS position for protected location verification…';

    let latitude = null;
    let longitude = null;

    try {
        const coords = await getBrowserCoords();
        latitude = coords.latitude;
        longitude = coords.longitude;
    } catch (geoErr) {
        console.warn('GPS position could not be acquired:', geoErr);
    }

    statusText.value = 'Submitting Attendance…';
    subStatusText.value = 'Recording your attendance status…';

    try {
        const res = await api.post('/meetings/check-in', {
            token,
            latitude,
            longitude,
        });

        result.value = {
            success: true,
            message: res.message,
            status: res.status,
            distance_meters: res.distance_meters,
            meeting: res.meeting,
        };
    } catch (err) {
        result.value = null;
        errorMessage.value = apiErrorMessage(err);
        if (err?.response?._data?.distance) {
            distanceInfo.value = {
                distance: err.response._data.distance,
                radius_meters: err.response._data.radius_meters,
            };
        }
    } finally {
        processing.value = false;
    }
}

function getBrowserCoords() {
    return new Promise((resolve, reject) => {
        if (!navigator.geolocation) {
            reject(new Error('Geolocation is not supported by your browser.'));
            return;
        }
        navigator.geolocation.getCurrentPosition(
            (pos) => resolve({
                latitude: pos.coords.latitude,
                longitude: pos.coords.longitude,
            }),
            (err) => reject(err),
            { enableHighAccuracy: true, timeout: 8000, maximumAge: 0 }
        );
    });
}

onMounted(() => {
    checkIn();
});
</script>
