/**
 * Checks the dashboard's addresses before anything ships.
 *
 * The bug this exists for: a page is added, the router and the sidebar both say
 * `/dashboard/inspections`, and nobody notices that `inspections` was never
 * added to `ADMIN_PAGES` - so that one page keeps its name in the address bar
 * while every other one is scrambled, and its own link 404s, because the route
 * table only registers the scrambled address. A silent miss in one word costs
 * exactly the thing these addresses are for.
 *
 * So this runs the real map - not a copy - and reads the tree as text:
 *
 *   1. every word gets seven characters, no two words share them, and none of
 *      them is the word itself
 *   2. the same deployment always gets the same map (a bookmark survives a
 *      reload and a deploy), and a new `ADMIN_PATH` moves every page at once
 *   3. every `/dashboard/...` address written anywhere in the tree is a word
 *      the map knows - a link to a word it does not know would go home
 *   4. the route table registers the scrambled addresses, two pages never
 *      share one, and an unknown address goes home instead of being pointed at
 *      a page (the guess this is all for) - held by asking vue-router itself
 *   5. no link reaches the router untranslated: `RouterLink to="/dashboard"`
 *      and `router.push('/dashboard')` skip `adminPath()` and would 404, and
 *      the two shims every page does rely on still translate
 *
 * Run with: npm run check:routes
 */
import fs from 'node:fs';
import path from 'node:path';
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

const { ADMIN_PAGES, CODE_LENGTH, buildRouteCodes, scramble } = await import(
    new URL('../resources/js/utils/route-codes.js', import.meta.url)
);

/** The salt a checkout falls back to when nothing is injected (constants.js). */
const FALLBACK_SALT = 'x7k2mq9';

/* ------------------------------------------------ 1. the characters themselves */

const codes = buildRouteCodes(FALLBACK_SALT);
const spelled = [...codes.values()];

check('every page has a word', codes.size === ADMIN_PAGES.length);
check(
    `every word becomes ${CODE_LENGTH} characters and nothing else`,
    spelled.every((code) => new RegExp(`^[0-9a-z]{${CODE_LENGTH}}$`).test(code)),
    spelled[0],
);
check('no two pages share characters', new Set(spelled).size === spelled.length);
check(
    'no address spells the word it hides',
    ADMIN_PAGES.every((word) => !codes.get(word).includes(word)),
);
check(
    'a word is not its own address',
    ADMIN_PAGES.every((word) => codes.get(word) !== word),
);

/* ----------------------------------- 2. the same map, and a new one per move */

const again = buildRouteCodes(FALLBACK_SALT);

check(
    'the same deployment answers on the same addresses',
    ADMIN_PAGES.every((word) => again.get(word) === codes.get(word)),
    'a bookmark survives a reload and a deploy',
);
check(
    'scrambling is a plain sum, not a random draw',
    scramble('students', FALLBACK_SALT) === scramble('students', FALLBACK_SALT),
);

const moved = buildRouteCodes('n3wpa7h');

check(
    'a new ADMIN_PATH moves every page',
    ADMIN_PAGES.every((word) => moved.get(word) !== codes.get(word)),
    `${codes.get('students')} -> ${moved.get('students')}`,
);
check(
    'a different ADMIN_PATH cannot land on another page',
    new Set([...spelled, ...moved.values()]).size === ADMIN_PAGES.length * 2,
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

        if (NOT_PAGES.has(word) || ADMIN_PAGES.includes(word)) continue;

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
const routes = [...routerSource.matchAll(/path: adminPath\('(\/dashboard[^']*)'\)/g)].map((match) => match[1]);

/** `students` from `/dashboard/students/12`; a parameter is not a word. */
const routeWords = [...new Set(routes.flatMap((route) => route.split('/').slice(2)))].filter(
    (word) => word && !word.startsWith(':'),
);

check(
    'the route table asks adminPath() for its addresses',
    routes.length > ADMIN_PAGES.length,
    `${routes.length} routes`,
);
check('no route is registered under a readable word', !/path: '\/dashboard/.test(routerSource));
check(
    'the route table and the map know the same words',
    routeWords.length === ADMIN_PAGES.length && routeWords.every((word) => ADMIN_PAGES.includes(word)),
    [
        ...routeWords.filter((word) => !ADMIN_PAGES.includes(word)).map((word) => `unhidden: ${word}`),
        ...ADMIN_PAGES.filter((word) => !routeWords.includes(word)).map((word) => `no route: ${word}`),
    ].join(', ') || `${routeWords.length} words`,
);

const registered = routes.map((route) =>
    // The translation the app itself does: whole words only, a parameter kept.
    route
        .replace(/^\/dashboard\/?/, '')
        .split('/')
        .map((segment) => codes.get(segment) || segment)
        .join('/'),
);

check(
    'two pages never share an address',
    new Set(registered).size === registered.length,
    `${registered.length} addresses`,
);
check(
    'no registered address still spells a word',
    registered.every((address) => !address.split('/').some((segment) => ADMIN_PAGES.includes(segment))),
    `including the nested one: /dashboard/billing/create -> /${[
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
 * what the router answers: `/x7k2mq9/1whbbf8` is Students, and
 * `/x7k2mq9/students` - the guess this is all for - is nothing.
 */
const addressFor = (target) =>
    target === '/dashboard'
        ? `/${FALLBACK_SALT}`
        : `/${FALLBACK_SALT}/${target
              .slice('/dashboard/'.length)
              .split('/')
              .map((segment) => codes.get(segment) || segment)
              .join('/')}`;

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
    'the words themselves resolve to nothing',
    [
        '/x7k2mq9/students',
        '/x7k2mq9/billing/12',
        '/dashboard',
        '/dashboard/students',
        '/x7k2mq9/nonsense',
    ].every((address) => nameAt(address) === undefined),
    '/x7k2mq9/students, /dashboard/students',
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

const failed = results.filter((entry) => !entry.ok);

console.log(`\n${results.length - failed.length}/${results.length} passed`);

if (failed.length) process.exit(1);
