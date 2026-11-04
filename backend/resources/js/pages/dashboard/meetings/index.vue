<template>
    <div>
        <AppPageHeader
            title="Meetings"
            :subtitle="auth.isAdmin ? 'Schedule meetings, verify attendance & protected location' : 'Your meetings and check-in status'"
            :currency="false"
            refresh
            :busy="loading"
            @refresh="load"
        >
            <template #actions>
                <button
                    type="button"
                    class="btn btn-secondary btn-sm shadow-xs border-emerald-500/30 text-emerald-700 hover:bg-emerald-50 dark:border-emerald-500/30 dark:text-emerald-300 dark:hover:bg-emerald-950/30"
                    @click="openScanner()"
                >
                    <Camera class="h-4 w-4 text-emerald-600 dark:text-emerald-400" />
                    ស្កេនវត្តមាន (Scan QR)
                </button>
                <button v-if="auth.isAdmin" type="button" class="btn btn-primary btn-sm" @click="openForm()">
                    <Plus class="h-4 w-4" /> New meeting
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
                    <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">Meetings could not be loaded</p>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ error }}</p>
                </div>
            </div>
            <button type="button" class="btn btn-primary btn-sm" @click="load">Try again</button>
        </div>

        <!-- Skeleton -->
        <div v-else-if="loading" class="space-y-3">
            <span v-for="i in 4" :key="i" class="skeleton block h-24 rounded-2xl" />
        </div>

        <template v-else>
            <!-- My QR card (student / attendee) -->
            <div class="card card-sheen p-5 mb-6 flex flex-wrap items-center justify-between gap-4 transition-all duration-300 hover:shadow-card-hover dark:hover:shadow-card-hover-dark">
                <div class="flex items-center gap-3.5">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-tr from-brand-600 to-indigo-600 text-white shadow-md shadow-brand-500/20">
                        <QrCode class="h-6 w-6" />
                    </span>
                    <div>
                        <div class="flex items-center gap-2">
                            <p class="text-sm font-bold text-slate-900 dark:text-white">My Live Check-in QR (កូដវត្តមានផ្ទាល់ខ្លួន)</p>
                            <span class="inline-flex items-center gap-1 rounded-full bg-teal-50 px-2.5 py-0.5 text-[10px] font-bold text-teal-700 dark:bg-teal-950/40 dark:text-teal-300">
                                <ShieldCheck class="h-3.5 w-3.5" /> Anti-Proxy GPS Lock
                            </span>
                        </div>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Captures your real-time verified location to prove physical attendance and blocks screenshot sharing</p>
                    </div>
                </div>
                <button type="button" class="btn btn-primary shadow-md shadow-brand-500/20" @click="showMyQr = true">
                    <QrCode class="h-4 w-4" />
                    <span>Open My Live QR</span>
                </button>
            </div>

            <!-- Stats (admin / leader) -->
            <div v-if="auth.isStaff" class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <AppStat label="Total"    :value="stats.total"    hint="All meetings"       :icon="CalendarDays"  tone="bg-brand-50 text-brand-600 dark:bg-brand-900/20 dark:text-brand-300" />
                <AppStat label="Open"     :value="stats.open"     hint="Check-in active"    :icon="CheckCircle"   tone="bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300" />
                <AppStat label="Protected" :value="stats.protected" hint="GPS Protected"   :icon="ShieldCheck"   tone="bg-teal-50 text-teal-600 dark:bg-teal-500/10 dark:text-teal-300" />
                <AppStat label="Upcoming" :value="stats.upcoming" hint="In the future"      :icon="Clock"         tone="bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-300" />
            </div>

            <!-- Meetings list -->
            <div class="space-y-3">
                <div
                    v-for="meeting in meetings"
                    :key="meeting.id"
                    class="card card-body cursor-pointer transition-all hover:shadow-md"
                    @click="openDetail(meeting)"
                >
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-sm font-bold text-slate-800 dark:text-white">{{ meeting.title }}</h3>
                                <AppBadge :tone="meeting.status === 'open' ? 'emerald' : 'slate'">{{ meeting.status }}</AppBadge>
                                <AppBadge v-if="meeting.audience !== 'all'" tone="sky">{{ meeting.audience }}</AppBadge>
                                <span
                                    v-if="meeting.require_location"
                                    class="inline-flex items-center gap-1 rounded-full border border-teal-200/80 bg-teal-50 px-2.5 py-0.5 text-[11px] font-semibold text-teal-700 dark:border-teal-800/40 dark:bg-teal-950/40 dark:text-teal-300"
                                >
                                    <ShieldCheck class="h-3.5 w-3.5 text-teal-600 dark:text-teal-400" />
                                    Protected Location ({{ meeting.radius_meters || 100 }}m)
                                </span>
                            </div>
                            <div class="mt-1.5 flex flex-wrap items-center gap-3 text-xs text-slate-500 dark:text-slate-400">
                                <span class="flex items-center gap-1"><CalendarDays class="h-3.5 w-3.5" />{{ fmtDate(meeting.scheduled_at) }}</span>
                                <span v-if="meeting.location" class="flex items-center gap-1"><MapPin class="h-3.5 w-3.5" />{{ meeting.location }}</span>
                                <span class="flex items-center gap-1"><User class="h-3.5 w-3.5" />{{ meeting.creator }}</span>
                            </div>
                            <p v-if="meeting.description" class="mt-1 text-xs text-slate-400 line-clamp-2">{{ meeting.description }}</p>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <button
                                v-if="auth.isStaff && meeting.status === 'open'"
                                type="button"
                                class="btn btn-secondary btn-xs text-emerald-600 hover:text-emerald-700 dark:text-emerald-400"
                                title="Open Camera Scanner for this meeting"
                                @click.stop="openScanner(meeting)"
                            >
                                <Camera class="h-3.5 w-3.5" /> ស្កេន (Scan)
                            </button>

                            <div v-if="meeting.my_attendance" class="shrink-0">
                                <AppBadge :tone="attendanceTone(meeting.my_attendance.status)">{{ meeting.my_attendance.status }}</AppBadge>
                            </div>
                            <div v-else-if="auth.isStudent && meeting.status === 'open'" class="shrink-0">
                                <AppBadge tone="amber">Not checked in</AppBadge>
                            </div>
                        </div>
                    </div>
                </div>

                <AppEmpty v-if="meetings.length === 0" message="No meetings scheduled yet" />
            </div>
        </template>
    </div>

    <!-- ── Detail modal ──────────────────────────────────────────────── -->
    <AppModal v-if="detailMeeting" :open="Boolean(detailMeeting)" :title="detailMeeting.title" size="lg" @close="detailMeeting = null">
        <div class="space-y-4">
            <div class="flex flex-wrap items-center gap-3 text-sm text-slate-600 dark:text-slate-300">
                <span class="flex items-center gap-1.5"><CalendarDays class="h-4 w-4 text-slate-400" />{{ fmtDate(detailMeeting.scheduled_at) }}</span>
                <span v-if="detailMeeting.location" class="flex items-center gap-1.5"><MapPin class="h-4 w-4 text-slate-400" />{{ detailMeeting.location }}</span>
                <AppBadge :tone="detailMeeting.status === 'open' ? 'emerald' : 'slate'">{{ detailMeeting.status }}</AppBadge>
            </div>
            <p v-if="detailMeeting.description" class="text-sm text-slate-500 dark:text-slate-400">{{ detailMeeting.description }}</p>

            <!-- Protected Location banner -->
            <div
                v-if="detailMeeting.require_location"
                class="rounded-2xl border border-teal-200/80 bg-teal-50/70 p-3.5 text-xs text-teal-900 dark:border-teal-800/40 dark:bg-teal-950/30 dark:text-teal-200"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="flex items-center gap-1.5 font-bold">
                        <ShieldCheck class="h-4 w-4 text-teal-600 dark:text-teal-400" />
                        Protected Location Enforced (ផ្ទៀងផ្ទាត់ទីតាំង)
                    </span>
                    <span class="rounded-full bg-teal-100 px-2.5 py-0.5 font-bold text-teal-800 dark:bg-teal-900/60 dark:text-teal-200">
                        Allowed Radius: {{ detailMeeting.radius_meters || 100 }}m
                    </span>
                </div>
                <p class="mt-1 text-[11px] text-teal-700 dark:text-teal-300">
                    Attendees and scanners must be within {{ detailMeeting.radius_meters || 100 }} meters of designated GPS coordinates
                    <span v-if="detailMeeting.latitude && detailMeeting.longitude">
                        ({{ detailMeeting.latitude.toFixed(6) }}, {{ detailMeeting.longitude.toFixed(6) }}).
                        <a
                            :href="`https://www.google.com/maps?q=${detailMeeting.latitude},${detailMeeting.longitude}`"
                            target="_blank"
                            class="ml-1 font-semibold underline hover:text-teal-950 dark:hover:text-white"
                        >
                            Open in Maps ↗
                        </a>
                    </span>
                </p>
            </div>

            <!-- Stats bar (staff) -->
            <div v-if="auth.isStaff && detailMeeting.stats" class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                <div v-for="(v, k) in detailMeeting.stats" :key="k" class="rounded-xl bg-slate-50 p-2 text-center dark:bg-white/5">
                    <p class="text-lg font-bold text-slate-800 dark:text-white">{{ v }}</p>
                    <p class="text-[10px] text-slate-400 capitalize">{{ k }}</p>
                </div>
            </div>

            <!-- QR check-in & Camera scanner trigger (staff) -->
            <div v-if="auth.isStaff" class="rounded-2xl border border-slate-200/80 bg-slate-50/80 p-4 dark:border-white/10 dark:bg-white/5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="icon-chip bg-emerald-50 text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-400">
                            <Camera class="h-5 w-5" />
                        </span>
                        <div>
                            <p class="text-sm font-bold text-slate-800 dark:text-white">Live Camera Attendance Scanner</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Scan student check-in QR codes with camera & location lock</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="btn btn-primary btn-sm shadow-xs"
                        :disabled="detailMeeting.status !== 'open'"
                        @click="openScanner(detailMeeting)"
                    >
                        <Camera class="h-4 w-4" /> Open Camera Scanner
                    </button>
                </div>

                <!-- Self check-in QR for students -->
                <div v-if="detailMeeting.check_in_url" class="mt-4 flex items-center gap-4 border-t border-slate-200/70 pt-3 dark:border-white/10">
                    <img
                        :src="`https://api.qrserver.com/v1/create-qr-code/?size=160x160&margin=2&data=${encodeURIComponent(detailMeeting.check_in_url)}`"
                        alt="Meeting QR code"
                        class="h-24 w-24 rounded-xl border border-slate-200 dark:border-white/10 bg-white p-1 shadow-xs"
                    />
                    <div class="text-xs text-slate-500">
                        <p class="font-semibold text-slate-700 dark:text-slate-300">Self Check-in Code</p>
                        <p class="mt-0.5">Students can scan this QR with their camera to mark their attendance.</p>
                    </div>
                </div>
            </div>

            <!-- Roster (staff) -->
            <div v-if="auth.isStaff && detailMeeting.roster">
                <div class="mb-2 flex items-center justify-between">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">Attendance Register</p>
                    <div class="flex gap-2">
                        <button v-if="detailMeeting.status === 'open'" type="button" class="btn btn-ghost btn-xs" @click="markAllAbsent">
                            Mark remaining absent
                        </button>
                        <!-- The file is fetched by the app, not by a new tab:
                             `window.open('/api/...')` travels without the token,
                             so the API turned it away and nothing arrived. -->
                        <button
                            type="button"
                            class="btn btn-ghost btn-xs"
                            :disabled="exporting"
                            @click="exportMeeting('xlsx')"
                        >
                            <RefreshCw v-if="exporting" class="h-3.5 w-3.5 animate-spin" />
                            <Download v-else class="h-3.5 w-3.5" />
                            {{ exporting ? 'Exporting…' : 'Export' }}
                        </button>
                    </div>
                </div>
                <!-- Five columns at 320px: the card scrolls sideways rather than
                     the page, and every name keeps its line. -->
                <div class="card card-sheen overflow-x-auto border border-slate-200/80 dark:border-white/10 shadow-sm">
                    <table class="table table-compact">
                        <thead>
                            <tr>
                                <th>Person</th>
                                <th>Status</th>
                                <th>Time</th>
                                <th>GPS Location</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="row in detailMeeting.roster" :key="row.user.id">
                                <td>
                                    <div class="flex items-center gap-2.5">
                                        <AppAvatar :name="row.user.name" :photo="row.user.photo" size="xs" />
                                        <div>
                                            <p class="text-xs font-semibold text-slate-800 dark:text-white">{{ row.user.name }}</p>
                                            <p class="text-[10px] font-medium capitalize text-slate-400">{{ row.user.role }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td><AppBadge :tone="attendanceTone(row.status)">{{ row.status }}</AppBadge></td>
                                <td class="text-xs text-slate-400 tabular-nums">{{ row.checked_in_at ? timeOnly(row.checked_in_at) : '—' }}</td>
                                <td class="text-xs">
                                    <span v-if="row.distance_meters !== null && row.distance_meters !== undefined" class="inline-flex items-center gap-1 font-semibold text-emerald-600 dark:text-emerald-400">
                                        <ShieldCheck class="h-3.5 w-3.5 text-emerald-500" />
                                        {{ row.distance_meters }}m away
                                    </span>
                                    <span v-else-if="row.method === 'manual'" class="text-slate-400">
                                        Manual
                                    </span>
                                    <span v-else class="text-slate-400">—</span>
                                </td>
                                <td>
                                    <select class="input input-sm py-1 text-xs w-28" :value="row.status" @change="updateAttendance(row.user.id, $event.target.value)">
                                        <option value="present">Present</option>
                                        <option value="late">Late</option>
                                        <option value="absent">Absent</option>
                                        <option value="excused">Excused</option>
                                    </select>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- My attendance (student) -->
            <div v-if="auth.isStudent && detailMeeting.my_attendance" class="rounded-2xl bg-slate-50 p-4 dark:bg-white/5">
                <p class="text-xs font-bold text-slate-600 dark:text-slate-300">Your attendance</p>
                <div class="mt-1 flex items-center gap-2">
                    <AppBadge :tone="attendanceTone(detailMeeting.my_attendance.status)">{{ detailMeeting.my_attendance.status }}</AppBadge>
                    <span v-if="detailMeeting.my_attendance.distance_meters !== null && detailMeeting.my_attendance.distance_meters !== undefined" class="text-xs text-emerald-600 dark:text-emerald-400 font-medium flex items-center gap-1">
                        <ShieldCheck class="h-3.5 w-3.5" /> Verified ({{ detailMeeting.my_attendance.distance_meters }}m from meeting location)
                    </span>
                </div>
                <p v-if="detailMeeting.my_attendance.checked_in_at" class="mt-1 text-xs text-slate-400">Checked in at {{ timeOnly(detailMeeting.my_attendance.checked_in_at) }}</p>
            </div>
        </div>
        <template #footer>
            <template v-if="auth.isAdmin">
                <button type="button" class="btn btn-ghost btn-sm" @click="openForm(detailMeeting)">Edit</button>
                <button type="button" class="btn btn-sm" :class="detailMeeting.status === 'open' ? 'btn-secondary' : 'btn-primary'" @click="toggleStatus">
                    {{ detailMeeting.status === 'open' ? 'Close check-in' : 'Reopen check-in' }}
                </button>
            </template>
            <button type="button" class="btn btn-ghost btn-sm ml-auto" @click="detailMeeting = null">Close</button>
        </template>
    </AppModal>

    <!-- ── Create / edit ─────────────────────────────────────────────── -->
    <AppModal v-if="showForm" :open="showForm" :title="editTarget ? 'Edit meeting' : 'New meeting'" size="lg" @close="showForm = false">
        <form id="meeting-form" class="space-y-4" @submit.prevent="saveMeeting">
            <div>
                <label class="label">Title *</label>
                <input v-model="form.title" type="text" class="input w-full" placeholder="e.g. Monthly Dormitory General Meeting" required />
            </div>
            <div>
                <label class="label">Date & time *</label>
                <input v-model="form.scheduled_at" type="datetime-local" class="input w-full" required />
            </div>
            <div>
                <label class="label">Location Name</label>
                <input v-model="form.location" type="text" class="input w-full" placeholder="e.g. Building A Hall / Room 101" />
            </div>
            <div>
                <label class="label">Audience</label>
                <select v-model="form.audience" class="input w-full">
                    <option value="all">Everyone</option>
                    <option value="students">Students only</option>
                    <option value="leaders">Leaders only</option>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="label">Late after (min)</label>
                    <input v-model.number="form.late_after" type="number" min="0" max="1440" class="input w-full" />
                </div>
                <div>
                    <label class="label">Closes after (min)</label>
                    <input v-model.number="form.closes_after" type="number" min="1" max="1440" class="input w-full" />
                </div>
            </div>

            <!-- ── Protected Location Configuration ────────────────────────── -->
            <div class="rounded-2xl border border-slate-200 bg-slate-50/80 p-4 dark:border-white/10 dark:bg-white/[0.03]">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <span class="icon-chip bg-teal-50 text-teal-600 dark:bg-teal-950/40 dark:text-teal-400">
                            <ShieldCheck class="h-5 w-5" />
                        </span>
                        <div>
                            <label for="require_loc_toggle" class="cursor-pointer text-sm font-bold text-slate-800 dark:text-white">
                                Protected Location (ទាមទារទីតាំង GPS)
                            </label>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Verify attendees & scanners are physically present within allowed radius
                            </p>
                        </div>
                    </div>
                    <input
                        id="require_loc_toggle"
                        v-model="form.require_location"
                        type="checkbox"
                        class="toggle toggle-primary"
                    />
                </div>

                <div v-if="form.require_location" class="mt-4 space-y-3 border-t border-slate-200/80 pt-3 dark:border-white/10">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">
                            Center GPS Coordinates (រយៈទទឹង & រយៈបណ្តោយ)
                        </span>
                        <button
                            type="button"
                            class="btn btn-ghost btn-xs text-brand-600 hover:text-brand-700 dark:text-brand-400 font-semibold"
                            :disabled="fetchingFormCoords"
                            @click="fillCurrentLocationForForm"
                        >
                            <LocateFixed class="h-3.5 w-3.5" :class="{ 'animate-spin': fetchingFormCoords }" />
                            {{ fetchingFormCoords ? 'Detecting GPS…' : '📍 Use My Current Location' }}
                        </button>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="label text-xs">Latitude (រយៈទទឹង) *</label>
                            <input
                                v-model.number="form.latitude"
                                type="number"
                                step="any"
                                placeholder="e.g. 11.55637"
                                class="input w-full text-xs"
                                :required="form.require_location"
                            />
                        </div>
                        <div>
                            <label class="label text-xs">Longitude (រយៈបណ្តោយ) *</label>
                            <input
                                v-model.number="form.longitude"
                                type="number"
                                step="any"
                                placeholder="e.g. 104.9282"
                                class="input w-full text-xs"
                                :required="form.require_location"
                            />
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between">
                            <label class="label text-xs">Allowed Radius: <span class="font-bold text-teal-600 dark:text-teal-400">{{ form.radius_meters || 100 }} meters</span></label>
                        </div>
                        <div class="flex items-center gap-2">
                            <input
                                v-model.number="form.radius_meters"
                                type="range"
                                min="20"
                                max="1000"
                                step="10"
                                class="range range-xs range-primary flex-1"
                            />
                            <input
                                v-model.number="form.radius_meters"
                                type="number"
                                min="10"
                                max="50000"
                                class="input input-sm w-20 text-xs text-center"
                            />
                        </div>
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            <button
                                v-for="r in [50, 100, 200, 500]"
                                :key="r"
                                type="button"
                                class="btn btn-xs"
                                :class="form.radius_meters === r ? 'btn-primary' : 'btn-ghost'"
                                @click="form.radius_meters = r"
                            >
                                {{ r }}m
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div>
                <label class="label">Description</label>
                <textarea v-model="form.description" rows="3" class="input w-full resize-none" placeholder="Add meeting agenda or notes…" />
            </div>
            <p v-if="formError" class="text-xs font-medium text-rose-600">{{ formError }}</p>
        </form>
        <template #footer>
            <button type="button" class="btn btn-secondary" @click="showForm = false">Cancel</button>
            <button type="submit" form="meeting-form" class="btn btn-primary" :disabled="saving">
                {{ saving ? 'Saving…' : (editTarget ? 'Save changes' : 'Create meeting') }}
            </button>
        </template>
    </AppModal>

    <!-- ── Live Camera QR Scanner Modal ───────────────────────────────── -->
    <AppModal
        v-if="showScanner"
        :open="showScanner"
        size="lg"
        title="Live Camera Scanner (ស្កេនវត្តមាន QR)"
        :subtitle="auth.isStaff ? 'Point camera at student QR code or meeting code to mark attendance' : 'Point camera at meeting QR code to mark your attendance'"
        @close="closeScanner"
    >
        <!-- Target Meeting Picker (staff) / Meeting Info (student) -->
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-slate-100 p-2.5 dark:bg-white/5">
            <div v-if="auth.isStaff" class="flex items-center gap-2">
                <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">Session:</span>
                <select
                    v-model="selectedScannerMeetingId"
                    class="input input-sm py-0.5 text-xs font-medium max-w-xs"
                    @change="onScannerMeetingChange"
                >
                    <option v-for="m in meetings" :key="m.id" :value="m.id">
                        {{ m.title }} ({{ m.status }})
                    </option>
                </select>
            </div>
            <div v-else class="flex items-center gap-2">
                <span class="text-xs font-bold text-slate-800 dark:text-white">
                    {{ currentScannerMeeting?.title || 'Attendance Check-in' }}
                </span>
            </div>

            <!-- GPS Zone pill -->
            <div v-if="currentScannerMeeting?.require_location" class="flex items-center gap-1.5 text-xs">
                <span
                    class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 font-bold shadow-xs transition-all"
                    :class="scannerInZone ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300'"
                >
                    <component :is="scannerInZone ? ShieldCheck : ShieldAlert" class="h-3.5 w-3.5" />
                    <span v-if="scannerDistance !== null">
                        {{ scannerInZone ? `In Zone (~${scannerDistance}m)` : `Outside Zone (~${scannerDistance}m / max ${currentScannerMeeting.radius_meters || 100}m)` }}
                    </span>
                    <span v-else-if="gettingLocation">Getting GPS…</span>
                    <span v-else>GPS Not Detected</span>
                </span>
            </div>
        </div>

        <!-- Camera Viewport Card -->
        <div class="relative overflow-hidden rounded-2xl bg-slate-950 shadow-2xl border border-slate-800">
            <!-- Video feed -->
            <video
                ref="scannerVideoEl"
                autoplay
                playsinline
                muted
                class="h-72 sm:h-80 w-full object-cover"
            />

            <!-- Hidden canvas for jsQR analysis -->
            <canvas ref="scannerCanvasEl" class="hidden" />

            <!-- Viewfinder Overlay -->
            <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center">
                <!-- Target Reticle Box -->
                <div class="relative h-52 w-52 sm:h-60 sm:w-60">
                    <!-- Corner Brackets -->
                    <div class="absolute -top-1 -left-1 h-6 w-6 border-t-4 border-l-4 border-emerald-400 rounded-tl-xl" />
                    <div class="absolute -top-1 -right-1 h-6 w-6 border-t-4 border-r-4 border-emerald-400 rounded-tr-xl" />
                    <div class="absolute -bottom-1 -left-1 h-6 w-6 border-b-4 border-l-4 border-emerald-400 rounded-bl-xl" />
                    <div class="absolute -bottom-1 -right-1 h-6 w-6 border-b-4 border-r-4 border-emerald-400 rounded-br-xl" />

                    <!-- Scanning Laser Beam -->
                    <div
                        v-if="scanning"
                        class="scanner-laser absolute left-2 right-2 h-0.5 bg-gradient-to-r from-transparent via-emerald-400 to-transparent shadow-[0_0_12px_#34d399]"
                    />
                </div>
                <p class="mt-3 text-[11px] font-medium tracking-wide text-white/90 drop-shadow">
                    {{ scanning ? 'Center QR code inside the viewfinder' : 'Processing attendance code…' }}
                </p>
            </div>

            <!-- Floating Top Right Tools -->
            <div class="absolute top-3 right-3 flex items-center gap-1 rounded-xl bg-black/60 p-1 backdrop-blur-md">
                <!-- Camera Switcher -->
                <button
                    v-if="cameras.length > 1"
                    type="button"
                    class="btn btn-ghost btn-xs text-white hover:bg-white/20"
                    title="Switch Camera (Front / Rear)"
                    @click="cycleCamera"
                >
                    <SwitchCamera class="h-4 w-4" />
                </button>
                <!-- Flashlight / Torch -->
                <button
                    v-if="torchSupported"
                    type="button"
                    class="btn btn-ghost btn-xs text-white hover:bg-white/20"
                    :class="{ 'text-amber-300': torchOn }"
                    title="Toggle Flashlight"
                    @click="toggleTorch"
                >
                    <Flashlight class="h-4 w-4" />
                </button>
                <!-- Sound Toggle -->
                <button
                    type="button"
                    class="btn btn-ghost btn-xs text-white hover:bg-white/20"
                    :title="soundEnabled ? 'Mute Beep' : 'Unmute Beep'"
                    @click="soundEnabled = !soundEnabled"
                >
                    <component :is="soundEnabled ? Volume2 : VolumeX" class="h-4 w-4" />
                </button>
            </div>

            <!-- Error fallback inside camera box -->
            <div v-if="cameraError" class="absolute inset-0 flex flex-col items-center justify-center bg-slate-950/95 p-6 text-center text-white">
                <CameraOff class="h-10 w-10 text-rose-400" />
                <p class="mt-2 text-sm font-bold">Camera Access Failed</p>
                <p class="mt-1 text-xs text-slate-300 max-w-sm">{{ cameraError }}</p>
                <div class="mt-4 flex gap-2">
                    <button type="button" class="btn btn-primary btn-sm" @click="startScannerCamera">
                        <RefreshCw class="h-4 w-4" /> Retry Camera
                    </button>
                    <button type="button" class="btn btn-secondary btn-sm" @click="showManualInput = true">
                        Manual Entry
                    </button>
                </div>
            </div>
        </div>

        <!-- Scan Result Card -->
        <div class="mt-3">
            <Transition
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="opacity-0 translate-y-1"
                leave-active-class="transition duration-150 ease-in"
                leave-to-class="opacity-0 translate-y-1"
            >
                <div
                    v-if="lastScanResult"
                    class="rounded-2xl p-3.5 border shadow-sm transition-all"
                    :class="lastScanResult.success ? 'border-emerald-200 bg-emerald-50/90 dark:border-emerald-800/60 dark:bg-emerald-950/40' : 'border-rose-200 bg-rose-50/90 dark:border-rose-800/60 dark:bg-rose-950/40'"
                >
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <AppAvatar
                                v-if="lastScanResult.person"
                                :name="lastScanResult.person.name"
                                :photo="lastScanResult.person.photo"
                                size="sm"
                            />
                            <span
                                v-else
                                class="icon-chip"
                                :class="lastScanResult.success ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700'"
                            >
                                <component :is="lastScanResult.success ? CheckCircle : AlertTriangle" class="h-5 w-5" />
                            </span>
                            <div>
                                <div class="flex items-center gap-2">
                                    <p class="text-sm font-bold text-slate-900 dark:text-white">
                                        {{ lastScanResult.person?.name || (lastScanResult.success ? 'Attendance Recorded' : 'Scan Blocked') }}
                                    </p>
                                    <AppBadge v-if="lastScanResult.status" :tone="attendanceTone(lastScanResult.status)">
                                        {{ lastScanResult.status }}
                                    </AppBadge>
                                </div>
                                <p class="text-xs text-slate-600 dark:text-slate-300">
                                    {{ lastScanResult.message }}
                                </p>
                                <p v-if="lastScanResult.distance_meters !== null && lastScanResult.distance_meters !== undefined" class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-300">
                                    📍 Verified Distance: {{ lastScanResult.distance_meters }}m
                                </p>
                            </div>
                        </div>
                        <button
                            v-if="!scanning"
                            type="button"
                            class="btn btn-primary btn-sm shrink-0"
                            @click="resumeScanning"
                        >
                            Scan Next
                        </button>
                    </div>
                </div>
            </Transition>
        </div>

        <!-- Scanner Options & Manual Input Toggle -->
        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-200/80 pt-3 dark:border-white/10">
            <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-300">
                <input v-model="continuousScan" type="checkbox" class="checkbox checkbox-xs checkbox-primary" />
                Continuous Mode (Auto-scans next attendee automatically)
            </label>
            <button
                type="button"
                class="text-xs font-medium text-brand-600 underline hover:text-brand-700 dark:text-brand-400"
                @click="showManualInput = !showManualInput"
            >
                {{ showManualInput ? 'Hide Manual Input' : 'Enter QR Code / Token Manually' }}
            </button>
        </div>

        <!-- Manual Code Entry Form -->
        <form v-if="showManualInput" class="mt-3 flex gap-2" @submit.prevent="submitManualCode">
            <input
                v-model="manualCode"
                type="text"
                placeholder="Paste or type check-in token or scan URL"
                class="input flex-1 text-xs"
                required
            />
            <button type="submit" class="btn btn-primary btn-sm" :disabled="submittingCode">
                {{ submittingCode ? 'Submitting…' : 'Check In' }}
            </button>
        </form>

        <template #footer>
            <div class="flex w-full items-center justify-between">
                <span class="text-xs text-slate-500 dark:text-slate-400">
                    GPS: {{ currentCoords ? `${currentCoords.latitude.toFixed(5)}, ${currentCoords.longitude.toFixed(5)} (±${currentCoords.accuracy}m)` : (gettingLocation ? 'Acquiring GPS…' : 'Not active') }}
                </span>
                <button type="button" class="btn btn-secondary btn-sm" @click="closeScanner">
                    Done / Close
                </button>
            </div>
        </template>
    </AppModal>

    <!-- ── Anti-Screenshot Protected My QR Modal ───────────────────────── -->
    <AppModal
        v-if="showMyQr"
        :open="showMyQr"
        size="md"
        title="My Live Check-in QR (កូដវត្តមានផ្ទាល់ខ្លួន)"
        subtitle="Single-use dynamic code with real-time GPS & anti-screenshot security"
        @close="closeMyQrModal"
    >
        <div class="flex flex-col items-center gap-4 py-3">
            <!-- Loading State -->
            <div v-if="loadingMyQr" class="flex flex-col items-center py-8 text-center space-y-3">
                <div class="relative h-16 w-16">
                    <div class="absolute inset-0 rounded-full border-4 border-brand-200 dark:border-brand-900/50" />
                    <div class="absolute inset-0 rounded-full border-4 border-brand-600 border-t-transparent animate-spin" />
                    <div class="absolute inset-0 flex items-center justify-center text-brand-600">
                        <MapPin class="h-6 w-6 animate-pulse" />
                    </div>
                </div>
                <div>
                    <p class="text-sm font-bold text-slate-800 dark:text-white">Acquiring GPS & Minting Code…</p>
                    <p class="text-xs text-slate-500">Checking physical presence in meeting zone</p>
                </div>
            </div>

            <!-- Error / Geolocation Blocked State -->
            <div v-else-if="myQrError" class="w-full rounded-2xl border border-rose-200 bg-rose-50/80 p-5 text-center dark:border-rose-800/40 dark:bg-rose-950/30">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-rose-100 text-rose-600 dark:bg-rose-900/50 dark:text-rose-400 mb-2">
                    <AlertTriangle class="h-6 w-6" />
                </div>
                <h3 class="text-sm font-bold text-rose-800 dark:text-rose-300">
                    QR Generation Blocked (មិនអាចបង្កើត QR បានទេ)
                </h3>
                <p class="mt-1 text-xs text-slate-600 dark:text-slate-300">
                    {{ myQrError }}
                </p>

                <div v-if="myQrDistance !== null" class="mt-3 rounded-xl bg-white/80 p-2 text-xs font-semibold text-rose-700 dark:bg-white/5 dark:text-rose-300">
                    📍 Current distance: {{ myQrDistance }}m from meeting point
                </div>

                <div class="mt-4 flex flex-col gap-2">
                    <button type="button" class="btn btn-primary btn-sm w-full" @click="refreshMyQr(false)">
                        <RefreshCw class="h-4 w-4" /> Allow GPS & Retry
                    </button>
                    <p class="text-[11px] text-slate-500">
                        * To prevent proxy attendance, QR codes cannot be screenshotted or generated from outside the meeting area.
                    </p>
                </div>
            </div>

            <!-- Approved Live QR Code -->
            <template v-else-if="myQr">
                <!-- Anti-screenshot Live Ticker Header -->
                <div class="w-full flex items-center justify-between rounded-xl bg-slate-100/80 px-3 py-1.5 dark:bg-white/5 text-xs">
                    <div class="flex items-center gap-1.5 font-bold text-emerald-600 dark:text-emerald-400">
                        <span class="relative flex h-2.5 w-2.5">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75" />
                            <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500" />
                        </span>
                        LIVE CODE
                    </div>
                    <span class="font-mono text-slate-600 dark:text-slate-300 tracking-wider">
                        {{ liveTimeString }}
                    </span>
                    <span class="font-bold text-brand-600 dark:text-brand-400">
                        {{ qrCountdown }}s left
                    </span>
                </div>

                <!-- QR Card with Visual Watermark -->
                <div class="rounded-3xl border-2 border-brand-500/30 p-4 bg-white shadow-xl dark:bg-slate-900 flex flex-col items-center">
                    <img
                        :src="`https://api.qrserver.com/v1/create-qr-code/?size=240x240&margin=2&data=${encodeURIComponent(myQr.url)}`"
                        alt="My dynamic QR code"
                        class="h-52 w-52 rounded-2xl block bg-white"
                    />

                    <!-- Security Watermark Strip (Positioned clearly below the QR code to keep 100% readability) -->
                    <div class="mt-3 w-full rounded-xl bg-slate-900/90 py-1.5 px-3 text-center text-[10px] font-bold tracking-wide text-white shadow-xs dark:bg-white/10">
                        🛡️ DO NOT SCREENSHOT · ONE-TIME USE
                    </div>
                </div>

                <!-- Progress countdown bar -->
                <div class="w-full space-y-1">
                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-white/10">
                        <div
                            class="h-full bg-gradient-to-r from-brand-500 to-emerald-500 transition-all duration-1000 ease-linear rounded-full"
                            :style="{ width: `${(qrCountdown / (myQr.expires_in || 60)) * 100}%` }"
                        />
                    </div>
                    <div class="flex items-center justify-between text-[11px] text-slate-400">
                        <span>Dynamic rotating token</span>
                        <span>Auto-refreshes in {{ qrCountdown }}s</span>
                    </div>
                </div>

                <!-- Student & Location details -->
                <div class="text-center space-y-1">
                    <p class="text-base font-extrabold text-slate-900 dark:text-white">{{ myQr.name }}</p>
                    <div class="flex flex-wrap items-center justify-center gap-1.5">
                        <span v-if="myQr.distance_meters !== null" class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-bold text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">
                            <ShieldCheck class="h-3 w-3" />
                            GPS Stamped: In Zone (~{{ myQr.distance_meters }}m)
                        </span>
                        <span v-else class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600 dark:bg-white/5 dark:text-slate-300">
                            <MapPin class="h-3 w-3" />
                            Live Generated
                        </span>
                    </div>
                </div>

                <div class="w-full flex items-center justify-between gap-2 border-t border-slate-100 pt-3 dark:border-white/5">
                    <button type="button" class="btn btn-ghost btn-xs text-slate-500" @click="closeMyQrModal">
                        Done
                    </button>
                    <button type="button" class="btn btn-primary btn-xs" @click="refreshMyQr(false)">
                        <RefreshCw class="h-3.5 w-3.5" /> Refresh Now
                    </button>
                </div>
            </template>
        </div>
    </AppModal>
</template>

<script setup>
import {
    AlertTriangle,
    CalendarDays,
    Camera,
    CameraOff,
    CheckCircle,
    Clock,
    Download,
    Flashlight,
    LocateFixed,
    Lock,
    MapPin,
    Plus,
    QrCode,
    RefreshCw,
    ShieldAlert,
    ShieldCheck,
    SwitchCamera,
    User,
    Volume2,
    VolumeX,
} from '@lucide/vue';
import jsQR from 'jsqr';
import { adminPath } from '~/utils/constants';

usePageTitle('Meetings');

const api     = useApi();
const auth    = useAuthStore();
const toast   = useToast();

// ── State ─────────────────────────────────────────────────────────────────
const meetings      = ref([]);
const loading       = ref(true);
const error         = ref(null);
const detailMeeting = ref(null);
const showForm      = ref(false);
const editTarget    = ref(null);
const saving        = ref(false);
const formError     = ref('');
const showMyQr      = ref(false);
const myQr          = ref(null);
const loadingMyQr   = ref(false);
const myQrError     = ref('');
const myQrDistance  = ref(null);
const qrCountdown   = ref(60);
const liveTimeString = ref('');
let qrTimerInterval = null;
let liveTimeInterval = null;

const form = reactive({
    title: '',
    scheduled_at: '',
    location: '',
    audience: 'all',
    late_after: 20,
    closes_after: 30,
    description: '',
    require_location: false,
    latitude: null,
    longitude: null,
    radius_meters: 100,
});

const fetchingFormCoords = ref(false);

// ── Camera Scanner State ──────────────────────────────────────────────────
const showScanner              = ref(false);
const scannerVideoEl           = ref(null);
const scannerCanvasEl          = ref(null);
const scanning                 = ref(false);
const selectedScannerMeetingId = ref(null);
const scannerStream            = ref(null);
const cameras                  = ref([]);
const currentCameraIndex       = ref(0);
const torchSupported           = ref(false);
const torchOn                  = ref(false);
const cameraError              = ref('');
const soundEnabled             = ref(true);
const continuousScan           = ref(true);
const lastScanResult           = ref(null);
const showManualInput          = ref(false);
const manualCode               = ref('');
const submittingCode           = ref(false);

// GPS State
const currentCoords      = ref(null);
const gettingLocation    = ref(false);
let locationWatcherId    = null;
let scanAnimFrameId      = null;
let lastScannedToken     = '';
let lastScannedTimestamp = 0;

// ── Stats ─────────────────────────────────────────────────────────────────
const stats = computed(() => ({
    total:     meetings.value.length,
    open:      meetings.value.filter((m) => m.status === 'open').length,
    protected: meetings.value.filter((m) => m.require_location).length,
    closed:    meetings.value.filter((m) => m.status === 'closed').length,
    upcoming:  meetings.value.filter((m) => new Date(m.scheduled_at) > new Date()).length,
}));

const currentScannerMeeting = computed(() => {
    return meetings.value.find((m) => m.id === selectedScannerMeetingId.value) || null;
});

const scannerDistance = computed(() => {
    const m = currentScannerMeeting.value;
    if (!m || !m.latitude || !m.longitude || !currentCoords.value) return null;
    return calculateDistanceMeters(
        currentCoords.value.latitude,
        currentCoords.value.longitude,
        m.latitude,
        m.longitude
    );
});

const scannerInZone = computed(() => {
    const m = currentScannerMeeting.value;
    if (!m || !m.require_location) return true;
    if (scannerDistance.value === null) return false;
    return scannerDistance.value <= (m.radius_meters || 100);
});

// ── Load ──────────────────────────────────────────────────────────────────
async function load() {
    loading.value = true;
    error.value = null;
    try {
        const data = await api.get('/meetings');
        meetings.value = Array.isArray(data) ? data : [];
    } catch (err) {
        error.value = apiErrorMessage(err);
    } finally {
        loading.value = false;
    }
}

// ── Detail ────────────────────────────────────────────────────────────────
async function openDetail(meeting) {
    try {
        detailMeeting.value = await api.get(`/meetings/${meeting.id}`);
    } catch (err) {
        toast.fromError(err, 'Could not load meeting details');
    }
}

// ── Form ──────────────────────────────────────────────────────────────────
function openForm(meeting = null) {
    editTarget.value = meeting;
    formError.value  = '';

    if (meeting) {
        Object.assign(form, {
            title:            meeting.title,
            scheduled_at:     meeting.scheduled_at?.replace(' ', 'T').slice(0, 16) ?? '',
            location:         meeting.location || '',
            audience:         meeting.audience || 'all',
            late_after:       meeting.late_after ?? 20,
            closes_after:     meeting.closes_after ?? 30,
            description:      meeting.description || '',
            require_location: Boolean(meeting.require_location),
            latitude:         meeting.latitude ?? null,
            longitude:        meeting.longitude ?? null,
            radius_meters:    meeting.radius_meters ?? 100,
        });
    } else {
        Object.assign(form, {
            title:            '',
            scheduled_at:     '',
            location:         '',
            audience:         'all',
            late_after:       20,
            closes_after:     30,
            description:      '',
            require_location: false,
            latitude:         null,
            longitude:        null,
            radius_meters:    100,
        });
    }

    detailMeeting.value = null;
    showForm.value = true;
}

async function fillCurrentLocationForForm() {
    fetchingFormCoords.value = true;
    try {
        const coords = await getBrowserCoords();
        form.latitude = Number(coords.latitude.toFixed(7));
        form.longitude = Number(coords.longitude.toFixed(7));
        form.require_location = true;
        toast.success(`GPS acquired: ${coords.latitude.toFixed(5)}, ${coords.longitude.toFixed(5)}`);
    } catch (err) {
        toast.error(err.message || 'Could not obtain GPS location');
    } finally {
        fetchingFormCoords.value = false;
    }
}

async function saveMeeting() {
    formError.value = '';
    if (!form.title.trim()) { formError.value = 'Title is required.'; return; }
    if (!form.scheduled_at) { formError.value = 'Date & time is required.'; return; }

    if (form.require_location && (!form.latitude || !form.longitude)) {
        formError.value = 'Please provide latitude and longitude or click "Use My Current Location".';
        return;
    }

    saving.value = true;
    try {
        const payload = {
            ...form,
            latitude: form.require_location ? form.latitude : null,
            longitude: form.require_location ? form.longitude : null,
            radius_meters: form.require_location ? (form.radius_meters || 100) : 100,
        };

        if (editTarget.value) {
            const updated = await api.put(`/meetings/${editTarget.value.id}`, payload);
            const idx = meetings.value.findIndex((m) => m.id === updated.id);
            if (idx >= 0) meetings.value[idx] = updated;
            toast.success('Meeting updated');
        } else {
            const created = await api.post('/meetings', payload);
            meetings.value.unshift(created);
            toast.success('Meeting created');
        }
        showForm.value = false;
    } catch (err) {
        formError.value = apiErrorMessage(err);
    } finally {
        saving.value = false;
    }
}

// ── Status toggle ─────────────────────────────────────────────────────────
async function toggleStatus() {
    const newStatus = detailMeeting.value.status === 'open' ? 'closed' : 'open';
    try {
        const updated = await api.put(`/meetings/${detailMeeting.value.id}/status`, { status: newStatus });
        detailMeeting.value = updated;
        const idx = meetings.value.findIndex((m) => m.id === updated.id);
        if (idx >= 0) meetings.value[idx] = updated;
        toast.success(`Check-in ${newStatus}`);
    } catch (err) {
        toast.fromError(err, 'Could not update status');
    }
}

// ── Attendance ────────────────────────────────────────────────────────────
async function updateAttendance(userId, status) {
    try {
        const updated = await api.put(`/meetings/${detailMeeting.value.id}/attendance/${userId}`, { status });
        detailMeeting.value = updated;
    } catch (err) {
        toast.fromError(err, 'Could not update attendance');
    }
}

async function markAllAbsent() {
    try {
        const res = await api.post(`/meetings/${detailMeeting.value.id}/mark-absent`);
        detailMeeting.value = res.meeting;
        toast.success(res.message || 'Marked absent');
    } catch (err) {
        toast.fromError(err, 'Could not mark absent');
    }
}

/*
| The register as a file.
|
| `window.open('/api/meetings/…/export')` used to open a tab that asked the API
| as a stranger - a navigation carries no token - so the tab printed
| "Unauthenticated." and the office never saw a spreadsheet. `api.download`
| makes the request the way every other call on the page does, and then hands
| the bytes to the browser with a name it can save.
*/
const exporting = ref(false);

async function exportMeeting(format = 'xlsx') {
    const meeting = detailMeeting.value;
    if (exporting.value || !meeting?.id) return;

    exporting.value = true;
    try {
        await api.download(`/meetings/${meeting.id}/export?format=${format}`, exportFilename(meeting, format));
        toast.success('The register is on its way', 'The attendance sheet has been downloaded.');
    } catch (err) {
        toast.fromError(err, 'The register could not be exported');
    } finally {
        exporting.value = false;
    }
}

/** 'Monthly meeting-2026-11-02.xlsx': the meeting's own name, minus what a file name cannot hold. */
function exportFilename(meeting, format) {
    const stem = String(meeting.title || 'meeting')
        .replace(/[\\/:*?"<>|]+/g, ' ')
        .replace(/\s+/g, ' ')
        .trim()
        .slice(0, 60);
    const day = String(meeting.scheduled_at || '').slice(0, 10);

    return `${stem || 'meeting'}${day ? `-${day}` : ''}.${format}`;
}

// ── Anti-Screenshot Protected My QR ───────────────────────────────────────
function startLiveTicker() {
    updateLiveTime();
    if (liveTimeInterval) clearInterval(liveTimeInterval);
    liveTimeInterval = setInterval(updateLiveTime, 1000);
}

function updateLiveTime() {
    const now = new Date();
    liveTimeString.value = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
}

function stopLiveTicker() {
    if (liveTimeInterval) {
        clearInterval(liveTimeInterval);
        liveTimeInterval = null;
    }
}

function startQrCountdown() {
    qrCountdown.value = myQr.value?.expires_in || 60;
    if (qrTimerInterval) clearInterval(qrTimerInterval);
    qrTimerInterval = setInterval(() => {
        if (qrCountdown.value > 1) {
            qrCountdown.value--;
        } else {
            // Auto refresh with fresh GPS
            stopQrCountdown();
            refreshMyQr(true);
        }
    }, 1000);
}

function stopQrCountdown() {
    if (qrTimerInterval) {
        clearInterval(qrTimerInterval);
        qrTimerInterval = null;
    }
}

async function loadMyQr() {
    loadingMyQr.value = true;
    myQrError.value = '';
    myQrDistance.value = null;

    let coords = null;
    try {
        coords = await getBrowserCoords();
    } catch (err) {
        console.warn('Student GPS acquisition warning:', err);
    }

    try {
        const payload = coords ? { latitude: coords.latitude, longitude: coords.longitude } : {};
        const res = await api.post('/meetings/my-code', payload);
        myQr.value = res;
        myQrDistance.value = res.distance_meters;
        startQrCountdown();
        startLiveTicker();
    } catch (err) {
        myQr.value = null;
        myQrError.value = apiErrorMessage(err);
        if (err?.response?._data?.distance) {
            myQrDistance.value = err.response._data.distance;
        }
    } finally {
        loadingMyQr.value = false;
    }
}

async function refreshMyQr(silent = false) {
    if (!silent) loadingMyQr.value = true;
    stopQrCountdown();
    myQrError.value = '';

    let coords = null;
    try {
        coords = await getBrowserCoords();
    } catch (err) {
        console.warn('Student GPS acquisition warning on refresh:', err);
    }

    try {
        const payload = coords ? { latitude: coords.latitude, longitude: coords.longitude } : {};
        const res = await api.post('/meetings/my-code', payload);
        myQr.value = res;
        myQrDistance.value = res.distance_meters;
        startQrCountdown();
        startLiveTicker();
        if (!silent) toast.success('QR Code updated with fresh GPS & timestamp');
    } catch (err) {
        myQrError.value = apiErrorMessage(err);
        if (err?.response?._data?.distance) {
            myQrDistance.value = err.response._data.distance;
        }
    } finally {
        loadingMyQr.value = false;
    }
}

function closeMyQrModal() {
    showMyQr.value = false;
    stopQrCountdown();
    stopLiveTicker();
}

watch(showMyQr, (v) => {
    if (v) {
        loadMyQr();
    } else {
        closeMyQrModal();
    }
});

// ── Camera Scanner Functions ──────────────────────────────────────────────
async function openScanner(meeting = null) {
    if (meeting) {
        selectedScannerMeetingId.value = meeting.id;
    } else if (meetings.value.length > 0) {
        const firstOpen = meetings.value.find((m) => m.status === 'open') || meetings.value[0];
        selectedScannerMeetingId.value = firstOpen.id;
    }

    lastScanResult.value = null;
    cameraError.value = '';
    showScanner.value = true;

    // Start location tracking for protection verification
    startLocationWatcher();

    // Give DOM a tick to render video element
    nextTick(() => {
        startScannerCamera();
    });
}

function onScannerMeetingChange() {
    lastScanResult.value = null;
}

async function startScannerCamera() {
    cameraError.value = '';
    stopCurrentStream();

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        cameraError.value = 'Camera API is not supported in this browser or context (requires HTTPS or localhost).';
        return;
    }

    try {
        let videoConstraint = { facingMode: { ideal: 'environment' } };
        if (cameras.value.length > 0 && cameras.value[currentCameraIndex.value]?.deviceId) {
            videoConstraint = { deviceId: { exact: cameras.value[currentCameraIndex.value].deviceId } };
        }

        const constraints = {
            video: videoConstraint,
            audio: false,
        };

        const stream = await navigator.mediaDevices.getUserMedia(constraints);
        scannerStream.value = stream;

        // Populate available cameras after permissions are granted
        try {
            const devices = await navigator.mediaDevices.enumerateDevices();
            const vInputs = devices.filter((d) => d.kind === 'videoinput');
            if (vInputs.length > 0) {
                cameras.value = vInputs;
            }
        } catch (_) {}

        if (scannerVideoEl.value) {
            scannerVideoEl.value.srcObject = stream;
            scannerVideoEl.value.setAttribute('playsinline', 'true');
            await scannerVideoEl.value.play();

            // Check torch / flashlight support
            const track = stream.getVideoTracks()[0];
            const caps = track?.getCapabilities ? track.getCapabilities() : {};
            torchSupported.value = Boolean(caps.torch);
            torchOn.value = false;

            // Start QR decoding loop
            scanning.value = true;
            scanLoop();
        }
    } catch (err) {
        console.error('Camera init error:', err);
        cameraError.value = err.name === 'NotAllowedError'
            ? 'Camera permission denied. Please allow camera access in your browser settings.'
            : (err.message || 'Unable to open camera stream.');
    }
}

function stopCurrentStream() {
    if (scanAnimFrameId) {
        cancelAnimationFrame(scanAnimFrameId);
        scanAnimFrameId = null;
    }
    if (scannerStream.value) {
        scannerStream.value.getTracks().forEach((track) => track.stop());
        scannerStream.value = null;
    }
    if (scannerVideoEl.value) {
        scannerVideoEl.value.srcObject = null;
    }
}

async function cycleCamera() {
    if (cameras.value.length < 2) return;
    currentCameraIndex.value = (currentCameraIndex.value + 1) % cameras.value.length;
    await startScannerCamera();
}

async function toggleTorch() {
    if (!scannerStream.value || !torchSupported.value) return;
    const track = scannerStream.value.getVideoTracks()[0];
    if (!track) return;
    try {
        const nextState = !torchOn.value;
        await track.applyConstraints({
            advanced: [{ torch: nextState }],
        });
        torchOn.value = nextState;
    } catch (err) {
        console.warn('Torch toggle failed:', err);
    }
}

let barcodeDetector = null;
if (typeof window !== 'undefined' && 'BarcodeDetector' in window) {
    try {
        barcodeDetector = new window.BarcodeDetector({ formats: ['qr_code'] });
    } catch (_) {
        barcodeDetector = null;
    }
}

let isDetecting = false;

async function scanLoop() {
    if (!showScanner.value) return;

    if (scanning.value && scannerVideoEl.value) {
        const video = scannerVideoEl.value;

        if (video.readyState >= 2 && video.videoWidth > 0 && video.videoHeight > 0 && !isDetecting) {
            isDetecting = true;
            try {
                let detectedData = null;

                // 1. Try hardware-accelerated BarcodeDetector if supported
                if (barcodeDetector) {
                    try {
                        const barcodes = await barcodeDetector.detect(video);
                        if (barcodes && barcodes.length > 0 && barcodes[0].rawValue) {
                            detectedData = barcodes[0].rawValue.trim();
                        }
                    } catch (_) {
                        // fallback to jsQR
                    }
                }

                // 2. Fallback to jsQR with canvas
                if (!detectedData && scannerCanvasEl.value) {
                    const canvas = scannerCanvasEl.value;
                    const ctx = canvas.getContext('2d', { willReadFrequently: true });

                    // Scale to max dimension 640 for rapid frame analysis
                    const maxDim = 640;
                    let targetW = video.videoWidth;
                    let targetH = video.videoHeight;
                    if (targetW > maxDim || targetH > maxDim) {
                        const scale = Math.min(maxDim / targetW, maxDim / targetH);
                        targetW = Math.round(targetW * scale);
                        targetH = Math.round(targetH * scale);
                    }

                    if (canvas.width !== targetW || canvas.height !== targetH) {
                        canvas.width = targetW;
                        canvas.height = targetH;
                    }

                    ctx.drawImage(video, 0, 0, targetW, targetH);
                    const imageData = ctx.getImageData(0, 0, targetW, targetH);
                    const decodeFn = typeof jsQR === 'function' ? jsQR : jsQR?.default;

                    if (decodeFn) {
                        const code = decodeFn(imageData.data, imageData.width, imageData.height, {
                            inversionAttempts: 'attemptBoth',
                        });
                        if (code && code.data) {
                            detectedData = code.data.trim();
                        }
                    }
                }

                if (detectedData) {
                    const now = Date.now();
                    if (detectedData !== lastScannedToken || now - lastScannedTimestamp > 2500) {
                        lastScannedToken = detectedData;
                        lastScannedTimestamp = now;
                        isDetecting = false;
                        handleScannedCode(detectedData);
                        return; // pause scanLoop until handleScannedCode resumes
                    }
                }
            } catch (loopErr) {
                console.warn('Scan frame warning:', loopErr);
            } finally {
                isDetecting = false;
            }
        }
    }

    scanAnimFrameId = requestAnimationFrame(scanLoop);
}

async function handleScannedCode(rawToken) {
    scanning.value = false;

    /*
     * A code may carry a URL rather than a token - the ones this app mints point
     * at /x7k2mq9/<scrambled check-in word>/<token> - so the token is the last
     * part of the path. The words in front of it are scrambled, which is why
     * nothing here matches them by name (see utils/route-codes.js).
     */
    const scanned = String(rawToken || '').trim();
    const wasCheckInLink =
        /\/checkin(\/|$)/i.test(scanned) || scanned.includes(adminPath('/checkin'));

    let token = scanned;
    if (token.startsWith('{') && token.endsWith('}')) {
        try {
            const parsed = JSON.parse(token);
            token = parsed.token || parsed.code || token;
        } catch (_) {}
    } else if (/^[a-z]+:\/\//i.test(token) || token.startsWith('/')) {
        const last = token.replace(/[?#].*$/, '').replace(/\/+$/, '').split('/').pop() || '';
        if (last) token = decodeURIComponent(last);
    }

    // Try to acquire fresh coordinates if meeting requires location and coordinates are missing
    let lat = currentCoords.value?.latitude ?? null;
    let lng = currentCoords.value?.longitude ?? null;

    const meeting = currentScannerMeeting.value;
    if (meeting?.require_location && (lat === null || lng === null) && navigator.geolocation) {
        try {
            const freshCoords = await getBrowserCoords();
            lat = freshCoords.latitude;
            lng = freshCoords.longitude;
            currentCoords.value = {
                latitude: lat,
                longitude: lng,
                accuracy: 0,
            };
        } catch (geoErr) {
            console.warn('GPS location fetch error:', geoErr);
        }
    }

    try {
        let res;
        // If user is a student, or if token starts with chk_ (meeting token), check in!
        if (auth.isStudent || token.startsWith('chk_') || wasCheckInLink) {
            res = await api.post('/meetings/check-in', {
                token,
                latitude: lat,
                longitude: lng,
            });
        } else {
            // Staff scanning student attendance QR
            try {
                res = await api.post('/meetings/scan', {
                    token,
                    meeting_id: selectedScannerMeetingId.value || undefined,
                    latitude: lat,
                    longitude: lng,
                });
            } catch (staffErr) {
                // If the QR was actually a meeting code or 404/403, fallback to check-in
                if (staffErr?.response?.status === 404 || staffErr?.response?.status === 403) {
                    res = await api.post('/meetings/check-in', {
                        token,
                        latitude: lat,
                        longitude: lng,
                    });
                } else {
                    throw staffErr;
                }
            }
        }

        playBeep(true);
        triggerHaptic(true);

        lastScanResult.value = {
            success: true,
            message: res.message,
            status: res.status,
            person: res.person || { name: auth.user?.name, role: auth.user?.role, photo: auth.user?.photo },
            distance_meters: res.distance_meters,
            meeting: res.meeting,
        };

        // If detail modal is open for this meeting, update roster live
        if (detailMeeting.value && res.meeting && detailMeeting.value.id === res.meeting.id) {
            detailMeeting.value = res.meeting;
        }

        // Update in meetings list
        if (res.meeting) {
            const idx = meetings.value.findIndex((m) => m.id === res.meeting.id);
            if (idx >= 0) meetings.value[idx] = res.meeting;
        }

        if (continuousScan.value) {
            setTimeout(resumeScanning, 1800);
        }
    } catch (err) {
        playBeep(false);
        triggerHaptic(false);
        lastScanResult.value = {
            success: false,
            message: apiErrorMessage(err),
            distance_meters: err?.response?._data?.distance,
        };

        if (continuousScan.value) {
            setTimeout(resumeScanning, 2500);
        }
    }
}

function resumeScanning() {
    lastScanResult.value = null;
    scanning.value = true;
    scanAnimFrameId = requestAnimationFrame(scanLoop);
}

async function submitManualCode() {
    if (!manualCode.value.trim()) return;
    submittingCode.value = true;
    try {
        await handleScannedCode(manualCode.value.trim());
        manualCode.value = '';
        showManualInput.value = false;
    } finally {
        submittingCode.value = false;
    }
}

function closeScanner() {
    stopCurrentStream();
    stopLocationWatcher();
    showScanner.value = false;
    scanning.value = false;
    torchOn.value = false;
}

// ── Geolocation Helpers ───────────────────────────────────────────────────
function getBrowserCoords() {
    return new Promise((resolve, reject) => {
        if (!navigator.geolocation) {
            reject(new Error('Geolocation is not supported by your browser.'));
            return;
        }
        navigator.geolocation.getCurrentPosition(
            (pos) => resolve({
                latitude: pos.coords.latitude,
                longitude: pos.coords.longitude,
                accuracy: Math.round(pos.coords.accuracy),
            }),
            (err) => reject(new Error(formatGeoError(err))),
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
        );
    });
}

function startLocationWatcher() {
    gettingLocation.value = true;
    if (!navigator.geolocation) {
        gettingLocation.value = false;
        return;
    }

    // Immediate first fetch
    navigator.geolocation.getCurrentPosition(
        (pos) => {
            currentCoords.value = {
                latitude: pos.coords.latitude,
                longitude: pos.coords.longitude,
                accuracy: Math.round(pos.coords.accuracy),
            };
            gettingLocation.value = false;
        },
        () => { gettingLocation.value = false; },
        { enableHighAccuracy: true, timeout: 8000 }
    );

    // Continuous watch
    locationWatcherId = navigator.geolocation.watchPosition(
        (pos) => {
            currentCoords.value = {
                latitude: pos.coords.latitude,
                longitude: pos.coords.longitude,
                accuracy: Math.round(pos.coords.accuracy),
            };
            gettingLocation.value = false;
        },
        () => { gettingLocation.value = false; },
        { enableHighAccuracy: true, maximumAge: 3000 }
    );
}

function stopLocationWatcher() {
    if (locationWatcherId !== null && navigator.geolocation) {
        navigator.geolocation.clearWatch(locationWatcherId);
        locationWatcherId = null;
    }
    gettingLocation.value = false;
}

function formatGeoError(err) {
    switch (err.code) {
        case 1: return 'Location permission was denied. Please allow GPS access in your browser settings.';
        case 2: return 'Location unavailable. Ensure GPS / Location service is turned on.';
        case 3: return 'Location request timed out. Please try again.';
        default: return err.message || 'Could not get location.';
    }
}

/** Haversine formula: returns meters between coordinates */
function calculateDistanceMeters(lat1, lon1, lat2, lon2) {
    const R = 6371000;
    const dLat = (lat2 - lat1) * Math.PI / 180;
    const dLon = (lon2 - lon1) * Math.PI / 180;
    const a =
        Math.sin(dLat / 2) * Math.sin(dLat / 2) +
        Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
        Math.sin(dLon / 2) * Math.sin(dLon / 2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    return Math.round(R * c);
}

// ── Audio & Haptic Feedback ───────────────────────────────────────────────
function playBeep(success = true) {
    if (!soundEnabled.value) return;
    try {
        const AudioContext = window.AudioContext || window.webkitAudioContext;
        if (!AudioContext) return;
        const ctx = new AudioContext();
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.connect(gain);
        gain.connect(ctx.destination);

        if (success) {
            osc.frequency.setValueAtTime(880, ctx.currentTime);
            osc.frequency.setValueAtTime(1320, ctx.currentTime + 0.08);
            gain.gain.setValueAtTime(0.25, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.22);
            osc.start();
            osc.stop(ctx.currentTime + 0.22);
        } else {
            osc.frequency.setValueAtTime(280, ctx.currentTime);
            osc.frequency.setValueAtTime(200, ctx.currentTime + 0.1);
            gain.gain.setValueAtTime(0.3, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.3);
            osc.start();
            osc.stop(ctx.currentTime + 0.3);
        }
    } catch { /* AudioContext might be muted by browser */ }
}

function triggerHaptic(success = true) {
    if ('vibrate' in navigator) {
        navigator.vibrate(success ? [60, 40, 60] : [150, 80, 150]);
    }
}

// ── Helpers ───────────────────────────────────────────────────────────────
function fmtDate(iso) {
    return new Date(iso).toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' });
}

function timeOnly(iso) {
    return new Date(iso).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
}

function attendanceTone(status) {
    return { present: 'emerald', late: 'amber', absent: 'rose', excused: 'sky' }[status] || 'slate';
}

onMounted(load);

onBeforeUnmount(() => {
    closeScanner();
    closeMyQrModal();
});
</script>

<style scoped>
@keyframes laserSweep {
    0% {
        top: 6%;
        opacity: 0.7;
    }
    50% {
        opacity: 1;
    }
    100% {
        top: 94%;
        opacity: 0.7;
    }
}

.scanner-laser {
    animation: laserSweep 2s ease-in-out infinite alternate;
}
</style>
