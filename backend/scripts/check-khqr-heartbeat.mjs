/**
 * Checks the KHQR auto-check heartbeat before anything ships.
 *
 * Two bugs this exists for:
 *
 *   1. The pay sheet has to press its own **Check now** button until the money
 *      lands, and a UAT report said it only ever checked when a human pressed
 *      the button: `autoClickNow()` called `stopPolling()` whenever a guard did
 *      not match, and the heartbeat was armed behind `if (!import.meta.client)`
 *      - a flag the **dev server never replaces**.
 *   2. It pressed **once a second**, and Bakong's public API hands one app
 *      **100 calls a day**. Two minutes on one open sheet spent the whole day's
 *      budget, after which every answer - including the one for a transfer that
 *      really did arrive - was "Daily request limit of 100 exceeded": the money
 *      left the payer's account, the KHQR never closed, and nothing could be
 *      booked until tomorrow.
 *
 * So the real functions are lifted straight out of `PaySheet.vue` (no copies, so
 * this cannot drift) onto a virtual clock, with the cadence read from the SFC,
 * and the promises the sheet makes to the payer are asserted:
 *
 *   1. it presses "Check now" with nobody touching anything, then backs off
 *   2. a guard mismatch skips a beat - it never disarms the loop
 *   3. it stops only when the money is in, the sheet is closing, or Bakong's
 *      daily quota is gone
 *   4. the cadence is slow enough not to burn the 100-call day
 *   5. nothing in it depends on a build-time `import.meta` flag
 *
 * Run with: npm run check:khqr
 */
import fs from 'node:fs';

const sfcPath = new URL('../resources/js/components/PaySheet.vue', import.meta.url);
const sfc = fs.readFileSync(sfcPath, 'utf8');

const from = sfc.indexOf('function startPolling() {');
const to = sfc.indexOf('function checkNow() {');
if (from < 0 || to < 0 || to < from) throw new Error('could not locate the polling functions');

// `import.meta` cannot be evaluated inside `new Function`, and the whole point
// of the guard below is that the code must not need it either: `isClient` asks
// `window`, which is exactly what a browser has.
const source = sfc.slice(from, to);

// The cadence is read from the component, never retyped here: a 1 s in the SFC
// must fail this check, not be papered over by a stale copy.
const NAMES = ['FIRST_TICK_MS', 'POLL_MS', 'POLL_SLOW_MS', 'POLL_IDLE_MS', 'POLL_SLOW_AFTER', 'POLL_IDLE_AFTER'];
const numbers = {};
for (const name of NAMES) {
    const match = new RegExp(`const ${name} = (\\d+)`).exec(sfc);
    if (!match) throw new Error(`could not read ${name} from PaySheet.vue`);
    numbers[name] = Number(match[1]);
}
const consts = NAMES.map((name) => `const ${name} = ${numbers[name]};`).join('\n');

const harness = `
let pollTimer = null;
let firstTickTimer = null;
let pollingActive = false;
let successClosing = false;
let quotaStopped = false;
const heartbeatTicks = { value: 0 };
let lastSkip = '';
${consts}
const isClient = true;
${source}
return {
    arm: startPolling,
    stop: stopPolling,
    beat: autoClickNow,
    delay: pollDelay,
    get polling() { return pollingActive; },
    get ticks() { return heartbeatTicks.value; },
    get skip() { return lastSkip; },
    get hasTimer() { return pollTimer !== null || firstTickTimer !== null; },
    set closing(v) { successClosing = v; },
    set limited(v) { quotaStopped = v; },
};
`;

const qr = { value: { reference: 'TEST' } };
const settled = { value: false };
const step = { value: 3 };
const method = { value: 'aba' };
const checking = { value: false };
const checkAttempts = { value: 0 };
let clicks = 0;
let direct = 0;
const checkBtn = { value: { click: () => { clicks += 1; } } };
const checkNow = () => { direct += 1; };

let now = 0;
let seq = 0;
const timers = new Map();
const clock = {
    setTimeout: (fn, ms) => { const id = (seq += 1); timers.set(id, { fn, at: now + ms, every: null }); return id; },
    setInterval: (fn, ms) => { const id = (seq += 1); timers.set(id, { fn, at: now + ms, every: ms }); return id; },
    clearTimeout: (id) => timers.delete(id),
    clearInterval: (id) => timers.delete(id),
};
function advance(ms) {
    const target = now + ms;
    for (;;) {
        let next = null;
        for (const entry of timers) {
            if (entry[1].at <= target && (!next || entry[1].at < next[1].at)) next = entry;
        }
        if (!next) break;
        now = next[1].at;
        if (next[1].every == null) timers.delete(next[0]);
        else next[1].at = now + next[1].every;
        next[1].fn();
    }
    now = target;
}

const api = new Function(
    'qr', 'settled', 'step', 'method', 'checking', 'checkAttempts', 'checkBtn', 'checkNow',
    'setTimeout', 'clearTimeout', 'setInterval', 'clearInterval', 'console',
    harness,
)(qr, settled, step, method, checking, checkAttempts, checkBtn, checkNow,
    clock.setTimeout, clock.clearTimeout, clock.setInterval, clock.clearInterval,
    { info: () => {}, warn: () => {}, debug: () => {} });

const results = [];
const check = (name, ok, extra = '') => {
    results.push({ name, ok });
    console.log(`${ok ? 'PASS' : 'FAIL'}  ${name}${extra ? '  -> ' + extra : ''}`);
};
// 0. The guards must ask the browser, never Vite's `define`: the dev server hands
//    `import.meta.client` through as `undefined`, which is how this loop went
//    silent in `npm run dev` while the built bundle worked. Comments are allowed
//    to mention the flag; only real code is checked.
const code = sfc
    .replace(/<!--[\s\S]*?-->/g, '')
    .replace(/\/\*[\s\S]*?\*\//g, '')
    .replace(/^\s*\/\/.*$/gm, '');
check('no guard trusts a build-time import.meta flag', !/import\.meta\.(client|server)/.test(code));
check('the polling block needs no bundler substitution', !source.includes('import.meta'));

// 0b. The cadence must stay inside Bakong's budget: 100 calls a day, so a press
//     every second is the outage, not a feature.
check(
    "the cadence cannot spend Bakong's 100-call day",
    numbers.POLL_MS >= 3000 && numbers.POLL_SLOW_MS >= numbers.POLL_MS && numbers.POLL_IDLE_MS >= numbers.POLL_SLOW_MS,
    `first=${numbers.FIRST_TICK_MS}ms fast=${numbers.POLL_MS}ms slow=${numbers.POLL_SLOW_MS}ms idle=${numbers.POLL_IDLE_MS}ms`,
);

// 0c. The answer that says the quota is gone must stop the loop, not feed it.
check('the sheet recognises a quota answer', /if \(answer\?\.limited\)/.test(sfc) && /quotaStopped = true;/.test(sfc));

// 1. Armed on a live code: one press after FIRST_TICK_MS, then one per POLL_MS.
api.arm();
const armedAt = api.hasTimer;
advance(numbers.FIRST_TICK_MS + 100);
check('arms a heartbeat for a live code', armedAt && api.polling);
check('presses once as soon as the code appears', clicks === 1, `clicks=${clicks}`);
advance(numbers.POLL_MS);
check('then follows the poll cadence', clicks === 2, `clicks=${clicks}`);
check('counts its own beats', api.ticks === clicks, `ticks=${api.ticks}`);

// 2. A guard mismatch (wrong step for a moment) only skips a beat.
const before = clicks;
step.value = 2;
advance(numbers.POLL_MS);
check('skips the beat while the code is off screen', clicks === before, `clicks=${clicks}`);
check('heartbeat survives the mismatch', api.polling && api.hasTimer, `lastSkip=${api.skip}`);
step.value = 3;
advance(numbers.POLL_MS);
check('resumes pressing on its own when the code is back', clicks > before, `clicks=${clicks}`);

// 3. An in-flight request skips, but never disarms.
const beforeFlight = clicks;
checking.value = true;
advance(numbers.POLL_MS);
check('does not overlap a pending request', clicks === beforeFlight, `lastSkip=${api.skip}`);
check('stays armed while a request hangs', api.polling && api.hasTimer);
checking.value = false;
advance(numbers.POLL_MS);
check('presses again once the request clears', clicks > beforeFlight, `clicks=${clicks}`);

// 4. No button on screen yet: it falls back to asking directly.
checkBtn.value = null;
advance(numbers.POLL_MS);
check('falls back to checkNow() without the button', direct === 1, `direct=${direct}`);
checkBtn.value = { click: () => { clicks += 1; } };

// 5. Backoff: a code nobody pays must not keep asking at the fast rate.
api.stop();
checkAttempts.value = numbers.POLL_SLOW_AFTER;
check('a slow code is asked less often', api.delay() === numbers.POLL_SLOW_MS, `${api.delay()}ms`);
const slowStart = clicks;
api.arm();
advance(numbers.FIRST_TICK_MS + 100);
advance(numbers.POLL_SLOW_MS - 1000);
check('still checks on the slow rhythm', clicks === slowStart + 1, `clicks=${clicks - slowStart}`);

checkAttempts.value = numbers.POLL_IDLE_AFTER;
api.stop();
check('a forgotten code idles', api.delay() === numbers.POLL_IDLE_MS, `${api.delay()}ms`);
const idleStart = clicks;
api.arm();
advance(numbers.FIRST_TICK_MS + 100);
const afterFirst = clicks;
advance(numbers.POLL_IDLE_MS - 1000);
check('never presses early on the idle rhythm', clicks === afterFirst, `clicks=${clicks - idleStart}`);
checkAttempts.value = 0;

// 6. Money in: the only thing that stops it.
settled.value = true;
advance(numbers.POLL_IDLE_MS + 1000);
check('stops for good once the payment lands', !api.polling && !api.hasTimer, `lastSkip=${api.skip}`);
const afterPaid = clicks;
advance(numbers.POLL_IDLE_MS * 2);
check('stays silent after the payment', clicks === afterPaid, `clicks=${clicks}`);

// 7. Quota gone: stop at once, and never re-arm on a watcher's behalf.
settled.value = false;
checkAttempts.value = 0;
api.arm();
const beforeQuota = clicks;
api.limited = true;
advance(numbers.FIRST_TICK_MS + 100);
check('stops asking when the daily limit is gone', !api.polling && !api.hasTimer, `lastSkip=${api.skip}`);
check('books nothing by pressing after the limit', clicks === beforeQuota, `clicks=${clicks - beforeQuota}`);
api.arm();
check('a watcher cannot re-arm past the limit', !api.polling && !api.hasTimer);

// 8. Success-close latch is equally terminal.
api.limited = false;
api.closing = true;
api.arm();
advance(numbers.POLL_MS);
check('stops when the sheet is closing', !api.polling && !api.hasTimer);

const failed = results.filter((r) => !r.ok);
console.log(`\n${results.length - failed.length}/${results.length} passed`);
if (failed.length) process.exit(1);

