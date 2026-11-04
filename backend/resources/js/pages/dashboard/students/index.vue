<!--
|--------------------------------------------------------------------------
| Students
|--------------------------------------------------------------------------
| The register of residents, in one page.
|
| The office keeps it: they add a student - a login account and a housing
| record in one step - correct a profile, hand out a bed, work through the
| queue of self-registered accounts, and take the whole register away as a
| spreadsheet.
|
| A floor leader is handed the residents of their own floors by the leader
| dashboard - the register endpoint belongs to the office - and reads it the
| same way, without the buttons. The single-student endpoint is what fills the
| profile reader: the register carries the person, `/students/{id}` carries
| their invoices as well. A leader is refused that one, so the reader draws
| what it already holds and treats the figures as a bonus.
-->
<template>
    <div>
        <AppPageHeader
            title="Students"
            :subtitle="subtitle"
            :currency="false"
            refresh
            :busy="loading"
            @refresh="load"
        >
            <template #actions>
                <button
                    v-if="isAdmin"
                    type="button"
                    class="btn btn-secondary btn-sm"
                    :disabled="exporting"
                    @click="exportExcel"
                >
                    <RefreshCw v-if="exporting" class="h-4 w-4 animate-spin" />
                    <FileSpreadsheet v-else class="h-4 w-4" />
                    Export
                </button>

                <button v-if="isAdmin" type="button" class="btn btn-primary btn-sm" @click="openForm()">
                    <UserPlus class="h-4 w-4" />
                    Add student
                </button>
            </template>
        </AppPageHeader>

        <!-- The API refused or the network failed: one panel, one way out. -->
        <div v-if="error" class="card card-body flex flex-wrap items-center justify-between gap-4">
            <div class="flex min-w-0 items-start gap-3">
                <span class="icon-chip bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
                    <AlertTriangle class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">
                        The register could not be loaded
                    </p>
                    <p class="mt-0.5 text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ error }}</p>
                </div>
            </div>
            <button type="button" class="btn btn-primary btn-sm" @click="load">Try again</button>
        </div>

        <!-- The first answer, on its way. -->
        <div v-else-if="loading" class="card p-6">
            <span class="skeleton block h-4 w-40" />
            <span class="skeleton mt-4 block h-10 w-full" />
            <span class="skeleton mt-2 block h-10 w-full" />
            <span class="skeleton mt-2 block h-10 w-3/4" />
        </div>

        <!-- A student: friendly student portal view -->
        <div v-else-if="auth.isStudent" class="card card-sheen p-6 text-center">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-300 mb-3 shadow-xs">
                    <Home class="h-7 w-7" />
                </div>
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Resident Space</h3>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto">
                    The general student roster is an administrative directory. You can access your assigned room, invoices, and roommates directly from your dashboard.
                </p>
                <div class="mt-5 flex flex-wrap justify-center gap-3">
                    <NuxtLink to="/dashboard" class="btn btn-primary btn-sm shadow-md shadow-brand-500/20">
                        <Home class="h-4 w-4" />
                        <span>Go to My Overview</span>
                    </NuxtLink>
                    <NuxtLink to="/dashboard/rooms" class="btn btn-secondary btn-sm">
                        <DoorOpen class="h-4 w-4" />
                        <span>View My Room</span>
                    </NuxtLink>
                    <NuxtLink to="/dashboard/billing" class="btn btn-secondary btn-sm">
                        <Receipt class="h-4 w-4" />
                        <span>My Invoices</span>
                    </NuxtLink>
                </div>
            </div>

        <template v-else>
            <!-- What the register comes to, at a glance. -->
            <div class="mb-5 grid gap-4 sm:grid-cols-2" :class="isAdmin ? 'xl:grid-cols-4' : 'xl:grid-cols-3'">
                <AppStat
                    label="On the register"
                    :value="number(totals.residents)"
                    :hint="`${number(totals.housed)} with a bed`"
                    :icon="Users"
                />

                <AppStat
                    label="Active"
                    :value="number(totals.active)"
                    hint="Living in the dorm now"
                    :icon="CheckCircle2"
                    tone="bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300"
                />

                <AppStat
                    label="No bed yet"
                    :value="number(totals.unassigned)"
                    hint="Waiting for a room"
                    :icon="BedDouble"
                    tone="bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300"
                />

                <!-- The office's own queue: self-registered accounts that cannot sign in. -->
                <AppStat
                    v-if="isAdmin"
                    label="Waiting approval"
                    :value="number(totals.waiting)"
                    hint="Self-registered accounts"
                    :icon="UserCheck"
                    tone="bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-300"
                />
            </div>

            <!-- ------------------------------------------------- The approval queue -->
            <section v-if="isAdmin && pending.length" class="card mb-5 overflow-hidden">
                <div class="card-header">
                    <div class="min-w-0">
                        <p class="card-title">Waiting to be approved</p>
                        <p class="card-subtitle">
                            {{ number(pending.length) }}
                            {{ pending.length === 1 ? 'account cannot sign in' : 'accounts cannot sign in' }} until
                            they are confirmed.
                        </p>
                    </div>
                    <AppBadge status="pending" />
                </div>

                <ul class="divide-y divide-slate-100 dark:divide-white/5">
                    <li
                        v-for="entry in pending"
                        :key="entry.id"
                        class="flex flex-wrap items-center gap-3 px-5 py-3"
                    >
                        <AppAvatar size="sm" :name="entry.full_name" :photo="entry.user?.photo" />

                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-slate-800 dark:text-slate-100">
                                {{ entry.full_name }}
                            </p>
                            <p class="truncate text-xs text-slate-400">
                                {{ entry.user?.email }}
                                <span v-if="entry.student_id">· {{ entry.student_id }}</span>
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" class="btn btn-secondary btn-sm" @click="openProfile(entry)">
                                <Eye class="h-3.5 w-3.5" />
                                Record
                            </button>
                            <button
                                type="button"
                                class="btn btn-danger btn-sm"
                                :disabled="busyId === entry.id"
                                @click="reject(entry)"
                            >
                                <UserX class="h-3.5 w-3.5" />
                                Reject
                            </button>
                            <button
                                type="button"
                                class="btn btn-success btn-sm"
                                :disabled="busyId === entry.id"
                                @click="approve(entry)"
                            >
                                <UserCheck class="h-3.5 w-3.5" />
                                Approve
                            </button>
                        </div>
                    </li>
                </ul>
            </section>

            <!-- A leader reads the register; the office keeps it. -->
            <div
                v-if="isLeader"
                class="mb-4 flex items-start gap-3 rounded-xl border border-sky-200/70 bg-sky-50/70 px-4 py-3 dark:border-sky-500/20 dark:bg-sky-500/10"
            >
                <Info class="mt-0.5 h-4 w-4 shrink-0 text-sky-600 dark:text-sky-300" />
                <p class="text-xs leading-relaxed text-sky-800 dark:text-sky-200">
                    You are reading the residents of the floors you are responsible for. The profiles themselves are
                    kept by the dorm office.
                </p>
            </div>

            <!-- ------------------------------------------------------ the register -->
            <AppTable
                :columns="columns"
                :table="table"
                :title="isAdmin ? 'The register' : 'My floors'"
                singular="resident"
                plural="residents"
                :selectable="true"
                :per-page-options="[10, 25, 50, 100, 250, 500]"
                search-placeholder="Name, student ID, email, phone, room or plate…"
                empty-title="No residents found"
                empty-message="Nothing on the register matches this search and these filters."
                :empty-icon="UserRound"
            >
                <template #filters>
                    <!-- Filter by Registration Month (សិស្សចុះឈ្មោះតាមខែ) -->
                    <AppSelect v-model="regMonth" class="input w-full py-2 sm:w-44" aria-label="Filter by registration month">
                        <option value="">All months (គ្រប់ខែចុះឈ្មោះ)</option>
                        <option v-for="opt in monthOptions" :key="opt.value" :value="opt.value">
                            {{ opt.label }}
                        </option>
                    </AppSelect>

                    <!-- Filter by Birth Month (សិស្សកើតក្នុងខែតែមួយ): the birthday
                         roster the office writes a card from every month. -->
                    <AppSelect v-model="birthMonth" class="input w-full py-2 sm:w-44" aria-label="Filter by birth month">
                        <option value="">All birth months (គ្រប់ខែកំណើត)</option>
                        <option v-for="opt in birthMonthOptions" :key="opt.value" :value="opt.value">
                            {{ opt.label }}
                        </option>
                    </AppSelect>

                    <AppSelect v-model="gender" class="input w-full py-2 sm:w-32" aria-label="Filter by gender">
                        <option value="">All genders</option>
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                    </AppSelect>

                    <AppSelect v-model="state" class="input w-full py-2 sm:w-36" aria-label="Filter by status">
                        <option value="">All states</option>
                        <option v-for="option in STATUSES" :key="option" :value="option">
                            {{ humanise(option) }}
                        </option>
                    </AppSelect>

                    <AppSelect v-model="housing" class="input w-full py-2 sm:w-36" aria-label="Filter by housing">
                        <option value="">Any housing</option>
                        <option value="assigned">Has a bed</option>
                        <option value="unassigned">No bed yet</option>
                    </AppSelect>

                    <AppSelect v-model="vehicle" class="input w-full py-2 sm:w-36" aria-label="Filter by vehicle">
                        <option value="">Any vehicle</option>
                        <option value="motorcycle">Motorbike</option>
                        <option value="bicycle">Bicycle</option>
                        <option value="none">No vehicle</option>
                    </AppSelect>
                </template>

                <!-- 1. Student ID -->
                <template #cell-student_id="{ row }">
                    <span class="inline-flex items-center gap-1 rounded-md border border-slate-200/90 bg-slate-50 px-2 py-0.5 font-mono text-[11px] font-bold text-slate-700 shadow-2xs dark:border-white/10 dark:bg-white/5 dark:text-slate-200">
                        <Tag class="h-3 w-3 text-brand-500 shrink-0" />
                        <span>{{ row.student_id || '—' }}</span>
                    </span>
                </template>

                <!-- 2. Resident Name & Avatar -->
                <template #cell-full_name="{ row }">
                    <div class="flex min-w-0 items-center gap-3">
                        <AppAvatar size="sm" :name="row.full_name" :photo="row.user?.photo" />
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-slate-800 dark:text-slate-100">{{ row.full_name }}</p>
                            <p v-if="row.user?.name" class="truncate text-[11px] text-slate-400">
                                @{{ row.user.name }}
                            </p>
                        </div>
                    </div>
                </template>

                <!-- 3. Phone & Email Contact -->
                <template #cell-contact="{ row }">
                    <div class="min-w-0 space-y-0.5">
                        <a
                            v-if="row.user?.phone"
                            :href="`tel:${row.user.phone}`"
                            class="flex items-center gap-1.5 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:text-brand-600 dark:hover:text-brand-400 transition"
                        >
                            <Phone class="h-3 w-3 shrink-0 text-brand-500" />
                            <span class="truncate tabular-nums">{{ row.user.phone }}</span>
                        </a>
                        <span v-else class="flex items-center gap-1.5 text-xs text-slate-400">
                            <Phone class="h-3 w-3 shrink-0 text-slate-300 dark:text-slate-600" />
                            <span>—</span>
                        </span>

                        <a
                            v-if="row.user?.email"
                            :href="`mailto:${row.user.email}`"
                            class="flex items-center gap-1.5 text-[11px] text-slate-400 hover:text-brand-600 dark:hover:text-brand-400 transition"
                        >
                            <Mail class="h-3 w-3 shrink-0 text-slate-400" />
                            <span class="truncate">{{ row.user.email }}</span>
                        </a>
                    </div>
                </template>

                <!-- 4. Gender & Age / DOB -->
                <template #cell-gender_age="{ row }">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5">
                            <AppBadge :label="humanise(row.gender)" :tone="row.gender === 'female' ? 'violet' : 'sky'" />
                            <span v-if="row.age" class="text-xs font-bold tabular-nums text-slate-700 dark:text-slate-200">
                                {{ row.age }} yrs
                            </span>
                        </div>
                        <p v-if="row.date_of_birth" class="mt-0.5 truncate text-[11px] text-slate-400 font-mono">
                            {{ formatDate(row.date_of_birth) }}
                        </p>
                    </div>
                </template>

                <!-- 5. University & Major Academics -->
                <template #cell-academics="{ row }">
                    <div class="min-w-0">
                        <p class="truncate text-xs font-semibold text-slate-800 dark:text-slate-100">
                            {{ row.university || '—' }}
                        </p>
                        <p v-if="row.major || row.faculty" class="truncate text-[11px] text-slate-500 dark:text-slate-400">
                            {{ [row.faculty, row.major].filter(Boolean).join(' · ') }}
                        </p>
                        <span v-if="row.year_of_study" class="inline-block mt-0.5 rounded bg-slate-100 px-1.5 py-0.2 text-[10px] font-bold text-slate-600 dark:bg-white/10 dark:text-slate-300">
                            Year {{ row.year_of_study }}
                        </span>
                    </div>
                </template>

                <!-- 6. Occupation / Study Status -->
                <template #cell-occupation="{ row }">
                    <div class="min-w-0">
                        <span
                            class="inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-[11px] font-semibold"
                            :class="hasWork(row) ? 'border border-amber-200/80 bg-amber-50 text-amber-700 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300' : 'bg-slate-100 text-slate-600 dark:bg-white/5 dark:text-slate-300'"
                        >
                            <Briefcase v-if="hasWork(row)" class="h-3 w-3" />
                            <GraduationCap v-else class="h-3 w-3" />
                            <span>{{ studyLabel(row.study_type) }}</span>
                        </span>
                        <p v-if="hasWork(row) && (row.workplace || row.position)" class="mt-0.5 truncate text-[11px] text-slate-400">
                            {{ [row.workplace, row.position].filter(Boolean).join(' · ') }}
                        </p>
                    </div>
                </template>

                <!-- 7. Housing: Room & Bed -->
                <template #cell-housing="{ row }">
                    <div v-if="row.bed?.room" class="min-w-0">
                        <div class="flex items-center gap-1.5">
                            <span class="text-xs font-bold text-slate-800 dark:text-slate-100">
                                Room {{ row.bed.room.room_number }}
                            </span>
                            <span v-if="row.bed.bed_number" class="badge badge-slate text-[10px] font-bold">
                                Bed {{ row.bed.bed_number }}
                            </span>
                        </div>
                        <p class="truncate text-[11px] text-slate-400">
                            {{ housingNote(row) }}
                        </p>
                    </div>
                    <AppBadge v-else label="No bed yet" tone="amber" />
                </template>

                <!-- 8. Vehicle -->
                <template #cell-vehicle="{ row }">
                    <div v-if="hasVehicle(row)" class="min-w-0">
                        <div class="flex items-center gap-1">
                            <Bike v-if="row.vehicle_type === 'bicycle'" class="h-3.5 w-3.5 text-sky-500 shrink-0" />
                            <AppBadge :label="vehicleLabel(row.vehicle_type)" :tone="vehicleTone(row.vehicle_type)" />
                        </div>
                        <p v-if="row.vehicle_plate" class="mt-0.5 truncate font-mono text-[11px] font-semibold text-slate-700 dark:text-slate-300">
                            {{ row.vehicle_plate }}
                        </p>
                        <p v-if="row.vehicle_model" class="truncate text-[10px] text-slate-400">
                            {{ row.vehicle_model }}
                        </p>
                    </div>
                    <span v-else class="text-xs text-slate-300 dark:text-slate-600">—</span>
                </template>

                <!-- 9. Emergency Contact -->
                <template #cell-emergency="{ row }">
                    <div v-if="row.emergency_contact_name || row.emergency_contact_phone" class="min-w-0">
                        <p class="truncate text-xs font-semibold text-slate-800 dark:text-slate-100">
                            {{ row.emergency_contact_name || 'Contact' }}
                        </p>
                        <a
                            v-if="row.emergency_contact_phone"
                            :href="`tel:${row.emergency_contact_phone}`"
                            class="flex items-center gap-1 text-[11px] font-medium text-brand-600 hover:underline dark:text-brand-400"
                        >
                            <Phone class="h-2.5 w-2.5 shrink-0" />
                            <span class="truncate tabular-nums">{{ row.emergency_contact_phone }}</span>
                        </a>
                    </div>
                    <span v-else class="text-xs text-slate-300 dark:text-slate-600">—</span>
                </template>

                <!-- 10. Check-in & Registered Date -->
                <template #cell-check_in="{ row }">
                    <div class="min-w-0">
                        <p v-if="row.check_in_date" class="text-xs font-semibold text-slate-700 dark:text-slate-200">
                            {{ formatDate(row.check_in_date) }}
                        </p>
                        <p v-else class="text-xs text-slate-400">—</p>
                        <p v-if="row.created_at" class="text-[10px] text-slate-400">
                            Reg: {{ formatDate(row.created_at) }}
                        </p>
                    </div>
                </template>

                <!-- 11. Discount -->
                <template #cell-discount="{ row }">
                    <div v-if="(row.discount_rules && Object.keys(row.discount_rules).length) || (row.discount_type && row.discount_type !== 'none')" class="min-w-0">
                        <span class="inline-flex items-center gap-1 rounded-md border border-emerald-200/80 bg-emerald-50 px-2 py-0.5 text-[11px] font-bold text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                            <Sparkles class="h-3 w-3 shrink-0" />
                            <span class="truncate max-w-[130px]">{{ discountText(row) }}</span>
                        </span>
                    </div>
                    <span v-else class="text-xs text-slate-300 dark:text-slate-600">—</span>
                </template>

                <!-- 12. Status & Approval -->
                <template #cell-status="{ row }">
                    <div class="flex flex-col items-start gap-1">
                        <AppBadge :status="row.status" />
                        <AppBadge v-if="isWaiting(row)" label="Waiting" tone="amber" />
                    </div>
                </template>

                <template #cell-actions="{ row }">
                    <div class="flex items-center justify-end gap-1.5 whitespace-nowrap">
                        <!-- View Profile -->
                        <button
                            type="button"
                            class="flex h-8 w-8 items-center justify-center rounded-lg border border-brand-200/90 bg-brand-50/80 text-brand-600 transition hover:border-brand-400 hover:bg-brand-100 hover:text-brand-700 dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-300 dark:hover:bg-brand-500/20"
                            title="Read record (មើលប្រវត្តិរូប)"
                            aria-label="Read record"
                            @click="openProfile(row)"
                        >
                            <Eye class="h-4 w-4" />
                        </button>

                        <!-- Edit Profile (Admin & Leader) -->
                        <button
                            v-if="isAdmin || isLeader"
                            type="button"
                            class="flex h-8 w-8 items-center justify-center rounded-lg border border-amber-200/90 bg-amber-50/80 text-amber-600 transition hover:border-amber-400 hover:bg-amber-100 hover:text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300 dark:hover:bg-amber-500/20"
                            title="Edit student (កែប្រែព័ត៌មាន)"
                            aria-label="Edit student"
                            @click="openForm(row)"
                        >
                            <Pencil class="h-4 w-4" />
                        </button>

                        <!-- Delete Student (Admin) -->
                        <button
                            v-if="isAdmin"
                            type="button"
                            class="flex h-8 w-8 items-center justify-center rounded-lg border border-rose-200/90 bg-rose-50/80 text-rose-600 transition hover:border-rose-400 hover:bg-rose-100 hover:text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300 dark:hover:bg-rose-500/20"
                            title="Take them off the register (លុបចេញពីបញ្ជី)"
                            aria-label="Delete student"
                            :disabled="busyId === row.id"
                            @click="remove(row)"
                        >
                            <Trash2 class="h-4 w-4" />
                        </button>
                    </div>
                </template>

                <template #empty-action>
                    <button v-if="isAdmin" type="button" class="btn btn-primary btn-sm" @click="openForm()">
                        <UserPlus class="h-4 w-4" />
                        Add student
                    </button>
                </template>
            </AppTable>
        </template>

        <!-- ---------------------------------------------------- the profile reader -->
        <AppModal
            :open="Boolean(reading)"
            size="lg"
            :title="reading?.full_name || 'Student'"
            :subtitle="reading?.student_id ? `Student ID ${reading.student_id}` : ''"
            @close="reading = null"
        >
            <div v-if="reading" class="space-y-6">
                <!-- Who it is, and everything the register already says about them. -->
                <div class="flex flex-wrap items-center gap-4">
                    <AppAvatar size="lg" :name="reading.full_name" :photo="reading.user?.photo" />

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <AppBadge :status="reading.status" />
                            <AppBadge
                                :label="humanise(reading.gender)"
                                :tone="reading.gender === 'female' ? 'violet' : 'sky'"
                            />
                            <AppBadge v-if="isWaiting(reading)" label="Waiting approval" tone="amber" />
                            <AppBadge
                                v-if="hasVehicle(reading)"
                                :label="vehicleLabel(reading.vehicle_type)"
                                :tone="vehicleTone(reading.vehicle_type)"
                            />
                        </div>

                        <p class="mt-2 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                            {{ reading.bed?.room ? placeLabel(reading) : 'No bed on the register yet' }}
                        </p>
                    </div>
                </div>

                <!-- The profile, as the office typed it. -->
                <section v-if="readingFacts.length">
                    <h3 class="mb-3 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Profile</h3>
                    <dl class="grid grid-cols-2 gap-x-4 gap-y-3 sm:grid-cols-3">
                        <div v-for="fact in readingFacts" :key="fact.label" class="min-w-0">
                            <dt class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">
                                {{ fact.label }}
                            </dt>
                            <dd class="mt-0.5 text-sm break-words text-slate-700 dark:text-slate-200">
                                {{ fact.value }}
                            </dd>
                        </div>
                    </dl>
                </section>

                <!-- Where they live, floor by floor. -->
                <section v-if="readingHousing.length">
                    <h3 class="mb-3 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Housing</h3>
                    <dl class="grid grid-cols-2 gap-x-4 gap-y-3 sm:grid-cols-3">
                        <div v-for="fact in readingHousing" :key="fact.label" class="min-w-0">
                            <dt class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">
                                {{ fact.label }}
                            </dt>
                            <dd class="mt-0.5 text-sm break-words text-slate-700 dark:text-slate-200">
                                {{ fact.value }}
                            </dd>
                        </div>
                    </dl>
                </section>

                <!-- The motorbike in the shed. Its pictures are below, with the
                     rest of what the student photographed. -->
                <section v-if="readingVehicle.length">
                    <h3 class="mb-3 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Vehicle</h3>
                    <dl class="grid grid-cols-2 gap-x-4 gap-y-3 sm:grid-cols-3">
                        <div v-for="fact in readingVehicle" :key="fact.label" class="min-w-0">
                            <dt class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">
                                {{ fact.label }}
                            </dt>
                            <dd class="mt-0.5 text-sm break-words text-slate-700 dark:text-slate-200">
                                {{ fact.value }}
                            </dd>
                        </div>
                    </dl>
                </section>

                <!-- Everything the student photographed, at a size you can read.
                     A count of files is not evidence; the picture is. -->
                <section v-if="readingPhotos.length" class="border-t border-slate-100 pt-5 dark:border-white/5">
                    <h3 class="mb-3 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Photos</h3>
                    <AppPhotoGallery :photos="readingPhotos" />
                </section>

                <!-- The ledger that follows the student, which only the office may read. -->
                <section v-if="isAdmin" class="border-t border-slate-100 pt-5 dark:border-white/5">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Invoices</h3>
                        <p v-if="!readingBusy && readingBills.length" class="text-[11px] text-slate-500 dark:text-slate-400">
                            {{ money(readingOwed) }} outstanding
                        </p>
                    </div>

                    <span v-if="readingBusy" class="skeleton block h-14 w-full" />

                    <p v-else-if="!readingBills.length" class="text-xs leading-relaxed text-slate-400">
                        No invoice has been raised for this student yet.
                    </p>

                    <ul v-else class="divide-y divide-slate-100 dark:divide-white/5">
                        <li v-for="bill in readingBills" :key="bill.id" class="flex items-center gap-3 py-2">
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm text-slate-700 dark:text-slate-200">
                                    {{ monthLabel(bill.month, bill.year) }}
                                </p>
                                <p class="truncate font-mono text-[11px] text-slate-400">{{ bill.bill_number }}</p>
                            </div>

                            <span class="shrink-0 text-sm font-semibold tabular-nums text-slate-700 dark:text-slate-200">
                                {{ money(bill.remaining_balance) }}
                            </span>

                            <AppBadge :status="bill.status" />
                        </li>
                    </ul>

                    <p v-if="readingDetail?.bills?.length > readingBills.length" class="mt-2 text-[11px] text-slate-400">
                        Showing the {{ readingBills.length }} most recent of {{ readingDetail.bills.length }}.
                    </p>
                </section>
            </div>

            <template #footer>
                <button
                    v-if="isAdmin && reading"
                    type="button"
                    class="btn btn-secondary btn-sm"
                    @click="openForm(reading)"
                >
                    <Pencil class="h-4 w-4" />
                    Edit
                </button>

                <button type="button" class="btn btn-primary btn-sm" @click="reading = null">Close</button>
            </template>
        </AppModal>

        <!-- --------------------------------------------------- writing a student -->
        <AppModal
            :open="composing"
            size="lg"
            :title="editing ? 'Edit student' : 'Add student'"
            :subtitle="
                editing
                    ? 'The record, the login account and the bed, all in one place.'
                    : 'A login account and a housing record, in one step.'
            "
            @close="closeForm"
        >
            <form id="student-form" class="space-y-6" @submit.prevent="save">
                <!-- ---------------------------------------------- the login account -->
                <section class="grid gap-4 sm:grid-cols-2">
                    <h3
                        class="flex items-center gap-2 text-[11px] font-semibold tracking-wider text-slate-400 uppercase sm:col-span-2"
                    >
                        <CircleUser class="h-3.5 w-3.5" />
                        Login account
                    </h3>

                    <div>
                        <label class="label" for="student-name">Account name</label>
                        <input
                            id="student-name"
                            v-model="form.name"
                            class="input"
                            maxlength="255"
                            placeholder="Falls back to the full name"
                        />
                        <p class="mt-1 text-[11px] leading-relaxed text-slate-400">
                            What the account list shows. Leave it empty and the full name is used.
                        </p>
                    </div>

                    <div>
                        <label class="label" for="student-email">Email</label>
                        <input
                            id="student-email"
                            v-model="form.email"
                            type="email"
                            class="input"
                            autocomplete="off"
                            placeholder="student@example.com"
                        />
                    </div>

                    <div>
                        <label class="label" for="student-password">
                            {{ editing ? 'New password' : 'Password' }}
                        </label>
                        <input
                            id="student-password"
                            v-model="form.password"
                            type="password"
                            class="input"
                            autocomplete="new-password"
                            :placeholder="editing ? 'Leave it empty to keep the current one' : 'At least six characters'"
                        />
                        <p class="mt-1 text-[11px] leading-relaxed text-slate-400">{{ passwordHint }}</p>
                    </div>

                    <div>
                        <label class="label" for="student-phone">Phone</label>
                        <input id="student-phone" v-model="form.phone" class="input" placeholder="012 345 678" />
                    </div>
                </section>

                <!-- ------------------------------------------------- the profile -->
                <section class="grid gap-4 border-t border-slate-100 pt-5 sm:grid-cols-2 dark:border-white/5">
                    <h3
                        class="flex items-center gap-2 text-[11px] font-semibold tracking-wider text-slate-400 uppercase sm:col-span-2"
                    >
                        <GraduationCap class="h-3.5 w-3.5" />
                        Student profile
                    </h3>

                    <div>
                        <label class="label" for="student-full-name">Full name</label>
                        <input
                            id="student-full-name"
                            v-model="form.full_name"
                            class="input"
                            maxlength="255"
                            placeholder="Sok Dara"
                        />
                    </div>

                    <div>
                        <label class="label" for="student-code">Student ID</label>
                        <input
                            id="student-code"
                            v-model="form.student_id"
                            class="input"
                            placeholder="STU-2026-014"
                        />
                    </div>

                    <div>
                        <label class="label" for="student-gender">Gender</label>
                        <AppSelect id="student-gender" v-model="form.gender" class="input">
                            <option value="male">Male</option>
                            <option value="female">Female</option>
                        </AppSelect>
                    </div>

                    <div>
                        <label class="label" for="student-dob">Date of birth</label>
                        <input id="student-dob" v-model="form.date_of_birth" type="date" class="input" />
                    </div>

                    <div>
                        <label class="label" for="student-university">University</label>
                        <input
                            id="student-university"
                            v-model="form.university"
                            class="input"
                            placeholder="Royal University of Phnom Penh"
                        />
                    </div>

                    <div>
                        <label class="label" for="student-faculty">Faculty</label>
                        <input id="student-faculty" v-model="form.faculty" class="input" placeholder="Engineering" />
                    </div>

                    <div>
                        <label class="label" for="student-major">Major</label>
                        <input id="student-major" v-model="form.major" class="input" placeholder="Information technology" />
                    </div>

                    <div>
                        <label class="label" for="student-year">Year of study</label>
                        <input id="student-year" v-model="form.year_of_study" class="input" placeholder="3" />
                    </div>

                    <div>
                        <label class="label" for="student-study">Studies or work</label>
                        <AppSelect id="student-study" v-model="form.study_type" class="input">
                            <option v-for="option in STUDY_TYPES" :key="option.value" :value="option.value">
                                {{ option.label }}
                            </option>
                        </AppSelect>
                    </div>

                    <!-- Only asked for when the student is at work as well as at university. -->
                    <template v-if="form.study_type !== 'study'">
                        <div>
                            <label class="label" for="student-workplace">Workplace</label>
                            <input id="student-workplace" v-model="form.workplace" class="input" placeholder="Chip Mong Bank" />
                        </div>

                        <div>
                            <label class="label" for="student-position">Position</label>
                            <input id="student-position" v-model="form.position" class="input" placeholder="Teller" />
                        </div>
                    </template>
                </section>

                <!-- --------------------------------------------------- the housing -->
                <section class="grid gap-4 border-t border-slate-100 pt-5 sm:grid-cols-2 dark:border-white/5">
                    <h3
                        class="flex items-center gap-2 text-[11px] font-semibold tracking-wider text-slate-400 uppercase sm:col-span-2"
                    >
                        <BedDouble class="h-3.5 w-3.5" />
                        Housing
                    </h3>

                    <div class="sm:col-span-2">
                        <label class="label" for="student-bed">Bed</label>
                        <AppSelect id="student-bed" v-model="form.bed_id" class="input">
                            <option value="">No bed yet</option>
                            <option v-for="option in bedOptions" :key="option.value" :value="String(option.value)">
                                {{ option.label }}
                            </option>
                        </AppSelect>
                        <p class="mt-1 text-[11px] leading-relaxed text-slate-400">
                            <template v-if="!beds.length">
                                No bed is free just now: every bed in the estate is taken. The student can be added
                                without one and given a bed later.
                            </template>
                            <template v-else>
                                Beds offered for the chosen gender, plus the one this student already holds.
                            </template>
                        </p>
                    </div>

                    <!-- Only the office may move a student on or off the register. -->
                    <div v-if="editing">
                        <label class="label" for="student-status">State</label>
                        <AppSelect id="student-status" v-model="form.status" class="input">
                            <option v-for="option in STATUSES" :key="option" :value="option">
                                {{ humanise(option) }}
                            </option>
                        </AppSelect>
                    </div>
                </section>

                <!-- --------------------------------------------------- the vehicle -->
                <section class="grid gap-4 border-t border-slate-100 pt-5 sm:grid-cols-2 dark:border-white/5">
                    <h3
                        class="flex items-center gap-2 text-[11px] font-semibold tracking-wider text-slate-400 uppercase sm:col-span-2"
                    >
                        <Bike class="h-3.5 w-3.5" />
                        Vehicle
                    </h3>

                    <div>
                        <label class="label" for="student-vehicle">Vehicle</label>
                        <AppSelect id="student-vehicle" v-model="form.vehicle_type" class="input">
                            <option v-for="option in VEHICLES" :key="option.value" :value="option.value">
                                {{ option.label }}
                            </option>
                        </AppSelect>
                    </div>

                    <template v-if="form.vehicle_type !== 'none'">
                        <div v-if="form.vehicle_type === 'motorcycle'">
                            <label class="label" for="student-plate">Plate</label>
                            <input id="student-plate" v-model="form.vehicle_plate" class="input font-mono" placeholder="2A-1234" />
                        </div>

                        <div>
                            <label class="label" for="student-model">Model</label>
                            <input id="student-model" v-model="form.vehicle_model" class="input" placeholder="Honda Dream" />
                        </div>
                    </template>
                    <p v-else class="self-end text-[11px] leading-relaxed text-slate-400">
                        A bike and its photos are added to the record itself, from the profile.
                    </p>
                </section>

                <!-- ------------------------------------------ who to call -->
                <section class="grid gap-4 border-t border-slate-100 pt-5 sm:grid-cols-2 dark:border-white/5">
                    <h3
                        class="flex items-center gap-2 text-[11px] font-semibold tracking-wider text-slate-400 uppercase sm:col-span-2"
                    >
                        <Phone class="h-3.5 w-3.5" />
                        Emergency contact
                    </h3>

                    <div>
                        <label class="label" for="student-contact">Name</label>
                        <input id="student-contact" v-model="form.emergency_contact_name" class="input" placeholder="Sok Chanthy (mother)" />
                    </div>

                    <div>
                        <label class="label" for="student-contact-phone">Phone</label>
                        <input id="student-contact-phone" v-model="form.emergency_contact_phone" class="input" placeholder="012 345 678" />
                    </div>
                </section>
            </form>

            <template #footer>
                <p v-if="formError" class="mr-auto text-xs font-medium text-rose-600">{{ formError }}</p>

                <button type="button" class="btn btn-secondary" @click="closeForm">Cancel</button>
                <button type="submit" form="student-form" class="btn btn-primary" :disabled="saving">
                    <RefreshCw v-if="saving" class="h-4 w-4 animate-spin" />
                    {{ editing ? 'Save the record' : 'Add the student' }}
                </button>
            </template>
        </AppModal>
    </div>
</template>

<script setup>
import {
    AlertTriangle,
    BedDouble,
    Bike,
    Briefcase,
    CheckCircle2,
    CircleUser,
    DoorOpen,
    Eye,
    FileSpreadsheet,
    GraduationCap,
    Home,
    Info,
    Mail,
    Pencil,
    Phone,
    Receipt,
    RefreshCw,
    Sparkles,
    Tag,
    Trash2,
    UserCheck,
    UserPlus,
    UserRound,
    Users,
    UserX,
} from '@lucide/vue';
import { rulesLabel } from '~/utils/discount';
import { monthOfDate } from '~/utils/dates';

/*
| Students: the register of residents.
|
| Everything on the page is drawn from one request. The office is handed the
| whole register, every bed in the estate (so a student can be given one) and
| the queue of self-registered accounts waiting to be confirmed. A floor leader
| is handed the residents of their own floors by the leader dashboard and
| nothing else, which is why `/students` - an endpoint of the office - is never
| asked for by them.
|
| Searching, sorting and paging happen in the browser (the API answers with
| whole collections), so a page of the register costs no request.
*/
definePageMeta({ layout: 'dashboard', middleware: 'auth', title: 'Students' });

const api = useApi();
const auth = useAuthStore();
const toast = useToast();
const confirm = useConfirm();
const { number, formatDate, money, monthLabel, monthIndex, humanise } = useFormat();

/* --------------------------------------------------------------- the role */

const isAdmin = computed(() => auth.isAdmin);
const isLeader = computed(() => auth.isLeader);

const subtitle = computed(() => {
    if (isAdmin.value) return 'Every resident on the register, and where they live';
    if (isLeader.value) return 'The residents on the floors you are responsible for';

    return 'Your own record with the dorm';
});

/* --------------------------------------------------------------- the data */

/** The API hands back a bare array; `{ data: [...] }` is unwrapped too. */
function listOf(answer) {
    return Array.isArray(answer) ? answer : answer?.data ?? [];
}

const { data, loading, error, load } = useResource(
    async () => {
        // A floor leader is handed their own residents by the leader dashboard.
        if (!isAdmin.value) {
            if (!isLeader.value) return { students: [], beds: [], pending: [] };

            const answer = await api.get('/dashboard/leader');

            return { students: listOf(answer?.students), beds: [], pending: [] };
        }

        const [students, beds, pending] = await Promise.all([
            api.get('/students'),
            api.get('/beds'),
            api.get('/students/pending'),
        ]);

        return { students: listOf(students), beds: listOf(beds), pending: listOf(pending) };
    },
    {
        initial: { students: [], beds: [], pending: [] },
        message: 'The register could not be loaded.',
    },
);

const students = computed(() => data.value?.students || []);
const beds = computed(() => data.value?.beds || []);
const pending = computed(() => data.value?.pending || []);

/* --------------------------------------------------------- the four numbers */

const totals = computed(() => ({
    residents: students.value.length,
    active: students.value.filter((student) => student.status === 'active').length,
    unassigned: students.value.filter((student) => !student.bed_id).length,
    housed: students.value.filter((student) => Boolean(student.bed_id)).length,
    waiting: pending.value.length,
}));

/* --------------------------------------------------------------- filtering */

const CALENDAR_MONTHS = [
    { value: '01', label: 'January (មករា)' },
    { value: '02', label: 'February (កុម្ភៈ)' },
    { value: '03', label: 'March (មីនា)' },
    { value: '04', label: 'April (មេសា)' },
    { value: '05', label: 'May (ឧសភា)' },
    { value: '06', label: 'June (មិថុនា)' },
    { value: '07', label: 'July (កក្កដា)' },
    { value: '08', label: 'August (សីហា)' },
    { value: '09', label: 'September (កញ្ញា)' },
    { value: '10', label: 'October (តុលា)' },
    { value: '11', label: 'November (វិច្ឆិកា)' },
    { value: '12', label: 'December (ធ្នូ)' },
];

const regMonth = ref('');
/** The month somebody was born in - the birthday roster's own question. */
const birthMonth = ref('');
const gender = ref('');
const state = ref('');
const housing = ref('');
const vehicle = ref('');

/** Month options with live student counts per calendar month */
const monthOptions = computed(() => {
    const counts = {};
    students.value.forEach((student) => {
        const dateStr = student.created_at || student.check_in_date;
        if (dateStr) {
            const d = new Date(dateStr);
            if (!isNaN(d.getTime())) {
                const m = String(d.getMonth() + 1).padStart(2, '0');
                counts[m] = (counts[m] || 0) + 1;
            }
        }
    });

    return CALENDAR_MONTHS.map((m) => ({
        value: m.value,
        label: counts[m.value] ? `${m.label} (${counts[m.value]})` : m.label,
        count: counts[m.value] || 0,
    }));
});

/**
 * The same twelve months, counted by the day each resident was born: "who is
 * turning a year older while they live here?" - the list the office writes a
 * card from every month. A resident with no date of birth is counted nowhere,
 * and `monthOfDate` reads the month off the written date, so no timezone can
 * move a 1st-of-the-month birthday into the month before.
 */
const birthMonthOptions = computed(() => {
    const counts = {};

    students.value.forEach((student) => {
        const month = monthOfDate(student.date_of_birth);
        if (month) counts[month] = (counts[month] || 0) + 1;
    });

    return CALENDAR_MONTHS.map((m) => ({
        value: m.value,
        label: counts[m.value] ? `${m.label} (${counts[m.value]})` : m.label,
        count: counts[m.value] || 0,
    }));
});

/*
| The filters narrow what the table is handed, so the counts above and the
| rows below always agree with the same set of residents.
*/
const filtered = computed(() =>
    students.value.filter((student) => {
        if (regMonth.value) {
            const dateStr = student.created_at || student.check_in_date;
            if (!dateStr) return false;
            const d = new Date(dateStr);
            if (isNaN(d.getTime())) return false;
            const m = String(d.getMonth() + 1).padStart(2, '0');
            if (m !== regMonth.value) return false;
        }
        // A birthday is a calendar day, not an instant: read the month off the
        // date the office wrote, so nobody's month depends on the timezone the
        // console is opened in.
        if (birthMonth.value && monthOfDate(student.date_of_birth) !== birthMonth.value) return false;
        if (gender.value && student.gender !== gender.value) return false;
        if (state.value && student.status !== state.value) return false;
        if (housing.value === 'assigned' && !student.bed_id) return false;
        if (housing.value === 'unassigned' && student.bed_id) return false;
        if (vehicle.value && (student.vehicle_type || 'none') !== vehicle.value) return false;

        return true;
    }),
);

const STATUSES = ['active', 'inactive', 'graduated'];

const STUDY_TYPES = [
    { value: 'study', label: 'Studying' },
    { value: 'work', label: 'Working' },
    { value: 'work_study', label: 'Working and studying' },
];

const VEHICLES = [
    { value: 'none', label: 'None' },
    { value: 'motorcycle', label: 'Motorbike' },
    { value: 'bicycle', label: 'Bicycle' },
];

const table = useTable(filtered, {
    fields: [
        'full_name',
        'student_id',
        'gender',
        'date_of_birth',
        'user.name',
        'user.email',
        'user.phone',
        'university',
        'faculty',
        'major',
        'year_of_study',
        'study_type',
        'workplace',
        'position',
        'vehicle_type',
        'vehicle_plate',
        'vehicle_model',
        'emergency_contact_name',
        'emergency_contact_phone',
        'bed.room.room_number',
        'bed.bed_number',
        'bed.room.floor.name',
        'bed.room.floor.building.name',
        'bed.room.floor.building.dorm.name',
        'check_in_date',
        'status',
    ],
    sortKey: 'full_name',
    sortDir: 'asc',
    perPage: 50,
});

const columns = [
    { key: 'student_id', label: 'Student ID', width: '8.5rem', format: (val, row) => row.student_id || '—' },
    { key: 'full_name', label: 'Resident', width: '13.5rem', format: (val, row) => row.full_name || '—' },
    { key: 'contact', label: 'Phone & Email', sortable: false, width: '13.5rem', format: (val, row) => [row.user?.phone, row.user?.email].filter(Boolean).join(' / ') || '—' },
    { key: 'gender_age', label: 'Gender & Age', width: '8.5rem', format: (val, row) => [humanise(row.gender), row.age ? `${row.age} yrs` : null, row.date_of_birth ? `(${row.date_of_birth})` : null].filter(Boolean).join(' · ') || '—' },
    { key: 'academics', label: 'University & Major', width: '14rem', format: (val, row) => [row.university, row.faculty, row.major, row.year_of_study ? `Year ${row.year_of_study}` : null].filter(Boolean).join(' · ') || '—' },
    { key: 'occupation', label: 'Occupation', width: '11.5rem', format: (val, row) => workNote(row) || '—' },
    { key: 'housing', label: 'Room & Bed', sortable: false, width: '12rem', format: (val, row) => placeLabel(row) || 'No bed yet' },
    { key: 'vehicle', label: 'Vehicle', sortable: false, width: '9rem', format: (val, row) => hasVehicle(row) ? [vehicleLabel(row.vehicle_type), row.vehicle_plate, row.vehicle_model].filter(Boolean).join(' · ') : 'None' },
    { key: 'emergency', label: 'Emergency Contact', sortable: false, width: '12rem', format: (val, row) => contactNote(row) || '—' },
    { key: 'check_in', label: 'Check-in / Reg', width: '9.5rem', format: (val, row) => row.check_in_date ? formatDate(row.check_in_date) : (row.created_at ? formatDate(row.created_at) : '—') },
    { key: 'discount', label: 'Discount', sortable: false, width: '9rem', format: (val, row) => discountText(row) || 'None' },
    { key: 'status', label: 'Status', width: '8rem', format: (val, row) => `${humanise(row.status)} ${isWaiting(row) ? '(Waiting)' : ''}`.trim() },
    { key: 'actions', label: 'Actions', sortable: false, class: 'text-right', width: '9.5rem', sticky: 'right' },
];

/* ------------------------------------------------------------- small words */

/**
 * The whole address of a resident in one line:
 * 'Boys Dorm · Block A · Floor 2 · Room 12 · Bed B' - as much of it as the
 * register actually carries. A student with no bed yet has no address at all.
 */
function placeLabel(student) {
    const bed = student?.bed;
    const room = bed?.room;
    const floor = room?.floor;
    const building = floor?.building;

    const parts = [
        building?.dorm?.name,
        building?.name,
        floor?.name,
        room ? `Room ${room.room_number}` : null,
        bed ? `Bed ${bed.bed_number}` : null,
    ].filter(Boolean);

    return parts.join(' · ');
}

/** The quiet line under a room: which floor, which building, which dorm. */
function housingNote(student) {
    const floor = student?.bed?.room?.floor;
    if (!floor) return '';

    return [floor.name, floor.building?.name, floor.building?.dorm?.name].filter(Boolean).join(' · ');
}

/** 'Studying' / 'Working' / 'Working and studying', with 'Studying' as the default. */
function studyLabel(type) {
    return STUDY_TYPES.find((option) => option.value === (type || 'study'))?.label || 'Studying';
}

/** True when the student is at work as well as, or instead of, at university. */
function hasWork(student) {
    return student?.study_type === 'work' || student?.study_type === 'work_study';
}

/** 'Working · Chip Mong Bank · Teller' - where they study or work, in one line. */
function workNote(student) {
    const label = studyLabel(student?.study_type);
    if (!hasWork(student)) return label;

    return [label, student?.workplace, student?.position].filter(Boolean).join(' · ');
}

/** 'Sok Chanthy · 012 345 678' - who to ring when something happens. */
function contactNote(student) {
    const parts = [student?.emergency_contact_name, student?.emergency_contact_phone].filter(Boolean);

    return parts.length ? parts.join(' · ') : '—';
}

/** 'Motorbike' / 'Bicycle'; nothing at all for a student with no vehicle. */
function vehicleLabel(type) {
    return VEHICLES.find((option) => option.value === type && type !== 'none')?.label || '';
}

/** A motorbike is the louder badge of the two. */
function vehicleTone(type) {
    return type === 'motorcycle' ? 'amber' : 'sky';
}

/** True when the student registered a motorbike or a bicycle. */
function hasVehicle(student) {
    return student?.vehicle_type === 'motorcycle' || student?.vehicle_type === 'bicycle';
}

/**
 * Self-registered and still waiting: the account exists but cannot sign in
 * until the office confirms it.
 */
function isWaiting(student) {
    return student?.user?.approval_status === 'pending';
}

/**
 * Whatever discount the student carries, in one line: 'Rent $2.00,
 * Electricity 10%'. The register sends the rules one cost at a time
 * (`discount_rules`), which is what `rulesLabel` reads; a student saved before
 * the discounts went cost by cost falls back to their `discount_type` pair.
 */
function discountText(student) {
    return rulesLabel({
        rules: student?.discount_rules,
        discount_type: student?.discount_type,
        discount_value: student?.discount_value,
    });
}

/* --------------------------------------------------------- the two windows */

/** The row a request is out for, so only its own buttons go quiet. */
const busyId = ref(null);

/*
| Confirming an account, or turning it away.
|
| Approving is what lets a self-registered student sign in at all, so it needs
| no warning. Rejecting leaves the account unusable, which is worth asking
| about first.
*/
async function approve(entry) {
    busyId.value = entry.id;

    try {
        const answer = await api.put(`/students/${entry.id}/approve`);

        toast.success('Account approved', answer?.message || `${entry.full_name} can sign in now.`);
        await load();
    } catch (issue) {
        toast.fromError(issue, 'The account could not be approved');
    } finally {
        busyId.value = null;
    }
}

async function reject(entry) {
    const yes = await confirm.ask({
        title: `Reject ${entry.full_name}?`,
        message: 'The account stays on the register but cannot sign in, and the office keeps it that way.',
        confirmLabel: 'Reject the account',
        tone: 'danger',
    });
    if (!yes) return;

    busyId.value = entry.id;

    try {
        const answer = await api.put(`/students/${entry.id}/reject`);

        if (reading.value?.id === entry.id) reading.value = null;

        toast.success('Account rejected', answer?.message || `${entry.full_name} cannot sign in.`);
        await load();
    } catch (issue) {
        toast.fromError(issue, 'The account could not be rejected');
    } finally {
        busyId.value = null;
    }
}

/**
 * Take a resident off the register.
 *
 * The API deletes the profile and the login account together and frees the
 * bed, so there is no way back from here.
 */
async function remove(row) {
    const yes = await confirm.ask({
        title: `Take ${row.full_name} off the register?`,
        message: 'The profile, the login account and the record of their bed all go. This cannot be undone.',
        confirmLabel: 'Delete student',
        tone: 'danger',
    });
    if (!yes) return;

    busyId.value = row.id;

    try {
        await api.del(`/students/${row.id}`);

        if (reading.value?.id === row.id) reading.value = null;

        toast.success('Student removed', `${row.full_name} is off the register and their bed is free.`);
        await load();
    } catch (issue) {
        toast.fromError(issue, 'The student could not be removed');
    } finally {
        busyId.value = null;
    }
}

/* ------------------------------------------------------------ the register */

const exporting = ref(false);

/**
 * The whole register as one spreadsheet.
 *
 * The file is built by the API - every student, every field - and handed to
 * the browser by `api.download`, which keeps the office from waiting on a tab
 * that never opens.
 */
async function exportExcel() {
    exporting.value = true;

    try {
        await api.download('/students/export', 'dormpay-students.xlsx');
        toast.success('The register is on its way', 'The spreadsheet has been downloaded.');
    } catch (issue) {
        toast.fromError(issue, 'The register could not be exported');
    } finally {
        exporting.value = false;
    }
}

/* ------------------------------------------------------ the profile reader */

const reading = ref(null);
const readingDetail = ref(null);
const readingBusy = ref(false);

/*
| Read one record.
|
| The register the page already holds carries the person; `/students/{id}`
| carries the invoices as well, and that endpoint belongs to the office. A
| floor leader is never allowed past it (the register of the estate, `/beds`
| and this one are all office endpoints), so they are simply not asked: the row
| they were handed is drawn on its own, and the figures are a bonus.
*/
async function openProfile(student) {
    reading.value = student;
    readingDetail.value = null;
    readingBusy.value = isAdmin.value;

    if (!isAdmin.value) return;

    try {
        const detail = await api.get(`/students/${student.id}`);

        // Only write if the reader is still looking at the same person.
        if (reading.value?.id === student.id) readingDetail.value = detail;
    } catch (issue) {
        // The register's own copy of the row is enough to read by.
        readingDetail.value = null;
    } finally {
        readingBusy.value = false;
    }
}

/** The invoices `/students/{id}` brings back, newest month first. */
const readingBills = computed(() => {
    const bills = Array.isArray(readingDetail.value?.bills) ? readingDetail.value.bills : [];

    return [...bills]
        .sort((a, b) => {
            const years = (Number(b.year) || 0) - (Number(a.year) || 0);
            if (years) return years;

            return monthIndex(b.month) - monthIndex(a.month);
        })
        .slice(0, 6);
});

/** What still stands on the student's ledger, across every invoice. */
const readingOwed = computed(() => {
    const bills = Array.isArray(readingDetail.value?.bills) ? readingDetail.value.bills : [];

    return bills.reduce((total, bill) => total + (parseFloat(bill.remaining_balance) || 0), 0);
});

/** The profile, as the office typed it. */
const readingFacts = computed(() => {
    const student = reading.value;
    if (!student) return [];

    const facts = [
        { label: 'Student ID', value: student.student_id || '—' },
        { label: 'Date of birth', value: student.date_of_birth ? formatDate(student.date_of_birth) : '—' },
        { label: 'Age', value: student.age ? String(student.age) : '—' },
        { label: 'Email', value: student.user?.email || '—' },
        { label: 'Login name', value: student.user?.name || '—' },
        { label: 'Phone', value: student.user?.phone || '—' },
        { label: 'Facebook', value: student.facebook || '—' },
        { label: 'Identity card no.', value: student.identity_card_number || '—' },
        { label: 'University', value: student.university || '—' },
        { label: 'Faculty', value: student.faculty || '—' },
        { label: 'Major', value: student.major || '—' },
        { label: 'Year of study', value: student.year_of_study || '—' },
        { label: 'Studies or work', value: workNote(student) },
        { label: 'Emergency contact', value: contactNote(student) },
        { label: 'Checked in', value: student.check_in_date ? formatDate(student.check_in_date) : '—' },
        { label: 'Registered', value: student.created_at ? formatDate(student.created_at) : '—' },
    ];

    // A resident who has left still has a record; say when they went.
    if (student.check_out_date) {
        facts.push({ label: 'Checked out', value: formatDate(student.check_out_date) });
    }

    // Whatever is taken off their bills, when anything is.
    const discount = discountText(student);
    if (discount) facts.push({ label: 'Discount', value: discount });

    return facts;
});

/** Where they live, floor by floor - nothing at all when there is no bed. */
const readingHousing = computed(() => {
    const bed = reading.value?.bed;
    const room = bed?.room;
    if (!room) return [];

    const floor = room.floor;

    return [
        { label: 'Dorm', value: floor?.building?.dorm?.name || '—' },
        { label: 'Building', value: floor?.building?.name || '—' },
        { label: 'Floor', value: floor?.name || '—' },
        { label: 'Room', value: room.room_number ? `Room ${room.room_number}` : '—' },
        { label: 'Bed', value: bed.bed_number ? `Bed ${bed.bed_number}` : '—' },
        { label: 'Room takes', value: room.capacity ? `${room.capacity} students` : '—' },
    ];
});

/** The motorbike in the shed, when there is one. */
const readingVehicle = computed(() => {
    const student = reading.value;
    if (!hasVehicle(student)) return [];

    return [
        { label: 'Vehicle', value: vehicleLabel(student.vehicle_type) },
        { label: 'Plate', value: student.vehicle_plate || '—' },
        { label: 'Model', value: student.vehicle_model || '—' },
    ];
});

/**
 * Every picture the student handed over - themselves, both sides of the
 * identity card, the vehicle and its plate - in the order they should be read.
 * The gallery drops the empty slots, so a student who keeps no bike simply
 * shows three.
 */
const readingPhotos = computed(() => {
    const student = reading.value;
    if (!student) return [];

    return [
        { label: 'Photo of the student', url: student.user?.photo },
        { label: 'Identity card, front', url: student.identity_card_front },
        { label: 'Identity card, back', url: student.identity_card_back },
        { label: 'The vehicle', url: student.vehicle_photo_1 },
        { label: 'The plate', url: student.vehicle_photo_2 },
    ].filter((photo) => Boolean(photo.url));
});

/* --------------------------------------------------------- writing a record */

const composing = ref(false);
const editing = ref(null);
const saving = ref(false);
const formError = ref('');

/*
| One form for the whole record: the login account, the profile, the bed and
| the bike. `bed_id` is held as a string because that is what an option's
| reads - the empty string means 'no bed yet'.
*/
const form = reactive({
    name: '',
    email: '',
    password: '',
    phone: '',
    full_name: '',
    student_id: '',
    gender: 'male',
    date_of_birth: '',
    university: '',
    faculty: '',
    major: '',
    year_of_study: '',
    study_type: 'study',
    workplace: '',
    position: '',
    bed_id: '',
    status: 'active',
    vehicle_type: 'none',
    vehicle_plate: '',
    vehicle_model: '',
    emergency_contact_name: '',
    emergency_contact_phone: '',
});

/** 'Floor 2 · Room 12 · Bed B', so two beds never look alike in the list. */
function bedLabel(bed) {
    const room = bed?.room;
    const floor = room?.floor;

    return [floor?.name, room ? `Room ${room.room_number}` : null, bed?.bed_number ? `Bed ${bed.bed_number}` : null]
        .filter(Boolean)
        .join(' · ');
}

/** A floor takes one gender, or both when it is a mixed one. */
function fitsGender(floor, gender) {
    if (!gender || !floor?.gender) return true;

    return floor.gender === 'mixed' || floor.gender === gender;
}

/*
| The beds on offer.
|
| The office is handed every bed in the estate by the register: the free ones
| are offered for the gender the student is registered as, and the bed they
| already hold stays in the list whatever state it is in - otherwise saving the
| form would quietly take their bed away from them.
*/
const bedOptions = computed(() => {
    const held = editing.value?.bed_id ? String(editing.value.bed_id) : '';

    return beds.value
        .filter(
            (bed) =>
                String(bed.id) === held ||
                (bed.status === 'available' && fitsGender(bed.room?.floor, form.gender)),
        )
        .map((bed) => ({ value: String(bed.id), label: bedLabel(bed) }));
});

/** What the password box asks for, which changes once the account exists. */
const passwordHint = computed(() =>
    editing.value
        ? 'Six characters or more. Leave it empty to keep the password they have.'
        : 'Six characters or more. The student signs in with this, and can change it later.',
);

/**
 * Open the form - empty for a new student, filled in when a row is handed over.
 * The reader closes first: two dialogs would fight over the page behind them.
 */
function openForm(student = null) {
    reading.value = null;
    editing.value = student || null;

    form.name = student?.user?.name || '';
    form.email = student?.user?.email || '';
    // The API never sends a password back, so the box always starts empty.
    form.password = '';
    form.phone = student?.user?.phone || '';
    form.full_name = student?.full_name || '';
    form.student_id = student?.student_id || '';
    form.gender = student?.gender || 'male';
    // A date input only understands yyyy-mm-dd.
    form.date_of_birth = student?.date_of_birth ? String(student.date_of_birth).slice(0, 10) : '';
    form.university = student?.university || '';
    form.faculty = student?.faculty || '';
    form.major = student?.major || '';
    form.year_of_study = student?.year_of_study || '';
    form.study_type = student?.study_type || 'study';
    form.workplace = student?.workplace || '';
    form.position = student?.position || '';
    form.bed_id = student?.bed_id ? String(student.bed_id) : '';
    form.status = student?.status || 'active';
    form.vehicle_type = student?.vehicle_type || 'none';
    form.vehicle_plate = student?.vehicle_plate || '';
    form.vehicle_model = student?.vehicle_model || '';
    form.emergency_contact_name = student?.emergency_contact_name || '';
    form.emergency_contact_phone = student?.emergency_contact_phone || '';
    formError.value = '';

    composing.value = true;
}

function closeForm() {
    composing.value = false;
    editing.value = null;
    formError.value = '';
}

/**
 * Write the student, or write over their record.
 *
 * The login account and the profile are saved in one request, which is why a
 * new student needs a password and an existing one does not: an empty box
 * keeps the password they already sign in with.
 */
async function save() {
    formError.value = '';

    if (!form.full_name.trim()) {
        formError.value = 'Give the student a full name.';
        return;
    }

    if (!form.student_id.trim()) {
        formError.value = 'Give the student their student ID.';
        return;
    }

    if (!form.email.trim()) {
        formError.value = 'The login account needs an email address.';
        return;
    }

    if (!editing.value && form.password.length < 6) {
        formError.value = 'The password is at least six characters.';
        return;
    }

    if (editing.value && form.password && form.password.length < 6) {
        formError.value = 'The new password is at least six characters.';
        return;
    }

    const fullName = form.full_name.trim();
    const atWork = form.study_type !== 'study';

    const payload = {
        // Everyone signs in, so an empty account name falls back to the name.
        name: form.name.trim() || fullName,
        email: form.email.trim(),
        phone: form.phone.trim() || null,
        full_name: fullName,
        student_id: form.student_id.trim(),
        gender: form.gender,
        date_of_birth: form.date_of_birth || null,
        university: form.university.trim() || null,
        faculty: form.faculty.trim() || null,
        major: form.major.trim() || null,
        year_of_study: form.year_of_study.trim() || null,
        study_type: form.study_type,
        workplace: atWork ? form.workplace.trim() || null : null,
        position: atWork ? form.position.trim() || null : null,
        bed_id: form.bed_id ? Number(form.bed_id) : null,
        vehicle_type: form.vehicle_type,
        // A plate only belongs to a motorbike.
        vehicle_plate: form.vehicle_type === 'motorcycle' ? form.vehicle_plate.trim() || null : null,
        vehicle_model: form.vehicle_type === 'none' ? null : form.vehicle_model.trim() || null,
        emergency_contact_name: form.emergency_contact_name.trim() || null,
        emergency_contact_phone: form.emergency_contact_phone.trim() || null,
    };

    // A blank password on the edit form keeps the current one.
    if (form.password) payload.password = form.password;

    const current = editing.value;
    saving.value = true;

    try {
        if (current) {
            // Only the office moves a resident on or off the register.
            payload.status = form.status;
            await api.put(`/students/${current.id}`, payload);
        } else {
            await api.post('/students', payload);
        }

        toast.success(
            current ? 'Student updated' : 'Student added',
            current
                ? `${fullName}'s record has been saved.`
                : `${fullName} has a login account and is on the register.`,
        );

        closeForm();
        await load();
    } catch (issue) {
        formError.value = apiErrorMessage(issue);
    } finally {
        saving.value = false;
    }
}

</script>

