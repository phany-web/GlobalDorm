/**
 * Checks the KHQR auto-check heartbeat before anything ships.
 *
 * The bug this exists for: the pay sheet has to press its own **Check now**
 * button once a second until the money lands, and a UAT report said it only
 * ever checked when a human pressed the button. Two things had silenced it:
 * `autoClickNow()` called `stopPolling()` whenever a guard did not match, and
 * the heartbeat was armed behind `if (!import.meta.client)` - a flag the **dev
 * server never replaces** (only `vite build` does), so `npm run dev` skipped
 * every browser branch while a hand click kept working.
 *
 * So the real functions are lifted straight out of `PaySheet.vue` (no copies,
 * so this cannot drift) onto a virtual clock, and the promises the sheet makes
 * to the payer are asserted:
 *
 *   1. it presses "Check now" once a second with nobody touching anything
 *   2. a guard mismatch skips a beat - it never disarms the loop
 *   3. it stops only when the money is in (or the sheet is closing)
 *   4. nothing in it depends on a build-time `import.meta` flag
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

const harness = `
let pollTimer = null;
let firstTickTimer = null;
let pollingActive = false;
let successClosing = false;
const heartbeatTicks = { value: 0 };
let lastSkip = '';
const FIRST_TICK_MS = 500;
const POLL_MS = 1000;
const isClient = true;
${source}
return {
    arm: startPolling,
    stop: stopPolling,
    beat: autoClickNow,
    get polling() { return pollingActive; },
    get ticks() { return heartbeatTicks.value; },
    get skip() { return lastSkip; },
    get hasTimer() { return pollTimer !== null; },
    set closing(v) { successClosing = v; },
};
`;

const qr = { value: { reference: 'TEST' } };
const settled = { value: false };
const step = { value: 3 };
const method = { value: 'aba' };
const checking = { value: false };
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
    'qr', 'settled', 'step', 'method', 'checking', 'checkBtn', 'checkNow',
    'setTimeout', 'clearTimeout', 'setInterval', 'clearInterval', 'console',
    harness,
)(qr, settled, step, method, checking, checkBtn, checkNow,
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

// 1. Armed on a live code: presses fast first, then every second.
api.arm();
const armedAt = api.hasTimer;
advance(3000);
check('arms a heartbeat for a live code', armedAt && api.polling);
check('presses once per second (500ms + 1s cadence)', clicks === 4, `clicks=${clicks} in 3s`);
check('counts its own beats', api.ticks >= 4, `ticks=${api.ticks}`);

// 2. A guard mismatch (wrong step for a moment) only skips a beat.
const before = clicks;
step.value = 2;
advance(1500);
check('skips the beat while the code is off screen', clicks === before, `clicks=${clicks}`);
check('heartbeat survives the mismatch', api.polling && api.hasTimer, `lastSkip=${api.skip}`);
step.value = 3;
advance(2000);
check('resumes pressing on its own when the code is back', clicks > before, `clicks=${clicks}`);

// 3. An in-flight request skips, but never disarms.
const beforeFlight = clicks;
checking.value = true;
advance(2000);
check('does not overlap a pending request', clicks === beforeFlight, `lastSkip=${api.skip}`);
check('stays armed while a request hangs', api.polling && api.hasTimer);
checking.value = false;
advance(1000);
check('presses again once the request clears', clicks > beforeFlight, `clicks=${clicks}`);

// 4. No button on screen yet: it falls back to asking directly.
checkBtn.value = null;
advance(1000);
check('falls back to checkNow() without the button', direct === 1, `direct=${direct}`);
checkBtn.value = { click: () => { clicks += 1; } };

// 5. Money in: the only thing that stops it.
settled.value = true;
advance(2000);
check('stops for good once the payment lands', !api.polling && !api.hasTimer, `lastSkip=${api.skip}`);
const afterPaid = clicks;
advance(5000);
check('stays silent after the payment', clicks === afterPaid, `clicks=${clicks}`);

// 6. Success-close latch is equally terminal.
settled.value = false;
api.closing = true;
api.arm();
advance(2000);
check('stops when the sheet is closing', !api.polling && !api.hasTimer);

const failed = results.filter((r) => !r.ok);
console.log(`\n${results.length - failed.length}/${results.length} passed`);
if (failed.length) process.exit(1);
