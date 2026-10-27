/**
 * Checks the app's addresses before anything ships.
 *
 * The bug this exists for: a page is added, the router says
 * `/dashboard/inspections`, and nobody notices that `inspections` was never
 * added to `PAGE_WORDS` - so that one page keeps its name in the address bar
 * while every other one is scrambled, and its own link 404s, because the route
 * table only registers the scrambled address. A silent miss in one word costs
 * exactly the thing these addresses are for - and the same miss in PHP is
 * worse, because a QR code minted with '/checkin/...' points at a 404 that
 * nobody sees until a student is standing at a meeting.
 *
 * So this runs the real map - not a copy - and reads the tree as text:
 *
 *   1. every word gets seven characters, no two words share them, and none of
 *      them is the word itself
 *   2. the same deployment always gets the same map (a bookmark survives a
 *      reload and a deploy), and a new `ADMIN_PATH` moves every page at once
 *   3. every `/dashboard/...` address written anywhere in the tree is a word
 *      the map knows - a link to a word it does not know would go home
 *   4. the route table registers the scrambled addresses - the dashboard's
 *      pages, the sign-in page, the register page, the Google landing and the
 *      two a QR code opens - two pages never share one, and an unknown address
 *      goes home instead of being pointed at a page (the guess this is all for)
 *   5. no link reaches the router untranslated: `RouterLink to="/login"` and
 *      `router.push('/dashboard')` skip `adminPath()` and would 404, and the
 *      two shims every page does rely on still translate
 *   6. the browser's map and the server's map are the same map - this runs
 *      `php` and compares all of them - and the QR codes and the Google
 *      landing are built through it, not written by hand
 *   7. the readable spellings are answered with a 404 at the web server, so
 *      `/login` and `/checkin/<token>` stay as lost as `/dashboard/students`
 *
 * Run with: npm run check:routes
 */
import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import { createRouter, createMemoryHistory } from 'vue-router';

const results = [];

function check(label, ok, detail = '') {
    results.push({ ok, label, detail });
    console.log(`${ok ? 'PASS' : 'FAIL'}  ${label}${detail ? `  (${detail})` : ''}`);
}

const root = new URL('../', import.meta.url);
const read = (file) => fs.readFileSync(new URL(file, root), 'utf8');
const jsRoot = fileURLToPath(new URL('../resources/js/', import.meta.url));

const { PAGE_WORDS, DASHBOARD_PAGES, CODE_LENGTH, buildRouteCodes, scramble } = await import(
    new URL('../resources/js/utils/route-codes.js', import.meta.url)
);

/** The salt a checkout falls back to when nothing is injected (constants.js). */
const FALLBACK_SALT = 'x7k2mq9';

/* ------------------------------------------------ 1. the characters themselves */

const codes = buildRouteCodes(FALLBACK_SALT);
const spelled = [...codes.values()];

check('every page has a word', codes.size === PAGE_WORDS.length);
check(
    `every word becomes ${CODE_LENGTH} characters and nothing else`,
    spelled.every((code) => new RegExp(`^[0-9a-z]{${CODE_LENGTH}}$`).test(code)),
    spelled[0],
);
check('no two pages share characters', new Set(spelled).size === spelled.length);
check(
    'no address spells the word it hides',
    PAGE_WORDS.every((word) => !codes.get(word).includes(word)),
);
check(
    'a word is not its own address',
    PAGE_WORDS.every((word) => codes.get(word) !== word),
);

/* ----------------------------------- 2. the same map, and a new one per move */

const again = buildRouteCodes(FALLBACK_SALT);

check(
    'the same deployment answers on the same addresses',
    PAGE_WORDS.every((word) => again.get(word) === codes.get(word)),
    'a bookmark survives a reload and a deploy',
);
check(
    'scrambling is a plain sum, not a random draw',
    scramble('students', FALLBACK_SALT) === scramble('students', FALLBACK_SALT),
);

const moved = buildRouteCodes('n3wpa7h');

check(
    'a new ADMIN_PATH moves every page',
    PAGE_WORDS.every((word) => moved.get(word) !== codes.get(word)),
    `${codes.get('students')} -> ${moved.get('students')}`,
);
check(
    'a different ADMIN_PATH cannot land on another page',
    new Set([...spelled, ...moved.values()]).size === PAGE_WORDS.length * 2,
);

/* --------------------------------- 3. every address written is a word it knows */

/*
 * `admin` / `leader` / `student` are the API's own endpoints - GET
 * /api/dashboard/admin - not pages, and `index` is a file name in a comment.
 */
const NOT_PAGES = new Set(['admin', 'leader', 'student', 'index']);

function sources(dir) {
    return fs.readdirSync(dir, { withFileTypes: true }).flatMap((entry) => {
        const full = path.join(dir, entry.name);

        if (entry.isDirectory()) return sources(full);

        return /\.(vue|js)$/.test(entry.name) ? [full] : [];
    });
}

const unknown = [];
let seen = 0;

for (const file of sources(jsRoot)) {
    const text = fs.readFileSync(file, 'utf8');

    for (const match of text.matchAll(/['"`](\/dashboard(?:\/[^'"`\s/]*)?(?:\/[^'"`\s]*)?)/g)) {
        // `?pay=12` belongs to the page, not to its name; `...` and `**` are
        // what comments say when they mean "and everything under it".
        const word = match[1].split(/[?#]/)[0].split('/')[2];

        if (!word || !/^[a-z][a-z0-9-]*$/.test(word)) continue;

        seen += 1;

        if (NOT_PAGES.has(word) || PAGE_WORDS.includes(word)) continue;

        unknown.push(`${path.relative(jsRoot, file).replace(/\\/g, '/')}: ${match[1]}`);
    }
}

check(
    'every /dashboard address in the tree is a word the map hides',
    unknown.length === 0 && seen > 0,
    unknown.length ? unknown.slice(0, 4).join(' | ') : `${seen} addresses read`,
);

/* ------------------------------------------------ 4. what the router registers */

const routerSource = read('resources/js/router/index.js');
const routes = [...routerSource.matchAll(/path: adminPath\('([^']*)'\)/g)].map((match) => match[1]);

/**
 * The words a page hides, whatever its address is: `/dashboard/students/12`
 * hides `students`, `/auth/google/callback` hides three of them, `/checkin/:token`
 * hides one and keeps its token. A parameter is not a word.
 */
const wordsIn = (route) =>
    route
        .replace(/^\/dashboard\b/, '')
        .split('/')
        .filter((segment) => segment && !segment.startsWith(':'));

const routeWords = [...new Set(routes.flatMap(wordsIn))];

check(
    'the route table asks adminPath() for its addresses',
    routes.length > PAGE_WORDS.length,
    `${routes.length} routes`,
);
check(
    'no route is registered under a readable address',
    [...routerSource.matchAll(/path: '([^']*)'/g)]
        .map((match) => match[1])
        .every((address) => address === '/' || address.startsWith('/:pathMatch')),
    routes.join(', '),
);
check(
    'the route table and the map know the same words',
    routeWords.length === PAGE_WORDS.length && routeWords.every((word) => PAGE_WORDS.includes(word)),
    [
        ...routeWords.filter((word) => !PAGE_WORDS.includes(word)).map((word) => `unhidden: ${word}`),
        ...PAGE_WORDS.filter((word) => !routeWords.includes(word)).map((word) => `no route: ${word}`),
    ].join(', ') || `${routeWords.length} words`,
);
check(
    'the dashboard words hang off /dashboard, the rest hang off the root',
    DASHBOARD_PAGES.every((word) =>
        routes.some((route) => route.startsWith('/dashboard') && wordsIn(route).includes(word)),
    ) &&
        PAGE_WORDS.filter((word) => !DASHBOARD_PAGES.includes(word)).every((word) =>
            routes.some((route) => !route.startsWith('/dashboard') && wordsIn(route).includes(word)),
        ),
    `${DASHBOARD_PAGES.length} dashboard words, ${PAGE_WORDS.length - DASHBOARD_PAGES.length} in front`,
);

/*
 * The translation the app itself does, written out once more (constants.js
 * cannot be imported here: it asks import.meta.env and a `~` alias). It is the
 * same rule - the dashboard's own pages hang off /dashboard, everything else
 * hangs off the root - and section 6 proves the server agrees with it.
 */
function addressFor(target) {
    const cut = target.search(/[?#]/);
    const route = cut === -1 ? target : target.slice(0, cut);
    const tail = cut === -1 ? '' : target.slice(cut);

    if (!route.startsWith('/') || route === '/') return target;

    const clean = route.replace(/\/+$/, '') || '/';

    if (clean === '/dashboard') return `/${FALLBACK_SALT}${tail}`;

    const underDashboard = clean.startsWith('/dashboard/');
    const rest = underDashboard ? clean.slice('/dashboard/'.length) : clean.slice(1);
    const segments = rest.split('/');

    // `/api/bills` is not a page, whatever the map says about `api`.
    if (!underDashboard && !codes.has(segments[0])) return target;

    return `/${FALLBACK_SALT}/${segments
        .map((segment) => codes.get(segment) || segment)
        .join('/')}${tail}`;
}

const registered = routes.map((route) => addressFor(route));

check(
    'two pages never share an address',
    new Set(registered).size === registered.length,
    `${registered.length} addresses`,
);
check(
    'no registered address still spells a word',
    registered.every((address) => !address.split('/').some((segment) => PAGE_WORDS.includes(segment))),
    `including the nested one: /dashboard/billing/create -> /x7k2mq9/${[
        codes.get('billing'),
        codes.get('create'),
    ].join('/')}`,
);
check(
    'an unknown address goes home, not to the page it guessed',
    /path: '\/:pathMatch\(\.\*\)\*',\s*redirect: '\/'/.test(routerSource) &&
        !routerSource.includes('adminPath(to.path)'),
);
/*
 * The checks above read the table as text. This one asks vue-router to resolve
 * an address, because the question that matters is not what the file says but
 * what the router answers: `/x7k2mq9/1whbbf8` is Students, `/x7k2mq9/<login>`
 * is the sign-in page, and `/x7k2mq9/students` - the guess this is all for -
 * plus `/login` itself, are nothing.
 */
const tableStart = routerSource.indexOf('const routes = [');
const tableSource = routerSource
    .slice(tableStart, routerSource.indexOf('\n];', tableStart) + 3)
    // Only the addresses matter here, so the lazy pages are dropped.
    .replace(/^\s*component: .*$/gm, '')
    .replace(/adminPath\('([^']*)'\)/g, (_, target) => JSON.stringify(addressFor(target)));

const table = new Function(`${tableSource}\nreturn routes;`)();
const router = createRouter({ history: createMemoryHistory(), routes: table });
const nameAt = (address) => router.resolve(address).name;

check(
    'vue-router answers a scrambled address with the page it hides',
    nameAt('/x7k2mq9/1whbbf8') === 'dashboard-students' &&
        nameAt('/x7k2mq9/0noosku/1e6z9yi') === 'dashboard-billing-create' &&
        nameAt('/x7k2mq9/0noosku/12') === 'dashboard-billing-show' &&
        nameAt('/x7k2mq9') === 'dashboard',
    `${table.length} routes resolved`,
);
check(
    'the pages in front of the dashboard answer on the same segment',
    nameAt(`/${FALLBACK_SALT}/${codes.get('login')}`) === 'login' &&
        nameAt(`/${FALLBACK_SALT}/${codes.get('register')}`) === 'register' &&
        nameAt(
            `/${FALLBACK_SALT}/${codes.get('auth')}/${codes.get('google')}/${codes.get('callback')}`,
        ) === 'google-callback' &&
        nameAt(`/${FALLBACK_SALT}/${codes.get('checkin')}/chk_abc`) === 'meeting-checkin' &&
        nameAt(`/${FALLBACK_SALT}/${codes.get('scan')}/abc`) === 'meeting-scan',
    `/${FALLBACK_SALT}/${codes.get('login')}, /${FALLBACK_SALT}/${codes.get('checkin')}/chk_abc`,
);
check(
    'the words themselves resolve to nothing',
    [
        '/x7k2mq9/students',
        '/x7k2mq9/billing/12',
        '/dashboard',
        '/dashboard/students',
        '/x7k2mq9/nonsense',
        '/login',
        '/register',
        '/checkin/chk_abc',
        '/scan/abc',
        '/auth/google/callback',
        `/${FALLBACK_SALT}/login`,
        `/${FALLBACK_SALT}/checkin/chk_abc`,
    ].every((address) => nameAt(address) === undefined),
    '/x7k2mq9/students, /dashboard/students, /login, /checkin/chk_abc',
);



/* ------------------------------------------ 5. nothing reaches the router raw */

const rawLinks = [];

for (const file of sources(jsRoot)) {
    const text = fs.readFileSync(file, 'utf8');

    if (/<RouterLink[^>]*\bto="\/dashboard/.test(text)) rawLinks.push(path.basename(file));
    if (/<RouterLink[^>]*:to="['"`]\/dashboard/.test(text)) rawLinks.push(path.basename(file));
    if (/router\.(push|replace)\(\s*(['"`]\/dashboard|\{?\s*path:\s*['"`]\/dashboard)/.test(text)) {
        rawLinks.push(path.basename(file));
    }
}

/*
 * The same question for the pages in front of the dashboard. They are written
 * `/login`, `/register`, `/checkin/<token>`, `/scan/<token>` and
 * `/auth/google/callback`, and they hide behind the same map - so a raw
 * `<RouterLink>` or `router.push()` to one of them 404s just as quietly.
 * `/api/...` is deliberately absent: the API answers where it says.
 */
const quote = '[\'"\\x60]';
const front = `\\/(?:${PAGE_WORDS.filter((word) => !DASHBOARD_PAGES.includes(word)).join('|')})(?:[\\/?#]|${quote})`;
const frontLink = new RegExp(`<RouterLink[^>]*\\bto=${quote}${front}`);
const frontCode = new RegExp(
    `router\\.(push|replace)\\(\\s*(?:${quote}${front}|\\{?\\s*path:\\s*${quote}${front})`,
);

for (const file of sources(jsRoot)) {
    const text = fs.readFileSync(file, 'utf8');

    if (frontLink.test(text) || frontCode.test(text)) rawLinks.push(path.basename(file));
}

check(
    'no link skips the translation (RouterLink or router.push)',
    rawLinks.length === 0,
    [...new Set(rawLinks)].join(', '),
);
check(
    'adminPath() keeps the query that belongs to the page',
    /const cut = to\.search\(\/\[\?#\]\/\)/.test(read('resources/js/utils/constants.js')),
    '/dashboard/billing?pay=12',
);

/*
 * The pages deliberately keep writing `/dashboard/...` - that is what the route
 * table and every link in the tree read like - so every one of them depends on
 * these two shims translating on the way out. Remove the call in either place
 * and the whole dashboard 404s, without a single page looking wrong.
 */
const linkShim = read('resources/js/nuxt-compat.js');
const codeShim = read('resources/js/composables/useNuxtCompat.js');

check(
    'a NuxtLink translates its target before it draws',
    /function resolveTarget\(target\)[\s\S]{0,200}adminPath\(target\)/.test(linkShim) &&
        linkShim.includes('to: resolveTarget(raw)'),
    'nuxt-compat.js - the links a page writes',
);
check(
    'navigateTo translates its target before it moves',
    /function resolveTarget\(to\)[\s\S]{0,200}adminPath\(to\)/.test(codeShim) &&
        codeShim.includes('const target = resolveTarget(to)'),
    'useNuxtCompat.js - where a page sends you in code',
);

/*
 * The scramble reached the components in one place: a menu item used to compare
 * its own path against the address bar with startsWith. That still happens to
 * work for `billing/create` (it is nested under the characters billing answers
 * on), but it puts the characters in three components and the rule in none.
 * `isAtPath()` reads the address back into `/dashboard` terms first, so the
 * menus keep speaking one language; this is what says so.
 */
const menuReaders = [
    'components/AppSidebarNav.vue',
    'components/AppTopbar.vue',
    'composables/usePageTitle.js',
];

check(
    'the address is read back into menu terms, not compared scrambled',
    menuReaders.every((file) => read(`resources/js/${file}`).includes('isAtPath(')) &&
        !sources(jsRoot).some((file) => fs.readFileSync(file, 'utf8').includes('route.path.startsWith(')),
    menuReaders.map((file) => file.split('/').pop()).join(', '),
);
check(
    'adminPath() has a reverse (dashboardPath) and one comparison (isAtPath)',
    /export function dashboardPath\(/.test(read('resources/js/utils/constants.js')) &&
        /export function isAtPath\(/.test(read('resources/js/utils/constants.js')),
    '/x7k2mq9/0noosku/12 -> /dashboard/billing/12',
);

/* ------------------------ 6. the server scrambles exactly the same way */

/*
 * A QR code is minted in PHP and opened in a browser, so the two maps have to
 * be one map: if `scramble('students')` disagreed by a single character, every
 * code printed this morning points at a 404 this afternoon, and the code that
 * says so is the one code nobody looks at. There is no shared library between a
 * Vue app and Laravel, so the check runs `php` and compares the answers.
 */
function php(expression) {
    return execFileSync('php', ['-r', `require 'app/Support/RouteCodes.php'; echo ${expression};`], {
        cwd: fileURLToPath(root),
        encoding: 'utf8',
    });
}

let serverCodes = null;
let serverError = '';

try {
    serverCodes = JSON.parse(php(`json_encode(\\App\\Support\\RouteCodes::map('${FALLBACK_SALT}'))`));
} catch (error) {
    serverError = String(error.stderr || error.message || 'php not found')
        .trim()
        .split('\n')
        .pop();
}

check(
    'the server scrambles a word exactly as the browser does',
    serverCodes !== null &&
        Object.keys(serverCodes).length === PAGE_WORDS.length &&
        [...codes].every(([word, code]) => serverCodes[word] === code),
    serverCodes ? `${Object.keys(serverCodes).length} words agree` : serverError,
);

/* The addresses a QR code and a Google sign-in land on, both sides. */
const mirrored = [
    '/dashboard',
    '/dashboard/billing/12',
    '/login',
    '/register',
    '/checkin/chk_abc',
    '/scan/abc',
    '/auth/google/callback',
    '/login?next=1',
    '/dashboard/billing/12?pay=1',
    '/api/bills',
];

let serverPaths = null;

try {
    serverPaths = mirrored.map((target) =>
        php(`\\App\\Support\\RouteCodes::path(${JSON.stringify(target)}, '${FALLBACK_SALT}')`),
    );
} catch (error) {
    serverPaths = null;
}

const mismatched = serverPaths
    ? serverPaths.map((address, index) => [address, addressFor(mirrored[index])]).find(([a, b]) => a !== b)
    : ['php failed', ''];

check(
    'the server builds the same address for every link',
    serverPaths !== null && mismatched === undefined,
    (mismatched || []).join(' != ') || `${mirrored.length} addresses agree, /api/bills untouched`,
);

/*
 * And the two places that would build one by hand: a QR code is written into a
 * meeting poster and a student's card, and the Google landing is a 302 - both
 * are read out of the PHP rather than trusted, because a hardcoded '/checkin/'
 * is exactly the silent miss this file exists for.
 */
check(
    'the QR code and the Google landing are built through RouteCodes',
    /RouteCodes::path\('\/checkin\//.test(read('app/Models/Meeting.php')) &&
        /RouteCodes::path\('\/scan\//.test(read('app/Models/User.php')) &&
        /RouteCodes::path\('\/auth\/google\/callback'\)/.test(
            read('app/Http/Controllers/Api/GoogleAuthController.php'),
        ),
    'Meeting::checkInUrl, User::checkInUrl, GoogleAuthController::backToApp',
);

/* ---------------------------------------- 7. the readable spellings are 404s */

/*
 * The map only hides a page if the web server refuses to serve the shell at the
 * old address: an SPA catch-all answers `/login` with the app, the app's own
 * router then sends it home - and `/checkin/<token>` is a token somebody can
 * photograph. So every first word the app hides must be answered with a 404,
 * and nothing else may be: the rest of the tree is the catch-all.
 */
const hiddenWords = (/\/\*[^]*?\*\/\s*\$hidden = \[([^\]]*)\]/.exec(read('routes/web.php')) || [, ''])[1]
    .match(/'[^']+'/g)
    ?.map((word) => word.slice(1, -1)) || [];

const firstSegments = [...new Set(routes.map((route) => route.split('/')[1]))];

check(
    'every word the app hides is a 404 when it is spelled out',
    firstSegments.every((word) => hiddenWords.includes(word)) &&
        hiddenWords.every((word) => firstSegments.includes(word)),
    firstSegments.join(', ') || 'no routes read',
);

const failed = results.filter((entry) => !entry.ok);

console.log(`\n${results.length - failed.length}/${results.length} passed`);

if (failed.length) process.exit(1);
