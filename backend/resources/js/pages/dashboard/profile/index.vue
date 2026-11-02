<template>
    <div>
        <AppPageHeader
            title="My profile"
            :subtitle="subtitle"
            :currency="false"
            refresh
            :busy="loading"
            @refresh="reload"
        >
            <template #actions>
                <button v-if="dirty" type="button" class="btn btn-secondary btn-sm" :disabled="saving" @click="reset">
                    <Undo2 class="h-4 w-4" />
                    Undo
                </button>
                <button type="button" class="btn btn-primary btn-sm" :disabled="saving || !dirty" @click="save">
                    <Loader2 v-if="saving" class="h-4 w-4 animate-spin" />
                    <Save v-else class="h-4 w-4" />
                    Save changes
                </button>
            </template>
        </AppPageHeader>

        <!-- The very first answer. -->
        <div v-if="!ready" class="card p-6">
            <span class="skeleton block h-20 w-20 rounded-full" />
            <span class="skeleton mt-4 block h-4 w-52" />
            <span class="skeleton mt-2 block h-12 w-full" />
            <span class="skeleton mt-2 block h-12 w-3/4" />
        </div>

        <!-- The API refused, or the network failed: one panel, one way out. -->
        <div v-else-if="error" class="card card-body flex flex-wrap items-center justify-between gap-4">
            <div class="flex min-w-0 items-start gap-3">
                <span class="icon-chip bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
                    <AlertTriangle class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">Your account could not be read</p>
                    <p class="mt-0.5 text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ error }}</p>
                </div>
            </div>
            <button type="button" class="btn btn-primary btn-sm" @click="reload">Try again</button>
        </div>

        <div v-else>
            <!--
                Registration asks for the whole record, but the studies, the
                workplace and the emergency contact may be left blank. This says
                what the office is still missing, and takes the student to the
                first field that answers it.
            -->
            <div
                v-if="isStudent && completion && !completion.complete"
                class="mb-5 flex flex-wrap items-start justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50/70 px-4 py-3.5 dark:border-amber-500/30 dark:bg-amber-500/10"
            >
                <div class="flex min-w-0 items-start gap-3">
                    <span class="icon-chip icon-chip-sm bg-amber-100 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300">
                        <ClipboardList class="h-4 w-4" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-amber-900 dark:text-amber-200">
                            Your profile is {{ completion.percent }}% complete
                        </p>
                        <p class="mt-0.5 text-xs leading-relaxed text-amber-800/80 dark:text-amber-200/80">
                            Still missing: {{ missingLabels }}.
                        </p>
                    </div>
                </div>

                <button type="button" class="btn btn-secondary btn-sm shrink-0" @click="fillNext">
                    Fill in the next one
                </button>
            </div>

            <div class="grid gap-5 lg:grid-cols-3">
                <!-- ------------------------------------ who you are, and a photo -->
                <div class="space-y-5">
                    <section class="card">
                        <div class="card-header">
                            <div class="min-w-0">
                                <p class="card-title">Who you are</p>
                                <p class="card-subtitle">As the office and your floor leader see you</p>
                            </div>
                            <AppBadge :tone="roleTone" :label="roleLabel" />
                        </div>

                        <div class="card-body">
                            <div class="flex items-center gap-4">
                                <AppAvatar :name="form.name" :photo="avatarPhoto" size="xl" />
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-slate-800 dark:text-slate-100">
                                        {{ form.name || 'No name yet' }}
                                    </p>
                                    <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                        {{ form.email || 'No email yet' }}
                                    </p>
                                    <p v-if="badges.length" class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                        <AppBadge
                                            v-for="badge in badges"
                                            :key="badge.label"
                                            :tone="badge.tone"
                                            :label="badge.label"
                                        />
                                    </p>
                                </div>
                            </div>

                            <div class="mt-5">
                                <label class="label" for="profile-photo">Photo</label>
                                <input
                                    id="profile-photo"
                                    ref="photoInput"
                                    type="file"
                                    accept="image/*,.heic,.heif"
                                    class="input file:mr-3 file:rounded-full file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-brand-700"
                                    @change="pickPhoto"
                                />
                                <p class="mt-1 text-[11px] leading-relaxed text-slate-400">
                                    A square picture works best, up to 10 MB. Saving a new one replaces the photo on file.
                                </p>
                                <button v-if="photoFile" type="button" class="btn btn-ghost btn-sm mt-2" @click="clearPhoto">
                                    <X class="h-4 w-4" />
                                    Keep the photo on file
                                </button>
                            </div>
                        </div>
                    </section>

                    <!-- ------------------------------------------------ password -->
                    <section class="card">
                        <div class="card-header">
                            <div class="min-w-0">
                                <p class="card-title">Password</p>
                                <p class="card-subtitle">
                                    {{ hasPassword ? 'The password you sign in with' : 'You sign in with Google' }}
                                </p>
                            </div>
                            <KeyRound class="h-4 w-4 text-slate-300 dark:text-slate-600" />
                        </div>

                        <div class="card-body">
                            <form class="space-y-4" @submit.prevent="savePassword">
                                <p
                                    v-if="!hasPassword"
                                    class="rounded-xl bg-sky-50 px-3.5 py-3 text-xs leading-relaxed text-sky-700 dark:bg-sky-500/10 dark:text-sky-300"
                                >
                                    Nothing to confirm: this account came in through Google. Set a password here and you
                                    can sign in with your email address too.
                                </p>

                                <div v-if="hasPassword">
                                    <label class="label" for="profile-current">Current password</label>
                                    <input
                                        id="profile-current"
                                        v-model="passwords.current_password"
                                        type="password"
                                        class="input"
                                        autocomplete="current-password"
                                    />
                                </div>

                                <div>
                                    <label class="label" for="profile-new">New password</label>
                                    <input
                                        id="profile-new"
                                        v-model="passwords.password"
                                        type="password"
                                        class="input"
                                        autocomplete="new-password"
                                    />
                                </div>

                                <div>
                                    <label class="label" for="profile-confirm">Repeat the new password</label>
                                    <input
                                        id="profile-confirm"
                                        v-model="passwords.password_confirmation"
                                        type="password"
                                        class="input"
                                        autocomplete="new-password"
                                    />
                                </div>

                                <p v-if="passwordError" class="text-xs font-medium text-rose-600">{{ passwordError }}</p>
                                <p v-else class="text-[11px] leading-relaxed text-slate-400">
                                    At least six characters. Changing it does not sign you out of this device.
                                </p>

                                <button
                                    type="submit"
                                    class="btn btn-secondary btn-sm"
                                    :disabled="savingPassword || !canChangePassword"
                                >
                                    <Loader2 v-if="savingPassword" class="h-4 w-4 animate-spin" />
                                    <KeyRound v-else class="h-4 w-4" />
                                    Update password
                                </button>
                            </form>
                        </div>
                    </section>
                </div>

                <!-- ------------------------------------------ the record itself -->
                <div class="space-y-5 lg:col-span-2">
                    <section class="card">
                        <div class="card-header">
                            <div class="min-w-0">
                                <p class="card-title">Account details</p>
                                <p class="card-subtitle">The name and the contact details the office keeps</p>
                            </div>
                            <CircleUser class="h-4 w-4 text-slate-300 dark:text-slate-600" />
                        </div>

                        <div class="card-body grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="label" for="profile-name">Full name</label>
                                <input
                                    id="profile-name"
                                    v-model="form.name"
                                    type="text"
                                    class="input"
                                    maxlength="255"
                                    placeholder="Sok Dara"
                                />
                            </div>

                            <div>
                                <label class="label" for="profile-email">Email address</label>
                                <input
                                    id="profile-email"
                                    v-model="form.email"
                                    type="email"
                                    class="input"
                                    maxlength="255"
                                    placeholder="you@example.com"
                                />
                            </div>

                            <div>
                                <label class="label" for="profile-phone">Phone</label>
                                <input
                                    id="profile-phone"
                                    v-model="form.phone"
                                    type="tel"
                                    class="input"
                                    maxlength="50"
                                    placeholder="012 345 678"
                                />
                            </div>

                            <div v-if="isStudent">
                                <label class="label" for="profile-facebook">Facebook account</label>
                                <input
                                    id="profile-facebook"
                                    v-model="studentForm.facebook"
                                    type="text"
                                    class="input"
                                    maxlength="255"
                                    placeholder="facebook.com/sok.dara"
                                />
                                <p class="mt-1 text-[11px] leading-relaxed text-slate-400">
                                    Where the office can reach you when your phone does not answer.
                                </p>
                            </div>

                            <div v-if="isStudent">
                                <label class="label">Student ID</label>
                                <p class="input flex items-center bg-slate-50 font-mono text-xs text-slate-500 dark:bg-white/5 dark:text-slate-400">
                                    {{ studentId }}
                                </p>
                            </div>
                        </div>
                    </section>

                    <!-- The identity card the office checks, and both sides of it. -->
                    <section v-if="isStudent" class="card">
                        <div class="card-header">
                            <div class="min-w-0">
                                <p class="card-title">Identity card</p>
                                <p class="card-subtitle">The number and the two photos the office keeps on file</p>
                            </div>
                            <IdCard class="h-4 w-4 text-slate-300 dark:text-slate-600" />
                        </div>

                        <div class="card-body space-y-4">
                            <div>
                                <label class="label" for="profile-identity">Identity card number</label>
                                <input
                                    id="profile-identity"
                                    v-model="studentForm.identity_card_number"
                                    type="text"
                                    class="input font-mono"
                                    maxlength="50"
                                    placeholder="010 234 567"
                                />
                                <p class="mt-1 text-[11px] leading-relaxed text-slate-400">
                                    Exactly as it is printed on the card. Only the office reads it.
                                </p>
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div v-for="slot in IDENTITY_SLOTS" :key="slot.key" class="space-y-2">
                                    <label class="label" :for="`profile-${slot.key}`">{{ slot.label }}</label>

                                    <img
                                        v-if="previews[slot.key] || student?.[slot.key]"
                                        :src="previews[slot.key] || mediaUrl(student?.[slot.key])"
                                        :alt="slot.label"
                                        class="h-28 w-full rounded-xl border border-slate-200 object-cover dark:border-white/10"
                                    />

                                    <input
                                        :id="`profile-${slot.key}`"
                                        type="file"
                                        accept="image/*,.heic,.heif"
                                        class="input py-1.5 text-xs"
                                        @change="pickIdentityPhoto(slot.key, $event)"
                                    />

                                    <button
                                        v-if="identityPhotos[slot.key]"
                                        type="button"
                                        class="btn btn-ghost btn-sm"
                                        @click="clearIdentityPhoto(slot.key)"
                                    >
                                        <X class="h-4 w-4" />
                                        Keep the one on file
                                    </button>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- What a student is studying. Only a student has this. -->
                    <section v-if="isStudent" class="card">
                        <div class="card-header">
                            <div class="min-w-0">
                                <p class="card-title">Study details</p>
                                <p class="card-subtitle">Studies, work, and who to call in an emergency</p>
                            </div>
                            <GraduationCap class="h-4 w-4 text-slate-300 dark:text-slate-600" />
                        </div>

                        <div class="card-body grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="label" for="profile-gender">Gender</label>
                                <select id="profile-gender" v-model="studentForm.gender" class="input">
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                </select>
                                <p class="mt-1 text-[11px] leading-relaxed text-slate-400">
                                    Beds are offered by it, so the office has to know.
                                </p>
                            </div>

                            <div>
                                <label class="label" for="profile-dob">Date of birth</label>
                                <input id="profile-dob" v-model="studentForm.date_of_birth" type="date" class="input" />
                            </div>

                            <div>
                                <label class="label" for="profile-university">University</label>
                                <input
                                    id="profile-university"
                                    v-model="studentForm.university"
                                    class="input"
                                    maxlength="255"
                                    placeholder="Royal University of Phnom Penh"
                                />
                            </div>

                            <div>
                                <label class="label" for="profile-faculty">Faculty</label>
                                <input
                                    id="profile-faculty"
                                    v-model="studentForm.faculty"
                                    class="input"
                                    maxlength="255"
                                    placeholder="Engineering"
                                />
                            </div>

                            <div>
                                <label class="label" for="profile-major">Major</label>
                                <input
                                    id="profile-major"
                                    v-model="studentForm.major"
                                    class="input"
                                    maxlength="255"
                                    placeholder="Information technology"
                                />
                            </div>

                            <div>
                                <label class="label" for="profile-year">Year of study</label>
                                <input
                                    id="profile-year"
                                    v-model="studentForm.year_of_study"
                                    class="input"
                                    maxlength="50"
                                    placeholder="3"
                                />
                            </div>

                            <div>
                                <label class="label" for="profile-study">Studies or work</label>
                                <select id="profile-study" v-model="studentForm.study_type" class="input">
                                    <option v-for="option in STUDY_TYPES" :key="option.value" :value="option.value">
                                        {{ option.label }}
                                    </option>
                                </select>
                            </div>

                            <div>
                                <label class="label" for="profile-workplace">Workplace</label>
                                <input
                                    id="profile-workplace"
                                    v-model="studentForm.workplace"
                                    class="input"
                                    maxlength="255"
                                    placeholder="Where you work, if you do"
                                />
                            </div>

                            <div>
                                <label class="label" for="profile-position">Position</label>
                                <input
                                    id="profile-position"
                                    v-model="studentForm.position"
                                    class="input"
                                    maxlength="255"
                                    placeholder="Cashier"
                                />
                            </div>

                            <div>
                                <label class="label" for="profile-contact-name">In an emergency, call</label>
                                <input
                                    id="profile-contact-name"
                                    v-model="studentForm.emergency_contact_name"
                                    class="input"
                                    maxlength="255"
                                    placeholder="A parent or a close relative"
                                />
                            </div>

                            <div>
                                <label class="label" for="profile-contact-phone">Their phone</label>
                                <input
                                    id="profile-contact-phone"
                                    v-model="studentForm.emergency_contact_phone"
                                    type="tel"
                                    class="input"
                                    maxlength="50"
                                    placeholder="012 345 678"
                                />
                            </div>
                        </div>
                    </section>

                    <!-- Only a resident parks something at the gate. -->
                    <section v-if="isStudent" class="card">
                        <div class="card-header">
                            <div class="min-w-0">
                                <p class="card-title">Vehicle</p>
                                <p class="card-subtitle">What the gate sees you arrive on</p>
                            </div>
                            <Bike class="h-4 w-4 text-slate-300 dark:text-slate-600" />
                        </div>

                        <div class="card-body space-y-4">
                            <div class="grid gap-4 sm:grid-cols-3">
                                <div>
                                    <label class="label" for="profile-vehicle">Vehicle</label>
                                    <select
                                        id="profile-vehicle"
                                        class="input"
                                        :value="studentForm.vehicle_type"
                                        @change="setVehicleType($event.target.value)"
                                    >
                                        <option v-for="option in VEHICLE_TYPES" :key="option.value" :value="option.value">
                                            {{ option.label }}
                                        </option>
                                    </select>
                                </div>

                                <div v-if="hasVehicle">
                                    <label class="label" for="profile-vehicle-model">Make and colour</label>
                                    <input
                                        id="profile-vehicle-model"
                                        v-model="studentForm.vehicle_model"
                                        class="input"
                                        maxlength="255"
                                        placeholder="Honda Dream, black"
                                    />
                                </div>

                                <div v-if="studentForm.vehicle_type === 'motorcycle'">
                                    <label class="label" for="profile-vehicle-plate">Plate number</label>
                                    <input
                                        id="profile-vehicle-plate"
                                        v-model="studentForm.vehicle_plate"
                                        class="input"
                                        maxlength="50"
                                        placeholder="1A-2345"
                                    />
                                </div>
                            </div>

                            <p v-if="!hasVehicle" class="text-[11px] leading-relaxed text-slate-400">
                                Pick a vehicle and the office will ask for its picture the next time you save.
                            </p>

                            <div v-else class="grid gap-4 sm:grid-cols-2">
                                <div v-for="slot in PHOTO_SLOTS" :key="slot.key" class="space-y-2">
                                    <label class="label" :for="`profile-${slot.key}`">{{ slot.label }}</label>

                                    <img
                                        v-if="previews[slot.key] || student?.[slot.key]"
                                        :src="previews[slot.key] || mediaUrl(student?.[slot.key])"
                                        :alt="slot.label"
                                        class="h-28 w-full rounded-xl border border-slate-200 object-cover dark:border-white/10"
                                    />

                                    <input
                                        :id="`profile-${slot.key}`"
                                        type="file"
                                        accept="image/*,.heic,.heif"
                                        class="input py-1.5 text-xs"
                                        @change="pickVehiclePhoto(slot.key, $event)"
                                    />

                                    <button
                                        v-if="photos[slot.key]"
                                        type="button"
                                        class="btn btn-ghost btn-sm"
                                        @click="clearVehiclePhoto(slot.key)"
                                    >
                                        <X class="h-4 w-4" />
                                        Keep the one on file
                                    </button>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Where the resident sleeps. Read only: beds belong to the office. -->
                    <section v-if="isStudent" class="card">
                        <div class="card-header">
                            <div class="min-w-0">
                                <p class="card-title">Where you live</p>
                                <p class="card-subtitle">Beds are handed out by the office, so this is theirs to change</p>
                            </div>
                            <DoorOpen class="h-4 w-4 text-slate-300 dark:text-slate-600" />
                        </div>

                        <div v-if="roomInfo.length" class="card-body grid gap-4 sm:grid-cols-3">
                            <div v-for="field in roomInfo" :key="field.label">
                                <p class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">
                                    {{ field.label }}
                                </p>
                                <p class="mt-0.5 text-sm font-medium text-slate-700 dark:text-slate-200">
                                    {{ field.value || '—' }}
                                </p>
                            </div>
                        </div>

                        <div v-else class="card-body text-sm text-slate-400 dark:text-slate-500">
                            No bed has been handed to you yet.
                        </div>
                    </section>

                    <!-- The floors a leader is answerable for. Read only. -->
                    <section v-if="isLeader" class="card">
                        <div class="card-header">
                            <div class="min-w-0">
                                <p class="card-title">Your floors</p>
                                <p class="card-subtitle">Handed to you by the dorm office</p>
                            </div>
                            <Building2 class="h-4 w-4 text-slate-300 dark:text-slate-600" />
                        </div>

                        <ul v-if="floors.length" class="card-body divide-y divide-slate-100 dark:divide-white/5">
                            <li
                                v-for="floor in floors"
                                :key="floor.id"
                                class="flex flex-wrap items-center justify-between gap-2 py-2.5 first:pt-0 last:pb-0"
                            >
                                <span class="min-w-0">
                                    <span class="block truncate text-sm font-semibold text-slate-700 dark:text-slate-200">
                                        {{ floor.name }}
                                    </span>
                                    <span class="block truncate text-xs text-slate-400">
                                        {{ floor.building?.name || 'No building on file' }}
                                    </span>
                                </span>
                                <AppBadge :status="floor.gender" />
                            </li>
                        </ul>

                        <div v-else class="card-body text-sm text-slate-400 dark:text-slate-500">
                            No floor has been handed to you yet.
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import {
    AlertTriangle,
    Bike,
    Building2,
    CircleUser,
    ClipboardList,
    DoorOpen,
    GraduationCap,
    IdCard,
    KeyRound,
    Loader2,
    Save,
    Undo2,
    X,
} from '@lucide/vue';
import { humanise, statusTone } from '~/utils/constants';
import { readablePhoto } from '~/utils/heic';

/*
|--------------------------------------------------------------------------
| My profile
|--------------------------------------------------------------------------
| The one page every role gets, whatever the menu looks like: an admin or a
| leader edits their account here, a student edits their account and the
| student record the office keeps about them (the identity card it was checked
| against, the studies, the emergency contact, the vehicle, the Facebook
| account). A student's bed is shown but never touched - the office hands beds
| out.
|
| The record comes from `/me` through the auth store, so the header, the
| sidebar and this page all read the same person. A save answers with the
| fresh user, which is written back into the store: the top bar's name and
| photo change the moment the office's copy does.
|
| The password form is the one thing the API cannot answer for us: a Google
| account has no local password to confirm, and `has_password` (sent by
| toAuthArray()) is what decides whether the field is shown.
*/

const auth = useAuthStore();
const api = useApi();
const toast = useToast();
const { formatDate, mediaUrl } = useFormat();

const loading = ref(false);
/** True once the first read has answered - a reload keeps the form on screen. */
const ready = ref(false);
const saving = ref(false);
const savingPassword = ref(false);
const error = ref('');
const passwordError = ref('');

const form = reactive({ name: '', email: '', phone: '', photo: '' });

const studentForm = reactive({
    identity_card_number: '',
    facebook: '',
    gender: 'male',
    date_of_birth: '',
    university: '',
    faculty: '',
    major: '',
    year_of_study: '',
    study_type: 'study',
    workplace: '',
    position: '',
    emergency_contact_name: '',
    emergency_contact_phone: '',
    vehicle_type: 'none',
    vehicle_plate: '',
    vehicle_model: '',
});

const passwords = reactive({ current_password: '', password: '', password_confirmation: '' });

/** Files only live in the browser until Save; they are never sent by a GET. */
const photoInput = ref(null);
const photoFile = ref(null);
const photos = reactive({ vehicle_photo_1: null, vehicle_photo_2: null });
/** The two sides of the identity card, picked but not yet saved. */
const identityPhotos = reactive({ identity_card_front: null, identity_card_back: null });

/**
 * What a picked file looks like before it has been uploaded.
 *
 * A picture that has only been chosen exists nowhere but in the browser, so it
 * is shown from the `blob:` address the browser gives it. Saving replaces it
 * with the address the API answers with; until then this is the only way for
 * the resident to see that they picked the right photo.
 */
const previews = reactive({
    photo: '',
    identity_card_front: '',
    identity_card_back: '',
    vehicle_photo_1: '',
    vehicle_photo_2: '',
});

/** Which pick each slot is on, so a slow HEIC conversion cannot win a race. */
const picks = {};

/** Where a slot's file waits until Save. */
function storeFor(key) {
    if (key === 'photo') return (file) => (photoFile.value = file);
    if (key in identityPhotos) return (file) => (identityPhotos[key] = file);

    return (file) => (photos[key] = file);
}

/**
 * Take a picked photo: remember it for Save, and show it.
 *
 * An iPhone photo is a HEIC, which this browser cannot draw - it would be an
 * empty box on screen and a file only Cloudinary could make sense of on the way
 * out. `readablePhoto` turns it into a WebP first (see utils/heic.js), so what
 * is previewed and what is uploaded are the same bytes. Anything else is
 * remembered untouched.
 */
async function pickInto(key, file) {
    const pick = (picks[key] = (picks[key] || 0) + 1);
    const remember = storeFor(key);

    if (previews[key]) URL.revokeObjectURL(previews[key]);
    previews[key] = '';
    remember(file || null);

    if (!file) return;

    const ready = await readablePhoto(file);

    if (picks[key] !== pick) return; // a newer photo was picked meanwhile

    remember(ready.file);

    if (ready.preview) {
        previews[key] = URL.createObjectURL(ready.preview);

        return;
    }

    toast.info(
        'Photo kept',
        'This browser cannot show an iPhone photo, but it uploads fine.',
    );
}

function clearPreviews() {
    Object.keys(previews).forEach((key) => {
        if (previews[key]) URL.revokeObjectURL(previews[key]);
        previews[key] = '';
    });
}

onBeforeUnmount(clearPreviews);

/** The values the API last confirmed, so Save can be offered only when it matters. */
const snapshot = ref('');

const STUDY_TYPES = [
    { value: 'study', label: 'Studying only' },
    { value: 'work', label: 'Working only' },
    { value: 'work_study', label: 'Studying and working' },
];

const VEHICLE_TYPES = [
    { value: 'none', label: 'No vehicle' },
    { value: 'motorcycle', label: 'Motorcycle' },
    { value: 'bicycle', label: 'Bicycle' },
];

const PHOTO_SLOTS = [
    { key: 'vehicle_photo_1', label: 'The vehicle, side on' },
    { key: 'vehicle_photo_2', label: 'The number plate' },
];

const IDENTITY_SLOTS = [
    { key: 'identity_card_front', label: 'Front side' },
    { key: 'identity_card_back', label: 'Back side' },
];

/* ------------------------------------------------------------------ who */

const isStudent = computed(() => auth.isStudent);
const isLeader = computed(() => auth.isLeader);
const role = computed(() => auth.role || 'student');
const roleLabel = computed(() => humanise(role.value));
const roleTone = computed(() => statusTone(role.value));

const student = computed(() => auth.studentProfile);
const floors = computed(() => auth.leaderFloors);

/** The number the office files a resident under. Not editable here. */
const studentId = computed(() => student.value?.student_id || 'Not assigned yet');

/**
 * What the API still finds missing from the record.
 *
 * Registration asks for the whole record, but the studies, the workplace and
 * the emergency contact are optional there - a student who skipped them lands
 * here with an unfinished profile; `profile_completion` (see
 * App\Models\Student) is the API's own answer to "what is left", rather than a
 * second list written in this page.
 */
const completion = computed(() => student.value?.profile_completion || null);
const missingLabels = computed(() =>
    (completion.value?.missing || []).map((item) => item.label).join(', '),
);

/** Where "Fill in the next one" sends the cursor, per part of the checklist. */
const COMPLETION_TARGETS = {
    identity_card: 'profile-identity',
    studies: 'profile-university',
    emergency_contact: 'profile-contact-name',
    facebook: 'profile-facebook',
    vehicle_photos: 'profile-vehicle',
};

function fillNext() {
    const next = completion.value?.missing?.[0];
    const host = next ? document.getElementById(COMPLETION_TARGETS[next.key]) : null;

    if (!host) return;

    host.scrollIntoView({ behavior: 'smooth', block: 'center' });
    host.focus?.({ preventScroll: true });
}

/**
 * Whether the account has a local password at all.
 *
 * The flag is the API's own answer (`has_password`). A cached user from before
 * that flag existed falls back to the Google column, which is the only other
 * way an account can end up without a password.
 */
const usesGoogle = computed(() => Boolean(auth.user?.uses_google));
const hasPassword = computed(() => auth.user?.has_password ?? !usesGoogle.value);

/** The photo already on file, or the one just picked, so the drop shows it. */
const avatarPhoto = computed(() => previews.photo || form.photo);

const hasVehicle = computed(() => studentForm.vehicle_type !== 'none');

const badges = computed(() => {
    const list = [];

    if (usesGoogle.value) list.push({ label: 'Google sign-in', tone: 'sky' });

    const record = student.value;
    if (record?.student_id) list.push({ label: record.student_id, tone: 'slate' });
    if (record?.status && record.status !== 'active') {
        list.push({ label: humanise(record.status), tone: statusTone(record.status) });
    }

    return list;
});

const subtitle = computed(() => {
    if (isStudent.value) return 'Your account, your studies, and the bed the office gave you';
    if (isLeader.value) return 'Your account, and the floors you are answerable for';

    return 'Your account in the dorm office';
});

/** The bed, the room and the floor, as the office files them. Read only. */
const roomInfo = computed(() => {
    const record = student.value;
    const bed = record?.bed;
    if (!bed?.room) return [];

    const room = bed.room;
    const floor = room.floor || {};
    const building = floor.building || {};
    const dorm = building.dorm || {};

    return [
        { label: 'Dormitory', value: dorm.name },
        { label: 'Building', value: building.name },
        { label: 'Floor', value: floor.name },
        { label: 'Room', value: room.room_number },
        { label: 'Bed', value: bed.bed_number },
        { label: 'Checked in', value: record.check_in_date ? formatDate(record.check_in_date) : '' },
    ];
});

/** What Save would send, including which files are waiting. */
function fingerprint() {
    const record = isStudent.value
        ? [
              studentForm,
              Boolean(photos.vehicle_photo_1),
              Boolean(photos.vehicle_photo_2),
              Boolean(identityPhotos.identity_card_front),
              Boolean(identityPhotos.identity_card_back),
          ]
        : null;

    return JSON.stringify([form, record, Boolean(photoFile.value)]);
}

const dirty = computed(() => ready.value && snapshot.value !== fingerprint());

/** A new password is only offered once the two entries match. */
const canChangePassword = computed(
    () =>
        passwords.password.length >= 6 &&
        passwords.password === passwords.password_confirmation &&
        (!hasPassword.value || passwords.current_password.length > 0),
);

/* ------------------------------------------------------- reading it back */

/**
 * Fill every field from one API user.
 *
 * `date_of_birth` arrives as a date cast - a full ISO string - and an
 * <input type="date"> only understands the first ten characters of it.
 */
function hydrate(user) {
    form.name = user?.name || '';
    form.email = user?.email || '';
    form.phone = user?.phone || '';
    form.photo = user?.photo || '';

    const record = user?.student;
    if (record) {
        studentForm.identity_card_number = record.identity_card_number || '';
        studentForm.facebook = record.facebook || '';
        studentForm.gender = record.gender || 'male';
        studentForm.date_of_birth = record.date_of_birth ? String(record.date_of_birth).slice(0, 10) : '';
        studentForm.university = record.university || '';
        studentForm.faculty = record.faculty || '';
        studentForm.major = record.major || '';
        studentForm.year_of_study = record.year_of_study || '';
        studentForm.study_type = record.study_type || 'study';
        studentForm.workplace = record.workplace || '';
        studentForm.position = record.position || '';
        studentForm.emergency_contact_name = record.emergency_contact_name || '';
        studentForm.emergency_contact_phone = record.emergency_contact_phone || '';
        studentForm.vehicle_type = record.vehicle_type || 'none';
        studentForm.vehicle_plate = record.vehicle_plate || '';
        studentForm.vehicle_model = record.vehicle_model || '';
    }

    clearFiles();
    snapshot.value = fingerprint();
}

async function reload() {
    loading.value = true;
    error.value = '';

    try {
        hydrate(await auth.fetchMe());
    } catch (issue) {
        error.value = apiErrorMessage(issue, 'Your account could not be read.');
    } finally {
        loading.value = false;
        ready.value = true;
    }
}

/** Put the office's copy back on screen, throwing the edits away. */
function reset() {
    hydrate(auth.user);
    toast.info('Nothing was saved', 'The form is back to what the office holds.');
}

/** The pickers: the browser's file is kept here until Save. */
function pickPhoto(event) {
    const [file] = event.target.files || [];

    return pickInto('photo', file || null);
}

function pickVehiclePhoto(key, event) {
    const [file] = event.target.files || [];

    return pickInto(key, file || null);
}

function pickIdentityPhoto(key, event) {
    const [file] = event.target.files || [];

    return pickInto(key, file || null);
}

function clearVehiclePhoto(key) {
    return pickInto(key, null);
}

function clearIdentityPhoto(key) {
    return pickInto(key, null);
}

function clearPhoto() {
    if (photoInput.value) photoInput.value.value = '';

    return pickInto('photo', null);
}

function clearFiles() {
    clearPhoto();
    photos.vehicle_photo_1 = null;
    photos.vehicle_photo_2 = null;
    identityPhotos.identity_card_front = null;
    identityPhotos.identity_card_back = null;
    clearPreviews();
}

/** Only a motorcycle keeps a plate; nothing keeps a picture of a missing one. */
function setVehicleType(value) {
    studentForm.vehicle_type = value;

    if (value !== 'motorcycle') studentForm.vehicle_plate = '';

    if (value === 'none') {
        studentForm.vehicle_model = '';
        clearVehiclePhoto('vehicle_photo_1');
        clearVehiclePhoto('vehicle_photo_2');
    }
}

/* --------------------------------------------------------------- saving it */

function hasFiles() {
    return Boolean(
        photoFile.value ||
            photos.vehicle_photo_1 ||
            photos.vehicle_photo_2 ||
            identityPhotos.identity_card_front ||
            identityPhotos.identity_card_back,
    );
}

/**
 * The same fields, as multipart.
 *
 * A picked picture can only travel in a multipart body, and PHP does not fill
 * `$_FILES` for a PUT, so the route allows POST and that is what is used.
 * Blank values are sent as empty strings, which is what the API expects for a
 * field the resident cleared.
 */
function toFormData(payload) {
    const body = new FormData();

    Object.entries(payload).forEach(([key, value]) => {
        body.append(key, value === null || value === undefined ? '' : value);
    });

    if (photoFile.value) body.append('photo', photoFile.value);
    if (photos.vehicle_photo_1) body.append('vehicle_photo_1', photos.vehicle_photo_1);
    if (photos.vehicle_photo_2) body.append('vehicle_photo_2', photos.vehicle_photo_2);
    if (identityPhotos.identity_card_front) body.append('identity_card_front', identityPhotos.identity_card_front);
    if (identityPhotos.identity_card_back) body.append('identity_card_back', identityPhotos.identity_card_back);

    return body;
}

async function save() {
    const name = form.name.trim();
    const email = form.email.trim();

    if (!name || !email) {
        toast.error('The name and the email cannot be left out', 'Every account is found by them.');
        return;
    }

    saving.value = true;

    const payload = { name, email, phone: form.phone || '' };
    if (isStudent.value) Object.assign(payload, studentForm);

    try {
        const data = await api.post('/profile', hasFiles() ? toFormData(payload) : payload);

        // The answer is the office's copy: it replaces what the store holds, so
        // the name and the photo in the top bar change with it.
        auth.setUser(data.user);
        hydrate(data.user);

        toast.success('Profile saved', 'The office sees the change from now on.');
    } catch (issue) {
        toast.fromError(issue, 'Your profile could not be saved');
    } finally {
        saving.value = false;
    }
}

async function savePassword() {
    if (!canChangePassword.value) return;

    savingPassword.value = true;
    passwordError.value = '';

    try {
        await api.put('/profile/password', {
            // A Google account has nothing to confirm; the API only asks an
            // account that has a password of its own.
            current_password: hasPassword.value ? passwords.current_password : '',
            password: passwords.password,
            password_confirmation: passwords.password_confirmation,
        });

        passwords.current_password = '';
        passwords.password = '';
        passwords.password_confirmation = '';

        toast.success('Password updated', 'Use it the next time you sign in.');
    } catch (issue) {
        passwordError.value = apiErrorMessage(issue, 'The password could not be changed.');
    } finally {
        savingPassword.value = false;
    }
}

/*
| The middleware already read /me for the page to open at all; reading it once
| here is what makes a hard refresh and a return from the office's desk show
| the same, current copy of the record.
*/
onMounted(reload);
</script>

