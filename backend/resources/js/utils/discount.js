import { formatMoney } from './format';

/* ---------------------------------------------------------------------------
   The three discounts, cost by cost
   ---------------------------------------------------------------------------
   A discount is not one rule over the whole invoice any more: the office gives
   it cost by cost - "$2 off the rent and 10% off the electricity, side by
   side". A rule is therefore keyed by the cost it belongs to:

     { monthly_rent: { type: 'amount',  value: 2 },
       electricity:  { type: 'percent', value: 10, note: 'agreed with the office' } }

   A fixed amount is money that is spent cost by cost, in the order of
   MONTH_ITEMS: what one cost cannot take is passed on to the next, so $15 off
   the rent does reach the water when the rent itself is only $10. A rule keyed
   "all" - the older way of saying "every cost", which is what a discount saved
   before the costs were ever split up carries - walks the costs the same way.
   A percentage comes off each cost it is given on its own.

   The office can give three of these discounts, and this module is the one
   place the pages work out what each of them does to an invoice:

     individual    - one student, one month only: the rent, the water, the
                     electricity and the other fees of that month.
     room wide     - the whole room, one month only, on the same costs. Every
                     occupant is handed the same rules, except that a fixed
                     amount - what the room as a whole saves - is divided
                     between them first (see roomShare).
     comprehensive - the student's own discount. It is not tied to a month and
                     it reaches every cost, the late fees and the arrears
                     (what they still owe from earlier months) included.

   This mirrors BillingCalculator on the server, and it is only ever used to
   show the office what a change would do before it is saved - the invoice
   itself is always worked out by the API.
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
    hint: 'This one student, for the month being invoiced: rent, water, electricity and the other fees - '
      + 'give it cost by cost. What they still owe from earlier months is not touched.',
  },
  {
    value: 'room',
    scope: DISCOUNT_SCOPES.MONTH,
    label: 'Room-wide discount (this month only)',
    short: 'Whole room - this month',
    hint: 'Every student living in the room, for the month being invoiced: rent, water, electricity and the '
      + 'other fees each - given cost by cost. A fixed amount is what the room as a whole saves, so it is '
      + 'divided between its students. Their arrears and late fees are not touched.',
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

/**
 * The costs of an ordinary month, in the order a fixed amount is spent down
 * them: the rent first, then the utilities and the fees that sit next to them.
 *
 * Mirrors BillingCalculator::ITEMS on the server.
 */
export const MONTH_ITEMS = [
  { key: 'monthly_rent', label: 'Rent' },
  { key: 'water', label: 'Water' },
  { key: 'electricity', label: 'Electricity' },
  { key: 'internet', label: 'Internet' },
  { key: 'cleaning_fee', label: 'Cleaning fee' },
  { key: 'other_charges', label: 'Other charges' },
];

/** Only the comprehensive discount reaches these two, and it takes them last. */
export const EXTRA_ITEMS = [
  { key: 'late_fees', label: 'Late fees' },
  { key: 'previous_balance', label: 'Previous balance (arrears)' },
];

/** Every cost a discount can reach: the month's own costs first. */
export const DISCOUNT_ITEMS = [...MONTH_ITEMS, ...EXTRA_ITEMS];

/** How the office reads one cost: "Rent", and "Every cost" for the whole lot. */
export function itemLabel(key) {
  if (key === 'all') return 'Every cost';

  const item = DISCOUNT_ITEMS.find((i) => i.key === key);
  return item ? item.label : key;
}

/**
 * The cost of one key in the words the office reads: "monthly_rent" -> "Rent".
 * The same map serves the pages that print an invoice, so a cost is named the
 * same way wherever it appears.
 */
const ITEM_I18N_KEYS = {
  monthly_rent: 'dashboard.rent',
  water: 'dashboard.water',
  electricity: 'dashboard.electricity',
  internet: 'dashboard.internet',
  cleaning_fee: 'dashboard.cleaningFee',
  other_charges: 'dashboard.otherCharges',
  late_fees: 'dashboard.lateFees',
  previous_balance: 'dashboard.previousBalance',
};

/**
 * The translation key of one cost, for the pages the student reads:
 * "monthly_rent" -> "dashboard.rent". Null when the cost is unknown, so the
 * caller can fall back to the label the API sent with it.
 */
export function itemI18nKey(key) {
  return ITEM_I18N_KEYS[key] || null;
}

/** How the office reads one rule's own figure: "10%" / "$2.00". */
export function label(type, value) {
  const amount = Number(value) || 0;
  if (!['amount', 'percent'].includes(type) || amount <= 0) return 'no discount';

  if (type === 'percent') return String(round2(amount)).replace(/\.0+$/, '') + '%';
  return formatMoney(amount);
}

/** One rule written out as the office reads it: "Rent $2.00" / "Water 10%". */
export function ruleText(key, rule) {
  return itemLabel(key) + ' ' + label(rule && rule.type, rule && rule.value);
}

/** The whole discount in one line: "Rent $2.00, Electricity 10%". */
export function rulesLabel(rules) {
  const keys = Object.keys(rules || {});
  if (!keys.length) return 'no discount';

  return keys.map((key) => ruleText(key, rules[key])).join(', ');
}

/** Round to the cent the way the invoices do. */
export function round2(value) {
  return Math.round((Number(value) || 0) * 100) / 100;
}

/**
 * The rules behind anything that carries a discount: a saved row from the API
 * (its "rules", or the older discount_type/discount_value columns), an occupant
 * of a room summary, or a map of rules handed straight in.
 */
export function rulesOf(source) {
  if (!source || typeof source !== 'object') return {};

  // A map of rules handed in as it is: every value of it is a rule.
  const values = Object.values(source);
  if (values.length && values.every((v) => v && typeof v === 'object' && 'type' in v)) {
    return normaliseRules(source);
  }

  const carried = source.rules !== undefined && source.rules !== null
    ? source.rules
    : [source.item_rules, source.discount_rules, source.month_discount_rules].find((r) => r !== undefined) || null;

  return normaliseRules(carried, {
    type: source.discount_type || 'none',
    value: Number(source.discount_value) || 0,
    note: source.discount_note || null,
  });
}

/**
 * The discount put in one shape, whatever was saved.
 *
 * The key of a rule is the cost it belongs to, and it is spent on that cost and
 * on no other; the key "all" means "every cost". Nothing that could not take
 * money off survives: "no discount", a value of zero and a percentage over 100
 * are all dropped.
 *
 * Mirrors BillingCalculator::normaliseRules.
 *
 * @param {object|null} rules   a map of rules (or one rule on its own)
 * @param {object|null} legacy  the row's own discount_type/value/note, used when
 *                              no rules were handed in at all - a discount saved
 *                              before the costs were split up means one rule
 *                              over every cost
 */
export function normaliseRules(rules, legacy = null) {
  let raw = {};
  if (rules && typeof rules === 'object' && !Array.isArray(rules)) {
    // One rule handed in on its own ({type, value}) means "every cost".
    raw = 'type' in rules ? { all: rules } : rules;
  }
  if (rules === null || rules === undefined) raw = legacy ? { all: legacy } : {};

  const clean = {};
  Object.keys(raw || {}).forEach((key) => {
    const rule = raw[key];
    if (!rule || typeof rule !== 'object') return;
    if (key !== 'all' && !DISCOUNT_ITEMS.some((i) => i.key === key)) return;

    const type = String(rule.type || 'none');
    const value = round2(rule.value);
    if (!['amount', 'percent'].includes(type) || !(value > 0)) return;

    clean[key] = {
      type,
      // All of it is as far as a percentage reaches; a fixed amount is capped
      // at the money really there when it is spent.
      value: type === 'percent' ? Math.min(value, 100) : value,
      note: (rule.note || '').toString().trim() || null,
    };
  });

  return clean;
}

/**
 * The rules of one discount as the editable rows of a form: one row per cost,
 * so the office sees every cost that discount can be given on.
 *
 * A discount saved before the costs were split up carries one rule over every
 * cost; that one is shown on a row of its own, and can be taken off there.
 *
 * Every row carries its own tick as well as its own kind and figure, so a
 * discount is given cost by cost: tick the rent and give it 20%, tick the water
 * and give it 40%, and the two of them stand side by side in the same form.
 *
 * @param {object|null} source  a saved row, or a map of rules
 * @param {Array<{key: string, label: string}>} items  the costs it may be given on
 */
export function ruleRows(source, items = MONTH_ITEMS) {
  const rules = rulesOf(source);
  const list = Object.prototype.hasOwnProperty.call(rules, 'all')
    ? [{ key: 'all', label: itemLabel('all') }, ...items]
    : items;

  return list.map((item) => {
    const rule = rules[item.key] || null;

    return {
      key: item.key,
      label: item.label,
      // Ticked when this cost is given a discount of its own.
      on: Boolean(rule),
      discount_type: rule ? rule.type : 'none',
      value: rule ? Number(rule.value) : 0,
      note: (rule && rule.note) || '',
    };
  });
}

/** The rows of a form back as the rules the API saves: what takes nothing off is dropped. */
export function rulesFromRows(rows) {
  const rules = {};
  (rows || []).forEach((row) => {
    // A cost the office unticked takes nothing off, whatever is still typed
    // beside it.
    if (row.on === false) return;

    const type = row.discount_type;
    const value = round2(row.value);
    if (!['amount', 'percent'].includes(type) || !(value > 0)) return;

    rules[row.key] = {
      type,
      value: type === 'percent' ? Math.min(value, 100) : value,
      note: (row.note || '').toString().trim() || null,
    };
  });

  return rules;
}

/**
 * Tick one cost of a form on - or off.
 *
 * Ticking it on hands it a kind to type into, a percentage by default, because
 * a cost with no kind takes nothing off; unticking it leaves the kind and the
 * figure where they are, so a change of mind does not have to be typed again.
 */
export function tickRule(row, on) {
  row.on = Boolean(on);
  if (row.on && !['amount', 'percent'].includes(row.discount_type)) {
    row.discount_type = 'percent';
  }
}

/**
 * What is wrong with the rows of a form, in one line - or '' when they are
 * ready to save.
 *
 * This is the one check every page that gives a discount shares, so the
 * room-wide panel, a single student's discount and the discount page all ask
 * for the same thing: whatever is ticked needs a figure beside it, and a
 * percentage never goes past all of the cost it belongs to. Nothing ticked is
 * not an error here - each page decides for itself whether that means "take the
 * discount away" or "nothing typed yet".
 */
export function ruleRowsError(rows) {
  const ticked = (rows || []).filter((row) => row.on);

  // A ticked cost with no kind takes nothing off: it is either a kind still to
  // be picked or a tick to be taken away.
  const unset = ticked.find((row) => !['amount', 'percent'].includes(row.discount_type));
  if (unset) {
    return 'Pick a kind for ' + unset.label.toLowerCase() + ', or untick it.';
  }

  const empty = ticked.find((row) => !(round2(row.value) > 0));
  if (empty) {
    return 'Type the amount or the percentage to take off ' + empty.label.toLowerCase() + '.';
  }

  const over = ticked.find((row) => row.discount_type === 'percent' && round2(row.value) > 100);
  if (over) {
    return over.label + ' cannot be more than 100% off.';
  }

  return '';
}

/** True when a saved row (or a student/occupant) carries a discount that counts. */
export function hasDiscount(source) {
  return Object.keys(rulesOf(source)).length > 0;
}

/** How the office reads it: "Rent $2.00, Electricity 10%", or null when there is none. */
export function discountLabel(source) {
  const rules = rulesOf(source);
  if (!Object.keys(rules).length) return null;

  return rulesLabel(rules);
}

/** Just the figures, for headings: "10%" or "Rent $2.00, Water 10%". */
export function discountValue(source) {
  const rules = rulesOf(source);
  const keys = Object.keys(rules);
  if (!keys.length) return '';

  return keys.map((key) => label(rules[key].type, rules[key].value)).join(', ');
}

/**
 * What one rule takes off a single amount.
 *
 * A fixed amount is capped at the amount it applies to and a percentage can
 * never be more than all of it, so a rule only ever lowers what is owed.
 */
export function amountOff(type, value, base) {
  const cap = Math.max(round2(base), 0);
  const amount = Number(value) || 0;
  if (!['amount', 'percent'].includes(type) || amount <= 0 || cap <= 0) return 0;

  if (type === 'percent') {
    return round2(Math.min(cap, (cap * amount) / 100));
  }

  return round2(Math.min(cap, amount));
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
 * What one discount takes off each of the costs it reaches, in order.
 *
 * A percentage comes off every cost it is given on its own. A fixed amount is
 * money that is spent cost by cost down the list: what one cost cannot take is
 * passed on to the next, so $15 off the rent does reach the water when the rent
 * itself is only $10. A rule keyed "all" spends in the same way, which is how a
 * discount saved before the costs were split up still comes off everything.
 *
 * No cost is ever pushed below zero: every rule stops at the money really there.
 *
 * Mirrors BillingCalculator::rulesOff.
 *
 * @param {object} rules          the rules, keyed by cost ("all" = every cost)
 * @param {object} lines          the amounts it may touch, in the order of MONTH_ITEMS
 * @returns {object} what comes off each of them, keyed the same way
 */
export function rulesOff(rules, lines) {
  const off = noOffsets(lines);
  const spent = {};

  Object.keys(lines).forEach((key) => {
    const amount = round2(lines[key]);
    // The rule of this very cost, or the one over every cost.
    const slot = Object.prototype.hasOwnProperty.call(rules, key) ? key : 'all';
    const rule = amount > 0 ? rules[slot] || null : null;
    if (!rule) return;

    if (rule.type === 'percent') {
      off[key] = amountOff('percent', rule.value, amount);
      return;
    }

    // A fixed amount is spent as it goes: only what is left of it reaches the
    // next cost.
    const left = round2(Number(rule.value) - (spent[slot] || 0));
    off[key] = amountOff('amount', Math.max(left, 0), amount);
    spent[slot] = round2((spent[slot] || 0) + off[key]);
  });

  return off;
}

/**
 * A sum typed straight on one invoice, spent down the costs the same way. It
 * belongs to no cost in particular, so it walks them in the order of
 * MONTH_ITEMS - the rent first, the arrears never.
 *
 * Mirrors BillingCalculator::spreadOff.
 */
export function spreadOff(value, lines) {
  return rulesOff({ all: { type: 'amount', value: round2(value) } }, lines);
}

/** Every cost of a set, with nothing taken off it. */
export function noOffsets(lines) {
  const off = {};
  Object.keys(lines).forEach((key) => { off[key] = 0; });

  return off;
}

/** Cost by cost: what is left of them once one set of offsets came off. */
export function lessOffsets(lines, offsets) {
  const left = {};
  Object.keys(lines).forEach((key) => {
    left[key] = round2(Number(lines[key]) - Number((offsets && offsets[key]) || 0));
  });

  return left;
}

/** Cost by cost: what several discounts together took off. */
export function totalOffsets(lines, ...sets) {
  const total = {};
  Object.keys(lines).forEach((key) => {
    total[key] = round2(sets.reduce((sum, set) => sum + Number((set && set[key]) || 0), 0));
  });

  return total;
}

/**
 * The rules of a room-wide discount as one occupant receives them.
 *
 * A percentage is a share of whatever is left on that occupant's invoice, so
 * the rule is handed to them as it is. A fixed amount, on the other hand, is
 * what the whole room saves on that cost: the office types it against the
 * room's total for the month, and the occupants divide it exactly the way they
 * divide the electricity bill - typing $60 off the rent of a room of six takes
 * $10 off each of them, never $60 off each of them.
 *
 * Mirrors BillingCalculator::roomOffsets.
 *
 * @param {object|null} source     the room-wide discount of that month
 * @param {number} occupants       how many students live in the room
 * @param {number} index           where this student sits in the room (0 first)
 * @returns {object} their own rules, keyed the way they were given
 */
export function roomShare(source, occupants, index = 0) {
  const rules = rulesOf(source);
  const keys = Object.keys(rules);
  if (!keys.length) return {};

  const mine = {};
  keys.forEach((key) => {
    const rule = rules[key];
    if (rule.type !== 'amount') {
      mine[key] = rule;
      return;
    }

    const shares = splitAmount(rule.value, occupants);
    if (!shares.length) {
      mine[key] = rule;
      return;
    }

    const position = Math.min(Math.max(Math.trunc(Number(index) || 0), 0), shares.length - 1);
    mine[key] = { ...rule, value: shares[position] };
  });

  return mine;
}

/**
 * The fixed amounts of a room-wide discount, cost by cost: what the room as a
 * whole was given off that cost, and what one occupant's share of it comes to
 * ("Rent: $12.00 off the room, $2.00 each").
 *
 * Mirrors BillingCalculator::roomItemShares.
 */
export function roomItemShares(source, occupants) {
  const rules = rulesOf(source);
  const count = Math.trunc(Number(occupants) || 0);
  if (count < 1) return [];

  return Object.keys(rules)
    .filter((key) => rules[key].type === 'amount')
    .map((key) => ({
      item: key,
      label: itemLabel(key),
      room: round2(rules[key].value),
      each: splitAmount(rules[key].value, count)[0],
    }));
}

/** Cost by cost: what a whole set of offsets adds up to. */
export function sumOffsets(offsets) {
  return round2(Object.values(offsets || {}).reduce((sum, value) => sum + Number(value || 0), 0));
}

/**
 * The money story of one invoice, exactly as the API adds it up.
 *
 *   amounts      - the month's own costs (rent, water, electricity, the fees)
 *   room         - the room-wide discount of that month, already handed to this
 *                  student cost by cost with roomShare()
 *   individual   - the student's own discount for that month, when there is one
 *   personal     - the student's comprehensive discount, when they carry one
 *   arrears      - what they still owe from earlier months
 *   lateFees     - the late fees on this invoice
 *   oneOff       - a discount typed straight on the invoice
 *
 * Every figure it has always answered it still answers; the cost by cost view
 * is added on top of them:
 *
 *   amounts      the month's own costs, in one shape
 *   lines        one row per cost: what it came to, what came off it, and what
 *                is left of it (the same shape the API saves on the invoice)
 *   itemOffs     what came off each cost, in the same shape (the API's
 *                item_offs)
 *
 * Mirrors BillingCalculator::story.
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
  const monthAmounts = {};
  MONTH_ITEMS.forEach((item) => { monthAmounts[item.key] = round2(amounts[item.key]); });
  const monthBase = sumOffsets(monthAmounts);

  // The room's discount comes off first, then the student's own one for the
  // month, then the sum typed on the invoice. Each of them is capped at what is
  // left of the very cost it is given on, so none of them can reach the arrears
  // and no cost is ever pushed below zero.
  const roomOffs = rulesOff(rulesOf(room), monthAmounts);
  const afterRoom = lessOffsets(monthAmounts, roomOffs);

  const individualOffs = rulesOff(rulesOf(individual), afterRoom);
  const afterIndividual = lessOffsets(afterRoom, individualOffs);

  // A sum typed straight on the invoice belongs to no cost in particular: it is
  // spent down what is left of the month, the rent first.
  const oneOffs = spreadOff(Math.min(Math.max(Number(oneOff) || 0, 0), sumOffsets(afterIndividual)), afterIndividual);

  const monthOffs = totalOffsets(monthAmounts, roomOffs, individualOffs, oneOffs);
  const monthOff = sumOffsets(monthOffs);
  const afterMonth = round2(monthBase - monthOff);

  // Everything the invoice is made of, the arrears included: this is what the
  // student's comprehensive discount looks at, and it is the one discount of
  // the three that reaches the late fees and the arrears. The one-off is
  // already gone from it - afterMonth is what is left of the month once every
  // month discount has had its turn.
  const rest = {
    ...lessOffsets(afterIndividual, oneOffs),
    late_fees: round2(lateFees),
    previous_balance: round2(arrears),
  };
  const personalBase = sumOffsets(rest);
  const personalOffs = rulesOff(rulesOf(personal), rest);
  const personalOff = sumOffsets(personalOffs);

  // What came off each cost in the end. The month's discounts and the
  // comprehensive one land on the same cost, so the costs add up to the
  // discount the way the invoice prints it, and the student can follow each
  // cost from what it was charged down to what is left of it.
  const itemOffs = totalOffsets(rest, monthOffs, personalOffs);

  // Cost by cost, the way the API writes them on the invoice: the month's own
  // costs, then the late fees and the arrears.
  const rows = DISCOUNT_ITEMS.map((item) => {
    const duringMonth = Object.prototype.hasOwnProperty.call(monthAmounts, item.key);
    const amount = round2(duringMonth ? monthAmounts[item.key] : rest[item.key]);
    const off = round2(itemOffs[item.key]);

    return { key: item.key, label: item.label, amount, off, net: round2(amount - off) };
  });

  return {
    amounts: monthAmounts,
    monthBase,
    roomOff: sumOffsets(roomOffs),
    individualOff: sumOffsets(individualOffs),
    typed: sumOffsets(oneOffs),
    monthDiscount: monthOff,
    afterMonth,
    // The two halves of what is left owing, handed back as they came in: the
    // pages show them next to the month when they add the whole bill up.
    lateFees: round2(lateFees),
    arrears: round2(arrears),
    personalBase,
    personalOff,
    discount: round2(monthOff + personalOff),
    total: round2(personalBase - personalOff),
    // Cost by cost: what came off each cost, and the invoice's own rows.
    itemOffs,
    lines: rows,
  };
}

/**
 * An invoice as the rows a page prints, cost by cost.
 *
 * An invoice written since the discounts went cost by cost carries its own rows
 * (the API's discount_lines): what each cost came to, what came off it, and what
 * is left of it. An invoice written before that carries none, so its own columns
 * are read instead and its discount is the one figure it has always printed -
 * `whole` says which of the two this is, so the page can add that single line.
 *
 * @param  {object|null} bill    the invoice as the API hands it over
 * @param  {function}    [label] how this page names a cost; itemLabel by default
 * @returns {{rows: Array, whole: boolean}}
 */
export function invoiceLines(bill, label = (key) => itemLabel(key)) {
  const b = bill || {};
  const saved = Array.isArray(b.discount_lines)
    ? b.discount_lines.filter((row) => row && row.key)
    : [];

  // The rows the invoice was written with, or - for an older invoice - its own
  // columns, with nothing taken off them yet.
  const source = saved.length ? saved : DISCOUNT_ITEMS;

  const rows = source
    .map((row) => {
      const amount = saved.length ? round2(row.amount) : round2(b[row.key]);
      const net = saved.length ? round2(row.net) : amount;

      return {
        key: row.key,
        label: label(row.key) || row.label || itemLabel(row.key),
        amount,
        off: round2(amount - net),
        net,
      };
    })
    .filter((row) => row.amount > 0 || row.off > 0);

  return { rows, whole: !saved.length && round2(b.discounts) > 0 };
}
