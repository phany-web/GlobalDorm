<template>
    <AppModal
        :open="open"
        title="Super Admin Quick Billing"
        subtitle="Generate uniform invoices instantly by selecting target role, amount, and title"
        max-width="max-w-2xl"
        @close="handleClose"
    >
        <form @submit.prevent="handleSubmit" class="space-y-5">
            <!-- Super Admin Notice Pill -->
            <div class="flex items-center gap-3 rounded-2xl border border-rose-500/20 bg-rose-500/5 p-3.5 backdrop-blur-sm dark:border-rose-500/30 dark:bg-rose-950/20">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-rose-600 to-amber-500 text-white shadow-sm">
                    <Zap class="h-4 w-4" />
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-bold text-slate-900 dark:text-white flex items-center gap-1.5">
                        <span>Direct Role Billing Engine</span>
                        <span class="badge badge-rose text-[9px] font-bold uppercase tracking-wider">Super Admin</span>
                    </p>
                    <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                        ជ្រើសរើស Role ណាមួយ ឬ ទាំងអស់ រួចបញ្ចូលចំនួនប្រាក់ និង Title ដើម្បីចេញវិក្កយបត្ររហ័ស។
                    </p>
                </div>
            </div>

            <!-- Error Banner -->
            <div v-if="error" class="flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-xs text-rose-700 dark:border-rose-500/20 dark:bg-rose-950/30 dark:text-rose-300">
                <AlertTriangle class="h-4 w-4 shrink-0 text-rose-600 dark:text-rose-400" />
                <p class="leading-relaxed">{{ error }}</p>
            </div>

            <!-- Role Selector Cards -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-2">
                    1. ជ្រើសរើស Target Role (Select Role) <span class="text-rose-500">*</span>
                </label>
                <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                    <button
                        v-for="r in roleOptions"
                        :key="r.id"
                        type="button"
                        class="card card-hover card-interactive flex flex-col items-start justify-between p-3.5 text-left transition-all relative overflow-hidden"
                        :class="[
                            form.role === r.id
                                ? 'border-brand-500 bg-brand-50/70 ring-2 ring-brand-500/40 dark:border-brand-400 dark:bg-brand-950/40'
                                : 'hover:border-slate-300 dark:hover:border-white/20'
                        ]"
                        @click="form.role = r.id"
                    >
                        <div class="flex items-center justify-between w-full">
                            <component :is="r.icon" class="h-4 w-4" :class="form.role === r.id ? 'text-brand-600 dark:text-brand-400' : 'text-slate-400'" />
                            <span
                                class="rounded-full px-2 py-0.5 text-[10px] font-bold"
                                :class="form.role === r.id ? 'bg-brand-600 text-white' : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300'"
                            >
                                {{ counts[r.id] ?? '…' }}
                            </span>
                        </div>
                        <div class="mt-2 min-w-0">
                            <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">{{ r.label }}</p>
                            <p class="text-[10px] text-slate-400 truncate">{{ r.khmer }}</p>
                        </div>
                    </button>
                </div>
            </div>

            <!-- Title & Presets -->
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="bill-title" class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                        2. ចំណងជើងវិក្កយបត្រ (Invoice Title) <span class="text-rose-500">*</span>
                    </label>
                    <span class="text-[10px] text-slate-400">Title / Purpose</span>
                </div>
                <input
                    id="bill-title"
                    v-model="form.title"
                    type="text"
                    required
                    placeholder="e.g. Dormitory Maintenance Fee, Semester Activity Fee"
                    class="input w-full"
                />

                <!-- Title Suggestion Pills -->
                <div class="mt-2 flex flex-wrap items-center gap-1.5">
                    <span class="text-[10px] font-medium text-slate-400 mr-1">គំរូទូទៅ:</span>
                    <button
                        v-for="preset in titlePresets"
                        :key="preset"
                        type="button"
                        class="rounded-lg border border-slate-200 bg-slate-50/70 px-2 py-0.5 text-[11px] font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 dark:border-white/10 dark:bg-white/5 dark:text-slate-300 dark:hover:bg-white/10 dark:hover:text-white"
                        @click="form.title = preset"
                    >
                        + {{ preset }}
                    </button>
                </div>
            </div>

            <!-- Amount Input & Currency Converter -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="bill-amount" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                        3. ចំនួនប្រាក់ (Amount in USD) <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-sm font-semibold text-slate-400">$</span>
                        <input
                            id="bill-amount"
                            v-model.number="form.amount"
                            type="number"
                            step="0.01"
                            min="0.01"
                            required
                            placeholder="0.00"
                            class="input w-full pl-8 font-mono text-base font-bold text-slate-900 dark:text-white"
                        />
                    </div>
                    <p class="mt-1 text-[11px] text-slate-400 tabular-nums">
                        ≈ {{ formatRiel(form.amount) }} ៛ (អត្រា: {{ number(khrRate) }}៛/$)
                    </p>
                </div>

                <div>
                    <label for="bill-due-date" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                        កាលបរិច្ឆេទផុតកំណត់ (Due Date)
                    </label>
                    <input
                        id="bill-due-date"
                        v-model="form.due_date"
                        type="date"
                        class="input w-full"
                    />
                    <p class="mt-1 text-[11px] text-slate-400">
                        Default: 14 ថ្ងៃបន្ទាប់ពីចេញវិក្កយបត្រ
                    </p>
                </div>
            </div>

            <!-- Month & Year Details -->
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1">
                        ខែវិក្កយបត្រ (Month)
                    </label>
                    <select v-model="form.month" class="input w-full">
                        <option v-for="m in months" :key="m" :value="m">{{ m }}</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1">
                        ឆ្នាំ (Year)
                    </label>
                    <input v-model.number="form.year" type="number" class="input w-full" />
                </div>
            </div>

            <!-- Notes & Notification Toggle -->
            <div>
                <label for="bill-notes" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1">
                    កំណត់ចំណាំបន្ថែម (Optional Note)
                </label>
                <textarea
                    id="bill-notes"
                    v-model="form.notes"
                    rows="2"
                    placeholder="ព័ត៌មានបន្ថែមសម្រាប់អ្នកទទួល..."
                    class="input w-full resize-none py-2 text-xs"
                />
            </div>

            <div class="flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50/70 p-3 dark:border-white/10 dark:bg-white/5">
                <div class="flex items-center gap-2.5">
                    <Bell class="h-4 w-4 text-brand-600 dark:text-brand-400" />
                    <div>
                        <p class="text-xs font-semibold text-slate-800 dark:text-slate-200">ផ្ញើ Notification ទៅកាន់គណនី</p>
                        <p class="text-[10px] text-slate-400">ប្រព័ន្ធនឹងផ្ញើដំណឹងភ្លាមៗទៅកាន់គណនីដែលត្រូវបង់ប្រាក់</p>
                    </div>
                </div>
                <input
                    v-model="form.notify"
                    type="checkbox"
                    class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                />
            </div>

            <!-- Summary Total Callout -->
            <div class="rounded-2xl bg-gradient-to-br from-slate-900 to-ink-900 p-4 text-white shadow-lg dark:from-slate-800 dark:to-surface-dark">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-medium tracking-wide text-slate-400 uppercase">សង្ខេបវិក្កយបត្រសរុប (Summary)</p>
                        <p class="mt-0.5 text-xs text-slate-300">
                            នឹងបង្កើតវិក្កយបត្រ <span class="font-bold text-amber-400">{{ selectedTargetCount }}</span> ច្បាប់ ជូន <span class="font-bold text-brand-300">{{ selectedRoleLabel }}</span>
                        </p>
                    </div>
                    <div class="text-right">
                        <p class="text-xs text-slate-400">ទឹកប្រាក់សរុប (Total Due)</p>
                        <p class="text-xl font-black text-emerald-400 tabular-nums">
                            {{ money(totalInvoicedUsd) }}
                        </p>
                        <p class="text-[10px] text-slate-400 tabular-nums">
                            ≈ {{ formatRiel(totalInvoicedUsd) }} ៛
                        </p>
                    </div>
                </div>
            </div>

            <!-- Modal Action Buttons -->
            <div class="flex items-center justify-end gap-3 pt-2">
                <button
                    type="button"
                    class="btn btn-secondary btn-sm"
                    :disabled="submitting"
                    @click="handleClose"
                >
                    Cancel
                </button>
                <button
                    type="submit"
                    class="btn btn-primary btn-sm bg-gradient-to-r from-rose-600 to-brand-600 hover:from-rose-500 hover:to-brand-500 border-none text-white shadow-md shadow-rose-500/20"
                    :disabled="submitting || !form.title || !form.amount || selectedTargetCount <= 0"
                >
                    <component :is="submitting ? RefreshCw : Sparkles" class="h-4 w-4" :class="{ 'animate-spin': submitting }" />
                    <span>{{ submitting ? 'កំពុងបង្កើត…' : `បង្កើត ${selectedTargetCount} វិក្កយបត្រឥឡូវនេះ` }}</span>
                </button>
            </div>
        </form>
    </AppModal>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted } from 'vue';
import {
    Zap,
    Users,
    GraduationCap,
    ShieldCheck,
    Building2,
    Bell,
    AlertTriangle,
    RefreshCw,
    Sparkles,
} from '@lucide/vue';
import { useApi } from '~/composables/useApi';
import { useToast } from '~/composables/useToast';
import { useSettings } from '~/composables/useSettings';
import { useFormat } from '~/composables/useFormat';

const props = defineProps({
    open: { type: Boolean, default: false },
});

const emit = defineEmits(['close', 'created']);

const api = useApi();
const toast = useToast();
const { khrRate } = useSettings();
const { money, number } = useFormat();

const submitting = ref(false);
const error = ref('');
const counts = ref({
    all: 0,
    student: 0,
    leader: 0,
    admin: 0,
    super_admin: 0,
});

const months = [
    'January', 'February', 'March', 'April', 'May', 'June',
    'July', 'August', 'September', 'October', 'November', 'December',
];

const currentMonth = months[new Date().getMonth()];
const currentYear = new Date().getFullYear();

// Default due date: 14 days from now
const defaultDueDate = () => {
    const d = new Date();
    d.setDate(d.getDate() + 14);
    return d.toISOString().split('T')[0];
};

const form = reactive({
    role: 'all',
    title: '',
    amount: null,
    month: currentMonth,
    year: currentYear,
    due_date: defaultDueDate(),
    notes: '',
    notify: true,
});

const roleOptions = [
    { id: 'all', label: 'All Users', khmer: 'គ្រប់ Role ទាំងអស់', icon: Users },
    { id: 'student', label: 'Students', khmer: 'សិស្សស្នាក់នៅ', icon: GraduationCap },
    { id: 'leader', label: 'Leaders', khmer: 'ប្រធានជាន់', icon: ShieldCheck },
    { id: 'admin', label: 'Admins', khmer: 'អ្នកគ្រប់គ្រង', icon: Building2 },
];

const titlePresets = [
    'Dormitory Maintenance Fee',
    'Semester Activity Fee',
    'Cleanliness & Security Deposit',
    'WiFi & Internet Contribution',
    'Room Key & Card Replacement',
];

const selectedTargetCount = computed(() => {
    return Number(counts.value[form.role] || 0);
});

const selectedRoleLabel = computed(() => {
    const opt = roleOptions.find((r) => r.id === form.role);
    return opt ? opt.label : form.role;
});

const totalInvoicedUsd = computed(() => {
    const amt = Number(form.amount) || 0;
    return amt * selectedTargetCount.value;
});

function formatRiel(usd) {
    const val = Number(usd) || 0;
    const rate = Number(khrRate.value) || 4100;
    return number(Math.round(val * rate));
}

async function fetchCounts() {
    try {
        const res = await api.get('/bills/quick-role-counts');
        if (res) {
            counts.value = res;
        }
    } catch {
        // Fallback silently if offline or loading
    }
}

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            error.value = '';
            fetchCounts();
        }
    },
);

onMounted(() => {
    if (props.open) {
        fetchCounts();
    }
});

function handleClose() {
    if (submitting.value) return;
    emit('close');
}

async function handleSubmit() {
    if (!form.title || !form.amount || form.amount <= 0) {
        error.value = 'សូមបញ្ចូលចំណងជើងវិក្កយបត្រ និងចំនួនប្រាក់ត្រឹមត្រូវ។';
        return;
    }

    if (selectedTargetCount.value <= 0) {
        error.value = 'មិនមានគណនីសកម្មនៅក្នុង Role នេះដើម្បីចេញវិក្កយបត្រទេ។';
        return;
    }

    error.value = '';
    submitting.value = true;

    try {
        const res = await api.post('/bills/quick-role', {
            role: form.role,
            title: form.title,
            amount: form.amount,
            month: form.month,
            year: form.year,
            due_date: form.due_date,
            notes: form.notes,
            notify: form.notify,
        });

        toast.success(res.message || `បានបង្កើត ${res.count} វិក្កយបត្រដោយជោគជ័យ!`);
        emit('created', res);
        emit('close');

        // Reset
        form.title = '';
        form.amount = null;
        form.notes = '';
    } catch (err) {
        error.value = err.data?.message || err.message || 'បរាជ័យក្នុងការចេញវិក្កយបត្ររហ័ស។';
    } finally {
        submitting.value = false;
    }
}
</script>
