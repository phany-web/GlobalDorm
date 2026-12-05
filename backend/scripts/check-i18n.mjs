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
import content from '../resources/js/i18n/content.js';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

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

/* 5. content.js - the dictionary keyed by the English sentence itself (tc()).
      Two things can go wrong there that cannot in en.js/km.js: a sentence
      written twice (the second silently wins, so the first is never read),
      and a "translation" that is not Khmer at all. Both are checked. */
const KHmer = /[\u1780-\u17FF]/;

for (const [code, strings] of Object.entries(content)) {
    if (!MESSAGES_HAS(code)) note(`content.js holds a language the app does not load: ${code}`);
}

function MESSAGES_HAS(code) {
    return code === 'en' || code === 'km';
}

const kmContent = content.km || {};
const contentKeys = Object.keys(kmContent);

/* 5a. Duplicates, read from the source: an object literal loses them. */
const scriptDir = path.dirname(fileURLToPath(import.meta.url));
const contentSource = fs.readFileSync(path.join(scriptDir, '..', 'resources/js/i18n/content.js'), 'utf8');
const seen = new Map();
for (const m of contentSource.matchAll(/^\s{8}'([^']+)':/gm)) {
    const key = m[1].trim().toLowerCase();
    seen.set(key, (seen.get(key) || 0) + 1);
}
for (const [key, count] of seen) {
    if (count > 1) note(`content.js spells "${key}" ${count} times - only the last one is read`);
}

/* 5a'. The same for content-pages.js, whose keys are double-quoted. A key in
        both files is allowed: content.js is spread over it on purpose. */
const pagesSource = fs.readFileSync(path.join(scriptDir, '..', 'resources/js/i18n/content-pages.js'), 'utf8');
const seenPages = new Map();
for (const m of pagesSource.matchAll(/"((?:[^"\\]|\\.)+)":\s*"/g)) {
    const key = m[1].replace(/\s+/g, ' ').trim().toLowerCase();
    seenPages.set(key, (seenPages.get(key) || 0) + 1);
}
for (const [key, count] of seenPages) {
    if (count > 1) note(`content-pages.js spells "${key}" ${count} times - only the last one is read`);
}

/* 5b. A value has to be Khmer script, not English left in place. */
let notKhmer = 0;
for (const key of contentKeys) {
    const value = String(kmContent[key]);
    if (!KHmer.test(value) && !/^(Google|KHQR|Excel|ABA|Wing|GPS|USD|KHR|ID)$/.test(value.trim())) {
        notKhmer++;
        if (notKhmer <= 10) note(`content.js: "${key}" is not Khmer (${JSON.stringify(value)})`);
    }
    if (MANGLED.test(value)) note(`content.js: mangled Khmer at "${key}" - it will render as gibberish`);
    if (!value.trim()) note(`content.js: empty Khmer for "${key}"`);
    if (!String(key).trim()) note('content.js: empty English key');
}
if (notKhmer > 10) note(`...and ${notKhmer - 10} more entries that are not Khmer`);

/* 6. A typo in a template is invisible at runtime: tc() hands back the English
      it was given, so the screen keeps working and nobody notices that this one
      line never changes language. Every tc('…') literal is looked up here. */
const normalise = (text) => String(text).replace(/\s+/g, ' ').trim().toLowerCase();
const known = new Set(Object.keys(kmContent).map(normalise));
const root = path.join(scriptDir, '..');

const vueFiles = [];
(function walk(dir) {
    for (const entry of fs.readdirSync(path.join(root, dir), { withFileTypes: true })) {
        const rel = `${dir}/${entry.name}`.replace(/\\/g, '/');
        if (entry.isDirectory()) walk(rel);
        else if (entry.name.endsWith('.vue')) vueFiles.push(rel);
    }
})('resources/js');

let unchecked = 0;
for (const file of vueFiles) {
    const source = fs.readFileSync(path.join(root, file), 'utf8');
    for (const match of source.matchAll(/\btc\('([^']{2,160})'\)/g)) {
        if (known.has(normalise(match[1]))) continue;
        unchecked++;
        if (unchecked <= 10) note(`${file}: tc('${match[1]}') has no entry in i18n/content.js`);
    }
}
if (unchecked > 10) note(`...and ${unchecked - 10} more tc() calls with no translation`);


/* Report. */
console.log(`translations: en=${enKeys.length} km=${kmKeys.length}`);
console.log(`content phrases (English sentence -> Khmer): ${contentKeys.length}`);
console.log(`Khmer strings containing a cp1252 character (mangled): ${mangled}`);

if (problems.length) {
  console.log(`\n${problems.length} problem(s):`);
  problems.forEach((p) => console.log('  - ' + p));
  process.exitCode = 1;
} else {
  console.log('\nAll checks passed.');
}
