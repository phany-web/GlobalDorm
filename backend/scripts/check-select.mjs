/**
 * Renders AppSelect.vue and checks what came out.
 *
 * The bug this exists for: the choice list is not a <select> any more, so the
 * component reads its options from <option> children instead of the browser
 * filling them in. That reading - a plain option, a `v-for` wrapped in a
 * Fragment, a label with template whitespace around it, a numeric `:value="0"`
 * - is invisible to the build and to every grep, and getting it wrong shows up
 * as an empty field rather than an error. So the component is compiled and
 * server-rendered here, and the trigger is asked what it is showing.
 *
 * Run with: npm run check:select
 */
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';
import { parse, compileScript } from '@vue/compiler-sfc';
import { Fragment, createSSRApp, h } from 'vue';
import { renderToString } from '@vue/server-renderer';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');

/* The compiled component has to sit inside the project to resolve `vue`, and it
   is thrown away again at the end (.tmp-* is in .gitignore). */
const tmp = path.join(root, '.tmp-appselect');
fs.mkdirSync(tmp, { recursive: true });

const results = [];
const check = (name, ok, extra = '') => {
    results.push({ name, ok });
    console.log(`${ok ? 'PASS' : 'FAIL'}  ${name}${extra ? '  -> ' + extra : ''}`);
};

const { descriptor } = parse(fs.readFileSync(path.join(root, 'resources/js/components/AppSelect.vue'), 'utf8'), {
    filename: 'AppSelect.vue',
});

const { content } = compileScript(descriptor, {
    id: 'appselect',
    inlineTemplate: true,
    genDefaultAs: '__component',
});

/* Icons are the one import a renderer cannot resolve here: stub them out. */
const iconStub = path.join(tmp, 'icons.mjs');
fs.writeFileSync(iconStub, 'export const Check = { name: "Check", render: () => null };\n');

const entry = path.join(tmp, 'AppSelect.mjs');
fs.writeFileSync(
    entry,
    content
        .replace(/from ['"](@lucide\/vue|lucide-vue-next)['"]/g, `from ${JSON.stringify(pathToFileURL(iconStub).href)}`)
        .concat('\nexport default __component;\n'),
);

const AppSelect = (await import(pathToFileURL(entry).href)).default;

/** Render the component with a set of props and a set of <option> children. */
const render = (props, options) =>
    renderToString(createSSRApp({ render: () => h(AppSelect, props, () => options) }));

/** The visible text of the markup, without the tags. */
const visible = (html) =>
    html
        .replace(/<[^>]+>/g, '|')
        .split('|')
        .map((part) => part.trim())
        .filter(Boolean);

/* 1. The ordinary case: two options, one of them chosen. */
const plain = await render({ modelValue: 'female', class: 'input select' }, [
    h('option', { value: 'male' }, 'Male'),
    h('option', { value: 'female' }, 'Female'),
]);

check(
    'the trigger says what is chosen, not what is first',
    visible(plain).includes('Female') && !visible(plain).includes('Male'),
    'the field shows the picked row',
);
check(
    'the classes the page wrote are still on the field',
    /class="[^"]*input select[^"]*"/.test(plain) && /\btext-left\b/.test(plain),
    'input/select (the chevron and the focus ring) survive the swap',
);

/* 2. A `v-for` reaches the component inside a Fragment, not as loose children. */
const looped = await render({ modelValue: '30' }, [
    h(Fragment, null, [
        h('option', { value: '7' }, 'Older than 7 days'),
        h('option', { value: '30' }, 'Older than 30 days'),
    ]),
]);

check('a v-for list is read out of its Fragment', visible(looped).includes('Older than 30 days'));

/* 3. Template indentation is not part of a label. */
const spaced = await render({ modelValue: 'x' }, [h('option', { value: 'x' }, '  Spaced   label  ')]);

check('labels are trimmed and their inner spaces collapsed', visible(spaced).includes('Spaced label'), 'no stray newlines in the field');

/* 4. Nothing chosen yet: the placeholder stands in, quietly. */
const empty = await render({ modelValue: '', placeholder: 'Pick one' }, [h('option', { value: 'a' }, 'A')]);

check('an unchosen field shows its placeholder', visible(empty).includes('Pick one'));

/* 5. `:value="0"` is a number, and 0 is not the same thing as "nothing". */
const zero = await render({ modelValue: 0 }, [
    h('option', { value: 0 }, 'All records'),
    h('option', { value: 7 }, 'Seven'),
]);

check('a numeric 0 matches its option instead of reading as empty', visible(zero).includes('All records'));

/* 7. The two switches in the corner draw a mark instead of the label: a `value`
      slot takes over the closed field, and is handed the chosen row. */
const withSlot = await renderToString(
    createSSRApp({
        render: () =>
            h(
                AppSelect,
                { modelValue: 'km' },
                {
                    default: () => [h('option', { value: 'en' }, 'English'), h('option', { value: 'km' }, 'Khmer')],
                    value: ({ item, label }) => h('span', { class: 'flag' }, `FLAG:${item.value}:${label}`),
                },
            ),
    }),
);

check(
    'a #value slot draws the closed field, and is handed the chosen row',
    /class="flag"/.test(withSlot) && visible(withSlot).includes('FLAG:km:Khmer'),
    'the theme switch puts its icon there, the language switch its flag',
);

/* 8. What a screen reader is told: a closed combobox, with no list on screen. */
check(
    'the field is a closed combobox button',
    /<button[^>]*role="combobox"/.test(plain) && /aria-expanded="false"/.test(plain),
    'role=combobox, aria-expanded=false',
);
check('and no option row is drawn until it is opened', !/role="option"/.test(plain));

fs.rmSync(tmp, { recursive: true, force: true });

const failed = results.filter((entry) => !entry.ok);

console.log(`\n${results.length - failed.length}/${results.length} passed`);

if (failed.length) process.exit(1);
