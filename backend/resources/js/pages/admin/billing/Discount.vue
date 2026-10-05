<template>
  <div class="max-w-3xl">
    <AppPageHeader
      :title="student ? student.full_name : 'Student discount'"
      :subtitle="student ? (student.student_id || '') + ' - the discounts on this invoice' : 'Loading...'"
    >
      <template #actions>
        <AppButton variant="secondary" to="/admin/billing/create">Create Invoice</AppButton>
        <AppButton v-if="student" variant="secondary" :to="'/admin/students/' + studentId">Profile</AppButton>
      </template>
    </AppPageHeader>

    <AppErrorState v-if="error" :message="error" @retry="load" />
    <AppLoading v-else-if="loading" />

    <template v-else-if="data">
      <!-- Where the student lives, and which month we are looking at -->
      <div class="card p-5">
        <div class="flex flex-wrap items-center gap-3">
          <div class="min-w-0 flex-1">
            <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ student.full_name }}</p>
            <p class="mt-0.5 text-xs text-slate-400">
              <template v-if="room">{{ room.floor }} - Room {{ room.room_number }} &middot; Bed {{ room.bed_number }}</template>
              <template v-else>No bed assigned yet</template>
            </p>
          </div>
          <AppBadge v-if="room && room.private" label="Private room" tone="green" />
          <AppBadge v-else-if="room" :label="room.occupants_count + ' sharing the room'" tone="indigo" />
        </div>

        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
          <AppSelect v-model="month" label="Month" :options="monthOptions" />
          <AppInput v-model="year" type="number" label="Year" />
        </div>
      </div>

      <!-- What the month costs before any discount -->
      <div class="card mt-5 p-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <h3 class="text-sm font-semibold text-slate-700 dark:text-slate-200">What {{ month }} {{ year }} costs</h3>
          <AppBadge :label="source === 'bill' ? 'From the invoice' : 'From the room rules'" tone="slate" />
        </div>

        <dl class="mt-3 space-y-2 text-sm">
          <div v-for="row in amountRows" :key="row.label" class="flex items-center justify-between">
            <dt class="text-slate-500">{{ row.label }}</dt>
            <dd class="font-medium text-slate-700 dark:text-slate-200">{{ formatMoney(row.value) }}</dd>
          </div>
          <div class="flex items-center justify-between border-t border-slate-100 pt-2 dark:border-slate-700">
            <dt class="font-semibold text-slate-700 dark:text-slate-200">Bill before the discounts</dt>
            <dd class="font-semibold text-slate-800 dark:text-slate-100">{{ formatMoney(base) }}</dd>
          </div>
        </dl>

        <p v-if="source === 'room_rules'" class="mt-3 rounded-xl bg-slate-50 p-3 text-xs leading-relaxed text-slate-500 dark:bg-slate-900/40">
          This month has not been invoiced yet, so the rent and the water follow the room rules -
          the electricity is added when you invoice.
        </p>
        <p v-else-if="bill" class="mt-3 text-xs text-slate-400">
          Invoice {{ bill.bill_number }} &middot; {{ bill.status }} &middot; still owed {{ formatMoney(bill.remaining_balance) }}
        </p>
      </div>
      <!-- The three discounts: what is saved, and what each of them takes off -->
      <div class="card mt-5 p-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <h3 class="text-sm font-semibold text-slate-700 dark:text-slate-200">Discounts on this invoice</h3>
          <AppBadge v-if="story.discount > 0" :label="'Total ' + formatMoney(story.discount) + ' off'" tone="green" />
        </div>

        <ul class="mt-3 divide-y divide-slate-100 dark:divide-slate-700">
          <li v-for="row in savedRows" :key="row.key" class="flex flex-wrap items-center gap-3 py-3">
            <div class="min-w-0 flex-1">
              <p class="text-sm font-medium text-slate-700 dark:text-slate-200">
                {{ row.title }}
                <span v-if="row.label" class="font-normal text-slate-400">&middot; {{ row.label }}</span>
              </p>
              <p class="text-xs leading-relaxed text-slate-400">{{ row.meaning }}</p>
              <p v-if="row.note" class="text-xs text-slate-400">Reason: {{ row.note }}</p>
            </div>
            <span class="text-sm font-semibold" :class="row.amount > 0 ? 'text-emerald-600' : 'text-slate-300'">
              {{ row.amount > 0 ? '- ' + formatMoney(row.amount) : 'none' }}
            </span>
            <AppButton size="sm" variant="secondary" @click="edit(row.key)">
              {{ row.amount > 0 ? 'Change' : 'Give one' }}
            </AppButton>
          </li>
        </ul>

        <p class="mt-2 text-xs leading-relaxed text-slate-400">
          The three of them stack. The room-wide discount for the month comes off first, then this student's own
          one for the month, and last the comprehensive one, which is the only one that looks at everything that
          is left - the late fees and the arrears included.
        </p>
      </div>

      <!-- Give one of the three -->
      <form class="card mt-5 p-5" @submit.prevent="save">
        <h3 class="text-sm font-semibold text-slate-700 dark:text-slate-200">Give a discount</h3>

        <div class="mt-4 grid grid-cols-1 gap-4">
          <AppSelect v-model="form.scope" label="Which discount" :options="scopeOptions" />

          <!-- Cost by cost: tick every cost this discount comes off and give
               each of them its own kind and figure - 20% off the rent and 40%
               off the water, side by side. -->
          <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-700">
            <div class="hidden grid-cols-[1.4fr_1.1fr_1fr] items-center gap-3 border-b border-slate-100 bg-slate-50 px-3 py-2 text-[11px] font-semibold uppercase tracking-wide text-slate-400 sm:grid dark:border-slate-700 dark:bg-slate-900/40">
              <span>Cost</span>
              <span>Kind</span>
              <span>Off</span>
            </div>
            <div
              v-for="row in form.rows"
              :key="row.key"
              class="grid grid-cols-1 gap-3 border-b border-slate-100 px-3 py-3 last:border-0 sm:grid-cols-[1.4fr_1.1fr_1fr] sm:items-center sm:py-2 dark:border-slate-700"
            >
              <label class="tick-flat" :class="row.on ? 'tick-flat-on' : ''">
                <input type="checkbox" :checked="row.on" @change="tickRule(row, $event.target.checked)" />
                <span class="tick-box" :class="{ 'tick-box-on': row.on }">
                  <AppIcon name="Check" :size="11" />
                </span>
                <span class="tick-title">{{ row.label }}</span>
              </label>
              <AppSelect v-model="row.discount_type" :options="typeOptions" :disabled="!row.on" />
              <AppInput
                v-model="row.value"
                type="number"
                step="0.01"
                size="sm"
                :disabled="!row.on"
                :placeholder="row.discount_type === 'percent' ? '%' : '$'"
              />
            </div>
          </div>

          <AppInput
            v-model="form.discount_note"
            label="Reason (optional)"
            placeholder="Scholarship, family, agreed with the office..."
          />
        </div>

        <p class="mt-3 rounded-xl bg-slate-50 p-3 text-xs leading-relaxed text-slate-500 dark:bg-slate-900/40">
          {{ choiceHint }}
          <span v-if="roomShareNote" class="mt-1 block font-medium text-slate-600 dark:text-slate-300">
            {{ roomShareNote }}
          </span>
        </p>

        <dl class="mt-4 space-y-2 rounded-xl bg-slate-50 p-4 text-sm dark:bg-slate-900/40">
          <div class="flex items-center justify-between">
            <dt class="text-slate-500">Bill before the discounts</dt>
            <dd class="font-medium text-slate-700 dark:text-slate-200">{{ formatMoney(previewBase) }}</dd>
          </div>
          <div v-for="line in previewLines" :key="line.label" class="flex items-center justify-between">
            <dt class="text-slate-500">{{ line.label }}</dt>
            <dd class="font-medium text-emerald-600">- {{ formatMoney(line.value) }}</dd>
          </div>
          <div class="flex items-center justify-between border-t border-slate-200 pt-2 dark:border-slate-700">
            <dt class="font-semibold text-slate-700 dark:text-slate-200">The student pays</dt>
            <dd class="text-lg font-bold text-slate-800 dark:text-slate-100">{{ formatMoney(story.total) }}</dd>
          </div>
        </dl>

        <!-- Cost by cost: what each cost came to, what came off it, and what is
             left of it - the same rows the invoice itself prints -->
        <div class="table-wrap mt-4">
          <table class="table">
            <thead>
              <tr>
                <th>Cost</th>
                <th class="text-right">Charged</th>
                <th class="text-right">Off</th>
                <th class="text-right">Left</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="line in previewItems" :key="line.key">
                <td class="text-slate-600 dark:text-slate-300">{{ line.label }}</td>
                <td class="text-right text-slate-500">{{ formatMoney(line.amount) }}</td>
                <td class="text-right" :class="line.off > 0 ? 'font-medium text-emerald-600' : 'text-slate-300'">
                  {{ line.off > 0 ? '- ' + formatMoney(line.off) : '-' }}
                </td>
                <td class="text-right font-medium text-slate-700 dark:text-slate-200">{{ formatMoney(line.net) }}</td>
              </tr>
            </tbody>
          </table>
        </div>

        <label
          v-if="openBill"
          class="tick mt-4"
          :class="form.apply_to_bill ? 'tick-on' : ''"
        >
          <input v-model="form.apply_to_bill" type="checkbox" />
          <span class="tick-box" :class="{ 'tick-box-on': form.apply_to_bill }">
            <AppIcon name="Check" :size="11" />
          </span>
          <span class="min-w-0">
            <span class="tick-title">
              Put it on this invoice as well ({{ bill.bill_number }} · still owed {{ formatMoney(bill.remaining_balance) }}).
            </span>
            <span class="tick-hint">
              An invoice that is already paid stays exactly as it was. A room-wide discount reaches every invoice
              of this room for the month, not only this student's.
            </span>
          </span>
        </label>

        <p v-if="saveError" class="mt-4 text-sm text-rose-600">{{ saveError }}</p>

        <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
          <AppButton
            v-if="editingHasValue"
            variant="secondary"
            class="justify-center"
            @click="removeDiscount"
          >
            Remove this discount
          </AppButton>
          <AppButton native-type="submit" :loading="saving" class="justify-center">Save discount</AppButton>
        </div>
      </form>

    </template>
  </div>
</template>

<script setup>

import { ref, reactive, computed, onMounted, watch } from 'vue';
import { useRoute } from 'vue-router';
import AppPageHeader from '../../../components/common/AppPageHeader.vue';
import AppIcon from '../../../components/common/AppIcon.vue';
import AppInput from '../../../components/ui/AppInput.vue';
import AppSelect from '../../../components/ui/AppSelect.vue';
import AppButton from '../../../components/ui/AppButton.vue';
import AppBadge from '../../../components/ui/AppBadge.vue';
import AppLoading from '../../../components/ui/AppLoading.vue';
import AppErrorState from '../../../components/ui/AppErrorState.vue';
import { studentService } from '../../../services/studentService';
import { billingService } from '../../../services/billingService';
import { useToast } from '../../../composables/useToast';
import { apiError } from '../../../services/api';
import { formatMoney } from '../../../utils/format';
import {
  DISCOUNT_CHOICES,
  DISCOUNT_ITEMS,
  DISCOUNT_TYPE_OPTIONS,
  MONTH_ITEMS,
  discountLabel,
  discountStory,
  hasDiscount,
  roomItemShares,
  roomShare,
  ruleRows,
  ruleRowsError,
  rulesFromRows,
  tickRule,
} from '../../../utils/discount';

const route = useRoute();
const toast = useToast();

const studentId = route.params.studentId;
const months = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
const monthOptions = months.map((m) => ({ value: m, label: m }));
const now = new Date();

const loading = ref(true);
const saving = ref(false);
const error = ref('');
const saveError = ref('');
const data = ref(null);
const month = ref(months[now.getMonth()]);
const year = ref(now.getFullYear());

const scopeOptions = DISCOUNT_CHOICES.map((c) => ({ value: c.value, label: c.label }));
const typeOptions = DISCOUNT_TYPE_OPTIONS;

// The three the office picks between, and what they are typing now: a discount
// is given cost by cost, so the form holds one rule per cost.
const form = reactive({
  scope: 'individual',
  rows: ruleRows(null, MONTH_ITEMS),
  discount_note: '',
  apply_to_bill: false,
});

/** The costs a discount of one kind can reach, in the order it spends them. */
function itemsOf(scope) {
  // The comprehensive discount follows the student into every month, so it
  // reaches the late fees and the arrears as well; the other two only ever look
  // at the month's own costs.
  return scope === 'comprehensive' ? DISCOUNT_ITEMS : MONTH_ITEMS;
}

const student = computed(() => (data.value ? data.value.student : null));
const room = computed(() => (data.value ? data.value.room : null));
const bill = computed(() => (data.value ? data.value.bill : null));
const source = computed(() => (data.value ? data.value.source : 'room_rules'));

// Where this student sits in the room, and how many share it: a fixed
// room-wide amount is divided between them, and the preview here has to hand
// this student the same share the API gives them on the invoice.
const occupantCount = computed(() => Number((room.value && room.value.occupants_count) || 1));
const occupantIndex = computed(() => Number((room.value && room.value.occupant_index) || 0));

/** The invoice of the chosen month, when it still has money on it. */
const openBill = computed(() => Boolean(bill.value) && Number(bill.value.remaining_balance || 0) > 0);
const chosen = computed(() => DISCOUNT_CHOICES.find((c) => c.value === form.scope) || DISCOUNT_CHOICES[0]);
const choiceHint = computed(() => chosen.value.hint);

/**
 * What the fixed amounts being typed come to for this student.
 *
 * The office types what the room as a whole saves on each cost, so it is divided
 * between the students living there - this one carries their own share of it.
 */
const roomShareNote = computed(() => {
  if (form.scope !== 'room' || occupantCount.value < 1) return '';

  const shares = roomItemShares({ rules: rulesFromRows(form.rows) }, occupantCount.value)
    .filter((share) => share.room > 0);
  if (!shares.length) return '';

  return shares.map((share) => share.label + ' ' + formatMoney(share.room)).join(', ')
    + ' off the room as a whole, divided between ' + occupantCount.value
    + (occupantCount.value === 1 ? ' student: ' : ' students: ')
    + (occupantCount.value === 1 ? 'this student' : 'this one') + ' carries their share of it.';
});

/**
 * One saved discount, in the shape the preview works with.
 *
 * The rules are the discount as it was really given, cost by cost. The type and
 * value columns are the older way of saving one, and rulesOf() reads them on its
 * own for a discount given before the costs were split up.
 */
function rowOf(saved) {
  if (!saved) return null;
  return {
    rules: saved.rules || null,
    discount_type: saved.discount_type,
    discount_value: saved.discount_value,
  };
}

const roomRow = computed(() => rowOf(data.value && data.value.month_discounts ? data.value.month_discounts.room : null));
const monthRow = computed(() => rowOf(data.value && data.value.month_discounts ? data.value.month_discounts.student : null));
const personalRow = computed(() => rowOf(data.value ? data.value.personal : null));
/** The server's own figure for the bill before any discount. */
const base = computed(() => (data.value ? Number(data.value.base || 0) : 0));

/** True when the discount the form is looking at is already saved. */
const editingHasValue = computed(() => {
  const saved = form.scope === 'room'
    ? roomRow.value
    : (form.scope === 'comprehensive' ? personalRow.value : monthRow.value);
  return hasDiscount(saved);
});

/** The three discounts with the one being typed swapped in, for the preview. */
const drafted = computed(() => {
  const typed = { rules: rulesFromRows(form.rows) };
  const saved = { room: roomRow.value, individual: monthRow.value, personal: personalRow.value };

  if (form.scope === 'room') return { ...saved, room: typed };
  if (form.scope === 'comprehensive') return { ...saved, personal: typed };
  return { ...saved, individual: typed };
});

/**
 * The money story of the invoice, with what is typed right now taken into
 * account.
 *
 * The room-wide discount is handed to this student the way the API hands it to
 * them: a percentage is applied to their own share of the month, while a fixed
 * amount is off the room as a whole and divided between its students.
 */
const story = computed(() => {
  const amounts = data.value ? data.value.amounts || {} : {};
  return discountStory({
    amounts,
    room: roomShare(drafted.value.room, occupantCount.value, occupantIndex.value),
    individual: drafted.value.individual,
    personal: drafted.value.personal,
    arrears: Number(amounts.previous_balance || 0),
    lateFees: Number(amounts.late_fees || 0),
  });
});

/** Everything the bill is made of, before any of the discounts. */
const previewBase = computed(() => Number(story.value.monthBase || 0)
  + Number(story.value.late_fees || 0) + Number(story.value.arrears || 0));

/** What each of the three takes off this invoice, in the order they apply. */
const previewLines = computed(() => [
  { label: 'Room-wide (this month only)', value: story.value.roomOff },
  { label: 'Individual (this month only)', value: story.value.individualOff },
  { label: 'Comprehensive (all costs, arrears included)', value: story.value.personalOff },
].filter((line) => line.value > 0));

/**
 * The invoice cost by cost, as it now stands: what each cost came to, what came
 * off it and what is left of it - the same rows the invoice itself prints. The
 * office checks the discount against these before saving it.
 */
const previewItems = computed(() => story.value.lines.filter((line) => line.amount > 0 || line.off > 0));

/** The three of them as they stand, so the office sees the whole picture. */
const savedRows = computed(() => {
  const monthDiscounts = (data.value && data.value.month_discounts) || {};

  return [
    {
      key: 'room',
      title: 'Room-wide discount',
      meaning: 'The whole room, this month only: rent, water, electricity and the other fees each. '
        + 'A fixed amount is off the room as a whole and divided between its students.',
      label: discountLabel(roomRow.value),
      note: monthDiscounts.room ? monthDiscounts.room.discount_note : null,
      amount: story.value.roomOff,
    },
    {
      key: 'individual',
      title: 'Individual discount',
      meaning: 'This student, this month only: rent, water, electricity and the other fees.',
      label: discountLabel(monthRow.value),
      note: monthDiscounts.student ? monthDiscounts.student.discount_note : null,
      amount: story.value.individualOff,
    },
    {
      key: 'comprehensive',
      title: 'Comprehensive personal discount',
      meaning: 'Saved on the student: every invoice, worked out on all costs - late fees and arrears included.',
      label: discountLabel(personalRow.value),
      note: data.value && data.value.personal ? data.value.personal.discount_note : null,
      amount: story.value.personalOff,
    },
  ];
});
/** The note saved with one of the three discounts. */
function noteOf(scope) {
  if (scope === 'room') return (data.value && data.value.month_discounts && data.value.month_discounts.room
    ? data.value.month_discounts.room.discount_note : '') || '';
  if (scope === 'comprehensive') return (data.value && data.value.personal ? data.value.personal.discount_note : '') || '';
  return (data.value && data.value.month_discounts && data.value.month_discounts.student
    ? data.value.month_discounts.student.discount_note : '') || '';
}

/** The saved row of one of the three discounts. */
function savedOf(scope) {
  if (scope === 'room') return roomRow.value;
  if (scope === 'comprehensive') return personalRow.value;
  return monthRow.value;
}

/** Open the form on whatever is already saved for the chosen month. */
function fillForm() {
  const first = ['individual', 'comprehensive', 'room'].find((scope) => hasDiscount(savedOf(scope))) || 'individual';
  edit(first);
}

/** Point the form at one of the three, filled in with what is saved for it. */
function edit(scope) {
  const row = savedOf(scope);

  form.scope = scope;
  form.rows = ruleRows(row, itemsOf(scope));
  form.discount_note = noteOf(scope);
  form.apply_to_bill = false;
  saveError.value = '';
}

/**
 * The figures for the chosen month. Coming back from another month refreshes
 * them but leaves a half-typed discount alone, so the form is only filled from
 * what is saved when the page loads.
 */
async function load(fill = true) {
  loading.value = true;
  error.value = '';
  try {
    const res = await studentService.discount(studentId, {
      month: month.value,
      year: Number(year.value) || now.getFullYear(),
    });
    data.value = res.data || null;
    if (fill) fillForm();
  } catch (e) { error.value = apiError(e); } finally { loading.value = false; }
}

async function save() {
  saveError.value = '';

  // Cost by cost: every cost ticked needs its own figure beside it. Unticking
  // every one of them - or the Remove button - takes the discount away.
  const problem = ruleRowsError(form.rows);
  if (problem) {
    saveError.value = problem;
    return;
  }
  if (form.scope === 'room' && !room.value) {
    saveError.value = 'This student has no room yet, so there is no room-wide discount to give.';
    return;
  }

  saving.value = true;
  try {
    const payload = {
      // One rule per cost as it was typed; a cost that takes nothing off is left
      // out, and nothing left at all takes the discount away.
      rules: rulesFromRows(form.rows),
      discount_note: (form.discount_note || '').trim() || null,
      month: month.value,
      year: Number(year.value) || now.getFullYear(),
      apply_to_bill: Boolean(form.apply_to_bill),
    };

    const res = form.scope === 'room'
      ? await billingService.saveRoomDiscount(room.value.room_id, payload)
      // month = this student, this month only; all = every invoice they get.
      : await studentService.saveDiscount(studentId, { ...payload, scope: chosen.value.scope });

    toast.success(res.data && res.data.message ? res.data.message : 'Discount saved');
    await load(false);
  } catch (e) { saveError.value = apiError(e); } finally { saving.value = false; }
}

/** Take the discount of the chosen kind away again - off the open invoice too, if that is ticked. */
function removeDiscount() {
  form.rows.forEach((row) => {
    tickRule(row, false);
    row.discount_type = 'none';
    row.value = 0;
  });
  save();
}

// The amounts the office reads: the month's own lines, and what still stands
// on the bill from earlier months.
const amountRows = computed(() => {
  const a = data.value ? data.value.amounts : {};
  return [
    { label: 'Rent', value: a.monthly_rent },
    { label: 'Water', value: a.water },
    { label: 'Electricity', value: a.electricity },
    { label: 'Internet', value: a.internet },
    { label: 'Cleaning', value: a.cleaning_fee },
    { label: 'Other charges', value: a.other_charges },
    { label: 'Late fees', value: a.late_fees },
    { label: 'Previous balance (arrears)', value: a.previous_balance },
  ].filter((row) => Number(row.value || 0) > 0);
});

watch([month, year], () => load(false));
onMounted(() => load());
</script>
