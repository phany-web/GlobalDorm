<template>

    <AppModal :open="open" :title="heading" :subtitle="period" size="lg" full-on-phone @close="close">

        <!-- Step Rail Indicator (Steps 1 to 3) -->

        <div v-if="step < 4" class="mb-5">

            <div class="flex items-center gap-1.5">

                <span

                    v-for="(label, index) in stepLabels"

                    :key="label"

                    class="h-1.5 flex-1 rounded-full transition-all duration-300"

                    :class="index + 1 <= step ? 'bg-brand-600 dark:bg-brand-500 shadow-xs' : 'bg-slate-200 dark:bg-white/10'"

                />

            </div>

            <div class="mt-2.5 flex items-center justify-between gap-3">

                <div class="flex min-w-0 items-center gap-2">

                    <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-brand-100 text-[10px] font-bold text-brand-700 dark:bg-brand-500/20 dark:text-brand-300">

                        {{ step }}

                    </span>

                    <p class="min-w-0 truncate text-sm font-bold text-slate-800 dark:text-slate-100">{{ stepLabels[step - 1] }}</p>

                </div>

                <p class="shrink-0 text-xs font-semibold whitespace-nowrap text-slate-400">Step {{ step }} of 3</p>

            </div>

        </div>

        <!-- STEP 1: Amount & Currency ----------------------------------------->

        <section v-if="step === 1" class="space-y-5 animate-fade-in">

            <!-- Balance Card -->

            <div class="card card-sheen relative overflow-hidden rounded-2xl border-0 bg-gradient-to-br from-brand-600 via-brand-700 to-violet-800 p-4 text-white shadow-xl sm:p-5">

                <div class="pointer-events-none absolute -right-6 -top-6 h-28 w-28 rounded-full bg-white/20 blur-xl" />

                <div class="flex items-start justify-between gap-3">

                    <div>

                        <p class="text-[11px] font-bold tracking-wider text-brand-100 uppercase">Remaining Balance</p>

                        <p class="mt-1 text-3xl font-black tracking-tight tabular-nums">{{ money(maxUsd) }}</p>

                        <p class="mt-0.5 text-xs text-brand-100/90 font-medium">{{ moneyBoth(maxUsd) }}</p>

                    </div>

                    <span class="rounded-xl bg-white/15 px-3 py-1 text-xs font-bold text-white backdrop-blur-sm">

                        {{ currency }}

                    </span>

                </div>

                <div v-if="bill" class="mt-3.5 flex flex-wrap items-center gap-2 pt-2.5 border-t border-white/10 text-[11px] text-white/90">

                    <span class="font-mono font-bold">{{ bill.bill_number }}</span>

                    <span v-if="period">· {{ period }}</span>

                    <span v-if="studentName">· {{ studentName }}</span>

                </div>

            </div>

            <!-- Currency Selector & Amount -->

            <div class="space-y-3">

                <div class="flex items-center justify-between gap-3">

                    <label class="label mb-0" for="pay-amount">Amount to Pay</label>

                    <div class="inline-flex rounded-xl bg-slate-100 p-1 dark:bg-white/10">

                        <button

                            v-for="option in ['USD', 'KHR']"

                            :key="option"

                            type="button"

                            class="min-h-8 rounded-lg px-3.5 py-1.5 text-xs font-bold transition-all"

                            :class="

                                currency === option

                                    ? 'bg-white text-brand-600 shadow-sm dark:bg-slate-900 dark:text-brand-300'

                                    : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-white'

                            "

                            @click="setCurrency(option)"

                        >

                            {{ option }}

                        </button>

                    </div>

                </div>

                <div class="relative">

                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-base font-bold text-slate-400">

                        {{ currency === 'KHR' ? '៛' : '$' }}

                    </span>

                    <input

                        id="pay-amount"

                        v-model="amount"

                        class="input input-lg pl-9 text-left text-xl font-black tabular-nums tracking-tight"

                        :class="amountError ? 'border-rose-400 focus:border-rose-500 ring-rose-500/10' : ''"

                        type="number"

                        inputmode="decimal"

                        min="0"

                        :step="currency === 'KHR' ? 100 : 0.01"

                        placeholder="0.00"

                    />

                </div>

                <!-- Fast Presets -->

                <div class="flex flex-wrap items-center gap-2 pt-1">

                    <button

                        type="button"

                        class="btn btn-secondary btn-xs font-semibold"

                        @click="prefill"

                    >

                        Full Balance ({{ currency === 'KHR' ? money(usdToKhr(maxUsd), 'KHR') : money(maxUsd, 'USD') }})

                    </button>

                    <button

                        v-if="maxUsd > 1"

                        type="button"

                        class="btn btn-secondary btn-xs font-semibold"

                        @click="setFraction(0.5)"

                    >

                        50% Split

                    </button>

                    <span class="ml-auto text-[11px] text-slate-400 font-medium">

                        {{ moneyBoth(amountUsd) }}

                    </span>

                </div>

                <p v-if="amountError" class="mt-1 text-xs font-medium text-rose-600 flex items-center gap-1.5">

                    <CircleAlert class="h-3.5 w-3.5 shrink-0" />

                    <span>{{ amountError }}</span>

                </p>

                <p v-else class="text-[11px] text-slate-400">

                    Official rate: 1 USD = {{ number(khrRate) }} KHR

                </p>

            </div>

        </section>

        <!-- STEP 2: Payment Method (Only Bakong KHQR & Cash) ------------------>

        <section v-else-if="step === 2" class="space-y-4 animate-fade-in">

            <div>

                <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Select Payment Method</p>

                <p class="mt-0.5 text-xs text-slate-400">
                    {{ canUseCash ? 'Choose between digital NBC Bakong KHQR or in-person cash payment.' : 'Pay digitally with NBC Bakong KHQR.' }}
                </p>

            </div>

            <div class="grid gap-3" :class="canUseCash ? 'sm:grid-cols-2' : 'grid-cols-1'">

                <!-- Option 1: Bakong KHQR -->

                <div

                    class="relative flex cursor-pointer flex-col justify-between rounded-2xl border p-4.5 transition-all duration-200"

                    :class="

                        method === 'aba'

                            ? 'border-brand-500 bg-brand-50/50 shadow-md ring-2 ring-brand-500/20 dark:border-brand-400 dark:bg-brand-500/10'

                            : 'border-slate-200 bg-white hover:border-slate-300 dark:border-white/10 dark:bg-slate-900/60'

                    "

                    @click="chooseMethod('aba')"

                >

                    <div>

                        <div class="flex items-center justify-between gap-2">

                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-[#E12328] to-[#C7171C] text-white font-black text-xs shadow-xs">

                                KH

                            </span>

                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[10px] font-bold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">

                                Recommended

                            </span>

                        </div>

                        <h4 class="mt-3 text-sm font-bold text-slate-900 dark:text-white">Bakong KHQR</h4>

                        <p class="mt-1 text-xs leading-relaxed text-slate-500 dark:text-slate-400">

                            Scan and pay with Bakong, ABA, Wing, ACLEDA, Sathapana, or any KHQR banking app.

                        </p>

                    </div>

                    <div class="mt-4 flex items-center justify-between border-t border-slate-100/80 pt-3 dark:border-white/5">

                        <span class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">Zero fee · Instant auto check</span>

                        <div

                            class="flex h-5 w-5 items-center justify-center rounded-full border transition-all"

                            :class="

                                method === 'aba'

                                    ? 'border-brand-600 bg-brand-600 text-white dark:border-brand-500 dark:bg-brand-500'

                                    : 'border-slate-300 dark:border-slate-600'

                            "

                        >

                            <Check v-if="method === 'aba'" class="h-3 w-3 stroke-[3]" />

                        </div>

                    </div>

                </div>

                <!-- Option 2: Cash Payment (Admin & Super Admin only) -->

                <div

                    v-if="canUseCash"

                    class="relative flex cursor-pointer flex-col justify-between rounded-2xl border p-4.5 transition-all duration-200"

                    :class="

                        method === 'cash'

                            ? 'border-brand-500 bg-brand-50/50 shadow-md ring-2 ring-brand-500/20 dark:border-brand-400 dark:bg-brand-500/10'

                            : 'border-slate-200 bg-white hover:border-slate-300 dark:border-white/10 dark:bg-slate-900/60'

                    "

                    @click="chooseMethod('cash')"

                >

                    <div>

                        <div class="flex items-center justify-between gap-2">

                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">

                                <Banknote class="h-5 w-5" />

                            </span>

                            <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-bold text-slate-600 dark:bg-white/10 dark:text-slate-300">

                                In Person

                            </span>

                        </div>

                        <h4 class="mt-3 text-sm font-bold text-slate-900 dark:text-white">Cash Payment</h4>

                        <p class="mt-1 text-xs leading-relaxed text-slate-500 dark:text-slate-400">

                            Pay in cash directly at the dormitory administration office or cashier reception.

                        </p>

                    </div>

                    <div class="mt-4 flex items-center justify-between border-t border-slate-100/80 pt-3 dark:border-white/5">

                        <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Office receipt</span>

                        <div

                            class="flex h-5 w-5 items-center justify-center rounded-full border transition-all"

                            :class="

                                method === 'cash'

                                    ? 'border-brand-600 bg-brand-600 text-white dark:border-brand-500 dark:bg-brand-500'

                                    : 'border-slate-300 dark:border-slate-600'

                            "

                        >

                            <Check v-if="method === 'cash'" class="h-3 w-3 stroke-[3]" />

                        </div>

                    </div>

                </div>

            </div>

            <!-- Payment Summary Preview -->

            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-100 bg-slate-50/70 p-3.5 text-xs dark:border-white/5 dark:bg-white/5">

                <span class="font-medium text-slate-500 dark:text-slate-400">Payment Amount:</span>

                <span class="text-sm font-extrabold text-slate-900 dark:text-white tabular-nums">

                    {{ currency === 'KHR' ? money(amountNumber, 'KHR') : money(amountNumber, 'USD') }}

                    <span class="text-xs font-normal text-slate-400">({{ moneyBoth(amountUsd) }})</span>

                </span>

            </div>

        </section>

        <!-- STEP 3A: Bakong KHQR - amount, code, and a check that runs by itself -->

        <section v-else-if="step === 3 && method === 'aba'" class="space-y-4 animate-fade-in">

            <!-- How much has to be transferred -->

            <div class="rounded-2xl border border-slate-200/80 bg-slate-50/70 px-4 py-3 text-center dark:border-white/10 dark:bg-white/5">

                <p class="text-[11px] font-bold tracking-wider text-slate-400 uppercase">

                    {{ settled ? 'Amount paid' : 'Amount to pay' }}

                </p>

                <p class="mt-1 text-3xl font-black tracking-tight text-slate-900 tabular-nums dark:text-white">

                    {{ currency === 'KHR' ? money(amountNumber, 'KHR') : money(amountNumber, 'USD') }}

                </p>

                <p class="text-xs font-medium text-slate-400">{{ moneyBoth(amountUsd) }}</p>

                <p v-if="bill?.bill_number" class="mt-1 text-[11px] font-semibold text-slate-400">

                    {{ bill.bill_number }}<span v-if="period"> · {{ period }}</span>

                </p>

            </div>

            <!-- Paid: say so for a beat, then hand over to the receipt -->

            <div

                v-if="settled"

                class="flex flex-col items-center justify-center gap-2 rounded-2xl border border-emerald-200 bg-emerald-50 p-6 text-center sm:p-8 dark:border-emerald-500/20 dark:bg-emerald-500/10"

            >

                <CheckCircle2 class="h-12 w-12 text-emerald-600 dark:text-emerald-400" />

                <p class="text-sm font-bold text-emerald-700 dark:text-emerald-300">Payment received</p>

                <p class="text-xs text-emerald-600/80 dark:text-emerald-400/80">Opening your receipt…</p>

            </div>

            <!-- The code the payer scans (nothing else is shown) -->

            <!-- The code fills the width it is given, never more: a fixed 240px
                 code plus the padding around it needs 320px, which is wider than
                 the smallest phones in portrait - so the sheet used to scroll
                 sideways on exactly the device this screen exists for. -->
            <div v-else-if="qrImage" class="flex justify-center rounded-2xl border border-slate-200/80 bg-white p-3 sm:p-4 dark:border-white/10 dark:bg-slate-900/60">

                <img
                    :src="qrImage"
                    alt="Bakong KHQR"
                    class="h-auto w-full max-w-60 rounded-xl bg-white object-contain sm:h-60 sm:w-60"
                />

            </div>

            <!-- Preparing the code -->

            <div v-else-if="building" class="flex items-center justify-center gap-2 rounded-2xl border border-dashed border-slate-200 p-8 text-xs text-slate-400 dark:border-white/10">

                <LoaderCircle class="h-4 w-4 animate-spin" />

                <span>Preparing the KHQR code…</span>

            </div>

            <!-- Nothing to scan yet: say why, and offer one way out -->

            <div v-else class="space-y-2 rounded-2xl border border-dashed border-slate-200 p-5 text-center dark:border-white/10">

                <p class="text-xs text-slate-500 dark:text-slate-400">{{ qrError || 'The KHQR code is not ready.' }}</p>

                <button type="button" class="btn btn-secondary btn-sm" @click="buildQr">

                    <RefreshCw class="h-3.5 w-3.5" />

                    <span>Generate the code again</span>

                </button>

            </div>

            <!-- Nobody has to press anything: as soon as the code exists the sheet

                 presses its own "Check now" button - first press in 1.5 s, then

                 every 5 s (backing off to 30 s) until it is paid. The lines below

                 carry the answer of the last check, so "the code never closes"

                 always has a reason on screen instead of a spinner. -->

            <div v-if="qr && !settled" class="space-y-1.5">

                <p class="flex items-center justify-center gap-1.5 text-[11px] text-slate-500 dark:text-slate-400">

                    <LoaderCircle v-if="checking" class="h-3.5 w-3.5 animate-spin text-emerald-500" />

                    <span v-else class="h-2 w-2 animate-pulse rounded-full bg-emerald-500" />

                    <span>{{ checking ? 'Checking your payment…' : `Waiting for the transfer — auto-checking ${pollLabel}` }}</span>

                </p>

                <!-- The check itself failed (401 / 5xx / no API): say why. -->

                <p

                    v-if="checkError"

                    class="flex items-start justify-center gap-1.5 text-center text-[11px] font-medium text-rose-600 dark:text-rose-400"

                >

                    <CircleAlert class="mt-px h-3.5 w-3.5 shrink-0" />

                    <span>{{ checkError }}</span>

                </p>

                <!-- Bakong's own words ("not found yet"), so a transfer our API

                     cannot see is never mistaken for a check that never ran. -->

                <p v-else-if="checkAttempts" class="text-center text-[11px] text-slate-400">

                    {{ checkAttempts }} check{{ checkAttempts === 1 ? '' : 's' }} · {{ checkNote || 'Bakong has not seen this code paid yet' }}

                </p>

                <!-- Proof of life while a payer waits: this number climbs once a
                     beat with nobody touching the screen. If it stays at 0 the
                     heartbeat never armed, so a stale bundle or a dev-server
                     flag is the thing to check - not the payer's patience. -->

                <p class="text-center text-[10px] tabular-nums text-slate-300 dark:text-slate-600">

                    auto-check v3 · {{ heartbeatTicks }} beat{{ heartbeatTicks === 1 ? '' : 's' }}

                </p>

                <!-- The button presses itself every beat (`autoClickNow()`);
                     it stays clickable on purpose so a hand tap can never lock it,
                     and stays a full tap target for the same reason. -->

                <div class="flex justify-center">

                    <button

                        ref="checkBtn"

                        type="button"

                        class="btn btn-ghost btn-sm min-h-9 gap-1.5 px-3 text-[11px]"

                        :aria-busy="checking"

                        @click="checkNow"

                    >

                        <RefreshCw class="h-3.5 w-3.5" :class="{ 'animate-spin': checking }" />

                        <span>Check now</span>

                    </button>

                </div>

            </div>

        </section>

        <!-- STEP 3B: Confirm Cash Payment (When Cash was selected) -------------->

        <section v-else-if="step === 3 && method === 'cash' && canUseCash" class="space-y-4 animate-fade-in">

            <dl class="divide-y divide-slate-100 rounded-2xl border border-slate-200/80 bg-white text-sm shadow-xs dark:divide-white/5 dark:border-white/10 dark:bg-slate-900/60">

                <div class="flex items-center justify-between gap-3 px-4 py-3">

                    <dt class="text-slate-400">Student</dt>

                    <dd class="truncate font-semibold text-slate-800 dark:text-slate-100">{{ studentName || '—' }}</dd>

                </div>

                <div class="flex items-center justify-between gap-3 px-4 py-3">

                    <dt class="text-slate-400">Invoice Number</dt>

                    <dd class="truncate font-mono text-xs font-bold text-slate-900 dark:text-white">{{ bill?.bill_number || '—' }}</dd>

                </div>

                <div class="flex items-center justify-between gap-3 px-4 py-3">

                    <dt class="text-slate-400">Payment Method</dt>

                    <dd class="inline-flex items-center gap-1.5 font-semibold text-emerald-600 dark:text-emerald-400">

                        <Banknote class="h-4 w-4" />

                        <span>Cash Payment</span>

                    </dd>

                </div>

                <div class="flex items-center justify-between gap-3 px-4 py-3">

                    <dt class="text-slate-400">Date</dt>

                    <dd class="font-medium text-slate-700 dark:text-slate-200">{{ formatDate(new Date()) }}</dd>

                </div>

            </dl>

            <!-- Amount Highlight Box -->

            <div class="rounded-2xl border border-emerald-100 bg-emerald-50/50 p-4 text-center dark:border-emerald-500/10 dark:bg-emerald-500/5">

                <p class="text-[11px] font-bold tracking-wider text-emerald-700 dark:text-emerald-300 uppercase">Cash Amount</p>

                <p class="mt-1 text-3xl font-black text-emerald-700 tabular-nums dark:text-emerald-300">

                    {{ currency === 'KHR' ? money(amountNumber, 'KHR') : money(amountNumber, 'USD') }}

                </p>

                <p class="text-xs font-medium text-emerald-600/80 dark:text-emerald-400/80">{{ moneyBoth(amountUsd) }}</p>

            </div>

            <!-- Explanatory note -->

            <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3.5 text-xs leading-relaxed text-slate-600 dark:border-white/5 dark:bg-white/5 dark:text-slate-300">

                Please present this cash payment to the dormitory office. Upon confirmation, the cashier will record the payment and issue a receipt.

            </div>

            <div class="space-y-3 pt-1">

                <div>

                    <label class="label" for="pay-reference">Reference / Receipt Number (Optional)</label>

                    <input id="pay-reference" v-model="reference" class="input" placeholder="Physical receipt or voucher number…" />

                </div>

                <div>

                    <label class="label" for="pay-notes">Note for Register (Optional)</label>

                    <input id="pay-notes" v-model="notes" class="input" placeholder="e.g. Paid at reception counter" />

                </div>

            </div>

            <p v-if="payError" class="text-xs font-medium text-rose-600 flex items-center gap-1.5">

                <CircleAlert class="h-3.5 w-3.5 shrink-0" />

                <span>{{ payError }}</span>

            </p>

        </section>

        <!-- STEP 4: POS Thermal Receipt Slip -------------------------------->

        <section v-else class="space-y-4 animate-fade-in">

            <!-- Compact Success Status Bar -->

            <div class="flex items-center justify-between rounded-2xl border border-emerald-500/20 bg-emerald-500/10 px-4 py-2.5 text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300">

                <div class="flex min-w-0 items-center gap-2.5">

                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-500 text-white shadow-xs">

                        <Check class="h-4 w-4 stroke-[3]" />

                    </span>

                    <div class="min-w-0">

                        <p class="text-xs font-bold leading-tight">Payment Verified & Settled!</p>

                        <p class="text-[10px] text-emerald-600 dark:text-emerald-400">ការទូទាត់ទទួលបានជោគជ័យ · Official POS Statement</p>

                    </div>

                </div>

                <span class="shrink-0 rounded-full bg-emerald-500/20 px-2.5 py-0.5 font-mono text-[10px] font-extrabold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">

                    INSTANT

                </span>

            </div>

            <!-- Authentic POS Thermal Paper Receipt Card -->

            <div class="relative mx-auto max-w-sm sm:max-w-md">

                <!-- Thermal Slip Paper Body -->

                <div

                    id="printable-pos-receipt"

                    class="relative overflow-hidden rounded-t-3xl border border-b-0 border-slate-200/90 bg-white px-4 pt-5 pb-4 font-sans text-slate-800 shadow-xl dark:border-white/10 dark:bg-slate-900 dark:text-slate-100 sm:px-6 sm:pt-6 sm:pb-5"

                >

                    <!-- Left Ticket Cutout Notch -->

                    <div class="absolute -left-3.5 top-28 h-7 w-7 rounded-full border border-slate-200/90 bg-slate-100 shadow-inner dark:border-white/10 dark:bg-slate-950" />

                    <!-- Right Ticket Cutout Notch -->

                    <div class="absolute -right-3.5 top-28 h-7 w-7 rounded-full border border-slate-200/90 bg-slate-100 shadow-inner dark:border-white/10 dark:bg-slate-950" />

                    <!-- POS Header: Store & Terminal Info -->

                    <div class="text-center">

                        <img src="/Logo/GlobalLogo.png" alt="Global Student Centre" class="mx-auto h-11 w-auto object-contain drop-shadow-xs" />

                        <h3 class="mt-2 font-mono text-sm font-black tracking-wider text-slate-900 uppercase dark:text-white">

                            GSCDorm Student Housing

                        </h3>

                        <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">

                            Global Student Centre · Toul Kork

                        </p>

                        <p class="text-[10px] text-slate-400 dark:text-slate-500">

                            Phnom Penh, Cambodia · Tel: +855 (0) 23 888 999

                        </p>

                        <div class="mt-2 inline-flex max-w-full flex-wrap items-center justify-center gap-1.5 rounded-md border border-slate-200 bg-slate-50 px-2.5 py-0.5 font-mono text-[10px] font-bold text-slate-600 uppercase dark:border-white/10 dark:bg-white/5 dark:text-slate-300">

                            <span>POS Terminal #01</span>

                            <span class="hidden sm:inline">· Cashier Receipt</span>

                        </div>

                    </div>

                    <!-- Official Rubber Stamp Effect -->

                    <div class="my-4 flex items-center justify-center">

                        <div class="inline-flex max-w-full flex-wrap items-center justify-center gap-x-2 gap-y-0.5 rounded-xl border-2 border-dashed border-emerald-500 bg-emerald-50/80 px-4 py-1.5 font-mono text-xs font-black tracking-widest text-emerald-700 uppercase shadow-xs dark:bg-emerald-500/10 dark:text-emerald-300">

                            <Check class="h-4 w-4 shrink-0 stroke-[3]" />

                            <span>PAID IN FULL</span>

                            <span class="tracking-normal">· បង់រួចរាល់</span>

                        </div>

                    </div>

                    <!-- Dashed Cut Line -->

                    <div class="border-b-2 border-dashed border-slate-200 dark:border-white/10" />

                    <!-- POS Transaction Meta -->

                    <div class="my-3 space-y-1 font-mono text-[11px]">

                        <div class="flex items-center justify-between">

                            <span class="shrink-0 text-slate-400 uppercase">Receipt No:</span>

                            <span class="min-w-0 truncate text-right font-bold text-slate-900 dark:text-white">{{ receipt?.payment_number || 'PAY-CONFIRMED' }}</span>

                        </div>

                        <div class="flex items-center justify-between">

                            <span class="shrink-0 text-slate-400 uppercase">Invoice No:</span>

                            <span class="min-w-0 truncate text-right font-semibold text-slate-700 dark:text-slate-300">{{ receiptBill?.bill_number || bill?.bill_number || '—' }}</span>

                        </div>

                        <div class="flex items-center justify-between">

                            <span class="shrink-0 text-slate-400 uppercase">Date / Time:</span>

                            <span class="min-w-0 truncate text-right text-slate-700 dark:text-slate-300">{{ formatDateTime(receipt?.paid_at || new Date()) }}</span>

                        </div>

                        <div class="flex items-center justify-between">

                            <span class="shrink-0 text-slate-400 uppercase">Resident:</span>

                            <span class="min-w-0 truncate text-right font-bold text-slate-900 dark:text-white">{{ receiptStudent }}</span>

                        </div>

                        <div class="flex items-center justify-between">

                            <span class="shrink-0 text-slate-400 uppercase">Room & Bed:</span>

                            <span class="min-w-0 truncate text-right text-slate-700 dark:text-slate-300">{{ receiptRoomLabel }}</span>

                        </div>

                        <div class="flex items-center justify-between">

                            <span class="shrink-0 text-slate-400 uppercase">Billing Period:</span>

                            <span class="min-w-0 truncate text-right text-slate-700 dark:text-slate-300">{{ period || 'Monthly Rent' }}</span>

                        </div>

                    </div>

                    <!-- Dashed Cut Line -->

                    <div class="border-b-2 border-dashed border-slate-200 dark:border-white/10" />

                    <!-- Itemized POS Table. A phone slip is 256px wide inside
                         its card (320 less the sheet's 32 and the paper's 32),
                         and the old 56 + 64 + 64px of Qty/Price/Total left the
                         item name 72 of them - so below sm the two middle
                         columns step aside and the name keeps the width, the
                         way a narrow thermal receipt prints it. The full four
                         columns are back from sm up. -->

                    <div class="my-3">

                        <!-- Table Header -->

                        <div class="flex items-center justify-between border-b border-slate-200 pb-1.5 font-mono text-[10px] font-black tracking-wider text-slate-400 uppercase dark:border-white/10">

                            <span class="min-w-0 flex-1">Item Description</span>

                            <span class="hidden w-12 text-center sm:block">Qty</span>

                            <span class="hidden w-16 text-right sm:block">Price</span>

                            <span class="w-16 shrink-0 text-right">Total</span>

                        </div>

                        <!-- Table Line Items -->

                        <div class="divide-y divide-slate-100/70 font-mono text-xs dark:divide-white/5">

                            <div

                                v-for="(item, idx) in receiptLines"

                                :key="idx"

                                class="flex items-start justify-between py-2 text-slate-800 dark:text-slate-200"

                            >

                                <div class="min-w-0 flex-1 pr-2">

                                    <p class="font-bold text-slate-900 dark:text-white truncate">{{ item.label }}</p>

                                    <p v-if="item.off > 0" class="text-[10px] font-semibold text-emerald-600 dark:text-emerald-400">

                                        −{{ money(item.off) }} discount

                                    </p>

                                </div>

                                <span class="hidden w-12 text-center text-slate-500 sm:block">1</span>

                                <span class="hidden w-16 text-right text-slate-500 tabular-nums sm:block">

                                    {{ money(item.amount || item.net) }}

                                </span>

                                <span class="w-16 shrink-0 text-right font-bold text-slate-900 tabular-nums dark:text-white">

                                    {{ money(item.net) }}

                                </span>

                            </div>

                        </div>

                    </div>

                    <!-- Dashed Cut Line -->

                    <div class="border-b-2 border-dashed border-slate-200 dark:border-white/10" />

                    <!-- Financial Calculation Breakdown -->

                    <div class="my-3 space-y-1 font-mono text-xs">

                        <div class="flex items-center justify-between text-slate-600 dark:text-slate-300">

                            <span class="uppercase">Subtotal</span>

                            <span class="font-bold tabular-nums">{{ money(receiptSubtotal) }}</span>

                        </div>

                        <div v-if="receiptDiscount > 0" class="flex items-center justify-between text-emerald-600 dark:text-emerald-400">

                            <span class="uppercase">Discount</span>

                            <span class="font-bold tabular-nums">−{{ money(receiptDiscount) }}</span>

                        </div>

                        <div class="flex items-center justify-between text-[11px] text-slate-400">

                            <span class="uppercase">VAT / Tax (0%)</span>

                            <span class="tabular-nums">$0.00</span>

                        </div>

                    </div>

                    <!-- High Contrast Total Paid Box -->

                    <div class="my-3 rounded-2xl bg-slate-900 p-3.5 text-white shadow-md sm:p-4 dark:bg-white dark:text-slate-950">

                        <div class="flex items-baseline justify-between gap-2">

                            <span class="text-xs font-black tracking-wide uppercase opacity-85 sm:tracking-wider">

                                Total Settled (USD)

                            </span>

                            <span class="shrink-0 text-xl font-black tabular-nums tracking-tight sm:text-2xl">

                                {{ money(receiptTotalSettled) }}

                            </span>

                        </div>

                        <div class="mt-1 flex items-center justify-between gap-2 border-t border-white/20 pt-1.5 text-xs dark:border-black/10">

                            <span class="text-[11px] opacity-75">KHR Equivalent (@ {{ number(khrRate) }}៛)</span>

                            <span class="shrink-0 font-bold tabular-nums text-emerald-400 dark:text-emerald-700">

                                {{ money(receiptTotalSettled * khrRate, 'KHR') }}

                            </span>

                        </div>

                    </div>

                    <!-- Payment Tender Info -->

                    <div class="my-3 space-y-1 font-mono text-[11px] text-slate-600 dark:text-slate-400">

                        <div class="flex items-center justify-between">

                            <span class="shrink-0 uppercase">Payment Channel:</span>

                            <span class="inline-flex min-w-0 items-center gap-1.5 font-bold text-slate-900 dark:text-white">

                                <span v-if="method === 'aba'" class="rounded bg-[#E12328] px-1 text-[9px] font-black text-white">KH</span>

                                <span>{{ method === 'aba' ? 'Bakong KHQR' : 'Cash at Desk' }}</span>

                            </span>

                        </div>

                        <div v-if="receipt?.reference_number" class="flex items-center justify-between">

                            <span class="shrink-0 uppercase">Txn Reference:</span>

                            <span class="min-w-0 font-mono text-[10px] text-slate-700 truncate dark:text-slate-300">

                                {{ receipt.reference_number }}

                            </span>

                        </div>

                        <div class="flex items-center justify-between">

                            <span class="uppercase">Tendered:</span>

                            <span class="font-bold text-slate-900 tabular-nums dark:text-white">{{ money(receiptTotalSettled) }}</span>

                        </div>

                        <div class="flex items-center justify-between">

                            <span class="uppercase">Balance Remaining:</span>

                            <span class="font-bold text-emerald-600 tabular-nums">$0.00</span>

                        </div>

                    </div>

                    <!-- Dashed Cut Line -->

                    <div class="border-b-2 border-dashed border-slate-200 dark:border-white/10" />

                    <!-- Vector POS Barcode -->

                    <div class="my-4 text-center">

                        <div class="mx-auto flex h-10 items-stretch justify-center gap-[2px] overflow-hidden px-4 opacity-90">

                            <span class="w-[3px] bg-slate-900 dark:bg-slate-100" />

                            <span class="w-[1px] bg-slate-900 dark:bg-slate-100" />

                            <span class="w-[2px] bg-transparent" />

                            <span class="w-[4px] bg-slate-900 dark:bg-slate-100" />

                            <span class="w-[1px] bg-slate-900 dark:bg-slate-100" />

                            <span class="w-[3px] bg-transparent" />

                            <span class="w-[2px] bg-slate-900 dark:bg-slate-100" />

                            <span class="w-[1px] bg-slate-900 dark:bg-slate-100" />

                            <span class="w-[3px] bg-slate-900 dark:bg-slate-100" />

                            <span class="w-[2px] bg-transparent" />

                            <span class="w-[1px] bg-slate-900 dark:bg-slate-100" />

                            <span class="w-[4px] bg-slate-900 dark:bg-slate-100" />

                            <span class="w-[2px] bg-slate-900 dark:bg-slate-100" />

                            <span class="w-[1px] bg-transparent" />

                            <span class="w-[3px] bg-slate-900 dark:bg-slate-100" />

                            <span class="w-[1px] bg-slate-900 dark:bg-slate-100" />

                            <span class="w-[2px] bg-transparent" />

                            <span class="w-[4px] bg-slate-900 dark:bg-slate-100" />

                            <span class="w-[2px] bg-slate-900 dark:bg-slate-100" />

                            <span class="w-[1px] bg-transparent" />

                            <span class="w-[3px] bg-slate-900 dark:bg-slate-100" />

                            <span class="w-[2px] bg-transparent" />

                            <span class="w-[1px] bg-slate-900 dark:bg-slate-100" />

                            <span class="w-[4px] bg-slate-900 dark:bg-slate-100" />

                            <span class="w-[2px] bg-slate-900 dark:bg-slate-100" />

                            <span class="w-[1px] bg-transparent" />

                            <span class="w-[3px] bg-slate-900 dark:bg-slate-100" />

                            <span class="w-[2px] bg-slate-900 dark:bg-slate-100" />

                            <span class="w-[1px] bg-transparent" />

                            <span class="w-[4px] bg-slate-900 dark:bg-slate-100" />

                            <span class="w-[2px] bg-slate-900 dark:bg-slate-100" />

                            <span class="w-[3px] bg-transparent" />

                            <span class="w-[1px] bg-slate-900 dark:bg-slate-100" />

                            <span class="w-[3px] bg-slate-900 dark:bg-slate-100" />

                            <span class="w-[2px] bg-transparent" />

                            <span class="w-[4px] bg-slate-900 dark:bg-slate-100" />

                            <span class="w-[1px] bg-slate-900 dark:bg-slate-100" />

                            <span class="w-[2px] bg-slate-900 dark:bg-slate-100" />

                            <span class="w-[3px] bg-slate-900 dark:bg-slate-100" />

                        </div>

                        <p class="mt-1 font-mono text-[10px] tracking-[0.25em] text-slate-500 uppercase">

                            *{{ receipt?.payment_number || 'PAYMENT-RECEIPT' }}*

                        </p>

                    </div>

                    <!-- Bottom POS Greetings -->

                    <div class="space-y-0.5 text-center font-mono text-[11px] text-slate-500 dark:text-slate-400">

                        <p class="font-bold text-slate-700 dark:text-slate-300">*** សូមអរគុណ / THANK YOU! ***</p>

                        <p class="text-[10px] text-slate-400">Please keep this official receipt for room records.</p>

                        <p class="text-[9px] text-slate-400/80">GSCDorm Cloud POS · Verified NBC Switch</p>

                    </div>

                </div>

                <!-- Authentic Sawtooth / Zigzag Tear-Off Edge at Bottom -->

                <div class="-mt-px w-full overflow-hidden leading-none filter drop-shadow-sm">

                    <svg class="h-3.5 w-full fill-white dark:fill-slate-900" viewBox="0 0 100 10" preserveAspectRatio="none">

                        <polygon points="0,0 2.5,10 5,0 7.5,10 10,0 12.5,10 15,0 17.5,10 20,0 22.5,10 25,0 27.5,10 30,0 32.5,10 35,0 37.5,10 40,0 42.5,10 45,0 47.5,10 50,0 52.5,10 55,0 57.5,10 60,0 62.5,10 65,0 67.5,10 70,0 72.5,10 75,0 77.5,10 80,0 82.5,10 85,0 87.5,10 90,0 92.5,10 95,0 97.5,10 100,0 100,0 0,0" />

                    </svg>

                </div>

            </div>

            <!-- Receipt Actions -->

            <!-- Two up on a phone - four buttons in a wrapping row turn into a
                 ragged staircase at 360px - one row from sm up. Two-up leaves
                 a button 140px, so "Print Slip (80mm)" loses its width below
                 sm rather than wrapping to a second line. -->
            <div class="grid grid-cols-2 gap-2 pt-2 sm:flex sm:flex-wrap sm:items-center sm:justify-center">

                <button

                    type="button"

                    class="btn btn-primary btn-sm w-full min-h-10 sm:w-auto"

                    :disabled="Boolean(downloading)"

                    @click="downloadReceipt('pdf')"

                >

                    <LoaderCircle v-if="downloading === 'pdf'" class="h-4 w-4 animate-spin" />

                    <FileDown v-else class="h-4 w-4" />

                    <span>{{ downloading === 'pdf' ? 'Preparing…' : 'Download PDF' }}</span>

                </button>

                <button

                    type="button"

                    class="btn btn-secondary btn-sm w-full min-h-10 sm:w-auto"

                    :disabled="Boolean(downloading)"

                    @click="downloadReceipt('image')"

                >

                    <LoaderCircle v-if="downloading === 'image'" class="h-4 w-4 animate-spin" />

                    <ImageDown v-else class="h-4 w-4" />

                    <span>Save Image</span>

                </button>

                <button type="button" class="btn btn-secondary btn-sm w-full min-h-10 sm:w-auto" @click="printReceipt">

                    <Printer class="h-4 w-4" />

                    <span>Print Slip<span class="hidden sm:inline"> (80mm)</span></span>

                </button>

                <button type="button" class="btn btn-secondary btn-sm w-full min-h-10 sm:w-auto" @click="copyReceiptNumber">

                    <Copy class="h-4 w-4" />

                    <span>Copy Receipt<span class="hidden sm:inline"> #</span></span>

                </button>

                <NuxtLink

                    v-if="bill?.id"

                    :to="`/dashboard/billing/${bill.id}`"

                    class="btn btn-ghost btn-sm col-span-2 w-full min-h-10 text-brand-600 sm:w-auto dark:text-brand-400"

                    @click="close"

                >

                    <span>View Bill Full Page</span>

                    <ArrowRight class="h-3.5 w-3.5" />

                </NuxtLink>

            </div>

        </section>

        <!-- FOOTER ACTIONS ---------------------------------------------------->

        <template #footer>

            <!-- Phone: one column, primary action on top, every button a 44px
                 tap target. From sm up: the row on the right it always was.
                 `order-first` flips only the drawing, so the DOM order a
                 keyboard follows is unchanged. -->

            <!-- Step 1: Amount -->

            <template v-if="step === 1">

                <button type="button" class="btn btn-secondary w-full min-h-11 sm:w-auto" @click="close">Cancel</button>

                <button type="button" class="btn btn-primary order-first w-full min-h-11 sm:order-none sm:w-auto" :disabled="!amount || !!amountError" @click="nextFromAmount">

                    <span>Next: Payment Method</span>

                    <ArrowRight class="h-4 w-4" />

                </button>

            </template>

            <!-- Step 2: Payment Method (Only Bakong & Cash) -->

            <template v-else-if="step === 2">

                <button type="button" class="btn btn-secondary w-full min-h-11 sm:w-auto" @click="step = 1">

                    <ArrowLeft class="h-4 w-4" />

                    <span>Back</span>

                </button>

                <button type="button" class="btn btn-primary order-first w-full min-h-11 sm:order-none sm:w-auto" @click="nextFromMethod">

                    <span>{{ method === 'aba' ? 'Next: Show KHQR' : 'Next: Review & Confirm' }}</span>

                    <ArrowRight class="h-4 w-4" />

                </button>

            </template>

            <!-- Step 3: Action -->

            <template v-else-if="step === 3">

                <button type="button" class="btn btn-secondary w-full min-h-11 sm:w-auto" :disabled="paying" @click="step = 2; stopPolling()">

                    <ArrowLeft class="h-4 w-4" />

                    <span>Back</span>

                </button>

                <!-- Cash only: on the KHQR step the single action lives on the card -->

                <button

                    v-if="method === 'cash' && canUseCash"

                    type="button"

                    class="btn btn-primary order-first w-full min-h-11 sm:order-none sm:w-auto"

                    :disabled="paying"

                    @click="submit"

                >

                    <LoaderCircle v-if="paying" class="h-4 w-4 animate-spin" />

                    <Check v-else class="h-4 w-4" />

                    <span>{{ paying ? 'Recording…' : 'Confirm Cash Payment' }}</span>

                </button>

            </template>

            <!-- Step 4: Done -->

            <button v-else type="button" class="btn btn-primary w-full min-h-11 sm:w-auto" @click="close">Done</button>

        </template>

    </AppModal>

</template>

<script setup>

import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';

import {

    ArrowLeft,

    ArrowRight,

    Banknote,

    Check,

    CheckCircle2,

    CircleAlert,

    Copy,

    FileDown,

    ImageDown,

    LoaderCircle,

    Printer,

    QrCode,

    RefreshCw,

} from '@lucide/vue';

import QRCode from 'qrcode';

import InvoiceBreakdown from '~/components/InvoiceBreakdown.vue';

import { apiErrorMessage } from '~/composables/useApi';

import { invoiceLines } from '~/utils/discount';

import { downloadReceiptImage, downloadReceiptPdf } from '~/utils/receiptSlip';

/*

| PaySheet: Clean step-by-step payment modal.

| Step 1: Amount & Currency (USD / KHR with fast presets)

| Step 2: Payment Method (Strictly 2 options: Bakong KHQR and Cash)

| Step 3: Action:

|   - If Bakong KHQR: shows what is owed, draws the code, then presses its own

|     "Check now" button once a second (first press 500 ms, plus one on tab focus)

|     and closes itself the moment the money lands - the payer never touches it. A

|     green "Payment received" panel appears, and a beat later step 4 shows the

|     receipt slip - the file the payer downloads or prints.

|   - If Cash: Shows cash collection summary & confirm button

| Step 4: Instant Official Invoice & Statement upon settlement!

|

| The Bakong KHQR is only a means of paying: as soon as the money lands the

| code is closed and the sheet lands on the receipt it can be downloaded from

| (see finishBakong).

*/

const props = defineProps({

    open: { type: Boolean, default: false },

    bill: { type: Object, default: null },

    studentName: { type: String, default: '' },

});

const emit = defineEmits(['close', 'paid']);

const api = useApi();

const toast = useToast();

const auth = useAuthStore();

const { money, moneyBoth, number, formatDate, formatDateTime, monthLabel } = useFormat();

const { khrRate, usdToKhr } = useSettings();

const step = ref(1);

const currency = ref('USD');

const amount = ref('');

const method = ref('aba'); // 'aba' represents Bakong KHQR for backend API compatibility

const reference = ref('');

const notes = ref('');

const paying = ref(false);

const payError = ref('');

const receipt = ref(null);

/** Bakong state */

const bakongReady = ref(false);

const building = ref(false);

const checking = ref(false);

const qr = ref(null);

const qrImage = ref('');

const qrError = ref('');

/** Money has landed: the step flips to a green "Payment received", then the slip. */

const settled = ref(false);

/** What the last automatic check answered - printed under the code, never hidden. */

const checkAttempts = ref(0);

const checkNote = ref('');

const checkError = ref('');

/** "every 5s" / "every 30s": the rhythm the heartbeat is using right now. */
const pollLabel = computed(() => `every ${Math.round(pollDelay() / 1000)}s`);

/** Start of the check in flight, so a hung request cannot freeze detection. */

let checkStartedAt = 0;

let pollingActive = false;

/** The button the page presses for the payer (see autoClickNow). */

const checkBtn = ref(null);

/** The heartbeat that drives the automatic check (see startPolling). */

let pollTimer = null;

let firstTickTimer = null;

let closeTimeout = null;

/** Set once the money has landed: the KHQR is closed and nothing may re-open it. */

let successClosing = false;

/**
 * Bakong's 100 calls for today are gone.
 *
 * Every further ask is refused too, so the heartbeat stays off until a new code
 * is built; a hand press still goes out, which is how the payer can try again
 * once the quota resets tomorrow.
 */
let quotaStopped = false;

/** Beat counter + reason the last beat did nothing, for `__dormpayKhqr()`. */

const heartbeatTicks = ref(0);

let lastSkip = '';

/**
 * Is this a browser? Ask the browser, never Vite's `define`.
 *
 * `vite.config.js` maps `import.meta.client` to `true`, and `vite build` really
 * does replace it - but the **dev server** hands the flag to the browser
 * untouched, where it reads as `undefined`. A guard like
 * `if (!import.meta.client) return` therefore skipped its whole browser branch
 * under `npm run dev` only: the auto-check never armed, the focus listeners were
 * never attached and printing did nothing, while a hand click still worked
 * (it never passes through those guards). A runtime question cannot drift.
 */

const isClient = typeof window !== 'undefined';

/** Only admins and super admins can select/record in-person cash payments. */
const canUseCash = computed(() => auth.isAdmin);

const stepLabels = computed(() => [

    'Amount',

    'Payment Method',

    method.value === 'aba' ? 'Scan KHQR' : 'Confirm Cash',

]);

const maxUsd = computed(() => parseFloat(props.bill?.remaining_balance) || 0);

const amountNumber = computed(() => parseFloat(amount.value) || 0);

const amountUsd = computed(() => (currency.value === 'KHR' ? amountNumber.value / khrRate.value : amountNumber.value));

const period = computed(() => (props.bill ? monthLabel(props.bill.month, props.bill.year) : ''));

const heading = computed(() => (auth.isStaff ? 'Record a payment' : 'Pay your invoice'));

const methodLabel = computed(() => (method.value === 'aba' ? 'Bakong KHQR' : 'Cash'));

const receiptBill = computed(() => receipt.value?.bill || null);

const receiptStudent = computed(

    () => receipt.value?.student?.full_name || receipt.value?.student?.user?.name || props.studentName,

);

const receiptLines = computed(() => {

    const targetBill = receiptBill.value || props.bill;

    if (!targetBill) return [];

    const breakdown = invoiceLines(targetBill);

    if (breakdown?.rows?.length) {

        return breakdown.rows;

    }

    return [

        {

            key: 'charge',

            label: targetBill.title || `Dormitory Fee (${period.value || 'Monthly'})`,

            amount: targetBill.total_due || amountUsd.value,

            net: targetBill.total_due || amountUsd.value,

            off: 0,

        },

    ];

});

const receiptRoomLabel = computed(() => {

    const student = receipt.value?.student || props.bill?.student;

    const bed = student?.bed || props.bill?.bed;

    const room = bed?.room || props.bill?.room;

    if (room?.room_number) {

        return `Room ${room.room_number}${bed?.bed_number ? ` · Bed ${bed.bed_number}` : ''}`;

    }

    return 'Resident';

});

const receiptSubtotal = computed(() => {

    const targetBill = receiptBill.value || props.bill;

    return parseFloat(targetBill?.total_due) || amountUsd.value;

});

const receiptDiscount = computed(() => {

    const targetBill = receiptBill.value || props.bill;

    return parseFloat(targetBill?.discounts) || 0;

});

const receiptTotalSettled = computed(() => {

    return parseFloat(receipt.value?.amount) || amountUsd.value;

});

/**
 * Everything the slip needs, formatted once.
 *
 * The canvas renderer in `~/utils/receiptSlip` only draws strings - money and
 * dates are formatted here, with the same helpers the on-screen receipt uses, so
 * the download can never disagree with what the payer is looking at.
 */
const receiptData = computed(() => ({

    paymentNumber: receipt.value?.payment_number || 'PAY-CONFIRMED',

    invoiceNumber: receiptBill.value?.bill_number || props.bill?.bill_number || '—',

    dateTime: formatDateTime(receipt.value?.paid_at || new Date()),

    studentName: receiptStudent.value || '—',

    roomLabel: receiptRoomLabel.value,

    period: period.value || 'Monthly Rent',

    items: receiptLines.value.map((line) => ({

        label: line.label || 'Dormitory fee',

        qty: '1',

        price: money(line.amount || line.net),

        total: money(line.net),

        note: line.off > 0 ? `−${money(line.off)} discount` : '',

    })),

    subtotal: money(receiptSubtotal.value),

    discount: receiptDiscount.value > 0 ? `−${money(receiptDiscount.value)}` : '',

    vat: '$0.00',

    total: money(receiptTotalSettled.value),

    totalKhr: money(receiptTotalSettled.value * khrRate.value, 'KHR'),

    khrRate: number(khrRate.value),

    channel: method.value === 'aba' ? 'Bakong KHQR' : 'Cash at Desk',

    reference: receipt.value?.reference_number || '',

    tendered: money(receiptTotalSettled.value),

    balance: '$0.00',

    notes: receipt.value?.notes || '',

    logoUrl: '/Logo/GlobalLogo.png',

}));

/** Which download is in flight, so its own button can show a spinner. */
const downloading = ref('');

const amountError = computed(() => {

    if (!amount.value) return '';

    if (amountNumber.value <= 0) return 'Enter an amount to pay';

    if (currency.value === 'KHR') {

        return usdToKhr(maxUsd.value) + 1 < amountNumber.value

            ? `Amount exceeds the ${money(maxUsd.value)} remaining on this invoice`

            : '';

    }

    return amountUsd.value > maxUsd.value + 0.01

        ? `Amount exceeds the ${money(maxUsd.value)} remaining on this invoice`

        : '';

});

/* ---------------------------------------------------------------- the steps */

function close() {

    if (closeTimeout) {

        clearTimeout(closeTimeout);

        closeTimeout = null;

    }

    stopPolling();

    emit('close');

}

/** Put the full balance in the box, according to the current currency. */

function prefill() {

    if (!props.bill) {

        amount.value = '';

        return;

    }

    amount.value = String(currency.value === 'KHR' ? usdToKhr(maxUsd.value) : maxUsd.value);

}

function setFraction(fraction) {

    if (!props.bill) return;

    const split = maxUsd.value * fraction;

    amount.value = String(currency.value === 'KHR' ? usdToKhr(split) : Math.round(split * 100) / 100);

}

function setCurrency(next) {

    currency.value = next;

    prefill();

}

function nextFromAmount() {

    if (!amount.value) {

        payError.value = 'Enter an amount to pay';

        return;

    }

    if (amountError.value) return;

    payError.value = '';

    step.value = 2;

}

function chooseMethod(next) {

    if (next === 'cash' && !canUseCash.value) return;

    method.value = next;

    if (next !== 'aba') {

        resetQr();

    }

}

/** Move to step 3: If Bakong KHQR, automatically build and show the code */

function nextFromMethod() {

    if (!canUseCash.value && method.value === 'cash') {

        method.value = 'aba';

    }

    step.value = 3;

    if (method.value === 'aba') {

        buildQr();

    }

}

/* ------------------------------------------------------------- Bakong (KHQR) */

async function loadBakong() {

    try {

        const config = await api.get('/bakong/config');

        bakongReady.value = Boolean(config?.configured);

    } catch (issue) {

        bakongReady.value = false;

    }

}

async function buildQr() {

    if (!props.bill?.id) return;
    stopPolling();

    successClosing = false;

    quotaStopped = false;

    settled.value = false;

    checkAttempts.value = 0;

    checkNote.value = '';

    checkError.value = '';

    building.value = true;

    qrError.value = '';

    try {

        const answer = await api.post('/bakong/khqr', {

            bill_id: props.bill.id,

            amount: amountNumber.value,

            currency: currency.value,

            exchange_rate: khrRate.value,

        });

        qr.value = answer;

        qrImage.value = await QRCode.toDataURL(answer.qr, { width: 640, margin: 1 });

        startPolling();

    } catch (issue) {

        qrError.value = apiErrorMessage(
            issue,
            canUseCash.value
                ? 'The KHQR code could not be generated. Please try again or switch to cash.'
                : 'The KHQR code could not be generated. Please try again.',
        );

    } finally {

        building.value = false;

    }

}

function resetQr() {

    stopPolling();

    quotaStopped = false;

    settled.value = false;

    checkAttempts.value = 0;

    checkNote.value = '';

    checkError.value = '';

    qr.value = null;

    qrImage.value = '';

    qrError.value = '';

}

/**

 * The money has landed: the KHQR has done its job, so the sheet closes itself.

 *

 * Polling stops, the latch makes sure two ticks cannot both fire, the payload is

 * emitted once, the step turns into a short green "Payment received" flash so the

 * payer sees the money arrive, and after ~900 ms step 4 opens with the receipt

 * slip they can download. The QR itself is dropped when the sheet is opened again

 * (see the `open` watcher).

 */

function finishBakong(payment) {

    if (successClosing) return;

    successClosing = true;

    settled.value = true;

    stopPolling();

    checking.value = false;

    receipt.value = payment;

    payError.value = '';

    checkNote.value = '';

    checkError.value = '';

    try {

        emit('paid', payment);

    } catch (issue) {

        // A listener that throws must never stop the receipt from appearing.

        console.warn('Bakong paid listener failed:', issue);

    }

    // Hold the green state for a beat, then hand over the receipt. The sheet
    // stays open on step 4: that slip is what the payer downloads or prints, so
    // it must not disappear 900 ms after the money lands.

    if (closeTimeout) clearTimeout(closeTimeout);

    closeTimeout = setTimeout(() => {

        closeTimeout = null;

        step.value = 4;

        scrollReceiptToTop();

    }, 900);

}

/** One Bakong round trip is bounded by `Http::timeout(15)`; past this the tick is lost. */

const CHECK_STALE_MS = 20000;

/** Self-click rhythm: first press fast, then one press every pollDelay() until it is paid. */

const FIRST_TICK_MS = 1500;

/*
 * Bakong's public API hands one app **100 calls a day** - past that it answers
 * "Daily request limit of 100 exceeded. Please try again tomorrow." for every
 * call, including the one for a transfer that really did arrive. Pressing once a
 * second spent that budget in under two minutes, so a paid code could never be
 * seen again until tomorrow: that is the "the money left my account but the KHQR
 * never closed" report.
 *
 * So the heartbeat starts at 5 s and backs off. A payment made in the first
 * minute costs about ten calls; a code nobody pays drops to one call every 30 s
 * instead of starving the whole day.
 */
const POLL_MS = 5000;

const POLL_SLOW_MS = 15000;

const POLL_IDLE_MS = 30000;

const POLL_SLOW_AFTER = 12; // ≈ 1 minute of "not found yet"

const POLL_IDLE_AFTER = 30; // ≈ 3 minutes: a trickle from here on

/**

 * The automatic check: **a heartbeat that presses the sheet's own button**, not a

 * chain of promises.

 *

 * The timer re-arms itself whether or not the previous request answered, so a

 * slow or never-answering `/bakong/check` can never stop the loop - that used to be

 * the reason a paid KHQR sat on screen until somebody nudged it. Ticks are not

 * free though: every press spends one of Bakong's 100 daily calls, so the rhythm

 * (`pollDelay`) is chosen to be affordable - a missed ask is the worse trade.

 */

function startPolling() {

    // One heartbeat at a time: a watcher re-arming us must never stack timers.
    if (pollingActive && (firstTickTimer || pollTimer)) return;

    stopPolling();

    // Only a live code is worth asking about. "props.open" is deliberately not
    // tested here: closing the sheet already tears the heartbeat down through
    // close(), while a momentary prop hiccup used to silence the loop for good.
    if (!isClient || successClosing || quotaStopped || !qr.value) return;

    pollingActive = true;

    // Someone who pays immediately should not wait a full beat.
    firstTickTimer = setTimeout(() => {

        firstTickTimer = null;

        autoClickNow();

        scheduleNextPoll();

    }, FIRST_TICK_MS);

    // One line per code so the console proves the heartbeat really is armed.
    console.info('[KHQR] auto-check armed - pressing "Check now" every ' + POLL_MS / 1000 + 's, backing off to ' + POLL_IDLE_MS / 1000 + 's');
}

/**
 * How long to wait before the next automatic press.
 *
 * Every answer that is not "paid" costs one of Bakong's 100 daily calls, so the
 * rhythm is earned: 5 s while the payer is most likely to be mid-transfer, 15 s
 * after a minute of silence, 30 s after three.
 */
function pollDelay() {

    if (checkAttempts.value >= POLL_IDLE_AFTER) return POLL_IDLE_MS;

    if (checkAttempts.value >= POLL_SLOW_AFTER) return POLL_SLOW_MS;

    return POLL_MS;

}

/**
 * Arms the next automatic press - one timer at a time.
 *
 * The next beat is scheduled here, by the timer itself, never awaited by the
 * request it fired: a slow or never-answering `/bakong/check` therefore cannot
 * stack timers, and it cannot silence the loop either.
 */
function scheduleNextPoll() {

    if (!pollingActive) return;

    if (pollTimer) clearTimeout(pollTimer);

    pollTimer = setTimeout(() => {

        pollTimer = null;

        if (!pollingActive) return;

        autoClickNow();

        scheduleNextPoll();

    }, pollDelay());

}

function stopPolling() {

    pollingActive = false;

    if (firstTickTimer) {

        clearTimeout(firstTickTimer);

        firstTickTimer = null;

    }

    if (pollTimer) {

        clearTimeout(pollTimer);

        pollTimer = null;

    }

}

/**

 * Presses "Check now" **on behalf of the payer**, once a second, until the money

 * lands - the whole point of the sheet is that nobody has to press anything.

 *

 * It really is a click on the rendered button (`checkBtn.click()`), so a hand tap

 * and this automatic press run the exact same path: the button's own `@click` →

 * `checkNow()` → `POST /bakong/check`. Nothing is booked by the click itself, so

 * pressing it a hundred times can only ever record one payment.

 */

function autoClickNow() {

    try {

        heartbeatTicks.value += 1;

        // Money in, or the sheet is already leaving: this is the end of the road.
        if (successClosing || settled.value) {

            lastSkip = 'paid';

            stopPolling();

            return;

        }

        // Bakong refused the day's calls: asking again would only be refused too.
        if (quotaStopped) {

            lastSkip = 'daily check limit reached';

            stopPolling();

            return;

        }

        // Every other mismatch only *skips* one beat - it must never disarm the
        // loop, because that is how an unpaid code sat there until a human moved.
        if (step.value !== 3 || method.value !== 'aba' || !qr.value) {

            lastSkip = 'step=' + step.value + ' method=' + method.value + ' qr=' + Boolean(qr.value);

            return;

        }

        if (checking.value) {

            lastSkip = 'previous check still in flight';

            return; // Never send a second request while the first is pending

        }

        lastSkip = '';

        const button = checkBtn.value;

        if (button && typeof button.click === 'function') {

            button.click();

            return;

        }

        // Before the button is on screen (or if it was swapped out): ask directly.

        checkNow();

    } catch (issue) {

        console.warn('Bakong automatic press failed:', issue);

    }

}

/**

 * What the button does - whether the page pressed it or a person did.

 *

 * `checking` keeps two asks from overlapping, and the stale guard frees that flag

 * when a request never comes back at all, so this can never wedge itself shut.

 */

function checkNow() {

    if (!qr.value || !props.bill?.id || successClosing) return;

    if (checking.value) {

        if (Date.now() - checkStartedAt <= CHECK_STALE_MS) return; // still on its way

        // Lost request: drop it, say so, and let this press ask again.

        checking.value = false;

        checkError.value = '';

        checkNote.value = 'The last check timed out — asking again';

    }

    Promise.resolve(checkQr()).catch((err) => {

        console.warn('Bakong check press failed:', err);

    });

}

/**

 * Local demo switch: with `?simulate_bakong=1` in the address bar the polling

 * asks the API to pretend the transfer has landed. The controller only honours

 * that flag when APP_ENV=local, so it can never fake a payment on production -

 * it just lets the auto-detect (and the sheet closing itself) be watched end to

 * end without a banking app and a real transfer.

 */

function bakongSimulation() {

    if (!isClient) return false;

    return new URLSearchParams(window.location.search).has('simulate_bakong');

}

/**

 * Checks Bakong whether the student has paid.

 * As soon as payment is confirmed the KHQR is closed and the sheet disappears.

 */

async function checkQr(extraParams = {}) {

    if (!qr.value || !props.bill?.id || checking.value || successClosing) return false;

    checking.value = true;

    checkStartedAt = Date.now();

    try {

        const answer = await api.post('/bakong/check', {

            md5: qr.value.md5,

            bill_id: props.bill.id,

            amount: amountNumber.value,

            currency: currency.value,

            exchange_rate: khrRate.value,

            ...(bakongSimulation() ? { simulate: true } : {}),

            ...extraParams,

        });

        if (answer?.paid) {

            toast.success(

                'Payment Received!',

                `${money(answer.payment?.amount || amountUsd.value)} settled instantly. Invoice issued.`,

            );

            finishBakong(answer.payment);

            return true;

        }

        // Every Bakong key is spent for now, or the code expired unpaid: no
        // further ask from here can succeed, so stop and say why. The server
        // keeps checking outstanding codes itself (bakong:reconcile), so a
        // transfer that did arrive is still booked without this tab.
        if (answer?.limited || answer?.expired) {

            quotaStopped = true;

            stopPolling();

            checkAttempts.value += 1;

            checkNote.value = '';

            checkError.value = answer?.message || 'Bakong checks are unavailable right now. Your payment will be recorded automatically.';

            return false;

        }

        // "Not yet": remember what Bakong said, and keep asking.

        checkAttempts.value += 1;

        checkError.value = '';

        checkNote.value = answer?.message || '';

        return false;

    } catch (issue) {

        /*

         * Keep polling quietly on a transient error, but never silently: a check

         * that never reaches the API is the usual reason a paid KHQR stays on

         * screen, and hiding it leaves the payer with a spinner that means nothing.

         */

        checkAttempts.value += 1;

        checkNote.value = '';

        checkError.value = checkFailureMessage(issue);

        console.warn('Bakong check...', issue?.message || issue);

        return false;

    } finally {

        checking.value = false;

    }

}

/**

 * Keeps the automatic check alive without anybody touching the screen.

 *

 * Called when the tab regains focus and when a page is restored from the

 * back/forward cache - the moments where a browser may have thrown the old timer

 * away. If the heartbeat is missing it is re-armed, and one press goes out

 * immediately so a payment made meanwhile is picked up at once.

 */

function keepChecking() {

    if (successClosing || quotaStopped || settled.value || step.value !== 3 || method.value !== 'aba' || !qr.value) return;

    if (!pollingActive) startPolling();

    autoClickNow();

}

/** Why one check failed, in one sentence a student or cashier can act on. */

function checkFailureMessage(issue) {

    const status = Number(issue?.status ?? issue?.response?.status ?? 0);

    if (status === 401 || status === 419 || isUnauthenticated(issue)) {

        return 'Your session expired — sign in again to keep checking this code.';

    }

    if (!status) {

        return 'The API is not answering the check. Is the backend running? Still retrying…';

    }

    if (status >= 500) {

        return 'The server could not answer the check (see laravel.log). Still retrying…';

    }

    return apiErrorMessage(issue, 'The payment check was refused. Still retrying…');

}

/* ----------------------------------------------------------------- Cash Submit */

async function submit() {

    if (!props.bill?.id) return;

    if (method.value === 'cash' && !canUseCash.value) return;

    paying.value = true;

    payError.value = '';

    try {

        const payment = await api.post('/payments', {

            bill_id: props.bill.id,

            amount: amountNumber.value,

            currency: currency.value,

            exchange_rate: currency.value === 'KHR' ? khrRate.value : 1,

            payment_method: method.value,

            reference_number: reference.value || null,

            notes: notes.value || null,

        });

        receipt.value = payment;

        toast.success('Payment recorded', `${money(payment?.amount || amountUsd.value)} to ${props.bill.bill_number}`);

        emit('paid', payment);

        step.value = 4;

        scrollReceiptToTop();

    } catch (issue) {

        payError.value = apiErrorMessage(issue, 'The payment could not be recorded.');

    } finally {

        paying.value = false;

    }

}

/* ----------------------------------------------------------- Invoice Actions */

/** Bring the top of the slip into view the moment it replaces the form. */

function scrollReceiptToTop() {

    if (!isClient) return;

    nextTick(() => {

        const el = document.getElementById('printable-pos-receipt');

        if (el) {

            el.closest('.overflow-y-auto')?.scrollTo({ top: 0, behavior: 'smooth' });

        }

    });

}

/**
 * Save the receipt as a file.
 *
 * `format` is `'pdf'` (a real document, 80mm wide, for records and printing) or
 * `'image'` (a PNG, for sending to a parent on Telegram). Both are drawn from
 * `receiptData`, so they carry the same numbers as the slip on screen.
 */

async function downloadReceipt(format) {

    if (!isClient || downloading.value) return;

    downloading.value = format;

    try {

        const fileName = format === 'pdf'

            ? await downloadReceiptPdf(receiptData.value)

            : await downloadReceiptImage(receiptData.value);

        toast.success('Receipt downloaded', fileName);

    } catch (issue) {

        console.error('Receipt download failed:', issue);

        toast.error('Download failed', issue?.message || 'The receipt could not be saved.');

    } finally {

        downloading.value = '';

    }

}

function printReceipt() {

    if (!isClient) return;

    window.print();

}

function copyReceiptNumber() {

    const num = receipt.value?.payment_number || 'PAYMENT';

    if (navigator?.clipboard) {

        navigator.clipboard.writeText(num);

        toast.success('Copied', `Receipt number ${num} copied`);

    }

}

function handleWindowFocus() {

    keepChecking();

}

/** Browsers throttle timers in background tabs, so coming back asks right away. */

function handleVisibilityChange() {

    if (document.visibilityState === 'visible') {

        handleWindowFocus();

    }

}

/** A page restored from the back/forward cache comes back with dead timers. */

function handlePageShow(event) {

    if (event?.persisted) {

        keepChecking();

    }

}

/* --------------------------------------------------------------- Lifecycle */

watch(

    () => props.open,

    async (isOpen) => {

        if (!isOpen) {

            stopPolling();

            return;

        }

        // A fresh opening starts a fresh KHQR.

        successClosing = false;

        settled.value = false;

        payError.value = '';

        reference.value = '';

        notes.value = '';

        method.value = 'aba';

        resetQr();

        loadBakong();

        // If the bill is already settled in full, immediately show the official POS receipt slip

        if (props.bill?.id && (parseFloat(props.bill.remaining_balance) <= 0 || props.bill.status === 'paid')) {

            try {

                const detailed = await api.get(`/bills/${props.bill.id}`);

                const payments = detailed?.payments || [];

                const latestPayment = payments[payments.length - 1];

                if (latestPayment) {

                    receipt.value = {

                        ...latestPayment,

                        bill: detailed,

                        student: detailed.student,

                    };

                    step.value = 4;

                    return;

                }

            } catch (e) {

                console.warn('Could not auto-load receipt for settled bill:', e);

            }

        }

        step.value = 1;

        prefill();

    },

);

watch(

    () => props.bill?.id,

    () => {

        if (!props.open) return;

        resetQr();

        prefill();

    },

);

if (isClient) {

    window.addEventListener('focus', handleWindowFocus);

    window.addEventListener('pageshow', handlePageShow);

    document.addEventListener('visibilitychange', handleVisibilityChange);

}

/**
 * Self-healing heartbeat: whichever path puts a code on screen - buildQr, a
 * restored page, a step change - the automatic check is armed straight after
 * it. If a timer is ever lost, the next state change puts it back, because the
 * payer must never be the one who has to notice that checking stopped.
 */
watch([qr, settled], () => {

    if (qr.value && !settled.value) startPolling();

});

watch([step, method], () => {

    if (step.value === 3 && method.value === 'aba') startPolling();

});

/** Console handle: `__dormpayKhqr()` says whether the heartbeat is alive. */
if (isClient) {

    window.__dormpayKhqr = () => ({
        open: props.open,
        step: step.value,
        method: method.value,
        hasQr: Boolean(qr.value),
        settled: settled.value,
        polling: pollingActive,

        every: `${Math.round(pollDelay() / 1000)}s`,

        limited: quotaStopped,
        ticks: heartbeatTicks.value,
        attempts: checkAttempts.value,
        lastSkip,
        note: checkNote.value,
        error: checkError.value,
    });

}


onBeforeUnmount(() => {

    stopPolling();

    if (closeTimeout) {

        clearTimeout(closeTimeout);

        closeTimeout = null;

    }

    if (isClient) {

        window.removeEventListener('focus', handleWindowFocus);

        window.removeEventListener('pageshow', handlePageShow);

        document.removeEventListener('visibilitychange', handleVisibilityChange);

    }

});

</script>

<style scoped>

@media print {

    :global(body *) {

        visibility: hidden !important;

    }

    #printable-pos-receipt,

    #printable-pos-receipt * {

        visibility: visible !important;

    }

    #printable-pos-receipt {

        position: fixed !important;

        left: 50% !important;

        top: 0 !important;

        transform: translateX(-50%) !important;

        width: 80mm !important;

        max-width: 80mm !important;

        padding: 4mm !important;

        margin: 0 !important;

        box-shadow: none !important;

        border: none !important;

        background: #fff !important;

        color: #000 !important;

    }

}

</style>
