<template>
    <div>
        <AppPageHeader
            eyebrow="Billing"
            title="Create invoices"
            subtitle="Generate monthly room invoices and customize student discounts"
            refresh
            :busy="loading"
            @refresh="reload"
        >
            <template #actions>
                <button
                    v-if="auth.isSuperAdmin"
                    type="button"
                    class="btn btn-secondary btn-sm border-rose-300/80 bg-rose-50/60 text-rose-700 hover:bg-rose-100 hover:text-rose-800 dark:border-rose-500/30 dark:bg-rose-950/30 dark:text-rose-300 dark:hover:bg-rose-900/40"
                    @click="showQuickRoleModal = true"
                >
                    <Zap class="h-4 w-4 text-rose-600 dark:text-rose-400" />
                    <span>Quick Role Billing</span>
                </button>

                <NuxtLink to="/dashboard/billing" class="btn btn-secondary btn-sm">
                    <ArrowLeft class="h-4 w-4" />
                    Register
                </NuxtLink>
            </template>
        </AppPageHeader>

        <!-- Super Admin Fast-Track Billing Banner -->
        <div v-if="auth.isSuperAdmin" class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-rose-500/20 bg-gradient-to-r from-rose-500/10 via-brand-500/5 to-amber-500/10 p-3.5 backdrop-blur-sm dark:border-rose-500/30 dark:bg-rose-950/20">
            <div class="flex items-center gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-rose-600 to-amber-500 text-white shadow-md shadow-rose-500/20">
                    <Zap class="h-4 w-4" />
                </span>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-bold text-slate-900 dark:text-white">Super Admin Quick Billing</span>
                        <span class="badge badge-rose text-[9px] font-bold uppercase tracking-wider">Fast Track</span>
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                        បង្កើតវិក្កយបត្រតាម Role យ៉ាងរហ័សដោយមិនបាច់គណនាតាមបន្ទប់
                    </p>
                </div>
            </div>
            <button
                type="button"
                class="btn btn-primary btn-xs bg-gradient-to-r from-rose-600 to-brand-600 hover:from-rose-500 hover:to-brand-500 border-none text-white shadow-sm"
                @click="showQuickRoleModal = true"
            >
                <Zap class="h-3.5 w-3.5" />
                <span>Open Quick Billing</span>
            </button>
        </div>

        <!-- Invoices are the office's to raise: a leader may read the register,
             but the write endpoints belong to the admin. -->
        <div v-if="!canWrite" class="card card-body flex flex-wrap items-center justify-between gap-4">
            <div class="flex min-w-0 items-start gap-3">
                <span class="icon-chip bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300">
                    <Info class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">Only the office raises invoices</p>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                        Creating an invoice is restricted to administrators.
                    </p>
                </div>
            </div>
            <NuxtLink to="/dashboard/billing" class="btn btn-primary btn-sm">Open the register</NuxtLink>
        </div>

        <!-- The API refused or the network failed: one panel, one way out. -->
        <div v-else-if="error" class="card card-body flex flex-wrap items-center justify-between gap-4">
            <div class="flex min-w-0 items-start gap-3">
                <span class="icon-chip bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
                    <AlertTriangle class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">The billing sheet could not be loaded</p>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ error }}</p>
                </div>
            </div>
            <button type="button" class="btn btn-primary btn-sm" @click="reload">Try again</button>
        </div>

        <!-- The first answer, on its way. -->
        <div v-else-if="loading && !rooms.length" class="grid grid-cols-1 gap-5 xl:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="card p-6">
                <span class="skeleton block h-4 w-40" />
                <span class="skeleton mt-4 block h-11 w-full" />
                <span class="skeleton mt-2 block h-11 w-3/4" />
            </div>
            <div class="card p-6">
                <span class="skeleton block h-4 w-24" />
                <span class="skeleton mt-4 block h-10 w-full" />
            </div>
        </div>

        <template v-else>
            <!-- Modern 2026 Stepper Navigation (Zero clutter) -->
            <div class="mb-5 grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                <div
                    class="flex items-center gap-3 rounded-xl border p-3 transition-all"
                    :class="room
                        ? 'border-brand-500/40 bg-brand-50/50 dark:border-brand-500/20 dark:bg-brand-500/5'
                        : 'border-slate-200/80 bg-white dark:border-white/10 dark:bg-slate-900/40'"
                >
                    <span
                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-xs font-bold transition-all"
                        :class="room
                            ? 'bg-brand-600 text-white shadow-xs shadow-brand-500/30'
                            : 'bg-slate-100 text-slate-500 dark:bg-white/10 dark:text-slate-400'"
                    >
                        1
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-slate-800 dark:text-slate-200">Room &amp; Period</p>
                        <p class="truncate text-[11px] text-slate-400">
                            {{ room ? `Room ${room.room_number} · ${form.month}` : 'Select target room' }}
                        </p>
                    </div>
                </div>

                <div
                    class="flex items-center gap-3 rounded-xl border p-3 transition-all"
                    :class="roomElectricityTotal > 0 || numeric(form.internet) > 0 || numeric(form.cleaning) > 0
                        ? 'border-brand-500/40 bg-brand-50/50 dark:border-brand-500/20 dark:bg-brand-500/5'
                        : 'border-slate-200/80 bg-white dark:border-white/10 dark:bg-slate-900/40'"
                >
                    <span
                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-xs font-bold transition-all"
                        :class="roomElectricityTotal > 0 || numeric(form.internet) > 0
                            ? 'bg-brand-600 text-white shadow-xs shadow-brand-500/30'
                            : 'bg-slate-100 text-slate-500 dark:bg-white/10 dark:text-slate-400'"
                    >
                        2
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-slate-800 dark:text-slate-200">Utilities &amp; Extras</p>
                        <p class="truncate text-[11px] text-slate-400">
                            {{ room ? `Power ${money(roomElectricityTotal)}` : 'Meter & services' }}
                        </p>
                    </div>
                </div>

                <div
                    class="flex items-center gap-3 rounded-xl border p-3 transition-all"
                    :class="picked.length > 0
                        ? 'border-brand-500/40 bg-brand-50/50 dark:border-brand-500/20 dark:bg-brand-500/5'
                        : 'border-slate-200/80 bg-white dark:border-white/10 dark:bg-slate-900/40'"
                >
                    <span
                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-xs font-bold transition-all"
                        :class="picked.length > 0
                            ? 'bg-brand-600 text-white shadow-xs shadow-brand-500/30'
                            : 'bg-slate-100 text-slate-500 dark:bg-white/10 dark:text-slate-400'"
                    >
                        3
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-slate-800 dark:text-slate-200">Residents &amp; Discounts</p>
                        <p class="truncate text-[11px] text-slate-400">
                            {{ picked.length ? `${picked.length} selected` : 'Select who to invoice' }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Nowhere to bill: a bed has to be taken first. -->
            <AppEmpty
                v-if="!rooms.length"
                title="No room has a student in it yet"
                message="An invoice is raised for the students living in a room. Assign beds first."
                :icon="Building2"
            >
                <template #action>
                    <NuxtLink to="/dashboard/rooms" class="btn btn-primary btn-sm">
                        <DoorOpen class="h-4 w-4" />
                        Occupancy
                    </NuxtLink>
                </template>
            </AppEmpty>

            <div v-else class="grid grid-cols-1 gap-5 xl:grid-cols-[minmax(0,1fr)_20rem]">
                <div class="min-w-0 space-y-4">
                    <!-- Step 1: Where and when -->
                    <section class="card">
                        <div class="card-header">
                            <div class="flex items-center gap-2.5">
                                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-brand-100 text-xs font-bold text-brand-700 dark:bg-brand-500/20 dark:text-brand-300">
                                    1
                                </span>
                                <div>
                                    <h2 class="card-title text-sm">Where and when (បន្ទប់ &amp; ខែ)</h2>
                                </div>
                            </div>
                            <AppBadge
                                v-if="room"
                                tone="violet"
                                :label="`Room ${room.room_number} · ${number(occupantsCount)} student(s)`"
                            />
                        </div>

                        <div class="card-body grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-4">
                            <div>
                                <label class="label text-xs" for="invoice-floor">Floor</label>
                                <select id="invoice-floor" v-model="form.floor" class="input py-2 text-xs">
                                    <option v-for="option in floorOptions" :key="option.value" :value="option.value">
                                        {{ option.label }}
                                    </option>
                                </select>
                            </div>

                            <div>
                                <label class="label text-xs" for="invoice-room">Room</label>
                                <select id="invoice-room" v-model="form.room_id" class="input py-2 text-xs" :disabled="!floorOptions.length">
                                    <option v-for="option in roomOptions" :key="option.value" :value="option.value">
                                        {{ option.label }}
                                    </option>
                                </select>
                            </div>

                            <div>
                                <label class="label text-xs" for="invoice-month">Month</label>
                                <select id="invoice-month" v-model="form.month" class="input py-2 text-xs">
                                    <option v-for="month in MONTHS" :key="month" :value="month">{{ month }}</option>
                                </select>
                            </div>

                            <div>
                                <label class="label text-xs" for="invoice-year">Year</label>
                                <input id="invoice-year" v-model="form.year" class="input py-2 text-xs" type="number" min="2000" max="2100" />
                            </div>

                            <div class="sm:col-span-2 lg:col-span-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <label class="label text-xs mb-0" for="invoice-due">Payment Due Date</label>
                                    <span class="text-[11px] text-slate-400">Default: 5th of the month</span>
                                </div>
                                <input id="invoice-due" v-model="form.due_date" class="input mt-1 sm:max-w-xs py-2 text-xs" type="date" />
                            </div>
                        </div>

                        <!-- Clean Rate Summary Ribbon (Zero wordy paragraphs) -->
                        <div v-if="room" class="border-t border-slate-100 p-4 dark:border-white/5">
                            <div class="rounded-xl border border-violet-100 bg-violet-50/50 p-3.5 dark:border-violet-500/20 dark:bg-violet-500/5">
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                                    <span class="text-xs font-bold text-violet-900 dark:text-violet-200">
                                        {{ room.floor || 'Floor' }} · Room {{ room.room_number }}
                                        <span class="font-normal text-slate-500 dark:text-slate-400">({{ isPrivate ? 'Private' : 'Shared' }})</span>
                                    </span>
                                    <span class="text-xs font-semibold text-violet-700 dark:text-violet-300">
                                        Standard Rate: {{ money(room.standard_rent) }}/mo
                                    </span>
                                </div>

                                <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                                    <div class="rounded-lg bg-white/80 p-2.5 border border-slate-200/50 dark:bg-slate-800/60 dark:border-white/5 text-center">
                                        <span class="block text-[10px] font-semibold tracking-wide uppercase text-slate-400">Residents</span>
                                        <span class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ number(occupantsCount) }}</span>
                                    </div>
                                    <div class="rounded-lg bg-white/80 p-2.5 border border-slate-200/50 dark:bg-slate-800/60 dark:border-white/5 text-center">
                                        <span class="block text-[10px] font-semibold tracking-wide uppercase text-slate-400">Rent / student</span>
                                        <span class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ money(rentEach) }}</span>
                                    </div>
                                    <div class="rounded-lg bg-white/80 p-2.5 border border-slate-200/50 dark:bg-slate-800/60 dark:border-white/5 text-center">
                                        <span class="block text-[10px] font-semibold tracking-wide uppercase text-slate-400">Water / student</span>
                                        <span class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ money(waterEach) }}</span>
                                    </div>
                                    <div class="rounded-lg bg-white/80 p-2.5 border border-slate-200/50 dark:bg-slate-800/60 dark:border-white/5 text-center">
                                        <span class="block text-[10px] font-semibold tracking-wide uppercase text-slate-400">Electric / student</span>
                                        <span class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ money(electricityEach) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Step 2: Reading and extras -->
                    <section v-if="room" class="card">
                        <div class="card-header">
                            <div class="flex items-center gap-2.5">
                                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-brand-100 text-xs font-bold text-brand-700 dark:bg-brand-500/20 dark:text-brand-300">
                                    2
                                </span>
                                <div>
                                    <h2 class="card-title text-sm">Electricity &amp; Extras (ភ្លើង &amp; សេវាបន្ទប់)</h2>
                                </div>
                            </div>
                            <AppBadge :tone="roomElectricityTotal > 0 ? 'sky' : 'slate'" :label="`${money(electricityEach)} / student`" />
                        </div>

                        <div class="card-body space-y-3.5">
                            <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                                <div>
                                    <label class="label text-xs" for="invoice-units">Units Used (kWh)</label>
                                    <div class="relative">
                                        <input
                                            id="invoice-units"
                                            v-model="form.units"
                                            class="input py-2 text-xs"
                                            type="number"
                                            min="0"
                                            step="0.1"
                                            placeholder="e.g. 120"
                                        />
                                        <span class="absolute right-3 top-2.5 text-[11px] font-semibold text-slate-400">kWh</span>
                                    </div>
                                </div>

                                <div>
                                    <label class="label text-xs" for="invoice-electric">Total Electricity (USD)</label>
                                    <div class="relative">
                                        <input
                                            id="invoice-electric"
                                            v-model="form.room_electricity_total"
                                            class="input py-2 text-xs"
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            placeholder="0.00"
                                        />
                                        <span class="absolute right-3 top-2.5 text-[11px] font-semibold text-slate-400">USD</span>
                                    </div>
                                </div>
                            </div>

                            <div v-if="occupantsCount > 1 && roomElectricityTotal > 0" class="flex items-center justify-between rounded-xl bg-sky-50/60 px-3.5 py-2 text-xs text-sky-800 dark:bg-sky-500/10 dark:text-sky-300 border border-sky-100 dark:border-sky-500/20">
                                <span class="flex items-center gap-2">
                                    <Zap class="h-3.5 w-3.5 text-sky-600" />
                                    <span>Electricity split:</span>
                                </span>
                                <span class="font-bold tabular-nums">{{ perPersonNote(roomElectricityTotal) }}</span>
                            </div>
                        </div>

                        <div class="card-body border-t border-slate-100 dark:border-white/5">
                            <div class="mb-3 flex items-center justify-between">
                                <p class="text-xs font-bold text-slate-700 dark:text-slate-300">Room Extras (Optional)</p>
                                <span class="text-[11px] text-slate-400">Divided equally among occupants</span>
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                <div v-for="field in extraFields" :key="field.key" class="rounded-xl border border-slate-200/80 p-3 bg-slate-50/40 dark:border-white/5 dark:bg-white/[0.02]">
                                    <label class="label text-xs mb-1.5" :for="`invoice-${field.key}`">{{ field.label }}</label>
                                    <input
                                        :id="`invoice-${field.key}`"
                                        v-model="form[field.key]"
                                        class="input py-1.5 text-xs bg-white dark:bg-slate-900"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        placeholder="0.00"
                                    />
                                    <button
                                        v-if="field.setting && Number(rates[field.setting]) > 0 && !numeric(form[field.key])"
                                        type="button"
                                        class="mt-2 text-left text-[11px] font-medium text-brand-600 hover:text-brand-700 dark:text-brand-300"
                                        @click="useSavedPrice(field.key, field.setting)"
                                    >
                                        + Default: {{ money(savedRoomTotal(field.setting)) }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- The room-wide discount: the whole room, this one month. -->
                    <section v-if="room" class="card border-amber-200 dark:border-amber-500/30">
                        <button
                            type="button"
                            class="card-header w-full text-left"
                            :aria-expanded="showDiscount"
                            @click="showDiscount = !showDiscount"
                        >
                            <span class="flex min-w-0 items-center gap-3">
                                <span class="icon-chip bg-amber-100 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300">
                                    <Sparkles class="h-5 w-5" />
                                </span>
                                <span class="min-w-0">
                                    <span class="block card-title text-sm">Room-wide discount (optional)</span>
                                    <span class="block text-[11px] text-slate-400">
                                        Deducts from all students in Room {{ room.room_number }} for this month
                                    </span>
                                </span>
                            </span>
                            <span class="flex shrink-0 items-center gap-2">
                                <AppBadge
                                    :tone="roomDiscountLabel ? 'amber' : 'slate'"
                                    :label="roomDiscountLabel ? `Room-wide ${roomDiscountLabel}` : 'None'"
                                />
                                <ChevronDown v-if="showDiscount" class="h-4 w-4 text-slate-400" />
                                <ChevronRight v-else class="h-4 w-4 text-slate-400" />
                            </span>
                        </button>

                        <div v-if="showDiscount" class="card-body pt-0">
                            <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-white/10">
                                <div
                                    class="hidden grid-cols-[1.4fr_1fr_0.9fr] items-center gap-3 border-b border-slate-100 bg-slate-50 px-3 py-2 text-[11px] font-semibold tracking-wide text-slate-400 uppercase sm:grid dark:border-white/5 dark:bg-white/5"
                                >
                                    <span>Cost</span>
                                    <span>Type</span>
                                    <span>Discount Value</span>
                                </div>

                                <div
                                    v-for="row in discountRows"
                                    :key="row.key"
                                    class="grid grid-cols-1 gap-2.5 border-b border-slate-100 px-3 py-2.5 last:border-0 sm:grid-cols-[1.4fr_1fr_0.9fr] sm:items-center dark:border-white/5"
                                    :class="row.key === 'all' ? 'bg-amber-50/50 dark:bg-amber-500/5' : ''"
                                >
                                    <label class="flex cursor-pointer items-center gap-2.5 select-none">
                                        <input
                                            type="checkbox"
                                            class="h-4 w-4 rounded border-slate-300 text-amber-600 focus:ring-2 focus:ring-amber-500/40"
                                            :checked="row.on"
                                            @change="tickRule(row, $event.target.checked)"
                                        />
                                        <span
                                            class="text-xs font-semibold"
                                            :class="row.key === 'all' ? 'text-amber-800 dark:text-amber-200' : 'text-slate-700 dark:text-slate-200'"
                                        >
                                            {{ row.label }}
                                        </span>
                                    </label>

                                    <select v-model="row.discount_type" class="input py-1.5 text-xs" :disabled="!row.on">
                                        <option v-for="option in DISCOUNT_TYPE_OPTIONS" :key="option.value" :value="option.value">
                                            {{ option.label }}
                                        </option>
                                    </select>

                                    <input
                                        v-model="row.value"
                                        class="input py-1.5 text-xs tabular-nums"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        placeholder="0"
                                        :disabled="!row.on"
                                    />
                                </div>
                            </div>

                            <div class="mt-3.5 grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="label text-xs" for="invoice-discount-note">Reason / Note (Optional)</label>
                                    <input
                                        id="invoice-discount-note"
                                        v-model="discountNote"
                                        class="input py-1.5 text-xs"
                                        maxlength="255"
                                        placeholder="e.g. Early payment promo"
                                    />
                                </div>

                                <label
                                    class="flex items-center gap-2.5 rounded-xl bg-slate-50 p-2.5 text-xs text-slate-500 select-none dark:bg-white/5 dark:text-slate-400 sm:mt-6"
                                >
                                    <input
                                        v-model="applyToBill"
                                        type="checkbox"
                                        class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-2 focus:ring-brand-500/40"
                                    />
                                    <span>Apply to existing invoices of this month</span>
                                </label>
                            </div>

                            <div class="mt-3.5 flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 pt-3 dark:border-white/5">
                                <p v-if="discountError" class="mr-auto text-xs font-medium text-rose-600">{{ discountError }}</p>
                                <p v-else-if="discountSaved" class="mr-auto text-xs font-medium text-emerald-600">{{ discountSaved }}</p>

                                <button
                                    v-if="roomDiscountLabel"
                                    type="button"
                                    class="btn btn-secondary btn-xs"
                                    :disabled="savingDiscount"
                                    @click="removeDiscount"
                                >
                                    <Trash2 class="h-3.5 w-3.5" />
                                    Remove
                                </button>

                                <button type="button" class="btn btn-primary btn-xs" :disabled="savingDiscount" @click="saveDiscount()">
                                    <RefreshCw v-if="savingDiscount" class="h-3.5 w-3.5 animate-spin" />
                                    {{ roomDiscountLabel ? 'Save Discount' : 'Apply Room Discount' }}
                                </button>
                            </div>
                        </div>
                    </section>

                    <!-- Individual student discount for this month: specific students in this room (optional) -->
                    <section v-if="room && occupants.length" class="card border-sky-200 dark:border-sky-500/30">
                        <button
                            type="button"
                            class="card-header w-full text-left"
                            :aria-expanded="showStudentDiscounts"
                            @click="showStudentDiscounts = !showStudentDiscounts"
                        >
                            <span class="flex min-w-0 items-center gap-3">
                                <span class="icon-chip bg-sky-100 text-sky-600 dark:bg-sky-500/15 dark:text-sky-300">
                                    <Sparkles class="h-5 w-5" />
                                </span>
                                <span class="min-w-0">
                                    <span class="block card-title text-sm">បញ្ចុះតម្លៃសម្រាប់ម្នាក់តាមខែ (Individual monthly discounts)</span>
                                    <span class="block text-[11px] text-slate-400">
                                        Set specific discount for individual students in Room {{ room.room_number }}
                                    </span>
                                </span>
                            </span>
                            <span class="flex shrink-0 items-center gap-2">
                                <AppBadge
                                    :tone="discountedOccupantsCount > 0 ? 'sky' : 'slate'"
                                    :label="discountedOccupantsCount > 0 ? `${discountedOccupantsCount} student(s) discounted` : 'None'"
                                />
                                <ChevronDown v-if="showStudentDiscounts" class="h-4 w-4 text-slate-400" />
                                <ChevronRight v-else class="h-4 w-4 text-slate-400" />
                            </span>
                        </button>

                        <div v-if="showStudentDiscounts" class="card-body pt-0">
                            <div class="divide-y divide-slate-100 overflow-hidden rounded-xl border border-slate-200 dark:divide-white/5 dark:border-white/10">
                                <div
                                    v-for="row in occupantRows"
                                    :key="row.occupant.student_id"
                                    class="flex flex-wrap items-center justify-between gap-3 p-3 transition-colors hover:bg-slate-50/60 dark:hover:bg-white/[0.02]"
                                >
                                    <div class="flex items-center gap-3 min-w-0">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-sky-100 text-xs font-bold text-sky-700 dark:bg-sky-500/15 dark:text-sky-300">
                                            {{ initials(row.occupant.name) }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="truncate text-xs font-bold text-slate-800 dark:text-slate-200">
                                                {{ row.occupant.name }}
                                            </p>
                                            <p class="text-[11px] text-slate-400">
                                                {{ row.occupant.bed_number ? `Bed ${row.occupant.bed_number}` : 'No bed' }}
                                            </p>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-2.5">
                                        <AppBadge
                                            v-if="row.month"
                                            tone="sky"
                                            :label="`This month: ${row.month}`"
                                        />
                                        <span v-else class="text-xs text-slate-400 italic">No discount</span>

                                        <button
                                            type="button"
                                            class="btn btn-secondary btn-xs inline-flex items-center gap-1.5"
                                            @click="openStudentDiscountModal(row.occupant)"
                                        >
                                            <Sparkles class="h-3.5 w-3.5 text-amber-500" />
                                            <span>{{ row.month ? 'Edit discount (កែប្រែ)' : 'Add discount (បញ្ចុះតម្លៃ)' }}</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- 3. Who gets an invoice: every tick makes one, with its own discounts. -->
                    <section v-if="room" class="card">
                        <div class="card-header">
                            <div class="flex items-center gap-2.5">
                                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-brand-100 text-xs font-bold text-brand-700 dark:bg-brand-500/20 dark:text-brand-300">
                                    3
                                </span>
                                <div>
                                    <h2 class="card-title text-sm">Who gets an invoice (សិស្សត្រូវចេញវិក្កយបត្រ)</h2>
                                    <p class="text-[11px] text-slate-400">
                                        {{ number(picked.length) }} of {{ number(occupantsCount) }} selected
                                    </p>
                                </div>
                            </div>
                            <button
                                type="button"
                                class="text-xs font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-300"
                                @click="toggleAll"
                            >
                                {{ picked.length === occupantsCount ? 'Clear all' : 'Select all' }}
                            </button>
                        </div>

                        <div class="card-body space-y-2.5">
                            <div
                                v-for="row in occupantRows"
                                :key="row.occupant.student_id"
                                class="rounded-xl border transition-all"
                                :class="
                                    isPicked(row.occupant)
                                        ? 'border-brand-500/40 bg-brand-50/40 shadow-xs dark:border-brand-500/30 dark:bg-brand-500/5'
                                        : 'border-slate-200/80 bg-white hover:border-slate-300 dark:border-white/10 dark:bg-slate-900/40'
                                "
                            >
                                <div class="flex flex-wrap items-center justify-between gap-3 p-3.5">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <label class="flex shrink-0 cursor-pointer items-center">
                                            <input
                                                type="checkbox"
                                                class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-2 focus:ring-brand-500/40"
                                                :checked="isPicked(row.occupant)"
                                                @change="toggle(row.occupant.student_id)"
                                            />
                                        </label>

                                        <span
                                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gradient-to-tr from-violet-600 to-indigo-600 text-xs font-bold text-white shadow-sm shadow-violet-500/20"
                                        >
                                            {{ initials(row.occupant.name) }}
                                        </span>

                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2">
                                                <p class="truncate text-sm font-bold text-slate-800 dark:text-slate-100">
                                                    {{ row.occupant.name }}
                                                </p>
                                                <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600 dark:bg-white/10 dark:text-slate-300">
                                                    {{ row.occupant.bed_number ? `Bed ${row.occupant.bed_number}` : 'No bed' }}
                                                </span>
                                                <span v-if="row.occupant.existing_bill" class="badge badge-amber text-[9px] font-bold">
                                                    Billed
                                                </span>
                                            </div>

                                            <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                                <span v-if="Number(row.occupant.outstanding) > 0" class="text-[11px] font-medium text-rose-500">
                                                    Owes {{ money(row.occupant.outstanding) }}
                                                </span>
                                                <button
                                                    v-if="row.month"
                                                    type="button"
                                                    class="inline-flex items-center gap-1 rounded-md border border-sky-300 bg-sky-50 px-2 py-0.5 text-[11px] font-semibold text-sky-700 hover:bg-sky-100 dark:border-sky-500/30 dark:bg-sky-500/10 dark:text-sky-300"
                                                    @click.stop="openStudentDiscountModal(row.occupant)"
                                                >
                                                    <Sparkles class="h-3 w-3 text-sky-500" />
                                                    <span>This month: {{ row.month }}</span>
                                                </button>
                                                <button
                                                    v-else
                                                    type="button"
                                                    class="inline-flex items-center gap-1 rounded-md border border-dashed border-slate-300 px-1.5 py-0.5 text-[11px] text-slate-500 hover:border-brand-400 hover:text-brand-600 dark:border-white/10 dark:text-slate-400"
                                                    @click.stop="openStudentDiscountModal(row.occupant)"
                                                >
                                                    <Sparkles class="h-3 w-3 text-amber-500" />
                                                    <span>+ Discount (បញ្ចុះតម្លៃ)</span>
                                                </button>
                                                <AppBadge v-if="row.personal" tone="emerald" :label="`Every invoice ${row.personal}`" />
                                            </div>
                                        </div>
                                    </div>

                                    <div class="shrink-0 text-right">
                                        <p class="text-base font-extrabold text-slate-900 tabular-nums dark:text-white">
                                            {{ money(row.total) }}
                                        </p>
                                        <p v-if="row.story.discount > 0" class="text-xs font-semibold text-emerald-600">
                                            − {{ money(row.story.discount) }} off
                                        </p>
                                    </div>
                                </div>

                                <!-- Bottom row: compact Late Fee & actions -->
                                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100/80 px-3.5 py-2 dark:border-white/5 bg-slate-50/40 dark:bg-white/[0.01]">
                                    <div class="flex items-center gap-2">
                                        <label class="text-[11px] font-semibold text-slate-500 dark:text-slate-400" :for="`late-${row.occupant.student_id}`">
                                            Late fee ($):
                                        </label>
                                        <input
                                            :id="`late-${row.occupant.student_id}`"
                                            v-model="lateFees[row.occupant.student_id]"
                                            class="input w-24 py-1 text-xs"
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            placeholder="0.00"
                                        />
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <button
                                            type="button"
                                            class="btn btn-ghost btn-xs text-brand-600 hover:text-brand-700 dark:text-brand-300"
                                            @click.stop="openStudentDiscountModal(row.occupant)"
                                        >
                                            <Sparkles class="h-3.5 w-3.5 text-amber-500" />
                                            <span>{{ row.month ? `Edit discount (${row.month})` : 'Set discount' }}</span>
                                        </button>
                                        <NuxtLink
                                            v-if="row.occupant.existing_bill"
                                            :to="`/dashboard/billing/${row.occupant.existing_bill}`"
                                            class="text-[11px] font-semibold text-brand-600 hover:underline dark:text-brand-400"
                                        >
                                            Open invoice →
                                        </NuxtLink>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>
                <!-- The running total: what the ticks and the figures come to, and the
                     one button that shows the invoices before any of them is written. -->
                <aside class="space-y-4 xl:sticky xl:top-24 xl:self-start">
                    <div class="card overflow-hidden shadow-sm">
                        <div class="h-1.5 w-full bg-gradient-to-r from-brand-600 via-violet-600 to-indigo-600" />
                        <div class="card-header pb-2">
                            <p class="card-title text-sm">Invoice Summary</p>
                            <AppBadge v-if="room" tone="violet" :label="monthLabel(form.month, form.year)" />
                        </div>

                        <div class="card-body space-y-2.5 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500 dark:text-slate-400">Target Room</span>
                                <span class="font-bold text-slate-800 dark:text-slate-100">
                                    {{ room ? `Room ${room.room_number}` : '—' }}
                                </span>
                            </div>

                            <div class="flex items-center justify-between">
                                <span class="text-slate-500 dark:text-slate-400">Selected Students</span>
                                <span class="font-bold text-slate-800 dark:text-slate-100 tabular-nums">
                                    {{ number(picked.length) }} / {{ number(occupantsCount) }}
                                </span>
                            </div>

                            <div class="flex items-center justify-between">
                                <span class="text-slate-500 dark:text-slate-400">New Invoices</span>
                                <span class="font-bold text-slate-800 dark:text-slate-100 tabular-nums">
                                    {{ number(reviewNew.length) }}
                                </span>
                            </div>

                            <div v-if="reviewExisting.length" class="flex items-center justify-between">
                                <span class="text-slate-500 dark:text-slate-400">Already Invoiced</span>
                                <span class="font-bold text-amber-600 tabular-nums">{{ number(reviewExisting.length) }}</span>
                            </div>

                            <div v-if="runDiscount > 0" class="flex items-center justify-between">
                                <span class="text-slate-500 dark:text-slate-400">Total Discounts</span>
                                <span class="font-bold text-emerald-600 tabular-nums">− {{ money(runDiscount) }}</span>
                            </div>

                            <div v-if="runArrears > 0" class="flex items-center justify-between">
                                <span class="text-slate-500 dark:text-slate-400">Arrears Carried</span>
                                <span class="font-bold text-slate-800 dark:text-slate-100 tabular-nums">{{ money(runArrears) }}</span>
                            </div>

                            <div class="flex items-baseline justify-between border-t border-slate-100 pt-3 dark:border-white/5">
                                <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">Total Invoices</span>
                                <span class="text-xl font-black text-slate-900 tabular-nums dark:text-white">{{ money(runTotal) }}</span>
                            </div>

                            <button
                                type="button"
                                class="btn btn-primary w-full py-2.5 text-xs font-bold shadow-md shadow-brand-500/20"
                                :disabled="!canReview"
                                @click="review()"
                            >
                                <Receipt class="h-4 w-4" />
                                Review &amp; Generate
                            </button>

                            <p class="text-center text-[10px] text-slate-400">
                                <template v-if="!room">Select a room to begin</template>
                                <template v-else-if="!picked.length">Select at least one resident</template>
                                <template v-else-if="!reviewNew.length">All selected residents already have invoices</template>
                                <template v-else>Invoices will be previewed before saving</template>
                            </p>
                        </div>
                    </div>
                </aside>
            </div>
        </template>
        <!-- Nothing is written straight from the form: the invoices are shown first,
             exactly as they will carry, and only a confirmation here writes them. -->
        <AppModal
            :open="reviewOpen"
            size="xl"
            title="Review Invoices (ពិនិត្យវិក្កយបត្រ)"
            :subtitle="reviewSubtitle"
            @close="reviewOpen = false"
        >
            <div class="space-y-5">
                <!-- Top Branded Header Banner -->
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between rounded-2xl border border-slate-200/90 bg-gradient-to-r from-teal-50/50 via-slate-50 to-brand-50/40 p-4 dark:border-white/10 dark:from-slate-900 dark:via-teal-950/20 dark:to-brand-950/20">
                    <div class="flex items-center gap-3.5">
                        <img
                            src="/Logo/GlobalLogo.png"
                            alt="Global Student Centre"
                            class="h-12 w-auto shrink-0 object-contain drop-shadow-xs"
                        />
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                                    Global Student Centre
                                </h3>
                                <span class="badge badge-teal text-[9px] font-bold uppercase tracking-wider">
                                    Invoice Preview · ព្រាង
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Room {{ room?.room_number }} · {{ monthLabel(form.month, form.year) }} · Due {{ formatDate(form.due_date) }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center justify-between sm:flex-col sm:items-end sm:justify-center border-t border-slate-200/60 pt-2 sm:border-0 sm:pt-0 dark:border-white/5">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Generation</span>
                        <span class="text-lg font-black text-brand-600 dark:text-brand-400 tabular-nums">
                            {{ money(runTotal) }}
                        </span>
                    </div>
                </div>

                <!-- Room Bill Summary -->
                <div class="rounded-2xl border border-slate-200/80 bg-slate-50/50 p-4 dark:border-white/10 dark:bg-white/[0.02]">
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-2">
                            <Building2 class="h-4 w-4 text-teal-600 dark:text-teal-400" />
                            <span class="text-xs font-bold text-slate-800 dark:text-slate-200">
                                Room {{ room?.room_number }} Total Costs (បន្ទុកសរុបបន្ទប់)
                            </span>
                        </div>
                        <span class="text-xs font-black text-slate-900 dark:text-white tabular-nums">
                            {{ money(reviewRoomTotal) }}
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                        <div
                            v-for="row in reviewRoomRows"
                            :key="row.label"
                            class="rounded-xl border border-slate-200/60 bg-white p-2.5 dark:border-white/5 dark:bg-slate-800/50"
                        >
                            <span class="block text-[10px] font-semibold text-slate-400 uppercase tracking-wider truncate">{{ row.label }}</span>
                            <span class="block text-xs font-bold text-slate-800 dark:text-slate-100 tabular-nums">{{ money(row.amount) }}</span>
                            <span class="block text-[9px] text-slate-400 truncate">{{ row.note }}</span>
                        </div>
                    </div>
                </div>

                <!-- Notice if existing invoice found -->
                <div
                    v-if="reviewExistingNote"
                    class="flex items-center gap-2.5 rounded-xl border border-amber-500/20 bg-amber-50/80 p-3 text-xs text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300"
                >
                    <AlertTriangle class="h-4 w-4 shrink-0 text-amber-600" />
                    <span>{{ reviewExistingNote }}</span>
                </div>

                <!-- Student Invoices to be Created -->
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <Receipt class="h-4 w-4 text-teal-600 dark:text-teal-400" />
                            <span class="text-xs font-bold text-slate-800 dark:text-slate-200">
                                Invoices to be created (វិក្កយបត្រត្រូវចេញ · {{ number(reviewNew.length) }})
                            </span>
                        </div>
                        <span class="text-[11px] text-slate-400 font-medium">
                            {{ number(reviewNew.length) }} resident(s) selected
                        </span>
                    </div>

                    <div
                        v-for="row in reviewNew"
                        :key="row.occupant.student_id"
                        class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-xs dark:border-white/10 dark:bg-slate-900/60"
                    >
                        <!-- Student Invoice Header -->
                        <div class="flex items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/60 px-4 py-3 dark:border-white/5 dark:bg-white/[0.02]">
                            <div class="flex items-center gap-3 min-w-0">
                                <AppAvatar :name="row.occupant.name" class="h-8 w-8 text-xs font-bold ring-1 ring-white dark:ring-slate-800" />
                                <div class="min-w-0">
                                    <p class="truncate text-xs font-bold text-slate-900 dark:text-white">
                                        {{ row.occupant.name }}
                                    </p>
                                    <div class="flex items-center gap-1.5 text-[10px] text-slate-400">
                                        <span class="badge badge-slate text-[9px]">{{ row.occupant.bed_number ? `Bed ${row.occupant.bed_number}` : 'Bed —' }}</span>
                                        <span>·</span>
                                        <span>{{ monthLabel(form.month, form.year) }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="text-right">
                                <span class="text-sm font-black text-slate-900 dark:text-white tabular-nums">
                                    {{ money(row.total) }}
                                </span>
                                <span v-if="row.story.discount > 0" class="block text-[10px] font-bold text-emerald-600">
                                    − {{ money(row.story.discount) }} off
                                </span>
                            </div>
                        </div>

                        <!-- Mini Itemized Table -->
                        <div class="divide-y divide-slate-100 px-4 text-xs dark:divide-white/5">
                            <div
                                v-for="line in row.lines"
                                :key="line.key"
                                class="flex items-center justify-between py-2"
                            >
                                <div class="flex items-center gap-2">
                                    <span class="text-slate-600 dark:text-slate-300 font-medium">{{ line.label }}</span>
                                    <span v-if="line.off > 0" class="badge badge-emerald text-[9px]">
                                        − {{ money(line.off) }}
                                    </span>
                                </div>
                                <div class="text-right tabular-nums">
                                    <span class="font-bold text-slate-800 dark:text-slate-200">{{ money(line.net) }}</span>
                                    <span v-if="line.off > 0" class="ml-1 text-[10px] text-slate-400 line-through">
                                        {{ money(line.amount) }}
                                    </span>
                                </div>
                            </div>

                            <!-- Late fee & Arrears rows if applicable -->
                            <div v-if="row.lateFee > 0" class="flex items-center justify-between py-2 text-rose-600">
                                <span class="font-medium">Late fee (ប្រាក់ពិន័យ)</span>
                                <span class="font-bold tabular-nums">+ {{ money(row.lateFee) }}</span>
                            </div>

                            <div v-if="row.arrears > 0" class="flex items-center justify-between py-2 text-amber-600">
                                <span class="font-medium">Previous arrears (សមតុល្យចាស់)</span>
                                <span class="font-bold tabular-nums">+ {{ money(row.arrears) }}</span>
                            </div>
                        </div>

                        <!-- Footer tags -->
                        <div v-if="row.parts.length" class="border-t border-slate-100 bg-emerald-50/30 px-4 py-2 text-[10px] font-medium text-emerald-700 dark:border-white/5 dark:bg-emerald-500/5 dark:text-emerald-300">
                            Discounts applied: {{ row.parts.join(' · ') }}
                        </div>
                    </div>

                    <div v-if="!reviewNew.length" class="rounded-2xl border border-slate-200/80 bg-slate-50 p-6 text-center text-xs text-slate-500 dark:border-white/10 dark:bg-white/5 dark:text-slate-400">
                        Nothing new to write for {{ monthLabel(form.month, form.year) }}.
                    </div>
                </div>
            </div>

            <template #footer>
                <p v-if="writeError" class="mr-auto text-xs font-medium text-rose-600">{{ writeError }}</p>
                <p v-else-if="!reviewNew.length" class="mr-auto text-xs font-medium text-amber-600">
                    There is nothing new to write for this month.
                </p>

                <button type="button" class="btn btn-secondary" @click="reviewOpen = false">Go back</button>
                <button type="button" class="btn btn-primary" :disabled="writing || !reviewNew.length" @click="writeInvoices">
                    <RefreshCw v-if="writing" class="h-4 w-4 animate-spin" />
                    {{ writing ? 'Writing…' : `Write ${number(reviewNew.length)} invoice${reviewNew.length === 1 ? '' : 's'}` }}
                </button>
            </template>
        </AppModal>

        <!-- What came of it: every invoice the API wrote, and what it came to. -->
        <AppModal :open="Boolean(result)" size="lg" :title="resultTitle" :subtitle="resultSubtitle" @close="closeResult">
            <div v-if="result" class="space-y-4">
                <!-- Brand Result Header -->
                <div class="flex items-center gap-3 border-b border-slate-100 pb-3 dark:border-white/5">
                    <img src="/Logo/GlobalLogo.png" alt="Global Student Centre" class="h-10 w-auto object-contain" />
                    <div>
                        <p class="text-xs font-bold text-slate-900 dark:text-white">Global Student Centre</p>
                        <p class="text-[10px] text-slate-400">Invoices successfully created &amp; updated</p>
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-3">
                    <div class="rounded-xl bg-emerald-50 p-3 dark:bg-emerald-500/10">
                        <p class="text-[11px] font-semibold tracking-wide text-emerald-700 uppercase dark:text-emerald-300">Written</p>
                        <p class="mt-1 text-xl font-extrabold text-emerald-800 tabular-nums dark:text-emerald-200">
                            {{ number(result.created.length) }}
                        </p>
                    </div>
                    <div class="rounded-xl bg-sky-50 p-3 dark:bg-sky-500/10">
                        <p class="text-[11px] font-semibold tracking-wide text-sky-700 uppercase dark:text-sky-300">Updated</p>
                        <p class="mt-1 text-xl font-extrabold text-sky-800 tabular-nums dark:text-sky-200">
                            {{ number(result.updated.length) }}
                        </p>
                    </div>
                    <div class="rounded-xl bg-amber-50 p-3 dark:bg-amber-500/10">
                        <p class="text-[11px] font-semibold tracking-wide text-amber-700 uppercase dark:text-amber-300">Left alone</p>
                        <p class="mt-1 text-xl font-extrabold text-amber-800 tabular-nums dark:text-amber-200">
                            {{ number(result.skipped.length) }}
                        </p>
                    </div>
                </div>

                <div v-if="result.created.length" class="overflow-hidden rounded-xl border border-slate-200 dark:border-white/10">
                    <div
                        class="flex items-center justify-between gap-4 border-b border-slate-100 bg-slate-50 px-4 py-2.5 text-[11px] font-semibold tracking-wide text-slate-400 uppercase dark:border-white/5 dark:bg-white/5"
                    >
                        <span>Student</span>
                        <span>Invoice</span>
                    </div>

                    <div
                        v-for="row in result.created"
                        :key="row.bill_number"
                        class="flex items-center justify-between gap-4 border-b border-slate-100 px-4 py-2.5 text-sm last:border-0 dark:border-white/5"
                    >
                        <span class="min-w-0">
                            <span class="block truncate font-medium text-slate-700 dark:text-slate-200">{{ row.name || 'Student' }}</span>
                            <span class="block font-mono text-[11px] text-slate-400">{{ row.bill_number }}</span>
                        </span>
                        <span class="shrink-0 font-medium text-slate-800 tabular-nums dark:text-slate-100">{{ money(row.total_due) }}</span>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-4 rounded-xl bg-slate-50 px-4 py-3 dark:bg-white/5">
                    <p class="text-sm text-slate-500 dark:text-slate-400">
                        {{ monthLabel(form.month, form.year) }} · Room {{ room?.room_number }}
                    </p>
                    <p class="text-base font-bold text-slate-900 tabular-nums dark:text-white">{{ money(result.total_due) }}</p>
                </div>

                <p v-if="result.skipped.length" class="text-xs leading-relaxed text-slate-400">
                    {{ number(result.skipped.length) }} invoice{{ result.skipped.length === 1 ? ' was' : 's were' }} left exactly
                    as {{ result.skipped.length === 1 ? 'it was' : 'they were' }}: a student who already has an invoice for the
                    month is never overwritten.
                </p>
            </div>

            <template #footer>
                <button type="button" class="btn btn-secondary" @click="closeResult">Write another</button>
                <NuxtLink to="/dashboard/billing" class="btn btn-primary">
                    <Receipt class="h-4 w-4" />
                    Open the register
                </NuxtLink>
            </template>
        </AppModal>

        <!-- Student Monthly Discount Modal: បញ្ចុះតម្លៃសម្រាប់ម្នាក់តាមខែ -->
        <AppModal
            :open="studentDiscountModalOpen"
            size="lg"
            :title="`បញ្ចុះតម្លៃសម្រាប់ ${activeOccupant?.name || 'សិស្ស'} — ${monthLabel(form.month, form.year)}`"
            subtitle="Individual discount for this student alone, for this month's invoice"
            @close="studentDiscountModalOpen = false"
        >
            <div class="space-y-4">
                <!-- Student Info & Live Estimated Preview Header -->
                <div class="rounded-2xl border border-sky-100 bg-gradient-to-br from-sky-50/80 via-white to-sky-50/30 p-4 shadow-sm dark:border-sky-500/20 dark:from-sky-500/10 dark:via-transparent dark:to-sky-500/5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-tr from-sky-500 to-indigo-600 text-sm font-bold text-white shadow-md shadow-sky-500/20">
                                {{ initials(activeOccupant?.name) }}
                            </span>
                            <div>
                                <h4 class="text-base font-bold text-slate-800 dark:text-slate-100">{{ activeOccupant?.name }}</h4>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Room {{ room?.room_number }} · {{ activeOccupant?.bed_number ? `Bed ${activeOccupant.bed_number}` : 'No bed' }}
                                    · Month: <strong class="text-slate-700 dark:text-slate-300">{{ monthLabel(form.month, form.year) }}</strong>
                                </p>
                            </div>
                        </div>

                        <div v-if="activeStudentStory" class="text-right">
                            <span class="text-[11px] font-medium tracking-wide uppercase text-slate-400">Estimated Student Bill</span>
                            <div class="flex items-baseline justify-end gap-2">
                                <span v-if="activeStudentStory.discount > 0" class="text-xs font-semibold text-emerald-600">
                                    − {{ money(activeStudentStory.discount) }} off
                                </span>
                                <span class="text-lg font-extrabold text-slate-900 dark:text-white tabular-nums">
                                    {{ money(activeStudentStory.total) }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Mini charges preview before discount -->
                    <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-sky-100/80 pt-2.5 text-xs text-slate-600 dark:border-white/5 dark:text-slate-400">
                        <span class="font-medium text-slate-400">Charges before discount:</span>
                        <span class="rounded-md bg-white/80 px-2 py-0.5 border border-slate-200/60 dark:bg-slate-800/60 dark:border-white/10">Rent: {{ money(rentEach) }}</span>
                        <span class="rounded-md bg-white/80 px-2 py-0.5 border border-slate-200/60 dark:bg-slate-800/60 dark:border-white/10">Water: {{ money(waterEach) }}</span>
                        <span class="rounded-md bg-white/80 px-2 py-0.5 border border-slate-200/60 dark:bg-slate-800/60 dark:border-white/10">Electricity: {{ money(sharedShare(form.room_electricity_total, activeStudentIndex)) }}</span>
                    </div>
                </div>

                <!-- Quick Presets -->
                <div class="space-y-1.5">
                    <label class="text-[11px] font-semibold tracking-wider uppercase text-slate-400">
                        Quick Presets (ជម្រើសបញ្ចុះតម្លៃរហ័ស)
                    </label>
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 shadow-2xs transition hover:border-brand-400 hover:bg-brand-50 hover:text-brand-600 dark:border-white/10 dark:bg-slate-800 dark:text-slate-300 dark:hover:border-brand-400 dark:hover:bg-brand-500/10"
                            @click="applyPreset('free_rent')"
                        >
                            <Sparkles class="h-3.5 w-3.5 text-amber-500" />
                            <span>Free Rent (Rent 100%)</span>
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 shadow-2xs transition hover:border-brand-400 hover:bg-brand-50 hover:text-brand-600 dark:border-white/10 dark:bg-slate-800 dark:text-slate-300 dark:hover:border-brand-400 dark:hover:bg-brand-500/10"
                            @click="applyPreset('rent_5')"
                        >
                            <span>Rent −$5.00</span>
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 shadow-2xs transition hover:border-brand-400 hover:bg-brand-50 hover:text-brand-600 dark:border-white/10 dark:bg-slate-800 dark:text-slate-300 dark:hover:border-brand-400 dark:hover:bg-brand-500/10"
                            @click="applyPreset('rent_10')"
                        >
                            <span>Rent −$10.00</span>
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 shadow-2xs transition hover:border-brand-400 hover:bg-brand-50 hover:text-brand-600 dark:border-white/10 dark:bg-slate-800 dark:text-slate-300 dark:hover:border-brand-400 dark:hover:bg-brand-500/10"
                            @click="applyPreset('10_percent_all')"
                        >
                            <span>10% Off All</span>
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 shadow-2xs transition hover:border-brand-400 hover:bg-brand-50 hover:text-brand-600 dark:border-white/10 dark:bg-slate-800 dark:text-slate-300 dark:hover:border-brand-400 dark:hover:bg-brand-500/10"
                            @click="applyPreset('20_percent_all')"
                        >
                            <span>20% Off All</span>
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 shadow-2xs transition hover:border-brand-400 hover:bg-brand-50 hover:text-brand-600 dark:border-white/10 dark:bg-slate-800 dark:text-slate-300 dark:hover:border-brand-400 dark:hover:bg-brand-500/10"
                            @click="applyPreset('50_percent_all')"
                        >
                            <span>50% Off All</span>
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-rose-50/50 px-2.5 py-1 text-xs font-medium text-rose-600 transition hover:bg-rose-100 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-400"
                            @click="applyPreset('clear')"
                        >
                            <Trash2 class="h-3.5 w-3.5" />
                            <span>Clear rules</span>
                        </button>
                    </div>
                </div>

                <!-- Cost-by-cost table -->
                <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-white/10">
                    <div
                        class="hidden grid-cols-[1.4fr_1fr_0.9fr] items-center gap-3 border-b border-slate-100 bg-slate-50 px-3 py-2 text-[11px] font-semibold tracking-wide text-slate-400 uppercase sm:grid dark:border-white/5 dark:bg-white/5"
                    >
                        <span>Cost (ការចំណាយ)</span>
                        <span>Kind (ប្រភេទ)</span>
                        <span>Off (ចំនួនបញ្ចុះ)</span>
                    </div>

                    <div
                        v-for="row in studentDiscountRows"
                        :key="row.key"
                        class="grid grid-cols-1 gap-3 border-b border-slate-100 px-3 py-3 last:border-0 sm:grid-cols-[1.4fr_1fr_0.9fr] sm:items-center sm:py-2.5 dark:border-white/5"
                        :class="row.key === 'all' ? 'bg-sky-50/60 dark:bg-sky-500/5' : ''"
                    >
                        <label class="flex cursor-pointer items-center gap-2.5 select-none">
                            <input
                                type="checkbox"
                                class="h-4 w-4 rounded border-slate-300 text-sky-600 focus:ring-2 focus:ring-sky-500/40"
                                :checked="row.on"
                                @change="tickRule(row, $event.target.checked)"
                            />
                            <span
                                class="text-sm font-medium"
                                :class="row.key === 'all' ? 'text-sky-800 dark:text-sky-200 font-semibold' : 'text-slate-700 dark:text-slate-200'"
                            >
                                {{ row.label }}
                            </span>
                        </label>

                        <select v-model="row.discount_type" class="input py-2 text-xs" :disabled="!row.on">
                            <option v-for="option in DISCOUNT_TYPE_OPTIONS" :key="option.value" :value="option.value">
                                {{ option.label }}
                            </option>
                        </select>

                        <input
                            v-model="row.value"
                            class="input py-2 text-xs tabular-nums"
                            type="number"
                            min="0"
                            step="0.01"
                            placeholder="0"
                            :disabled="!row.on"
                        />
                    </div>
                </div>

                <!-- Note & apply_to_bill -->
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="student-discount-note">Why / Reason (មូលហេតុនៃការបញ្ចុះតម្លៃ - optional)</label>
                        <input
                            id="student-discount-note"
                            v-model="studentDiscountNote"
                            class="input"
                            maxlength="255"
                            placeholder="e.g. Scholarship student, assistance"
                        />
                    </div>

                    <label
                        class="flex items-start gap-2.5 rounded-xl bg-slate-50 p-3 text-xs leading-relaxed text-slate-500 select-none dark:bg-white/5 dark:text-slate-400"
                    >
                        <input
                            v-model="studentApplyToBill"
                            type="checkbox"
                            class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-2 focus:ring-brand-500/40"
                        />
                        <span>
                            Put it on the invoice of this month that already exists as well.
                            <span class="block text-[11px] text-slate-400">
                                Left off, an invoice already written stays exactly as it is - one that has been paid is never reopened.
                            </span>
                        </span>
                    </label>
                </div>
            </div>

            <template #footer>
                <p v-if="studentDiscountError" class="mr-auto text-xs font-medium text-rose-600">
                    {{ studentDiscountError }}
                </p>

                <button
                    v-if="hasActiveStudentDiscount"
                    type="button"
                    class="btn btn-secondary text-rose-600 hover:text-rose-700"
                    :disabled="savingStudentDiscount"
                    @click="removeStudentDiscount"
                >
                    <Trash2 class="h-4 w-4" />
                    Remove discount
                </button>

                <button type="button" class="btn btn-secondary" @click="studentDiscountModalOpen = false">
                    Cancel
                </button>

                <button
                    type="button"
                    class="btn btn-primary"
                    :disabled="savingStudentDiscount"
                    @click="saveStudentDiscount()"
                >
                    <RefreshCw v-if="savingStudentDiscount" class="h-4 w-4 animate-spin" />
                    {{ hasActiveStudentDiscount ? 'Save discount (រក្សាទុក)' : 'Apply discount (បញ្ចុះតម្លៃ)' }}
                </button>
            </template>
        </AppModal>

        <QuickRoleBillingModal
            :open="showQuickRoleModal"
            @close="showQuickRoleModal = false"
            @created="navigateTo('/dashboard/billing')"
        />
    </div>
</template>
<script setup>
definePageMeta({ layout: 'dashboard', middleware: 'auth', title: 'Create invoices' });

import QuickRoleBillingModal from '~/components/QuickRoleBillingModal.vue';

import {
    AlertTriangle,
    ArrowLeft,
    Building2,
    CheckCircle2,
    ChevronDown,
    ChevronRight,
    DoorOpen,
    FileText,
    Info,
    Receipt,
    RefreshCw,
    Sparkles,
    Trash2,
    Zap,
} from '@lucide/vue';
import { MONTHS } from '~/utils/constants';
import {
    DISCOUNT_TYPE_OPTIONS,
    MONTH_ITEMS,
    discountLabel,
    discountStory,
    hasDiscount,
    itemLabel,
    roomItemShares,
    roomShare,
    round2,
    ruleRows,
    ruleRowsError,
    rulesFromRows,
    rulesOf,
    splitAmount,
    tickRule,
} from '~/utils/discount';

/*
| Create invoices: one room, one month, and the students who live in it.
|
| The office bills a room at a time, and the page is built around what the API
| does when it writes an invoice: the rent and the water of the room come from
| the price list (the whole room rate for a private room, the per-bed rate from
| two occupants up), while the electricity, the internet, the cleaning and
| anything else are typed as one figure for the room and divided between its
| occupants, the odd cent landing on the last of them. The three discounts the
| office can give - the room-wide one of one month, a student's individual one
| for it, and their comprehensive one - come off on their own, so they are never
| typed here.
|
| Nothing is written straight from the form. The invoices are shown first, in
| the rows they will carry, and only a confirmation writes them. The figures on
| screen come from utils/discount, which mirrors the API's BillingCalculator to
| the cent, so what the review shows is what the register receives.
*/
const api = useApi();
const auth = useAuthStore();
const toast = useToast();
const { money, number, formatDate, monthLabel, initials } = useFormat();

/** The invoice endpoints belong to the office, so a leader only ever reads. */
const canWrite = computed(() => auth.isAdmin);

const now = new Date();
const currentYear = now.getFullYear();

/** The price list, as a fallback while the first answer is on its way. */
const SAVED_RATES = {
    room_rate_solo: 60,
    room_rate_shared: 10,
    water_rate: 2.5,
    electricity_rate: 0.25,
    internet_fee: 0,
    cleaning_fee: 0,
};

/** The students being invoiced, and the late fee typed on each of their rows. */
const picked = ref([]);
const lateFees = ref({});
const showQuickRoleModal = ref(false);

const form = reactive({
    floor: '',
    room_id: '',
    month: MONTHS[now.getMonth()],
    year: String(currentYear),
    due_date: '',
    units: '',
    room_electricity_total: '',
    internet: '',
    cleaning: '',
    other_charges: '',
});

/* ---------------------------------------------------------------------------
   A half-typed invoice survives a step away from the page

   The room, the month and the extras are remembered in this tab (not on the
   server), so opening a student's record to check something and coming back
   loses nothing. The reading of a room is remembered on its own, because the
   office walks the rooms one at a time and types each meter as it goes.
--------------------------------------------------------------------------- */
const DRAFT_KEY = 'dormpay-billing-create-draft';
const DRAFT_FIELDS = ['floor', 'room_id', 'month', 'year', 'internet', 'cleaning', 'other_charges'];

function readDraft() {
    if (!import.meta.client) return null;
    try {
        return JSON.parse(sessionStorage.getItem(DRAFT_KEY) || 'null');
    } catch (issue) {
        return null;
    }
}

/** The month and the room go back in first: they decide what is asked of the API. */
function seedDraft(draft) {
    if (!draft || !draft.form) return;

    DRAFT_FIELDS.forEach((field) => {
        const value = draft.form[field];
        if (value !== undefined && value !== null) form[field] = value;
    });
}

function rememberDraft() {
    if (!import.meta.client) return;
    try {
        sessionStorage.setItem(DRAFT_KEY, JSON.stringify({ form: { ...form }, pick: picked.value, lateFees: lateFees.value }));
    } catch (issue) {
        /* private mode */
    }
}

function forgetDraft() {
    if (!import.meta.client) return;
    try {
        sessionStorage.removeItem(DRAFT_KEY);
    } catch (issue) {
        /* private mode */
    }
}

const draft = readDraft();
seedDraft(draft);

/** Where the reading of one room, in one month, was left. */
const readingKey = computed(() => `dormpay-billing-reading:${room.value?.room_id || 'none'}:${form.month}:${form.year || ''}`);

function rememberReading() {
    if (!import.meta.client || !room.value) return;
    try {
        sessionStorage.setItem(readingKey.value, String(form.room_electricity_total || ''));
    } catch (issue) {
        /* private mode */
    }
}

function recalledReading() {
    if (!import.meta.client || !room.value) return '';
    try {
        return sessionStorage.getItem(readingKey.value) || '';
    } catch (issue) {
        return '';
    }
}

/* ---------------------------------------------------------------- the sheet */

const { data, loading, error, load } = useResource(
    async () =>
        api.get('/bills/room-summary', {
            query: { month: form.month, year: Number(form.year) || currentYear },
        }),
    { immediate: false, message: 'The billing sheet could not be loaded.' },
);

/** The price list, and every room with somebody living in it. */
const rates = computed(() => ({ ...SAVED_RATES, ...(data.value?.rates || {}) }));
const rooms = computed(() => (Array.isArray(data.value?.rooms) ? data.value.rooms : []));

/* -------------------------------------------------------------- the room */

/** The floors that have somebody living in them, and the rooms on the one picked. */
const floorOptions = computed(() => {
    const names = [...new Set(rooms.value.map((row) => row.floor).filter(Boolean))]
        .sort((a, b) => String(a).localeCompare(String(b), 'en', { numeric: true }));
    const list = names.map((name) => ({ value: name, label: name }));

    // A room whose floor was never written down is still billable.
    if (rooms.value.some((row) => !row.floor)) list.push({ value: '', label: 'No floor set' });

    return list;
});

const roomOptions = computed(() => rooms.value
    .filter((row) => String(row.floor ?? '') === String(form.floor ?? ''))
    .map((row) => ({
        value: String(row.room_id),
        label: `Room ${row.room_number} · ${row.occupants_count} student(s)`,
    })));

const room = computed(() => rooms.value.find((row) => String(row.room_id) === String(form.room_id)) || null);
const occupants = computed(() => (Array.isArray(room.value?.occupants) ? room.value.occupants : []));
const occupantsCount = computed(() => Number(room.value?.occupants_count) || occupants.value.length);

/** A room of one bed is a private room: whoever lives there pays the whole rate. */
const isPrivate = computed(() => Boolean(room.value) && Number(room.value.capacity) <= 1);

/* ---------------------------------------------------------- the price list */

const numeric = (value) => parseFloat(value) || 0;

/** The rent one occupant pays: the whole room rate only for a room of one bed. */
const rentEach = computed(() => ((occupantsCount.value >= 2 || !isPrivate.value)
    ? Number(rates.value.room_rate_shared)
    : Number(rates.value.room_rate_solo)));
const waterEach = computed(() => Number(rates.value.water_rate));
const roomElectricityTotal = computed(() => round2(numeric(form.room_electricity_total)));

/**
 * One occupant's part of a bill of the room.
 *
 * The electricity, the internet, the cleaning and the other charges are the
 * room's own bills: the office types one figure for the room and the API divides
 * it to the cent, the odd cent landing on the last student. This hands out the
 * same shares in the same order, so the row of a student shows what their own
 * invoice will carry.
 */
function sharedShare(amount, position = 0) {
    const shares = splitAmount(numeric(amount), occupantsCount.value || 1);
    if (!shares.length) return 0;

    return shares[Math.min(Math.max(position, 0), shares.length - 1)];
}

const electricityEach = computed(() => sharedShare(form.room_electricity_total));

/** How one bill of the room is shared out, in a sentence. */
function perPersonNote(amount) {
    const shares = splitAmount(numeric(amount), occupantsCount.value || 1);
    if (!shares.length) return '';

    const first = shares[0];
    const last = shares[shares.length - 1];

    if (shares.length === 1) return `${money(first)} - the whole amount, nothing is divided`;
    if (first === last) return `${money(first)} each`;

    return `${money(first)} each, the last of them ${money(last)}`;
}

/** The extras, as the office types them: one figure for the whole room each. */
const extraFields = [
    { key: 'internet', label: 'Internet (USD)', setting: 'internet_fee' },
    { key: 'cleaning', label: 'Cleaning (USD)', setting: 'cleaning_fee' },
    { key: 'other_charges', label: 'Other charges (USD)', setting: '' },
];

const extraTotals = computed(() => ({
    internet: numeric(form.internet),
    cleaning: numeric(form.cleaning),
    other_charges: numeric(form.other_charges),
}));

function extraShare(key, position = 0) {
    return sharedShare(extraTotals.value[key], position);
}

/** What a per-person price from the settings comes to for the whole room. */
function savedRoomTotal(setting) {
    return round2(numeric(rates.value[setting]) * (occupantsCount.value || 1));
}

function useSavedPrice(key, setting) {
    form[key] = savedRoomTotal(setting);
}

function extraHint(key) {
    const total = extraTotals.value[key];

    if (!(total > 0)) {
        return occupantsCount.value > 1
            ? `The room pays this together - divided between its ${number(occupantsCount.value)} occupants`
            : 'The room pays this';
    }

    return occupantsCount.value > 1
        ? `${money(total)} for the room, ${perPersonNote(total)}`
        : `${money(total)} - the whole amount, nothing is divided`;
}

const electricityHint = computed(() => (occupantsCount.value > 1
    ? `From the meter or the EDC receipt - divided between ${number(occupantsCount.value)} occupants`
    : 'The whole bill - nothing is divided'));

/** How the room is charged, in one sentence, under the room pickers. */
const ruleSentence = computed(() => {
    if (occupantsCount.value >= 2) {
        return `Shared room: rent ${money(rates.value.room_rate_shared)} a person, water `
            + `${money(rates.value.water_rate)} a person, and the room's own bills divided between `
            + `${number(occupantsCount.value)} occupants.`;
    }

    if (isPrivate.value) {
        return `Private room (one bed): the whole ${money(rates.value.room_rate_solo)} room rate, water `
            + `${money(rates.value.water_rate)}, the whole electricity bill and any other fees - nothing is divided.`;
    }

    return `One student alone in a shared room: the ${money(rates.value.room_rate_shared)} per-bed rate, water `
        + `${money(rates.value.water_rate)}, and the whole electricity bill - nothing is split.`;
});
/* ------------------------------------------------------- the three discounts */

/** The room-wide discount of the month being billed, as it was saved. */
const roomDiscountRow = computed(() => (room.value
    ? {
        rules: room.value.month_discount_rules,
        discount_type: room.value.month_discount_type,
        discount_value: room.value.month_discount_value,
    }
    : null));
const roomDiscountLabel = computed(() => discountLabel(roomDiscountRow.value));

/** A student's individual discount: their own, for this month alone. */
const monthRow = (occupant) => ({
    rules: occupant.month_discount_rules,
    discount_type: occupant.month_discount_type,
    discount_value: occupant.month_discount_value,
});

/** The late fee typed on one student's own row. */
function lateFeeFor(occupant) {
    return numeric(lateFees.value[occupant.student_id]);
}

/**
 * The month's own lines for one student: what the room rules charge them, with
 * each bill of the room cut down to their own share of it.
 */
function monthAmounts(position = 0) {
    return {
        monthly_rent: rentEach.value,
        water: waterEach.value,
        electricity: sharedShare(form.room_electricity_total, position),
        internet: extraShare('internet', position),
        cleaning_fee: extraShare('cleaning', position),
        other_charges: extraShare('other_charges', position),
    };
}

/**
 * One student's invoice: the month's costs, the three discounts and what they
 * still owe from earlier months.
 *
 * The room-wide discount arrives already handed out: a percentage is theirs to
 * apply to their own share of the month, while a fixed amount is off the room as
 * a whole and divided between its students, so this one is handed their own part
 * of it - exactly the order the API divides it in.
 */
function storyFor(occupant) {
    const position = occupants.value.findIndex((row) => row.student_id === occupant.student_id);

    return discountStory({
        amounts: monthAmounts(position),
        room: roomShare(roomDiscountRow.value, occupantsCount.value, position),
        individual: monthRow(occupant),
        personal: occupant,
        arrears: numeric(occupant.outstanding),
        // A late fee belongs to this student alone: it is never a share.
        lateFees: lateFeeFor(occupant),
    });
}

/** Where each part of one student's discount came from, in a few words. */
function discountParts(story) {
    return [
        story.roomOff > 0 ? `room-wide ${money(story.roomOff)}` : '',
        story.individualOff > 0 ? `this month ${money(story.individualOff)}` : '',
        story.personalOff > 0 ? `comprehensive ${money(story.personalOff)}` : '',
    ].filter(Boolean);
}

/**
 * The room as the page sees it: every student living in it, with the invoice
 * they are about to be given, cost by cost.
 */
const occupantRows = computed(() => occupants.value.map((occupant) => {
    const story = storyFor(occupant);

    return {
        occupant,
        story,
        total: story.total,
        month: discountLabel(monthRow(occupant)),
        personal: discountLabel(occupant),
        lines: story.lines.filter((line) => line.amount > 0 || line.off > 0),
        parts: discountParts(story),
        lateFee: lateFeeFor(occupant),
        arrears: numeric(occupant.outstanding),
    };
}));

/* ---------------------------------------------------------- who is invoiced */

const isPicked = (occupant) => picked.value.includes(occupant.student_id);

function toggle(studentId) {
    picked.value = picked.value.includes(studentId)
        ? picked.value.filter((id) => id !== studentId)
        : [...picked.value, studentId];
}

function toggleAll() {
    picked.value = picked.value.length === occupantsCount.value
        ? []
        : occupants.value.map((occupant) => occupant.student_id);
}

const pickedRows = computed(() => occupantRows.value.filter((row) => isPicked(row.occupant)));

/** The invoices this run will actually write: the ticked students without one. */
const reviewNew = computed(() => pickedRows.value.filter((row) => !row.occupant.existing_bill));

/** The ticked students an invoice already exists for: never overwritten. */
const reviewExisting = computed(() => pickedRows.value.filter((row) => Boolean(row.occupant.existing_bill)));

const pickedLateFees = computed(() => pickedRows.value.reduce((sum, row) => sum + row.lateFee, 0));

const runTotal = computed(() => round2(reviewNew.value.reduce((sum, row) => sum + row.total, 0)));
const runDiscount = computed(() => round2(reviewNew.value.reduce((sum, row) => sum + row.story.discount, 0)));
const runArrears = computed(() => round2(reviewNew.value.reduce((sum, row) => sum + row.arrears, 0)));

/** Nothing is written from the form: a room, a tick and something new to write. */
const canReview = computed(() => Boolean(room.value) && picked.value.length > 0 && reviewNew.value.length > 0);
/* ------------------------------------------------- the room-wide discount */

const showDiscount = ref(false);
const discountRows = ref([]);
const discountNote = ref('');
const applyToBill = ref(false);
const discountError = ref('');
const discountSaved = ref('');
const savingDiscount = ref(false);

const discountTicked = computed(() => discountRows.value.some((row) => row.on));

/** The panel as it stands, in the shape the API saves. */
const typedDiscount = computed(() => rulesFromRows(discountRows.value));

/** A cost the saved discount was given on that the month's list does not hold. */
function extraCostItems(rules) {
    return Object.keys(rules)
        .filter((key) => key !== 'all' && !MONTH_ITEMS.some((item) => item.key === key))
        .map((key) => ({ key, label: itemLabel(key) }));
}

/**
 * The rows of the panel: 'Discount everything' first, then one row per cost of
 * the month, each opened with whatever is saved for it - its own kind and its
 * own figure, under its own tick.
 *
 * 'Discount everything' is one tick and one figure over every cost at once, and
 * it is also the older way of saving a single rule over the whole lot, so a
 * discount saved that way opens on this very row.
 */
function panelRows(source) {
    const items = [...MONTH_ITEMS, ...extraCostItems(rulesOf(source))];
    const rows = ruleRows(source, items);

    // ruleRows() puts a saved 'all' rule first; with none saved the row is
    // opened empty, so the tick is always there to be given.
    const every = rows.find((row) => row.key === 'all') || {
        key: 'all',
        on: false,
        discount_type: 'none',
        value: 0,
        note: '',
    };
    every.label = 'Discount everything (every cost of the month)';

    return [every, ...rows.filter((row) => row.key !== 'all')];
}

/** What is saved for this room and month, ready to be changed. */
function fillDiscount() {
    discountRows.value = panelRows(roomDiscountRow.value);
    discountNote.value = room.value?.month_discount_note || '';
    applyToBill.value = false;
    discountError.value = '';
    discountSaved.value = '';
}

/** What the fixed amounts come to: what the room saves, and what each student does. */
const roomShareNote = computed(() => {
    const shares = roomItemShares(typedDiscount.value, occupantsCount.value);
    if (!shares.length) return '';

    const parts = shares.map((share) => `${share.label.toLowerCase()} ${money(share.room)} off the room (${money(share.each)} each)`);

    return (occupantsCount.value === 1
        ? 'The fixed amount is off the room as a whole, which is the same as off this one student: '
        : `The fixed amounts are off the room as a whole, divided between its ${number(occupantsCount.value)} students: `)
        + parts.join('; ')
        + ". A percentage needs no dividing - it is each student's own share of the month.";
});

/**
 * Save - or take away - the room-wide discount of the month being billed.
 *
 * Nothing ticked while the room already carries a discount means the office is
 * taking it away, so the panel saves an empty set rather than refusing; the
 * Remove button reaches the same end in one press.
 */
async function saveDiscount(clear = false) {
    const current = room.value;
    if (!current) return;

    const unticked = !clear && !discountTicked.value && Boolean(roomDiscountLabel.value);
    const rules = clear || unticked ? {} : typedDiscount.value;

    if (!clear && !unticked) {
        const problem = discountTicked.value
            ? ruleRowsError(discountRows.value)
            : 'Tick the costs this discount comes off and type what comes off each of them.';
        if (problem) {
            discountError.value = problem;
            return;
        }
    }

    savingDiscount.value = true;
    discountError.value = '';
    discountSaved.value = '';

    try {
        const answer = await api.put(`/rooms/${current.room_id}/discount`, {
            rules,
            discount_note: (discountNote.value || '').trim() || null,
            month: form.month,
            year: Number(form.year) || currentYear,
            // Only a deliberately ticked box puts it on invoices that already exist.
            apply_to_bill: !clear && !unticked && applyToBill.value,
        });

        await load();
        fillDiscount();
        toast.success(
            clear || unticked ? 'Room-wide discount removed' : 'Room-wide discount saved',
            answer?.message || '',
        );
        discountSaved.value = clear || unticked
            ? 'Removed - nothing comes off this room any more.'
            : (answer?.per_occupant === null || answer?.per_occupant === undefined
                ? 'Saved - it comes off the invoice of every student in this room.'
                : `Saved - it comes off the room as a whole: ${money(answer.per_occupant)} each.`);
    } catch (issue) {
        discountError.value = apiErrorMessage(issue, 'The discount could not be saved.');
    } finally {
        savingDiscount.value = false;
    }
}

function removeDiscount() {
    discountRows.value.forEach((row) => {
        tickRule(row, false);
        row.discount_type = 'none';
        row.value = 0;
    });

    return saveDiscount(true);
}

/* --------------------------------- the individual student monthly discount */

const showStudentDiscounts = ref(false);
const studentDiscountModalOpen = ref(false);
const activeOccupant = ref(null);
const studentDiscountRows = ref([]);
const studentDiscountNote = ref('');
const studentApplyToBill = ref(false);
const studentDiscountError = ref('');
const savingStudentDiscount = ref(false);

const studentDiscountTicked = computed(() => studentDiscountRows.value.some((row) => row.on));
const typedStudentDiscount = computed(() => rulesFromRows(studentDiscountRows.value));

const discountedOccupantsCount = computed(() =>
    occupantRows.value.filter((row) => Boolean(row.month)).length,
);

const activeStudentIndex = computed(() => {
    if (!activeOccupant.value) return 0;
    return occupants.value.findIndex((occ) => occ.student_id === activeOccupant.value.student_id);
});

const hasActiveStudentDiscount = computed(() => {
    if (!activeOccupant.value) return false;
    const m = monthRow(activeOccupant.value);
    return Boolean(activeOccupant.value.month_discount_label || hasDiscount(m));
});

const activeStudentStory = computed(() => {
    if (!activeOccupant.value) return null;
    const pos = Math.max(0, activeStudentIndex.value);
    const mockStudentMonthRow = {
        rules: rulesFromRows(studentDiscountRows.value),
        discount_type: 'none',
        discount_value: 0,
    };
    return discountStory({
        amounts: monthAmounts(pos),
        room: roomShare(roomDiscountRow.value, occupantsCount.value, pos),
        individual: mockStudentMonthRow,
        personal: activeOccupant.value,
        arrears: numeric(activeOccupant.value.outstanding),
        lateFees: lateFeeFor(activeOccupant.value),
    });
});

function openStudentDiscountModal(occupant) {
    activeOccupant.value = occupant;
    studentDiscountRows.value = panelRows(monthRow(occupant));
    studentDiscountNote.value = occupant.month_discount_note || '';
    studentApplyToBill.value = false;
    studentDiscountError.value = '';
    studentDiscountModalOpen.value = true;
}

function applyPreset(preset) {
    if (!studentDiscountRows.value.length) return;
    if (preset === 'free_rent') {
        studentDiscountRows.value.forEach((row) => {
            if (row.key === 'monthly_rent') {
                row.on = true;
                row.discount_type = 'percent';
                row.value = 100;
            }
        });
    } else if (preset === 'rent_5') {
        studentDiscountRows.value.forEach((row) => {
            if (row.key === 'monthly_rent') {
                row.on = true;
                row.discount_type = 'amount';
                row.value = 5;
            }
        });
    } else if (preset === 'rent_10') {
        studentDiscountRows.value.forEach((row) => {
            if (row.key === 'monthly_rent') {
                row.on = true;
                row.discount_type = 'amount';
                row.value = 10;
            }
        });
    } else if (preset === '10_percent_all') {
        studentDiscountRows.value.forEach((row) => {
            if (row.key === 'all') {
                row.on = true;
                row.discount_type = 'percent';
                row.value = 10;
            } else {
                row.on = false;
            }
        });
    } else if (preset === '20_percent_all') {
        studentDiscountRows.value.forEach((row) => {
            if (row.key === 'all') {
                row.on = true;
                row.discount_type = 'percent';
                row.value = 20;
            } else {
                row.on = false;
            }
        });
    } else if (preset === '50_percent_all') {
        studentDiscountRows.value.forEach((row) => {
            if (row.key === 'all') {
                row.on = true;
                row.discount_type = 'percent';
                row.value = 50;
            } else {
                row.on = false;
            }
        });
    } else if (preset === 'clear') {
        studentDiscountRows.value.forEach((row) => {
            row.on = false;
            row.discount_type = 'none';
            row.value = 0;
        });
    }
}

async function saveStudentDiscount(clear = false) {
    const occupant = activeOccupant.value;
    if (!occupant) return;

    const unticked = !clear && !studentDiscountTicked.value && Boolean(occupant.month_discount_label || occupant.month_discount_value);
    const rules = clear || unticked ? {} : typedStudentDiscount.value;

    if (!clear && !unticked) {
        const problem = studentDiscountTicked.value
            ? ruleRowsError(studentDiscountRows.value)
            : 'Tick the costs this discount comes off and type what comes off each of them.';
        if (problem) {
            studentDiscountError.value = problem;
            return;
        }
    }

    savingStudentDiscount.value = true;
    studentDiscountError.value = '';

    try {
        const answer = await api.put(`/students/${occupant.student_id}/discount`, {
            scope: 'month',
            month: form.month,
            year: Number(form.year) || currentYear,
            rules,
            discount_note: (studentDiscountNote.value || '').trim() || null,
            apply_to_bill: !clear && !unticked && studentApplyToBill.value,
        });

        // Update local occupant object immediately for instant reactivity:
        occupant.month_discount_rules = answer?.discount?.rules || rules;
        occupant.month_discount_type = answer?.discount?.discount_type || (rules.all?.type ?? 'none');
        occupant.month_discount_value = Number(answer?.discount?.discount_value) || (rules.all?.value ?? 0);
        occupant.month_discount_note = (studentDiscountNote.value || '').trim() || null;
        occupant.month_discount_label = answer?.discount?.label || discountLabel(monthRow(occupant));

        toast.success(
            clear || unticked ? 'Student discount removed' : 'Student discount saved',
            answer?.message || `Monthly discount updated for ${occupant.name}.`,
        );

        studentDiscountModalOpen.value = false;
        await load(); // re-sync full sheet with backend
    } catch (issue) {
        studentDiscountError.value = apiErrorMessage(issue, 'The student discount could not be saved.');
    } finally {
        savingStudentDiscount.value = false;
    }
}

function removeStudentDiscount() {
    studentDiscountRows.value.forEach((row) => {
        tickRule(row, false);
        row.discount_type = 'none';
        row.value = 0;
    });

    return saveStudentDiscount(true);
}

/* ------------------------------------------------------ the review and the write */

const reviewOpen = ref(false);
const writing = ref(false);
const writeError = ref('');
const result = ref(null);

const reviewSubtitle = computed(() => `${monthLabel(form.month, form.year)} · Room ${room.value?.room_number || '—'}`
    + (form.due_date ? ` · due ${formatDate(form.due_date)}` : ''));

/** The room's own bill this month: the charge behind every student's invoice. */
const reviewRoomRows = computed(() => {
    const count = occupantsCount.value;
    const perPerson = (amount) => `${number(count)} × ${money(amount)} a person`;

    return [
        { label: 'Rent', amount: rentEach.value * count, note: perPerson(rentEach.value) },
        { label: 'Water', amount: waterEach.value * count, note: perPerson(waterEach.value) },
        {
            label: 'Electricity',
            amount: roomElectricityTotal.value,
            note: count > 1
                ? `the room's bill, ${perPersonNote(roomElectricityTotal.value)}`
                : 'the whole bill, nothing is divided',
        },
        { label: 'Internet', amount: extraTotals.value.internet, note: extraNote('internet') },
        { label: 'Cleaning fee', amount: extraTotals.value.cleaning, note: extraNote('cleaning') },
        { label: 'Other charges', amount: extraTotals.value.other_charges, note: extraNote('other_charges') },
        { label: 'Late fees', amount: pickedLateFees.value, note: 'typed on each student, never divided' },
    ].filter((row) => row.amount > 0);
});

function extraNote(key) {
    const total = extraTotals.value[key];
    if (!(total > 0)) return '';

    return occupantsCount.value > 1
        ? `${money(total)} for the room, ${perPersonNote(total)}`
        : `${money(total)} - the whole amount`;
}

const reviewRoomTotal = computed(() => round2(reviewRoomRows.value.reduce((sum, row) => sum + row.amount, 0)));

/**
 * Why a ticked student is not going to be written, said plainly - one student or
 * all of them. An invoice that already exists is never overwritten.
 */
const reviewExistingNote = computed(() => {
    const existing = reviewExisting.value.length;
    if (!existing) return '';

    const one = existing === 1;
    const all = !one && existing === pickedRows.value.length;

    return (all ? 'All ' : '')
        + `${number(existing)} ticked student${one ? '' : 's'} already ${one ? 'has' : 'have'} an invoice for `
        + `${monthLabel(form.month, form.year)}, and an invoice that exists is never overwritten: `
        + `${one ? 'it is' : 'they are'} left exactly as ${one ? 'it is' : 'they are'}.`;
});

/** The invoices are shown first; nothing is written by opening this. */
function review() {
    if (!canReview.value) return;

    writeError.value = '';
    reviewOpen.value = true;
}
/**
 * Write them.
 *
 * A room billed in full, with no late fee and no arrears anywhere, goes through
 * the room endpoint in one request: it divides the room's own bills to the cent
 * and takes the month's discounts off on its own, so the register receives
 * exactly the figures the review showed. Anything else - a student's own late
 * fee, or arrears to carry - is written one invoice at a time, since the room
 * endpoint carries neither of them the way the review does. Either way the API
 * works the three discounts out itself, and an invoice that already exists is
 * left exactly as it is.
 */
async function writeInvoices() {
    const current = room.value;
    if (!current || !reviewNew.value.length) return;

    writing.value = true;
    writeError.value = '';

    try {
        const month = form.month;
        const year = Number(form.year) || currentYear;
        const rows = reviewNew.value;
        const wholeRoom = rows.length === occupantsCount.value;
        // The room endpoint carries what a student owes from earlier months as
        // the one bill it finds, while an invoice written on its own carries all
        // of it - which is what the review shows. So it is only used when nobody
        // in the run owes anything from before, and it carries no late fee at
        // all, since a late fee belongs to a single student.
        const oneRequest = wholeRoom && pickedLateFees.value <= 0 && runArrears.value <= 0;

        let answer;

        if (oneRequest) {
            answer = await api.post('/bills/generate', {
                month,
                year,
                due_date: form.due_date,
                overwrite: false,
                rooms: [{
                    room_id: current.room_id,
                    units: form.units === '' ? null : form.units,
                    electricity: numeric(form.room_electricity_total),
                    internet: numeric(form.internet),
                    cleaning: numeric(form.cleaning),
                    other: numeric(form.other_charges),
                }],
            });
        } else {
            const written = [];

            for (const row of rows) {
                const bill = await api.post('/bills', {
                    student_id: row.occupant.student_id,
                    month,
                    year,
                    due_date: form.due_date,
                    units: form.units === '' ? null : form.units,
                    room_electricity_total: numeric(form.room_electricity_total),
                    // The API prices the month from the room rules; what is typed
                    // above is the room's own bills, divided on its own side.
                    follow_room_rules: true,
                    internet: numeric(form.internet),
                    cleaning_fee: numeric(form.cleaning),
                    other_charges: numeric(form.other_charges),
                    late_fees: row.lateFee,
                });

                written.push({
                    name: bill?.student?.full_name || row.occupant.name,
                    bill_number: bill?.bill_number || '',
                    total_due: bill?.total_due ?? row.total,
                });
            }

            answer = {
                message: `${written.length} invoice${written.length === 1 ? '' : 's'} created.`,
                created: written,
                updated: [],
                skipped: [],
                total_due: round2(written.reduce((sum, row) => sum + (parseFloat(row.total_due) || 0), 0)),
            };
        }

        const settled = answer || {};
        result.value = {
            message: settled.message || '',
            created: Array.isArray(settled.created) ? settled.created : [],
            updated: Array.isArray(settled.updated) ? settled.updated : [],
            skipped: Array.isArray(settled.skipped) ? settled.skipped : [],
            total_due: settled.total_due || 0,
        };

        toast.success(result.value.message || 'The invoices are written', `${monthLabel(month, year)} · Room ${current.room_number}`);
        reviewOpen.value = false;

        // The run took these figures with it: the tab starts clean for the next room.
        picked.value = [];
        lateFees.value = {};
        forgetDraft();
        await load();
    } catch (issue) {
        writeError.value = apiErrorMessage(issue, 'The invoices could not be written.');
        toast.fromError(issue, 'The invoices could not be written');
    } finally {
        writing.value = false;
    }
}

const resultTitle = computed(() => 'Invoices written');
const resultSubtitle = computed(() => result.value?.message || '');

function closeResult() {
    result.value = null;
}
/* ---------------------------------------------------------------- the view */

/** The number of a step in the flow: filled in once that step is behind us. */
function stepTone(done) {
    return [
        'flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[11px] font-bold',
        done ? 'bg-brand-600 text-white' : 'bg-slate-200 text-slate-500 dark:bg-white/10 dark:text-slate-400',
    ];
}

/* ------------------------------------------------- the reading and the room */

// The meter reading and the amount are two views of one figure: type either and
// the other follows, so the office can work from the meter or from the receipt.
let syncingReading = false;

watch(() => form.units, (units) => {
    if (syncingReading) return;

    syncingReading = true;
    form.room_electricity_total = units === ''
        ? ''
        : String(round2((Number(units) || 0) * Number(rates.value.electricity_rate)));
    syncingReading = false;
    rememberReading();
});

watch(() => form.room_electricity_total, (total) => {
    if (syncingReading) return;

    syncingReading = true;
    form.units = total === ''
        ? ''
        : String(Math.round(((Number(total) || 0) / (Number(rates.value.electricity_rate) || 1)) * 10) / 10);
    syncingReading = false;
    rememberReading();
});

/** Rent falls due on the 5th of the month being invoiced. */
function syncDueDate() {
    const index = MONTHS.indexOf(form.month) + 1;
    form.due_date = `${Number(form.year) || currentYear}-${String(index).padStart(2, '0')}-05`;
}

/** A room has been picked: its own students, its own reading, its own discount. */
function onRoomChanged() {
    picked.value = occupants.value.map((occupant) => occupant.student_id);

    // What this room was left at, this month: a reading is typed once.
    const recalled = recalledReading();
    syncingReading = true;
    form.room_electricity_total = recalled;
    form.units = recalled === ''
        ? ''
        : String(Math.round(((Number(recalled) || 0) / (Number(rates.value.electricity_rate) || 1)) * 10) / 10);
    syncingReading = false;

    fillDiscount();
    // A room that already carries one opens the panel, so it is never a surprise.
    showDiscount.value = Boolean(roomDiscountLabel.value);
}

/** The first room of the floor picked, when the one on screen is not there any more. */
function selectFirstRoom() {
    const list = roomOptions.value;
    if (!list.some((option) => String(option.value) === String(form.room_id))) {
        form.room_id = list.length ? list[0].value : '';
    }

    onRoomChanged();
}

function settleFloorAndRoom() {
    if (!floorOptions.value.some((option) => option.value === form.floor)) {
        form.floor = floorOptions.value.length ? floorOptions.value[0].value : '';
    }

    selectFirstRoom();
}

/**
 * Read the sheet again - the price list, the rooms, and what every student is
 * already invoiced for - while keeping what the office has typed. Only a room
 * that is no longer on the sheet is given up, and the first of its floor is
 * picked in its place.
 */
async function reload() {
    await load();

    if (!rooms.value.some((row) => String(row.room_id) === String(form.room_id))) {
        settleFloorAndRoom();
        return;
    }

    // The month's own discount may have moved on, and a student may have left.
    fillDiscount();
    picked.value = picked.value.filter((id) => occupants.value.some((occupant) => occupant.student_id === id));
}

/* --------------------------------------------------------------- the wiring */

let stopDraftWatch = null;
let left = false;

onMounted(async () => {
    if (!canWrite.value) return;

    if (!form.due_date) syncDueDate();
    await reload();
    // Leaving while the sheet is still on its way must not leave a watcher behind.
    if (left) return;

    // The sheet settles on its own room, its own reading and every occupant
    // ticked. The draft then wins, because that is what the office was typing.
    if (draft?.form?.room_electricity_total !== undefined) form.room_electricity_total = draft.form.room_electricity_total;
    if (Array.isArray(draft?.pick)) {
        picked.value = draft.pick.filter((id) => occupants.value.some((occupant) => occupant.student_id === id));
    }
    if (draft?.lateFees && typeof draft.lateFees === 'object') lateFees.value = draft.lateFees;

    stopDraftWatch = watch(() => ({ ...form, pick: picked.value, lateFees: lateFees.value }), rememberDraft, { deep: true });
});

onBeforeUnmount(() => {
    left = true;
    if (stopDraftWatch) stopDraftWatch();
});

watch(() => form.room_id, onRoomChanged);
watch(() => form.floor, selectFirstRoom);
watch([() => form.month, () => form.year], async () => {
    syncDueDate();
    await reload();
});
</script>

