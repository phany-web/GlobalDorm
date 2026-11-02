<!--
|--------------------------------------------------------------------------
| Create a student account
|--------------------------------------------------------------------------
| The only page a visitor may write to without signing in. It asks for the
| whole record in three steps - the account, the studies and what the student
| keeps at the dorm, then the identity card, the Facebook account and the
| password - and then stops: `POST /api/register` answers with `pending: true`,
| not a token, because a self-registered account cannot sign in until an admin
| approves it (see /dashboard/approvals).
|
| The phone, the date of birth, the person to call with their phone and the
| Facebook account are required - the office cannot run the dorm without them.
| So are the university, the major and the year, but only for a student who
| says they study: somebody who only works is asked where and what they do
| instead, and may leave both blank. The two sections follow that answer, and
| utils/registration.js decides what each answer costs.
|
| The rules live in utils/registration.js, so the page is markup and one
| submit. Photos travel as multipart, which is why the payload is FormData and
| not JSON.
-->
<template>
    <div>
        <!-- ------------------------------------------------- Waiting for approval -->
        <div v-if="submitted" class="animate-rise">
            <div
                class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-amber-50 text-amber-500 dark:bg-amber-500/10 dark:text-amber-300"
            >
                <Clock class="h-6 w-6" />
            </div>

            <h1 class="text-center text-2xl font-extrabold tracking-tight">
                {{ tc('Application sent') }}
            </h1>
            <p
                class="mt-2 text-center text-sm leading-relaxed text-slate-500 dark:text-slate-400"
            >
                {{ t('register.sentBody', { name: dormName }) }}
            </p>

            <div
                class="mt-6 rounded-2xl border border-slate-200/80 bg-slate-50/70 p-5 dark:border-white/10 dark:bg-white/5"
            >
                <p
                    class="text-xs font-bold tracking-wide text-slate-400 uppercase"
                >
                    {{ tc('What happens next') }}
                </p>
                <ol class="mt-3 space-y-3">
                    <li
                        v-for="(step, index) in pendingSteps"
                        :key="index"
                        class="flex items-start gap-3"
                    >
                        <span
                            class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand-50 text-[11px] font-bold text-brand-600 dark:bg-brand-500/10 dark:text-brand-300"
                        >
                            {{ index + 1 }}
                        </span>
                        <span
                            class="text-xs leading-relaxed text-slate-600 dark:text-slate-300"
                            >{{ step }}</span
                        >
                    </li>
                </ol>

                <div
                    class="mt-4 flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50/70 px-3.5 py-3 dark:border-amber-500/30 dark:bg-amber-500/10"
                >
                    <ShieldCheck
                        class="mt-px h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400"
                    />
                    <p
                        class="text-[11px] leading-relaxed text-amber-800 dark:text-amber-200"
                    >
                        {{ tc('Sign in with') }}
                        <span class="font-semibold break-all">{{
                            submittedEmail
                        }}</span>
                        once you have been approved. Until then the sign-in page
                        will tell you the account is still waiting.
                    </p>
                </div>
            </div>

            <div class="mt-5 space-y-2">
                <NuxtLink to="/login" class="btn btn-primary w-full">
                    <LogIn class="h-4 w-4" />
                    {{ tc('Back to sign in') }}
                </NuxtLink>
                <button
                    type="button"
                    class="btn btn-ghost w-full text-xs"
                    @click="registerAnother"
                >
                    {{ tc('Register another student') }}
                </button>
            </div>
        </div>

        <!-- ------------------------------------------------------------ The form -->
        <template v-else>
            <h1 class="text-2xl font-extrabold tracking-tight">
                {{ tc('Create an account') }}
            </h1>

            <!-- Which step you are on, and what is still ahead. -->
            <ol class="mt-5 flex items-center gap-1.5">
                <li
                    v-for="(item, index) in steps"
                    :key="item.key"
                    class="flex items-center gap-1.5"
                    :class="index < steps.length - 1 ? 'flex-1' : ''"
                >
                    <button
                        type="button"
                        class="flex min-w-0 items-center gap-1.5 rounded-lg py-1 text-left transition-opacity"
                        :class="
                            index <= reached
                                ? 'hover:opacity-75'
                                : 'cursor-not-allowed'
                        "
                        :disabled="busy || index > reached"
                        :aria-current="index === step ? 'step' : undefined"
                        @click="goTo(index)"
                    >
                        <span
                            class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[11px] font-bold ring-1 ring-inset"
                            :class="
                                index < step
                                    ? 'bg-emerald-500 text-white ring-emerald-500'
                                    : index === step
                                      ? 'bg-brand-600 text-white ring-brand-600'
                                      : 'bg-white text-slate-400 ring-slate-200 dark:bg-white/5 dark:ring-white/10'
                            "
                        >
                            <Check v-if="index < step" class="h-3 w-3" />
                            <template v-else>{{ index + 1 }}</template>
                        </span>
                        <span
                            class="truncate text-[11px] font-semibold"
                            :class="
                                index === step
                                    ? 'text-slate-800 dark:text-slate-100'
                                    : 'text-slate-400'
                            "
                        >
                            {{ item.short }}
                        </span>
                    </button>
                    <span
                        v-if="index < steps.length - 1"
                        class="h-px flex-1 rounded bg-slate-200 dark:bg-white/10"
                    />
                </li>
            </ol>

            <div
                v-if="banner"
                class="mt-4 flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-3 text-xs leading-relaxed text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300"
                role="alert"
            >
                <CircleAlert class="mt-px h-4 w-4 shrink-0" />
                <span>{{ banner }}</span>
            </div>

            <form class="mt-5" novalidate @submit.prevent="submit">
                <!-- 1. The account -->
                <section v-show="step === 0" class="space-y-4">
                    <header class="flex items-center gap-2.5">
                        <span
                            class="icon-chip icon-chip-sm bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-300"
                        >
                            <UserRound class="h-4 w-4" />
                        </span>
                        <div class="min-w-0">
                            <h2
                                class="text-sm font-bold tracking-tight text-slate-800 dark:text-slate-100"
                            >
                                {{ tc('Your account') }}
                            </h2>
                        </div>
                    </header>

                    <div
                        class="flex flex-wrap items-center gap-3 rounded-2xl border border-slate-200/80 bg-slate-50/70 p-3 dark:border-white/10 dark:bg-white/5"
                    >
                        <AppAvatar
                            size="md"
                            :name="form.full_name || 'Student'"
                            :photo="preview.photo"
                        />
                        <div class="min-w-0 flex-1">
                            <p
                                class="text-xs font-semibold text-slate-700 dark:text-slate-200"
                            >
                                {{ tc('A photo of you') }}
                                <span class="font-normal text-slate-400"
                                    >(optional)</span
                                >
                            </p>
                            <div class="mt-2 flex flex-wrap gap-2">
                                <label
                                    class="btn btn-secondary btn-sm cursor-pointer"
                                >
                                    <Camera class="h-3.5 w-3.5" />
                                    {{
                                        files.photo
                                            ? "Choose another"
                                            : "Choose a photo"
                                    }}
                                    <input
                                        type="file"
                                        accept="image/*,.heic,.heif"
                                        class="sr-only"
                                        @change="pick($event, 'photo')"
                                    />
                                </label>
                                <button
                                    v-if="files.photo"
                                    type="button"
                                    class="btn btn-ghost btn-sm"
                                    @click="clearFile('photo')"
                                >
                                    {{ tc('Remove') }}
                                </button>
                            </div>
                            <!-- The avatar falls back to initials, so say what happened. -->
                            <p
                                v-if="preparing.photo || unreadable.photo"
                                class="mt-1.5 text-[10px] font-medium text-slate-400"
                            >
                                {{
                                    preparing.photo
                                        ? tc('Preparing the photo…')
                                        : tc(
                                              'No preview in this browser - it still uploads',
                                          )
                                }}
                            </p>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div id="field-full_name" class="sm:col-span-2">
                            <label class="label" for="reg-full_name"
                                >{{ tc('Full name') }}</label
                            >
                            <input
                                id="reg-full_name"
                                v-model="form.full_name"
                                class="input"
                                type="text"
                                autocomplete="name"
                                placeholder="Sok Dara"
                                :disabled="busy"
                            />
                            <p
                                v-if="errors.full_name"
                                class="mt-1 text-[11px] font-medium text-rose-600 dark:text-rose-400"
                            >
                                {{ errors.full_name }}
                            </p>
                        </div>

                        <div id="field-email">
                            <label class="label" for="reg-email">{{ tc('Email') }}</label>
                            <input
                                id="reg-email"
                                v-model="form.email"
                                class="input"
                                type="email"
                                autocomplete="email"
                                placeholder="you@example.com"
                                :disabled="busy"
                            />
                            <p
                                v-if="errors.email"
                                class="mt-1 text-[11px] font-medium text-rose-600 dark:text-rose-400"
                            >
                                {{ errors.email }}
                            </p>
                        </div>

                        <div id="field-phone">
                            <label class="label" for="reg-phone">{{ tc('Phone') }}</label>
                            <input
                                id="reg-phone"
                                v-model="form.phone"
                                class="input"
                                type="tel"
                                autocomplete="tel"
                                placeholder="012 345 678"
                                :disabled="busy"
                            />
                            <p
                                v-if="errors.phone"
                                class="mt-1 text-[11px] font-medium text-rose-600 dark:text-rose-400"
                            >
                                {{ errors.phone }}
                            </p>
                        </div>

                        <div id="field-gender">
                            <label class="label" for="reg-gender">{{ tc('Gender') }}</label>
                            <AppSelect
                                id="reg-gender"
                                v-model="form.gender"
                                class="input"
                                :disabled="busy"
                            >
                                <option value="male">{{ tc('Male') }}</option>
                                <option value="female">{{ tc('Female') }}</option>
                            </AppSelect>
                            <p
                                v-if="errors.gender"
                                class="mt-1 text-[11px] font-medium text-rose-600 dark:text-rose-400"
                            >
                                {{ errors.gender }}
                            </p>
                        </div>

                        <div id="field-date_of_birth">
                            <label class="label" for="reg-date_of_birth"
                                >{{ tc('Date of birth') }}</label
                            >
                            <input
                                id="reg-date_of_birth"
                                v-model="form.date_of_birth"
                                class="input"
                                type="date"
                                :max="today"
                                :disabled="busy"
                            />
                            <p
                                v-if="errors.date_of_birth"
                                class="mt-1 text-[11px] font-medium text-rose-600 dark:text-rose-400"
                            >
                                {{ errors.date_of_birth }}
                            </p>
                            <p
                                v-else-if="age !== null"
                                class="mt-1 text-[11px] text-slate-400"
                            >
                                {{ t('register.yearsOld', { age }) }}
                            </p>
                        </div>
                    </div>
                </section>

                <!-- 2. Studies, work and what is kept at the dorm -->
                <section v-show="step === 1" class="space-y-4">
                    <header class="flex items-center gap-2.5">
                        <span
                            class="icon-chip icon-chip-sm bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-300"
                        >
                            <GraduationCap class="h-4 w-4" />
                        </span>
                        <div class="min-w-0">
                            <h2
                                class="text-sm font-bold tracking-tight text-slate-800 dark:text-slate-100"
                            >
                                {{ tc('Studies and what you keep here') }}
                            </h2>
                        </div>
                    </header>

                    <div id="field-study_type">
                        <span class="label">{{ tc('What you do') }}</span>
                        <div class="grid gap-2 sm:grid-cols-3">
                            <button
                                v-for="option in STUDY_TYPES"
                                :key="option.key"
                                type="button"
                                class="rounded-xl border px-2 py-2 text-[11px] font-semibold transition-colors"
                                :class="
                                    form.study_type === option.key
                                        ? 'border-brand-500 bg-brand-50 text-brand-700 dark:border-brand-400/60 dark:bg-brand-500/15 dark:text-brand-200'
                                        : 'border-slate-200 bg-white text-slate-500 hover:border-slate-300 dark:border-white/10 dark:bg-white/5 dark:text-slate-400'
                                "
                                :disabled="busy"
                                @click="chooseStudyType(option.key)"
                            >
                                {{ tc(option.label) }}
                            </button>
                        </div>
                        <p
                            v-if="errors.study_type"
                            class="mt-1 text-[11px] font-medium text-rose-600 dark:text-rose-400"
                        >
                            {{ errors.study_type }}
                        </p>
                    </div>

                    <!--
                      | What is asked here follows what the student said they do.
                      | Somebody who studies is asked where, what and which year,
                      | and all three are required - the office files students by
                      | university and by year. Somebody who only works is not
                      | asked any of them (see studiesAt() in
                      | utils/registration.js, which the rules and the payload
                      | read too).
                    -->
                    <div v-if="studiesAt(form)" class="grid gap-4 sm:grid-cols-2">
                        <div id="field-university">
                            <label class="label" for="reg-university">{{ tc('University') }}</label>
                            <input
                                id="reg-university"
                                v-model="form.university"
                                class="input"
                                type="text"
                                placeholder="Royal University of Phnom Penh"
                                :disabled="busy"
                            />
                            <p
                                v-if="errors.university"
                                class="mt-1 text-[11px] font-medium text-rose-600 dark:text-rose-400"
                            >
                                {{ errors.university }}
                            </p>
                        </div>

                        <div id="field-major">
                            <label class="label" for="reg-major">{{ tc('Major') }}</label>
                            <input
                                id="reg-major"
                                v-model="form.major"
                                class="input"
                                type="text"
                                placeholder="Information Technology"
                                :disabled="busy"
                            />
                            <p
                                v-if="errors.major"
                                class="mt-1 text-[11px] font-medium text-rose-600 dark:text-rose-400"
                            >
                                {{ errors.major }}
                            </p>
                        </div>

                        <div id="field-year_of_study">
                            <label class="label" for="reg-year_of_study">{{ tc('Year of study') }}</label>
                            <AppSelect
                                id="reg-year_of_study"
                                v-model="form.year_of_study"
                                class="input"
                                :disabled="busy"
                            >
                                <option value="">{{ tc('Choose a year') }}</option>
                                <option
                                    v-for="year in STUDY_YEARS"
                                    :key="year"
                                    :value="year"
                                >
                                    {{ year }}
                                </option>
                            </AppSelect>
                            <p
                                v-if="errors.year_of_study"
                                class="mt-1 text-[11px] font-medium text-rose-600 dark:text-rose-400"
                            >
                                {{ errors.year_of_study }}
                            </p>
                        </div>
                    </div>

                    <!--
                      | Somebody who works is asked where and what they do, and
                      | neither is required: a student may be between jobs on the
                      | day they register. Nobody who only studies is asked.
                    -->
                    <div v-if="worksAt(form)" class="grid gap-4 sm:grid-cols-2">
                        <div id="field-workplace">
                            <label class="label" for="reg-workplace">
                                {{ tc('Workplace') }}
                                <span class="font-normal text-slate-400"
                                    >(optional)</span
                                >
                            </label>
                            <input
                                id="reg-workplace"
                                v-model="form.workplace"
                                class="input"
                                type="text"
                                :placeholder="tc('Company, shop or factory')"
                                :disabled="busy"
                            />
                            <p
                                v-if="errors.workplace"
                                class="mt-1 text-[11px] font-medium text-rose-600 dark:text-rose-400"
                            >
                                {{ errors.workplace }}
                            </p>
                        </div>

                        <div id="field-position">
                            <label class="label" for="reg-position">
                                {{ tc('Position') }}
                                <span class="font-normal text-slate-400"
                                    >(optional)</span
                                >
                            </label>
                            <input
                                id="reg-position"
                                v-model="form.position"
                                class="input"
                                type="text"
                                :placeholder="tc('Barista, cashier, intern…')"
                                :disabled="busy"
                            />
                            <p
                                v-if="errors.position"
                                class="mt-1 text-[11px] font-medium text-rose-600 dark:text-rose-400"
                            >
                                {{ errors.position }}
                            </p>
                        </div>
                    </div>

                    <div
                        class="rounded-2xl border border-slate-200/80 bg-slate-50/60 p-4 dark:border-white/10 dark:bg-white/5"
                    >
                        <div class="flex items-center gap-2">
                            <Bike class="h-3.5 w-3.5 text-slate-400" />
                            <p
                                class="text-[11px] font-bold tracking-wide text-slate-400 uppercase"
                            >
                                {{ tc('Vehicle at the dorm') }}
                            </p>
                        </div>

                        <div
                            id="field-vehicle_type"
                            class="mt-2.5 grid gap-2 sm:grid-cols-3"
                        >
                            <button
                                v-for="option in VEHICLE_TYPES"
                                :key="option.key"
                                type="button"
                                class="rounded-xl border px-2 py-2 text-[11px] font-semibold transition-colors"
                                :class="
                                    form.vehicle_type === option.key
                                        ? 'border-brand-500 bg-brand-50 text-brand-700 dark:border-brand-400/60 dark:bg-brand-500/15 dark:text-brand-200'
                                        : 'border-slate-200 bg-white text-slate-500 hover:border-slate-300 dark:border-white/10 dark:bg-white/5 dark:text-slate-400'
                                "
                                :disabled="busy"
                                @click="chooseVehicle(option.key)"
                            >
                                {{ tc(option.label) }}
                            </button>
                        </div>
                        <p
                            v-if="errors.vehicle_type"
                            class="mt-1 text-[11px] font-medium text-rose-600 dark:text-rose-400"
                        >
                            {{ errors.vehicle_type }}
                        </p>

                        <template v-if="wantsVehicle(form)">
                            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                <div
                                    v-if="form.vehicle_type === 'motorcycle'"
                                    id="field-vehicle_plate"
                                >
                                    <label class="label" for="reg-vehicle_plate"
                                        >{{ tc('Plate number') }}</label
                                    >
                                    <input
                                        id="reg-vehicle_plate"
                                        v-model="form.vehicle_plate"
                                        class="input font-mono uppercase"
                                        type="text"
                                        placeholder="1A-2345"
                                        :disabled="busy"
                                    />
                                    <p
                                        v-if="errors.vehicle_plate"
                                        class="mt-1 text-[11px] font-medium text-rose-600 dark:text-rose-400"
                                    >
                                        {{ errors.vehicle_plate }}
                                    </p>
                                </div>

                                <div id="field-vehicle_model">
                                    <label class="label" for="reg-vehicle_model"
                                        >{{ tc('Model and colour') }}</label
                                    >
                                    <input
                                        id="reg-vehicle_model"
                                        v-model="form.vehicle_model"
                                        class="input"
                                        type="text"
                                        placeholder="Honda Dream, black"
                                        :disabled="busy"
                                    />
                                    <p
                                        v-if="errors.vehicle_model"
                                        class="mt-1 text-[11px] font-medium text-rose-600 dark:text-rose-400"
                                    >
                                        {{ errors.vehicle_model }}
                                    </p>
                                </div>
                            </div>

                            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                <div
                                    v-for="photo in VEHICLE_PHOTOS"
                                    :id="`field-${photo.key}`"
                                    :key="photo.key"
                                    class="rounded-xl border border-dashed border-slate-300 bg-white/60 p-3 dark:border-white/15 dark:bg-white/[0.02]"
                                >
                                    <p
                                        class="text-[11px] font-semibold text-slate-600 dark:text-slate-300"
                                    >
                                        {{ photo.label }}
                                    </p>
                                    <p
                                        class="text-[10px] leading-relaxed text-slate-400"
                                    >
                                        {{ photo.hint }}
                                    </p>

                                    <div
                                        class="mt-2 flex h-24 items-center justify-center overflow-hidden rounded-lg bg-slate-50 dark:bg-white/5"
                                    >
                                        <img
                                            v-if="preview[photo.key]"
                                            :src="preview[photo.key]"
                                            alt=""
                                            class="h-full w-full object-cover"
                                        />
                                        <!-- An iPhone photo is converted before it is shown. -->
                                        <p
                                            v-else-if="preparing[photo.key]"
                                            class="px-2 text-center text-[10px] font-medium text-slate-400"
                                        >
                                            <Loader2
                                                class="mx-auto mb-1 h-4 w-4 animate-spin"
                                            />
                                            {{ tc('Preparing the photo…') }}
                                        </p>
                                        <p
                                            v-else-if="unreadable[photo.key]"
                                            class="px-2 text-center text-[10px] font-medium text-slate-400"
                                        >
                                            {{
                                                tc(
                                                    'No preview in this browser - it still uploads',
                                                )
                                            }}
                                        </p>
                                        <ImagePlus
                                            v-else
                                            class="h-5 w-5 text-slate-300 dark:text-slate-600"
                                        />
                                    </div>

                                    <div class="mt-2 flex flex-wrap gap-2">
                                        <label
                                            class="btn btn-secondary btn-sm cursor-pointer"
                                        >
                                            <Camera class="h-3.5 w-3.5" />
                                            {{
                                                files[photo.key]
                                                    ? "Choose another"
                                                    : "Add photo"
                                            }}
                                            <input
                                                type="file"
                                                accept="image/*,.heic,.heif"
                                                class="sr-only"
                                                @change="
                                                    pick($event, photo.key)
                                                "
                                            />
                                        </label>
                                        <button
                                            v-if="files[photo.key]"
                                            type="button"
                                            class="btn btn-ghost btn-sm"
                                            @click="clearFile(photo.key)"
                                        >
                                            {{ tc('Remove') }}
                                        </button>
                                    </div>

                                    <p
                                        v-if="errors[photo.key]"
                                        class="mt-1 text-[11px] font-medium text-rose-600 dark:text-rose-400"
                                    >
                                        {{ errors[photo.key] }}
                                    </p>
                                </div>
                            </div>
                        </template>
                    </div>

                    <p class="label">{{ tc('In an emergency') }}</p>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div id="field-emergency_contact_name">
                            <label
                                class="label"
                                for="reg-emergency_contact_name"
                            >
                                {{ tc('Person to call') }}
                            </label>
                            <input
                                id="reg-emergency_contact_name"
                                v-model="form.emergency_contact_name"
                                class="input"
                                type="text"
                                :placeholder="tc('Parent or guardian')"
                                :disabled="busy"
                            />
                            <p
                                v-if="errors.emergency_contact_name"
                                class="mt-1 text-[11px] font-medium text-rose-600 dark:text-rose-400"
                            >
                                {{ errors.emergency_contact_name }}
                            </p>
                        </div>

                        <div id="field-emergency_contact_phone">
                            <label
                                class="label"
                                for="reg-emergency_contact_phone"
                            >
                                {{ tc('Their phone') }}
                            </label>
                            <input
                                id="reg-emergency_contact_phone"
                                v-model="form.emergency_contact_phone"
                                class="input"
                                type="tel"
                                placeholder="012 345 678"
                                :disabled="busy"
                            />
                            <p
                                v-if="errors.emergency_contact_phone"
                                class="mt-1 text-[11px] font-medium text-rose-600 dark:text-rose-400"
                            >
                                {{ errors.emergency_contact_phone }}
                            </p>
                        </div>
                    </div>
                </section>

                <!-- 3. The identity card, the Facebook account and the password -->
                <section v-show="step === 2" class="space-y-4">
                    <header class="flex items-center gap-2.5">
                        <span
                            class="icon-chip icon-chip-sm bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-300"
                        >
                            <IdCard class="h-4 w-4" />
                        </span>
                        <div class="min-w-0">
                            <h2
                                class="text-sm font-bold tracking-tight text-slate-800 dark:text-slate-100"
                            >
                                {{ tc('Your identity card and sign-in') }}
                            </h2>
                            <p
                                class="text-[11px] leading-relaxed text-slate-400"
                            >
                                {{ t('register.idBody') }}
                            </p>
                        </div>
                    </header>

                    <div id="field-identity_card_number">
                        <label class="label" for="reg-identity_card_number"
                            >{{ tc('Identity card number') }}</label
                        >
                        <input
                            id="reg-identity_card_number"
                            v-model="form.identity_card_number"
                            class="input font-mono"
                            type="text"
                            inputmode="numeric"
                            placeholder="010 234 567"
                            :disabled="busy"
                        />
                        <p
                            v-if="errors.identity_card_number"
                            class="mt-1 text-[11px] font-medium text-rose-600 dark:text-rose-400"
                        >
                            {{ errors.identity_card_number }}
                        </p>
                        <p
                            v-else
                            class="mt-1 text-[11px] leading-relaxed text-slate-400"
                        >
                            {{ t('register.idHint') }}
                        </p>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div
                            v-for="side in IDENTITY_CARD_SIDES"
                            :id="`field-${side.key}`"
                            :key="side.key"
                            class="rounded-xl border border-dashed border-slate-300 bg-white/60 p-3 dark:border-white/15 dark:bg-white/[0.02]"
                        >
                            <p
                                class="text-[11px] font-semibold text-slate-600 dark:text-slate-300"
                            >
                                {{ side.label }}
                            </p>
                            <p
                                class="text-[10px] leading-relaxed text-slate-400"
                            >
                                {{ side.hint }}
                            </p>

                            <div
                                class="mt-2 flex h-24 items-center justify-center overflow-hidden rounded-lg bg-slate-50 dark:bg-white/5"
                            >
                                <img
                                    v-if="preview[side.key]"
                                    :src="preview[side.key]"
                                    alt=""
                                    class="h-full w-full object-cover"
                                />
                                <!-- An iPhone photo is converted before it is shown. -->
                                <p
                                    v-else-if="preparing[side.key]"
                                    class="px-2 text-center text-[10px] font-medium text-slate-400"
                                >
                                    <Loader2 class="mx-auto mb-1 h-4 w-4 animate-spin" />
                                    {{ tc('Preparing the photo…') }}
                                </p>
                                <p
                                    v-else-if="unreadable[side.key]"
                                    class="px-2 text-center text-[10px] font-medium text-slate-400"
                                >
                                    {{
                                        tc(
                                            'No preview in this browser - it still uploads',
                                        )
                                    }}
                                </p>
                                <ImagePlus
                                    v-else
                                    class="h-5 w-5 text-slate-300 dark:text-slate-600"
                                />
                            </div>

                            <div class="mt-2 flex flex-wrap gap-2">
                                <label
                                    class="btn btn-secondary btn-sm cursor-pointer"
                                >
                                    <Camera class="h-3.5 w-3.5" />
                                    {{
                                        files[side.key]
                                            ? "Choose another"
                                            : "Add photo"
                                    }}
                                    <input
                                        type="file"
                                        accept="image/*,.heic,.heif"
                                        class="sr-only"
                                        @change="pick($event, side.key)"
                                    />
                                </label>
                                <button
                                    v-if="files[side.key]"
                                    type="button"
                                    class="btn btn-ghost btn-sm"
                                    @click="clearFile(side.key)"
                                >
                                    {{ tc('Remove') }}
                                </button>
                            </div>

                            <p
                                v-if="errors[side.key]"
                                class="mt-1 text-[11px] font-medium text-rose-600 dark:text-rose-400"
                            >
                                {{ errors[side.key] }}
                            </p>
                        </div>
                    </div>

                    <div id="field-facebook">
                        <label class="label" for="reg-facebook"
                            >{{ tc('Facebook account') }}</label
                        >
                        <input
                            id="reg-facebook"
                            v-model="form.facebook"
                            class="input"
                            type="text"
                            autocomplete="off"
                            placeholder="facebook.com/sok.dara"
                            :disabled="busy"
                        />
                        <p
                            v-if="errors.facebook"
                            class="mt-1 text-[11px] font-medium text-rose-600 dark:text-rose-400"
                        >
                            {{ errors.facebook }}
                        </p>
                        <p
                            v-else
                            class="mt-1 text-[11px] leading-relaxed text-slate-400"
                        >
                            Where the office can reach you when your phone does
                            not answer.
                        </p>
                    </div>

                    <div
                        class="space-y-3.5 rounded-2xl border border-slate-200/80 bg-slate-50/70 p-4 dark:border-white/10 dark:bg-white/5"
                    >
                        <div class="flex items-center gap-2">
                            <KeyRound class="h-3.5 w-3.5 text-slate-400" />
                            <p
                                class="text-[11px] font-bold tracking-wide text-slate-400 uppercase"
                            >
                                {{ tc('Your sign-in details') }}
                            </p>
                        </div>

                        <div id="field-password">
                            <label class="label" for="reg-password"
                                >{{ tc('Password') }}</label
                            >
                            <input
                                id="reg-password"
                                v-model="form.password"
                                class="input"
                                type="password"
                                autocomplete="new-password"
                                :placeholder="tc('At least 6 characters')"
                                :disabled="busy"
                            />
                            <p
                                v-if="errors.password"
                                class="mt-1 text-[11px] font-medium text-rose-600 dark:text-rose-400"
                            >
                                {{ errors.password }}
                            </p>
                        </div>

                        <div id="field-password_confirmation">
                            <label class="label" for="reg-password_confirmation"
                                >{{ tc('Password again') }}</label
                            >
                            <input
                                id="reg-password_confirmation"
                                v-model="form.password_confirmation"
                                class="input"
                                type="password"
                                autocomplete="new-password"
                                :placeholder="tc('Repeat the password')"
                                :disabled="busy"
                            />
                            <p
                                v-if="errors.password_confirmation"
                                class="mt-1 text-[11px] font-medium text-rose-600 dark:text-rose-400"
                            >
                                {{ errors.password_confirmation }}
                            </p>
                        </div>

                        <p
                            class="flex items-start gap-2 text-[11px] leading-relaxed text-slate-400"
                        >
                            <ShieldCheck
                                class="mt-px h-3.5 w-3.5 shrink-0 text-brand-500 dark:text-brand-300"
                            />
                            Nothing is sent until you press the button below,
                            and the account cannot sign in until the office
                            approves it. Keep this password: it is the one you
                            sign in with.
                        </p>
                    </div>
                </section>

                <!-- One primary action, whichever step you are on. -->
                <div
                    class="mt-5 flex items-center justify-between gap-3 border-t border-slate-200/80 pt-4 dark:border-white/10"
                >
                    <button
                        v-if="step > 0"
                        type="button"
                        class="btn btn-ghost btn-sm"
                        :disabled="busy"
                        @click="previous"
                    >
                        <ArrowLeft class="h-3.5 w-3.5" />
                        {{ tc('Back') }}
                    </button>
                    <span v-else class="text-[11px] font-medium text-slate-400"
                        >Step 1 of {{ steps.length }}</span
                    >

                    <div class="flex items-center gap-2.5">
                        <span
                            v-if="step < steps.length - 1"
                            class="hidden text-[11px] font-medium text-slate-400 sm:block"
                        >
                            Step {{ step + 1 }} of {{ steps.length }}
                        </span>

                        <button
                            v-if="step < steps.length - 1"
                            type="button"
                            class="btn btn-primary btn-sm px-4"
                            :disabled="busy"
                            @click="nextStep"
                        >
                            {{ tc('Continue') }}
                            <ArrowRight class="h-3.5 w-3.5" />
                        </button>

                        <button
                            v-else
                            type="submit"
                            class="btn btn-primary btn-sm px-4"
                            :disabled="busy"
                        >
                            <Loader2
                                v-if="busy"
                                class="h-3.5 w-3.5 animate-spin"
                            />
                            <UserPlus v-else class="h-3.5 w-3.5" />
                            {{ busy ? "Sending…" : "Send my application" }}
                        </button>
                    </div>
                </div>
            </form>

            <div
                class="mt-4 flex flex-wrap items-center justify-between gap-2.5 rounded-xl border border-slate-200/80 bg-slate-50/80 px-3.5 py-2.5 dark:border-white/10 dark:bg-white/5"
            >
                <p
                    class="text-[11px] leading-relaxed text-slate-500 dark:text-slate-400"
                >
                    {{ tc('Already have an account?') }}
                </p>
                <NuxtLink to="/login" class="btn btn-secondary btn-sm shrink-0"
                    >{{ tc('Sign in') }}</NuxtLink
                >
            </div>
        </template>
    </div>
</template>

<script setup>
import { nextTick } from "vue";
import {
    ArrowLeft,
    ArrowRight,
    Bike,
    Camera,
    Check,
    CircleAlert,
    Clock,
    GraduationCap,
    IdCard,
    ImagePlus,
    KeyRound,
    Loader2,
    LogIn,
    Phone,
    ShieldCheck,
    UserPlus,
    UserRound,
} from "@lucide/vue";
import {
    ageFromDob,
    emptyRegistration,
    IDENTITY_CARD_SIDES,
    registrationFieldErrors,
    registrationFormData,
    studiesAt,
    STUDY_FIELDS,
    STUDY_TYPES,
    STUDY_YEARS,
    validateRegistration,
    VEHICLE_PHOTOS,
    VEHICLE_TYPES,
    wantsVehicle,
    WORK_FIELDS,
    worksAt,
} from "~/utils/registration";
import { isHeic, readablePhoto } from "~/utils/heic";

/*
|--------------------------------------------------------------------------
| Create an account
|--------------------------------------------------------------------------
| POST /api/register is the one endpoint a stranger may write to. It answers
| 201 with `{ pending: true }` and no token: the account exists, and the dorm
| office has to approve it before it can sign in. That is why success turns
| this page into a "what happens next" screen instead of a dashboard.
|
| The application is sent as multipart, because of the photos.
*/
useSeoMeta({
    title: "Create an account · GSCDorm",
    description:
        "Register as a student. The dorm office approves every new account before it can sign in.",
    robots: "noindex, nofollow",
});

const api = useApi();
const toast = useToast();
const { dormName } = useSettings();
const { t, tc } = useLocale();

const form = reactive(emptyRegistration());
const errors = ref({});

/**
 * The photograph slots, in the order the form shows them. One list keeps the
 * pickers, the previews and `registerAnother` in step with each other.
 */
const PHOTO_SLOTS = [
    "photo",
    ...IDENTITY_CARD_SIDES.map((side) => side.key),
    ...VEHICLE_PHOTOS.map((photo) => photo.key),
];

const files = reactive(
    Object.fromEntries(PHOTO_SLOTS.map((key) => [key, null])),
);
/** Object URLs for the previews; revoked as soon as they are replaced. */
const preview = reactive(
    Object.fromEntries(PHOTO_SLOTS.map((key) => [key, ""])),
);
/** Slots whose HEIC is still being converted, so nothing can be shown yet. */
const preparing = reactive(
    Object.fromEntries(PHOTO_SLOTS.map((key) => [key, false])),
);
/** Slots the browser was handed a photo it cannot draw (see utils/heic.js). */
const unreadable = reactive(
    Object.fromEntries(PHOTO_SLOTS.map((key) => [key, false])),
);
/**
 * Which pick each slot is on. Converting an iPhone photo takes a moment, and
 * the student may well choose a different one before it finishes; the slow
 * conversion must not paint itself over the newer choice.
 */
const picks = {};

const busy = ref(false);
const banner = ref("");
const submitted = ref(false);
const submittedEmail = ref("");

/** `max` on the date input, so tomorrow cannot be picked in the first place. */
const today = new Date().toISOString().slice(0, 10);

const pendingSteps = [
    "The dorm office reads your application and compares your identity card photos with the number you typed.",
    "An administrator approves the account from Approvals, and assigns your room and bed.",
    "You sign in with the email and password you chose here.",
];

/*
| Three steps, not one long column. `fields` is the slice of the validation
| result each step answers for: "Continue" only moves on when that slice is
| clean, and the whole form is validated again before it is sent. The password
| comes last, once everything else is already on the form.
*/
const steps = [
    {
        key: "account",
        short: "Account",
        fields: [
            "photo",
            "full_name",
            "email",
            "phone",
            "gender",
            "date_of_birth",
        ],
    },
    {
        key: "stay",
        short: "Studies",
        fields: [
            "study_type",
            "university",
            "major",
            "year_of_study",
            "workplace",
            "position",
            "vehicle_type",
            "vehicle_plate",
            "vehicle_model",
            ...VEHICLE_PHOTOS.map((photo) => photo.key),
            "emergency_contact_name",
            "emergency_contact_phone",
        ],
    },
    {
        key: "finish",
        short: "Finish",
        fields: [
            "identity_card_number",
            ...IDENTITY_CARD_SIDES.map((side) => side.key),
            "facebook",
            "password",
            "password_confirmation",
        ],
    },
];

const step = ref(0);
/** The furthest step seen, so the rail may jump back and forth but not ahead. */
const reached = ref(0);
const currentStep = computed(() => steps[step.value]);

function goTo(index) {
    if (index > reached.value) return;

    banner.value = "";
    step.value = index;
}

function previous() {
    banner.value = "";
    step.value = Math.max(0, step.value - 1);
}

/** Move on, but only if this step's own fields are answered. */
function nextStep() {
    if (busy.value) return;

    banner.value = "";

    // Only this step's errors are kept, so the next step does not open covered in red.
    const found = validateRegistration(form, files);
    const mine = {};

    currentStep.value.fields.forEach((field) => {
        if (field in found) mine[field] = found[field];
    });

    errors.value = mine;

    const blocking = currentStep.value.fields.filter((field) => field in found);
    if (blocking.length) {
        focusField(blocking[0]);
        return;
    }

    step.value = Math.min(step.value + 1, steps.length - 1);
    reached.value = Math.max(reached.value, step.value);
    window.scrollTo({ top: 0, behavior: "smooth" });
}

const age = computed(() =>
    form.date_of_birth ? ageFromDob(form.date_of_birth) : null,
);

/** 10 MB, the same ceiling the API puts on every photo (`max:10240`). */
const MAX_PHOTO = 10 * 1024 * 1024;

function pick(event, key) {
    const file = event.target.files?.[0] ?? null;

    // Clearing the input means choosing the same file twice still fires change.
    event.target.value = "";
    if (!file) return;

    // Some browsers do not report a mime for HEIC (Android's picker, for
    // instance), so the iPhone's extension is accepted on its own.
    const isImage = String(file.type).startsWith("image/") || /\.(heic|heif)$/i.test(file.name);

    if (!isImage) {
        toast.error(
            "That file is not a photo",
            "Choose a JPG, PNG or HEIC image.",
        );
        return;
    }

    if (file.size > MAX_PHOTO) {
        toast.error("That photo is too large", "Choose an image under 10 MB.");
        return;
    }

    setFile(key, file);
}

/**
 * Show the photo that was picked.
 *
 * An iPhone saves a HEIC, which no browser on Windows or Android can draw, so
 * the file is converted to a WebP first (see utils/heic.js) and the WebP is
 * what gets uploaded: the preview then shows the same picture the office will
 * see, and the API is handed a format GD and Cloudinary already understand.
 * Anything the browser can read goes straight to a `blob:` address as before.
 */
async function setFile(key, file) {
    const pick = (picks[key] = (picks[key] || 0) + 1);

    if (preview[key]) URL.revokeObjectURL(preview[key]);

    preview[key] = "";
    preparing[key] = false;
    unreadable[key] = false;
    files[key] = file;

    if (errors.value[key]) {
        const next = { ...errors.value };
        delete next[key];
        errors.value = next;
    }

    if (!file) return;

    if (!isHeic(file)) {
        preview[key] = URL.createObjectURL(file);
        return;
    }

    preparing[key] = true;

    const ready = await readablePhoto(file);

    if (picks[key] !== pick) return; // a newer photo was picked while this one converted

    preparing[key] = false;
    files[key] = ready.file;
    unreadable[key] = !ready.preview;

    if (ready.preview) preview[key] = URL.createObjectURL(ready.preview);
}

function clearFile(key) {
    setFile(key, null);
}

/**
 * Pick study / work / both.
 *
 * The questions that follow depend on the answer, so the complaints about a
 * question that is no longer on screen leave with it: switching to "Work only"
 * must not leave a red university field behind an error nobody can see any
 * more. The answers themselves are kept - they are still there if the student
 * switches back - and registrationFormData() leaves the hidden ones out of the
 * payload.
 */
function chooseStudyType(type) {
    form.study_type = type;

    const next = { ...errors.value };

    if (!studiesAt(form)) STUDY_FIELDS.forEach((field) => delete next[field]);
    if (!worksAt(form)) WORK_FIELDS.forEach((field) => delete next[field]);

    errors.value = next;
}

/**
 * Pick none / motorcycle / bicycle.
 *
 * Choosing "none" drops the plate, the model and the two photographs with it:
 * the payload should not carry a vehicle the student has just said they do not
 * keep here.
 */
function chooseVehicle(type) {
    form.vehicle_type = type;

    // Whatever was wrong with the old choice is not wrong with this one.
    const next = { ...errors.value };
    [
        "vehicle_plate",
        "vehicle_model",
        ...VEHICLE_PHOTOS.map((photo) => photo.key),
    ].forEach((field) => delete next[field]);
    errors.value = next;

    if (type !== "none") return;

    form.vehicle_plate = "";
    form.vehicle_model = "";

    VEHICLE_PHOTOS.forEach((photo) => clearFile(photo.key));
}

onBeforeUnmount(() => {
    Object.keys(preview).forEach((key) => {
        if (preview[key]) URL.revokeObjectURL(preview[key]);
    });
});

/** Bring the first thing that is wrong into view, and put the cursor in it. */
function focusField(field) {
    const host = document.getElementById(`field-${field}`);
    if (!host) return;

    host.scrollIntoView({ behavior: "smooth", block: "center" });

    // A pill group and the app's own option list are buttons, not inputs.
    host.querySelector("input, select, textarea, button")?.focus({
        preventScroll: true,
    });
}

/**
 * Open the step that holds a field, then put the cursor in it.
 *
 * A section that `v-show` has hidden cannot be scrolled to, so the step is
 * switched first and the DOM is given a tick to show it.
 */
async function showProblem(field) {
    const owner = steps.findIndex((item) => item.fields.includes(field));
    if (owner >= 0) {
        step.value = owner;
        reached.value = Math.max(reached.value, owner);
    }

    await nextTick();
    focusField(field);
}

async function submit() {
    if (busy.value) return;

    banner.value = "";

    const found = validateRegistration(form, files);
    errors.value = found;

    const firstProblem = Object.keys(found)[0];
    if (firstProblem) {

        await showProblem(firstProblem);
        return;
    }

    busy.value = true;

    try {
        await api.post("/register", registrationFormData(form, files));

        submittedEmail.value = form.email.trim();
        submitted.value = true;

        // The confirmation screen is the whole page now; start it at the top.
        window.scrollTo({ top: 0, behavior: "smooth" });
    } catch (issue) {
        const fieldErrors = registrationFieldErrors(issue);
        errors.value = fieldErrors;
        banner.value = apiErrorMessage(
            issue,
            "We could not send your application. Please try again.",
        );

        const firstServerProblem = Object.keys(fieldErrors)[0];
        if (firstServerProblem) await showProblem(firstServerProblem);
    } finally {
        busy.value = false;
    }
}

/** Start again, as if the page had just opened. */
function registerAnother() {
    Object.assign(form, emptyRegistration());

    Object.keys(files).forEach(clearFile);

    errors.value = {};
    banner.value = "";
    submitted.value = false;
    submittedEmail.value = "";

    step.value = 0;
    reached.value = 0;
}
</script>
