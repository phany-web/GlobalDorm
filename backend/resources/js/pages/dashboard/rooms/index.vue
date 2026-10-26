<!--
|--------------------------------------------------------------------------
| Occupancy
|--------------------------------------------------------------------------
| The map of the estate: which bed is taken, which is free, which is out of
| service - and who is on each one.
|
| The office is handed the whole hierarchy (dorm > building > floor > room >
| bed) by `/dorms`, which every signed-in account may read, and the residents
| by `/students`. A floor leader is handed their own floors - rooms, beds and
| residents all at once - by the leader dashboard, and a student their own
| room, their own bed and their roommates by the student dashboard.
|
| The two halves are joined here: the bed is what is taken, the student is who
| is on it, and where the two disagree the page says so - a bed marked taken
| with nobody on it, a bed marked free that somebody lives on, a room holding
| more people than its capacity. Those are collected into the housekeeping
| panel, because a bed is only ever as true as the register behind it.
|
| The estate arrives as one tree, but the page walks a flat list of floors
| (each carrying its building and its dorm) so that every role draws the same
| map with the same code.
-->
<template>
    <div>
        <AppPageHeader title="Occupancy" :subtitle="subtitle" refresh :busy="loading" @refresh="load">
            <template #actions>
                <!-- Add Structure button for Admin -->
                <button
                    v-if="isAdmin"
                    type="button"
                    class="btn btn-primary btn-sm inline-flex items-center gap-1.5 shadow-sm"
                    @click="openStructureModal('dorm')"
                >
                    <Plus class="h-4 w-4" />
                    <span>Add structure</span>
                </button>

                <!-- The office reads the map, or the very same thing as a list. -->
                <div v-if="!isStudent" class="inline-flex gap-1 rounded-xl bg-slate-100 p-1 dark:bg-white/5">
                    <button
                        v-for="option in views"
                        :key="option.value"
                        type="button"
                        class="flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition-all duration-200"
                        :class="
                            view === option.value
                                ? 'bg-white text-brand-600 shadow-sm ring-1 ring-slate-200 dark:bg-white/10 dark:text-brand-300 dark:ring-white/10'
                                : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-white'
                        "
                        @click="view = option.value"
                    >
                        <component :is="option.icon" class="h-3.5 w-3.5" />
                        {{ option.label }}
                    </button>
                </div>
            </template>
        </AppPageHeader>

        <!-- The API refused or the network failed: one panel, one way out. -->
        <div v-if="error" class="card card-body flex flex-wrap items-center justify-between gap-4">
            <div class="flex min-w-0 items-start gap-3">
                <span class="icon-chip bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
                    <AlertTriangle class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ errorTitle }}</p>
                    <p class="mt-0.5 text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ error }}</p>
                </div>
            </div>
            <button type="button" class="btn btn-primary btn-sm" @click="load">Try again</button>
        </div>

        <!-- The first answer, on its way. -->
        <div v-else-if="loading" class="space-y-5">
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <span v-for="card in 4" :key="`stat-${card}`" class="skeleton block h-28 w-full" />
            </div>
            <div class="card p-6">
                <span class="skeleton block h-4 w-40" />
                <span class="skeleton mt-4 block h-24 w-full" />
                <span class="skeleton mt-2 block h-24 w-3/4" />
            </div>
        </div>

        <!--
            A student reads the same page, smaller: their own room, their own
            bed and the people they share it with. The estate-wide endpoints
            belong to the office, so their room comes from their own dashboard.
        -->
        <template v-else-if="isStudent">
            <section v-if="myBed && myRoom" class="grid gap-5 lg:grid-cols-3">
                    <div class="card card-sheen transition-all duration-300 hover:shadow-card-hover dark:hover:shadow-card-hover-dark lg:col-span-2">
                        <div class="card-header border-b border-slate-100 dark:border-white/5 pb-3">
                            <div class="flex items-center gap-3">
                                <span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400 shadow-xs">
                                    <DoorOpen class="h-5 w-5" />
                                </span>
                                <div class="min-w-0">
                                    <p class="card-title text-base font-bold text-slate-900 dark:text-white">Room {{ myRoom.room_number }}</p>
                                    <p class="card-subtitle text-xs text-slate-500 dark:text-slate-400">{{ myPlace || 'Living quarters' }}</p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5">
                                <AppBadge
                                    :tone="genderTone(myFloor?.gender)"
                                    :label="myFloor?.gender ? humanise(myFloor.gender) : 'Mixed'"
                                />
                                <AppBadge
                                    :tone="myRoom.capacity <= 1 ? 'violet' : 'sky'"
                                    :label="myRoom.capacity <= 1 ? 'Single Room' : `Shared (${myRoom.capacity} Beds)`"
                                />
                            </div>
                        </div>

                        <div class="card-body">
                            <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                                <div class="rounded-2xl bg-brand-50/50 p-3.5 dark:bg-brand-950/20 border border-brand-500/10">
                                    <dt class="text-[10px] font-bold tracking-wider text-brand-600 dark:text-brand-400 uppercase">
                                        Your Bed
                                    </dt>
                                    <dd class="mt-1 text-base font-extrabold text-slate-900 dark:text-white">
                                        {{ myBed.bed_number ? `Bed ${myBed.bed_number}` : 'Not numbered' }}
                                    </dd>
                                </div>
                                <div class="rounded-2xl bg-slate-50 p-3.5 dark:bg-white/5">
                                    <dt class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">
                                        Room Monthly Rent
                                    </dt>
                                    <dd class="mt-1 text-base font-extrabold text-slate-900 dark:text-white">
                                        {{ money(myRoom.monthly_rent) }}
                                    </dd>
                                </div>
                                <div class="rounded-2xl bg-slate-50 p-3.5 dark:bg-white/5">
                                    <dt class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">
                                        Moved In Date
                                    </dt>
                                    <dd class="mt-1 text-sm font-semibold text-slate-800 dark:text-slate-200">
                                        {{ formatDate(room?.check_in_date) || 'Registered' }}
                                    </dd>
                                </div>
                                <div class="rounded-2xl bg-slate-50 p-3.5 dark:bg-white/5">
                                    <dt class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">
                                        Room Capacity
                                    </dt>
                                    <dd class="mt-1 text-sm font-semibold text-slate-800 dark:text-slate-200">
                                        {{ myRoom.capacity }} residents max
                                    </dd>
                                </div>
                            </dl>

                            <!-- Occupancy progress -->
                            <div class="mt-5 rounded-2xl bg-slate-50/80 p-4 dark:bg-white/5">
                                <div class="flex items-center justify-between text-xs text-slate-600 dark:text-slate-300 mb-1.5 font-medium">
                                    <span>Room occupancy fullness</span>
                                    <span class="font-bold">{{ myRoomRate }}% occupied</span>
                                </div>
                                <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-200/60 dark:bg-white/10">
                                    <div
                                        class="h-full animate-grow-x origin-left rounded-full bg-gradient-to-r from-brand-500 to-violet-500"
                                        :style="{ width: `${myRoomRate}%` }"
                                    />
                                </div>
                                <p class="mt-2 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                                    {{ myOccupancyNote }}
                                </p>
                            </div>

                            <div class="mt-4 flex flex-wrap gap-2 pt-2 border-t border-slate-100 dark:border-white/5">
                                <NuxtLink to="/dashboard/maintenance" class="btn btn-secondary btn-sm">
                                    <Wrench class="h-4 w-4" />
                                    <span>Request Room Maintenance</span>
                                </NuxtLink>
                                <NuxtLink to="/dashboard/billing" class="btn btn-ghost btn-sm text-slate-500 hover:text-slate-800 dark:hover:text-white">
                                    <Receipt class="h-4 w-4" />
                                    <span>View Room Invoices</span>
                                </NuxtLink>
                            </div>
                        </div>
                    </div>

                    <!-- Roommates card -->
                    <section class="card card-sheen transition-all duration-300 hover:shadow-card-hover dark:hover:shadow-card-hover-dark">
                        <div class="card-header border-b border-slate-100 dark:border-white/5 pb-3">
                            <div class="flex items-center gap-2">
                                <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-400">
                                    <Users class="h-4 w-4" />
                                </span>
                                <div>
                                    <p class="card-title text-sm font-bold text-slate-800 dark:text-slate-100">My Roommates</p>
                                    <p class="card-subtitle text-[11px] text-slate-400">
                                        {{ number(roommates.length) }}
                                        {{ roommates.length === 1 ? 'other person' : 'other people' }} in this room
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="divide-y divide-slate-100 dark:divide-white/5">
                            <div
                                v-for="mate in roommates"
                                :key="mate.id"
                                class="flex items-center gap-3.5 px-4 py-3.5 transition-colors hover:bg-slate-50/60 dark:hover:bg-white/5"
                            >
                                <AppAvatar size="sm" :name="mate.full_name" :photo="mate.user?.photo" class="ring-2 ring-brand-500/20" />

                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold text-slate-800 dark:text-slate-100">
                                        {{ mate.full_name }}
                                    </p>
                                    <p class="truncate text-xs text-slate-400">
                                        <span v-if="mate.bed" class="font-medium text-slate-600 dark:text-slate-300">Bed {{ mate.bed.bed_number }}</span>
                                        <span v-else>No bed assigned</span>
                                        <span v-if="mate.student_id" class="font-mono"> · {{ mate.student_id }}</span>
                                    </p>
                                </div>

                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600 dark:bg-white/10 dark:text-slate-300">
                                    Active
                                </span>
                            </div>

                            <AppEmpty
                                v-if="!roommates.length"
                                title="No roommates"
                                message="For now the room is yours alone."
                                :icon="Users"
                            />
                        </div>
                    </section>
                </section>

                <!-- No bed on the register: nothing to draw, and nothing to guess. -->
                <section v-else class="card">
                    <AppEmpty
                        title="No bed on the register yet"
                        message="The dorm office has not put you on a bed. Once they do, your room, your bed and your roommates appear here."
                        :icon="BedSingle"
                    >
                        <template #action>
                            <NuxtLink to="/dashboard" class="btn btn-secondary btn-sm">
                                <ArrowLeft class="h-4 w-4" />
                                Back to the overview
                            </NuxtLink>
                        </template>
                    </AppEmpty>
                </section>
        </template>

        <!--
            The office: the whole estate. Both roles read the same map - a
            leader's is only as big as the floors they are in charge of.
        -->
        <template v-else>
            <div v-if="!dormsList.length && !rooms.length" class="card">
                <AppEmpty
                    title="Nothing drawn in yet"
                    message="No dormitory, building, room or bed has been recorded yet. Start by creating the first dormitory to begin structuring your campus."
                    :icon="Building2"
                >
                    <template #action>
                        <button
                            v-if="isAdmin"
                            type="button"
                            class="btn btn-primary btn-sm inline-flex items-center gap-1.5 shadow-sm"
                            @click="openStructureModal('dorm')"
                        >
                            <Plus class="h-4 w-4" />
                            Create first dormitory
                        </button>
                    </template>
                </AppEmpty>
            </div>

            <template v-else>
                <!-- The four figures the ring below is cut from. -->
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <AppStat
                        class="animate-rise"
                        label="Beds taken"
                        :value="number(totals.taken)"
                        :hint="`${percent(totals.rate)} of ${number(totals.beds)} beds`"
                        :icon="BedDouble"
                        tone="bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-300"
                    />
                    <AppStat
                        class="animate-rise"
                        :style="stagger(1)"
                        label="Free beds"
                        :value="number(totals.free)"
                        hint="Ready for somebody to move into"
                        :icon="CircleCheck"
                        tone="bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300"
                    />
                    <AppStat
                        class="animate-rise"
                        :style="stagger(2)"
                        label="Rooms"
                        :value="number(totals.rooms)"
                        :hint="`${number(totals.full)} full, ${number(totals.partly)} part taken`"
                        :icon="DoorOpen"
                        tone="bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-300"
                    />
                    <AppStat
                        class="animate-rise"
                        :style="stagger(3)"
                        label="Out of service"
                        :value="number(totals.service)"
                        hint="Beds that cannot be given out"
                        :icon="Wrench"
                        tone="bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300"
                    />
                </div>

                <div class="mt-5 grid gap-5 lg:grid-cols-3">
                    <!-- Every bed in the estate, as a ring. -->
                    <section class="card animate-rise" :style="stagger(4)">
                        <div class="card-header">
                            <div class="min-w-0">
                                <p class="card-title">Every bed</p>
                                <p class="card-subtitle">{{ number(totals.beds) }} beds, let or not</p>
                            </div>
                        </div>

                        <div class="card-body">
                            <AppDonut :segments="bedSegments" :center-value="percent(totals.rate)" center-label="In use" />
                        </div>
                    </section>

                    <!-- Where the beds are: one bar per dormitory, or per floor. -->
                    <section class="card animate-rise lg:col-span-2" :style="stagger(5)">
                        <div class="card-header">
                            <div class="min-w-0">
                                <p class="card-title">
                                    {{ isAdmin ? 'Occupancy by dormitory' : 'Occupancy by floor' }}
                                </p>
                                <p class="card-subtitle">Beds taken against the beds there are, fullest first</p>
                            </div>
                        </div>

                        <div class="card-body space-y-4">
                            <div v-for="group in occupancyGroups" :key="group.key">
                                <div class="flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium text-slate-700 dark:text-slate-200">
                                            {{ group.name }}
                                        </p>
                                        <p class="truncate text-xs text-slate-400">
                                            {{ group.note }}
                                        </p>
                                    </div>

                                    <p
                                        class="shrink-0 text-sm font-semibold tabular-nums text-slate-700 dark:text-slate-200"
                                    >
                                        {{ percent(group.rate) }}
                                    </p>
                                </div>

                                <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-white/5">
                                    <div
                                        class="h-full animate-grow-x origin-left rounded-full bg-gradient-to-r from-brand-500 to-violet-500"
                                        :style="{ width: `${group.rate}%` }"
                                    />
                                </div>
                            </div>

                            <AppEmpty
                                v-if="!occupancyGroups.length"
                                title="No beds to measure"
                                message="Rooms exist, but no bed has been drawn in them yet."
                                :icon="BedSingle"
                            />
                        </div>
                    </section>
                </div>

                <!--
                    Where the register and the beds disagree. A quiet panel on a
                    tidy day, and the first thing to read on a messy one.
                -->
                <section class="card mt-5 animate-rise" :style="stagger(6)">
                    <div class="card-header">
                        <div class="min-w-0">
                            <p class="card-title">Housekeeping</p>
                            <p class="card-subtitle">
                                {{
                                    issues.length
                                        ? `${number(issues.length)} ${issues.length === 1 ? 'thing' : 'things'} to look at`
                                        : 'Every bed adds up'
                                }}
                            </p>
                        </div>

                        <AppBadge
                            :tone="issues.length ? 'amber' : 'emerald'"
                            :label="issues.length ? 'To check' : 'All clear'"
                        />
                    </div>

                    <ul v-if="issues.length" class="divide-y divide-slate-100 dark:divide-white/5">
                        <li v-for="issue in issues" :key="issue.key" class="flex items-start gap-3 px-5 py-3">
                            <span class="icon-chip" :class="issue.tone">
                                <component :is="issue.icon" class="h-4 w-4" />
                            </span>

                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium text-slate-800 dark:text-slate-100">
                                    {{ issue.title }}
                                </p>
                                <p class="mt-0.5 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                                    {{ issue.note }}
                                </p>
                            </div>

                            <span
                                class="shrink-0 text-sm font-semibold tabular-nums text-slate-700 dark:text-slate-200"
                            >
                                {{ number(issue.count) }}
                            </span>
                        </li>
                    </ul>

                    <AppEmpty
                        v-else
                        title="Every bed accounted for"
                        message="Nobody is without a bed, and no bed claims somebody who is not there."
                        :icon="CircleCheck"
                    />
                </section>

                <!-- The office keeps the register; a leader reads their own floors. -->
                <div
                    v-if="isLeader"
                    class="mt-5 flex items-start gap-3 rounded-xl border border-sky-200/70 bg-sky-50/70 px-4 py-3 dark:border-sky-500/20 dark:bg-sky-500/10"
                >
                    <Info class="mt-0.5 h-4 w-4 shrink-0 text-sky-600 dark:text-sky-300" />
                    <p class="text-xs leading-relaxed text-sky-800 dark:text-sky-200">
                        This is the occupancy of the floors you are responsible for - every room, every bed and
                        everybody on them. Drawing the dorm itself, and giving somebody a bed, is the office's work.
                    </p>
                </div>

                <!-- One toolbar for both views, so the map and the list agree. -->
                <section class="card mt-5 animate-rise" :style="stagger(7)">
                    <div class="flex flex-wrap items-center gap-2 px-4 py-3">
                        <div class="mr-auto min-w-0">
                            <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">
                                {{ view === 'map' ? 'The map' : 'The rooms' }}
                            </p>
                            <p class="text-[11px] text-slate-400">
                                {{ number(filteredRooms.length) }} of {{ number(rooms.length) }}
                                {{ rooms.length === 1 ? 'room' : 'rooms' }}
                            </p>
                        </div>

                        <select
                            v-if="isAdmin && dormOptions.length"
                            v-model="dorm"
                            class="input w-full py-2 sm:w-48"
                            aria-label="Filter by dormitory"
                        >
                            <option value="">All dormitories</option>
                            <option v-for="option in dormOptions" :key="option.id" :value="option.value">
                                {{ option.label }}
                            </option>
                        </select>

                        <select v-model="gender" class="input w-full py-2 sm:w-36" aria-label="Filter by floor gender">
                            <option value="">Any floor</option>
                            <option value="female">Women's floor</option>
                            <option value="male">Men's floor</option>
                            <option value="mixed">Mixed floor</option>
                        </select>

                        <select v-model="state" class="input w-full py-2 sm:w-40" aria-label="Filter by room state">
                            <option value="">Any room</option>
                            <option value="free">With a free bed</option>
                            <option value="full">Full</option>
                            <option value="empty">Empty</option>
                        </select>

                        <label class="relative block w-full sm:w-64">
                            <Search
                                class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400"
                            />
                            <input
                                v-model="term"
                                type="search"
                                class="input py-2 pl-9"
                                placeholder="Room, bed or name…"
                                aria-label="Search the rooms"
                            />
                        </label>
                    </div>

                    <!-- The key to the chip colours, so nobody has to guess. -->
                    <div
                        class="flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-slate-100 px-4 py-2.5 text-[11px] text-slate-500 dark:border-white/5 dark:text-slate-400"
                    >
                        <span v-for="legend in bedLegend" :key="legend.label" class="flex items-center gap-1.5">
                            <span class="h-2.5 w-2.5 rounded-full" :class="legend.dot" />
                            {{ legend.label }}
                        </span>
                    </div>
                </section>

                <!-- ------------------------------------------------- the map -->
                <!--
                    Dorm > building > floor > room > bed, drawn as it is lived
                    in: a room per card, a chip per bed, the name on the chip.
                    Pointing at a chip opens the bed.
                -->
                <div v-if="view === 'map'" class="mt-5 space-y-4">
                    <section
                        v-for="(dormGroup, index) in mapTree"
                        :key="dormGroup.id"
                        class="card animate-rise overflow-hidden"
                        :style="stagger(index, 40)"
                    >
                        <div class="card-header">
                            <div class="min-w-0">
                                <p class="card-title flex items-center gap-2">
                                    <Building2 class="h-4 w-4 shrink-0 text-slate-400" />
                                    <span class="truncate">{{ dormGroup.name }}</span>
                                </p>
                                <p class="card-subtitle">
                                    {{ number(dormGroup.buildings.length) }}
                                    {{ dormGroup.buildings.length === 1 ? 'building' : 'buildings' }} ·
                                    {{ number(dormGroup.taken) }} of {{ number(dormGroup.beds) }} beds taken
                                </p>
                            </div>

                            <div class="flex items-center gap-2">
                                <button
                                    v-if="isAdmin"
                                    type="button"
                                    class="btn btn-secondary btn-xs inline-flex items-center gap-1"
                                    @click="openStructureModal('building', { dorm_id: dormGroup.id })"
                                >
                                    <Plus class="h-3.5 w-3.5" />
                                    <span>Add building</span>
                                </button>
                                <button
                                    v-if="isAdmin && (!dormGroup.buildings || dormGroup.buildings.length === 0)"
                                    type="button"
                                    class="btn btn-ghost btn-xs text-rose-500 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-500/10"
                                    title="Delete dormitory"
                                    @click="deleteDorm(dormGroup)"
                                >
                                    <Trash2 class="h-3.5 w-3.5" />
                                </button>
                                <AppBadge :tone="dormGroup.rate > 90 ? 'rose' : 'sky'" :label="`${percent(dormGroup.rate)} taken`" />
                            </div>
                        </div>

                        <div
                            v-for="building in dormGroup.buildings"
                            :key="building.id"
                            class="border-t border-slate-100 dark:border-white/5"
                        >
                            <div
                                class="flex items-center justify-between gap-3 bg-slate-50/70 px-5 py-2.5 dark:bg-white/5"
                            >
                                <p
                                    class="flex min-w-0 items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-300"
                                >
                                    <Home class="h-3.5 w-3.5 shrink-0 text-slate-400" />
                                    <span class="truncate">{{ building.name }}</span>
                                </p>

                                <div class="flex items-center gap-2">
                                    <button
                                        v-if="isAdmin"
                                        type="button"
                                        class="btn btn-ghost btn-xs inline-flex items-center gap-1 text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white"
                                        @click="openStructureModal('floor', { building_id: building.id })"
                                    >
                                        <Plus class="h-3 w-3" />
                                        <span>Add floor</span>
                                    </button>
                                    <button
                                        v-if="isAdmin && (!building.floors || building.floors.length === 0)"
                                        type="button"
                                        class="btn btn-ghost btn-xs text-rose-500 hover:text-rose-600"
                                        title="Delete building"
                                        @click="deleteBuilding(building)"
                                    >
                                        <Trash2 class="h-3 w-3" />
                                    </button>
                                    <p class="shrink-0 text-[11px] text-slate-400">
                                        {{ number(building.taken) }}/{{ number(building.beds) }} beds
                                    </p>
                                </div>
                            </div>

                            <div v-for="floor in building.floors" :key="floor.id" class="px-4 py-4 sm:px-5">
                                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <Layers class="h-3.5 w-3.5 shrink-0 text-slate-400" />
                                        <p class="text-sm font-medium text-slate-700 dark:text-slate-200">
                                            {{ floor.name }}
                                        </p>
                                        <AppBadge
                                            :tone="genderTone(floor.gender)"
                                            :label="floor.gender ? humanise(floor.gender) : 'Mixed'"
                                        />
                                        <p class="text-[11px] text-slate-400">
                                            {{ number(floor.rooms.length) }}
                                            {{ floor.rooms.length === 1 ? 'room' : 'rooms' }} ·
                                            {{ number(floor.taken) }} of {{ number(floor.beds) }} beds taken
                                        </p>
                                    </div>

                                    <div v-if="isAdmin" class="flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            class="btn btn-secondary btn-xs inline-flex items-center gap-1"
                                            @click="openStructureModal('room', { floor_id: floor.id })"
                                        >
                                            <Plus class="h-3 w-3" />
                                            <span>Add room</span>
                                        </button>
                                        <button
                                            v-if="!floor.rooms || floor.rooms.length === 0"
                                            type="button"
                                            class="btn btn-ghost btn-xs text-rose-500 hover:text-rose-600"
                                            title="Delete floor"
                                            @click="deleteFloor(floor)"
                                        >
                                            <Trash2 class="h-3 w-3" />
                                        </button>
                                    </div>
                                </div>

                                <!-- A room, and the beds in it. -->
                                <div v-if="floor.rooms.length" class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
                                    <div
                                        v-for="room in floor.rooms"
                                        :key="room.id"
                                        class="card card-hover p-3.5 transition-all duration-200"
                                    >
                                        <div class="mb-2 flex items-center justify-between gap-2">
                                            <button
                                                type="button"
                                                class="truncate text-sm font-semibold text-slate-700 hover:text-brand-600 dark:text-slate-100 dark:hover:text-brand-300 text-left transition-colors"
                                                @click="readingRoom = room"
                                            >
                                                Room {{ room.room_number }}
                                            </button>

                                            <div class="flex items-center gap-1">
                                                <AppBadge :tone="stateTone(room.state)" :label="stateLabel(room.state)" />
                                                <button
                                                    type="button"
                                                    class="btn btn-ghost btn-icon h-6 w-6 text-slate-400 hover:text-slate-700 dark:hover:text-white"
                                                    title="View room"
                                                    @click="readingRoom = room"
                                                >
                                                    <Eye class="h-3.5 w-3.5" />
                                                </button>
                                            </div>
                                        </div>

                                        <div class="space-y-1">
                                            <button
                                                v-for="bed in room.beds"
                                                :key="bed.id"
                                                type="button"
                                                class="flex w-full items-center justify-between gap-2 rounded-lg px-2.5 py-1.5 text-left text-xs transition-colors"
                                                :class="bedTone(bed)"
                                                @click="openBed(bed)"
                                            >
                                                <span class="min-w-0 truncate font-medium">
                                                    Bed {{ bed.bed_number }}
                                                    <span v-if="occupantOf(bed)" class="font-normal opacity-80">
                                                        · {{ occupantOf(bed).full_name }}
                                                    </span>
                                                </span>

                                                <BedDouble class="h-3.5 w-3.5 shrink-0 opacity-60" />
                                            </button>

                                            <div v-if="!room.beds.length" class="flex items-center justify-between rounded-lg bg-slate-50 px-2.5 py-2 dark:bg-white/5">
                                                <p class="text-xs text-slate-400">
                                                    No bed drawn in this room yet
                                                </p>
                                                <button
                                                    v-if="isAdmin"
                                                    type="button"
                                                    class="btn btn-ghost btn-xs text-brand-600 hover:text-brand-700 dark:text-brand-400"
                                                    @click="openStructureModal('bed', { room_id: room.id })"
                                                >
                                                    <Plus class="h-3 w-3" />
                                                    Add bed
                                                </button>
                                            </div>
                                        </div>

                                        <div class="mt-2 flex items-center justify-between text-[11px] text-slate-400">
                                            <span class="truncate">
                                                {{ number(room.taken) }} of {{ number(room.capacity) }} places taken ·
                                                {{ money(room.monthly_rent) }}
                                            </span>
                                            <button
                                                v-if="isAdmin"
                                                type="button"
                                                class="shrink-0 hover:text-brand-600 font-medium text-[11px] ml-1"
                                                @click="openStructureModal('bed', { room_id: room.id })"
                                            >
                                                + Bed
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div v-else class="rounded-xl border border-dashed border-slate-200 p-4 text-center text-xs text-slate-400 dark:border-white/10">
                                    <p>No rooms drawn on this floor yet.</p>
                                    <button
                                        v-if="isAdmin"
                                        type="button"
                                        class="btn btn-secondary btn-xs mt-2 inline-flex items-center gap-1"
                                        @click="openStructureModal('room', { floor_id: floor.id })"
                                    >
                                        <Plus class="h-3.5 w-3.5" />
                                        Add first room
                                    </button>
                                </div>
                            </div>

                            <div v-if="!building.floors || building.floors.length === 0" class="p-4 text-center text-xs text-slate-400">
                                <p>No floors in this building yet.</p>
                                <button
                                    v-if="isAdmin"
                                    type="button"
                                    class="btn btn-secondary btn-xs mt-2 inline-flex items-center gap-1"
                                    @click="openStructureModal('floor', { building_id: building.id })"
                                >
                                    <Plus class="h-3.5 w-3.5" />
                                    Add first floor
                                </button>
                            </div>
                        </div>

                        <div v-if="!dormGroup.buildings || dormGroup.buildings.length === 0" class="p-5 text-center text-xs text-slate-400">
                            <p>No buildings in this dormitory yet.</p>
                            <button
                                v-if="isAdmin"
                                type="button"
                                class="btn btn-secondary btn-xs mt-2 inline-flex items-center gap-1"
                                @click="openStructureModal('building', { dorm_id: dormGroup.id })"
                            >
                                <Plus class="h-3.5 w-3.5" />
                                Add first building
                            </button>
                        </div>
                    </section>

                    <div v-if="!mapTree.length" class="card">
                        <AppEmpty
                            title="No room matches"
                            message="Nothing in the estate answers to this dormitory, this floor, this state and this search."
                            :icon="Search"
                        >
                            <template #action>
                                <button type="button" class="btn btn-secondary btn-sm" @click="clearFilters">
                                    Clear the filters
                                </button>
                            </template>
                        </AppEmpty>
                    </div>
                </div>

                <!-- ------------------------------------------------ the list -->
                <!--
                    The same rooms as rows: what to sort when the question is
                    "which room has room, and at what rent".
                -->
                <AppTable
                    v-else
                    class="mt-5"
                    :columns="columns"
                    :table="table"
                    title="Rooms"
                    singular="room"
                    plural="rooms"
                    :show-search="false"
                    empty-title="No room matches"
                    empty-message="Widen the filters above, or draw the building in the office's records first."
                    :empty-icon="DoorOpen"
                >
                    <template #cell-room_number="{ row }">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-800 dark:text-slate-100">
                                Room {{ row.room_number }}
                            </p>
                        </div>
                    </template>

                    <template #cell-occupancy="{ row }">
                        <div class="flex items-center gap-2">
                            <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-white/5">
                                <div
                                    class="h-full rounded-full bg-gradient-to-r from-brand-500 to-violet-500"
                                    :style="{ width: `${row.rate}%` }"
                                />
                            </div>
                            <span class="shrink-0 text-xs font-semibold tabular-nums text-slate-600 dark:text-slate-300">
                                {{ percent(row.rate) }}
                            </span>
                        </div>
                    </template>

                    <template #cell-state="{ row }">
                        <AppBadge :tone="stateTone(row.state)" :label="stateLabel(row.state)" />
                    </template>

                    <template #cell-actions="{ row }">
                        <button type="button" class="btn btn-ghost btn-sm" title="Open the room" @click="readingRoom = row">
                            <Eye class="h-4 w-4" />
                        </button>
                    </template>
                </AppTable>
            </template>
        </template>

        <!--
            A room, opened from the list: what is in it, and who is on each bed.
        -->
        <AppModal
            :open="Boolean(readingRoom)"
            size="lg"
            :title="readingRoom ? `Room ${readingRoom.room_number}` : 'Room'"
            :subtitle="readingRoom ? roomWhere(readingRoom) : ''"
            @close="readingRoom = null"
        >
            <div v-if="readingRoom" class="space-y-6">
                <div class="flex flex-wrap items-center gap-1.5">
                    <AppBadge :tone="stateTone(readingRoom.state)" :label="stateLabel(readingRoom.state)" />
                    <AppBadge
                        :tone="genderTone(readingRoom.floor?.gender)"
                        :label="readingRoom.floor?.gender ? humanise(readingRoom.floor.gender) : 'Mixed'"
                    />
                </div>

                <dl class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                    <div class="min-w-0">
                        <dt class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Beds</dt>
                        <dd class="mt-1 text-sm font-semibold text-slate-800 dark:text-slate-100">
                            {{ number(readingRoom.beds.length) }}
                        </dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Taken</dt>
                        <dd class="mt-1 text-sm font-semibold text-slate-800 dark:text-slate-100">
                            {{ number(readingRoom.taken) }}
                        </dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Free</dt>
                        <dd class="mt-1 text-sm font-semibold text-slate-800 dark:text-slate-100">
                            {{ number(readingRoom.free) }}
                        </dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">
                            Out of service
                        </dt>
                        <dd class="mt-1 text-sm font-semibold text-slate-800 dark:text-slate-100">
                            {{ number(readingRoom.service) }}
                        </dd>
                    </div>
                </dl>

                <section class="border-t border-slate-100 pt-5 dark:border-white/5">
                    <h3 class="mb-3 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">
                        The beds, one by one
                    </h3>

                    <ul class="divide-y divide-slate-100 dark:divide-white/5">
                        <li v-for="bed in readingRoom.beds" :key="bed.id" class="flex items-center gap-3 py-2">
                            <span
                                class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-[11px] font-bold"
                                :class="bedTone(bed)"
                            >
                                {{ bed.bed_number }}
                            </span>

                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-slate-700 dark:text-slate-200">
                                    {{ occupantOf(bed)?.full_name || 'Nobody on this bed' }}
                                </p>
                                <p class="truncate text-xs text-slate-400">
                                    {{ occupantOf(bed)?.student_id || 'The bed is on the register as ' + humanise(bed.status) }}
                                </p>
                            </div>

                            <AppBadge :status="bed.status" />

                            <button type="button" class="btn btn-ghost btn-sm" title="Open the bed" @click="openBed(bed)">
                                <Eye class="h-4 w-4" />
                            </button>
                        </li>
                    </ul>

                    <p v-if="!readingRoom.beds.length" class="text-xs leading-relaxed text-slate-400">
                        No bed has been drawn in this room yet, so nobody can be given one here.
                    </p>
                </section>

                <p class="border-t border-slate-100 pt-4 text-xs leading-relaxed text-slate-500 dark:border-white/5 dark:text-slate-400">
                    {{ roomRentNote(readingRoom) }}
                </p>
            </div>

            <template #footer>
                <button type="button" class="btn btn-secondary btn-sm" @click="readingRoom = null">Close</button>
                <button
                    v-if="isAdmin"
                    type="button"
                    class="btn btn-primary btn-sm inline-flex items-center gap-1.5"
                    @click="openStructureModal('bed', { room_id: readingRoom.id })"
                >
                    <Plus class="h-4 w-4" />
                    <span>Add bed</span>
                </button>
                <button
                    v-if="isAdmin && readingRoom.taken === 0"
                    type="button"
                    class="btn btn-danger btn-sm inline-flex items-center gap-1.5"
                    :disabled="roomBusy"
                    @click="deleteRoom(readingRoom)"
                >
                    <Trash2 class="h-4 w-4" />
                    <span>Delete room</span>
                </button>
            </template>
        </AppModal>

        <!--
            One bed, opened from a chip on the map: who is on it, where it is,
            and - for the office - whether it should be taken out of service.
        -->
        <AppModal
            :open="Boolean(readingBed)"
            :title="readingBed ? `Bed ${readingBed.bed_number}` : 'Bed'"
            :subtitle="bedWhere"
            @close="readingBed = null"
        >
            <div v-if="readingBed" class="space-y-5">
                <div class="flex flex-wrap items-center gap-1.5">
                    <AppBadge :status="readingBed.status" />
                    <AppBadge v-if="bedNotice" :tone="bedNoticeTone" :label="bedNotice" />
                </div>

                <p class="text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                    {{ bedWhere }}. The register has this bed as {{ humanise(readingBed.status).toLowerCase() }}.
                </p>

                <!-- Who is on it, when somebody is. -->
                <section v-if="bedOccupant">
                    <h3 class="mb-3 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">
                        On this bed
                    </h3>

                    <div class="flex flex-wrap items-center gap-3">
                        <AppAvatar :name="bedOccupant.full_name" :photo="bedOccupant.user?.photo" />

                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-slate-800 dark:text-slate-100">
                                {{ bedOccupant.full_name }}
                            </p>
                            <p class="truncate text-xs text-slate-400">
                                {{ bedOccupant.student_id || 'No student number' }} ·
                                {{ bedOccupant.gender ? humanise(bedOccupant.gender) : 'Gender not recorded' }}
                            </p>
                        </div>

                        <NuxtLink to="/dashboard/students" class="btn btn-secondary btn-sm">
                            <Users class="h-3.5 w-3.5" />
                            The register
                        </NuxtLink>
                    </div>

                    <dl class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-3">
                        <div class="min-w-0">
                            <dt class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Studies</dt>
                            <dd class="mt-1 text-sm break-words text-slate-700 dark:text-slate-200">
                                {{ bedOccupant.university || '—' }}
                            </dd>
                        </div>
                        <div class="min-w-0">
                            <dt class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Phone</dt>
                            <dd class="mt-1 text-sm break-words text-slate-700 dark:text-slate-200">
                                {{ bedOccupant.user?.phone || '—' }}
                            </dd>
                        </div>
                        <div class="min-w-0">
                            <dt class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Moved in</dt>
                            <dd class="mt-1 text-sm break-words text-slate-700 dark:text-slate-200">
                                {{ formatDate(bedOccupant.check_in_date) }}
                            </dd>
                        </div>
                    </dl>
                </section>

                <section v-else>
                    <p
                        class="flex items-start gap-2 rounded-xl bg-emerald-50 px-3 py-2.5 text-xs leading-relaxed text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-200"
                    >
                        <CircleCheck class="mt-0.5 h-3.5 w-3.5 shrink-0" />
                        Nobody is on this bed, so it can be handed to somebody - unless it is out of service.
                    </p>
                </section>

                <!-- The room the bed stands in. -->
                <section v-if="readingBed.room" class="border-t border-slate-100 pt-4 dark:border-white/5">
                    <h3 class="mb-3 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">The room</h3>

                    <dl class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                        <div class="min-w-0">
                            <dt class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Places</dt>
                            <dd class="mt-1 text-sm font-semibold text-slate-800 dark:text-slate-100">
                                {{ number(readingBed.room.capacity) }}
                            </dd>
                        </div>
                        <div class="min-w-0">
                            <dt class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Rent</dt>
                            <dd class="mt-1 text-sm font-semibold text-slate-800 dark:text-slate-100">
                                {{ money(readingBed.room.monthly_rent) }}
                            </dd>
                        </div>
                        <div class="min-w-0">
                            <dt class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Sharing</dt>
                            <dd class="mt-1 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                                {{ roomRentNote(readingBed.room) }}
                            </dd>
                        </div>
                    </dl>
                </section>
            </div>

            <template #footer>
                <button type="button" class="btn btn-secondary btn-sm" @click="readingBed = null">Close</button>

                <!-- Only the office may delete a bed, and only if nobody is on it. -->
                <button
                    v-if="isAdmin && !bedOccupant"
                    type="button"
                    class="btn btn-ghost btn-sm text-rose-500 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-500/10 inline-flex items-center gap-1"
                    :disabled="bedBusy"
                    @click="deleteBed(readingBed)"
                >
                    <Trash2 class="h-4 w-4" />
                    <span>Delete bed</span>
                </button>

                <!-- Only the office may take a bed out of the count. -->
                <button
                    v-if="isAdmin && canTakeBedOut"
                    type="button"
                    class="btn btn-danger btn-sm inline-flex items-center gap-1"
                    :disabled="bedBusy"
                    @click="setBedStatus('maintenance')"
                >
                    <Wrench class="h-4 w-4" />
                    <span>Take out of service</span>
                </button>

                <button
                    v-else-if="isAdmin && readingBed.status === 'maintenance'"
                    type="button"
                    class="btn btn-primary btn-sm inline-flex items-center gap-1"
                    :disabled="bedBusy"
                    @click="setBedStatus('available')"
                >
                    <CircleCheck class="h-4 w-4" />
                    <span>Back in service</span>
                </button>
            </template>
        </AppModal>

        <!--
            Add estate structure modal: Dormitory, Building, Floor, Room, Bed
        -->
        <AppModal
            v-if="isAdmin"
            :open="showStructureModal"
            size="lg"
            :title="structureModalTitle"
            :subtitle="structureModalSubtitle"
            @close="showStructureModal = false"
        >
            <div class="space-y-5">
                <!-- Structure level tabs -->
                <div class="flex flex-wrap gap-1.5 rounded-2xl bg-slate-100 p-1.5 dark:bg-white/5">
                    <button
                        v-for="tab in structureTabs"
                        :key="tab.id"
                        type="button"
                        class="flex flex-1 items-center justify-center gap-1.5 rounded-xl px-3 py-2 text-xs font-semibold transition-all duration-200"
                        :class="
                            structureTab === tab.id
                                ? 'bg-white text-brand-600 shadow-sm ring-1 ring-slate-200 dark:bg-white/10 dark:text-brand-300 dark:ring-white/10'
                                : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-white'
                        "
                        @click="switchStructureTab(tab.id)"
                    >
                        <component :is="tab.icon" class="h-4 w-4" />
                        <span>{{ tab.label }}</span>
                    </button>
                </div>

                <!-- Error notice if any -->
                <div
                    v-if="structureError"
                    class="flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-700 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300"
                >
                    <AlertTriangle class="h-4 w-4 shrink-0 mt-0.5" />
                    <span>{{ structureError }}</span>
                </div>

                <!-- TAB 1: DORMITORY -->
                <form v-if="structureTab === 'dorm'" id="structure-form" class="space-y-4" @submit.prevent="submitStructure">
                    <div>
                        <label class="label">Dormitory Name *</label>
                        <input
                            v-model="dormForm.name"
                            type="text"
                            class="input w-full"
                            placeholder="e.g. Main Campus Dorm"
                            required
                        />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="label">Contact Phone</label>
                            <input
                                v-model="dormForm.phone"
                                type="text"
                                class="input w-full"
                                placeholder="e.g. +855 12 345 678"
                            />
                        </div>
                        <div>
                            <label class="label">Contact Email</label>
                            <input
                                v-model="dormForm.email"
                                type="email"
                                class="input w-full"
                                placeholder="e.g. dorm@campus.edu"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="label">Physical Address</label>
                        <input
                            v-model="dormForm.address"
                            type="text"
                            class="input w-full"
                            placeholder="e.g. Street 271, Sangkat Teuk Thla, Phnom Penh"
                        />
                    </div>

                    <div>
                        <label class="label">Description / Notes</label>
                        <textarea
                            v-model="dormForm.description"
                            class="input w-full h-20 resize-none py-2"
                            placeholder="Optional notes or facilities description..."
                        />
                    </div>
                </form>

                <!-- TAB 2: BUILDING -->
                <form v-else-if="structureTab === 'building'" id="structure-form" class="space-y-4" @submit.prevent="submitStructure">
                    <div v-if="!dormsList.length" class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300">
                        <p class="font-semibold">No dormitories found</p>
                        <p class="mt-1">A building must belong to a dormitory. Please create a dormitory first.</p>
                        <button type="button" class="btn btn-secondary btn-xs mt-3" @click="switchStructureTab('dorm')">
                            Switch to Dormitory tab
                        </button>
                    </div>

                    <template v-else>
                        <div>
                            <label class="label">Belongs to Dormitory *</label>
                            <select v-model="buildingForm.dorm_id" class="input w-full" required>
                                <option value="" disabled>Select dormitory...</option>
                                <option v-for="d in dormsList" :key="d.id" :value="d.id">
                                    {{ d.name }}
                                </option>
                            </select>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="label">Building Name *</label>
                                <input
                                    v-model="buildingForm.name"
                                    type="text"
                                    class="input w-full"
                                    placeholder="e.g. Building A"
                                    required
                                />
                            </div>
                            <div>
                                <label class="label">Total Floors</label>
                                <input
                                    v-model.number="buildingForm.total_floors"
                                    type="number"
                                    min="1"
                                    class="input w-full"
                                    placeholder="e.g. 4"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="label">Description / Notes</label>
                            <textarea
                                v-model="buildingForm.description"
                                class="input w-full h-20 resize-none py-2"
                                placeholder="Optional notes..."
                            />
                        </div>
                    </template>
                </form>

                <!-- TAB 3: FLOOR -->
                <form v-else-if="structureTab === 'floor'" id="structure-form" class="space-y-4" @submit.prevent="submitStructure">
                    <div v-if="!buildingsList.length" class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300">
                        <p class="font-semibold">No buildings found</p>
                        <p class="mt-1">A floor must belong to a building. Please create a building first.</p>
                        <button type="button" class="btn btn-secondary btn-xs mt-3" @click="switchStructureTab('building')">
                            Switch to Building tab
                        </button>
                    </div>

                    <template v-else>
                        <div>
                            <label class="label">Belongs to Building *</label>
                            <select v-model="floorForm.building_id" class="input w-full" required>
                                <option value="" disabled>Select building...</option>
                                <option v-for="b in buildingsList" :key="b.id" :value="b.id">
                                    {{ b.dorm?.name }} › {{ b.name }}
                                </option>
                            </select>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-3">
                            <div>
                                <label class="label">Floor Name *</label>
                                <input
                                    v-model="floorForm.name"
                                    type="text"
                                    class="input w-full"
                                    placeholder="e.g. 1st Floor"
                                    required
                                />
                            </div>
                            <div>
                                <label class="label">Floor Number *</label>
                                <input
                                    v-model.number="floorForm.floor_number"
                                    type="number"
                                    class="input w-full"
                                    placeholder="e.g. 1"
                                    required
                                />
                            </div>
                            <div>
                                <label class="label">Gender Designation *</label>
                                <select v-model="floorForm.gender" class="input w-full" required>
                                    <option value="mixed">Mixed</option>
                                    <option value="female">Women's Floor (Female)</option>
                                    <option value="male">Men's Floor (Male)</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="label">Description / Notes</label>
                            <textarea
                                v-model="floorForm.description"
                                class="input w-full h-20 resize-none py-2"
                                placeholder="Optional notes..."
                            />
                        </div>
                    </template>
                </form>

                <!-- TAB 4: ROOM -->
                <form v-else-if="structureTab === 'room'" id="structure-form" class="space-y-4" @submit.prevent="submitStructure">
                    <div v-if="!floorsList.length" class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300">
                        <p class="font-semibold">No floors found</p>
                        <p class="mt-1">A room must belong to a floor. Please create a floor first.</p>
                        <button type="button" class="btn btn-secondary btn-xs mt-3" @click="switchStructureTab('floor')">
                            Switch to Floor tab
                        </button>
                    </div>

                    <template v-else>
                        <div>
                            <label class="label">Belongs to Floor *</label>
                            <select v-model="roomForm.floor_id" class="input w-full" required>
                                <option value="" disabled>Select floor...</option>
                                <option v-for="f in floorsList" :key="f.id" :value="f.id">
                                    {{ f.dorm?.name }} › {{ f.building?.name }} › {{ f.name }}
                                </option>
                            </select>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-3">
                            <div>
                                <label class="label">Room Number *</label>
                                <input
                                    v-model="roomForm.room_number"
                                    type="text"
                                    class="input w-full"
                                    placeholder="e.g. 101"
                                    required
                                />
                            </div>
                            <div>
                                <label class="label">Bed Capacity *</label>
                                <input
                                    v-model.number="roomForm.capacity"
                                    type="number"
                                    min="1"
                                    max="50"
                                    class="input w-full"
                                    placeholder="e.g. 4"
                                    required
                                />
                            </div>
                            <div>
                                <label class="label">Monthly Rent ($)</label>
                                <input
                                    v-model="roomForm.monthly_rent"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    class="input w-full"
                                    placeholder="e.g. 120.00"
                                />
                            </div>
                        </div>

                        <label class="flex items-start gap-3 rounded-2xl border border-brand-200/80 bg-brand-50/50 p-3.5 cursor-pointer dark:border-brand-500/20 dark:bg-brand-500/5">
                            <input
                                v-model="roomForm.auto_beds"
                                type="checkbox"
                                class="mt-0.5 rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                            />
                            <div class="min-w-0">
                                <p class="text-xs font-semibold text-brand-900 dark:text-brand-200">
                                    Auto-create {{ roomForm.capacity || 1 }} beds for this room
                                </p>
                                <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                                    Immediately generates Bed 1 to Bed {{ roomForm.capacity || 1 }}.
                                </p>
                            </div>
                        </label>

                        <div>
                            <label class="label">Description / Notes</label>
                            <textarea
                                v-model="roomForm.description"
                                class="input w-full h-20 resize-none py-2"
                                placeholder="Optional room notes..."
                            />
                        </div>
                    </template>
                </form>

                <!-- TAB 5: BED -->
                <form v-else-if="structureTab === 'bed'" id="structure-form" class="space-y-4" @submit.prevent="submitStructure">
                    <div v-if="!roomsList.length" class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300">
                        <p class="font-semibold">No rooms found</p>
                        <p class="mt-1">A bed must belong to a room. Please create a room first.</p>
                        <button type="button" class="btn btn-secondary btn-xs mt-3" @click="switchStructureTab('room')">
                            Switch to Room tab
                        </button>
                    </div>

                    <template v-else>
                        <div>
                            <label class="label">Belongs to Room *</label>
                            <select v-model="bedForm.room_id" class="input w-full" required>
                                <option value="" disabled>Select room...</option>
                                <option v-for="r in roomsList" :key="r.id" :value="r.id">
                                    Room {{ r.room_number }} ({{ r.floor?.building?.name }} › {{ r.floor?.name }})
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="label">Bed Number / Name *</label>
                            <input
                                v-model="bedForm.bed_number"
                                type="text"
                                class="input w-full"
                                placeholder="e.g. 1 or A"
                                required
                            />
                        </div>
                    </template>
                </form>
            </div>

            <template #footer>
                <button type="button" class="btn btn-secondary btn-sm" @click="showStructureModal = false">
                    Cancel
                </button>
                <button
                    type="submit"
                    form="structure-form"
                    class="btn btn-primary btn-sm inline-flex items-center gap-1.5"
                    :disabled="structureBusy"
                >
                    <Plus class="h-4 w-4" />
                    <span>{{ structureBusy ? 'Saving…' : `Create ${structureTabLabel}` }}</span>
                </button>
            </template>
        </AppModal>
    </div>
</template>

<script setup>
import {
    AlertTriangle,
    ArrowLeft,
    BedDouble,
    BedSingle,
    Building2,
    CircleCheck,
    DoorOpen,
    Eye,
    Home,
    Info,
    Layers,
    LayoutGrid,
    List,
    Plus,
    Search,
    Trash2,
    TriangleAlert,
    UserMinus,
    Users,
    Wrench,
    Receipt,
} from '@lucide/vue';

/*
| Occupancy: the map of the estate.
|
| One request fills the page. The office is handed the whole hierarchy by
| `/dorms` - which every signed-in account may read - and the residents by
| `/students`; a floor leader is handed their own floors, rooms, beds and
| residents by the leader dashboard; a student is handed their own room and
| their roommates by the student dashboard. Nobody is asked for anything they
| are not allowed to see.
|
| The bed is the unit of occupancy, so the beds are what is counted: taken,
| free and out of service. The residents are what makes a bed taken, so the two
| lists are joined on `bed_id`, and every place where the two disagree - a bed
| marked taken with nobody on it, a bed marked free that somebody lives on, a
| room holding more people than its capacity - is said out loud in the
| housekeeping panel rather than quietly counted as if it were true.
|
| Searching, filtering and paging happen in the browser: the API answers with
| whole collections, so narrowing the map costs no request.
*/
definePageMeta({ layout: 'dashboard', middleware: 'auth', title: 'Occupancy' });

const api = useApi();
const auth = useAuthStore();
const toast = useToast();
const confirm = useConfirm();
const { number, money, percent, formatDate, humanise } = useFormat();

/* ---------------------------------------------------------------- the role */

const isAdmin = computed(() => auth.isAdmin);
const isLeader = computed(() => auth.isLeader);
const isStudent = computed(() => auth.isStudent);

const subtitle = computed(() => {
    if (isAdmin.value) return 'Every dorm, building, floor, room and bed - and who is on each one';
    if (isLeader.value) return 'The rooms and the beds on the floors you are responsible for';

    return 'Your room, your bed, and the people you share it with';
});

const errorTitle = computed(() =>
    isStudent.value ? 'Your room could not be loaded' : 'The occupancy map could not be loaded',
);

/* The office reads the map, or the very same rooms as a list. */
const views = [
    { value: 'map', label: 'Map', icon: LayoutGrid },
    { value: 'list', label: 'List', icon: List },
];
const view = ref('map');

/* ---------------------------------------------------------------- the data */

/** The API hands back a bare array; `{ data: [...] }` is unwrapped too. */
function listOf(answer) {
    return Array.isArray(answer) ? answer : answer?.data ?? [];
}

const EMPTY = { floors: [], students: [], room: null, roommates: [], rawDorms: [] };

const { data, loading, error, load } = useResource(
    async () => {
        // A student is handed their own room, their own bed and their
        // roommates - the estate-wide endpoints belong to the office.
        if (isStudent.value) {
            const answer = await api.get('/dashboard/student');

            return { ...EMPTY, room: answer?.student || null, roommates: listOf(answer?.roommates) };
        }

        // A floor leader is handed the floors they are in charge of, each with
        // its building, its rooms and their beds.
        if (isLeader.value) {
            const answer = await api.get('/dashboard/leader');

            return {
                ...EMPTY,
                floors: listOf(answer?.floors).map((floor) => ({ ...floor, dorm: floor.building?.dorm || null })),
                students: listOf(answer?.students),
                rawDorms: [],
            };
        }

        const [dorms, students] = await Promise.all([api.get('/dorms'), api.get('/students')]);
        const dormList = listOf(dorms);

        // The whole estate arrives as one tree and is flattened into floors
        // here, so that both roles draw the map with the same code. The dorm
        // and the building ride along on each floor, in their smallest shape.
        const floors = dormList.flatMap((dorm) => {
            const place = { id: dorm.id, name: dorm.name, code: dorm.code };

            return (dorm.buildings || []).flatMap((building) =>
                (building.floors || []).map((floor) => ({
                    ...floor,
                    dorm: place,
                    building: { id: building.id, name: building.name, code: building.code },
                })),
            );
        });

        return { ...EMPTY, floors, students: listOf(students), rawDorms: dormList };
    },
    { initial: EMPTY, message: 'The occupancy map could not be loaded.' },
);

const floors = computed(() => data.value?.floors || []);
const students = computed(() => data.value?.students || []);
const room = computed(() => data.value?.room || null);
const roommates = computed(() => data.value?.roommates || []);

/** All dormitories in their raw database shape */
const rawDorms = computed(() => data.value?.rawDorms || []);
const dormsList = computed(() => rawDorms.value);

/** All buildings flattened across all dorms */
const buildingsList = computed(() => {
    return dormsList.value.flatMap((dorm) =>
        (dorm.buildings || []).map((building) => ({
            ...building,
            dorm: { id: dorm.id, name: dorm.name, code: dorm.code },
        })),
    );
});

/** All floors flattened across all buildings */
const floorsList = computed(() => {
    return buildingsList.value.flatMap((building) =>
        (building.floors || []).map((floor) => ({
            ...floor,
            building: { id: building.id, name: building.name, code: building.code },
            dorm: building.dorm,
        })),
    );
});

/** All rooms flattened across all floors */
const roomsList = computed(() => {
    return floorsList.value.flatMap((floor) =>
        (floor.rooms || []).map((rm) => ({
            ...rm,
            floor,
        })),
    );
});

/** The animation every card on the page enters on, one after the other. */
function stagger(index, step = 60) {
    return { animationDelay: `${index * step}ms` };
}

/* ------------------------------------------------- where the people are */

/**
 * Which resident is on which bed: the join this whole page is built on.
 *
 * The register says who was given a bed (`bed_id`), the estate says which beds
 * there are. Looking one up by the other is what turns a list of beds into a
 * picture of who sleeps where.
 */
const byBed = computed(() => {
    const map = new Map();

    for (const student of students.value) {
        if (student.bed_id) map.set(student.bed_id, student);
    }

    return map;
});

function occupantOf(bed) {
    return (bed && byBed.value.get(bed.id)) || null;
}

/* ---------------------------------------------------------- the estate */

/**
 * Every room, with its beds, its residents and what that adds up to.
 *
 * A room's own `capacity` is what the office typed; the beds drawn in it are
 * what can actually be given out. Both are kept: the count that matters when
 * handing out a bed is the beds, the count that matters when the room is
 * over-full is the capacity.
 */
const rooms = computed(() =>
    floors.value.flatMap((floor) =>
        (floor.rooms || []).map((raw) => {
            const beds = raw.beds || [];
            const capacity = Number(raw.capacity) || beds.length || 0;
            const here = {
                id: raw.id,
                room_number: raw.room_number,
                code: raw.code,
                capacity,
                monthly_rent: raw.monthly_rent,
            };

            const occupants = beds.map((bed) => byBed.value.get(bed.id)).filter(Boolean);
            const taken = occupants.length;

            return {
                ...here,
                floor,
                beds: beds.map((bed) => ({
                    id: bed.id,
                    bed_number: bed.bed_number,
                    code: bed.code,
                    status: bed.status,
                    room: here,
                    floor,
                })),
                occupants,
                taken,
                free: beds.filter((bed) => bed.status === 'available').length,
                service: beds.filter((bed) => bed.status === 'maintenance').length,
                rate: capacity ? Math.min(100, Math.round((taken / capacity) * 100)) : 0,
                state: taken === 0 ? 'empty' : taken >= capacity ? 'full' : 'partly',
            };
        }),
    ),
);

/** Every bed on its own, which is how the counts are taken. */
const beds = computed(() => rooms.value.flatMap((room) => room.beds));

/* ------------------------------------------------------- the four numbers */

const totals = computed(() => {
    const taken = beds.value.filter((bed) => bed.status === 'occupied').length;
    const free = beds.value.filter((bed) => bed.status === 'available').length;
    const service = beds.value.filter((bed) => bed.status === 'maintenance').length;
    const full = rooms.value.filter((room) => room.state === 'full').length;
    const partly = rooms.value.filter((room) => room.state === 'partly').length;

    return {
        beds: beds.value.length,
        taken,
        free,
        service,
        rooms: rooms.value.length,
        full,
        partly,
        rate: beds.value.length ? Math.round((taken / beds.value.length) * 100) : 0,
    };
});

const bedSegments = computed(() => [
    { label: 'Taken', value: totals.value.taken, tone: 'text-violet-500' },
    { label: 'Free', value: totals.value.free, tone: 'text-emerald-500' },
    { label: 'Out of service', value: totals.value.service, tone: 'text-amber-500' },
]);

/**
 * The fullest places first, so the bar that needs a decision is at the top:
 * one bar per dormitory for the office, one per floor for a leader.
 */
const occupancyGroups = computed(() => {
    const groups = new Map();

    for (const room of rooms.value) {
        const floor = room.floor || {};
        const place = isAdmin.value ? floor.dorm || {} : floor;
        const key = `${isAdmin.value ? 'dorm' : 'floor'}-${place.id ?? 'none'}`;

        if (!groups.has(key)) {
            groups.set(key, {
                key,
                name: isAdmin.value
                    ? place.name || 'No dormitory'
                    : `${floor.name || 'Floor'} · ${floor.building?.name || 'No building'}`,
                note: '',
                beds: 0,
                taken: 0,
                rooms: 0,
            });
        }

        const group = groups.get(key);
        group.beds += room.beds.length;
        group.taken += room.taken;
        group.rooms += 1;
    }

    return [...groups.values()]
        .map((group) => ({
            ...group,
            rate: group.beds ? Math.round((group.taken / group.beds) * 100) : 0,
            note: `${number(group.rooms)} ${group.rooms === 1 ? 'room' : 'rooms'} · ${number(group.taken)} of ${number(group.beds)} beds taken`,
        }))
        .sort((a, b) => b.rate - a.rate || a.name.localeCompare(b.name));
});

/* ------------------------------------------------------- the housekeeping */

/** 'Room 101 · Bed 2' - where a bed is, for a sentence about it. */
function bedPlace(bed) {
    return `Room ${bed.room?.room_number || '?'} · Bed ${bed.bed_number}`;
}

function readNames(names, limit = 4) {
    const found = names.filter(Boolean);
    const shown = found.slice(0, limit).join(', ');

    return found.length > limit ? `${shown} and ${found.length - limit} more` : shown;
}

/**
 * Every place the register and the beds disagree, and every resident who has
 * nowhere to sleep. Nothing is hidden because it is zero - the panel simply
 * stays quiet until there is something to say.
 */
const issues = computed(() => {
    const list = [];

    const unhoused = students.value.filter((student) => !student.bed_id);
    if (unhoused.length) {
        list.push({
            key: 'unhoused',
            count: unhoused.length,
            icon: UserMinus,
            tone: 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300',
            title: unhoused.length === 1 ? 'One resident has no bed' : `${unhoused.length} residents have no bed`,
            note: `${readNames(unhoused.map((student) => student.full_name || student.user?.name))} - they are on the register, but no room has been given to them.`,
        });
    }

    const ghosts = beds.value.filter((bed) => bed.status === 'occupied' && !occupantOf(bed));
    if (ghosts.length) {
        list.push({
            key: 'ghosts',
            count: ghosts.length,
            icon: TriangleAlert,
            tone: 'bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300',
            title: ghosts.length === 1 ? 'A bed reads taken with nobody on it' : 'Beds read taken with nobody on them',
            note: `${readNames(ghosts.map(bedPlace))} - the bed is occupied on the register, but no resident is on it.`,
        });
    }

    const squatters = beds.value.filter((bed) => bed.status !== 'occupied' && occupantOf(bed));
    if (squatters.length) {
        list.push({
            key: 'squatters',
            count: squatters.length,
            icon: TriangleAlert,
            tone: 'bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-300',
            title:
                squatters.length === 1
                    ? 'Somebody lives on a bed that reads free'
                    : 'People live on beds that read free',
            note: `${readNames(squatters.map(bedPlace))} - a resident is on the bed, but the bed itself is not marked taken.`,
        });
    }

    const overfull = rooms.value.filter((room) => room.capacity && room.taken > room.capacity);
    if (overfull.length) {
        list.push({
            key: 'overfull',
            count: overfull.length,
            icon: Users,
            tone: 'bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-300',
            title: 'Rooms holding more people than their capacity',
            note: `${readNames(overfull.map((room) => `Room ${room.room_number} (${room.taken} of ${room.capacity})`))}.`,
        });
    }

    const undrawn = rooms.value.filter((room) => !room.beds.length);
    if (undrawn.length) {
        list.push({
            key: 'undrawn',
            count: undrawn.length,
            icon: DoorOpen,
            tone: 'bg-slate-100 text-slate-500 dark:bg-white/5 dark:text-slate-400',
            title: undrawn.length === 1 ? 'A room has no bed drawn in it' : 'Rooms with no bed drawn in them',
            note: `${readNames(undrawn.map((room) => `Room ${room.room_number}`))} - a room only houses people once it has beds.`,
        });
    }

    return list;
});

/* ------------------------------------------------------------- the filters */

const dorm = ref('');
const gender = ref('');
const state = ref('');
const term = ref('');

const dormOptions = computed(() => {
    const seen = new Map();

    for (const floor of floors.value) {
        const place = floor.dorm;
        if (place?.id && !seen.has(place.id)) seen.set(place.id, place);
    }

    return [...seen.values()].map((place) => ({ id: place.id, value: String(place.id), label: place.name }));
});

function clearFilters() {
    dorm.value = '';
    gender.value = '';
    state.value = '';
    term.value = '';
}

/**
 * One set of filters for both views, so the count above the toolbar, the map
 * and the table can never disagree with each other.
 */
const filteredRooms = computed(() => {
    const wanted = term.value.trim().toLowerCase();

    return rooms.value.filter((room) => {
        if (dorm.value && String(room.floor?.dorm?.id) !== dorm.value) return false;
        if (gender.value && (room.floor?.gender || 'mixed') !== gender.value) return false;
        if (state.value === 'free' && !room.beds.some((bed) => bed.status === 'available')) return false;
        if (state.value === 'full' && room.state !== 'full') return false;
        if (state.value === 'empty' && room.state !== 'empty') return false;
        if (!wanted) return true;

        const haystack = [
            room.room_number,
            room.code,
            room.floor?.name,
            room.floor?.building?.name,
            room.floor?.dorm?.name,
            ...room.beds.map((bed) => bed.bed_number),
            ...room.occupants.map((student) => student.full_name),
        ];

        return haystack.some((value) => String(value ?? '').toLowerCase().includes(wanted));
    });
});

/**
 * The filtered rooms, put back into dorm > building > floor, which is how the
 * map is read: a building with nothing left in it is not drawn at all.
 */
const mapTree = computed(() => {
    const isFiltered = Boolean(term.value.trim() || gender.value || state.value || dorm.value);
    const dorms = new Map();

    // If not filtered, pre-seed with all dorms, buildings, and floors from raw data
    if (!isFiltered) {
        for (const rawDorm of rawDorms.value) {
            dorms.set(rawDorm.id, {
                id: rawDorm.id,
                name: rawDorm.name,
                code: rawDorm.code,
                beds: 0,
                taken: 0,
                buildings: new Map(),
            });

            const dormGroup = dorms.get(rawDorm.id);
            for (const b of rawDorm.buildings || []) {
                dormGroup.buildings.set(b.id, {
                    id: b.id,
                    name: b.name,
                    code: b.code,
                    beds: 0,
                    taken: 0,
                    floors: new Map(),
                });

                const buildingGroup = dormGroup.buildings.get(b.id);
                for (const f of b.floors || []) {
                    buildingGroup.floors.set(f.id, {
                        id: f.id,
                        name: f.name,
                        code: f.code,
                        gender: f.gender,
                        beds: 0,
                        taken: 0,
                        rooms: [],
                    });
                }
            }
        }
    }

    for (const room of filteredRooms.value) {
        const floor = room.floor || {};
        const place = floor.dorm || { id: 'none', name: 'No dormitory', code: '' };
        const block = floor.building || { id: 'none', name: 'No building', code: '' };

        if (!dorms.has(place.id)) {
            dorms.set(place.id, { ...place, beds: 0, taken: 0, buildings: new Map() });
        }

        const dormGroup = dorms.get(place.id);
        if (!dormGroup.buildings.has(block.id)) {
            dormGroup.buildings.set(block.id, { ...block, beds: 0, taken: 0, floors: new Map() });
        }

        const buildingGroup = dormGroup.buildings.get(block.id);
        if (!buildingGroup.floors.has(floor.id)) {
            buildingGroup.floors.set(floor.id, {
                id: floor.id,
                name: floor.name,
                code: floor.code,
                gender: floor.gender,
                beds: 0,
                taken: 0,
                rooms: [],
            });
        }

        const floorGroup = buildingGroup.floors.get(floor.id);
        if (!floorGroup.rooms.some((r) => r.id === room.id)) {
            floorGroup.rooms.push(room);
            floorGroup.beds += room.beds.length;
            floorGroup.taken += room.taken;
            buildingGroup.beds += room.beds.length;
            buildingGroup.taken += room.taken;
            dormGroup.beds += room.beds.length;
            dormGroup.taken += room.taken;
        }
    }

    // The Maps above are turned into plain lists here, so the template walks
    // arrays - and each level carries its own share of beds taken.
    const rate = (taken, beds) => (beds ? Math.round((taken / beds) * 100) : 0);

    return [...dorms.values()]
        .filter((d) => !isFiltered || d.buildings.size > 0)
        .map((dormGroup) => ({
            ...dormGroup,
            rate: rate(dormGroup.taken, dormGroup.beds),
            buildings: [...dormGroup.buildings.values()]
                .filter((b) => !isFiltered || b.floors.size > 0)
                .map((buildingGroup) => ({
                    ...buildingGroup,
                    rate: rate(buildingGroup.taken, buildingGroup.beds),
                    floors: [...buildingGroup.floors.values()]
                        .filter((f) => !isFiltered || f.rooms.length > 0)
                        .map((floorGroup) => ({
                            ...floorGroup,
                            rate: rate(floorGroup.taken, floorGroup.beds),
                        })),
                })),
        }));
});

/* ------------------------------------------------------------------ the list */

const table = useTable(filteredRooms, {
    fields: ['room_number', 'floor.name', 'floor.building.name', 'floor.dorm.name'],
    sortKey: 'room_number',
    sortDir: 'asc',
    perPage: 12,
});

const columns = [
    { key: 'room_number', label: 'Room', width: '10rem' },
    { key: 'floor.name', label: 'Floor' },
    { key: 'floor.building.name', label: 'Building' },
    { key: 'floor.dorm.name', label: 'Dormitory' },
    { key: 'capacity', label: 'Beds', width: '5.5rem' },
    { key: 'taken', label: 'Taken', width: '5.5rem' },
    { key: 'occupancy', label: 'Occupancy', sortable: false, width: '11rem' },
    { key: 'monthly_rent', label: 'Rent', width: '8rem', format: (value) => money(value) },
    { key: 'state', label: 'State', width: '8.5rem' },
    { key: 'actions', label: '', sortable: false, class: 'text-right', width: '4.5rem' },
];

/* ------------------------------------------------ the colours everything uses */

/** A room, by how full it is. */
const ROOM_STATES = {
    full: { label: 'Full', tone: 'violet' },
    partly: { label: 'Part taken', tone: 'sky' },
    empty: { label: 'Empty', tone: 'slate' },
};

function stateLabel(state) {
    return ROOM_STATES[state]?.label || humanise(state);
}

function stateTone(state) {
    return ROOM_STATES[state]?.tone || 'slate';
}

/** Violet for the women's floor, sky for the men's: the tones used everywhere. */
function genderTone(gender) {
    if (gender === 'female') return 'violet';
    if (gender === 'male') return 'sky';

    return 'slate';
}

/**
 * A bed chip, coloured by what the register says about the bed - and, when the
 * register and the resident disagree, by that instead, so the eye lands on the
 * beds that need looking at.
 */
function bedTone(bed) {
    const occupant = occupantOf(bed);
    const quiet = 'ring-1 ring-inset';

    if (bed.status === 'maintenance') {
        return `${quiet} bg-amber-50 text-amber-700 ring-amber-100 hover:ring-amber-300 dark:bg-amber-500/10 dark:text-amber-200 dark:ring-amber-500/20`;
    }

    if (bed.status === 'occupied') {
        return occupant
            ? `${quiet} bg-violet-50 text-violet-700 ring-violet-100 hover:ring-violet-300 dark:bg-violet-500/10 dark:text-violet-200 dark:ring-violet-500/20`
            : `${quiet} bg-rose-50 text-rose-700 ring-rose-100 hover:ring-rose-300 dark:bg-rose-500/10 dark:text-rose-200 dark:ring-rose-500/20`;
    }

    return occupant
        ? `${quiet} bg-sky-50 text-sky-700 ring-sky-100 hover:ring-sky-300 dark:bg-sky-500/10 dark:text-sky-200 dark:ring-sky-500/20`
        : `${quiet} bg-emerald-50 text-emerald-700 ring-emerald-100 hover:ring-emerald-300 dark:bg-emerald-500/10 dark:text-emerald-200 dark:ring-emerald-500/20`;
}

/** The key under the toolbar, in the order the chips are met. */
const bedLegend = [
    { label: 'Taken', dot: 'bg-violet-400' },
    { label: 'Free', dot: 'bg-emerald-400' },
    { label: 'Out of service', dot: 'bg-amber-400' },
    { label: 'Taken, nobody on it', dot: 'bg-rose-400' },
    { label: 'Free, somebody on it', dot: 'bg-sky-400' },
];

/* --------------------------------------------------------- a student's own room */

const myBed = computed(() => room.value?.bed || null);
const myRoom = computed(() => myBed.value?.room || null);
const myFloor = computed(() => myRoom.value?.floor || null);

const myPlace = computed(() => {
    const floor = myFloor.value;
    if (!floor) return '';

    return [floor.name, floor.building?.name, floor.building?.dorm?.name].filter(Boolean).join(' · ');
});

/** The student's own bed counts as taken, exactly as the office reads it. */
const myRoomRate = computed(() => {
    const capacity = Number(myRoom.value?.capacity) || 0;
    if (!capacity) return 0;

    return Math.min(100, Math.round(((roommates.value.length + 1) / capacity) * 100));
});

const myOccupancyNote = computed(() => {
    const capacity = Number(myRoom.value?.capacity) || 0;
    const living = roommates.value.length + 1;

    if (!capacity) return 'The office has not recorded how many people this room holds.';

    return `${living} of the ${capacity} places in this room are taken.`;
});

const myRentNote = computed(() => {
    const capacity = Number(myRoom.value?.capacity) || 0;
    const rent = parseFloat(myRoom.value?.monthly_rent) || 0;

    if (capacity <= 1) return 'A room of your own: the rent above is what the room costs.';

    return `The room costs ${money(rent)} a month; shared between ${capacity} people that is about ${money(rent / capacity)} each.`;
});

/* ------------------------------------------------------------- the readers */

const readingBed = ref(null);
const readingRoom = ref(null);
const bedBusy = ref(false);

/** Open a bed from a chip on the map, closing the room it may have come from. */
function openBed(bed) {
    readingRoom.value = null;
    readingBed.value = bed;
}

/** 'Room 101 · Floor 1 · Building A · Main Dorm' */
function roomWhere(room) {
    return [
        `Room ${room.room_number}`,
        room.floor?.name,
        room.floor?.building?.name,
        room.floor?.dorm?.name,
    ]
        .filter(Boolean)
        .join(' · ');
}

const bedWhere = computed(() => (readingBed.value ? roomWhere(readingBed.value.room || {}) + ` · Bed ${readingBed.value.bed_number}` : ''));

const bedOccupant = computed(() => occupantOf(readingBed.value));

/** Said out loud only when something is worth saying. */
const bedNotice = computed(() => {
    const bed = readingBed.value;
    if (!bed) return '';

    if (bed.status === 'maintenance') return 'Out of service';
    if (bed.status === 'occupied' && !bedOccupant.value) return 'Nobody on this bed';
    if (bed.status !== 'occupied' && bedOccupant.value) return 'Somebody lives here';

    return '';
});

const bedNoticeTone = computed(() => {
    const bed = readingBed.value;
    if (!bed) return 'slate';

    if (bed.status === 'maintenance') return 'amber';

    return bed.status === 'occupied' && !bedOccupant.value ? 'rose' : 'sky';
});

/** What the room rent comes to per person, in one sentence. */
function roomRentNote(room) {
    const capacity = Number(room?.capacity) || 0;
    const rent = parseFloat(room?.monthly_rent) || 0;

    if (!rent) return 'No rent has been recorded for this room.';
    if (capacity <= 1) return `${money(rent)} a month - a room of one.`;

    return `${money(rent)} a month for the room, about ${money(rent / capacity)} for each of the ${capacity} places.`;
}

/* --------------------------------------------------------------- the beds */

/** Only a bed nobody lives on can be taken out of the count. */
const canTakeBedOut = computed(() => {
    const bed = readingBed.value;

    return Boolean(bed) && bed.status !== 'maintenance' && !bedOccupant.value;
});

/**
 * Take a bed out of service, or put it back.
 *
 * The bed's status is what the map is drawn from, so the page reloads once the
 * office has answered rather than guessing what happened.
 */
async function setBedStatus(status) {
    const bed = readingBed.value;
    if (!bed) return;

    const out = status === 'maintenance';

    const confirmed = await confirm.ask({
        title: out ? 'Take this bed out of service?' : 'Put this bed back in service?',
        message: out
            ? `Bed ${bed.bed_number} in Room ${bed.room?.room_number || '?'} will stop counting as a free bed until it is put back.`
            : `Bed ${bed.bed_number} in Room ${bed.room?.room_number || '?'} will count as free again.`,
        confirmLabel: out ? 'Take out of service' : 'Back in service',
        tone: out ? 'danger' : 'primary',
    });
    if (!confirmed) return;

    bedBusy.value = true;

    try {
        await api.put(`/beds/${bed.id}`, { status });
        toast.success(
            out ? 'Bed taken out of service' : 'Bed back in service',
            `Bed ${bed.bed_number} is now ${out ? 'out of service' : 'free'}.`,
        );
        readingBed.value = null;
        await load();
    } catch (issue) {
        toast.fromError(issue, 'The bed could not be changed');
    } finally {
        bedBusy.value = false;
    }
}

/* -------------------------------------------------------- estate structure */

const showStructureModal = ref(false);
const structureTab = ref('dorm');
const structureBusy = ref(false);
const structureActionBusy = ref(false);
const roomBusy = ref(false);
const structureError = ref('');

const structureTabs = [
    { id: 'dorm', label: 'Dormitory', icon: Building2 },
    { id: 'building', label: 'Building', icon: Home },
    { id: 'floor', label: 'Floor', icon: Layers },
    { id: 'room', label: 'Room', icon: DoorOpen },
    { id: 'bed', label: 'Bed', icon: BedSingle },
];

const structureModalTitle = computed(() => {
    switch (structureTab.value) {
        case 'dorm':
            return 'Add Dormitory';
        case 'building':
            return 'Add Building';
        case 'floor':
            return 'Add Floor';
        case 'room':
            return 'Add Room';
        case 'bed':
            return 'Add Bed';
        default:
            return 'Add Estate Structure';
    }
});

const structureModalSubtitle = computed(() => {
    switch (structureTab.value) {
        case 'dorm':
            return 'Create a top-level dormitory property for the campus';
        case 'building':
            return 'Add a residential building or block within a dormitory';
        case 'floor':
            return 'Add a floor level with gender designation within a building';
        case 'room':
            return 'Add a student room with designated occupancy capacity';
        case 'bed':
            return 'Add an individual bed unit inside a room';
        default:
            return 'Configure physical campus structure';
    }
});

const structureTabLabel = computed(() => {
    switch (structureTab.value) {
        case 'dorm':
            return 'Dormitory';
        case 'building':
            return 'Building';
        case 'floor':
            return 'Floor';
        case 'room':
            return 'Room';
        case 'bed':
            return 'Bed';
        default:
            return 'Structure';
    }
});

const dormForm = reactive({
    name: '',
    phone: '',
    email: '',
    address: '',
    description: '',
});

const buildingForm = reactive({
    dorm_id: '',
    name: '',
    total_floors: 4,
    description: '',
});

const floorForm = reactive({
    building_id: '',
    name: '',
    floor_number: 1,
    gender: 'mixed',
    description: '',
});

const roomForm = reactive({
    floor_id: '',
    room_number: '',
    capacity: 4,
    monthly_rent: '',
    auto_beds: true,
    description: '',
});

const bedForm = reactive({
    room_id: '',
    bed_number: '',
});

// Auto-fill floor name when floor number changes
watch(
    () => floorForm.floor_number,
    (val) => {
        if (val !== '' && val !== null && val !== undefined) {
            floorForm.name = `Floor ${val}`;
        }
    },
);

function switchStructureTab(tabId) {
    structureTab.value = tabId;
    structureError.value = '';

    if (tabId === 'building' && !buildingForm.dorm_id && dormsList.value.length) {
        buildingForm.dorm_id = dormsList.value[0].id;
    } else if (tabId === 'floor' && !floorForm.building_id && buildingsList.value.length) {
        floorForm.building_id = buildingsList.value[0].id;
    } else if (tabId === 'room' && !roomForm.floor_id && floorsList.value.length) {
        roomForm.floor_id = floorsList.value[0].id;
    } else if (tabId === 'bed' && !bedForm.room_id && roomsList.value.length) {
        bedForm.room_id = roomsList.value[0].id;
    }
}

function openStructureModal(tab = 'dorm', defaults = {}) {
    structureTab.value = tab;
    structureError.value = '';

    if (defaults.dorm_id) buildingForm.dorm_id = defaults.dorm_id;
    else if (!buildingForm.dorm_id && dormsList.value.length) buildingForm.dorm_id = dormsList.value[0].id;

    if (defaults.building_id) floorForm.building_id = defaults.building_id;
    else if (!floorForm.building_id && buildingsList.value.length) floorForm.building_id = buildingsList.value[0].id;

    if (defaults.floor_id) roomForm.floor_id = defaults.floor_id;
    else if (!roomForm.floor_id && floorsList.value.length) roomForm.floor_id = floorsList.value[0].id;

    if (defaults.room_id) {
        bedForm.room_id = defaults.room_id;
        const targetRoom = roomsList.value.find((x) => x.id === defaults.room_id);
        const nextNum = (targetRoom?.beds?.length || 0) + 1;
        bedForm.bed_number = String(nextNum);
    } else if (!bedForm.room_id && roomsList.value.length) {
        bedForm.room_id = roomsList.value[0].id;
    }

    showStructureModal.value = true;
}

async function submitStructure() {
    structureBusy.value = true;
    structureError.value = '';

    try {
        if (structureTab.value === 'dorm') {
            if (!dormForm.name.trim()) throw new Error('Dormitory name is required.');

            await api.post('/dorms', {
                name: dormForm.name.trim(),
                phone: dormForm.phone.trim() || null,
                email: dormForm.email.trim() || null,
                address: dormForm.address.trim() || null,
                description: dormForm.description.trim() || null,
            });

            toast.success('Dormitory created', `Dormitory "${dormForm.name}" has been created.`);
            dormForm.name = '';
            dormForm.phone = '';
            dormForm.email = '';
            dormForm.address = '';
            dormForm.description = '';
            showStructureModal.value = false;
            await load();
        } else if (structureTab.value === 'building') {
            if (!buildingForm.dorm_id) throw new Error('Please select a dormitory.');
            if (!buildingForm.name.trim()) throw new Error('Building name is required.');

            await api.post('/buildings', {
                dorm_id: buildingForm.dorm_id,
                name: buildingForm.name.trim(),
                total_floors: buildingForm.total_floors ? Number(buildingForm.total_floors) : null,
                description: buildingForm.description.trim() || null,
            });

            toast.success('Building created', `Building "${buildingForm.name}" has been created.`);
            buildingForm.name = '';
            buildingForm.description = '';
            showStructureModal.value = false;
            await load();
        } else if (structureTab.value === 'floor') {
            if (!floorForm.building_id) throw new Error('Please select a building.');
            if (!floorForm.name.trim()) throw new Error('Floor name is required.');
            if (floorForm.floor_number === '' || floorForm.floor_number === null) throw new Error('Floor number is required.');

            await api.post('/floors', {
                building_id: floorForm.building_id,
                name: floorForm.name.trim(),
                gender: floorForm.gender || 'mixed',
                floor_number: Number(floorForm.floor_number),
                description: floorForm.description.trim() || null,
            });

            toast.success('Floor created', `Floor "${floorForm.name}" has been created.`);
            floorForm.name = '';
            floorForm.description = '';
            showStructureModal.value = false;
            await load();
        } else if (structureTab.value === 'room') {
            if (!roomForm.floor_id) throw new Error('Please select a floor.');
            if (!roomForm.room_number.trim()) throw new Error('Room number is required.');
            const cap = Number(roomForm.capacity);
            if (!cap || cap < 1) throw new Error('Room capacity must be at least 1.');

            const createdRoom = await api.post('/rooms', {
                floor_id: roomForm.floor_id,
                room_number: roomForm.room_number.trim(),
                capacity: cap,
                monthly_rent: roomForm.monthly_rent ? Number(roomForm.monthly_rent) : null,
                description: roomForm.description.trim() || null,
            });

            if (roomForm.auto_beds && createdRoom?.id) {
                for (let i = 1; i <= cap; i++) {
                    try {
                        await api.post('/beds', {
                            room_id: createdRoom.id,
                            bed_number: String(i),
                        });
                    } catch (bedErr) {
                        console.error('Failed to auto-create bed', i, bedErr);
                    }
                }
            }

            toast.success('Room created', `Room "${roomForm.room_number}" ${roomForm.auto_beds ? `with ${cap} beds ` : ''}has been created.`);
            roomForm.room_number = '';
            roomForm.monthly_rent = '';
            roomForm.description = '';
            showStructureModal.value = false;
            await load();
        } else if (structureTab.value === 'bed') {
            if (!bedForm.room_id) throw new Error('Please select a room.');
            if (!bedForm.bed_number.trim()) throw new Error('Bed number is required.');

            await api.post('/beds', {
                room_id: bedForm.room_id,
                bed_number: bedForm.bed_number.trim(),
            });

            toast.success('Bed created', `Bed "${bedForm.bed_number}" has been created.`);
            bedForm.bed_number = '';
            showStructureModal.value = false;
            await load();
        }
    } catch (err) {
        structureError.value = err?.message || 'Failed to save structure item.';
        toast.fromError(err, 'Failed to save structure');
    } finally {
        structureBusy.value = false;
    }
}

async function deleteDorm(dorm) {
    if (!dorm) return;
    const ok = await confirm.ask({
        title: `Delete Dormitory "${dorm.name}"?`,
        message: 'This will delete this dormitory from the estate. This action cannot be undone.',
        confirmLabel: 'Delete dormitory',
        tone: 'danger',
    });
    if (!ok) return;

    structureActionBusy.value = true;
    try {
        await api.del(`/dorms/${dorm.id}`);
        toast.success('Dormitory deleted', `Dormitory "${dorm.name}" has been removed.`);
        await load();
    } catch (err) {
        toast.fromError(err, 'Could not delete dormitory');
    } finally {
        structureActionBusy.value = false;
    }
}

async function deleteBuilding(building) {
    if (!building) return;
    const ok = await confirm.ask({
        title: `Delete Building "${building.name}"?`,
        message: 'This will delete this building from the estate. This action cannot be undone.',
        confirmLabel: 'Delete building',
        tone: 'danger',
    });
    if (!ok) return;

    structureActionBusy.value = true;
    try {
        await api.del(`/buildings/${building.id}`);
        toast.success('Building deleted', `Building "${building.name}" has been removed.`);
        await load();
    } catch (err) {
        toast.fromError(err, 'Could not delete building');
    } finally {
        structureActionBusy.value = false;
    }
}

async function deleteFloor(floor) {
    if (!floor) return;
    const ok = await confirm.ask({
        title: `Delete Floor "${floor.name}"?`,
        message: 'This will delete this floor from the estate. This action cannot be undone.',
        confirmLabel: 'Delete floor',
        tone: 'danger',
    });
    if (!ok) return;

    structureActionBusy.value = true;
    try {
        await api.del(`/floors/${floor.id}`);
        toast.success('Floor deleted', `Floor "${floor.name}" has been removed.`);
        await load();
    } catch (err) {
        toast.fromError(err, 'Could not delete floor');
    } finally {
        structureActionBusy.value = false;
    }
}

async function deleteRoom(room) {
    if (!room) return;
    const ok = await confirm.ask({
        title: `Delete Room ${room.room_number}?`,
        message: 'This will remove the room and any empty beds inside it from the estate.',
        confirmLabel: 'Delete room',
        tone: 'danger',
    });
    if (!ok) return;

    roomBusy.value = true;
    try {
        await api.del(`/rooms/${room.id}`);
        toast.success('Room deleted', `Room ${room.room_number} has been deleted.`);
        readingRoom.value = null;
        await load();
    } catch (err) {
        toast.fromError(err, 'Could not delete room');
    } finally {
        roomBusy.value = false;
    }
}

async function deleteBed(bed) {
    if (!bed) return;
    const ok = await confirm.ask({
        title: `Delete Bed ${bed.bed_number}?`,
        message: `This will remove Bed ${bed.bed_number} in Room ${bed.room?.room_number || '?'} from the estate.`,
        confirmLabel: 'Delete bed',
        tone: 'danger',
    });
    if (!ok) return;

    bedBusy.value = true;
    try {
        await api.del(`/beds/${bed.id}`);
        toast.success('Bed deleted', `Bed ${bed.bed_number} has been deleted.`);
        readingBed.value = null;
        await load();
    } catch (err) {
        toast.fromError(err, 'Could not delete bed');
    } finally {
        bedBusy.value = false;
    }
}
</script>

