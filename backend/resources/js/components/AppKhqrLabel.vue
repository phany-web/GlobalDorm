<template>
    <div class="mx-auto flex w-full max-w-sm flex-col items-center">
        <!-- Official NBC KHQR Label Stand Card -->
        <div
            id="khqr-stand-card"
            class="relative w-full overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-slate-900/5 transition-all duration-300 dark:bg-slate-950 dark:ring-white/10"
        >
            <!-- 1. Iconic Official Red KHQR Header -->
            <div class="relative bg-gradient-to-b from-[#E12328] to-[#C7171C] px-6 pt-6 pb-5 text-center text-white">
                <!-- Ambient glow behind KHQR brand badge -->
                <div class="pointer-events-none absolute -top-8 left-1/2 h-28 w-44 -translate-x-1/2 rounded-full bg-white/20 blur-xl" />

                <!-- The Standard KHQR Emblem Badge -->
                <div class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-1.5 shadow-md shadow-red-950/20">
                    <span class="text-xl font-black tracking-tight text-[#E12328]">
                        KHQR
                    </span>
                </div>

                <p class="mt-2 text-xs font-bold tracking-wide text-white/95">
                    ទូទាត់តាម KHQR · Pay with KHQR
                </p>
                <p class="text-[10px] text-white/80">
                    National Bank of Cambodia Payment Standard
                </p>
            </div>

            <!-- 2. Merchant & Amount Details -->
            <div class="border-b border-slate-100 bg-slate-50/70 px-6 py-4 text-center dark:border-white/5 dark:bg-white/[0.02]">
                <p class="truncate text-sm font-extrabold text-slate-800 dark:text-slate-100">
                    {{ merchantName || 'GSCDorm · Student Housing' }}
                </p>
                <p class="text-[11px] text-slate-400">
                    {{ city || 'Phnom Penh' }} · Cambodia
                </p>

                <!-- Dynamic Amount Badge -->
                <div v-if="amount && amount > 0" class="mt-2.5 inline-flex items-baseline gap-1.5 rounded-2xl bg-white px-4 py-1.5 shadow-xs ring-1 ring-slate-200/80 dark:bg-slate-900 dark:ring-white/10">
                    <span class="text-[11px] font-bold text-slate-400 uppercase">{{ currency }}</span>
                    <span class="text-2xl font-black tracking-tight text-slate-900 tabular-nums dark:text-white">
                        {{ formattedAmount }}
                    </span>
                </div>
                <div v-else class="mt-2 inline-flex items-center gap-1 rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                    Scan to enter amount
                </div>

                <p v-if="billNumber" class="mt-1 text-[11px] font-mono text-slate-400">
                    Bill #{{ billNumber }}
                </p>
            </div>

            <!-- 3. High Resolution QR Code Canvas Container -->
            <div class="relative flex flex-col items-center justify-center p-6 bg-white dark:bg-slate-950">
                <div class="relative flex items-center justify-center rounded-2xl border-2 border-dashed border-slate-200/90 p-2.5 bg-white shadow-xs dark:border-white/15 dark:bg-white">
                    <!-- The QR Canvas/Image -->
                    <img
                        v-if="qrImage"
                        :src="qrImage"
                        alt="Official KHQR Code"
                        class="h-60 w-60 object-contain sm:h-64 sm:w-64"
                    />
                    <div v-else class="flex h-60 w-60 items-center justify-center">
                        <span class="skeleton h-56 w-56 rounded-xl" />
                    </div>

                    <!-- Center Bakong Emblem Badge -->
                    <div class="pointer-events-none absolute left-1/2 top-1/2 flex h-12 w-12 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-white p-1 shadow-lg ring-2 ring-[#E12328]">
                        <img
                            src="/payway/bakong.png"
                            alt="Bakong"
                            class="h-full w-full object-contain"
                            @error="onBakongImgError"
                        />
                    </div>
                </div>

                <!-- Expiry / Timer status -->
                <div v-if="expiresAt" class="mt-3 flex items-center gap-1.5 text-[11px] font-medium text-slate-400">
                    <Clock class="h-3.5 w-3.5" />
                    <span>Valid until {{ formatDateTime(expiresAt) }}</span>
                </div>

                <!-- Real-time listening pulse -->
                <div v-if="isListening" class="mt-2 flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                    <span class="relative flex h-2 w-2">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75" />
                        <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500" />
                    </span>
                    <span>Waiting for bank confirmation…</span>
                </div>
            </div>

            <!-- 4. Official Footer: Supported Mobile Banking Apps -->
            <div class="border-t border-slate-100 bg-slate-50/90 px-5 py-3.5 text-center dark:border-white/5 dark:bg-white/[0.02]">
                <p class="text-[11px] font-bold text-slate-700 dark:text-slate-300">
                    ស្កេនជាមួយកម្មវិធីធនាគារណាមួយ
                </p>
                <p class="text-[10px] text-slate-400">
                    Scan & pay using Bakong, ABA, ACLEDA, Canadia, Wing, Sathapana & 50+ Apps
                </p>
                <div class="mt-2 flex flex-wrap items-center justify-center gap-1.5 text-[9px] font-bold uppercase tracking-wider text-slate-400">
                    <span class="rounded-md bg-white px-2 py-0.5 shadow-2xs dark:bg-white/10 dark:text-slate-300">Bakong</span>
                    <span class="rounded-md bg-white px-2 py-0.5 shadow-2xs dark:bg-white/10 dark:text-slate-300">ABA Mobile</span>
                    <span class="rounded-md bg-white px-2 py-0.5 shadow-2xs dark:bg-white/10 dark:text-slate-300">ACLEDA</span>
                    <span class="rounded-md bg-white px-2 py-0.5 shadow-2xs dark:bg-white/10 dark:text-slate-300">Canadia</span>
                    <span class="rounded-md bg-white px-2 py-0.5 shadow-2xs dark:bg-white/10 dark:text-slate-300">Wing</span>
                </div>
            </div>
        </div>

        <!-- Utility Action Buttons -->
        <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
            <a
                v-if="deeplink"
                :href="deeplink"
                class="btn btn-primary btn-sm shadow-md"
            >
                <Smartphone class="h-4 w-4" />
                <span>Open in Banking App</span>
            </a>

            <button
                v-if="qrImage"
                type="button"
                class="btn btn-secondary btn-sm"
                @click="downloadStand"
            >
                <Download class="h-4 w-4" />
                <span>Save Stand Image</span>
            </button>

            <button
                v-if="rawQr"
                type="button"
                class="btn btn-ghost btn-sm text-xs text-slate-500 hover:text-slate-800 dark:hover:text-white"
                @click="copyPayload"
            >
                <Copy class="h-3.5 w-3.5" />
                <span>{{ copied ? 'Copied!' : 'Copy Code' }}</span>
            </button>
        </div>
    </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { Clock, Copy, Download, Smartphone } from '@lucide/vue';
import { useFormat } from '~/composables/useFormat';

const props = defineProps({
    qrImage: { type: String, default: '' },
    rawQr: { type: String, default: '' },
    deeplink: { type: String, default: '' },
    amount: { type: [Number, String], default: 0 },
    currency: { type: String, default: 'USD' },
    billNumber: { type: String, default: '' },
    merchantName: { type: String, default: 'GSCDorm · Student Housing' },
    city: { type: String, default: 'Phnom Penh' },
    expiresAt: { type: String, default: '' },
    isListening: { type: Boolean, default: true },
});

const { money, formatDateTime, number } = useFormat();
const copied = ref(false);

const formattedAmount = computed(() => {
    const val = parseFloat(props.amount) || 0;
    if (props.currency === 'KHR') {
        return `${number(Math.round(val))} ៛`;
    }
    return `$${val.toFixed(2)}`;
});

function onBakongImgError(e) {
    // Graceful fallback if image is missing
    e.target.style.display = 'none';
}

function copyPayload() {
    if (!props.rawQr) return;
    navigator.clipboard?.writeText(props.rawQr);
    copied.value = true;
    setTimeout(() => {
        copied.value = false;
    }, 2000);
}

function downloadStand() {
    if (!props.qrImage) return;
    const a = document.createElement('a');
    a.href = props.qrImage;
    a.download = `KHQR-${props.billNumber || 'Stand'}-${props.currency}.png`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
}
</script>
