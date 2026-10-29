<template>
    <div>
        <!-- ------------------------------------------------------------------
             One page, three audiences: the office sees the whole dorm, a floor
             leader sees their own floors, a student sees their room and their
             invoice. The heading is the only part that is written once.
        ------------------------------------------------------------------- -->
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-700 dark:bg-brand-950/60 dark:text-brand-300">
                        <span class="h-1.5 w-1.5 rounded-full bg-brand-500"></span>
                        {{ eyebrow }}
                    </span>
                    <span v-if="student?.student_id" class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-mono font-medium text-slate-600 dark:bg-white/10 dark:text-slate-300">
                        ID: {{ student.student_id }}
                    </span>
                </div>
                <h1 class="mt-1.5 truncate text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white sm:text-3xl">
                    <template v-if="!isAdmin && !isLeader">
                        {{ greeting() }}, {{ studentName(student) }} 👋
                    </template>
                    <template v-else>
                        {{ heading }}
                    </template>
                </h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    <template v-if="!isAdmin && !isLeader">
                        <span class="inline-flex items-center gap-1.5 font-medium text-slate-700 dark:text-slate-200">
                            <DoorOpen class="h-4 w-4 text-brand-500" />
                            {{ roomLabel }}
                        </span>
                    </template>
                    <template v-else>
                        {{ subheading }}
                    </template>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <AppCurrencyToggle />
                <button type="button" class="btn btn-secondary btn-sm" :disabled="loading" @click="load">
                    <RefreshCw class="h-4 w-4" :class="{ 'animate-spin': loading }" />
                    <span class="hidden sm:inline">{{ tc('Refresh') }}</span>
                </button>
                <NuxtLink
                    v-if="!isAdmin && !isLeader && balance > 0"
                    :to="payTo"
                    class="btn btn-primary btn-sm shadow-sm"
                >
                    <CreditCard class="h-4 w-4" />
                    <span>Pay {{ money(balance) }}</span>
                </NuxtLink>
            </div>
        </div>

        <!-- Developer Super Admin Master Controller Banner -->
        <div
            v-if="auth.isSuperAdmin"
            class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-rose-500/20 bg-gradient-to-r from-rose-500/10 via-brand-500/10 to-amber-500/10 p-4 backdrop-blur-sm dark:border-rose-500/30 dark:from-rose-950/40 dark:via-brand-950/30 dark:to-amber-950/20"
        >
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-tr from-rose-600 to-amber-500 text-white shadow-md shadow-rose-500/20">
                    <ShieldAlert class="h-6 w-6" />
                </span>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-bold text-slate-900 dark:text-white">{{ tc('Developer Super Admin Console') }}</span>
                        <span class="badge badge-rose text-[10px] font-extrabold tracking-wider uppercase">{{ tc('Master Controller') }}</span>
                    </div>
                    <p class="text-xs text-slate-600 dark:text-slate-300">
                        You have master-level control over all estate entities, user accounts, roles, system diagnostics, and cache management.
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <NuxtLink to="/dashboard/system" class="btn btn-primary btn-sm bg-gradient-to-r from-rose-600 to-brand-600 hover:from-rose-500 hover:to-brand-500 border-none text-white shadow-md">
                    <Terminal class="h-4 w-4" />
                    {{ tc('Manage System & Roles') }}
                </NuxtLink>
            </div>
        </div>

        <!-- The API refused or the network failed: one panel, one way out. -->
        <div v-if="error" class="card card-body flex flex-wrap items-center justify-between gap-4">
            <div class="flex min-w-0 items-start gap-3">
                <span class="icon-chip bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
                    <AlertTriangle class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ tc('This page could not be loaded') }}</p>
                    <p class="mt-0.5 text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ error }}</p>
                </div>
            </div>

            <button type="button" class="btn btn-primary btn-sm" @click="load">{{ tc('Try again') }}</button>
        </div>

        <!-- The first answer, on its way. -->
        <div v-else-if="loading" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div v-for="tile in 4" :key="tile" class="card p-5">
                <span class="skeleton block h-3 w-24" />
                <span class="skeleton mt-3 block h-7 w-20" />
                <span class="skeleton mt-3 block h-3 w-32" />
            </div>

            <!-- The shape of a chart, so the page does not jump when it lands. -->
            <div class="card p-5 sm:col-span-2 xl:col-span-4">
                <span class="skeleton block h-3 w-44" />
                <div class="mt-5 flex h-40 items-end gap-3">
                    <span
                        v-for="bar in 6"
                        :key="bar"
                        class="skeleton flex-1"
                        :style="{ height: `${25 + (bar % 3) * 25}%` }"
                    />
                </div>
            </div>
        </div>

        <!-- ============================== The office ========================= -->
        <template v-else-if="isAdmin">
            <!--
                Four numbers, and not one more. What the office used to read off
                a wall of tiles - beds taken, beds free, dormitories, reports -
                is drawn below as a shape instead, which takes less room and
                says more.
            -->
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <AppStat
                    class="animate-rise"
                    :style="stagger(0)"
                    label="Students"
                    :value="number(stats.total_students || 0)"
                    hint="Enrolled in the dorm"
                    :icon="GraduationCap"
                    tone="bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-300"
                />
                <AppStat
                    class="animate-rise"
                    :style="stagger(1)"
                    label="Occupancy"
                    :value="percent(occupancyRate)"
                    :hint="`${number(bedSplit.occupied)} of ${number(bedTotal)} beds in use`"
                    :icon="BedDouble"
                    tone="bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-300"
                />
                <AppStat
                    class="animate-rise"
                    :style="stagger(2)"
                    label="Collected this month"
                    :value="money(stats.monthly_revenue || 0)"
                    hint="Completed payments"
                    :icon="Banknote"
                    tone="bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300"
                />
                <AppStat
                    class="animate-rise"
                    :style="stagger(3)"
                    label="Still owed"
                    :value="money(stats.outstanding_amount || 0)"
                    :hint="`${number(stats.unpaid_bills || 0)} invoices still open`"
                    :icon="AlertTriangle"
                    tone="bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300"
                />
            </div>

            <div class="mt-5 grid gap-5 xl:grid-cols-3">
                <!--
                    What was billed, against what actually came in, month by
                    month - the one graph on the page, and the widest thing on it:
                    the office reads the trend, not ten individual receipts.
                -->
                <section class="card animate-rise xl:col-span-2" :style="stagger(4)">
                    <div class="card-header">
                        <div class="min-w-0">
                            <p class="card-title">{{ tc('Billed and collected') }}</p>
                            <p class="card-subtitle">{{ tc('The last six months, month by month') }}</p>
                        </div>

                        <AppBadge tone="emerald" :label="`${money(collectedSixMonths)} in`" />
                    </div>

                    <div class="card-body">
                        <AppBarChart
                            :labels="revenueLabels"
                            :series="revenueSeries"
                            :format="money"
                            :axis-format="axisMoney"
                            :height="216"
                        />
                    </div>
                </section>

                <!-- How full the dorm is: a ring, not a row of counts -->
                <section class="card animate-rise" :style="stagger(5)">
                    <div class="card-header">
                        <div class="min-w-0">
                            <p class="card-title">{{ tc('Beds') }}</p>
                            <p class="card-subtitle">
                                {{ number(bedTotal) }} beds in {{ number(dorms.length) }}
                                {{ dorms.length === 1 ? 'dormitory' : 'dormitories' }}
                            </p>
                        </div>
                    </div>

                    <div class="card-body">
                        <AppDonut :segments="bedSegments" :center-value="percent(occupancyRate)" center-label="In use" />
                    </div>
                </section>

                <!-- Where every invoice stands, without listing a single one -->
                <section class="card animate-rise" :style="stagger(6)">
                    <div class="card-header">
                        <div class="min-w-0">
                            <p class="card-title">{{ tc('Invoices') }}</p>
                            <p class="card-subtitle">{{ tc('Every invoice on file, by status') }}</p>
                        </div>
                    </div>

                    <div class="card-body">
                        <AppDonut
                            :segments="invoiceSegments"
                            :center-value="number(stats.unpaid_bills || 0)"
                            center-label="Open"
                        />
                    </div>
                </section>

                <!-- What has been reported, and where it stands -->
                <section class="card animate-rise" :style="stagger(7)">
                    <div class="card-header">
                        <div class="min-w-0">
                            <p class="card-title">{{ tc('Maintenance') }}</p>
                            <p class="card-subtitle">{{ tc('Repairs reported by students') }}</p>
                        </div>

                        <NuxtLink to="/dashboard/maintenance" class="btn btn-ghost btn-sm">
                            {{ tc('All') }}
                            <ArrowRight class="h-4 w-4" />
                        </NuxtLink>
                    </div>

                    <div class="card-body">
                        <AppDonut
                            :segments="maintenanceSegments"
                            :center-value="number(stats.pending_maintenance || 0)"
                            center-label="Waiting"
                        />
                    </div>
                </section>

                <!-- How the money actually arrived -->
                <section class="card animate-rise" :style="stagger(8)">
                    <div class="card-header">
                        <div class="min-w-0">
                            <p class="card-title">{{ tc('How they paid') }}</p>
                            <p class="card-subtitle">{{ tc('Every completed payment, by method') }}</p>
                        </div>

                        <NuxtLink to="/dashboard/payments" class="btn btn-ghost btn-sm">
                            {{ tc('All') }}
                            <ArrowRight class="h-4 w-4" />
                        </NuxtLink>
                    </div>

                    <div class="card-body">
                        <AppDonut
                            :segments="methodSegments"
                            :format="money"
                            :center-value="money(stats.total_revenue || 0)"
                            center-label="All time"
                        />
                    </div>
                </section>
            </div>

            <!--
                The roster is the one list the overview keeps. It has a search
                box and it pages, so it never sprawls; the ten latest payments
                and the ten latest repair reports have gone to their own pages,
                where they can be read carefully instead of glanced at.
            -->
            <div class="mt-5 animate-rise" :style="stagger(9)">
                <AppTable
                    :columns="officeColumns"
                    :table="adminTable"
                    title="Students"
                    singular="student"
                    plural="students"
                    search-:placeholder="tc('Search a name, a student number or a room…')"
                    empty-title="No students yet"
                    empty-message="Students appear here once the office registers them."
                    :empty-icon="Users"
                    :loading="loading"
                >
                    <template #cell-full_name="{ row }">
                        <div class="flex items-center gap-3">
                            <AppAvatar :name="studentName(row)" size="sm" />

                            <div class="min-w-0">
                                <p class="truncate font-medium text-slate-700 dark:text-slate-200">
                                    {{ studentName(row) }}
                                </p>
                                <p class="truncate text-xs text-slate-400">
                                    {{ row.student_id || 'No student number' }}
                                </p>
                            </div>
                        </div>
                    </template>

                    <template #cell-unpaid_bills_count="{ value }">
                        <AppBadge v-if="value > 0" :tone="value > 2 ? 'rose' : 'amber'" :label="`${number(value)} unpaid`" />
                        <AppBadge v-else tone="emerald" label="All paid" />
                    </template>
                </AppTable>
            </div>
        </template>

        <!-- ============================== A floor leader ===================== -->
        <template v-else-if="isLeader">
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <AppStat
                    class="animate-rise"
                    :style="stagger(0)"
                    label="Students"
                    :value="number(leaderStats.total_students || 0)"
                    hint="Living on your floors"
                    :icon="GraduationCap"
                    tone="bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-300"
                />
                <AppStat
                    class="animate-rise"
                    :style="stagger(1)"
                    label="Invoices paid"
                    :value="number(leaderStats.paid_count || 0)"
                    hint="Settled in full"
                    :icon="CircleCheck"
                    tone="bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300"
                />
                <AppStat
                    class="animate-rise"
                    :style="stagger(2)"
                    label="Still owing"
                    :value="number(leaderStats.unpaid_count || 0)"
                    hint="Unpaid, part-paid or overdue"
                    :icon="AlertTriangle"
                    tone="bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300"
                />
                <AppStat
                    class="animate-rise"
                    :style="stagger(3)"
                    label="Collected"
                    :value="money(leaderStats.total_collected || 0)"
                    hint="Completed payments"
                    :icon="Banknote"
                    tone="bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-300"
                />
            </div>

            <div class="mt-5 grid gap-5 lg:grid-cols-3">
                <!-- The floors this leader is responsible for -->
                <section class="card animate-rise lg:col-span-2" :style="stagger(4)">
                    <div class="card-header">
                        <div class="min-w-0">
                            <p class="card-title">{{ tc('My floors') }}</p>
                            <p class="card-subtitle">
                                {{ number(floors.length) }} {{ floors.length === 1 ? 'floor' : 'floors' }} in your care
                            </p>
                        </div>

                        <NuxtLink to="/dashboard/rooms" class="btn btn-ghost btn-sm">
                            {{ tc('Occupancy') }}
                            <ArrowRight class="h-4 w-4" />
                        </NuxtLink>
                    </div>

                    <div class="card-body space-y-4">
                        <div v-for="floor in floors" :key="floor.id">
                            <div class="flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-slate-700 dark:text-slate-200">
                                        {{ floor.name }}
                                    </p>
                                    <p class="truncate text-xs text-slate-400">
                                        {{ floor.building ? floor.building.name : 'No building' }} ·
                                        {{ number(floorBeds(floor).rooms) }} rooms ·
                                        {{ number(floorBeds(floor).occupied) }} of
                                        {{ number(floorBeds(floor).total) }} beds taken
                                    </p>
                                </div>

                                <AppBadge
                                    :tone="floor.gender === 'female' ? 'violet' : 'sky'"
                                    :label="floor.gender ? humanise(floor.gender) : 'Mixed'"
                                />
                            </div>

                            <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-white/5">
                                <div
                                    class="h-full animate-grow-x origin-left rounded-full bg-gradient-to-r from-brand-500 to-violet-500"
                                    :style="{ width: `${floorBeds(floor).rate}%` }"
                                />
                            </div>
                        </div>

                        <AppEmpty
                            v-if="!floors.length"
                            title="No floors assigned"
                            message="The office has not put you in charge of a floor yet."
                            :icon="Building2"
                        />
                    </div>
                </section>

                <!-- What has been reported and not settled yet -->
                <section class="card animate-rise" :style="stagger(5)">
                    <div class="card-header">
                        <div class="min-w-0">
                            <p class="card-title">{{ tc('Pending maintenance') }}</p>
                            <p class="card-subtitle">{{ number(pendingMaintenance.length) }} still to be fixed</p>
                        </div>

                        <NuxtLink to="/dashboard/maintenance" class="btn btn-ghost btn-sm">
                            {{ tc('All') }}
                            <ArrowRight class="h-4 w-4" />
                        </NuxtLink>
                    </div>

                    <div class="divide-y divide-slate-100 dark:divide-white/5">
                        <div v-for="request in pendingMaintenance" :key="request.id" class="px-5 py-3">
                            <div class="flex items-start justify-between gap-3">
                                <p class="min-w-0 truncate text-sm font-medium text-slate-700 dark:text-slate-200">
                                    {{ request.title }}
                                </p>
                                <AppBadge :status="request.status" />
                            </div>

                            <p class="mt-0.5 truncate text-xs text-slate-400">
                                {{ studentName(request.student) }} ·
                                {{ request.room ? `Room ${request.room.room_number}` : 'No room' }} ·
                                {{ humanise(request.priority) }}
                            </p>
                        </div>

                        <AppEmpty
                            v-if="!pendingMaintenance.length"
                            title="Nothing pending"
                            message="Every report from your floors has been dealt with."
                            :icon="CircleCheck"
                        />
                    </div>
                </section>
            </div>

            <div class="mt-5 animate-rise" :style="stagger(6)">
                <AppTable
                    :columns="officeColumns"
                    :table="leaderTable"
                    title="Students on my floors"
                    singular="student"
                    plural="students"
                    search-:placeholder="tc('Search a name, a student number or a room…')"
                    empty-title="No students on your floors yet"
                    :empty-icon="Users"
                    :loading="loading"
                >
                    <template #cell-full_name="{ row }">
                        <div class="flex items-center gap-3">
                            <AppAvatar :name="studentName(row)" size="sm" />

                            <div class="min-w-0">
                                <p class="truncate font-medium text-slate-700 dark:text-slate-200">
                                    {{ studentName(row) }}
                                </p>
                                <p class="truncate text-xs text-slate-400">
                                    {{ row.student_id || 'No student number' }}
                                </p>
                            </div>
                        </div>
                    </template>

                    <template #cell-unpaid_bills_count="{ value }">
                        <AppBadge v-if="value > 0" :tone="value > 2 ? 'rose' : 'amber'" :label="`${number(value)} unpaid`" />
                        <AppBadge v-else tone="emerald" label="All paid" />
                    </template>
                </AppTable>
            </div>
        </template>

        <!-- ============================== A student ========================== -->
        <template v-else>
            <!--
                Registration asks for the whole record, but a student may leave
                the studies, the workplace and the emergency contact blank. This
                keeps asking until the API's own checklist is complete.
            -->
            <div
                v-if="completion && !completion.complete"
                class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50/70 px-4 py-3.5 dark:border-amber-500/30 dark:bg-amber-500/10"
            >
                <div class="flex min-w-0 items-center gap-3">
                    <span class="icon-chip icon-chip-sm bg-amber-100 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300">
                        <ClipboardList class="h-4 w-4" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-amber-900 dark:text-amber-200">
                            Finish your profile - {{ completion.percent }}% done
                        </p>
                        <p class="mt-0.5 text-xs leading-relaxed text-amber-800/80 dark:text-amber-200/80">
                            The office is still missing: {{ missingLabels }}.
                        </p>
                    </div>
                </div>

                <NuxtLink to="/dashboard/profile" class="btn btn-secondary btn-sm shrink-0">
                    {{ tc('Complete it') }}
                    <ArrowRight class="h-3.5 w-3.5" />
                </NuxtLink>
            </div>

            <!-- 4 Modern Overview KPI Stats -->
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <AppStat
                    class="animate-rise"
                    :style="stagger(0)"
                    label="My Room & Bed"
                    :value="student?.bed?.room?.room_number ? `Room ${student.bed.room.room_number}` : 'Room Pending'"
                    :hint="student?.bed?.bed_number ? `Bed ${student.bed.bed_number} · ${student.bed.room?.floor?.name || 'Assigned'}` : 'Awaiting bed allocation'"
                    :icon="DoorOpen"
                    tone="bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-300"
                />

                <AppStat
                    class="animate-rise"
                    :style="stagger(1)"
                    label="Total Balance Due"
                    :value="money(balance)"
                    :hint="balance > 0 ? moneyBoth(balance) : 'Account fully settled'"
                    :icon="Wallet"
                    :tone="balance > 0 ? 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400' : 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400'"
                />

                <AppStat
                    class="animate-rise"
                    :style="stagger(2)"
                    label="Current Statement"
                    :value="currentBill ? money(currentBill.total_due) : 'None Due'"
                    :hint="currentBill ? (currentBill.status === 'paid' ? 'Paid on time' : `Due ${formatDate(currentBill.due_date)}`) : 'No pending charges'"
                    :icon="Receipt"
                    tone="bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-400"
                />

                <AppStat
                    class="animate-rise"
                    :style="stagger(3)"
                    label="Roommates"
                    :value="number(roommates.length)"
                    :hint="roommates.length ? `${number(roommates.length)} ${roommates.length === 1 ? 'roommate sharing room' : 'roommates sharing room'}` : 'Single occupancy room'"
                    :icon="Users"
                    tone="bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-400"
                />
            </div>

            <!-- Middle Section: Billing Statement & Quick Resident Services -->
            <div class="mt-5 grid gap-5 lg:grid-cols-3">
                <!-- Left 2 Cols: Current Billing & Payment Statement -->
                <section
                    class="card card-sheen animate-rise lg:col-span-2 transition-all duration-300 hover:shadow-card-hover dark:hover:shadow-card-hover-dark"
                    :style="stagger(4)"
                >
                    <div class="card-header border-b border-slate-100 dark:border-white/5 pb-3">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-400 shadow-xs">
                                <ReceiptText class="h-4.5 w-4.5" />
                            </span>
                            <div class="min-w-0">
                                <p class="card-title text-sm font-bold text-slate-800 dark:text-slate-100">
                                    {{ currentBill ? `${monthLabel(currentBill.month, currentBill.year)} Billing Statement` : 'Invoices & Billing Statement' }}
                                </p>
                                <p class="card-subtitle text-[11px] font-mono text-slate-400">
                                    {{ currentBill?.bill_number ? `Invoice #${currentBill.bill_number}` : 'Latest payment cycle overview' }}
                                </p>
                            </div>
                        </div>

                        <AppBadge v-if="currentBill" :status="currentBill.status" />
                        <span v-else class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                            <CheckCircle2 class="h-3.5 w-3.5" />
                            {{ tc('Good Standing') }}
                        </span>
                    </div>

                    <div class="card-body">
                        <template v-if="currentBill">
                            <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3.5 dark:border-white/5 dark:bg-white/5">
                                    <dt class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">
                                        {{ tc('Total Billed') }}
                                    </dt>
                                    <dd class="mt-1 text-lg font-extrabold text-slate-900 dark:text-white">
                                        {{ money(currentBill.total_due) }}
                                    </dd>
                                </div>
                                <div class="rounded-xl border border-emerald-100 bg-emerald-50/40 p-3.5 dark:border-emerald-500/10 dark:bg-emerald-500/5">
                                    <dt class="text-[10px] font-bold tracking-wider text-emerald-600 dark:text-emerald-400 uppercase">
                                        {{ tc('Amount Paid') }}
                                    </dt>
                                    <dd class="mt-1 text-lg font-extrabold text-emerald-600 dark:text-emerald-400">
                                        {{ money(currentBill.amount_paid) }}
                                    </dd>
                                </div>
                                <div class="rounded-xl border border-amber-100 bg-amber-50/40 p-3.5 dark:border-amber-500/10 dark:bg-amber-500/5">
                                    <dt class="text-[10px] font-bold tracking-wider text-amber-600 dark:text-amber-400 uppercase">
                                        {{ tc('Remaining') }}
                                    </dt>
                                    <dd class="mt-1 text-lg font-extrabold text-slate-900 dark:text-white">
                                        {{ money(currentBill.remaining_balance) }}
                                    </dd>
                                </div>
                                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3.5 dark:border-white/5 dark:bg-white/5">
                                    <dt class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">
                                        {{ tc('Due Date') }}
                                    </dt>
                                    <dd class="mt-1 text-sm font-semibold text-slate-800 dark:text-slate-200">
                                        {{ formatDate(currentBill.due_date) }}
                                    </dd>
                                </div>
                            </dl>

                            <!-- Progress Indicator -->
                            <div class="mt-4 rounded-xl border border-slate-100 bg-slate-50/50 p-3 dark:border-white/5 dark:bg-white/5">
                                <div class="flex items-center justify-between text-xs text-slate-500 mb-1.5">
                                    <span class="font-medium text-slate-700 dark:text-slate-300">{{ tc('Payment Fulfillment') }}</span>
                                    <span class="font-bold text-slate-900 dark:text-white">{{ percent(paidShare(currentBill)) }} Complete</span>
                                </div>
                                <div class="h-2 w-full overflow-hidden rounded-full bg-slate-200/80 dark:bg-white/10">
                                    <div
                                        class="h-full animate-grow-x origin-left rounded-full bg-gradient-to-r from-brand-500 to-emerald-500 transition-all duration-500"
                                        :style="{ width: `${paidShare(currentBill)}%` }"
                                    />
                                </div>
                            </div>

                            <div class="mt-5 flex flex-wrap items-center gap-2.5">
                                <NuxtLink
                                    v-if="currentBill.remaining_balance > 0"
                                    :to="payTo"
                                    class="btn btn-primary btn-sm shadow-sm"
                                >
                                    <CreditCard class="h-4 w-4" />
                                    <span>Pay with KHQR (${{ currentBill.remaining_balance }})</span>
                                </NuxtLink>

                                <NuxtLink :to="`/dashboard/billing/${currentBill.id}`" class="btn btn-secondary btn-sm">
                                    <ReceiptText class="h-4 w-4" />
                                    <span>{{ tc('View Detailed Invoice') }}</span>
                                </NuxtLink>

                                <NuxtLink to="/dashboard/payments" class="btn btn-ghost btn-sm text-slate-600 dark:text-slate-300">
                                    <Wallet class="h-4 w-4" />
                                    <span>{{ tc('Payment Receipts') }}</span>
                                </NuxtLink>
                            </div>
                        </template>

                        <!-- Rewarding Clean Zero Balance State -->
                        <div v-else class="py-6 text-center sm:py-8">
                            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 shadow-sm dark:bg-emerald-500/10 dark:text-emerald-400">
                                <CheckCircle2 class="h-7 w-7" />
                            </div>
                            <h3 class="mt-3.5 text-base font-bold text-slate-900 dark:text-white">
                                {{ tc('All Caught Up! No Bills Pending') }}
                            </h3>
                            <p class="mx-auto mt-1 max-w-md text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                                You have zero outstanding invoices. When the dorm office generates your upcoming monthly utilities or room statement, it will appear right here.
                            </p>
                            <div class="mt-5 flex items-center justify-center gap-2">
                                <NuxtLink to="/dashboard/billing" class="btn btn-secondary btn-sm">
                                    <Receipt class="h-4 w-4" />
                                    <span>{{ tc('Billing History') }}</span>
                                </NuxtLink>
                                <NuxtLink to="/dashboard/payments" class="btn btn-ghost btn-sm">
                                    <Wallet class="h-4 w-4" />
                                    <span>{{ tc('Payment Receipts') }}</span>
                                </NuxtLink>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Right 1 Col: Quick Resident Actions & Services -->
                <section
                    class="card card-sheen animate-rise transition-all duration-300 hover:shadow-card-hover dark:hover:shadow-card-hover-dark"
                    :style="stagger(5)"
                >
                    <div class="card-header border-b border-slate-100 dark:border-white/5 pb-3">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400 shadow-xs">
                                <Sparkles class="h-4.5 w-4.5" />
                            </span>
                            <div>
                                <p class="card-title text-sm font-bold text-slate-800 dark:text-slate-100">{{ tc('Resident Services') }}</p>
                                <p class="card-subtitle text-[11px] text-slate-400">{{ tc('Helpful dorm tools & shortcuts') }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="card-body p-3 space-y-2">
                        <NuxtLink
                            to="/dashboard/meetings"
                            class="group flex items-center gap-3 rounded-xl border border-slate-100/80 p-3 transition-all duration-200 hover:border-emerald-500/30 hover:bg-emerald-50/30 dark:border-white/5 dark:hover:bg-white/5"
                        >
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 transition-transform group-hover:scale-105 dark:bg-emerald-500/10 dark:text-emerald-400">
                                <QrCode class="h-4.5 w-4.5" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-xs font-bold text-slate-800 group-hover:text-emerald-600 dark:text-slate-100 dark:group-hover:text-emerald-400">
                                    {{ tc('Meeting Check-in QR') }}
                                </p>
                                <p class="truncate text-[11px] text-slate-400">{{ tc('Scan QR codes for dorm attendance') }}</p>
                            </div>
                            <ArrowRight class="h-4 w-4 text-slate-300 transition-transform group-hover:translate-x-0.5 group-hover:text-emerald-500 dark:text-slate-600" />
                        </NuxtLink>

                        <NuxtLink
                            to="/dashboard/maintenance"
                            class="group flex items-center gap-3 rounded-xl border border-slate-100/80 p-3 transition-all duration-200 hover:border-rose-500/30 hover:bg-rose-50/30 dark:border-white/5 dark:hover:bg-white/5"
                        >
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-rose-50 text-rose-600 transition-transform group-hover:scale-105 dark:bg-rose-500/10 dark:text-rose-400">
                                <Wrench class="h-4.5 w-4.5" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-xs font-bold text-slate-800 group-hover:text-rose-600 dark:text-slate-100 dark:group-hover:text-rose-400">
                                    {{ tc('Report Maintenance') }}
                                </p>
                                <p class="truncate text-[11px] text-slate-400">{{ tc('Fix taps, lights, AC, or door locks') }}</p>
                            </div>
                            <ArrowRight class="h-4 w-4 text-slate-300 transition-transform group-hover:translate-x-0.5 group-hover:text-rose-500 dark:text-slate-600" />
                        </NuxtLink>

                        <NuxtLink
                            to="/dashboard/rooms"
                            class="group flex items-center gap-3 rounded-xl border border-slate-100/80 p-3 transition-all duration-200 hover:border-brand-500/30 hover:bg-brand-50/30 dark:border-white/5 dark:hover:bg-white/5"
                        >
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600 transition-transform group-hover:scale-105 dark:bg-brand-500/10 dark:text-brand-400">
                                <DoorOpen class="h-4.5 w-4.5" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-xs font-bold text-slate-800 group-hover:text-brand-600 dark:text-slate-100 dark:group-hover:text-brand-400">
                                    {{ tc('Room & Facilities') }}
                                </p>
                                <p class="truncate text-[11px] text-slate-400">{{ tc('View room specs, beds & amenities') }}</p>
                            </div>
                            <ArrowRight class="h-4 w-4 text-slate-300 transition-transform group-hover:translate-x-0.5 group-hover:text-brand-500 dark:text-slate-600" />
                        </NuxtLink>

                        <NuxtLink
                            to="/dashboard/documents"
                            class="group flex items-center gap-3 rounded-xl border border-slate-100/80 p-3 transition-all duration-200 hover:border-violet-500/30 hover:bg-violet-50/30 dark:border-white/5 dark:hover:bg-white/5"
                        >
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-violet-50 text-violet-600 transition-transform group-hover:scale-105 dark:bg-violet-500/10 dark:text-violet-400">
                                <FileText class="h-4.5 w-4.5" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-xs font-bold text-slate-800 group-hover:text-violet-600 dark:text-slate-100 dark:group-hover:text-violet-400">
                                    {{ tc('Dorm Rules & Guides') }}
                                </p>
                                <p class="truncate text-[11px] text-slate-400">{{ tc('Community rules & agreements') }}</p>
                            </div>
                            <ArrowRight class="h-4 w-4 text-slate-300 transition-transform group-hover:translate-x-0.5 group-hover:text-violet-500 dark:text-slate-600" />
                        </NuxtLink>
                    </div>
                </section>
            </div>

            <!-- Third Row: Roommates & Noticeboard -->
            <div class="mt-5 grid gap-5 lg:grid-cols-3">
                <!-- My Room & Roommates -->
                <section
                    class="card card-sheen animate-rise flex flex-col transition-all duration-300 hover:shadow-card-hover dark:hover:shadow-card-hover-dark"
                    :style="stagger(6)"
                >
                    <div class="card-header border-b border-slate-100 dark:border-white/5 pb-3">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-400 shadow-xs">
                                <Users class="h-4.5 w-4.5" />
                            </span>
                            <div>
                                <p class="card-title text-sm font-bold text-slate-800 dark:text-slate-100">{{ tc('Roommates') }}</p>
                                <p class="card-subtitle text-[11px] text-slate-400">
                                    {{ number(roommates.length) }} {{ roommates.length === 1 ? 'roommate' : 'roommates' }} sharing your room
                                </p>
                            </div>
                        </div>

                        <NuxtLink to="/dashboard/rooms" class="btn btn-ghost btn-xs text-brand-600 dark:text-brand-400 font-semibold">
                            Details
                        </NuxtLink>
                    </div>

                    <div class="divide-y divide-slate-100 dark:divide-white/5">
                        <div
                            v-for="mate in roommates"
                            :key="mate.id"
                            class="flex items-center gap-3.5 px-4 py-3 transition-colors hover:bg-slate-50/60 dark:hover:bg-white/5"
                        >
                            <AppAvatar :name="studentName(mate)" size="sm" class="ring-2 ring-brand-500/20" />

                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-slate-800 dark:text-slate-100">
                                    {{ studentName(mate) }}
                                </p>
                                <p class="truncate text-[11px] text-slate-400 font-mono">
                                    {{ mate.student_id ? `ID: ${mate.student_id}` : 'Resident' }}
                                </p>
                            </div>

                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                                {{ tc('Roommate') }}
                            </span>
                        </div>

                        <AppEmpty
                            v-if="!roommates.length"
                            title="No roommates recorded"
                            message="Nobody else has been assigned to your room yet."
                            :icon="Users"
                        />
                    </div>

                    <div v-if="student?.bed?.room" class="mt-auto border-t border-slate-100/80 p-3.5 bg-slate-50/50 dark:border-white/5 dark:bg-white/5">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-medium text-slate-600 dark:text-slate-300">{{ tc('Room Space') }}</span>
                            <span class="font-semibold text-brand-600 dark:text-brand-400">Room {{ student.bed.room.room_number }} · Bed {{ student.bed.bed_number }}</span>
                        </div>
                    </div>
                </section>

                <!-- Noticeboard & Announcements -->
                <section
                    class="card card-sheen animate-rise lg:col-span-2 transition-all duration-300 hover:shadow-card-hover dark:hover:shadow-card-hover-dark"
                    :style="stagger(7)"
                >
                    <div class="card-header border-b border-slate-100 dark:border-white/5 pb-3">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400 shadow-xs">
                                <Megaphone class="h-4.5 w-4.5" />
                            </span>
                            <div>
                                <p class="card-title text-sm font-bold text-slate-800 dark:text-slate-100">{{ tc('Noticeboard & Updates') }}</p>
                                <p class="card-subtitle text-[11px] text-slate-400">{{ tc('Important messages from dorm administration') }}</p>
                            </div>
                        </div>

                        <NuxtLink to="/dashboard/announcements" class="btn btn-ghost btn-sm text-xs font-semibold">
                            {{ tc('View All') }}
                            <ArrowRight class="h-3.5 w-3.5" />
                        </NuxtLink>
                    </div>

                    <div class="divide-y divide-slate-100 dark:divide-white/5">
                        <div
                            v-for="announcement in announcements.slice(0, 3)"
                            :key="announcement.id"
                            class="px-5 py-3.5 transition-colors hover:bg-slate-50/60 dark:hover:bg-white/5"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <p class="min-w-0 font-semibold text-sm text-slate-800 dark:text-slate-100">
                                    {{ announcement.title }}
                                </p>

                                <span class="shrink-0 rounded-md bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-500 dark:bg-white/10 dark:text-slate-400">
                                    {{ timeAgo(announcement.published_at || announcement.created_at) }}
                                </span>
                            </div>

                            <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                                {{ announcement.content }}
                            </p>
                        </div>

                        <AppEmpty
                            v-if="!announcements.length"
                            title="No announcements right now"
                            message="Notices from dorm management will be posted here."
                            :icon="Megaphone"
                        />
                    </div>
                </section>
            </div>

            <!-- Fourth Row: My Maintenance Requests -->
            <div class="mt-5 animate-rise" :style="stagger(8)">
                <div class="card card-sheen">
                    <div class="card-header border-b border-slate-100 dark:border-white/5 pb-3">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400 shadow-xs">
                                <Wrench class="h-4.5 w-4.5" />
                            </span>
                            <div>
                                <p class="card-title text-sm font-bold text-slate-800 dark:text-slate-100">{{ tc('My Maintenance & Repair Requests') }}</p>
                                <p class="card-subtitle text-[11px] text-slate-400">{{ tc('Track fixes for your room or report a new problem') }}</p>
                            </div>
                        </div>

                        <NuxtLink to="/dashboard/maintenance" class="btn btn-primary btn-sm">
                            <Wrench class="h-4 w-4" />
                            <span>{{ tc('Report a Problem') }}</span>
                        </NuxtLink>
                    </div>

                    <div class="p-4">
                        <AppTable
                            :columns="myMaintenanceColumns"
                            :table="myMaintenanceTable"
                            title=""
                            singular="report"
                            plural="reports"
                            search-:placeholder="tc('Search your reports…')"
                            empty-title="No repair requests yet"
                            empty-message="Need something fixed in your room? Report taps, AC, lighting or furniture here."
                            :empty-icon="Wrench"
                            :loading="loading"
                        >
                            <template #cell-title="{ row }">
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-slate-800 dark:text-slate-100">{{ row.title }}</p>
                                    <p class="truncate text-xs text-slate-400">{{ row.description }}</p>
                                </div>
                            </template>

                            <template #cell-priority="{ value }">
                                <AppBadge :tone="priorityTone(value)" :label="humanise(value)" />
                            </template>

                            <template #cell-status="{ value }">
                                <AppBadge :status="value" />
                            </template>

                            <template #cell-created_at="{ value }">
                                <span class="text-xs text-slate-500 dark:text-slate-400 font-mono">{{ formatDate(value) }}</span>
                            </template>

                            <template #actions="{ row }">
                                <NuxtLink to="/dashboard/maintenance" class="btn btn-ghost btn-xs font-semibold">
                                    {{ tc('View') }}
                                    <ArrowRight class="h-3.5 w-3.5" />
                                </NuxtLink>
                            </template>
                        </AppTable>
                    </div>
                </div>
            </div>
        </template>
    </div>
</template>

<script setup>
import {
    AlertTriangle,
    ArrowRight,
    Banknote,
    BedDouble,
    Building2,
    CheckCircle2,
    CircleCheck,
    ClipboardList,
    Clock,
    CreditCard,
    DoorOpen,
    FileText,
    GraduationCap,
    MapPin,
    Megaphone,
    QrCode,
    Receipt,
    ReceiptText,
    RefreshCw,
    ShieldAlert,
    Sparkles,
    Terminal,
    Users,
    Wallet,
    Wrench,
} from '@lucide/vue';

/*
|--------------------------------------------------------------------------
| The overview
|--------------------------------------------------------------------------
| One page, three audiences. Which endpoint is asked - and therefore what
| arrives - is decided by the role on the account:
|
|   admin    GET /dashboard/admin    the whole dormitory
|   leader   GET /dashboard/leader   the floors they are in charge of
|   student  GET /dashboard/student  their bed, their invoice, their notices
|
| The shapes are the ones the API already answers with (see backend
| DashboardController), so nothing is counted a second time here.
*/
import { ROLES, PAYMENT_METHODS, statusTone, humanise } from '~/utils/constants';

definePageMeta({ layout: 'dashboard', middleware: 'auth' });

const auth = useAuthStore();
const api = useApi();
const { money, moneyBoth, number, percent, formatDate, monthLabel, timeAgo, greeting, isKhr, khrRate } =
    useFormat();

/** The copy in the template is English; tc() is the dictionary lookup. */
const { tc } = useLocale();

const loading = ref(true);
const error = ref('');

/** Whatever the role's endpoint answered; the computeds below slice it. */
const data = ref({});

/* Which of the three views to draw. The student's is the `v-else`. */
const isAdmin = computed(() => auth.isAdmin);
const isLeader = computed(() => auth.isLeader);

const ENDPOINTS = {
    [ROLES.SUPER_ADMIN]: '/dashboard/admin',
    [ROLES.ADMIN]: '/dashboard/admin',
    [ROLES.LEADER]: '/dashboard/leader',
    [ROLES.STUDENT]: '/dashboard/student',
};

/**
 * Ask the endpoint that belongs to the signed-in role.
 *
 * The dashboard is rendered in the browser (see routeRules in nuxt.config.ts)
 * and the token only exists there, so this runs once the page is mounted
 * rather than during a server render.
 */
async function load() {
    loading.value = true;
    error.value = '';

    try {
        data.value = (await api.get(ENDPOINTS[auth.role] || ENDPOINTS[ROLES.STUDENT])) || {};
    } catch (failed) {
        error.value = apiErrorMessage(failed);
        data.value = {};
    } finally {
        loading.value = false;
    }
}

onMounted(load);

// Signing in as somebody else in another tab swaps the account underneath the
// page; these numbers would then belong to the previous person.
watch(() => auth.role, load);

/* -------------------------------------------------------------- the way in */

/*
 * One idea, used all over this page: every card is held back a moment longer
 * than the one before it, so the overview arrives from the top down instead of
 * all at once. The delay is inline because it depends on where a card sits,
 * not on how it looks - main.css owns the movement itself, and cancels both it
 * and the delay for a visitor who asked for less of it.
 */
function stagger(index, step = 60) {
    return { animationDelay: `${index * step}ms` };
}

/* ------------------------------------------------------------------ the rows */

/** Both office endpoints answer with `stats` - the keys differ by role. */
const stats = computed(() => data.value.stats || {});
const leaderStats = stats;

const dorms = computed(() => data.value.dorms || []);
const students = computed(() => data.value.students || []);
const floors = computed(() => data.value.floors || []);
const student = computed(() => data.value.student || null);
const roommates = computed(() => data.value.roommates || []);

/**
 * What the API says is still missing from the student's own record.
 *
 * The dashboard payload carries the student row (and so its checklist); `/me`
 * carries the same row through the auth store, which is the fallback while the
 * page is still loading.
 */
const completion = computed(
    () => student.value?.profile_completion || auth.studentProfile?.profile_completion || null,
);
const missingLabels = computed(() =>
    (completion.value?.missing || []).map((item) => item.label).join(', '),
);
const announcements = computed(() => data.value.announcements || []);
const currentBill = computed(() => data.value.current_bill || null);

/** A leader is shown only what is still to be fixed - the API sends all of it. */
const pendingMaintenance = computed(() =>
    (data.value.maintenance || []).filter((request) => ['submitted', 'in_progress'].includes(request.status)),
);

/* ------------------------------------------- what those rows come to, in words */

/** The API reports beds in use and beds free; the total is the two together. */
const bedTotal = computed(() => (stats.value.occupied_beds || 0) + (stats.value.available_beds || 0));

const occupancyRate = computed(() => {
    if (!bedTotal.value) return 0;
    return Math.round(((stats.value.occupied_beds || 0) / bedTotal.value) * 100);
});

/** Everything still owed, across every unpaid, part-paid or overdue invoice. */
const balance = computed(() => {
    const open = (data.value.bills || []).filter((bill) => ['unpaid', 'partial', 'overdue'].includes(bill.status));
    return open.reduce((total, bill) => total + (parseFloat(bill.remaining_balance) || 0), 0);
});

/** 'Dorm · Building · Floor 2 · Room 204 · Bed B', however much of it is filled in. */
const roomLabel = computed(() => {
    const bed = student.value?.bed;
    const room = bed?.room;
    const floor = room?.floor;
    const building = floor?.building;

    const parts = [
        building?.dorm?.name,
        building?.name,
        floor?.name,
        room ? `Room ${room.room_number}` : null,
        bed ? `Bed ${bed.bed_number}` : null,
    ];

    return parts.filter(Boolean).join(' · ') || 'No bed has been given to you yet';
});

/** "Pay now" opens the invoice that is waiting, ready for the KHQR code. */
const payTo = computed(() =>
    currentBill.value ? `/dashboard/billing?pay=${currentBill.value.id}` : '/dashboard/billing',
);

/* ----------------------------------------------------------------- the heading */

const eyebrow = computed(() => {
    if (auth.isAdmin) return 'Dormitory office';
    if (auth.isLeader) return 'Floor leader';
    return 'My dorm';
});

const heading = computed(() => (auth.isLeader ? 'Leader dashboard' : 'Dashboard'));

const subheading = computed(() => {
    if (auth.isAdmin) return 'Overview of your dormitory operation';

    if (auth.isLeader) {
        const count = floors.value.length;
        return `Managing ${number(count)} assigned ${count === 1 ? 'floor' : 'floors'}`;
    }

    return 'Your bed, your invoices and anything the office has posted';
});

/* ------------------------------------------------------------------ helpers */

/** A student, a payment's student, or a bare user - whichever was handed in. */
function studentName(person) {
    if (!person) return 'Unknown';
    return person.full_name || person.student?.full_name || person.user?.name || person.name || 'Unknown';
}

/** 'aba' -> 'ABA Bank'. */
function methodLabel(method) {
    return PAYMENT_METHODS.find((item) => item.value === method)?.label || humanise(method) || 'Payment';
}

/** A priority ('urgent') is coloured by the same table as every other status. */
function priorityTone(priority) {
    return statusTone(priority);
}

/** The bar chart's value axis, in whole money: "$4,000", not "$4,000.00". */
function axisMoney(value) {
    return isKhr.value ? `${number(value * khrRate.value)}៛` : `$${number(value)}`;
}

/** How much of one invoice has been settled, as a percentage. */
function paidShare(bill) {
    const total = parseFloat(bill?.total_due) || 0;
    if (!total) return 0;
    return Math.min(100, Math.round(((parseFloat(bill?.amount_paid) || 0) / total) * 100));
}

/** One floor, counted from the rooms and beds inside it. */
function floorBeds(floor) {
    const rooms = floor?.rooms || [];
    const beds = rooms.flatMap((room) => room.beds || []);
    const occupied = beds.filter((bed) => bed.status === 'occupied').length;

    return {
        rooms: rooms.length,
        total: beds.length,
        occupied,
        rate: beds.length ? Math.round((occupied / beds.length) * 100) : 0,
    };
}

/* ------------------------------------------------------------------ charts */

/*
| The office overview is drawn rather than listed: one bar chart of what was
| billed against what came in, and a ring per breakdown. The series arrive
| ready-made from GET /dashboard/admin (see `charts` in DashboardController),
| so nothing is counted a second time here.
*/

const charts = computed(() => data.value.charts || {});

/** Beds by status; the two counts `stats` has always carried are the fallback. */
const bedSplit = computed(() => ({
    occupied: charts.value.beds?.occupied ?? (stats.value.occupied_beds || 0),
    available: charts.value.beds?.available ?? (stats.value.available_beds || 0),
    maintenance: charts.value.beds?.maintenance || 0,
}));

/*
| The colours are the ones constants.js paints these statuses in, written as
| text classes: the ring, the dot in its key and dark mode all follow them.
*/

const bedSegments = computed(() => [
    { label: 'Occupied', value: bedSplit.value.occupied, tone: 'text-violet-500' },
    { label: 'Free', value: bedSplit.value.available, tone: 'text-emerald-500' },
    { label: 'Out of service', value: bedSplit.value.maintenance, tone: 'text-amber-500' },
]);

const invoiceSegments = computed(() => {
    const split = charts.value.invoices || {};

    return [
        { label: 'Paid', value: split.paid || 0, tone: 'text-emerald-500' },
        { label: 'Part paid', value: split.partial || 0, tone: 'text-sky-500' },
        { label: 'Unpaid', value: split.unpaid || 0, tone: 'text-amber-500' },
        { label: 'Overdue', value: split.overdue || 0, tone: 'text-rose-500' },
    ];
});

const maintenanceSegments = computed(() => {
    const split = charts.value.maintenance || {};

    return [
        { label: 'Submitted', value: split.submitted || 0, tone: 'text-sky-500' },
        { label: 'In progress', value: split.in_progress || 0, tone: 'text-brand-500' },
        { label: 'Fixed', value: split.fixed || 0, tone: 'text-emerald-500' },
        { label: 'Rejected', value: split.rejected || 0, tone: 'text-slate-400' },
    ];
});

/** Six ways to pay, six colours; the API sends them most-used first. */
const METHOD_TONES = [
    'text-brand-500',
    'text-sky-500',
    'text-emerald-500',
    'text-amber-500',
    'text-violet-500',
    'text-rose-500',
];

const methodSegments = computed(() =>
    (charts.value.methods || []).map((row, index) => ({
        label: methodLabel(row.method),
        value: parseFloat(row.total) || 0,
        tone: METHOD_TONES[index % METHOD_TONES.length],
    })),
);

/** The six months behind the bar chart, oldest first. */
const revenue = computed(() => charts.value.revenue || []);

const revenueLabels = computed(() => revenue.value.map((entry) => entry.label));

const revenueSeries = computed(() => [
    {
        name: 'Billed',
        values: revenue.value.map((entry) => parseFloat(entry.billed) || 0),
        tone: 'bg-brand-400 dark:bg-brand-500',
    },
    {
        name: 'Collected',
        values: revenue.value.map((entry) => parseFloat(entry.collected) || 0),
        tone: 'bg-emerald-400 dark:bg-emerald-500',
    },
]);

/** All six months of collections together - the badge on the bar chart. */
const collectedSixMonths = computed(() =>
    revenueSeries.value[1].values.reduce((total, value) => total + value, 0),
);

/* ------------------------------------------------------------------- tables */

const officeColumns = [
    { key: 'full_name', label: 'Student' },
    { key: 'bed.room.floor.name', label: 'Floor' },
    { key: 'bed.room.room_number', label: 'Room' },
    { key: 'bed.bed_number', label: 'Bed' },
    { key: 'unpaid_bills_count', label: 'Invoices' },
];

/** What the search box looks through on a roster. */
const officeFields = ['full_name', 'student_id', 'user.name', 'bed.room.room_number', 'bed.room.floor.name'];

/** The same roster, handed to the office and to a floor leader. */
const adminTable = useTable(students, { fields: officeFields, sortKey: 'full_name', perPage: 8 });
const leaderTable = useTable(students, { fields: officeFields, sortKey: 'full_name', perPage: 8 });

const myMaintenanceColumns = [
    { key: 'title', label: 'Report' },
    { key: 'priority', label: 'Priority' },
    { key: 'status', label: 'Status' },
    { key: 'created_at', label: 'Reported' },
    { key: 'actions', label: '', sortable: false },
];

const myMaintenanceTable = useTable(computed(() => data.value.maintenance || []), {
    fields: ['title', 'description'],
    sortKey: 'created_at',
    sortDir: 'desc',
    perPage: 8,
});
</script>

