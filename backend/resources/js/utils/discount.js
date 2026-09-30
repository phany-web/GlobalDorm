import { formatMoney } from './format';

/* ---------------------------------------------------------------------------
   The three discounts
   ---------------------------------------------------------------------------
   The office can give three different discounts, and this module is the one
   place the pages work out what each of them does to an invoice:

     individual    - one student, one month only: the rent, the water, the
                     electricity and the other fees of that month.
     room wide     - the whole room, one month only, on the same lines. A
                     percentage is each occupant's own share of the month, while
                     a fixed amount is what the room saves as a whole and is
                     therefore divided between its occupants (see roomShare).
     comprehensive - the student's own discount. It is not tied to a month and
                     it reaches every cost, the late fees and the arrears
                     (what they still owe from earlier months) included.

   This mirrors BillingCalculator::story() on the server, and it is only ever
   used to show the office what a change would do before it is saved - the
   invoice itself is always worked out by the API.
--------------------------------------------------------------------------- */

/** The two scopes the API saves a student's own discount under. */
export const DISCOUNT_SCOPES = {
  MONTH: 'month',   // this month only
  ALL: 'all',       // every invoice, arrears included
};

/**
 * What the office can pick from, and what each choice means.
 *
 * "individual" and "comprehensive" are saved on the student, "room" on the room
 * itself - all three are offered on the discount page, while the Create Invoice
 * page has its own panel for the room-wide one.
 */
export const DISCOUNT_CHOICES = [
  {
    value: 'individual',
    scope: DISCOUNT_SCOPES.MONTH,
    label: 'Individual discount (this month only)',
    short: 'Individual - this month',
    hint: 'This one student, for the month being invoiced: rent, water, electricity and the other fees. '
      + 'What they still owe from earlier months is not touched.',
  },
  {
    value: 'room',
    scope: DISCOUNT_SCOPES.MONTH,
    label: 'Room-wide discount (this month only)',
    short: 'Whole room - this month',
    hint: 'Every student living in the room, for the month being invoiced: rent, water, electricity and the '
      + 'other fees each. Their arrears and late fees are not touched.',
  },
  {
    value: 'comprehensive',
    scope: DISCOUNT_SCOPES.ALL,
    label: 'Comprehensive personal discount (all costs, arrears included)',
    short: 'Every invoice, all costs',
    hint: 'Saved on the student, so every invoice from now on uses it. It is worked out on everything the '
      + 'invoice is made of - the late fees and the arrears included.',
  },
];

/** The same three, minus the room-wide one: that has its own panel. */
export const PERSONAL_DISCOUNT_CHOICES = DISCOUNT_CHOICES.filter((choice) => choice.value !== 'room');

/** none | amount | percent - the kinds the API accepts. */
export const DISCOUNT_TYPE_OPTIONS = [
  { value: 'none', label: 'No discount' },
  { value: 'amount', label: 'Fixed amount (USD)' },
  { value: 'percent', label: 'Percentage (%)' },
];

/** Round to the cent the way the invoices do. */
export function round2(value) {
  return Math.round((Number(value) || 0) * 100) / 100;
}

/** True when a saved row (or a student/occupant) carries a discount that counts. */
export function hasDiscount(row) {
  return Boolean(row)
    && ['amount', 'percent'].includes(row.discount_type)
    && Number(row.discount_value || 0) > 0;
}

/** How the office reads it: "10%" or "$5.00 off", or null when there is none. */
export function discountLabel(row) {
  if (!hasDiscount(row)) return null;

  const value = Number(row.discount_value || 0);
  if (row.discount_type === 'percent') {
    return String(round2(value)).replace(/\.0+$/, '') + '%';
  }

  return formatMoney(value) + ' off';
}

/** Just the value, for headings: "10%" / "$5.00". */
export function discountValue(row) {
  const label = discountLabel(row);
  return label ? label.replace(' off', '') : '';
}

/**
 * What one discount takes off an amount.
 *
 * A fixed amount is capped at the amount it applies to and a percentage can
 * never be more than all of it, so a discount only ever lowers what is owed.
 */
export function amountOff(row, base) {
  const cap = Math.max(round2(base), 0);
  if (!hasDiscount(row) || cap <= 0) return 0;

  const value = Number(row.discount_value || 0);
  if (row.discount_type === 'percent') {
    return round2(Math.min(cap, (cap * value) / 100));
  }

  return round2(Math.min(cap, value));
}

/**
 * Divide an amount into the shares that add up to it exactly, the way the API
 * does (BillingCalculator::split): the odd cent lands on the last share.
 *
 * @returns {number[]} one share per part, empty when there is nobody to share with
 */
export function splitAmount(amount, parts) {
  const count = Math.trunc(Number(parts) || 0);
  if (count < 1) return [];

  const cents = Math.round((Number(amount) || 0) * 100);
  const each = Math.trunc(cents / count);
  const shares = new Array(count).fill(each);
  shares[count - 1] += cents - each * count;

  return shares.map((share) => round2(share / 100));
}

/**
 * What the room-wide discount takes off the invoice of one occupant.
 *
 * A percentage applies to whatever is left on that student's own invoice, so
 * the saved row is simply handed back. A fixed amount was agreed against the
 * room as a whole (the office typed what the room saves), so it is divided
 * between the occupants and this student gets their own share of it - typing
 * $60 off a room of six takes $10 off each of them, never $60 off each of them.
 *
 * Mirrors BillingCalculator::roomOffFor on the server.
 *
 * @param {object|null} row        the room-wide discount of that month
 * @param {number} occupants       how many students live in the room
 * @param {number} index           where this student sits in the room (0 first)
 */
export function roomShare(row, occupants, index = 0) {
  if (!hasDiscount(row) || row.discount_type !== 'amount') return row;

  const shares = splitAmount(Number(row.discount_value || 0), occupants);
  if (!shares.length) return row;

  const position = Math.min(Math.max(Math.trunc(Number(index) || 0), 0), shares.length - 1);

  return { ...row, discount_value: shares[position] };
}

/**
 * The money story of one invoice, exactly as the API adds it up.
 *
 *   amounts      - the month's own lines (rent, water, electricity, the fees)
 *   room         - the room-wide discount of that month, already handed to this
 *                  student with roomShare() when it is a fixed amount
 *   individual   - the student's own discount for that month, when there is one
 *   personal     - the student's comprehensive discount, when they carry one
 *   arrears      - what they still owe from earlier months
 *   lateFees     - the late fees on this invoice
 *   oneOff       - a discount typed straight on the invoice
 */
export function discountStory({
  amounts = {},
  room = null,
  individual = null,
  personal = null,
  arrears = 0,
  lateFees = 0,
  oneOff = 0,
} = {}) {
  const monthBase = round2(
    Number(amounts.monthly_rent || 0)
    + Number(amounts.water || 0)
    + Number(amounts.electricity || 0)
    + Number(amounts.internet || 0)
    + Number(amounts.cleaning_fee || 0)
    + Number(amounts.other_charges || 0),
  );

  // The room's discount comes off first, then the student's own one for the
  // month: each is capped at what is left, so neither can reach the arrears.
  const roomOff = amountOff(room, monthBase);
  const individualOff = amountOff(individual, round2(monthBase - roomOff));
  const typed = round2(Math.min(
    Math.max(Number(oneOff) || 0, 0),
    Math.max(round2(monthBase - roomOff - individualOff), 0),
  ));
  const monthDiscount = round2(roomOff + individualOff + typed);
  const afterMonth = round2(monthBase - monthDiscount);

  // Everything the invoice is made of. The comprehensive discount is the only
  // one that looks at this, so it is the only one that can lower the arrears.
  const personalBase = round2(afterMonth + Number(lateFees || 0) + Number(arrears || 0));
  const personalOff = amountOff(personal, personalBase);

  return {
    monthBase,
    roomOff,
    individualOff,
    typed,
    monthDiscount,
    afterMonth,
    // The two halves of what is left owing, handed back as they came in: the
    // pages show them next to the month when they add the whole bill up.
    lateFees: round2(Number(lateFees) || 0),
    arrears: round2(Number(arrears) || 0),
    personalBase,
    personalOff,
    discount: round2(monthDiscount + personalOff),
    total: round2(personalBase - personalOff),
  };
}
