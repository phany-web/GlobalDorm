<template>
    <div class="space-y-6">
        <!-- 2026 Print Header (Only visible on paper / PDF export) -->
        <div class="hidden print:block mb-6 border-b border-slate-300 pb-4">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-black text-slate-900">GLOBAL DORMITORY</h1>
                    <p class="text-sm font-semibold text-slate-600">Official Dormitory Management & Financial Report</p>
                </div>
                <div class="text-right text-xs text-slate-500">
                    <p>Generated: {{ formatDateTime(new Date()) }}</p>
                    <p>Period: {{ periodLabel }}</p>
                    <p>Report Ref: DPR-{{ new Date().getTime().toString().slice(-6) }}</p>
                </div>
            </div>
        </div>

        <!-- Page Header -->
        <AppPageHeader
            title="Reports & Analytics"
            subtitle="Financial reviews, payments ledger, receivables, and dorm operations metrics"
            refresh
            :busy="loadingOverview"
            @refresh="refreshActiveTab"
        >
            <template #actions>
                <!-- Period Selector Dropdown -->
                <div class="relative flex items-center gap-1.5">
                    <div class="relative">
                        <select
                            v-model="period"
                            class="input select py-1.5 pl-8 pr-7 text-xs font-semibold rounded-xl bg-white dark:bg-ink-800 border-slate-200/80 dark:border-white/10 shadow-xs"
                            @change="onPeriodChange"
                        >
                            <option value="this_month">This Month</option>
                            <option value="last_month">Last Month</option>
                            <option value="this_quarter">This Quarter</option>
                            <option value="this_year">This Year</option>
                            <option value="today">Today</option>
                            <option value="this_week">This Week</option>
                            <option value="all">All Time</option>
                            <option value="custom">Custom Range...</option>
                        </select>
                        <Calendar class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-slate-400" />
                    </div>

                    <!-- Custom Date Range Inputs (if period === 'custom') -->
                    <div v-if="period === 'custom'" class="flex items-center gap-1.5 animate-fade">
                        <input
                            v-model="customStart"
                            type="date"
                            class="input py-1.5 px-2.5 text-xs font-medium rounded-xl bg-white dark:bg-ink-800 border-slate-200/80 dark:border-white/10"
                        />
                        <span class="text-xs text-slate-400">to</span>
                        <input
                            v-model="customEnd"
                            type="date"
                            class="input py-1.5 px-2.5 text-xs font-medium rounded-xl bg-white dark:bg-ink-800 border-slate-200/80 dark:border-white/10"
                        />
                        <button
                            type="button"
                            class="btn btn-primary btn-sm rounded-xl px-2.5 py-1.5 text-xs font-bold"
                            @click="applyCustomDate"
                        >
                            Apply
                        </button>
                    </div>
                </div>

                <!-- Export Menu Dropdown -->
                <div class="relative" ref="exportMenuRef">
                    <button
                        type="button"
                        class="btn btn-secondary btn-sm rounded-xl gap-1.5 shadow-xs"
                        :disabled="exporting"
                        @click="exportMenuOpen = !exportMenuOpen"
                    >
                        <Download class="h-3.5 w-3.5 text-slate-500" :class="{ 'animate-bounce': exporting }" />
                        <span class="font-semibold">Export</span>
                    </button>

                    <!-- Dropdown Content -->
                    <div
                        v-if="exportMenuOpen"
                        class="absolute right-0 top-full mt-1.5 z-40 w-56 rounded-2xl border border-slate-200/80 bg-white/95 p-1.5 shadow-xl backdrop-blur-md dark:border-white/10 dark:bg-ink-800/95 animate-fade"
                    >
                        <p class="px-2.5 py-1 text-[10px] font-bold tracking-wider text-slate-400 uppercase">
                            Spreadsheet (.xlsx)
                        </p>
                        <button
                            type="button"
                            class="flex w-full items-center gap-2 rounded-xl px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-white/5"
                            @click="triggerExport('payments', 'xlsx')"
                        >
                            <Receipt class="h-3.5 w-3.5 text-emerald-500" />
                            <span>Export Payments (Excel)</span>
                        </button>
                        <button
                            type="button"
                            class="flex w-full items-center gap-2 rounded-xl px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-white/5"
                            @click="triggerExport('bills', 'xlsx')"
                        >
                            <FileText class="h-3.5 w-3.5 text-sky-500" />
                            <span>Export Invoices & Debt (Excel)</span>
                        </button>
                        <button
                            type="button"
                            class="flex w-full items-center gap-2 rounded-xl px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-white/5"
                            @click="triggerExport('debtors', 'xlsx')"
                        >
                            <AlertTriangle class="h-3.5 w-3.5 text-rose-500" />
                            <span>Export Top Debtors (Excel)</span>
                        </button>

                        <div class="my-1 border-t border-slate-100 dark:border-white/5" />

                        <p class="px-2.5 py-1 text-[10px] font-bold tracking-wider text-slate-400 uppercase">
                            CSV Format (.csv)
                        </p>
                        <button
                            type="button"
                            class="flex w-full items-center gap-2 rounded-xl px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-white/5"
                            @click="triggerExport('payments', 'csv')"
                        >
                            <Receipt class="h-3.5 w-3.5 text-emerald-500" />
                            <span>Payments CSV (Khmer UTF-8)</span>
                        </button>
                        <button
                            type="button"
                            class="flex w-full items-center gap-2 rounded-xl px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-white/5"
                            @click="triggerExport('bills', 'csv')"
                        >
                            <FileText class="h-3.5 w-3.5 text-sky-500" />
                            <span>Invoices CSV</span>
                        </button>
                    </div>
                </div>

                <!-- Print Button -->
                <button
                    type="button"
                    class="btn btn-secondary btn-sm rounded-xl gap-1.5 shadow-xs"
                    @click="printReport"
                >
                    <Printer class="h-3.5 w-3.5 text-slate-500" />
                    <span class="font-semibold">Print</span>
                </button>
            </template>
        </AppPageHeader>

        <!-- KPI Summary Cards (4 Cards) -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <AppStat
                label="Total Revenue Collected"
                :value="money(kpis.total_collected)"
                :hint="`${money(kpis.total_collected, 'USD')} · ${money(kpis.total_collected, 'KHR')}`"
                :icon="TrendingUp"
                tone="bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300"
            >
                <template #footer>
                    <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                        <span>{{ number(kpis.payments_count) }} receipts processed</span>
                        <span class="font-semibold text-emerald-600 dark:text-emerald-400">100% Cleared</span>
                    </div>
                </template>
            </AppStat>

            <AppStat
                label="Collection Efficiency"
                :value="percent(kpis.collection_rate, 1)"
                :hint="`Billed: ${money(kpis.total_invoiced)}`"
                :icon="CheckCircle2"
                tone="bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-300"
            >
                <template #footer>
                    <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                        <span>Invoices: {{ number(kpis.bills_count) }}</span>
                        <span>Discounts: {{ money(kpis.total_discounts) }}</span>
                    </div>
                </template>
            </AppStat>

            <AppStat
                label="Outstanding Receivables"
                :value="money(kpis.total_outstanding)"
                :hint="`${money(kpis.total_outstanding, 'USD')} · ${money(kpis.total_outstanding, 'KHR')}`"
                :icon="AlertTriangle"
                tone="bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300"
            >
                <template #footer>
                    <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                        <span>{{ number(kpis.unpaid_bills_count) }} unpaid bills</span>
                        <span class="font-bold text-rose-600 dark:text-rose-400">Requires Follow-up</span>
                    </div>
                </template>
            </AppStat>

            <AppStat
                label="Dormitory Occupancy"
                :value="percent(occupancyStats.occupancy_rate, 1)"
                :hint="`${number(occupancyStats.occupied_beds)} of ${number(occupancyStats.total_beds)} beds occupied`"
                :icon="BedDouble"
                tone="bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-300"
            >
                <template #footer>
                    <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                        <span>{{ number(occupancyStats.available_beds) }} beds available</span>
                        <span>{{ number(occupancyStats.total_rooms) }} rooms</span>
                    </div>
                </template>
            </AppStat>
        </div>

        <!-- Navigation Tabs (Hidden in Print) -->
        <div class="flex items-center gap-1 overflow-x-auto border-b border-slate-200/80 pb-px dark:border-white/10 print:hidden">
            <button
                v-for="tab in tabs"
                :key="tab.id"
                type="button"
                class="group relative flex items-center gap-2 px-4 py-3 text-xs font-bold transition-colors whitespace-nowrap rounded-t-xl"
                :class="
                    activeTab === tab.id
                        ? 'text-brand-600 dark:text-brand-400 bg-brand-50/50 dark:bg-brand-500/10'
                        : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'
                "
                @click="switchTab(tab.id)"
            >
                <component :is="tab.icon" class="h-4 w-4" />
                <span>{{ tab.label }}</span>
                <!-- Active Indicator Bar -->
                <span
                    v-if="activeTab === tab.id"
                    class="absolute bottom-0 left-0 right-0 h-0.5 bg-gradient-to-r from-brand-600 to-violet-600"
                />
            </button>
        </div>

        <!-- TAB 1: Financial & Operations Overview -->
        <div v-show="activeTab === 'overview'" class="space-y-6 animate-fade">
            <!-- 12-Month Bar Chart & Category Breakdown -->
            <div class="grid gap-6 lg:grid-cols-3">
                <!-- 12-Month Invoiced vs Collected -->
                <div class="card card-body lg:col-span-2">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-sm font-bold tracking-tight text-slate-900 dark:text-white">
                                12-Month Financial Performance
                            </h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Billed revenue compared with cleared payments
                            </p>
                        </div>
                    </div>

                    <div v-if="loadingOverview" class="flex h-56 items-center justify-center">
                        <RefreshCw class="h-6 w-6 animate-spin text-brand-600" />
                    </div>
                    <div v-else>
                        <AppBarChart
                            :labels="monthlyLabels"
                            :series="monthlySeries"
                            :format="money"
                            :height="220"
                            empty-message="No monthly revenue recorded in this period."
                        />
                    </div>
                </div>

                <!-- Category Breakdown Progress Bars -->
                <div class="card card-body flex flex-col justify-between">
                    <div>
                        <h2 class="text-sm font-bold tracking-tight text-slate-900 dark:text-white">
                            Revenue by Billing Type
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Breakdown of income streams across the dorm
                        </p>

                        <div class="mt-5 space-y-3.5">
                            <div v-for="cat in categoryStreams" :key="cat.label" class="space-y-1.5">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="flex items-center gap-1.5 font-medium text-slate-700 dark:text-slate-300">
                                        <span class="h-2 w-2 rounded-full" :class="cat.dotColor" />
                                        {{ cat.label }}
                                    </span>
                                    <div class="text-right">
                                        <span class="font-bold text-slate-900 dark:text-white tabular-nums">
                                            {{ money(cat.amount) }}
                                        </span>
                                        <span class="ml-1 text-[11px] text-slate-400 tabular-nums">
                                            ({{ percent(cat.share, 1) }})
                                        </span>
                                    </div>
                                </div>
                                <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-white/5">
                                    <div
                                        class="h-full rounded-full transition-all duration-500"
                                        :class="cat.barColor"
                                        :style="{ width: `${Math.min(cat.share, 100)}%` }"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 border-t border-slate-100 pt-3 dark:border-white/5">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-semibold text-slate-500 dark:text-slate-400">Total Billed Category Sum</span>
                            <span class="text-sm font-extrabold text-slate-900 dark:text-white">
                                {{ money(overviewData?.category_breakdown?.total ?? 0) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Payment Methods & Top Outstanding Debtors -->
            <div class="grid gap-6 lg:grid-cols-3">
                <!-- Payment Methods Breakdown -->
                <div class="card card-body">
                    <h2 class="text-sm font-bold tracking-tight text-slate-900 dark:text-white">
                        Payment Methods Channel
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        How residents paid their invoices
                    </p>

                    <div class="mt-5">
                        <AppDonut
                            :segments="paymentMethodSegments"
                            :size="150"
                            :center-value="number(kpis.payments_count)"
                            center-label="RECEIPTS"
                            :format="money"
                            empty-message="No payments recorded in this period."
                        />
                    </div>
                </div>

                <!-- Top Outstanding Debtors Table -->
                <div class="card card-body lg:col-span-2">
                    <div class="mb-4 flex items-center justify-between">
                        <div>
                            <h2 class="text-sm font-bold tracking-tight text-slate-900 dark:text-white">
                                Priority Receivables (Top Debtors)
                            </h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Residents with highest overdue and unpaid balances
                            </p>
                        </div>
                        <button
                            type="button"
                            class="text-xs font-bold text-brand-600 hover:text-brand-700 dark:text-brand-400 flex items-center gap-1"
                            @click="switchTab('bills', { status: 'unpaid' })"
                        >
                            <span>View All Debtors</span>
                            <ArrowUpRight class="h-3.5 w-3.5" />
                        </button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-slate-100 dark:border-white/5 text-[11px] font-bold text-slate-400 uppercase">
                                    <th class="pb-2.5">Student / Resident</th>
                                    <th class="pb-2.5">Room</th>
                                    <th class="pb-2.5 text-center">Unpaid Invoices</th>
                                    <th class="pb-2.5 text-right">Total Debt</th>
                                    <th class="pb-2.5 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                                <tr
                                    v-for="debtor in overviewData?.students_summary?.top_debtors ?? []"
                                    :key="debtor.id"
                                    class="group hover:bg-slate-50/70 dark:hover:bg-white/[0.02]"
                                >
                                    <td class="py-2.5 font-medium text-slate-900 dark:text-white">
                                        <div class="flex items-center gap-2">
                                            <span class="font-mono text-[11px] font-bold text-slate-400">{{ debtor.student_code || debtor.student_id }}</span>
                                            <span class="font-bold">{{ debtor.name || debtor.full_name }}</span>
                                        </div>
                                    </td>
                                    <td class="py-2.5">
                                        <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-bold text-slate-700 dark:bg-white/10 dark:text-slate-300">
                                            Room {{ debtor.room || 'N/A' }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 text-center font-bold text-rose-600 dark:text-rose-400">
                                        {{ debtor.unpaid_bills_count || debtor.unpaid_count || 1 }} bill(s)
                                    </td>
                                    <td class="py-2.5 text-right font-extrabold text-rose-600 dark:text-rose-400 tabular-nums">
                                        {{ money(debtor.total_owed) }}
                                    </td>
                                    <td class="py-2.5 text-right">
                                        <button
                                            type="button"
                                            class="btn btn-ghost btn-sm py-1 px-2 text-xs font-semibold text-brand-600 hover:text-brand-700"
                                            @click="switchTab('bills', { search: debtor.name || debtor.full_name })"
                                        >
                                            Review
                                        </button>
                                    </td>
                                </tr>
                                <tr v-if="!overviewData?.students_summary?.top_debtors?.length">
                                    <td colspan="5" class="py-6 text-center text-xs text-slate-400">
                                        No outstanding debtors found for this period. Great job!
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 2: Payments Ledger (Detailed Transactions) -->
        <div v-show="activeTab === 'payments'" class="space-y-4 animate-fade">
            <!-- Filter Bar & Summary -->
            <div class="card card-body flex flex-wrap items-center justify-between gap-4">
                <div class="flex flex-wrap items-center gap-3 min-w-0 flex-1">
                    <!-- Search Input -->
                    <div class="relative w-full min-w-0 flex-1 max-w-sm sm:min-w-[240px]">
                        <Search class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-slate-400" />
                        <input
                            v-model="paymentSearch"
                            type="text"
                            placeholder="Search receipt #, student, room..."
                            class="input py-2 pl-9 pr-3 text-xs rounded-xl bg-white dark:bg-ink-800 border-slate-200/80 dark:border-white/10 w-full"
                            @input="debouncePaymentSearch"
                        />
                    </div>

                    <!-- Payment Method Filter -->
                    <select
                        v-model="paymentMethodFilter"
                        class="input select py-2 px-3 text-xs rounded-xl bg-white dark:bg-ink-800 border-slate-200/80 dark:border-white/10"
                        @change="fetchPayments(1)"
                    >
                        <option value="">All Payment Methods</option>
                        <option value="cash">Cash (សាច់ប្រាក់)</option>
                        <option value="khqr">Bakong KHQR</option>
                        <option value="bakong">Bakong App</option>
                        <option value="bank_transfer">Bank Transfer (ABA / ACLEDA / Wing)</option>
                        <option value="card">Credit / Debit Card</option>
                        <option value="other">Other</option>
                    </select>

                    <!-- Status Filter -->
                    <select
                        v-model="paymentStatusFilter"
                        class="input select py-2 px-3 text-xs rounded-xl bg-white dark:bg-ink-800 border-slate-200/80 dark:border-white/10"
                        @change="fetchPayments(1)"
                    >
                        <option value="">All Statuses</option>
                        <option value="completed">Completed</option>
                        <option value="pending">Pending</option>
                        <option value="failed">Failed</option>
                        <option value="refunded">Refunded</option>
                    </select>
                </div>

                <!-- Live Summary Pill -->
                <div class="flex items-center gap-3 rounded-xl bg-slate-100/80 px-3.5 py-2 text-xs font-semibold dark:bg-white/5">
                    <span class="text-slate-500 dark:text-slate-400">Total in View:</span>
                    <span class="text-sm font-extrabold text-emerald-600 dark:text-emerald-400 tabular-nums">
                        {{ money(paymentsSummary.total_amount) }}
                    </span>
                    <span class="text-[11px] text-slate-400">({{ number(paymentsSummary.count) }} receipts)</span>
                </div>
            </div>

            <!-- Payments Ledger Table -->
            <div class="card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-100 dark:border-white/5 bg-slate-50/70 dark:bg-white/[0.02] text-[11px] font-bold text-slate-400 uppercase">
                                <th class="py-3 px-4">Receipt / Ref #</th>
                                <th class="py-3 px-4">Date & Time</th>
                                <th class="py-3 px-4">Resident / Student</th>
                                <th class="py-3 px-4">Room</th>
                                <th class="py-3 px-4">Bill / Invoice #</th>
                                <th class="py-3 px-4">Method</th>
                                <th class="py-3 px-4 text-right">Amount (USD)</th>
                                <th class="py-3 px-4 text-right">Amount (KHR)</th>
                                <th class="py-3 px-4 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                            <tr
                                v-for="item in paymentsList"
                                :key="item.id"
                                class="hover:bg-slate-50/60 dark:hover:bg-white/[0.02] transition-colors"
                            >
                                <td class="py-3 px-4 font-mono font-bold text-brand-600 dark:text-brand-400">
                                    {{ item.payment_number || `PAY-${item.id}` }}
                                    <div v-if="item.reference_number" class="text-[10px] text-slate-400">
                                        Ref: {{ item.reference_number }}
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-slate-600 dark:text-slate-300">
                                    {{ formatDateTime(item.paid_at) }}
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-bold text-slate-900 dark:text-white">
                                        {{ item.payer?.name || 'Resident' }}
                                    </div>
                                    <div class="text-[10px] text-slate-400 font-mono">
                                        {{ item.payer?.student_code || item.payer?.email || '' }}
                                    </div>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-300">
                                        {{ item.payer?.room ? `Room ${item.payer.room}` : '—' }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 font-mono text-slate-500 dark:text-slate-400">
                                    {{ item.bill_number || (item.bill_id ? `INV-${item.bill_id}` : 'Direct Payment') }}
                                </td>
                                <td class="py-3 px-4">
                                    <span class="inline-flex items-center gap-1.5 rounded-lg px-2 py-0.5 text-[11px] font-semibold capitalize bg-slate-100 text-slate-700 dark:bg-white/10 dark:text-slate-300">
                                        <CreditCard class="h-3 w-3 text-slate-400" />
                                        {{ formatMethod(item.payment_method) }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-right font-black text-slate-900 dark:text-white tabular-nums">
                                    {{ money(item.amount, 'USD') }}
                                </td>
                                <td class="py-3 px-4 text-right font-medium text-slate-500 dark:text-slate-400 tabular-nums">
                                    {{ money(item.amount, 'KHR') }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <AppBadge :status="item.status || 'completed'" />
                                </td>
                            </tr>
                            <tr v-if="!paymentsList.length && !loadingPayments">
                                <td colspan="9" class="py-10 text-center text-xs text-slate-400">
                                    No payments match your filter criteria.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <AppPagination
                    v-if="paymentsPagination.total > 0"
                    :page="paymentsPagination.current_page"
                    :page-count="paymentsPagination.last_page"
                    :total="paymentsPagination.total"
                    :range="{ from: paymentsPagination.from, to: paymentsPagination.to }"
                    :per-page="paymentsPagination.per_page"
                    @update:page="fetchPayments"
                />
            </div>
        </div>

        <!-- TAB 3: Invoices & Receivables (Bills Ledger) -->
        <div v-show="activeTab === 'bills'" class="space-y-4 animate-fade">
            <!-- Filter Bar & Summary -->
            <div class="card card-body flex flex-wrap items-center justify-between gap-4">
                <div class="flex flex-wrap items-center gap-3 min-w-0 flex-1">
                    <!-- Search Input -->
                    <div class="relative w-full min-w-0 flex-1 max-w-sm sm:min-w-[240px]">
                        <Search class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-slate-400" />
                        <input
                            v-model="billSearch"
                            type="text"
                            placeholder="Search invoice #, student, room..."
                            class="input py-2 pl-9 pr-3 text-xs rounded-xl bg-white dark:bg-ink-800 border-slate-200/80 dark:border-white/10 w-full"
                            @input="debounceBillSearch"
                        />
                    </div>

                    <!-- Status Selector -->
                    <select
                        v-model="billStatusFilter"
                        class="input select py-2 px-3 text-xs rounded-xl bg-white dark:bg-ink-800 border-slate-200/80 dark:border-white/10"
                        @change="fetchBills(1)"
                    >
                        <option value="">All Statuses</option>
                        <option value="unpaid">Unpaid & Overdue Only</option>
                        <option value="partial">Partially Paid</option>
                        <option value="overdue">Overdue</option>
                        <option value="paid">Paid in Full</option>
                    </select>
                </div>

                <!-- Live Receivables Summary -->
                <div class="flex flex-wrap items-center gap-3 rounded-xl bg-slate-100/80 px-3.5 py-2 text-xs font-semibold dark:bg-white/5">
                    <div>
                        <span class="text-slate-400">Total Billed: </span>
                        <span class="font-bold text-slate-900 dark:text-white tabular-nums">{{ money(billsSummary.total_due) }}</span>
                    </div>
                    <span class="text-slate-300 dark:text-white/20">•</span>
                    <div>
                        <span class="text-slate-400">Collected: </span>
                        <span class="font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">{{ money(billsSummary.total_paid) }}</span>
                    </div>
                    <span class="text-slate-300 dark:text-white/20">•</span>
                    <div>
                        <span class="text-slate-400">Balance Due: </span>
                        <span class="font-black text-rose-600 dark:text-rose-400 tabular-nums">{{ money(billsSummary.total_remaining) }}</span>
                    </div>
                </div>
            </div>

            <!-- Invoices Table -->
            <div class="card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-100 dark:border-white/5 bg-slate-50/70 dark:bg-white/[0.02] text-[11px] font-bold text-slate-400 uppercase">
                                <th class="py-3 px-4">Invoice #</th>
                                <th class="py-3 px-4">Resident</th>
                                <th class="py-3 px-4">Room</th>
                                <th class="py-3 px-4">Billing Month</th>
                                <th class="py-3 px-4">Due Date</th>
                                <th class="py-3 px-4 text-right">Total Due</th>
                                <th class="py-3 px-4 text-right">Paid</th>
                                <th class="py-3 px-4 text-right">Balance Due</th>
                                <th class="py-3 px-4 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                            <tr
                                v-for="bill in billsList"
                                :key="bill.id"
                                class="hover:bg-slate-50/60 dark:hover:bg-white/[0.02] transition-colors"
                            >
                                <td class="py-3 px-4 font-mono font-bold text-brand-600 dark:text-brand-400">
                                    {{ bill.bill_number || `INV-${bill.id}` }}
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-bold text-slate-900 dark:text-white">
                                        {{ bill.student?.name || 'Student' }}
                                    </div>
                                    <div class="text-[10px] text-slate-400 font-mono">
                                        {{ bill.student?.student_code || '' }}
                                    </div>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700 dark:bg-white/10 dark:text-slate-300">
                                        {{ bill.student?.room ? `Room ${bill.student.room}` : '—' }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 font-medium text-slate-700 dark:text-slate-300">
                                    Month {{ bill.month }}/{{ bill.year }}
                                </td>
                                <td class="py-3 px-4">
                                    <span
                                        :class="
                                            isPastDue(bill.due_date, bill.status)
                                                ? 'font-bold text-rose-600 dark:text-rose-400'
                                                : 'text-slate-600 dark:text-slate-400'
                                        "
                                    >
                                        {{ formatDate(bill.due_date) }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-right font-bold text-slate-900 dark:text-white tabular-nums">
                                    {{ money(bill.total_due) }}
                                </td>
                                <td class="py-3 px-4 text-right font-medium text-emerald-600 dark:text-emerald-400 tabular-nums">
                                    {{ money(bill.amount_paid) }}
                                </td>
                                <td class="py-3 px-4 text-right font-black tabular-nums" :class="Number(bill.remaining_balance) > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-400'">
                                    {{ money(bill.remaining_balance) }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <AppBadge :status="bill.status" />
                                </td>
                            </tr>
                            <tr v-if="!billsList.length && !loadingBills">
                                <td colspan="9" class="py-10 text-center text-xs text-slate-400">
                                    No invoices match your selected filters.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <AppPagination
                    v-if="billsPagination.total > 0"
                    :page="billsPagination.current_page"
                    :page-count="billsPagination.last_page"
                    :total="billsPagination.total"
                    :range="{ from: billsPagination.from, to: billsPagination.to }"
                    :per-page="billsPagination.per_page"
                    @update:page="fetchBills"
                />
            </div>
        </div>

        <!-- TAB 4: Dorm Occupancy & Rooms (Capacity Map) -->
        <div v-show="activeTab === 'occupancy'" class="space-y-6 animate-fade">
            <!-- Capacity High Level Meters -->
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="card card-body p-4">
                    <p class="text-[11px] font-bold uppercase text-slate-400">Total Capacity</p>
                    <p class="mt-1 text-2xl font-black text-slate-900 dark:text-white tabular-nums">
                        {{ number(occupancyStats.total_beds) }} Beds
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        Across {{ number(occupancyStats.total_buildings) }} buildings & {{ number(occupancyStats.total_rooms) }} rooms
                    </p>
                </div>
                <div class="card card-body p-4">
                    <p class="text-[11px] font-bold uppercase text-emerald-600 dark:text-emerald-400">Occupied Beds</p>
                    <p class="mt-1 text-2xl font-black text-emerald-600 dark:text-emerald-400 tabular-nums">
                        {{ number(occupancyStats.occupied_beds) }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500">Active resident leases</p>
                </div>
                <div class="card card-body p-4">
                    <p class="text-[11px] font-bold uppercase text-sky-600 dark:text-sky-400">Available Beds</p>
                    <p class="mt-1 text-2xl font-black text-sky-600 dark:text-sky-400 tabular-nums">
                        {{ number(occupancyStats.available_beds) }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500">Ready for immediate move-in</p>
                </div>
                <div class="card card-body p-4">
                    <p class="text-[11px] font-bold uppercase text-amber-600 dark:text-amber-400">Under Maintenance</p>
                    <p class="mt-1 text-2xl font-black text-amber-600 dark:text-amber-400 tabular-nums">
                        {{ number(occupancyStats.maintenance_beds) }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500">Off-line for servicing</p>
                </div>
            </div>

            <!-- Building by Building Layout -->
            <div v-for="building in occupancyBuildings" :key="building.id" class="card card-body space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-white/5">
                    <div class="flex items-center gap-2">
                        <Building2 class="h-5 w-5 text-brand-600 dark:text-brand-400" />
                        <h2 class="text-base font-extrabold text-slate-900 dark:text-white">
                            {{ building.name }}
                        </h2>
                    </div>
                    <div class="flex items-center gap-4 text-xs font-semibold">
                        <span class="text-slate-500">Occupancy:</span>
                        <span class="rounded-lg bg-emerald-50 px-2.5 py-1 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                            {{ building.occupied_beds }} / {{ building.total_capacity }} Beds ({{ percent(building.occupancy_rate, 1) }})
                        </span>
                    </div>
                </div>

                <!-- Rooms Grid in Building -->
                <div class="grid gap-3 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4">
                    <div
                        v-for="room in building.rooms"
                        :key="room.id"
                        class="rounded-xl border border-slate-200/80 p-3 bg-white dark:border-white/10 dark:bg-white/[0.02] shadow-2xs hover:border-brand-500/40 transition-all"
                    >
                        <div class="flex items-start justify-between">
                            <div>
                                <p class="text-sm font-extrabold text-slate-900 dark:text-white">
                                    Room {{ room.room_number }}
                                </p>
                                <p class="text-[11px] text-slate-400 capitalize">
                                    {{ room.floor }} · {{ money(room.monthly_rent) }}/mo
                                </p>
                            </div>
                            <span
                                class="rounded-full px-2 py-0.5 text-[10px] font-bold"
                                :class="
                                    room.occupied >= room.capacity
                                        ? 'bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400'
                                        : room.occupied > 0
                                          ? 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400'
                                          : 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400'
                                "
                            >
                                {{ room.occupied }} / {{ room.capacity }}
                            </span>
                        </div>

                        <!-- Beds and Occupants list in room -->
                        <div class="mt-2.5 pt-2 border-t border-slate-100 dark:border-white/5 space-y-1">
                            <div
                                v-for="res in room.residents"
                                :key="res.bed_number"
                                class="flex items-center justify-between text-[11px]"
                            >
                                <span class="text-slate-500 font-mono">Bed {{ res.bed_number }}</span>
                                <span class="font-bold text-slate-800 dark:text-slate-200 truncate max-w-[120px]">
                                    {{ res.student_name }}
                                </span>
                            </div>
                            <div v-if="!room.residents?.length" class="text-[10px] font-semibold text-emerald-600 dark:text-emerald-400">
                                {{ room.capacity }} bed(s) available
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 5: Resident Demographics & Maintenance -->
        <div v-show="activeTab === 'demographics'" class="grid gap-6 lg:grid-cols-2 animate-fade">
            <!-- Resident Demographics -->
            <div class="card card-body space-y-4">
                <div class="flex items-center gap-2">
                    <Users class="h-5 w-5 text-brand-600 dark:text-brand-400" />
                    <h2 class="text-base font-extrabold text-slate-900 dark:text-white">
                        Resident Demographics
                    </h2>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Active student body composition across academic institutions
                </p>

                <!-- Gender Breakdown Cards -->
                <div class="grid grid-cols-3 gap-2 pt-2 sm:gap-3">
                    <div class="rounded-xl border border-slate-200/80 p-2 text-center sm:p-3 dark:border-white/10 bg-slate-50/50 dark:bg-white/[0.02]">
                        <p class="text-[10px] font-bold uppercase text-slate-400">Male</p>
                        <p class="text-lg font-black text-slate-900 dark:text-white tabular-nums">
                            {{ number(demographics.gender_distribution?.male ?? demographics.gender_distribution?.Male ?? 0) }}
                        </p>
                    </div>
                    <div class="rounded-xl border border-slate-200/80 p-2 text-center sm:p-3 dark:border-white/10 bg-slate-50/50 dark:bg-white/[0.02]">
                        <p class="text-[10px] font-bold uppercase text-slate-400">Female</p>
                        <p class="text-lg font-black text-slate-900 dark:text-white tabular-nums">
                            {{ number(demographics.gender_distribution?.female ?? demographics.gender_distribution?.Female ?? 0) }}
                        </p>
                    </div>
                    <div class="rounded-xl border border-slate-200/80 p-2 text-center sm:p-3 dark:border-white/10 bg-slate-50/50 dark:bg-white/[0.02]">
                        <p class="text-[10px] font-bold uppercase text-slate-400">Total Active</p>
                        <p class="text-lg font-black text-brand-600 dark:text-brand-400 tabular-nums">
                            {{ number(demographics.active_students ?? demographics.total_students ?? 0) }}
                        </p>
                    </div>
                </div>

                <!-- Top Universities Table -->
                <div class="pt-2">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">
                        Top Represented Universities
                    </h3>
                    <div class="space-y-2">
                        <div
                            v-for="uni in demographics.top_universities ?? []"
                            :key="uni.university"
                            class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2 text-xs dark:bg-white/[0.03]"
                        >
                            <span class="font-semibold text-slate-700 dark:text-slate-300">
                                {{ uni.university || 'Not Specified' }}
                            </span>
                            <span class="font-extrabold text-brand-600 dark:text-brand-400 tabular-nums">
                                {{ number(uni.count) }} residents
                            </span>
                        </div>
                        <p v-if="!demographics.top_universities?.length" class="text-xs text-slate-400">
                            No university records found.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Maintenance & Facility Operations -->
            <div class="card card-body space-y-4">
                <div class="flex items-center gap-2">
                    <Wrench class="h-5 w-5 text-amber-500" />
                    <h2 class="text-base font-extrabold text-slate-900 dark:text-white">
                        Maintenance & Facility Operations
                    </h2>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Repair requests, room servicing status, and issue resolution
                </p>

                <!-- Maintenance Cards -->
                <div class="grid grid-cols-3 gap-2 pt-2 sm:gap-3">
                    <div class="rounded-xl border border-amber-200/80 p-2 text-center sm:p-3 bg-amber-50/40 dark:border-amber-500/20 dark:bg-amber-500/10">
                        <p class="text-[10px] font-bold uppercase text-amber-600 dark:text-amber-400">Pending</p>
                        <p class="text-lg font-black text-amber-700 dark:text-amber-300 tabular-nums">
                            {{ number(maintenanceStats.submitted ?? maintenanceStats.pending ?? 0) }}
                        </p>
                    </div>
                    <div class="rounded-xl border border-sky-200/80 p-2 text-center sm:p-3 bg-sky-50/40 dark:border-sky-500/20 dark:bg-sky-500/10">
                        <p class="text-[10px] font-bold uppercase text-sky-600 dark:text-sky-400">In Progress</p>
                        <p class="text-lg font-black text-sky-700 dark:text-sky-300 tabular-nums">
                            {{ number(maintenanceStats.in_progress ?? 0) }}
                        </p>
                    </div>
                    <div class="rounded-xl border border-emerald-200/80 p-2 text-center sm:p-3 bg-emerald-50/40 dark:border-emerald-500/20 dark:bg-emerald-500/10">
                        <p class="text-[10px] font-bold uppercase text-emerald-600 dark:text-emerald-400">Resolved</p>
                        <p class="text-lg font-black text-emerald-700 dark:text-emerald-300 tabular-nums">
                            {{ number(maintenanceStats.resolved ?? maintenanceStats.completed ?? 0) }}
                        </p>
                    </div>
                </div>

                <!-- Resolution Progress Meter -->
                <div class="pt-4 border-t border-slate-100 dark:border-white/5 space-y-2">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-semibold text-slate-600 dark:text-slate-300">Overall Ticket Resolution Rate</span>
                        <span class="font-extrabold text-emerald-600 dark:text-emerald-400 tabular-nums">
                            {{ percent(maintenanceStats.resolution_rate ?? 100, 1) }}
                        </span>
                    </div>
                    <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-white/5">
                        <div
                            class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-teal-500 transition-all duration-500"
                            :style="{ width: `${maintenanceStats.resolution_rate ?? 100}%` }"
                        />
                    </div>
                    <p class="text-[11px] text-slate-400 pt-1">
                        Total tickets filed: {{ number(maintenanceStats.total_requests ?? 0) }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import {
    BarChart3,
    TrendingUp,
    Receipt,
    FileText,
    BedDouble,
    Users,
    Calendar,
    Download,
    Printer,
    Building2,
    Search,
    AlertTriangle,
    CheckCircle2,
    Wrench,
    ArrowUpRight,
    RefreshCw,
    CreditCard,
} from 'lucide-vue-next';

definePageMeta({
    middleware: ['auth', 'role:admin,super_admin'],
});

usePageTitle('Reports & Analytics');

const api = useApi();
const toast = useToast();
const { money, number, percent, formatDate, formatDateTime } = useFormat();

/*
|--------------------------------------------------------------------------
| State & Reactive Variables
|--------------------------------------------------------------------------
*/
const activeTab = ref('overview');
const period = ref('this_month');
const customStart = ref('');
const customEnd = ref('');
const exportMenuOpen = ref(false);
const exportMenuRef = ref(null);
const exporting = ref(false);

const tabs = [
    { id: 'overview', label: 'Financial Overview', icon: BarChart3 },
    { id: 'payments', label: 'Payments Ledger', icon: Receipt },
    { id: 'bills', label: 'Invoices & Receivables', icon: FileText },
    { id: 'occupancy', label: 'Dorm Occupancy', icon: BedDouble },
    { id: 'demographics', label: 'Demographics & Facility', icon: Users },
];

/*
|--------------------------------------------------------------------------
| Overview Data
|--------------------------------------------------------------------------
*/
const loadingOverview = ref(false);
const overviewData = ref(null);

async function fetchOverview() {
    loadingOverview.value = true;
    try {
        const params = { range: period.value };
        if (period.value === 'custom') {
            params.start_date = customStart.value;
            params.end_date = customEnd.value;
        }
        const res = await api.get('/reports/overview', { query: params });
        overviewData.value = res.data ?? res;
    } catch (err) {
        toast.fromError?.(err, 'Could not load overview report') || toast.error('Could not load report');
    } finally {
        loadingOverview.value = false;
    }
}

const kpis = computed(() => overviewData.value?.kpis || {});
const occupancyStats = computed(() => overviewData.value?.dorm_occupancy || {});
const demographics = computed(() => overviewData.value?.students_summary || {});
const maintenanceStats = computed(() => overviewData.value?.maintenance_summary || {});

// 12-Month Bar Chart Computeds
const monthlyLabels = computed(() => {
    return (overviewData.value?.monthly_trend || []).map((m) => m.label);
});

const monthlySeries = computed(() => {
    const trend = overviewData.value?.monthly_trend || [];
    return [
        {
            name: 'Billed',
            values: trend.map((m) => m.billed),
            tone: 'bg-brand-500/70 dark:bg-brand-500/60',
        },
        {
            name: 'Collected',
            values: trend.map((m) => m.collected),
            tone: 'bg-emerald-500',
        },
    ];
});

// Category Revenue Streams Breakdown
const categoryStreams = computed(() => {
    const cat = overviewData.value?.category_breakdown || {};
    const total = Number(cat.total) || 1;

    const items = [
        { label: 'Room Rent', amount: cat.rent || 0, dotColor: 'bg-brand-500', barColor: 'bg-brand-500' },
        { label: 'Utilities (Elec/Water)', amount: cat.utilities || 0, dotColor: 'bg-sky-500', barColor: 'bg-sky-500' },
        { label: 'High-speed Wi-Fi', amount: cat.wifi || 0, dotColor: 'bg-violet-500', barColor: 'bg-violet-500' },
        { label: 'Cleaning Service', amount: cat.cleaning || 0, dotColor: 'bg-emerald-500', barColor: 'bg-emerald-500' },
        { label: 'Maintenance & Repairs', amount: cat.maintenance || 0, dotColor: 'bg-amber-500', barColor: 'bg-amber-500' },
        { label: 'Security Deposits', amount: cat.deposit || 0, dotColor: 'bg-teal-500', barColor: 'bg-teal-500' },
        { label: 'Other Fees', amount: cat.other || 0, dotColor: 'bg-slate-400', barColor: 'bg-slate-400' },
    ];

    return items
        .filter((i) => i.amount > 0 || i.label === 'Room Rent')
        .map((i) => ({
            ...i,
            share: (i.amount / total) * 100,
        }));
});

// Payment Methods Donut Segments
const paymentMethodSegments = computed(() => {
    const methods = overviewData.value?.payment_methods || [];
    const colors = [
        'text-emerald-500',
        'text-sky-500',
        'text-violet-500',
        'text-amber-500',
        'text-teal-500',
        'text-rose-500',
    ];

    return methods.map((m, idx) => ({
        label: m.label || formatMethod(m.method),
        value: Number(m.amount) || 0,
        tone: colors[idx % colors.length],
    }));
});

/*
|--------------------------------------------------------------------------
| Payments Ledger State
|--------------------------------------------------------------------------
*/
const loadingPayments = ref(false);
const paymentsList = ref([]);
const paymentsSummary = ref({ total_amount: 0, count: 0 });
const paymentsPagination = ref({ current_page: 1, per_page: 20, total: 0, last_page: 1, from: 0, to: 0 });
const paymentSearch = ref('');
const paymentMethodFilter = ref('');
const paymentStatusFilter = ref('');
let paymentSearchTimeout = null;

async function fetchPayments(page = 1) {
    loadingPayments.value = true;
    try {
        const query = {
            page,
            range: period.value,
            search: paymentSearch.value || undefined,
            method: paymentMethodFilter.value || undefined,
            status: paymentStatusFilter.value || undefined,
        };
        if (period.value === 'custom') {
            query.start_date = customStart.value;
            query.end_date = customEnd.value;
        }

        const res = await api.get('/reports/payments', { query });
        const data = res.data ?? res;
        const pObj = data.payments || {};
        paymentsList.value = pObj.data || [];
        paymentsSummary.value = data.summary || { total_amount: 0, count: 0 };
        paymentsPagination.value = {
            current_page: pObj.current_page || 1,
            last_page: pObj.last_page || 1,
            total: pObj.total || 0,
            from: pObj.from || 0,
            to: pObj.to || 0,
            per_page: pObj.per_page || 20,
        };
    } catch (err) {
        toast.error('Failed to load payments');
    } finally {
        loadingPayments.value = false;
    }
}

function debouncePaymentSearch() {
    clearTimeout(paymentSearchTimeout);
    paymentSearchTimeout = setTimeout(() => {
        fetchPayments(1);
    }, 350);
}

/*
|--------------------------------------------------------------------------
| Invoices & Receivables (Bills) State
|--------------------------------------------------------------------------
*/
const loadingBills = ref(false);
const billsList = ref([]);
const billsSummary = ref({ total_due: 0, total_paid: 0, total_remaining: 0 });
const billsPagination = ref({ current_page: 1, per_page: 20, total: 0, last_page: 1, from: 0, to: 0 });
const billSearch = ref('');
const billStatusFilter = ref('');
let billSearchTimeout = null;

async function fetchBills(page = 1) {
    loadingBills.value = true;
    try {
        const query = {
            page,
            range: period.value,
            search: billSearch.value || undefined,
            status: billStatusFilter.value || undefined,
        };
        if (period.value === 'custom') {
            query.start_date = customStart.value;
            query.end_date = customEnd.value;
        }

        const res = await api.get('/reports/bills', { query });
        const data = res.data ?? res;
        const bObj = data.bills || {};
        billsList.value = bObj.data || [];
        billsSummary.value = data.summary || { total_due: 0, total_paid: 0, total_remaining: 0 };
        billsPagination.value = {
            current_page: bObj.current_page || 1,
            last_page: bObj.last_page || 1,
            total: bObj.total || 0,
            from: bObj.from || 0,
            to: bObj.to || 0,
            per_page: bObj.per_page || 20,
        };
    } catch (err) {
        toast.error('Failed to load invoices');
    } finally {
        loadingBills.value = false;
    }
}

function debounceBillSearch() {
    clearTimeout(billSearchTimeout);
    billSearchTimeout = setTimeout(() => {
        fetchBills(1);
    }, 350);
}

/*
|--------------------------------------------------------------------------
| Occupancy Map State
|--------------------------------------------------------------------------
*/
const loadingOccupancy = ref(false);
const occupancyBuildings = ref([]);

async function fetchOccupancy() {
    loadingOccupancy.value = true;
    try {
        const res = await api.get('/reports/occupancy');
        const data = res.data ?? res;
        occupancyBuildings.value = data.buildings || [];
    } catch (err) {
        toast.error('Failed to load occupancy data');
    } finally {
        loadingOccupancy.value = false;
    }
}

/*
|--------------------------------------------------------------------------
| Helper Functions & Tab Handlers
|--------------------------------------------------------------------------
*/
function onPeriodChange() {
    if (period.value !== 'custom') {
        refreshActiveTab();
    }
}

function applyCustomDate() {
    if (!customStart.value || !customEnd.value) {
        toast.error('Please select both start and end date');
        return;
    }
    refreshActiveTab();
}

function refreshActiveTab() {
    fetchOverview();
    if (activeTab.value === 'payments') fetchPayments(1);
    if (activeTab.value === 'bills') fetchBills(1);
    if (activeTab.value === 'occupancy') fetchOccupancy();
}

function switchTab(tabId, filters = {}) {
    activeTab.value = tabId;
    if (tabId === 'payments') {
        if (filters.search) paymentSearch.value = filters.search;
        fetchPayments(1);
    } else if (tabId === 'bills') {
        if (filters.status) billStatusFilter.value = filters.status;
        if (filters.search) billSearch.value = filters.search;
        fetchBills(1);
    } else if (tabId === 'occupancy' && !occupancyBuildings.value.length) {
        fetchOccupancy();
    }
}

const periodLabel = computed(() => {
    const map = {
        this_month: 'This Month',
        last_month: 'Last Month',
        this_quarter: 'This Quarter',
        this_year: 'This Year',
        today: 'Today',
        this_week: 'This Week',
        all: 'All Time',
        custom: `${customStart.value || 'Start'} to ${customEnd.value || 'End'}`,
    };
    return map[period.value] || period.value;
});

function formatMethod(method) {
    if (!method) return 'Cash';
    const clean = String(method).toLowerCase();
    if (clean === 'khqr') return 'Bakong KHQR';
    if (clean === 'bakong') return 'Bakong App';
    if (clean === 'aba') return 'ABA PayWay';
    if (clean === 'acleda') return 'ACLEDA Bank';
    if (clean === 'wing') return 'Wing Bank';
    if (clean === 'bank_transfer') return 'Bank Transfer';
    if (clean === 'card' || clean === 'credit_card') return 'Credit Card';
    return clean.replace(/_/g, ' ');
}

function isPastDue(dueDate, status) {
    if (status === 'paid') return false;
    if (!dueDate) return false;
    return new Date(dueDate) < new Date();
}

/*
|--------------------------------------------------------------------------
| Export & Print Actions
|--------------------------------------------------------------------------
*/
async function triggerExport(type, format) {
    exportMenuOpen.value = false;
    exporting.value = true;
    try {
        const query = new URLSearchParams({
            type,
            format,
            range: period.value,
            start_date: customStart.value || '',
            end_date: customEnd.value || '',
        });

        if (type === 'payments') {
            if (paymentMethodFilter.value) query.append('method', paymentMethodFilter.value);
            if (paymentStatusFilter.value) query.append('status', paymentStatusFilter.value);
            if (paymentSearch.value) query.append('search', paymentSearch.value);
        } else if (type === 'bills') {
            if (billStatusFilter.value) query.append('status', billStatusFilter.value);
            if (billSearch.value) query.append('search', billSearch.value);
        }

        const filename = `dormpay-${type}-report-${new Date().toISOString().slice(0, 10)}.${format}`;
        await api.download(`/reports/export?${query.toString()}`, filename);
        toast.success(`Export ready`, `Spreadsheet (${format.toUpperCase()}) has been downloaded.`);
    } catch (err) {
        toast.error('Export failed. Please try again.');
    } finally {
        exporting.value = false;
    }
}

function printReport() {
    window.print();
}

// Close export dropdown on click outside
function handleClickOutside(e) {
    if (exportMenuRef.value && !exportMenuRef.value.contains(e.target)) {
        exportMenuOpen.value = false;
    }
}

onMounted(() => {
    document.addEventListener('click', handleClickOutside);
    // Overview only. Every other tab asks for its own numbers the first time it
    // is opened (see `switchTab`), so a visitor who never leaves Overview never
    // pays for them - the occupancy tab used to be preloaded here for nothing.
    fetchOverview();
});

onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside);
    clearTimeout(paymentSearchTimeout);
    clearTimeout(billSearchTimeout);
});
</script>

<style scoped>
@media print {
    /* Hide top navigation, sidebar, filter inputs, buttons */
    :deep(aside),
    :deep(nav),
    :deep(header),
    button,
    select,
    input {
        display: none !important;
    }

    /* Expand cards cleanly across page */
    .card {
        box-shadow: none !important;
        border: 1px solid #e2e8f0 !important;
        break-inside: avoid;
    }
}
</style>
