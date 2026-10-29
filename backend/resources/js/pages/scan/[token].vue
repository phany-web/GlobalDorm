<template>
    <!-- min-h-dvh, not min-h-screen: on a phone the address bar is part of the
         screen, and `screen` is the height the page would have without it, so
         the card's last button would sit behind the browser chrome. -->
    <div class="flex min-h-dvh flex-col items-center justify-center bg-slate-50 p-4 dark:bg-slate-950">
        <div class="w-full max-w-md">
            <!-- The language first: a staff scanner is opened on a phone, often
                 by someone who reads Khmer. -->
            <div class="fixed top-3 right-3 z-50">
                <AppLocaleSwitch />
            </div>

            <!-- Brand -->
            <div class="mb-6 text-center">
                <div class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-600 text-white shadow-lg shadow-emerald-500/25 mb-3">
                    <Camera class="h-6 w-6" />
                </div>
                <h1 class="text-xl font-extrabold text-slate-900 dark:text-white">GSCDorm Staff Scanner</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400">Attendee Check-in Verification</p>
            </div>

            <!-- Loading / Acquiring State -->
            <div v-if="processing" class="card card-body text-center py-10 space-y-4">
                <div class="relative mx-auto h-16 w-16">
                    <div class="absolute inset-0 rounded-full border-4 border-emerald-200 dark:border-emerald-900/50" />
                    <div class="absolute inset-0 rounded-full border-4 border-emerald-600 border-t-transparent animate-spin" />
                    <div class="absolute inset-0 flex items-center justify-center text-emerald-600">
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

                <div v-if="result.person" class="flex flex-col items-center">
                    <AppAvatar :name="result.person.name" :photo="result.person.photo" size="md" class="mb-2" />
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ result.person.name }}</h2>
                    <p class="text-xs capitalize text-slate-500">{{ result.person.role }}</p>
                </div>

                <div>
                    <AppBadge :tone="result.status === 'late' ? 'amber' : 'emerald'" class="text-xs px-3 py-1 font-bold">
                        {{ result.status === 'late' ? 'Marked Late (យឺត)' : 'Marked On Time (ទាន់ពេល)' }}
                    </AppBadge>
                    <p class="mt-2 text-xs text-slate-600 dark:text-slate-300">
                        {{ result.message }}
                    </p>
                </div>

                <div v-if="result.distance_meters !== null && result.distance_meters !== undefined" class="rounded-xl border border-teal-200/80 bg-teal-50/70 p-2.5 text-xs text-teal-800 dark:border-teal-800/40 dark:bg-teal-950/30 dark:text-teal-300">
                    <div class="flex items-center justify-center gap-1.5 font-semibold">
                        <ShieldCheck class="h-4 w-4 text-teal-600 dark:text-teal-400" />
                        Location Protected: {{ result.distance_meters }}m away
                    </div>
                </div>

                <div class="pt-2 flex flex-col gap-2">
                    <RouterLink :to="adminPath('/dashboard/meetings')" class="btn btn-primary w-full">
                        Return to Meetings
                    </RouterLink>
                </div>
            </div>

            <!-- Multiple meetings conflict picker -->
            <div v-else-if="needMeetingChoice" class="card card-body py-8 space-y-4">
                <div class="text-center">
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">Select Active Meeting</h2>
                    <p class="mt-1 text-xs text-slate-500">More than one meeting is open right now. Select which one to mark attendance for:</p>
                </div>

                <div class="space-y-2">
                    <button
                        v-for="m in availableMeetings"
                        :key="m.id"
                        type="button"
                        class="w-full text-left p-3 rounded-xl border border-slate-200 dark:border-white/10 hover:border-brand-500 transition-all flex items-center justify-between"
                        @click="scanWithMeeting(m.id)"
                    >
                        <div>
                            <p class="text-sm font-semibold text-slate-800 dark:text-white">{{ m.title }}</p>
                            <p class="text-xs text-slate-400">{{ fmtDate(m.scheduled_at) }}</p>
                        </div>
                        <ChevronRight class="h-4 w-4 text-slate-400" />
                    </button>
                </div>
            </div>

            <!-- Error State -->
            <div v-else class="card card-body text-center py-8 space-y-4 border-rose-500/30">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-rose-100 text-rose-600 dark:bg-rose-950/60 dark:text-rose-400 shadow-md">
                    <AlertTriangle class="h-10 w-10" />
                </div>

                <div>
                    <h2 class="text-base font-bold text-rose-700 dark:text-rose-400">
                        Scan Verification Failed
                    </h2>
                    <p class="mt-1 text-xs text-slate-600 dark:text-slate-300 max-w-sm mx-auto">
                        {{ errorMessage }}
                    </p>
                </div>

                <div class="pt-2 flex flex-col gap-2">
                    <button type="button" class="btn btn-primary w-full" @click="scanWithMeeting(null)">
                        <RefreshCw class="h-4 w-4" /> Try Again
                    </button>
                    <RouterLink :to="adminPath('/dashboard/meetings')" class="btn btn-ghost btn-sm w-full">
                        Go to Meetings Dashboard
                    </RouterLink>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import {
    AlertTriangle,
    Camera,
    CheckCircle,
    ChevronRight,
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
const statusText = ref('Checking Attendee QR Token…');
const subStatusText = ref('Verifying token and scanning staff permissions…');
const result = ref(null);
const errorMessage = ref('');
const needMeetingChoice = ref(false);
const availableMeetings = ref([]);

async function scanWithMeeting(meetingId = null) {
    processing.value = true;
    errorMessage.value = '';
    needMeetingChoice.value = false;

    if (!auth.user) {
        router.push({ path: adminPath('/login'), query: { redirect: route.fullPath } });
        return;
    }

    const token = route.params.token;
    if (!token) {
        processing.value = false;
        errorMessage.value = 'Invalid or missing attendee QR token.';
        return;
    }

    statusText.value = 'Verifying Scanner Location…';
    subStatusText.value = 'Acquiring GPS position for meeting area verification…';

    let latitude = null;
    let longitude = null;

    try {
        const coords = await getBrowserCoords();
        latitude = coords.latitude;
        longitude = coords.longitude;
    } catch (geoErr) {
        console.warn('GPS position could not be acquired:', geoErr);
    }

    statusText.value = 'Marking Attendance…';
    subStatusText.value = 'Sending attendance confirmation to server…';

    try {
        let res;
        if (auth.isStaff) {
            try {
                res = await api.post('/meetings/scan', {
                    token,
                    meeting_id: meetingId || undefined,
                    latitude,
                    longitude,
                });
            } catch (staffErr) {
                // If it was a meeting QR code or not authorized, fallback to check-in
                if (staffErr?.response?.status === 404 || staffErr?.response?.status === 403) {
                    res = await api.post('/meetings/check-in', {
                        token,
                        latitude,
                        longitude,
                    });
                } else {
                    throw staffErr;
                }
            }
        } else {
            res = await api.post('/meetings/check-in', {
                token,
                latitude,
                longitude,
            });
        }

        result.value = {
            success: true,
            message: res.message,
            status: res.status,
            distance_meters: res.distance_meters,
            person: res.person || { name: auth.user?.name, role: auth.user?.role, photo: auth.user?.photo },
            meeting: res.meeting,
        };
    } catch (err) {
        if (err?.response?.status === 409 && err?.response?._data?.needs_meeting) {
            needMeetingChoice.value = true;
            availableMeetings.value = err.response._data.meetings || [];
            return;
        }

        result.value = null;
        errorMessage.value = apiErrorMessage(err);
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

function fmtDate(iso) {
    return new Date(iso).toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' });
}

onMounted(() => {
    scanWithMeeting();
});
</script>
