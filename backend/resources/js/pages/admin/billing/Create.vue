<template>
  <div class="mx-auto max-w-6xl">
    <AppPageHeader
      title="Create Invoice"
      subtitle="Three steps: the room, the month's amounts, then the students who are billed."
    >
      <template #actions>
        <AppButton variant="secondary" to="/admin/billing">Back to invoices</AppButton>
      </template>
    </AppPageHeader>

    <!-- The flow, so the office can see at a glance how far along it is -->
    <ol class="mb-5 flex flex-wrap items-center gap-x-3 gap-y-2 text-xs font-semibold text-slate-500">
      <li class="flex items-center gap-2"><span :class="stepTone(Boolean(room))">1</span>Room &amp; month</li>
      <li aria-hidden="true" class="text-slate-300">/</li>
      <li class="flex items-center gap-2"><span :class="stepTone(Boolean(room))">2</span>Reading &amp; extras</li>
      <li aria-hidden="true" class="text-slate-300">/</li>
      <li class="flex items-center gap-2"><span :class="stepTone(pick.length > 0)">3</span>Students</li>
      <li class="ml-auto hidden text-[11px] font-normal text-slate-400 sm:block">
        A half-typed invoice is kept in this tab: a step over to a student page and back loses nothing.
      </li>
    </ol>

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-[minmax(0,1fr)_20rem]">
      <form class="min-w-0 space-y-5" @submit.prevent="save">
        <!-- 1. Where and when: a floor, one of its rooms, and the month -->
        <section class="card">
          <div class="card-header">
            <div class="flex items-center gap-3">
              <span :class="stepTone(Boolean(room))">1</span>
              <div>
                <h2 class="card-title">Where and when</h2>
                <p class="text-[11px] text-slate-400">The floor, the room and the month this invoice covers.</p>
              </div>
            </div>
            <AppBadge
              v-if="room"
              :label="'Room ' + room.room_number + ' · ' + occupantsCount + ' student(s)'"
              tone="indigo"
            />
          </div>

          <div class="card-body grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <AppSelect v-model="form.floor" label="Floor" :options="floorOptions" placeholder="Select floor" required />
            <AppSelect
              v-model="form.room_id"
              label="Room"
              :options="roomOptions"
              :disabled="!form.floor"
              placeholder="Select room"
              required
            />
            <AppSelect v-model="form.month" label="Month" :options="monthOptions" />
            <AppInput v-model="form.year" type="number" label="Year" />
            <AppInput
              v-model="form.due_date"
              type="date"
              label="Due date"
              wrapper-class="sm:col-span-2 lg:col-span-1"
              hint="Rent falls due on the 5th - change it when this month is different."
            />
          </div>

          <div v-if="!floorOptions.length" class="card-body pt-0">
            <p class="rounded-xl border border-amber-100 bg-amber-50 p-4 text-sm text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
              No room has a student in it yet - assign beds first, then come back.
            </p>
          </div>

          <!-- Once a room is picked, its rules sit right under the pickers -->
          <div v-if="room" class="border-t border-slate-100 p-4 dark:border-slate-700 sm:p-5">
            <div class="rounded-xl border border-indigo-100 bg-indigo-50 p-4 dark:border-indigo-500/30 dark:bg-indigo-500/10">
              <div class="flex flex-wrap items-start justify-between gap-2">
                <div class="min-w-0">
                  <p class="text-sm font-semibold text-indigo-900 dark:text-indigo-200">
                    {{ room.floor }} - Room {{ room.room_number }}
                    <span class="font-normal">· room rate {{ formatMoney(room.standard_rent) }}</span>
                  </p>
                  <p class="mt-1 text-xs leading-relaxed text-indigo-800 dark:text-indigo-300">{{ ruleSentence }}</p>
                </div>
                <AppBadge :label="isPrivate ? 'Private room' : 'Room rules'" tone="green" />
              </div>

              <dl class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-4">
                <div class="rounded-lg bg-white p-2.5 dark:bg-slate-800">
                  <dt class="text-[11px] text-slate-500">{{ isPrivate ? 'Rent (whole room)' : 'Rent / person' }}</dt>
                  <dd class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ formatMoney(rentPerPerson) }}</dd>
                </div>
                <div class="rounded-lg bg-white p-2.5 dark:bg-slate-800">
                  <dt class="text-[11px] text-slate-500">Water / person</dt>
                  <dd class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ formatMoney(waterPerPerson) }}</dd>
                </div>
                <div class="rounded-lg bg-white p-2.5 dark:bg-slate-800">
                  <dt class="text-[11px] text-slate-500">
                    {{ occupantsCount > 1 ? 'Electricity / person' : 'Electricity (whole bill)' }}
                  </dt>
                  <dd class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ formatMoney(electricityShare) }}</dd>
                </div>
                <div class="rounded-lg bg-white p-2.5 dark:bg-slate-800">
                  <dt class="text-[11px] text-slate-500">Per person, before extras</dt>
                  <dd class="text-sm font-bold text-indigo-700 dark:text-indigo-300">{{ formatMoney(perPersonTotal) }}</dd>
                </div>
              </dl>

              <!-- The extras typed under "Extras for the room", so the whole
                   price of one student sits in one place. Each of these is a
                   bill of the room as a whole, so the figures here are one
                   student's share of it - the way the electricity share is. -->
              <p class="mt-3 text-[11px] font-semibold uppercase tracking-wide text-indigo-700/80 dark:text-indigo-300/80">
                Extras for every invoice ·
                {{ occupantsCount > 1 ? 'divided between ' + occupantsCount + ' occupants' : 'nothing to divide' }}
              </p>
              <dl class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-4">
                <div class="rounded-lg bg-white p-2.5 dark:bg-slate-800">
                  <dt class="text-[11px] text-slate-500">Internet / person</dt>
                  <dd class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ formatMoney(extrasPerPerson.internet) }}</dd>
                </div>
                <div class="rounded-lg bg-white p-2.5 dark:bg-slate-800">
                  <dt class="text-[11px] text-slate-500">Cleaning / person</dt>
                  <dd class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ formatMoney(extrasPerPerson.cleaning) }}</dd>
                </div>
                <div class="rounded-lg bg-white p-2.5 dark:bg-slate-800">
                  <dt class="text-[11px] text-slate-500">Other charges / person</dt>
                  <dd class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ formatMoney(extrasPerPerson.other_charges) }}</dd>
                </div>
                <div class="rounded-lg bg-white p-2.5 dark:bg-slate-800">
                  <dt class="text-[11px] text-slate-500">Late fees, all students</dt>
                  <dd class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ formatMoney(roomLateFees) }}</dd>
                </div>
              </dl>

              <p class="mt-2 text-[11px] leading-relaxed text-indigo-700/80 dark:text-indigo-300/80">
                A late fee is not shared: it belongs to one student, is typed on their own row in step 3, and stays
                on their invoice alone.
              </p>

              <p v-if="extrasSplitNote" class="mt-2 text-[11px] leading-relaxed text-indigo-700/80 dark:text-indigo-300/80">
                {{ extrasSplitNote }}
              </p>

              <dl class="mt-2 flex flex-wrap items-baseline justify-between gap-2 rounded-lg bg-white p-2.5 dark:bg-slate-800">
                <dt class="text-[11px] text-slate-500">Per person, with extras</dt>
                <dd class="text-sm font-bold text-indigo-700 dark:text-indigo-300">{{ formatMoney(perPersonWithExtras) }}</dd>
              </dl>
            </div>
          </div>
        </section>

        <!-- Nothing can be billed until a room is picked -->
        <section v-if="!room" class="card">
          <div class="card-body flex flex-col items-center gap-1.5 py-10 text-center">
            <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
              <AppIcon name="MapPin" :size="20" />
            </span>
            <p class="mt-1 text-sm font-semibold text-slate-700">Pick a room to begin</p>
            <p class="max-w-sm text-xs leading-relaxed text-slate-400">
              The room decides the rent, the water and how the electricity is split; then tick the students
              who should be billed.
            </p>
          </div>
        </section>

        <!-- 2. What this month costs: the meter reading, then the extras -->
        <section v-if="room" class="card">
          <div class="card-header">
            <div class="flex items-center gap-3">
              <span :class="stepTone(true)">2</span>
              <div>
                <h2 class="card-title">Reading and extras</h2>
                <p class="text-[11px] text-slate-400">Type either electricity box - the other one follows.</p>
              </div>
            </div>
            <AppBadge :label="formatMoney(electricityShare) + ' / student'" tone="blue" />
          </div>

          <div class="card-body">
            <p class="label">{{ occupantsCount > 1 ? 'Electricity for the room (divided)' : 'Electricity (the whole bill)' }}</p>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
              <AppInput
                v-model="form.units"
                type="number"
                min="0"
                step="0.1"
                label="Units used (kWh)"
                icon="Zap"
                :hint="'Billed at ' + formatMoney(rates.electricity_rate) + ' per unit'"
              />
              <AppInput
                v-model="form.room_electricity_total"
                type="number"
                min="0"
                step="0.01"
                label="Electric (USD)"
                icon="DollarSign"
                :hint="electricityTotalHint"
              />
            </div>
            <p
              v-if="occupantsCount > 1"
              class="mt-3 flex flex-wrap items-center gap-x-2 gap-y-1 rounded-xl bg-slate-50 p-3 text-xs text-slate-500 dark:bg-slate-900/40"
            >
              <AppIcon name="User" :size="12" class="text-slate-400" />
              <span>
                {{ formatMoney(roomElectricityTotal) }} for the room, split between {{ occupantsCount }}:
                <span class="font-semibold text-slate-700">{{ formatMoney(electricityShare) }} each.</span>
              </span>
            </p>
            <p
              v-else
              class="mt-3 flex items-center gap-2 rounded-xl bg-indigo-50 p-3 text-xs font-semibold text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300"
            >
              <AppIcon name="Info" :size="12" />
              Living alone: nothing is divided - this student pays the whole {{ formatMoney(roomElectricityTotal) }}.
            </p>
          </div>

          <!-- Optional extras: nothing is added unless it is typed here. What
               is typed is what the room pays, so it is divided between the
               occupants exactly like the electricity bill. -->
          <div class="card-body border-t border-slate-100 dark:border-slate-700">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
              <p class="label mb-0">Extras for the whole room (optional)</p>
              <span class="text-[11px] text-slate-400">
                {{ occupantsCount > 1 ? 'Divided between ' + occupantsCount + ' occupants' : 'The whole amount' }}
                · leave 0 to skip
              </span>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
              <div v-for="field in extraFields" :key="field.key">
                <AppInput
                  v-model="form[field.key]"
                  type="number"
                  min="0"
                  step="0.01"
                  :label="field.label"
                  :icon="field.icon"
                  :hint="extraHint(field.key)"
                />
                <button
                  v-if="field.setting && Number(rates[field.setting]) > 0 && !Number(form[field.key])"
                  type="button"
                  class="mt-1.5 text-left text-[11px] font-semibold text-indigo-600 hover:text-indigo-700"
                  @click="useSuggested(field.key, field.setting)"
                >
                  Use {{ formatMoney(suggestedRoomTotal(field.setting)) }} for the room
                  ({{ formatMoney(rates[field.setting]) }} per person)
                </button>
              </div>
            </div>

            <p class="mt-3 text-xs leading-relaxed text-slate-400">
              No discount is typed here: the room-wide, individual and comprehensive ones are set above and in
              the student rows, and every invoice picks them up on its own. Late fees are not typed here either:
              each student's own late fee is set on their row in step 3, so it never lands on anybody else's
              invoice.
            </p>
          </div>
        </section>

        <!-- The room-wide discount: the whole room, this one month -->
        <section v-if="room" class="card border-amber-200 dark:border-amber-500/30">
          <button
            type="button"
            class="card-header w-full text-left"
            :aria-expanded="showRoomDiscount"
            @click="showRoomDiscount = !showRoomDiscount"
          >
            <span class="flex items-center gap-3">
              <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300">
                <AppIcon name="Sparkles" :size="14" />
              </span>
              <span class="min-w-0">
                <span class="block card-title">Room-wide discount (optional)</span>
                <span class="block text-[11px] text-slate-400">
                  Comes off every student in Room {{ room.room_number }} on this invoice, {{ form.month }} only
                </span>
              </span>
            </span>
            <span class="flex shrink-0 items-center gap-2">
              <AppBadge
                :label="roomDiscountLabel ? 'Room-wide ' + roomDiscountLabel : 'None'"
                :tone="roomDiscountLabel ? 'amber' : 'slate'"
              />
              <AppIcon :name="showRoomDiscount ? 'ChevronDown' : 'ChevronRight'" :size="12" class="text-slate-400" />
            </span>
          </button>

          <div v-if="showRoomDiscount" class="card-body">
            <p class="rounded-xl bg-slate-50 p-3 text-xs leading-relaxed text-slate-500 dark:bg-slate-900/40">
              Give it cost by cost: tick the rent and type 20% off it, tick the water and type 40% off that -
              every cost carries its own kind and its own figure, side by side. Tick "Discount everything" on
              its own when the same figure comes off the lot: it is one tick and one figure over every cost at
              once, and a cost you tick as well keeps its own kind and its own figure for itself.
              A percentage is each student's own share of the month; a fixed amount is what the room as a whole
              saves, so it is divided between the students living here. What they still owe from earlier months
              and the late fees are not touched - give a student a comprehensive discount for that.
            </p>

            <!-- Cost by cost: tick every cost this discount comes off, and give
                 each of them its own kind and figure - 20% off the rent and 40%
                 off the water, side by side. "Discount everything" stands first,
                 one tick and one figure over the lot at once. -->
            <div class="mt-3 overflow-hidden rounded-xl border border-slate-200 dark:border-slate-700">
              <div class="hidden grid-cols-[1.3fr_1fr_0.9fr] items-center gap-3 border-b border-slate-100 bg-slate-50 px-3 py-2 text-[11px] font-semibold uppercase tracking-wide text-slate-400 sm:grid dark:border-slate-700 dark:bg-slate-900/40">
                <span>Cost</span>
                <span>Kind</span>
                <span>Off</span>
              </div>
              <div
                v-for="row in roomDiscount.rows"
                :key="row.key"
                class="grid grid-cols-1 gap-2 border-b border-slate-100 px-3 py-3 last:border-0 sm:grid-cols-[1.3fr_1fr_0.9fr] sm:items-center sm:gap-3 sm:py-2 dark:border-slate-700"
                :class="row.key === 'all' ? 'bg-indigo-50/60 dark:bg-indigo-500/10' : ''"
              >
                <label class="tick-flat" :class="row.on ? 'tick-flat-on' : ''">
                  <input type="checkbox" :checked="row.on" @change="tickRule(row, $event.target.checked)" />
                  <span class="tick-box" :class="{ 'tick-box-on': row.on }">
                    <AppIcon name="Check" :size="11" />
                  </span>
                  <span class="tick-title">{{ row.label }}</span>
                </label>
                <AppSelect
                  v-model="row.discount_type"
                  :options="discountTypeOptions"
                  :disabled="!row.on"
                />
                <AppInput
                  v-model="row.value"
                  type="number"
                  min="0"
                  step="0.01"
                  size="sm"
                  :disabled="!row.on"
                  :placeholder="row.discount_type === 'percent' ? '%' : '$'"
                />
              </div>
            </div>

            <AppInput
              v-model="roomDiscount.discount_note"
              class="mt-3"
              label="Reason (optional)"
              placeholder="Whole room, agreed with the office..."
            />

            <p v-if="roomDiscountSplitNote" class="mt-2 text-xs leading-relaxed font-medium text-amber-700 dark:text-amber-300">
              {{ roomDiscountSplitNote }}
            </p>

            <label
              v-if="roomDiscountTicked && roomHasBills"
              class="tick mt-3"
              :class="roomDiscount.apply_to_bill ? 'tick-on' : ''"
            >
              <input v-model="roomDiscount.apply_to_bill" type="checkbox" />
              <span class="tick-box" :class="{ 'tick-box-on': roomDiscount.apply_to_bill }">
                <AppIcon name="Check" :size="11" />
              </span>
              <span class="min-w-0">
                <span class="tick-title">
                  Put it on the invoices that already exist for {{ form.month }} as well.
                </span>
                <span class="tick-hint">An invoice a student has already paid stays exactly as it was.</span>
              </span>
            </label>

            <div class="mt-3 flex flex-wrap items-center gap-2">
              <AppButton size="sm" :loading="savingRoomDiscount" @click="saveRoomDiscount()">Save room discount</AppButton>
              <AppButton
                v-if="roomDiscountLabel"
                size="sm"
                variant="secondary"
                :disabled="savingRoomDiscount"
                @click="removeRoomDiscount"
              >
                Remove
              </AppButton>
              <span v-if="roomDiscountSaved" class="text-xs font-semibold text-emerald-600">{{ roomDiscountSaved }}</span>
            </div>
            <p v-if="roomDiscountError" class="mt-2 text-xs text-rose-600">{{ roomDiscountError }}</p>
            <p
              v-else-if="roomDiscountUntickNote"
              class="mt-2 text-xs leading-relaxed font-medium text-amber-700 dark:text-amber-300"
            >
              {{ roomDiscountUntickNote }}
            </p>
          </div>
        </section>

        <!-- 3. Who gets an invoice: every tick makes one, with its own discounts -->
        <section v-if="room" class="card">
          <div class="card-header">
            <div class="flex items-center gap-3">
              <span :class="stepTone(pick.length > 0)">3</span>
              <div>
                <h2 class="card-title">Who gets an invoice</h2>
                <p class="text-[11px] text-slate-400">
                  {{ pick.length }} of {{ occupantsCount }} ticked · the room-wide discount is already in these figures
                </p>
              </div>
            </div>
            <button
              type="button"
              class="shrink-0 text-xs font-semibold text-indigo-600 hover:text-indigo-700"
              @click="toggleAll"
            >
              {{ pick.length === occupantsCount ? 'Clear all' : 'Select all' }}
            </button>
          </div>

          <div class="card-body space-y-2">
            <!-- Every student can carry three discounts: the room-wide one above,
                 their own individual one for this month, and the comprehensive one
                 that also reaches what they still owe. Each row opens its own
                 editor, and the full page opens inside the app itself - no new tab
                 and no reload, and everything typed here is still here on the way
                 back. -->
            <div
              v-for="o in occupants"
              :key="o.student_id"
              class="rounded-xl border transition-colors"
              :class="pick.includes(o.student_id)
                ? 'border-indigo-200 bg-indigo-50 dark:border-indigo-500/40 dark:bg-indigo-500/10'
                : 'border-slate-200 hover:border-slate-300'"
            >
              <div class="flex items-start gap-3 p-3">
                <label class="-m-1 flex shrink-0 cursor-pointer items-center justify-center p-1">
                  <input
                    :id="'pick-' + o.student_id"
                    :checked="pick.includes(o.student_id)"
                    type="checkbox"
                    class="sr-only"
                    @change="toggle(o.student_id)"
                  />
                  <span class="tick-box tick-box-lg" :class="{ 'tick-box-on': pick.includes(o.student_id) }">
                    <AppIcon name="Check" :size="12" />
                  </span>
                </label>
                <label :for="'pick-' + o.student_id" class="flex min-w-0 flex-1 cursor-pointer items-center gap-2.5">
                  <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-xs font-bold text-indigo-700">
                    {{ initials(o.name) }}
                  </span>
                  <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm font-semibold text-slate-700">{{ o.name }}</span>
                    <span class="block text-[11px] text-slate-400">
                      Bed {{ o.bed_number }}
                      <template v-if="o.outstanding > 0"> · owes {{ formatMoney(o.outstanding) }}</template>
                      <template v-if="o.existing_bill"> · invoice already made</template>
                    </span>
                  </span>
                </label>
                <span class="shrink-0 text-right">
                  <span class="block text-sm font-bold text-slate-800">{{ formatMoney(studentTotal(o)) }}</span>
                  <span v-if="storyFor(o).discount > 0" class="block text-[11px] font-semibold text-emerald-600">
                    -{{ formatMoney(storyFor(o).discount) }}
                  </span>
                </span>
              </div>

              <div class="flex flex-wrap items-center gap-2 px-3 pb-3 pl-8">
                <AppBadge v-if="roomDiscountLabel" :label="'Room-wide ' + roomDiscountLabel" tone="indigo" />
                <AppBadge v-if="monthLabel(o)" :label="'This month ' + monthLabel(o)" tone="green" />
                <AppBadge v-if="personalLabel(o)" :label="'Every invoice ' + personalLabel(o)" tone="amber" />
                <span
                  v-if="!roomDiscountLabel && !monthLabel(o) && !personalLabel(o)"
                  class="text-[11px] text-slate-400"
                >
                  No discount on this bill
                </span>
                <AppButton size="sm" variant="secondary" @click="openEditor(o)">
                  {{ storyFor(o).discount > 0 ? 'Change discount' : 'Add discount' }}
                </AppButton>
                <!-- A late fee belongs to one student alone: it is typed here, on
                     their own row, and is never divided between the room's
                     occupants the way the electricity and the fees are. -->
                <span class="ml-auto flex items-center gap-2">
                  <span class="text-[11px] font-semibold text-slate-500">Late fee</span>
                  <AppInput
                    v-model="lateFees[o.student_id]"
                    type="number"
                    min="0"
                    step="0.01"
                    size="sm"
                    placeholder="0.00"
                    wrapper-class="w-28"
                  />
                </span>
                <!-- <router-link
                  :to="'/admin/billing/discount/' + o.student_id"
                  class="inline-flex items-center gap-1 text-xs font-semibold text-indigo-600 hover:text-indigo-700"
                >
                  Full page <AppIcon name="ChevronRight" :size="10" />
                </router-link> -->
              </div>

              <!-- Cost by cost: which cost each part of the discount comes off,
                   exactly as it will be printed on the invoice. -->
              <div v-if="discountLines(o).length" class="flex flex-wrap items-center gap-x-2 gap-y-1 px-3 pb-3 pl-8">
                <span
                  v-for="line in discountLines(o)"
                  :key="line.key"
                  class="rounded-md bg-emerald-50 px-1.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300"
                >
                  {{ line.label }} −{{ formatMoney(line.off) }}
                </span>
              </div>

              <!-- This one student's own discount: for the month, or for every
                   invoice they will ever get. -->
              <div
                v-if="editor.studentId === o.student_id"
                class="mx-3 mb-3 rounded-xl border border-slate-200 bg-white p-3 dark:border-slate-700 dark:bg-slate-900/40 sm:p-4"
              >
                <div class="flex items-start justify-between gap-2">
                  <h4 class="text-sm font-semibold text-slate-800">Discount for {{ o.name }}</h4>
                  <button
                    type="button"
                    class="-mr-1 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                    aria-label="Close"
                    @click="closeEditor"
                  >
                    <AppIcon name="X" :size="14" />
                  </button>
                </div>

                <!-- Cost by cost: tick every cost this discount comes off, and
                     give each of them its own kind and figure. "Discount
                     everything" stands first, one tick and one figure over the
                     lot at once; a cost ticked below keeps its own. -->
                <AppSelect v-model="editor.scope" label="Which discount" :options="personalChoiceOptions" />

                <div class="mt-3 overflow-hidden rounded-xl border border-slate-200 dark:border-slate-700">
                  <div class="hidden grid-cols-[1.3fr_1fr_0.9fr] items-center gap-3 border-b border-slate-100 bg-slate-50 px-3 py-2 text-[11px] font-semibold uppercase tracking-wide text-slate-400 sm:grid dark:border-slate-700 dark:bg-slate-900/40">
                    <span>Cost</span>
                    <span>Kind</span>
                    <span>Off</span>
                  </div>
                  <div
                    v-for="row in editor.rows"
                    :key="row.key"
                    class="grid grid-cols-1 gap-2 border-b border-slate-100 px-3 py-3 last:border-0 sm:grid-cols-[1.3fr_1fr_0.9fr] sm:items-center sm:gap-3 sm:py-2 dark:border-slate-700"
                    :class="row.key === 'all' ? 'bg-indigo-50/60 dark:bg-indigo-500/10' : ''"
                  >
                    <label class="tick-flat" :class="row.on ? 'tick-flat-on' : ''">
                      <input type="checkbox" :checked="row.on" @change="tickRule(row, $event.target.checked)" />
                      <span class="tick-box" :class="{ 'tick-box-on': row.on }">
                        <AppIcon name="Check" :size="11" />
                      </span>
                      <span class="tick-title">{{ row.label }}</span>
                    </label>
                    <AppSelect
                      v-model="row.discount_type"
                      :options="discountTypeOptions"
                      :disabled="!row.on"
                    />
                    <AppInput
                      v-model="row.value"
                      type="number"
                      min="0"
                      step="0.01"
                      size="sm"
                      :disabled="!row.on"
                      :placeholder="row.discount_type === 'percent' ? '%' : '$'"
                    />
                  </div>
                </div>

                <AppInput
                  v-model="editor.discount_note"
                  class="mt-3"
                  label="Reason (optional)"
                  placeholder="Scholarship, agreed with the office..."
                />

                <p class="mt-2 text-xs leading-relaxed text-slate-400">{{ editorHint }}</p>

                <label
                  v-if="editorTicked && o.existing_bill"
                  class="tick mt-2"
                  :class="editor.apply_to_bill ? 'tick-on' : ''"
                >
                  <input v-model="editor.apply_to_bill" type="checkbox" />
                  <span class="tick-box" :class="{ 'tick-box-on': editor.apply_to_bill }">
                    <AppIcon name="Check" :size="11" />
                  </span>
                  <span class="min-w-0">
                    <span class="tick-title">
                      Put it on the invoice that already exists for {{ form.month }} as well.
                    </span>
                    <span class="tick-hint">An invoice this student has already paid stays exactly as it was.</span>
                  </span>
                </label>

                <div class="mt-3 flex flex-wrap items-center gap-2">
                  <AppButton size="sm" :loading="savingDiscount" @click="saveStudentDiscount(o)">Save discount</AppButton>
                  <AppButton
                    v-if="editorCanRemove"
                    size="sm"
                    variant="secondary"
                    :disabled="savingDiscount"
                    @click="removeStudentDiscount(o)"
                  >
                    Remove
                  </AppButton>
                  <AppButton size="sm" variant="secondary" :disabled="savingDiscount" @click="closeEditor">Cancel</AppButton>
                  <span v-if="discountSavedFor === o.student_id" class="text-xs font-semibold text-emerald-600">
                    Saved.
                  </span>
                  <span v-else-if="discountRemovedFor === o.student_id" class="text-xs font-semibold text-slate-500">
                    Removed.
                  </span>
                </div>
                <p v-if="discountError" class="mt-2 text-xs text-rose-600">{{ discountError }}</p>
                <p
                  v-else-if="editorUntickNote"
                  class="mt-2 text-xs leading-relaxed font-medium text-amber-700 dark:text-amber-300"
                >
                  {{ editorUntickNote }}
                </p>
              </div>
            </div>

            <p class="pt-1 text-xs leading-relaxed text-slate-400">
              Three discounts can come off an invoice: the room-wide one above, this student's own one for the
              month, and their comprehensive one. {{ discountedCount }} of {{ occupantsCount }} in this room carry one.
            </p>
          </div>
        </section>
      </form>

      <!-- The running total: under the whole form on a narrow screen, and staying
           in view beside it on a wide one. The action lives here, so the figures
           and the button that uses them are never far apart. -->
      <aside class="min-w-0">
        <div class="space-y-4 xl:sticky xl:top-20">
          <section class="card">
            <div class="card-header">
              <div class="min-w-0">
                <h2 class="card-title">This run</h2>
                <p class="truncate text-[11px] text-slate-400">
                  {{ form.month }} {{ form.year }}<template v-if="room"> · Room {{ room.room_number }}</template>
                </p>
              </div>
              <AppBadge
                :label="pick.length + '/' + occupantsCount + ' ticked'"
                :tone="pick.length ? 'indigo' : 'slate'"
              />
            </div>

            <div class="card-body">
              <template v-if="pick.length">
                <dl class="space-y-1.5">
                  <div v-for="row in pickedBreakdown.rows" :key="row.key" class="flex items-baseline justify-between gap-3">
                    <dt class="min-w-0 truncate text-xs text-slate-500">{{ row.label }}</dt>
                    <dd class="shrink-0 text-xs font-semibold text-slate-700 dark:text-slate-200">{{ formatMoney(row.amount) }}</dd>
                  </div>
                </dl>

                <div
                  v-if="pickedBreakdown.discount > 0"
                  class="mt-2 flex items-baseline justify-between gap-3 border-t border-slate-100 pt-2 dark:border-slate-700"
                >
                  <dt class="text-xs font-semibold text-emerald-600">Discounts</dt>
                  <dd class="text-xs font-semibold text-emerald-600">-{{ formatMoney(pickedBreakdown.discount) }}</dd>
                </div>

                <div class="mt-3 flex items-baseline justify-between gap-3 border-t border-slate-200 pt-3 dark:border-slate-700">
                  <span class="text-sm font-semibold text-slate-700 dark:text-slate-200">Total to invoice</span>
                  <span class="text-xl font-bold text-slate-800 dark:text-slate-100">{{ formatMoney(selectedTotal) }}</span>
                </div>

                <p v-if="pickedStudentsOutstanding > 0" class="mt-1.5 text-[11px] leading-relaxed text-slate-400">
                  {{ formatMoney(pickedStudentsOutstanding) }} of this is what they still owe from earlier months,
                  and it is not discounted unless a student carries a comprehensive one.
                </p>
              </template>

              <p v-else class="rounded-xl bg-slate-50 p-3 text-xs leading-relaxed text-slate-500 dark:bg-slate-900/40">
                {{ room ? 'Tick the students who should be billed and their totals appear here.' : 'Pick a room, then the students: the totals appear here.' }}
              </p>
            </div>

            <div class="card-body space-y-2 border-t border-slate-100 dark:border-slate-700">
              <p v-if="saveError" class="text-sm text-rose-600">{{ saveError }}</p>
              <!-- Said before the review opens, so a run with nothing to write
                   is not mistaken for a broken button. -->
              <p
                v-if="pick.length && !reviewNew.length"
                class="rounded-xl border border-amber-200 bg-amber-50 p-2.5 text-[11px] leading-relaxed text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200"
              >
                Every ticked student already has an invoice for {{ form.month }} {{ form.year }}. The review
                will still show it, but nothing new can be written: an existing invoice is never overwritten.
                Pick another month, or remove those invoices in Billing first.
              </p>
              <AppButton :disabled="!room || !pick.length" block @click="review">
                {{ pick.length > 1 ? 'Review ' + pick.length + ' invoices' : 'Review the invoice' }}
              </AppButton>
              <p class="text-[11px] leading-relaxed text-slate-400">
                Every student's invoice and the room's own bill are shown first: a figure that reads wrong is
                changed on the form, and nothing is written until it is confirmed there.
              </p>
              <AppButton variant="secondary" to="/admin/billing" block @click="forgetDraft()">Cancel</AppButton>
            </div>
          </section>
        </div>
      </aside>
    </div>

    <!--
      What is about to be written, before anything is written: the room's own
      bill for the month, then one card per student with the invoice they will
      get - cost by cost, the discount that comes off each cost, and what is
      left of it. A figure that reads wrong is put right by going back to the
      form, and nothing is created until it is confirmed here.
    -->
    <AppModal v-model="reviewOpen" size="xl" :title="reviewTitle">
      <div class="space-y-4">
        <p
          v-if="saveError"
          class="rounded-xl border border-rose-100 bg-rose-50 p-3 text-sm text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-200"
        >
          {{ saveError }}
        </p>

        <!--
          What this run will write. When every ticked student already has an
          invoice for the month there is nothing to confirm, so the reason is
          spelled out here - and again beside the button below - instead of
          leaving a greyed-out "Create invoice" to be guessed at. Nothing is
          ever overwritten: a month that is already invoiced has to be cleared in
          Billing first, or another month picked.
        -->
        <div
          class="rounded-xl border p-3 text-xs leading-relaxed"
          :class="reviewNew.length
            ? 'border-slate-100 bg-slate-50 text-slate-500 dark:border-slate-700 dark:bg-slate-900/40'
            : 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200'"
        >
          <p v-if="reviewNew.length" class="font-medium text-slate-700 dark:text-slate-200">
            {{ reviewNew.length }}{{ reviewNew.length > 1 ? ' invoices' : ' invoice' }} will be written,
            together {{ formatMoney(reviewNewTotal) }}.
          </p>
          <p v-else class="font-semibold">Nothing to write for {{ form.month }} {{ form.year }}.</p>

          <p v-if="reviewExistingNote" class="mt-1">{{ reviewExistingNote }}</p>

          <p v-if="!reviewNew.length" class="mt-1">
            To bill
            {{ reviewExisting.length > 1 ? 'them' : 'this student' }} again, pick a month with no invoices
            yet on the form - or remove
            {{ reviewExisting.length > 1 ? 'those invoices' : 'that invoice' }}
            under Billing first.
          </p>

          <p class="mt-2 text-slate-400 dark:text-slate-400">
            Nothing has been saved yet: "Back and edit" changes nothing at all.
          </p>
        </div>

        <!-- The room as a whole: everything the room is charged this month, so
             the split between its occupants can be checked at a glance. -->
        <section class="rounded-xl border border-indigo-100 bg-white p-4 dark:border-indigo-500/30 dark:bg-slate-900/40">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <h4 class="text-sm font-semibold text-slate-800 dark:text-slate-100">
              The room · Room {{ room ? room.room_number : '' }} · {{ form.month }} {{ form.year }}
            </h4>
            <AppBadge :label="occupantsCount + ' student(s)'" tone="indigo" />
          </div>

          <dl class="mt-3 space-y-1.5">
            <div v-for="row in reviewRoomRows" :key="row.label" class="flex items-baseline justify-between gap-3">
              <dt class="min-w-0 text-xs text-slate-500">
                {{ row.label }}
                <span class="block text-[11px] text-slate-400">{{ row.note }}</span>
              </dt>
              <dd class="shrink-0 text-xs font-semibold text-slate-700 dark:text-slate-200">
                {{ formatMoney(row.amount) }}
              </dd>
            </div>
          </dl>

          <div
            v-if="roomDiscountLabel"
            class="mt-2 flex items-baseline justify-between gap-3 border-t border-slate-100 pt-2 dark:border-slate-700"
          >
            <dt class="min-w-0 text-xs text-emerald-600">
              Room-wide discount · {{ roomDiscountLabel }}
              <span v-if="roomDiscountSplitNote" class="block text-[11px] font-normal leading-relaxed text-slate-400">
                {{ roomDiscountSplitNote }}
              </span>
            </dt>
            <dd class="shrink-0 text-xs font-semibold text-emerald-600">−{{ formatMoney(roomDiscountTaken) }}</dd>
          </div>

          <div class="mt-3 flex items-baseline justify-between gap-3 border-t border-slate-200 pt-3 dark:border-slate-700">
            <span class="text-sm font-semibold text-slate-700 dark:text-slate-200">The room is charged</span>
            <span class="text-xl font-bold text-slate-800 dark:text-slate-100">{{ formatMoney(reviewRoomTotal) }}</span>
          </div>
        </section>

        <!-- One card per student: their own invoice, cost by cost, the way the
             API is about to write it. -->
        <section
          v-for="o in pickedOccupants"
          :key="o.student_id"
          class="rounded-xl border p-4"
          :class="o.existing_bill
            ? 'border-amber-200 bg-amber-50/50 dark:border-amber-500/30 dark:bg-amber-500/5'
            : 'border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-900/40'"
        >
          <div class="flex flex-wrap items-start justify-between gap-2">
            <div class="min-w-0">
              <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ o.name }}</p>
              <p class="text-[11px] text-slate-400">
                Bed {{ o.bed_number }} · {{ form.month }} {{ form.year }}
                <template v-if="lateFeeFor(o) > 0"> · late fee {{ formatMoney(lateFeeFor(o)) }}</template>
              </p>
            </div>
            <span class="flex shrink-0 items-center gap-2">
              <AppBadge v-if="o.existing_bill" label="Already invoiced - left as it is" tone="amber" />
              <span class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ formatMoney(storyFor(o).total) }}</span>
            </span>
          </div>

          <div class="mt-3 overflow-hidden rounded-lg border border-slate-100 dark:border-slate-700">
            <div class="hidden grid-cols-[1.6fr_0.9fr_0.9fr_0.9fr] items-center gap-2 border-b border-slate-100 bg-slate-50 px-2.5 py-1.5 text-[11px] font-semibold uppercase tracking-wide text-slate-400 sm:grid dark:border-slate-700 dark:bg-slate-900/40">
              <span>Cost</span>
              <span class="text-right">Charged</span>
              <span class="text-right">Discount</span>
              <span class="text-right">Left</span>
            </div>
            <div
              v-for="line in invoiceRowsFor(o)"
              :key="line.key"
              class="grid grid-cols-2 gap-x-2 gap-y-1 border-b border-slate-100 px-2.5 py-2 text-xs last:border-0 sm:grid-cols-[1.6fr_0.9fr_0.9fr_0.9fr] sm:items-center dark:border-slate-700"
            >
              <span class="text-slate-600 dark:text-slate-300">{{ line.label }}</span>
              <span class="text-right text-slate-500">{{ formatMoney(line.amount) }}</span>
              <span class="text-right font-medium" :class="line.off > 0 ? 'text-emerald-600' : 'text-slate-300'">
                {{ line.off > 0 ? '−' + formatMoney(line.off) : '—' }}
              </span>
              <span class="text-right font-semibold text-slate-700 dark:text-slate-200">{{ formatMoney(line.net) }}</span>
            </div>
          </div>

          <p v-if="discountPartsFor(o).length" class="mt-2 text-[11px] leading-relaxed text-slate-400">
            {{ discountPartsFor(o).join(' · ') }}
          </p>

          <div class="mt-2 flex items-baseline justify-between gap-3 border-t border-slate-100 pt-2 dark:border-slate-700">
            <span class="text-sm font-semibold text-slate-700 dark:text-slate-200">Total due</span>
            <span class="text-lg font-bold text-slate-800 dark:text-slate-100">{{ formatMoney(storyFor(o).total) }}</span>
          </div>
        </section>
      </div>

      <template #footer>
        <!-- The button is off while there is nothing to write, so the reason
             sits right beside it rather than above the fold. -->
        <p
          v-if="!reviewNew.length"
          class="text-[11px] leading-relaxed text-amber-700 sm:mr-auto sm:max-w-sm dark:text-amber-300"
        >
          Nothing new to write: every ticked student already has an invoice for
          {{ form.month }} {{ form.year }}. Pick another month, or remove those invoices in Billing.
        </p>
        <AppButton variant="secondary" :disabled="saving" @click="reviewOpen = false">Back and edit</AppButton>
        <AppButton :loading="saving" :disabled="!reviewNew.length" @click="confirmCreate">
          {{ reviewNew.length > 1 ? 'Create ' + reviewNew.length + ' invoices' : 'Create invoice' }}
        </AppButton>
      </template>
    </AppModal>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted, onUnmounted, watch } from 'vue';
import { useRouter } from 'vue-router';
import AppPageHeader from '../../../components/common/AppPageHeader.vue';
import AppIcon from '../../../components/common/AppIcon.vue';
import AppInput from '../../../components/ui/AppInput.vue';
import AppSelect from '../../../components/ui/AppSelect.vue';
import AppButton from '../../../components/ui/AppButton.vue';
import AppBadge from '../../../components/ui/AppBadge.vue';
import AppModal from '../../../components/modals/AppModal.vue';
import { billingService } from '../../../services/billingService';
import { studentService } from '../../../services/studentService';
import { useToast } from '../../../composables/useToast';
import { apiError } from '../../../services/api';
import { formatMoney } from '../../../utils/format';
import {
  DISCOUNT_ITEMS,
  DISCOUNT_TYPE_OPTIONS,
  MONTH_ITEMS,
  PERSONAL_DISCOUNT_CHOICES,
  discountLabel,
  discountStory,
  hasDiscount,
  itemLabel,
  roomItemShares,
  roomShare,
  ruleRows,
  ruleRowsError,
  rulesFromRows,
  rulesOf,
  splitAmount,
  tickRule,
} from '../../../utils/discount';

const router = useRouter();
const toast = useToast();
const saving = ref(false);
const saveError = ref('');
const months = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
const monthOptions = months.map((m) => ({ value: m, label: m }));
const now = new Date();

// The saved price list, and the occupied rooms the office can bill.
const rates = ref({ room_rate_solo: 60, room_rate_shared: 10, water_rate: 2.5, electricity_rate: 0.25, internet_fee: 0, cleaning_fee: 0 });
const rooms = ref([]);
const pick = ref([]);

const form = reactive({
  floor: '', room_id: '', month: months[now.getMonth()], year: now.getFullYear(),
  due_date: '', units: '', room_electricity_total: '',
  internet: 0, cleaning: 0, other_charges: 0,
});

/*
 * Late fees are not a bill of the room. Each one belongs to a single student -
 * keyed here by their id - and it is typed on their own row, so it is never
 * divided between the room's occupants the way the electricity, the internet,
 * the cleaning and the other charges are.
 */
const lateFees = ref({});

/*
 * A half-typed invoice is kept in this tab. The full-page discount editor opens
 * inside the app (no new tab, no reload), so stepping over to it and coming back
 * leaves every tick and every figure here exactly as it was.
 */
const draftKey = 'dormpay-billing-create-draft';
const draftFormFields = ['floor', 'room_id', 'month', 'year', 'internet', 'cleaning', 'other_charges'];

/** What the office had typed when they last left this page, if anything. */
function readDraft() {
  try { return JSON.parse(sessionStorage.getItem(draftKey) || 'null'); } catch (e) { return null; }
}

/**
 * The month and the room go back in before the room list is fetched: they
 * decide what is asked of the API, so they have to be right first.
 */
function seedFromDraft(draft) {
  if (!draft || !draft.form) return;
  draftFormFields.forEach((field) => {
    if (draft.form[field] !== undefined && draft.form[field] !== null) form[field] = draft.form[field];
  });
}

/**
 * The electricity reading and the ticks come back once the room list has
 * settled, because loading a room fills both of those with its own defaults.
 */
function finishDraft(draft) {
  if (!draft || !draft.form) return;
  // The reading comes back as dollars; the units follow from it, at the rate
  // that has just arrived with the room list.
  if (draft.form.room_electricity_total !== undefined) form.room_electricity_total = draft.form.room_electricity_total;
  if (Array.isArray(draft.pick)) {
    // A student who has since left the room is simply not ticked any more.
    pick.value = draft.pick.filter((id) => occupants.value.some((o) => o.student_id === id));
  }
  // The late fees typed on the students, exactly as they were left. They are
  // keyed by student, and a key nobody in this room answers to is simply never
  // read - so it is safe to bring the whole lot back.
  if (draft.lateFees && typeof draft.lateFees === 'object') lateFees.value = { ...draft.lateFees };
}

function rememberDraft() {
  try {
    sessionStorage.setItem(draftKey, JSON.stringify({ form: { ...form }, pick: pick.value, lateFees: lateFees.value }));
  } catch (e) { /* private mode */ }
}

/** An invoice that has been created - or a cancelled draft - starts clean. */
function forgetDraft() {
  try { sessionStorage.removeItem(draftKey); } catch (e) { /* private mode */ }
}

const draft = readDraft();
seedFromDraft(draft);

const floorOptions = computed(() => [...new Set(rooms.value.map((r) => r.floor))]
  .map((floor) => ({ value: floor, label: floor })));

const roomOptions = computed(() => rooms.value
  .filter((r) => r.floor === form.floor)
  .map((r) => ({ value: r.room_id, label: 'Room ' + r.room_number + ' · ' + r.occupants_count + ' occupant(s)' })));

const room = computed(() => rooms.value.find((r) => String(r.room_id) === String(form.room_id)) || null);
const occupants = computed(() => (room.value ? room.value.occupants || [] : []));
const occupantsCount = computed(() => (room.value ? room.value.occupants_count : 0));
const pickedOccupants = computed(() => occupants.value.filter((o) => pick.value.includes(o.student_id)));

// The room rules: the whole room rate when one student lives there and the
// shared rate per person from two up, water per person, and the room's
// electricity divided between its occupants.
// A room that holds a single bed is a private room: its occupant pays the
// whole room rate, while one student alone in a shared room pays the per-bed
// rate. Either way the electricity bill and the other fees are theirs alone.
const isPrivate = computed(() => Boolean(room.value) && Number(room.value.capacity) <= 1);

const rentPerPerson = computed(() => ((occupantsCount.value >= 2 || !isPrivate.value)
  ? Number(rates.value.room_rate_shared)
  : Number(rates.value.room_rate_solo)));
const waterPerPerson = computed(() => Number(rates.value.water_rate));
const roomElectricityTotal = computed(() => Math.round((parseFloat(form.room_electricity_total) || 0) * 100) / 100);

/*
 * The bills of the room as a whole - the electricity, the internet, the
 * cleaning and the other charges: the office types one figure for the room and
 * it is divided between its occupants to the cent, the odd cent landing on the
 * last of them. The API splits them in the same order
 * (BillingCalculator::split), so the figures on screen are the figures the
 * invoices will carry.
 *
 * Late fees are not among them: one belongs to one student (see lateFeeFor).
 */

/** One occupant's part of a bill of the room: the last of them carries the odd cent. */
function sharedShare(amount, position = 0) {
  const shares = splitAmount(num(amount), occupantsCount.value || 1);
  if (!shares.length) return 0;

  return shares[Math.min(Math.max(position, 0), shares.length - 1)];
}

const electricityShare = computed(() => sharedShare(form.room_electricity_total));
const perPersonTotal = computed(() => rentPerPerson.value
  + waterPerPerson.value
  + electricityShare.value);

/*
 * The extras typed under "Extras for the whole room", in the order they sit. A
 * price in the settings is read per person, so the suggestion for the room is
 * that price times its occupants.
 */
const extraFields = [
  { key: 'internet', label: 'Internet (USD)', short: 'Internet', icon: 'Wifi', setting: 'internet_fee' },
  { key: 'cleaning', label: 'Cleaning (USD)', short: 'Cleaning', icon: 'Sparkles', setting: 'cleaning_fee' },
  { key: 'other_charges', label: 'Other charges (USD)', short: 'Other charges', icon: 'Receipt', setting: '' },
];

/** The extras as the office types them: one figure for the whole room each. */
const extrasRoomTotals = computed(() => ({
  internet: num(form.internet),
  cleaning: num(form.cleaning),
  other_charges: num(form.other_charges),
}));

/** What one occupant pays of one extra: the room's figure divided between them. */
function extraShare(key, position = 0) {
  return sharedShare(extrasRoomTotals.value[key], position);
}

/** One student's share of every extra - what the room rules panel reads. */
const extrasPerPerson = computed(() => ({
  internet: extraShare('internet'),
  cleaning: extraShare('cleaning'),
  other_charges: extraShare('other_charges'),
}));

/** The late fee typed on one student's own row - it is never divided. */
function lateFeeFor(occupant) {
  return num(lateFees.value[occupant.student_id]);
}

/** Every student's late fee together: what the room's rows carry, student by student. */
const roomLateFees = computed(() => occupants.value.reduce((sum, occupant) => sum + lateFeeFor(occupant), 0));

/** The extras one student pays, all together. */
const extrasPerPersonTotal = computed(() => Object.values(extrasPerPerson.value)
  .reduce((sum, amount) => sum + amount, 0));

const perPersonWithExtras = computed(() => Math.round((perPersonTotal.value + extrasPerPersonTotal.value) * 100) / 100);

/** What the office typed for the room, so the shares on screen can be checked. */
const extrasSplitNote = computed(() => {
  const typed = extraFields
    .map((field) => ({ label: field.short, total: extrasRoomTotals.value[field.key] }))
    .filter((row) => row.total > 0);

  if (!typed.length) return '';

  const list = typed.map((row) => row.label.toLowerCase() + ' ' + formatMoney(row.total)).join(', ');

  return occupantsCount.value > 1
    ? 'Typed for the room: ' + list + ' - divided between ' + occupantsCount.value + ' occupants.'
    : 'Typed for the room: ' + list + '.';
});

const ruleSentence = computed(() => {
  if (occupantsCount.value >= 2) {
    return 'Shared room: rent ' + formatMoney(rates.value.room_rate_shared) + ' per person, water '
      + formatMoney(rates.value.water_rate) + ' per person, and the room electricity divided between '
      + occupantsCount.value + ' occupants.';
  }

  if (isPrivate.value) {
    return 'Private room (one bed): the whole ' + formatMoney(rates.value.room_rate_solo)
      + ' room rate, water ' + formatMoney(rates.value.water_rate)
      + ', the whole electricity bill and any other fees - nothing is divided.';
  }

  return 'One student alone in a shared room: the ' + formatMoney(rates.value.room_rate_shared)
    + ' per-bed rate, water ' + formatMoney(rates.value.water_rate)
    + ', and the whole electricity bill - nothing is split.';
});

// What the office should type in "Room total": for a shared room it is divided,
// for a single occupant the whole bill belongs to that student.
const electricityTotalHint = computed(() => (occupantsCount.value > 1
  ? 'From the meter or the EDC receipt - divided between ' + occupantsCount.value + ' occupants'
  : 'The whole bill - nothing is divided'));

const num = (v) => parseFloat(v) || 0;

/* ---------------------------------------------------------------------------
   The little helpers the page itself is built with
   --------------------------------------------------------------------------- */

/** The number of a step in the flow: filled in once that step is behind us. */
function stepTone(done) {
  return [
    'flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[11px] font-bold',
    done ? 'bg-indigo-600 text-white' : 'bg-slate-200 text-slate-500',
  ];
}

/** Two letters for a small round avatar, so a long list is easy to scan. */
function initials(name) {
  return String(name || '')
    .trim()
    .split(/\s+/)
    .slice(0, 2)
    .map((part) => part.charAt(0).toUpperCase())
    .join('');
}

/** What a per-person price from the settings comes to for the whole room. */
function suggestedRoomTotal(setting) {
  return Math.round(num(rates.value[setting]) * (occupantsCount.value || 1) * 100) / 100;
}

/** Fill an extra that is still empty with the settings' price for the room. */
function useSuggested(field, setting) {
  form[field] = suggestedRoomTotal(setting);
}

/** Under one extra: what the room is charged, and what each occupant pays of it. */
function extraHint(key) {
  const total = extrasRoomTotals.value[key];

  if (!(total > 0)) {
    return occupantsCount.value > 1
      ? 'The room pays this together - divided between its ' + occupantsCount.value + ' occupants'
      : 'The room pays this';
  }

  return occupantsCount.value > 1
    ? formatMoney(total) + ' for the room, ' + formatMoney(extraShare(key)) + ' each'
    : formatMoney(total) + ' - the whole amount, nothing is divided';
}

/* ---------------------------------------------------------------------------
   The three discounts
   ---------------------------------------------------------------------------
   The room-wide one is saved on the room, the individual one on the student for
   one month, and the comprehensive one on the student for every invoice. The
   server adds them up for real when the invoice is written; utils/discount.js
   mirrors that, so the office sees what a change does before it is saved.
--------------------------------------------------------------------------- */

const discountTypeOptions = DISCOUNT_TYPE_OPTIONS;
const personalChoiceOptions = PERSONAL_DISCOUNT_CHOICES.map((c) => ({ value: c.value, label: c.label }));

// The costs a discount comes off, as the panels list them. The room-wide one and
// a discount for one month alone reach the month's own costs; the comprehensive
// one reaches the late fees and the arrears as well. Each of them carries its own
// tick, its own kind and its own figure - the rent at 20% and the water at 40%
// stand side by side - and "Discount everything" stands above them all as one
// tick and one figure over every cost at once.
const monthCostItems = MONTH_ITEMS;

/** A cost a saved discount was given on that the list does not hold, so nothing
 *  the office has saved is hidden from them. */
function extraCostItems(items, rules) {
  return Object.keys(rules)
    .filter((key) => key !== 'all' && !items.some((item) => item.key === key))
    .map((key) => ({ key, label: itemLabel(key) }));
}

/**
 * The rows of a panel: "Discount everything" first, then one row per cost the
 * discount may be given on, each opened with whatever is saved for it - its own
 * kind and its own figure, under its own tick.
 *
 * "Discount everything" is one tick and one figure that come off every cost at
 * once, so a flat 20% off the lot is typed once instead of against each cost by
 * hand. On a cost that carries a tick and a figure of its own the cost's own
 * rule wins, exactly as the API reads it ("the rule of this very cost, or the
 * one over every cost"), so the two stand side by side without fighting. It is
 * also the older way of saving one rule over the whole lot, and a discount saved
 * that way opens on this very row, which is how the office reads it back.
 */
function panelRows(source, items, everyLabel) {
  const rows = ruleRows(source, items);

  // ruleRows() puts the saved "all" rule first when there is one; with none
  // saved the row is opened empty, so the tick is always there to be given.
  const every = rows.find((row) => row.key === 'all') || {
    key: 'all',
    on: false,
    discount_type: 'none',
    value: 0,
    note: '',
  };
  every.label = everyLabel;

  return [every, ...rows.filter((row) => row.key !== 'all')];
}

/** The rules of the room-wide discount of the room being invoiced, as saved. */
const roomDiscountRow = computed(() => (room.value
  ? {
    rules: room.value.month_discount_rules,
    discount_type: room.value.month_discount_type,
    discount_value: room.value.month_discount_value,
  }
  : null));
const roomDiscountLabel = computed(() => discountLabel(roomDiscountRow.value));

/** The individual (this month only) discount of one student, as saved. */
function monthRow(occupant) {
  return {
    rules: occupant.month_discount_rules,
    discount_type: occupant.month_discount_type,
    discount_value: occupant.month_discount_value,
  };
}
const monthLabel = (occupant) => discountLabel(monthRow(occupant));
const personalLabel = (occupant) => discountLabel(occupant);

/**
 * The month's own lines for one student: what the room rules charge them, each
 * bill of the room cut down to their own share of it. Where they sit in the room
 * decides that share, because the last of them carries the odd cent.
 */
function monthAmounts(position = 0) {
  return {
    monthly_rent: rentPerPerson.value,
    water: waterPerPerson.value,
    electricity: sharedShare(form.room_electricity_total, position),
    internet: extraShare('internet', position),
    cleaning_fee: extraShare('cleaning', position),
    other_charges: extraShare('other_charges', position),
  };
}

/**
 * One student's invoice: the room rules, the three discounts, their share of
 * the extras and what they still owe from earlier months.
 *
 * The room-wide discount arrives already handed out: a percentage is theirs to
 * apply on their own share of the month, while a fixed amount is off the room as
 * a whole and divided between the room's students, so the preview hands this one
 * their own part of it. The API divides it in the same order, the way the
 * invoices are made.
 */
function storyFor(occupant) {
  const position = occupants.value.findIndex((o) => o.student_id === occupant.student_id);

  return discountStory({
    amounts: monthAmounts(position),
    room: roomShare(roomDiscountRow.value, occupantsCount.value, position),
    individual: monthRow(occupant),
    personal: occupant,
    arrears: Number(occupant.outstanding || 0),
    // The late fee is this student's own: it is never a share of the room's.
    lateFees: lateFeeFor(occupant),
  });
}

/**
 * Which cost each part of this student's discount comes off, so the office sees
 * the same rows the invoice will print before it is made.
 */
function discountLines(occupant) {
  return storyFor(occupant).lines.filter((line) => line.off > 0);
}

function studentTotal(occupant) {
  return storyFor(occupant).total;
}

/** How many students in this room a discount will come off. */
const discountedCount = computed(() => occupants.value.filter((o) => storyFor(o).discount > 0).length);

const selectedTotal = computed(() => pickedOccupants.value.reduce((sum, o) => sum + studentTotal(o), 0));
const selectedDiscount = computed(() => pickedOccupants.value
  .reduce((sum, o) => sum + storyFor(o).discount, 0));

/** What the ticked students still owe from earlier months, all together. */
const pickedStudentsOutstanding = computed(() => pickedOccupants.value
  .reduce((sum, o) => sum + (Number(o.outstanding) || 0), 0));

/**
 * The bill of the ticked students, cost by cost: the month's own costs first,
 * then the late fees and the arrears, with the discounts off each of them -
 * the very rows the invoices are about to be written with.
 */
const pickedBreakdown = computed(() => {
  const rows = new Map();
  let discount = 0;

  pickedOccupants.value.forEach((occupant) => {
    const story = storyFor(occupant);
    discount += story.discount;

    story.lines.forEach((line) => {
      const row = rows.get(line.key) || { key: line.key, label: line.label, amount: 0 };
      row.amount = Math.round((row.amount + line.amount) * 100) / 100;
      rows.set(line.key, row);
    });
  });

  return {
    rows: [...rows.values()].filter((row) => row.amount > 0),
    discount: Math.round(discount * 100) / 100,
  };
});

/* The room-wide discount panel ------------------------------------------- */

// The room-wide discount, cost by cost: one row per cost, each with its own
// tick, its own kind and its own figure.
const roomDiscount = reactive({ rows: [], discount_note: '', apply_to_bill: false });
/** The costs the room panel offers: the month's own, plus anything this room is
 *  already given a discount on that is not among them. */
const roomDiscountExtraItems = ref([]);
const roomDiscountItems = computed(() => [...monthCostItems, ...roomDiscountExtraItems.value]);
const savingRoomDiscount = ref(false);
const roomDiscountError = ref('');
const roomDiscountSaved = ref('');

/** True when a cost of this room carries a discount the office typed. */
const roomDiscountTicked = computed(() => roomDiscount.rows.some((row) => row.on));

/** True when the room already carries a room-wide discount for this month. */
const roomCarriesDiscount = computed(() => Boolean(roomDiscountLabel.value));

/**
 * What saving the panel with nothing ticked does, said before it is pressed.
 *
 * Unticking the last cost of a discount the room already carries means "take it
 * away" - the same thing the Remove button does - so the office is told that
 * before they press Save instead of being refused after it.
 */
const roomDiscountUntickNote = computed(() => (!roomDiscountTicked.value && roomCarriesDiscount.value
  ? 'Nothing is ticked: saving now takes the room-wide discount away from Room '
    + (room.value ? room.value.room_number : '') + ' for ' + form.month + ' ' + (form.year || '') + '.'
  : ''));

// The room-wide panel is folded away until it is wanted - or until this room
// already carries a discount for the month, which the office should see.
const showRoomDiscount = ref(false);

/** True when this room already has an invoice for the month being invoiced. */
const roomHasBills = computed(() => occupants.value.some((o) => Boolean(o.existing_bill)));

/**
 * What the fixed amounts this room is given come to for one student of it.
 *
 * A fixed amount is typed against the room as a whole - that is how the office
 * agrees it with the students - so it is divided between them rather than
 * coming off each of them in full. A percentage needs no such note: it is
 * already each student's own share of what their invoice comes to.
 */
const roomDiscountSplitNote = computed(() => {
  if (occupantsCount.value < 1) return '';

  const shares = roomItemShares({ rules: rulesFromRows(roomDiscount.rows) }, occupantsCount.value);
  if (!shares.length) return '';

  const parts = shares.map((share) => {
    // A share that does not divide evenly puts its odd cent on the last of
    // them, exactly as the API divides it.
    const each = splitAmount(share.room, occupantsCount.value);
    const odd = each.length > 1 && each[each.length - 1] !== each[0]
      ? ', the last of them the odd cent'
      : '';

    return share.label + ' ' + formatMoney(share.room) + ' off the room ('
      + formatMoney(share.each) + ' each' + odd + ')';
  });

  return (occupantsCount.value === 1
    ? 'The fixed amount is off the room as a whole, which is the same as off this one student: '
    : 'The fixed amounts are off the room as a whole, divided between its ' + occupantsCount.value + ' students: ')
    + parts.join('; ') + '. A percentage needs no dividing - it is each student\'s own share.';
});

/** Fill the panel with what is saved for this room and month. */
function fillRoomDiscount() {
  // Every cost this room is given a discount on, opened with its own kind and
  // its own figure and ticked, so a saved discount reads exactly as it stands.
  roomDiscountExtraItems.value = extraCostItems(monthCostItems, rulesOf(roomDiscountRow.value));
  roomDiscount.rows = panelRows(
    roomDiscountRow.value,
    roomDiscountItems.value,
    'Discount everything (every cost of the month)',
  );

  roomDiscount.discount_note = (room.value && room.value.month_discount_note) || '';
  roomDiscount.apply_to_bill = false;
  roomDiscountError.value = '';
  roomDiscountSaved.value = '';
}

async function saveRoomDiscount(clear = false) {
  if (!room.value) return;

  // Nothing ticked while the room already carries a discount for the month: the
  // office is taking it away, so the panel is saved empty - exactly what the
  // Remove button does - rather than refused. Unticking the last cost and
  // saving is therefore a way out, not a dead end.
  const unticked = !clear && !roomDiscountTicked.value && roomCarriesDiscount.value;

  // One rule per cost, exactly as it was ticked and typed: the rent at 20% and
  // the water at 40% end up beside each other.
  const rules = clear || unticked ? {} : rulesFromRows(roomDiscount.rows);

  if (!clear && !unticked) {
    // A discount with nothing ticked would take nothing off and would quietly
    // wipe what the room already carries, so it is never saved that way - the
    // Remove button, or unticking every cost, is the way to take it away.
    const problem = roomDiscountTicked.value
      ? ruleRowsError(roomDiscount.rows)
      : 'Tick the costs this discount comes off and type what comes off each of them.';
    if (problem) {
      roomDiscountError.value = problem;
      return;
    }
  }

  savingRoomDiscount.value = true;
  roomDiscountError.value = '';
  try {
    const { data } = await billingService.saveRoomDiscount(room.value.room_id, {
      rules,
      discount_note: (roomDiscount.discount_note || '').trim() || null,
      month: form.month,
      year: Number(form.year) || now.getFullYear(),
      // Only a deliberately ticked box puts it on invoices that already exist.
      apply_to_bill: !clear && !unticked && Boolean(roomDiscount.apply_to_bill),
    });
    toast.success(data.message || 'Room-wide discount saved');
    await refreshAfterDiscount();
    fillRoomDiscount();
    roomDiscountSaved.value = clear || unticked
      ? 'Removed - nothing comes off this room any more.'
      : (data.per_occupant === null || data.per_occupant === undefined
        ? 'Saved - it comes off the invoice of every student in this room.'
        : 'Saved - it comes off the room as a whole: ' + formatMoney(data.per_occupant) + ' each.');
  } catch (e) { roomDiscountError.value = apiError(e); } finally { savingRoomDiscount.value = false; }
}

function removeRoomDiscount() {
  roomDiscount.rows.forEach((row) => {
    tickRule(row, false);
    row.discount_type = 'none';
    row.value = 0;
  });
  saveRoomDiscount(true);
}


/* One student's own discounts -------------------------------------------- */

const editor = reactive({
  studentId: null,
  scope: 'individual',
  // One row per cost, each with its own tick, its own kind and its own figure.
  rows: [],
  discount_note: '',
  apply_to_bill: false,
});
const savingDiscount = ref(false);
const discountError = ref('');
const discountSavedFor = ref(null);
/** The student whose discount of this kind has just been taken away, for the note beside the buttons. */
const discountRemovedFor = ref(null);

/** The costs the student's panel offers: the ones the kind of discount being
 *  given reaches - the month's own, and the late fees and the arrears as well
 *  when it is the comprehensive one - plus anything this student is already
 *  given a discount on that is not among them. */
const editorExtraItems = ref([]);
const editorItems = computed(() => [
  ...(editor.scope === 'comprehensive' ? DISCOUNT_ITEMS : MONTH_ITEMS),
  ...editorExtraItems.value,
]);

/** What the "Discount everything" row of this panel reads. */
const editorEveryLabel = computed(() => (editor.scope === 'comprehensive'
  ? 'Discount everything (every cost, the arrears included)'
  : 'Discount everything (every cost of the month)'));

/** True when a cost of this panel carries a discount the office typed. */
const editorTicked = computed(() => editor.rows.some((row) => row.on));

/**
 * The discount this student already carries for the kind being shown - the
 * month's own one, or the comprehensive one that follows them into every
 * invoice. It is what the earlier run left on the student, not what is typed in
 * the panel here, which is what tells "take it away" apart from "nothing yet".
 */
const editorSavedRow = computed(() => {
  const occupant = occupants.value.find((o) => o.student_id === editor.studentId);
  if (!occupant) return null;

  return editor.scope === 'individual' ? monthRow(occupant) : occupant;
});
const editorSavedLabel = computed(() => discountLabel(editorSavedRow.value));

/** True when this student carries the discount the panel is showing, so Remove has something to take away. */
const editorCanRemove = computed(() => Boolean(editorSavedLabel.value));

/**
 * What saving the panel with nothing ticked does, said before it is pressed.
 *
 * Unticking the last cost of a discount the student already carries means "take
 * it away" - the same thing the Remove button does - so the office is told that
 * before they press Save instead of being refused after it.
 */
const editorUntickNote = computed(() => {
  if (editorTicked.value || !editorCanRemove.value) return '';

  return editor.scope === 'individual'
    ? 'Nothing is ticked: saving now takes this student\'s discount for ' + form.month + ' ' + (form.year || '') + ' away.'
    : 'Nothing is ticked: saving now takes this student\'s comprehensive discount away - every invoice they get loses it.';
});

/**
 * Show one of the two discounts a student can be given, cost by cost: the one
 * for the month, or the comprehensive one that follows them into every invoice.
 *
 * They are two different discounts, so switching between them opens whichever
 * was asked for as it is saved, with the costs it can be given on - the late
 * fees and the arrears belong to the comprehensive one alone.
 */
function showEditorDiscount(occupant, scope) {
  const row = scope === 'individual' ? monthRow(occupant) : occupant;
  const base = scope === 'comprehensive' ? DISCOUNT_ITEMS : MONTH_ITEMS;

  editorExtraItems.value = extraCostItems(base, rulesOf(row));
  editor.rows = panelRows(row, [...base, ...editorExtraItems.value], editorEveryLabel.value);
  editor.discount_note = (scope === 'individual'
    ? occupant.month_discount_note
    : occupant.discount_note) || '';
  discountError.value = '';
  discountSavedFor.value = null;
  discountRemovedFor.value = null;
}

// Switching between the two opens the other one as it stands.
watch(() => editor.scope, () => {
  const occupant = occupants.value.find((o) => o.student_id === editor.studentId);
  if (occupant) showEditorDiscount(occupant, editor.scope);
});

const editorHint = computed(() => {
  const choice = PERSONAL_DISCOUNT_CHOICES.find((c) => c.value === editor.scope);
  return choice ? choice.hint : '';
});

/** Open the editor on whatever this student already carries. */
function openEditor(occupant) {
  const month = monthRow(occupant);
  const personal = hasDiscount(occupant);

  editor.studentId = occupant.student_id;
  editor.scope = hasDiscount(month) || !personal ? 'individual' : 'comprehensive';
  // Every cost this student is given a discount on, opened with its own kind
  // and its own figure and ticked, so a saved discount reads as it stands.
  showEditorDiscount(occupant, editor.scope);

  editor.apply_to_bill = false;
  discountSavedFor.value = null;
}

function closeEditor() {
  editor.studentId = null;
  discountError.value = '';
}

async function saveStudentDiscount(occupant) {
  const choice = PERSONAL_DISCOUNT_CHOICES.find((c) => c.value === editor.scope) || PERSONAL_DISCOUNT_CHOICES[0];
  discountError.value = '';

  // Nothing ticked while this student already carries the discount: the office
  // is taking it away, so it is saved empty - exactly what Remove does - rather
  // than refused. Unticking the last cost and saving is a way out, not a dead end.
  const unticked = !editorTicked.value && editorCanRemove.value;

  // One rule per cost, exactly as it was ticked and typed.
  const rules = unticked ? {} : rulesFromRows(editor.rows);

  if (!unticked) {
    // A discount with no cost to come off it would take nothing off and would
    // quietly wipe what the student already carries, so it is never saved that
    // way: what is ticked needs its figure, and with nothing ticked at all -
    // and nothing saved either - the office is asked to tick a cost first.
    const problem = editorTicked.value
      ? ruleRowsError(editor.rows)
      : 'Tick the costs this discount comes off and type what comes off each of them.';
    if (problem) {
      discountError.value = problem;
      return;
    }
  }

  savingDiscount.value = true;
  try {
    const { data } = await studentService.saveDiscount(occupant.student_id, {
      // month = this student, this month only; all = every invoice they get.
      scope: choice.scope,
      rules,
      // The reason goes with the discount: one that is taken away takes its
      // reason with it.
      discount_note: unticked ? null : ((editor.discount_note || '').trim() || null),
      month: form.month,
      year: Number(form.year) || now.getFullYear(),
      apply_to_bill: !unticked && Boolean(editor.apply_to_bill),
    });
    toast.success(data.message || (unticked ? 'Discount removed' : 'Discount saved'));
    await refreshAfterDiscount();
    discountSavedFor.value = unticked ? null : occupant.student_id;
    discountRemovedFor.value = unticked ? occupant.student_id : null;
  } catch (e) { discountError.value = apiError(e); } finally { savingDiscount.value = false; }
}

/** Take this student's discount of the kind being shown away, the way Remove does. */
function removeStudentDiscount(occupant) {
  editor.rows.forEach((row) => {
    tickRule(row, false);
    row.discount_type = 'none';
    row.value = 0;
  });
  saveStudentDiscount(occupant);
}

function toggle(studentId) {
  pick.value = pick.value.includes(studentId)
    ? pick.value.filter((id) => id !== studentId)
    : [...pick.value, studentId];
}

function toggleAll() {
  pick.value = pick.value.length === occupantsCount.value ? [] : occupants.value.map((o) => o.student_id);
}

/** The office types the room reading once: remember it per room and month. */
const memoryKey = computed(() => 'dormpay-room-electricity:'
  + (room.value ? room.value.room_id : 'none') + ':' + form.month + ':' + (form.year || ''));

function rememberRoomTotal() {
  if (!room.value) return;
  try { sessionStorage.setItem(memoryKey.value, String(form.room_electricity_total || '')); } catch (e) { /* private mode */ }
}

function recalledRoomTotal() {
  if (!room.value) return '';
  try { return sessionStorage.getItem(memoryKey.value) || ''; } catch (e) { return ''; }
}

function onRoomChanged() {
  pick.value = occupants.value.map((o) => o.student_id);
  const recalled = recalledRoomTotal();
  form.room_electricity_total = recalled;
  if (recalled === '') form.units = '';
  // The room's own discount for the month, ready to be changed.
  fillRoomDiscount();
  // A room that already carries one opens the panel, so it is never a surprise.
  showRoomDiscount.value = Boolean(roomDiscountLabel.value);
}

function selectFirstRoom() {
  const list = roomOptions.value;
  if (!list.some((r) => String(r.value) === String(form.room_id))) {
    form.room_id = list.length ? list[0].value : '';
  }
  onRoomChanged();
}

async function load() {
  saveError.value = '';
  try {
    const res = await billingService.roomSummary({ month: form.month, year: Number(form.year) || now.getFullYear() });
    const data = res.data || {};
    rates.value = { ...rates.value, ...(data.rates || {}) };
    rooms.value = data.rooms || [];

    if (!floorOptions.value.some((f) => f.value === form.floor)) {
      form.floor = floorOptions.value.length ? floorOptions.value[0].value : '';
    }
    selectFirstRoom();
  } catch (e) { saveError.value = apiError(e); }
}

/** Rent is due on the 5th of the month being invoiced. */
function syncDueDate() {
  const index = months.indexOf(form.month) + 1;
  form.due_date = (Number(form.year) || now.getFullYear()) + '-' + String(index).padStart(2, '0') + '-05';
}

// Units and dollars are two views of the same reading.
let syncingReading = false;
watch(() => form.units, (units) => {
  if (syncingReading) return;
  syncingReading = true;
  form.room_electricity_total = units === '' ? '' : Math.round((Number(units) || 0) * Number(rates.value.electricity_rate) * 100) / 100;
  syncingReading = false;
  rememberRoomTotal();
});

watch(() => form.room_electricity_total, (total) => {
  if (syncingReading) return;
  syncingReading = true;
  form.units = total === '' ? '' : Math.round(((Number(total) || 0) / (Number(rates.value.electricity_rate) || 1)) * 10) / 10;
  syncingReading = false;
  rememberRoomTotal();
});

/* ---------------------------------------------------------------------------
   The review, before anything is written
   ---------------------------------------------------------------------------
   Nothing is created straight from the form. The office is shown the invoices
   first - the room's own bill for the month, then a card per student with the
   rows their invoice will carry - and only a confirmation here writes them.
   Going back changes nothing: every figure is read from the same discountStory()
   the form itself is built on, which mirrors the API.
--------------------------------------------------------------------------- */

const reviewOpen = ref(false);

/** The ticked students who will actually get a new invoice. */
const reviewNew = computed(() => pickedOccupants.value.filter((o) => !o.existing_bill));
/** The ticked students who already have one for this month, left as they are. */
const reviewExisting = computed(() => pickedOccupants.value.filter((o) => Boolean(o.existing_bill)));

/**
 * The ticked students who are already invoiced, in a sentence - one student or
 * all of them - so the review says plainly why a figure is not going to be
 * written. An existing invoice is never overwritten.
 */
const reviewExistingNote = computed(() => {
  const existing = reviewExisting.value.length;
  if (!existing) return '';

  const month = form.month + ' ' + form.year;
  const one = existing === 1;
  // "All 2 ticked students", but never "All 1 ticked student".
  const all = !one && existing === pickedOccupants.value.length;

  return (all ? 'All ' : '') + existing + ' ticked student' + (one ? '' : 's')
    + ' already ' + (one ? 'has' : 'have') + ' an invoice for ' + month
    + ', and an existing invoice is never overwritten: ' + (one ? 'it is' : 'they are')
    + ' left exactly as ' + (one ? 'it is' : 'they are') + '.';
});

const reviewTitle = computed(() => 'Review · Room '
  + (room.value ? room.value.room_number : '') + ' · ' + form.month + ' ' + form.year);

/** The ticked students' late fees, which are theirs alone and never divided. */
const pickedLateFees = computed(() => pickedOccupants.value.reduce((sum, o) => sum + lateFeeFor(o), 0));

/** What the invoices about to be written come to, all together. */
const reviewNewTotal = computed(() => reviewNew.value.reduce((sum, o) => sum + studentTotal(o), 0));

/** What the room-wide discount takes off the ticked students, all together. */
const roomDiscountTaken = computed(() => pickedOccupants.value.reduce((sum, o) => sum + storyFor(o).roomOff, 0));

/** How one extra of the room is shared out, in a few words. */
function shareNote(key) {
  const total = extrasRoomTotals.value[key];
  if (!(total > 0)) return 'not charged this month';

  return occupantsCount.value > 1
    ? formatMoney(total) + ' for the room, ' + formatMoney(extraShare(key)) + ' each'
    : 'the whole amount, nothing is divided';
}

/**
 * The room's own bill for the month: every charge the room as a whole carries,
 * with the note of how it is shared out. The students' invoices are pieces of
 * this bill, so a figure that looks wrong can be traced back to its charge.
 */
const reviewRoomRows = computed(() => {
  const count = occupantsCount.value;
  const perPerson = (amount) => count + ' × ' + formatMoney(amount) + ' per person';

  return [
    { label: 'Rent', amount: rentPerPerson.value * count, note: perPerson(rentPerPerson.value) },
    { label: 'Water', amount: waterPerPerson.value * count, note: perPerson(waterPerPerson.value) },
    {
      label: 'Electricity',
      amount: roomElectricityTotal.value,
      note: count > 1
        ? 'the room bill, ' + formatMoney(electricityShare.value) + ' each'
        : 'the whole bill, nothing is divided',
    },
    { label: 'Internet', amount: extrasRoomTotals.value.internet, note: shareNote('internet') },
    { label: 'Cleaning', amount: extrasRoomTotals.value.cleaning, note: shareNote('cleaning') },
    { label: 'Other charges', amount: extrasRoomTotals.value.other_charges, note: shareNote('other_charges') },
    { label: 'Late fees', amount: roomLateFees.value, note: 'typed on each student, never divided' },
  ].filter((row) => row.amount > 0);
});

/** The room as a whole: everything it is charged this month. */
const reviewRoomTotal = computed(() => Math.round(reviewRoomRows.value
  .reduce((sum, row) => sum + row.amount, 0) * 100) / 100);

/** The button on the form: the invoices are shown first, and nothing is written. */
function review() {
  if (!room.value) { saveError.value = 'Pick a room first'; return; }
  if (!pick.value.length) { saveError.value = 'Tick at least one student'; return; }

  saveError.value = '';
  reviewOpen.value = true;
}

/** The rows one student's invoice will carry: what it charges and what is left. */
function invoiceRowsFor(occupant) {
  return storyFor(occupant).lines.filter((line) => line.amount > 0 || line.off > 0);
}

/** Where each part of one student's discount came from, in a few words. */
function discountPartsFor(occupant) {
  const story = storyFor(occupant);

  return [
    story.roomOff > 0 ? 'Room-wide ' + formatMoney(story.roomOff) : '',
    story.individualOff > 0 ? 'This month ' + formatMoney(story.individualOff) : '',
    story.personalOff > 0 ? 'Comprehensive ' + formatMoney(story.personalOff) : '',
  ].filter(Boolean);
}

/** Confirmed in the review: now the invoices are written. */
async function confirmCreate() {
  if (!room.value || !pick.value.length) return;

  saving.value = true; saveError.value = '';
  try {
    const month = form.month;
    const year = Number(form.year) || now.getFullYear();
    // A student who already has an invoice for this month is left exactly as it
    // is: this run only writes the ones that are missing.
    const toCreate = reviewNew.value;
    if (!toCreate.length) {
      saveError.value = 'Every ticked student already has an invoice for ' + month
        + ' - there is nothing new to write.';
      return;
    }

    const wholeRoom = toCreate.length === occupantsCount.value;
    // The room endpoint divides the room's own bills to the cent and applies the
    // month's discounts on its own; it carries no late fees, though, and a late
    // fee belongs to one student - so a room that carries any is written one
    // invoice at a time, each with that student's own figure.
    const canBulk = wholeRoom && !pickedLateFees.value;

    if (canBulk) {
      // One reading for the whole room: the API writes an invoice per occupant
      // and divides the room's bills so the room pays them exactly.
      const { data } = await billingService.generate({
        month,
        year,
        due_date: form.due_date,
        overwrite: false,
        rooms: [{
          room_id: room.value.room_id,
          units: form.units,
          electricity: form.room_electricity_total,
          internet: num(form.internet),
          cleaning: num(form.cleaning),
          other: num(form.other_charges),
        }],
      });
      toast.success(data.message || 'Invoices created');
    } else {
      for (const occupant of toCreate) {
        // Written one by one, so each invoice carries that student's own late
        // fee. The room's bills go as the office typed them for the room: the
        // API divides them between the occupants exactly as the room endpoint
        // does, so the figures match the review. No discount is sent either -
        // the API takes the room-wide, individual and comprehensive ones off on
        // its own.
        await billingService.create({
          student_id: occupant.student_id,
          month,
          year,
          due_date: form.due_date,
          units: form.units,
          room_electricity_total: form.room_electricity_total,
          follow_room_rules: true,
          internet: num(form.internet),
          cleaning_fee: num(form.cleaning),
          other_charges: num(form.other_charges),
          late_fees: lateFeeFor(occupant),
        });
      }
      toast.success(toCreate.length + ' invoice(s) created');
    }
    reviewOpen.value = false;
    forgetDraft();
    router.push('/admin/billing');
  } catch (e) { saveError.value = apiError(e); } finally { saving.value = false; }
}

watch(() => form.room_id, onRoomChanged);
watch(() => form.floor, selectFirstRoom);
watch([() => form.month, () => form.year], () => { syncDueDate(); load(); });

/**
 * Fetch the room again, so the discounts that were just saved - here, on the
 * full-page editor, or in another window - show up in the figures, while
 * everything already ticked and typed stays exactly as it was.
 */
async function refreshAfterDiscount() {
  try {
    const res = await billingService.roomSummary({ month: form.month, year: Number(form.year) || now.getFullYear() });
    const data = res.data || {};
    rates.value = { ...rates.value, ...(data.rates || {}) };
    rooms.value = data.rooms || [];
    fillRoomDiscount();
  } catch (e) { /* the figures already on screen stay */ }
}

function refreshOnFocus() {
  if (document.visibilityState === 'visible') refreshAfterDiscount();
}

/** The draft is watched once the page has settled, never in the middle of it. */
let stopDraftWatch = null;
let left = false;

onMounted(async () => {
  syncDueDate();
  await load();
  // Leaving while the room list is still on its way must not leave a watcher or
  // a listener behind on a page that is no longer there.
  if (left) return;
  // The room list settles on its own room, its own reading and every occupant
  // ticked. The draft then wins, because that is what the office was typing.
  finishDraft(draft);
  stopDraftWatch = watch(() => ({ ...form, pick: pick.value, lateFees: lateFees.value }), rememberDraft, { deep: true });
  window.addEventListener('focus', refreshOnFocus);
});

onUnmounted(() => {
  left = true;
  window.removeEventListener('focus', refreshOnFocus);
  if (stopDraftWatch) stopDraftWatch();
});
</script>

