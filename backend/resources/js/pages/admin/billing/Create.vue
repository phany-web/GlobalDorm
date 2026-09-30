<template>
  <div class="max-w-3xl">
    <AppPageHeader title="Create Invoice" subtitle="Pick the floor and the room - the room rules set every amount">
      <template #actions><AppButton variant="secondary" to="/admin/billing">Back</AppButton></template>
    </AppPageHeader>

    <form class="card p-4 sm:p-6" @submit.prevent="save">
      <!-- Where the invoice comes from: a floor, then one of its rooms -->
      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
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
        <AppInput v-model="form.due_date" type="date" label="Due Date" />
      </div>

      <p v-if="!floorOptions.length" class="mt-4 rounded-xl border border-amber-100 bg-amber-50/70 p-4 text-sm text-amber-800">
        No room has a student in it yet - assign beds first, then come back.
      </p>

      <!-- The room rules that decide every amount -->
      <section v-if="room" class="mt-5 rounded-xl border border-indigo-100 bg-indigo-50/60 p-4">
        <div class="flex items-start gap-2">
          <AppIcon name="Info" :size="14" class="mt-0.5 shrink-0 text-indigo-600" />
          <div class="min-w-0 flex-1">
            <p class="text-sm font-semibold text-indigo-900">
              {{ room.floor }} - Room {{ room.room_number }}
              <span class="font-normal">
                · {{ occupantsCount }} occupant(s)
                <template v-if="isPrivate"> · private room (1 bed)</template>
                · room rate {{ formatMoney(room.standard_rent) }}
              </span>
            </p>
            <p class="mt-1 text-xs leading-relaxed text-indigo-800/80">{{ ruleSentence }}</p>
          </div>
          <AppBadge class="shrink-0" :label="isPrivate ? 'Private room' : 'Room rules'" tone="green" />
        </div>

        <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-2 border-t border-indigo-100 pt-3 text-xs sm:grid-cols-4">
          <div>
            <dt class="text-indigo-700/70">{{ isPrivate ? 'Rent (whole room)' : 'Rent / person' }}</dt>
            <dd class="font-semibold text-indigo-900">{{ formatMoney(rentPerPerson) }}</dd>
          </div>
          <div>
            <dt class="text-indigo-700/70">Water / person</dt>
            <dd class="font-semibold text-indigo-900">{{ formatMoney(waterPerPerson) }}</dd>
          </div>
          <div>
            <dt class="text-indigo-700/70">{{ occupantsCount > 1 ? 'Electricity / person' : 'Electricity (whole bill)' }}</dt>
            <dd class="font-semibold text-indigo-900">{{ formatMoney(electricityShare) }}</dd>
          </div>
          <div>
            <dt class="text-indigo-700/70">Per person total</dt>
            <dd class="font-semibold text-indigo-900">{{ formatMoney(perPersonTotal) }}</dd>
          </div>
        </dl>
      </section>

      <!-- The room-wide discount: every student in this room, this month only -->
      <section v-if="room" class="mt-5 rounded-xl border border-amber-200 bg-amber-50/60 p-4 sm:p-5">
        <div class="flex flex-wrap items-start justify-between gap-2">
          <div class="min-w-0 flex-1">
            <h3 class="text-sm font-semibold text-amber-900">
              Room-wide discount - {{ form.month }} {{ form.year }} only
            </h3>
            <p class="mt-1 text-xs leading-relaxed text-amber-800/80">
              Comes off every student in Room {{ room.room_number }} on this invoice: the rent, the water,
              the electricity and the other fees. A percentage is each of them their own share of the month;
              a fixed amount is what the room as a whole saves, so it is divided between the students living
              here. What they still owe from earlier months and the late fees are not touched - give a
              student a comprehensive discount for that.
            </p>
          </div>
          <AppBadge v-if="roomDiscountLabel" :label="'Room-wide ' + roomDiscountLabel" tone="amber" />
        </div>

        <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-4">
          <AppSelect v-model="roomDiscount.discount_type" label="Kind" :options="discountTypeOptions" />
          <AppInput
            v-model="roomDiscount.discount_value"
            type="number"
            step="0.01"
            :disabled="roomDiscount.discount_type === 'none'"
            :label="roomDiscount.discount_type === 'percent' ? 'Percent off (%)' : 'Amount off the room (USD)'"
          />
          <AppInput
            v-model="roomDiscount.discount_note"
            label="Reason (optional)"
            wrapper-class="sm:col-span-2"
            placeholder="Whole room, agreed with the office..."
          />
        </div>

        <p v-if="roomDiscountSplitNote" class="mt-2 text-xs leading-relaxed font-medium text-amber-900">
          {{ roomDiscountSplitNote }}
        </p>

        <label v-if="roomDiscount.discount_type !== 'none' && roomHasBills" class="mt-3 flex items-start gap-2 text-xs text-amber-900">
          <input
            v-model="roomDiscount.apply_to_bill"
            type="checkbox"
            class="mt-0.5 h-4 w-4 shrink-0 rounded border-amber-300 text-amber-600 focus:ring-amber-500"
          />
          <span>
            Put it on the invoices that already exist for {{ form.month }} as well.
            <span class="block text-amber-800/70">An invoice a student has already paid stays exactly as it was.</span>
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
      </section>

      <!-- Electricity: read for the room, and split only when it is shared -->
      <section v-if="room" class="mt-5">
        <h3 class="label">{{ occupantsCount > 1 ? 'Electricity for the room (usage)' : 'Electricity (usage)' }}</h3>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <AppInput
            v-model="form.units"
            type="number"
            step="0.1"
            label="Units used (kWh)"
            :hint="'Billed at ' + formatMoney(rates.electricity_rate) + ' per unit'"
          />
          <AppInput v-model="form.room_electricity_total" type="number" step="0.01" label="Electric" :hint="electricityTotalHint" />
        </div>
        <p v-if="occupantsCount > 1" class="mt-2 text-xs text-slate-500">
          Divided between {{ occupantsCount }} occupants: {{ formatMoney(electricityShare) }} each,
          so the room pays {{ formatMoney(roomElectricityTotal) }} in total.
        </p>
        <p v-else class="mt-2 text-xs font-semibold text-indigo-700 dark:text-indigo-300">
          Living alone: no splitting - this student pays the whole {{ formatMoney(roomElectricityTotal) }}.
        </p>
      </section>


      <!-- Who gets an invoice -->
      <section v-if="room" class="mt-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <h3 class="label mb-0">Students in this room ({{ pick.length }}/{{ occupantsCount }})</h3>
          <button type="button" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700" @click="toggleAll">
            {{ pick.length === occupantsCount ? 'Clear all' : 'Select all' }}
          </button>
        </div>

        <div class="mt-3 divide-y divide-slate-100 overflow-hidden rounded-xl border border-slate-200 dark:divide-slate-700 dark:border-slate-700">
          <!-- Every student can carry three discounts: the room-wide one above,
               their own individual one for this month, and the comprehensive one
               that also reaches what they still owe. Each row opens its own
               editor, and the full page opens in another tab. -->
          <div
            v-for="o in occupants"
            :key="o.student_id"
            class="p-3 transition-colors"
            :class="pick.includes(o.student_id) ? 'bg-indigo-50/50 dark:bg-indigo-500/10' : ''"
          >
            <div class="flex items-center gap-3">
              <label class="flex min-w-0 flex-1 cursor-pointer items-center gap-3">
                <input
                  :checked="pick.includes(o.student_id)"
                  type="checkbox"
                  class="h-4 w-4 shrink-0 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                  @change="toggle(o.student_id)"
                />
                <span class="min-w-0 flex-1">
                  <span class="block truncate text-sm font-medium text-slate-700 dark:text-slate-200">{{ o.name }}</span>
                  <span class="block text-[11px] text-slate-400">
                    Bed {{ o.bed_number }}
                    <template v-if="o.outstanding > 0"> · owes {{ formatMoney(o.outstanding) }}</template>
                    <template v-if="o.existing_bill"> · invoice already exists</template>
                  </span>
                </span>
              </label>
              <span class="shrink-0 text-sm font-semibold text-slate-800 dark:text-slate-100">{{ formatMoney(studentTotal(o)) }}</span>
            </div>
            <div class="mt-2 flex flex-wrap items-center gap-2 pl-7">
              <AppBadge v-if="roomDiscountLabel" :label="'Room-wide ' + roomDiscountLabel" tone="indigo" />
              <AppBadge v-if="monthLabel(o)" :label="'This month ' + monthLabel(o)" tone="green" />
              <AppBadge v-if="personalLabel(o)" :label="'Every invoice ' + personalLabel(o)" tone="amber" />
              <span v-if="storyFor(o).discount > 0" class="text-xs font-semibold text-emerald-600">
                -{{ formatMoney(storyFor(o).discount) }}
              </span>
              <AppButton size="sm" variant="secondary" @click="openEditor(o)">
                {{ storyFor(o).discount > 0 ? 'Change discount' : 'Discount' }}
              </AppButton>
              <router-link
                :to="'/admin/billing/discount/' + o.student_id"
                target="_blank"
                class="text-xs font-semibold text-indigo-600 hover:text-indigo-700"
              >
                Full page
              </router-link>
            </div>

            <!-- The discount of this one student: for this month, or for every
                 invoice they will ever get. -->
            <div
              v-if="editor.studentId === o.student_id"
              class="mt-3 rounded-xl border border-slate-200 bg-white p-3 dark:border-slate-700 dark:bg-slate-900/40"
            >
              <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <AppSelect v-model="editor.scope" label="Which discount" :options="personalChoiceOptions" />
                <AppSelect v-model="editor.discount_type" label="Kind" :options="discountTypeOptions" />
                <AppInput
                  v-model="editor.discount_value"
                  type="number"
                  step="0.01"
                  :disabled="editor.discount_type === 'none'"
                  :label="editor.discount_type === 'percent' ? 'Percent off (%)' : 'Amount off (USD)'"
                />
                <AppInput
                  v-model="editor.discount_note"
                  label="Reason (optional)"
                  placeholder="Scholarship, agreed with the office..."
                />
              </div>

              <p class="mt-2 text-xs leading-relaxed text-slate-400">{{ editorHint }}</p>

              <label v-if="editor.discount_type !== 'none' && o.existing_bill" class="mt-2 flex items-start gap-2 text-xs text-slate-500">
                <input
                  v-model="editor.apply_to_bill"
                  type="checkbox"
                  class="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                />
                <span>
                  Put it on the invoice that already exists for {{ form.month }} as well.
                  <span class="block text-slate-400">An invoice this student has already paid stays exactly as it was.</span>
                </span>
              </label>

              <div class="mt-3 flex flex-wrap items-center gap-2">
                <AppButton size="sm" :loading="savingDiscount" @click="saveStudentDiscount(o)">Save discount</AppButton>
                <AppButton size="sm" variant="secondary" :disabled="savingDiscount" @click="closeEditor">Cancel</AppButton>
                <span v-if="discountSavedFor === o.student_id" class="text-xs font-semibold text-emerald-600">
                  Saved.
                </span>
              </div>
              <p v-if="discountError" class="mt-2 text-xs text-rose-600">{{ discountError }}</p>
            </div>
          </div>
        </div>

        <p class="mt-2 text-xs leading-relaxed text-slate-400">
          Three discounts can come off an invoice: the room-wide one above, this student's own one for the
          month, and their comprehensive one. Open a student to set the last two.
          {{ discountedCount }} of {{ occupantsCount }} in this room carry one.
        </p>
      </section>

      <!-- Optional extras, per student: nothing is added unless it is typed here -->
      <section v-if="room" class="mt-5">
        <h3 class="label">Extras for every invoice (optional)</h3>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
          <AppInput
            v-model="form.internet"
            type="number"
            step="0.01"
            label="Internet (USD)"
            :hint="'Per student · the settings suggest ' + formatMoney(rates.internet_fee) + ' - leave 0 to skip'"
          />
          <AppInput
            v-model="form.cleaning"
            type="number"
            step="0.01"
            label="Cleaning (USD)"
            :hint="'Per student · the settings suggest ' + formatMoney(rates.cleaning_fee) + ' - leave 0 to skip'"
          />
          <AppInput v-model="form.other_charges" type="number" step="0.01" label="Other charges (USD)" hint="Per student" />
          <AppInput v-model="form.late_fees" type="number" step="0.01" label="Late fees (USD)" hint="Per student" />
        </div>
        <p class="mt-2 text-xs text-slate-400">
          No discount is typed here: the room-wide, individual and comprehensive ones are set above, and
          every invoice picks them up on its own.
        </p>
      </section>

      <div v-if="room" class="mt-5 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-slate-50 p-4 dark:bg-slate-900/40">
        <span class="text-sm text-slate-500">
          {{ pick.length }} invoice(s) · previous balances included
        </span>
        <div class="flex flex-wrap items-center gap-3">
          <span v-if="selectedDiscount > 0" class="text-xs font-semibold text-emerald-600">
            discounts -{{ formatMoney(selectedDiscount) }}
          </span>
          <span class="text-xl font-bold text-slate-800 sm:text-2xl dark:text-slate-100">{{ formatMoney(selectedTotal) }}</span>
        </div>
      </div>

      <p v-if="saveError" class="mt-4 text-sm text-rose-600">{{ saveError }}</p>
      <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
        <AppButton variant="secondary" to="/admin/billing" class="justify-center">Cancel</AppButton>
        <AppButton native-type="submit" :loading="saving" :disabled="!room || !pick.length" class="justify-center">
          {{ pick.length > 1 ? 'Create ' + pick.length + ' invoices' : 'Create invoice' }}
        </AppButton>
      </div>
    </form>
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
import { billingService } from '../../../services/billingService';
import { studentService } from '../../../services/studentService';
import { useToast } from '../../../composables/useToast';
import { apiError } from '../../../services/api';
import { formatMoney } from '../../../utils/format';
import {
  DISCOUNT_TYPE_OPTIONS,
  PERSONAL_DISCOUNT_CHOICES,
  discountLabel,
  discountStory,
  hasDiscount,
  roomShare,
  splitAmount,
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
  internet: 0, cleaning: 0, other_charges: 0, late_fees: 0,
});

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
const electricityShare = computed(() => Math.round((roomElectricityTotal.value / (occupantsCount.value || 1)) * 100) / 100);
const perPersonTotal = computed(() => rentPerPerson.value
  + waterPerPerson.value
  + electricityShare.value);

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
   The three discounts
   ---------------------------------------------------------------------------
   The room-wide one is saved on the room, the individual one on the student for
   one month, and the comprehensive one on the student for every invoice. The
   server adds them up for real when the invoice is written; utils/discount.js
   mirrors that, so the office sees what a change does before it is saved.
--------------------------------------------------------------------------- */

const discountTypeOptions = DISCOUNT_TYPE_OPTIONS;
const personalChoiceOptions = PERSONAL_DISCOUNT_CHOICES.map((c) => ({ value: c.value, label: c.label }));

/** The room-wide discount of the room being invoiced, as it is saved. */
const roomDiscountRow = computed(() => (room.value
  ? { discount_type: room.value.month_discount_type, discount_value: room.value.month_discount_value }
  : null));
const roomDiscountLabel = computed(() => discountLabel(roomDiscountRow.value));

/** The individual (this month only) discount of one student, as it is saved. */
function monthRow(occupant) {
  return { discount_type: occupant.month_discount_type, discount_value: occupant.month_discount_value };
}
const monthLabel = (occupant) => discountLabel(monthRow(occupant));
const personalLabel = (occupant) => discountLabel(occupant);

/** The month's own lines for one student: what the room rules charge them. */
function monthAmounts() {
  return {
    monthly_rent: rentPerPerson.value,
    water: waterPerPerson.value,
    electricity: electricityShare.value,
    internet: num(form.internet),
    cleaning_fee: num(form.cleaning),
    other_charges: num(form.other_charges),
  };
}

/**
 * One student's invoice: the room rules, the three discounts, their extras and
 * what they still owe from earlier months.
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
    amounts: monthAmounts(),
    room: roomShare(roomDiscountRow.value, occupantsCount.value, position),
    individual: monthRow(occupant),
    personal: occupant,
    arrears: Number(occupant.outstanding || 0),
    lateFees: num(form.late_fees),
  });
}

function studentTotal(occupant) {
  return storyFor(occupant).total;
}

/** How many students in this room a discount will come off. */
const discountedCount = computed(() => occupants.value.filter((o) => storyFor(o).discount > 0).length);

const selectedTotal = computed(() => pickedOccupants.value.reduce((sum, o) => sum + studentTotal(o), 0));
const selectedDiscount = computed(() => pickedOccupants.value
  .reduce((sum, o) => sum + storyFor(o).discount, 0));

/* The room-wide discount panel ------------------------------------------- */

const roomDiscount = reactive({ discount_type: 'none', discount_value: 0, discount_note: '', apply_to_bill: false });
const savingRoomDiscount = ref(false);
const roomDiscountError = ref('');
const roomDiscountSaved = ref('');

/** True when this room already has an invoice for the month being invoiced. */
const roomHasBills = computed(() => occupants.value.some((o) => Boolean(o.existing_bill)));

/**
 * What a fixed room-wide amount comes to for one student of this room.
 *
 * The amount is typed against the room as a whole - that is how the office
 * agrees it with the students - so it is divided between them rather than
 * coming off each of them in full. A percentage needs no such note: it is
 * already their own share of what their invoice comes to.
 */
const roomDiscountSplitNote = computed(() => {
  if (roomDiscount.discount_type !== 'amount' || occupantsCount.value < 1) return '';

  const value = Number(roomDiscount.discount_value) || 0;
  const shares = splitAmount(value, occupantsCount.value);
  if (!shares.length || !(shares[0] > 0)) return '';

  const each = formatMoney(shares[0]);
  const shared = shares.length > 1 && shares[shares.length - 1] !== shares[0]
    ? ' (the last student carries the odd cent)'
    : '';

  return occupantsCount.value === 1
    ? 'Off the room as a whole: this student pays ' + each + ' less.'
    : formatMoney(value) + ' off the room as a whole, divided between ' + occupantsCount.value
      + ' students: ' + each + ' each' + shared + '.';
});

/** Fill the panel with what is saved for this room and month. */
function fillRoomDiscount() {
  const row = roomDiscountRow.value || {};
  roomDiscount.discount_type = row.discount_type && row.discount_type !== 'none' ? row.discount_type : 'none';
  roomDiscount.discount_value = Number(row.discount_value || 0);
  roomDiscount.discount_note = (room.value && room.value.month_discount_note) || '';
  roomDiscount.apply_to_bill = false;
  roomDiscountError.value = '';
  roomDiscountSaved.value = '';
}

async function saveRoomDiscount(clear = false) {
  if (!room.value) return;

  const type = clear ? 'none' : roomDiscount.discount_type;
  const value = clear ? 0 : Number(roomDiscount.discount_value) || 0;

  if (!clear && type !== 'none' && !(value > 0)) {
    roomDiscountError.value = 'Type the amount or the percentage to take off.';
    return;
  }
  if (!clear && type === 'percent' && value > 100) {
    roomDiscountError.value = 'A percentage discount cannot be more than 100%.';
    return;
  }

  savingRoomDiscount.value = true;
  roomDiscountError.value = '';
  try {
    const { data } = await billingService.saveRoomDiscount(room.value.room_id, {
      discount_type: type,
      discount_value: value,
      discount_note: (roomDiscount.discount_note || '').trim() || null,
      month: form.month,
      year: Number(form.year) || now.getFullYear(),
      // Only a deliberately ticked box puts it on invoices that already exist.
      apply_to_bill: !clear && Boolean(roomDiscount.apply_to_bill),
    });
    toast.success(data.message || 'Room-wide discount saved');
    await refreshAfterDiscount();
    fillRoomDiscount();
    roomDiscountSaved.value = type === 'none'
      ? 'Removed - nothing comes off this room any more.'
      : (data.per_occupant === null || data.per_occupant === undefined
        ? 'Saved - it comes off the invoice of every student in this room.'
        : 'Saved - it comes off the room as a whole: ' + formatMoney(data.per_occupant) + ' each.');
  } catch (e) { roomDiscountError.value = apiError(e); } finally { savingRoomDiscount.value = false; }
}

function removeRoomDiscount() {
  roomDiscount.discount_type = 'none';
  roomDiscount.discount_value = 0;
  saveRoomDiscount(true);
}


/* One student's own discounts -------------------------------------------- */

const editor = reactive({
  studentId: null,
  scope: 'individual',
  discount_type: 'none',
  discount_value: 0,
  discount_note: '',
  apply_to_bill: false,
});
const savingDiscount = ref(false);
const discountError = ref('');
const discountSavedFor = ref(null);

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

  const row = editor.scope === 'individual' ? month : occupant;
  editor.discount_type = hasDiscount(row) ? row.discount_type : 'none';
  editor.discount_value = Number(row.discount_value || 0);
  editor.discount_note = (editor.scope === 'individual'
    ? occupant.month_discount_note
    : occupant.discount_note) || '';
  editor.apply_to_bill = false;
  discountError.value = '';
  discountSavedFor.value = null;
}

function closeEditor() {
  editor.studentId = null;
  discountError.value = '';
}

async function saveStudentDiscount(occupant) {
  const choice = PERSONAL_DISCOUNT_CHOICES.find((c) => c.value === editor.scope) || PERSONAL_DISCOUNT_CHOICES[0];
  const value = Number(editor.discount_value) || 0;
  discountError.value = '';

  if (editor.discount_type !== 'none' && !(value > 0)) {
    discountError.value = 'Type the amount or the percentage to take off.';
    return;
  }
  if (editor.discount_type === 'percent' && value > 100) {
    discountError.value = 'A percentage discount cannot be more than 100%.';
    return;
  }

  savingDiscount.value = true;
  try {
    const { data } = await studentService.saveDiscount(occupant.student_id, {
      // month = this student, this month only; all = every invoice they get.
      scope: choice.scope,
      discount_type: editor.discount_type,
      discount_value: value,
      discount_note: (editor.discount_note || '').trim() || null,
      month: form.month,
      year: Number(form.year) || now.getFullYear(),
      apply_to_bill: Boolean(editor.apply_to_bill),
    });
    toast.success(data.message || 'Discount saved');
    await refreshAfterDiscount();
    discountSavedFor.value = occupant.student_id;
  } catch (e) { discountError.value = apiError(e); } finally { savingDiscount.value = false; }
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

async function save() {
  if (!room.value) { saveError.value = 'Pick a room first'; return; }
  if (!pick.value.length) { saveError.value = 'Tick at least one student'; return; }

  saving.value = true; saveError.value = '';
  try {
    const month = form.month;
    const year = Number(form.year) || now.getFullYear();
    const wholeRoom = pick.value.length === occupantsCount.value;
    // The room endpoint splits to the cent and applies the discounts of the
    // month on its own (the room-wide one, each student's individual one and
    // their comprehensive one); only late fees have to go through one invoice
    // at a time.
    const canBulk = wholeRoom && !num(form.late_fees);

    if (canBulk) {
      // One reading for the whole room: the API writes an invoice per occupant
      // and divides the electricity so the room pays the bill exactly.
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
      for (const studentId of pick.value) {
        await billingService.create({
          student_id: studentId,
          month,
          year,
          due_date: form.due_date,
          units: form.units,
          room_electricity_total: form.room_electricity_total,
          follow_room_rules: true,
          internet: num(form.internet),
          cleaning_fee: num(form.cleaning),
          other_charges: num(form.other_charges),
          // No discount is sent: the API takes the room-wide, individual and
          // comprehensive ones off on its own.
          late_fees: num(form.late_fees),
        });
      }
      toast.success(pick.value.length + ' invoice(s) created');
    }
    router.push('/admin/billing');
  } catch (e) { saveError.value = apiError(e); } finally { saving.value = false; }
}

watch(() => form.room_id, onRoomChanged);
watch(() => form.floor, selectFirstRoom);
watch([() => form.month, () => form.year], () => { syncDueDate(); load(); });

/**
 * Fetch the room again, so the discounts that were just saved - here or on the
 * page open in another tab - show up in the figures, while everything already
 * ticked and typed stays exactly as it was.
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

onMounted(() => {
  syncDueDate();
  load();
  window.addEventListener('focus', refreshOnFocus);
});

onUnmounted(() => window.removeEventListener('focus', refreshOnFocus));
</script>

