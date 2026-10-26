<template>
    <div>
        <AppPageHeader
            title="Leaders"
            subtitle="Floor leaders who help manage the dormitory"
            :currency="false"
            refresh
            :busy="loading"
            @refresh="load"
        >
            <template #actions>
                <button type="button" class="btn btn-primary btn-sm" @click="openForm()">
                    <Plus class="h-4 w-4" /> Add leader
                </button>
            </template>
        </AppPageHeader>

        <!-- Error -->
        <div v-if="error" class="card card-body flex flex-wrap items-center justify-between gap-4">
            <div class="flex min-w-0 items-start gap-3">
                <span class="icon-chip bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
                    <AlertTriangle class="h-5 w-5" />
                </span>
                <div>
                    <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">Leaders could not be loaded</p>
                    <p class="mt-0.5 text-xs text-slate-500">{{ error }}</p>
                </div>
            </div>
            <button type="button" class="btn btn-primary btn-sm" @click="load">Try again</button>
        </div>

        <!-- Skeleton -->
        <div v-else-if="loading" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <span v-for="i in 6" :key="i" class="skeleton block h-32 rounded-2xl" />
        </div>

        <template v-else>
            <!-- Stats -->
            <div class="mb-5 grid gap-4 sm:grid-cols-3">
                <AppStat label="Total leaders"   :value="leaders.length"  hint="Active accounts"       :icon="Users"     tone="bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-300" />
                <AppStat label="Floors covered"  :value="coveredFloors"   hint="Floors with a leader"  :icon="Building2" tone="bg-brand-50 text-brand-600 dark:bg-brand-900/20 dark:text-brand-300" />
                <AppStat label="Unassigned"      :value="unassigned"      hint="Leaders without floors" :icon="UserX"     tone="bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300" />
            </div>

            <!-- Cards grid -->
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <div v-for="leader in leaders" :key="leader.id" class="card card-body flex flex-col gap-3">
                    <div class="flex items-start gap-3">
                        <AppAvatar :name="leader.name" :photo="leader.photo" size="md" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-bold text-slate-800 dark:text-white">{{ leader.name }}</p>
                            <p class="truncate text-xs text-slate-400">{{ leader.email }}</p>
                            <p v-if="leader.phone" class="truncate text-xs text-slate-400">{{ leader.phone }}</p>
                        </div>
                    </div>

                    <div v-if="leader.floors?.length" class="flex flex-wrap gap-1">
                        <span
                            v-for="floor in leader.floors"
                            :key="floor.id"
                            class="rounded-full bg-sky-50 px-2 py-0.5 text-[11px] font-medium text-sky-700 dark:bg-sky-500/10 dark:text-sky-300"
                        >
                            {{ floor.building?.dorm?.name }} › {{ floor.building?.name }} › {{ floor.name }}
                        </span>
                    </div>
                    <p v-else class="text-xs italic text-slate-400">No floors assigned</p>

                    <div class="flex gap-2 border-t border-slate-100 pt-3 dark:border-white/10">
                        <button type="button" class="btn btn-ghost btn-xs flex-1" @click="openForm(leader)">
                            <Pencil class="h-3.5 w-3.5" /> Edit
                        </button>
                        <button type="button" class="btn btn-ghost btn-xs text-rose-500" @click="removeLeader(leader)">
                            <Trash2 class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>

                <AppEmpty v-if="leaders.length === 0" message="No leaders added yet" class="col-span-full" />
            </div>
        </template>
    </div>

    <!-- ── Create / Edit modal ──────────────────────────────────────── -->
    <AppModal v-if="showForm" :open="showForm" :title="editTarget ? 'Edit leader' : 'Add leader'" @close="showForm = false">
        <form id="leader-form" class="space-y-4" @submit.prevent="saveLeader">
            <div>
                <label class="label">Full name *</label>
                <input v-model="form.name" type="text" class="input w-full" required />
            </div>
            <div>
                <label class="label">Email *</label>
                <input v-model="form.email" type="email" class="input w-full" :required="!editTarget" :disabled="!!editTarget" />
            </div>
            <div v-if="!editTarget">
                <label class="label">Password *</label>
                <input v-model="form.password" type="password" class="input w-full" required minlength="6" />
            </div>
            <div>
                <label class="label">Phone</label>
                <input v-model="form.phone" type="text" class="input w-full" />
            </div>
            <div>
                <label class="label">Assigned floors</label>
                <div v-if="loadingFloors" class="skeleton h-24 rounded-xl" />
                <div v-else class="max-h-48 overflow-y-auto rounded-xl border border-slate-200 dark:border-white/10">
                    <label
                        v-for="floor in allFloors"
                        :key="floor.id"
                        class="flex cursor-pointer items-center gap-3 px-3 py-2 hover:bg-slate-50 dark:hover:bg-white/5"
                    >
                        <input type="checkbox" :value="floor.id" v-model="form.floor_ids" class="rounded border-slate-300" />
                        <span class="text-sm text-slate-700 dark:text-slate-200">
                            {{ floor.building?.dorm?.name }} › {{ floor.building?.name }} › {{ floor.name }}
                        </span>
                    </label>
                    <p v-if="allFloors.length === 0" class="px-3 py-3 text-xs text-slate-400">No floors found</p>
                </div>
            </div>
            <p v-if="formError" class="text-xs font-medium text-rose-600">{{ formError }}</p>
        </form>
        <template #footer>
            <button type="button" class="btn btn-secondary" @click="showForm = false">Cancel</button>
            <button type="submit" form="leader-form" class="btn btn-primary" :disabled="saving">
                {{ saving ? 'Saving…' : (editTarget ? 'Save changes' : 'Add leader') }}
            </button>
        </template>
    </AppModal>
</template>

<script setup>
import {
    AlertTriangle,
    Building2,
    Pencil,
    Plus,
    Trash2,
    Users,
    UserX,
} from '@lucide/vue';

usePageTitle('Leaders');

const api     = useApi();
const toast   = useToast();
const confirm = useConfirm();

// ── State ─────────────────────────────────────────────────────────────────
const leaders       = ref([]);
const loading       = ref(true);
const error         = ref(null);
const showForm      = ref(false);
const editTarget    = ref(null);
const saving        = ref(false);
const formError     = ref('');
const allFloors     = ref([]);
const loadingFloors = ref(false);

const form = reactive({
    name:      '',
    email:     '',
    password:  '',
    phone:     '',
    floor_ids: [],
});

// ── Stats ─────────────────────────────────────────────────────────────────
const coveredFloors = computed(() => {
    const ids = new Set();
    leaders.value.forEach((l) => l.floors?.forEach((f) => ids.add(f.id)));
    return ids.size;
});

const unassigned = computed(() => leaders.value.filter((l) => !l.floors?.length).length);

// ── Load ──────────────────────────────────────────────────────────────────
async function load() {
    loading.value = true;
    error.value = null;
    try {
        const data = await api.get('/leaders');
        leaders.value = Array.isArray(data) ? data : [];
    } catch (err) {
        error.value = apiErrorMessage(err);
    } finally {
        loading.value = false;
    }
}

async function loadFloors() {
    loadingFloors.value = true;
    try {
        const data = await api.get('/floors');
        allFloors.value = Array.isArray(data) ? data : [];
    } catch { /* ignore */ } finally {
        loadingFloors.value = false;
    }
}

// ── Form ──────────────────────────────────────────────────────────────────
function openForm(leader = null) {
    editTarget.value = leader;
    formError.value  = '';

    if (leader) {
        Object.assign(form, {
            name:      leader.name,
            email:     leader.email,
            password:  '',
            phone:     leader.phone || '',
            floor_ids: leader.floors?.map((f) => f.id) || [],
        });
    } else {
        Object.assign(form, { name: '', email: '', password: '', phone: '', floor_ids: [] });
    }

    if (!allFloors.value.length) loadFloors();
    showForm.value = true;
}

async function saveLeader() {
    formError.value = '';
    if (!form.name.trim()) { formError.value = 'Name is required.'; return; }
    if (!editTarget.value && !form.email.trim()) { formError.value = 'Email is required.'; return; }
    if (!editTarget.value && !form.password)     { formError.value = 'Password is required.'; return; }

    saving.value = true;
    try {
        const payload = {
            name:      form.name.trim(),
            phone:     form.phone || null,
            floor_ids: form.floor_ids,
        };

        if (!editTarget.value) {
            payload.email    = form.email.trim();
            payload.password = form.password;
        }

        if (editTarget.value) {
            const updated = await api.put(`/leaders/${editTarget.value.id}`, payload);
            const idx = leaders.value.findIndex((l) => l.id === updated.id);
            if (idx >= 0) leaders.value[idx] = updated;
            toast.success('Leader updated');
        } else {
            const created = await api.post('/leaders', payload);
            leaders.value.unshift(created);
            toast.success('Leader added');
        }

        showForm.value = false;
    } catch (err) {
        formError.value = apiErrorMessage(err);
    } finally {
        saving.value = false;
    }
}

// ── Delete ────────────────────────────────────────────────────────────────
async function removeLeader(leader) {
    const yes = await confirm.ask({
        title:        'Remove leader',
        message:      `Remove ${leader.name} as a leader? This cannot be undone.`,
        confirmLabel: 'Remove',
        tone:         'danger',
    });
    if (!yes) return;

    try {
        await api.del(`/leaders/${leader.id}`);
        leaders.value = leaders.value.filter((l) => l.id !== leader.id);
        toast.success('Leader removed');
    } catch (err) {
        toast.fromError(err, 'Could not remove leader');
    }
}

onMounted(load);
</script>
