/**
 * Checks the translations before anything ships.
 *
 * The bug this exists for: Khmer that has been through a UTF-8 -> Windows-1252
 * round trip is still perfectly valid text, so it loads, compares equal as a
 * key, and passes every parity check - it just renders as `áž€áž¶ážš...`
 * gibberish on screen. Checking key parity alone will never catch it. So the
 * characters themselves are checked.
 *
 * Run with: npm run check:i18n
 */
import en from '../resources/js/i18n/en.js';
import km from '../resources/js/i18n/km.js';

const flatten = (obj, prefix = '') => {
  const out = {};
  for (const [k, v] of Object.entries(obj)) {
    const key = prefix ? `${prefix}.${k}` : k;
    if (v && typeof v === 'object' && !Array.isArray(v)) Object.assign(out, flatten(v, key));
    else out[key] = v;
  }
  return out;
};

const enFlat = flatten(en);
const kmFlat = flatten(km);

/**
 * Characters from the upper half of cp1252. Real Khmer never contains any of
 * them, so one appearing in a Khmer string means it was misread on the way in.
 */
const MANGLED = /[\u0152\u0153\u0160\u0161\u0178\u017D\u017E\u0192\u02C6\u02DC\u2013\u2014\u2018\u2019\u201A\u201C\u201D\u201E\u2020\u2021\u2022\u2026\u2030\u2039\u203A\u20AC\u2122]/;

const problems = [];
const note = (m) => problems.push(m);

/* 1. The two languages must hold the same keys. */
const enKeys = Object.keys(enFlat);
const kmKeys = Object.keys(kmFlat);

for (const key of enKeys) if (!(key in kmFlat)) note(`missing from Khmer: ${key}`);
for (const key of kmKeys) if (!(key in enFlat)) note(`missing from English: ${key}`);

/* 2. No Khmer string may contain a cp1252 character - that means mojibake. */
let mangled = 0;
for (const key of kmKeys) {
  if (MANGLED.test(String(kmFlat[key]))) {
    mangled++;
    if (mangled <= 10) note(`mangled Khmer at ${key} - it will render as gibberish`);
  }
}
if (mangled > 10) note(`...and ${mangled - 10} more mangled strings`);

/* 3. A placeholder in one language but not the other loses the value silently,
      because the templates substitute with .replace(). */
const holders = (s) => (String(s).match(/\{\w+\}/g) || []).sort().join(',');
for (const key of enKeys) {
  if (!(key in kmFlat)) continue;
  if (holders(enFlat[key]) !== holders(kmFlat[key])) {
    note(`placeholder mismatch at ${key}: en has [${holders(enFlat[key])}], km has [${holders(kmFlat[key])}]`);
  }
}

/* 4. Nothing may be left empty. */
for (const key of enKeys) if (!String(enFlat[key] ?? '').trim()) note(`empty English string: ${key}`);
for (const key of kmKeys) if (!String(kmFlat[key] ?? '').trim()) note(`empty Khmer string: ${key}`);

/* Report. */
console.log(`translations: en=${enKeys.length} km=${kmKeys.length}`);
console.log(`Khmer strings containing a cp1252 character (mangled): ${mangled}`);

if (problems.length) {
  console.log(`\n${problems.length} problem(s):`);
  problems.forEach((p) => console.log('  - ' + p));
  process.exitCode = 1;
} else {
  console.log('\nAll checks passed.');
}
