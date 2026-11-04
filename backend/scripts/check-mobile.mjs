
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { monthOfDate } from '../resources/js/utils/dates.js';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const read = (relative) => fs.readFileSync(path.join(root, relative), 'utf8');

const results = [];
const check = (name, ok, extra = '') => {
    results.push({ name, ok });
    console.log(`${ok ? 'PASS' : 'FAIL'}  ${name}${extra ? '  -> ' + extra : ''}`);
};

const modal = read('resources/js/components/AppModal.vue');
const sheet = read('resources/js/components/PaySheet.vue');
const blade = read('resources/views/app.blade.php');

/*
| The narrowest phone the sheet has to survive: 320 CSS px (iPhone SE, the small
| Galaxy A models). Every number below is measured against it, so "it fits on my
| phone" is arithmetic instead of an opinion.
*/
const PHONE_W = 320;
const BODY_PADDING = 16 * 2; // px-4 on the modal body at phone width
const QR_CARD_PADDING = 12 * 2; // p-3 on the card the code sits in
const AVAILABLE = PHONE_W - BODY_PADDING - QR_CARD_PADDING; // 264px
const TAP_TARGET = 44; // min-h-11

// 1. Without this, every env(safe-area-inset-*) in the app resolves to 0.
check(
    'the viewport opts into the notch',
    /viewport-fit=cover/.test(blade),
    'without it the home-bar padding computes to 0 on every iPhone',
);

// 2. `vh` is the height the page would have if the address bar were hidden, so a
// sheet sized in vh puts its last row behind that bar.
check(
    'the sheet measures the visible screen, not the whole one',
    /max-h-\[92dvh\]/.test(modal) && !/max-h-\[92vh\]/.test(modal),
    '92dvh, not 92vh: the phone browser bar is not part of the screen',
);

// 2b. A payment is a job, not a question: three steps, a KHQR code and a whole
// receipt. On a phone it takes the screen instead of 92% of it, and hands the
// 8% of backdrop back to the content; from `sm` up it is the capped card the
// other dialogs are. The opt-in matters as much as the class - a full-screen
// "Delete this?" would be heavier than the question.
const panelClass = (/class="([^"]*card card-sheen[^"]*)"/.exec(modal) || [, ''])[1];

check(
    'a paying sheet can take the whole screen on a phone, and only there',
    /fullOnPhone \? fullPanel : sheetPanel/.test(modal) &&
        /const fullPanel = 'h-\[100dvh\] max-h-none rounded-none sm:h-auto'/.test(modal) &&
        /const sheetPanel = 'max-h-\[92dvh\] rounded-t-\[28px\]'/.test(modal) &&
        /sm:max-h-\[92dvh\] sm:rounded-\[28px\]/.test(panelClass),
    'h-[100dvh] below sm, the 92dvh card from sm up',
);
check(
    'and the payment sheet is the one that asks for it',
    /size="lg" full-on-phone/.test(sheet),
    'PaySheet opts in; every other dialog keeps the sheet',
);

// 3. A bare `padding-bottom: env(safe-area-inset-bottom)` is 0 on a phone with no
// home bar, so a helper built on it silently cancelled the padding beside it - the
// footer states its own max() instead.
const footerTag = (/<footer\b[\s\S]*?>/.exec(modal) || [''])[0];
check(
    'the footer clears the home bar without collapsing where there is none',
    /pb-\[max\(0\.875rem,env\(safe-area-inset-bottom\)\)\]/.test(footerTag) && !/\bsafe-bottom\b/.test(footerTag),
    'max(14px, inset) keeps 14px of padding on the phones without a notch',
);


// 4. Room, and no scroll chaining: a sheet that scrolls the page behind it feels
// broken on touch, where the finger cannot tell the two apart.
check(
    'the body gives the 16px back that px-6 took on a phone',
    /px-4 py-4 sm:px-6 sm:py-5/.test(modal),
    'px-4 at phone width',
);
check(
    'scrolling inside the sheet never scrolls the page behind it',
    /min-h-0 flex-1 overflow-y-auto overscroll-contain/.test(modal),
    'min-h-0 lets the flex body shrink, overscroll-contain stops the chain',
);
const widths = (/const widths = \{[\s\S]*?\};/.exec(modal) || [''])[0];
check(
    'the panel is full width on a phone',
    [...widths.matchAll(/:\s*'([^']+)'/g)].every((match) => match[1].startsWith('sm:')),
    'every max-width starts at sm:',
);
check(
    'and it looks like a sheet, with a handle that really dismisses it',
    /class="group flex w-full shrink-0 justify-center[^"]*sm:hidden"/.test(modal) &&
        (modal.match(/@click="emit\('close'\)"/g) || []).length >= 2,
    'a handle that does nothing when tapped is worse than none',
);

// 5. The QR used to be `h-60 w-60` - 240px plus 24px of card plus 32px of body is
// 296px of a 320px screen, so on the smallest phones in portrait the code was
// wider than the card it had to fit in.
const qrImage = (/<img\s[\s\S]*?alt="Bakong KHQR"[\s\S]*?\/>/.exec(sheet) || [''])[0];
const qrClass = (/class="([^"]*)"/.exec(qrImage) || [, ''])[1];
const cap = /max-w-(\d+)/.exec(qrClass);
const capPx = cap ? Number(cap[1]) * 4 : NaN;

check('the QR code is laid out as a percentage of its card', /\bw-full\b/.test(qrClass) && !!cap, qrClass);
check(
    'and it cannot be wider than the narrowest phone allows',
    capPx <= AVAILABLE,
    `${capPx}px cap of ${AVAILABLE}px available at ${PHONE_W}px`,
);
check('while a wide screen still gets the full code', /\bsm:h-60\b/.test(qrClass) && /\bsm:w-60\b/.test(qrClass));

// 6. Footer actions: thumb-sized, one per row, primary on top.
const FOOTER_OPEN = '<template #footer>';
const footerSlot = sheet.slice(
    sheet.indexOf(FOOTER_OPEN) + FOOTER_OPEN.length,
    sheet.indexOf('</AppModal>'),
);
const footerButtons = [...footerSlot.matchAll(/<button\b[\s\S]*?>/g)];
const thin = footerButtons.filter(({ 0: tag }) => !/\bw-full\b/.test(tag) || !/\bmin-h-11\b/.test(tag));

check(
    `every footer action is a full-width ${TAP_TARGET}px tap target on a phone`,
    footerButtons.length > 0 && thin.length === 0,
    thin.length ? `${thin.length} of ${footerButtons.length} too thin` : `${footerButtons.length} buttons`,
);

// Where a step has more than one action, the primary has to be drawn first or the
// thumb reaches for "Back" while the finger is covering "Next". A step with a
// single action (the receipt's "Done") needs no ordering.
const steps = new Map();
let depth = 0;
let stepId = 0;

for (const token of footerSlot.split(/(<\/template>|<template\b[\s\S]*?>)/)) {
    if (/^<template\b/.test(token)) {
        depth += 1;
        if (depth === 1) stepId += 1;
        continue;
    }

    if (token === '</template>') {
        depth -= 1;
        continue;
    }

    const key = depth > 0 ? stepId : 'outside';
    for (const tag of token.match(/<button\b[\s\S]*?>/g) ?? []) {
        steps.set(key, [...(steps.get(key) ?? []), tag]);
    }
}

const misordered = [...steps.values()]
    .filter((tags) => tags.length > 1)
    .flatMap((tags) => tags.filter((tag) => /btn btn-primary\b/.test(tag) && !/\border-first\b/.test(tag)));

check(
    'and in a step with a choice, the primary is drawn first',
    misordered.length === 0,
    misordered.length ? misordered.join(' | ') : `${steps.size} steps, ${footerButtons.length} actions`,
);

// 7. Four small buttons in a wrapping row become a staircase at 360px.
check(
    'the four receipt actions sit two-up on a phone',
    /class="grid grid-cols-2 gap-2 pt-2 sm:flex/.test(sheet),
    'grid-cols-2, one row from sm up',
);

// 7b. The slip itself. A phone gives the paper 256px (320 less the sheet's 32
// and the paper's own 32), and the four columns used to pin 56 + 64 + 64 = 184
// of them, leaving the item name 72 - the one column that has to say what was
// paid for. Below sm the two middle columns step aside.
const tableHead = (/<div class="flex items-center justify-between border-b border-slate-200[\s\S]*?<\/div>/.exec(sheet) || [''])[0];

check(
    'the receipt gives the item name the width a phone has',
    /min-w-0 flex-1">Item Description/.test(tableHead) &&
        /hidden w-12 text-center sm:block">Qty/.test(tableHead) &&
        /hidden w-16 text-right sm:block">Price/.test(tableHead) &&
        /w-16 shrink-0 text-right">Total/.test(tableHead),
    'Qty and Price return at 640px; the name keeps flex-1 and the total 64px',
);

// 7c. The six rows above the table (receipt no, invoice, date, resident, room,
// period) are label-and-value pairs. A long Khmer name or a period such as
// "September 2026" must truncate the value, not widen the paper.
const metaRows = [
    ...(/<!-- POS Transaction Meta[\s\S]*?<!-- Dashed Cut Line/.exec(sheet) || [''])[0].matchAll(
        /<div class="flex items-center justify-between">([\s\S]*?)<\/div>/g,
    ),
];
const looseRows = metaRows.filter(({ 1: inner }) => !/min-w-0 truncate text-right/.test(inner) || !/shrink-0/.test(inner));

check(
    'a long name truncates its value instead of stretching the slip',
    metaRows.length >= 6 && looseRows.length === 0,
    looseRows.length ? `${looseRows.length} of ${metaRows.length} rows can grow` : `${metaRows.length} rows`,
);

// 8. Nothing in these two files may be sized in vh, or the browser bar is back.
check('nothing is measured in vh where the browser bar is in the way', !/\[\d+vh\]/.test(modal + sheet));

// ---------------------------------------------------------------------------
// 9. Beyond the sheet: the same arithmetic, run over every screen in the app.
// ---------------------------------------------------------------------------
const vueFiles = (function walk(directory) {
    return fs.readdirSync(path.join(root, directory), { withFileTypes: true }).flatMap((entry) => {
        const relative = `${directory}/${entry.name}`;
        if (entry.isDirectory()) return walk(relative);
        return entry.name.endsWith('.vue') ? [relative] : [];
    });
})('resources/js');

const lineAt = (source, index) => source.slice(0, index).split('\n').length;

/** Comments talk about markup; only the markup itself is under test. */
const markup = (source) => source.replace(/<!--[\s\S]*?-->/g, (comment) => comment.replace(/[^\n]/g, ' '));

const screens = vueFiles.map((file) => ({ file, source: read(file) }));

// 9a. `h-screen` and `100vh` are the height the page would have with the
// address bar hidden. A screen centred in them pushes its last row behind the
// browser chrome - the same bug 92dvh fixes in the sheet, one level up.
const viewportUsers = screens.flatMap(({ file, source }) =>
    [...markup(source).matchAll(/\b(?:min-h-screen|h-screen|w-screen)\b|\[\d+vh\]/g)].map(
        (match) => `${file}:${lineAt(source, match.index)} ${match[0]}`,
    ),
);

check(
    'no screen is measured in `screen` or in vh',
    viewportUsers.length === 0,
    viewportUsers.join(', ') || `${screens.length} screens, all in dvh`,
);

// 9b. A table is the one thing that cannot shrink: its header cells are nowrap
// and its columns have a minimum. Somewhere above it there has to be a box that
// scrolls sideways, or the whole page does - and a page that scrolls sideways
// takes every full-bleed header with it.
const VOID = new Set(
    'area base br col embed hr img input link meta param source track wbr path circle rect line polyline polygon ellipse use stop'.split(' '),
);
const unscrollable = [];

for (const { file, source } of screens) {
    const open = [];

    for (const tag of markup(source).matchAll(/<(\/?)([a-zA-Z][\w.-]*)((?:"[^"]*"|'[^']*'|[^>"'])*?)(\/?)>/g)) {
        const [, closing, name, attrs, selfClosing] = tag;
        const element = name.toLowerCase();

        if (closing) {
            const index = open.map((entry) => entry.element).lastIndexOf(element);
            if (index !== -1) open.length = index;
            continue;
        }

        if (element === 'table' && !open.some((entry) => /overflow-x-(auto|scroll)/.test(entry.attrs))) {
            unscrollable.push(`${file}:${lineAt(source, tag.index)}`);
        }

        if (VOID.has(element) || selfClosing) continue;
        open.push({ element, attrs });
    }
}

check(
    'every table can move sideways without moving the page',
    unscrollable.length === 0,
    unscrollable.join(', ') || 'each one sits in an overflow-x-auto box',
);

// 9c. Four tiles across 320px is 72px each before padding. Two-up is the widest
// a phone can read; the third and fourth columns come back at sm:.
const crammed = screens.flatMap(({ file, source }) =>
    [...markup(source).matchAll(/class="([^"]*)"/g)].flatMap((match) =>
        match[1]
            .split(/\s+/)
            .filter((token) => /^grid-cols-(?:[4-9]|\d{2,})$/.test(token))
            .map((token) => `${file}:${lineAt(source, match.index)} ${token}`),
    ),
);

check(
    'no screen asks for four columns at once on a phone',
    crammed.length === 0,
    crammed.join(', ') || 'two columns is the phone maximum',
);

// 9d. A box that will not go below 288px cannot fit the 256px inside a card at
// 320px, so it forces the page sideways exactly like an unscrollable table.
const tooWide = screens.flatMap(({ file, source }) =>
    [...markup(source).matchAll(/\b(?:min-)?w-\[(\d+)px\]/g)]
        .filter((match) => Number(match[1]) >= 288)
        .map((match) => `${file}:${lineAt(source, match.index)} ${match[0]}`),
);

check(
    'nothing is pinned wider than the narrowest phone',
    tooWide.length === 0,
    tooWide.join(', ') || '288px, the 320px screen less its gutters',
);

// 9e. The shared phone rules. Every page inherits these instead of repeating
// `max-sm:` in a hundred class lists, so they have to keep saying this.
const css = read('resources/css/app.css');
const phoneBlock = (/\/\* phone:start \*\/([\s\S]*?)\/\* phone:end \*\//.exec(css) || [, ''])[1];

check('the shared phone rules are still in app.css', phoneBlock.length > 0, 'the phone:start / phone:end block');
check(
    'a card gives back the 24px of padding it takes on a phone',
    /\.card-body\s*\{\s*padding:\s*1rem;/.test(phoneBlock) &&
        /\.card-header,\s*\.card-footer\s*\{\s*padding-inline:\s*1rem;/.test(phoneBlock),
    'p-6 becomes p-4 below 640px',
);
check(
    'and a table cell keeps 12px, not 20px',
    /\.table thead th,\s*\.table tbody td\s*\{\s*padding-inline:\s*0\.75rem;/.test(phoneBlock),
    '12px of cell padding buys back a column',
);
check(
    'a small button and a nav row are thumb-sized',
    /\.btn-sm\s*\{[^}]*min-height:\s*2\.25rem;/.test(phoneBlock) &&
        /\.nav-link\s*\{[^}]*min-height:\s*2\.75rem;/.test(phoneBlock),
    '36px for a button, 44px for a row',
);

// 9f. iOS zooms the page in on any field under 16px and never zooms back out,
// so the one form on the site with a 14px input magnifies the whole page the
// moment it is tapped. The rule lives outside @layer to beat text-sm/text-xs.
check(
    'a field is 16px on a phone, so iOS cannot zoom the page in',
    /input:not\(\[type='checkbox'\]\)[\s\S]{0,400}?font-size:\s*16px;/.test(css),
    'Safari zooms any field under 16px and does not zoom back out',
);

// 9g. The top bar at 320px is already carrying the menu, the title, search, the
// bell and the avatar. The currency and the theme step into the user menu below
// xl - and they have to land somewhere, because a control that only exists on a
// desktop is one that is gone on the phone.
const topbar = read('resources/js/components/AppTopbar.vue');
const menu = read('resources/js/components/AppUserMenu.vue');

check(
    'the top bar drops the two controls on a phone',
    /<AppCurrencyToggle class="hidden md:inline-flex" \/>/.test(topbar) &&
        /<AppThemeSelect class="hidden md:inline-flex" \/>/.test(topbar),
    'one icon and one flag do not fit beside a title at 320px',
);
check(
    'and the user menu picks them up',
    /<AppCurrencyToggle \/>/.test(menu) && /<AppThemeSelect \/>/.test(menu) && /md:hidden/.test(menu),
    'hidden below md, back from md up',
);

// 9h. The drawer covers the page, so the tap that dismisses it has to have
// somewhere to land: 85vw leaves 15% of the screen as backdrop. Escape is for
// the tablets with a keyboard.
const sidebar = read('resources/js/components/AppSidebar.vue');

check(
    'the drawer keeps a strip of backdrop to tap',
    /max-w-\[85vw\]/.test(sidebar) && /overscroll-contain/.test(sidebar),
    'a 272px drawer on a 320px phone leaves 48px, and a swipe does not drag the page',
);
check('and Escape closes it', /addEventListener\('keydown'/.test(sidebar), 'the phone has no Escape key, the tablet does');

// 9i. The furniture around every table uses the same 16px gutter as the cards
// it sits between.
const furniture = [read('resources/js/components/AppTable.vue'), read('resources/js/components/AppPagination.vue')];
check(
    'the table toolbar and the pager use the phone gutter',
    furniture.every((source) => source.includes('px-4 py-3 sm:px-5 sm:py-3.5')),
    'px-4 on a phone, px-5 from sm up',
);

// 10. The super admin console put six tab pills in a flex row that could not
// wrap and would not scroll: at 320px the row was wider than the card holding
// it, so "Firewall & Defense" sat outside the card and the page itself scrolled
// sideways under the thumb. On a phone the strip now scrolls inside itself and
// the pill that was tapped is scrolled back into view.
const consolePage = read('resources/js/pages/dashboard/system/index.vue');

check(
    'the console tabs scroll sideways on a phone instead of spilling out of the card',
    /overflow-x-auto/.test(consolePage) && /sm:overflow-visible/.test(consolePage) && /scrollbar-hide/.test(consolePage),
    'overflow-x-auto below sm, wrapping from sm up, no bar in the way',
);
check(
    'and every pill keeps its label on one line',
    (consolePage.match(/whitespace-nowrap/g) || []).length >= 6 && (consolePage.match(/shrink-0/g) || []).length >= 6,
    'no "Function & Route / Kill-Switch" staircase',
);
check(
    'the pill that was tapped is scrolled into view',
    /const strip = tabStrip\.value/.test(consolePage) &&
        /strip\?\.querySelector\(`\[data-tab=/.test(consolePage) &&
        /strip\.scrollTo\(\{\s*left/.test(consolePage),
    'the strip moves, the page behind it does not',
);

// 10b. A native <select> popup is drawn by the operating system: over a dark
// page it opens as a white sheet - which is the screenshot in the issue. The
// pages in it now draw their own list.
const select = read('resources/js/components/AppSelect.vue');

check(
    'the option list is drawn by the app, not the operating system',
    /role="listbox"/.test(select) && /<Teleport to="body">/.test(select),
    'the OS popup ignored the dark theme entirely',
);
check(
    'it opens above a dialog and scrolls inside itself',
    /z-\[60\]/.test(select) && /overflow-y-auto/.test(select) && /maxHeight/.test(select),
    'z-50 is the dialog; a long list scrolls in the panel, not off the screen',
);
check(
    'every row is a 44px tap target with the chosen one ticked',
    /min-h-11/.test(select) && /aria-selected/.test(select),
    'a 38px row is a coin toss with a thumb',
);
check(
    'and the two screens in the screenshots no longer render a native select',
    !/<select\b/.test(read('resources/js/pages/dashboard/students/index.vue')) && !/<select\b/.test(consolePage),
    'students (Add student) and the console both use AppSelect',
);

// 10c. Khmer / English: a switch that only exists on a desktop is a switch that
// is gone on the phone, so it sits where the currency and the theme do.
check(
    'the language switch is in the top bar and in the user menu',
    /<AppLocaleSwitch class="hidden md:inline-flex" \/>/.test(topbar) && /<AppLocaleSwitch \/>/.test(menu),
    'English / ខ្មែរ, beside the other two switches',
);
check(
    'and a field is still 16px on a phone now that it is a button',
    /button\.select,\s*button\.input\s*\{\s*font-size:\s*16px;/.test(css),
    'AppSelect keeps the `.input`/`.select` look, so it keeps the field size too',
);

// 10d. Khmer on every page, not just the console: the switch has to be
// reachable wherever a visitor can land, and the copy has to follow it. The
// dashboard's switch rides in its top bar; the public pages had none at all,
// which is the bug this checks for.
const publicShells = ['resources/js/layouts/auth.vue', 'resources/js/layouts/default.vue'];
const standalone = ['resources/js/pages/checkin/[token].vue', 'resources/js/pages/scan/[token].vue'];

check(
    'the sign-in card, the public header and the two signed-out links carry the switch',
    [...publicShells, ...standalone].every((file) => read(file).includes('AppLocaleSwitch')),
    'a visitor who signs out keeps their language',
);
check(
    'and the shell components translate what the pages hand them',
    ['AppPageHeader', 'AppStat', 'AppTable', 'AppEmpty', 'AppBadge', 'AppSidebarNav', 'AppUserMenu', 'AppComingSoon'].every(
        (name) => /\btc\(/.test(read(`resources/js/components/${name}.vue`)),
    ),
    'title / label / column props are English in the pages, Khmer on screen',
);

// 10e. The whole app, not one screen: a grid or a width that only fits a
// laptop is how a page stops being usable on the phone it is used from.
// (The arithmetic for that is 9b-9d, run over every .vue file in resources/js;
// this file adds only the two things those cannot see: the switch, and whether
// the shell components actually read the dictionary.)

// 10f. Khmer needs more line height than Latin, which is what app.css already
// does for the 10-11px labels the whole app is built out of.
check(
    'Khmer gets the extra line height its script needs',
    /:lang\(km\)/.test(css) && /line-height/.test(css),
    'the same rule that fixes the font fallback',
);

// 10g. Light / dark / system and English / ខ្មែរ are both **dropdown selects**
// now - AppSelect.vue, the field the filters and the Add student form already
// use - rather than a button that cycles blind or a popover only the corner of
// the screen knows how to open. A select names every choice, ticks the one in
// force, and answers the arrow keys, Home/End, type-ahead and Escape.
const themeSelect = read('resources/js/components/AppThemeSelect.vue');
const localeSwitch = read('resources/js/components/common/AppLocaleSwitch.vue');
const picker = read('resources/js/components/AppSelect.vue');

check(
    'the theme is a select of the three modes, not a button that cycles',
    /<AppSelect/.test(themeSelect) &&
        ['Light', 'Dark', 'System'].every((mode) => themeSelect.includes(`tc('${mode}')`)) &&
        /<option v-for="option in options"/.test(themeSelect),
    'the list names all three; the field shows the one in force',
);
check(
    'the theme field is the mode in force, drawn as an icon',
    /#value=/.test(themeSelect) &&
        /import \{ Monitor, Moon, Sun \}/.test(themeSelect) &&
        /<component :is="iconOf\(/.test(themeSelect) &&
        !/min-w-\[6\.5rem\]/.test(themeSelect),
    'a sun, a moon or a screen: the words cost the top bar a width it has not got',
);
check(
    'the language field is the flag, with the letters of the language beside it',
    /#value=/.test(localeSwitch) &&
        /<AppFlag :code=/.test(localeSwitch) &&
        /shortOf\(/.test(localeSwitch) &&
        !/min-w-\[6\.5rem\]/.test(localeSwitch),
    'AppFlag draws it: the emoji prints "GB" beside "KH" on Windows',
);
check(
    'the language is a select of the two, each named in the language on screen',
    /<AppSelect/.test(localeSwitch) &&
        /t\(`locale\.\$\{option\.code\}`\)/.test(localeSwitch) &&
        /<option v-for="option in options"/.test(localeSwitch) &&
        /setLocale\(code\)/.test(localeSwitch),
    '"English" / "Khmer" in English, "អង់គ្លេស" / "ខ្មែរ" in Khmer',
);
check(
    'and both are the same field the rest of the console uses',
    /\binput\b/.test(themeSelect) &&
        /\bselect\b/.test(themeSelect) &&
        /\binput\b/.test(localeSwitch) &&
        /\bselect\b/.test(localeSwitch) &&
        /role="listbox"/.test(picker) &&
        /aria-selected/.test(picker) &&
        /<Teleport to="body">/.test(picker),
    'AppSelect draws one list for all of them, so the corner answers the same keys as a filter',
);
check(
    'the top bar carries them from md up, and the user menu below that',
    /<AppThemeSelect class="hidden md:inline-flex" \/>/.test(topbar) &&
        /<AppLocaleSwitch class="hidden md:inline-flex" \/>/.test(topbar) &&
        /<AppThemeSelect \/>/.test(menu) &&
        /<AppLocaleSwitch \/>/.test(menu) &&
        /md:hidden/.test(menu),
    'one icon and one flag fit beside the currency; two words did not',
);

// 10h. The profile reader is what the office looks at when a student is in front
// of them: "Two on file" beside the bike answers nothing, and neither does a
// missing identity card number. Every field the student filled in is read out,
// and every picture is drawn - the identity card both sides included - with a
// tap to see it at full size.
const studentsPage = read('resources/js/pages/dashboard/students/index.vue');
const gallery = read('resources/js/components/common/AppPhotoGallery.vue');

check(
    'the profile reader draws every picture the student handed over',
    /<AppPhotoGallery :photos="readingPhotos" \/>/.test(studentsPage) &&
        ['user?.photo', 'identity_card_front', 'identity_card_back', 'vehicle_photo_1', 'vehicle_photo_2'].every(
            (field) => studentsPage.includes(field),
        ) &&
        !/Two on file|One on file/.test(studentsPage),
    'the card and the bike are evidence; a count of files is not',
);
check(
    'and the gallery opens one across the screen, arrows and Escape included',
    /z-\[80\]/.test(gallery) &&
        /ArrowRight/.test(gallery) &&
        /Escape/.test(gallery) &&
        /mediaUrl\(/.test(gallery) &&
        /tc\(photo\.label\)/.test(gallery),
    'Cloudinary addresses and public-disk paths both resolve, in Khmer too',
);

const meetingsPage = read('resources/js/pages/dashboard/meetings/index.vue');

check(
    'the meeting register comes down through the API, with the token on the request',
    /api\.download\(\s*`\/meetings\/\$\{meeting\.id\}\/export\?format=\$\{format\}`/.test(meetingsPage) &&
        !/window\.open\(`?\/api\/meetings/.test(meetingsPage),
    'window.open asked as a stranger and got "Unauthenticated." instead of a file',
);
check(
    'and the button says it is working, and refuses a second tap',
    /:disabled="exporting"/.test(meetingsPage) && /const exporting = ref\(false\)/.test(meetingsPage),
    'a download on a slow connection must not look like a dead button',
);

// 10i. "Who was born in this month?" - the list the office writes a birthday card
// from, asked of the same register. The month is read off the written date: a
// birthday is a calendar day, and `new Date('2005-03-01')` is midnight UTC, which
// is still February west of Greenwich.
check(
    'the register can be narrowed to the residents born in one month',
    /v-model="birthMonth"/.test(studentsPage) &&
        /v-for="opt in birthMonthOptions"/.test(studentsPage) &&
        /monthOfDate\(student\.date_of_birth\)/.test(studentsPage),
    'fourteen months of the year are not a filter',
);
check(
    'and the month is taken off the date itself, so no timezone can move it',
    monthOfDate('2005-03-14') === '03' &&
        monthOfDate('2005-12-01') === '12' &&
        monthOfDate('2005-3-9') === '03' &&
        monthOfDate('2005-03-01T00:00:00.000000Z') === '03' &&
        monthOfDate('') === '' &&
        monthOfDate(null) === '' &&
        monthOfDate('not a date') === '',
    'the same question the filter asks, answered by the module it imports',
);

const failed = results.filter((entry) => !entry.ok);

console.log(`\n${results.length - failed.length}/${results.length} passed`);

if (failed.length) process.exit(1);
