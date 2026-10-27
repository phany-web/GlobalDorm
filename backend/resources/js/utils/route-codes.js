/*
|--------------------------------------------------------------------------
| The words a page is called, and the words it answers on
|--------------------------------------------------------------------------
| The dashboard is reached through one random segment (utils/constants.js,
| ADMIN_PATH), but the pages behind it used to keep their own names in the
| address bar: /x7k2mq9/students, /x7k2mq9/billing/12. Anyone who saw one link
| - a screenshot, a shared screen, a browser history - knew every other page's
| address by guessing the obvious word.
|
| So a page's word is replaced by seven characters that mean nothing:
|
|   /dashboard/students      ->  /x7k2mq9/1whbbf8
|   /dashboard/billing/12    ->  /x7k2mq9/0noosku/12
|
| The characters are the FNV-1a sum of `ADMIN_PATH : word`, written in base 36.
| That covers every page, not only the dashboard's: the sign-in page, the
| register page, the Google landing and the two addresses a phone opens from a
| QR code answer under the same segment (APP_PAGES below), so nothing in the
| address bar - or in a bookmark, a screenshot, a shared screen - spells out
| what a page does, or where the way in is.
| Three things follow from that, and all three are on purpose:
|
|   - the address bar, a bookmark and a copy-pasted link never spell out what
|     a page does;
|   - the same deployment always answers on the same characters, so a bookmark
|     survives a deploy - and two deployments differ, because ADMIN_PATH is
|     part of the sum;
|   - changing ADMIN_PATH moves every page at once, to addresses nobody has
|     ever seen, without touching a single page.
|
| This is the same kind of hiding as ADMIN_PATH itself: it keeps the pages
| from being found, it is not what keeps them shut (auth:sanctum plus roles
| are). Anyone who reads the bundle can work the sum backwards.
|
| This module is plain JavaScript on purpose - no `import.meta.env`, no
| aliases - so `npm run check:routes` can import it in Node and hold the map
| to its word.
*/

/**
 * Every word the dashboard uses as a segment, once. A page that is not listed
 * here keeps its own name in the address bar (`check:routes` fails when the
 * router knows a word this list does not).
 *
 * `:id` and `:token` style parameters are not words: they are left alone, so
 * an address keeps its invoice number.
 */
export const DASHBOARD_PAGES = [
    'students',
    'approvals',
    'rooms',
    'billing',
    'create',
    'payments',
    'maintenance',
    'announcements',
    'documents',
    'notifications',
    'profile',
    'settings',
    'chat',
    'meetings',
    'leaders',
    'system',
    'reports',
];

/**
 * The rest of the app: the pages in front of the dashboard and the two a phone
 * opens from a QR code. They answer on the same segment as the dashboard
 * (utils/constants.js), so a stranger who lands on the site learns neither the
 * sign-in address nor the check-in one.
 */
export const APP_PAGES = ['login', 'register', 'auth', 'google', 'callback', 'checkin', 'scan'];

/** Every word the app hides: one address segment each. */
export const PAGE_WORDS = [...DASHBOARD_PAGES, ...APP_PAGES];

/** How many characters stand in for a word - seven, always. */
export const CODE_LENGTH = 7;

/**
 * One word, scrambled: `scramble('students', 'x7k2mq9') === '1whbbf8'`.
 *
 * `attempt` is there for the one-in-a-billion case where two words land on the
 * same characters; the caller asks again with the next number instead of
 * handing two pages one address.
 */
export function scramble(word, salt, attempt = 0) {
    const input = `${salt}:${word}${attempt ? `:${attempt}` : ''}`;

    // FNV-1a, the small sum every language has: cheap, and it spreads a change
    // in the last character across the whole result.
    let hash = 0x811c9dc5;
    for (let i = 0; i < input.length; i += 1) {
        hash ^= input.charCodeAt(i);
        hash = Math.imul(hash, 0x01000193);
    }

    // One more mix, so `room` and `rooms` do not come out looking related.
    hash ^= hash >>> 15;
    hash = Math.imul(hash, 0x2545f491);

    // 32 bits fits in seven base-36 characters ('1z141z3' is the largest).
    return (hash >>> 0).toString(36).padStart(CODE_LENGTH, '0');
}

/**
 * Every page's address segment for one deployment:
 * `Map { 'students' => '1whbbf8', 'billing' => '0noosku', ... }`.
 *
 * Built once, when the app boots, from the same salt every time - which is
 * what makes an address outlive a reload and a deploy.
 */
export function buildRouteCodes(salt, words = PAGE_WORDS) {
    const codes = new Map();
    const taken = new Set();

    for (const word of words) {
        let attempt = 0;
        let code = scramble(word, salt, attempt);

        while (taken.has(code)) {
            attempt += 1;
            code = scramble(word, salt, attempt);
        }

        taken.add(code);
        codes.set(word, code);
    }

    return codes;
}
