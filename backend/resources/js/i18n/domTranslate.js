import { watch } from 'vue';
import content from '~/i18n/content.js';

/*
|--------------------------------------------------------------------------
| Khmer for the copy that never went through tc()
|--------------------------------------------------------------------------
| Most screens write their English straight into the template, or raise it in
| a toast from a script. Wrapping every one of those in tc() would mean
| touching every line of every page, so this does it from the outside instead:
| while the dashboard is read in Khmer, any text node, placeholder, title,
| aria-label or alt on the page whose English is a key in i18n/content.js is
| swapped for its Khmer, and a MutationObserver does the same for whatever Vue
| renders afterwards. Switching back to English puts every original back.
|
| What is *not* touched:
|   - text that already went through t()/tc() (it is Khmer, so no key matches);
|   - what people typed: <input>/<textarea> values, contenteditable;
|   - anything inside an element marked translate="no" or data-no-translate,
|     and <script>, <style>, <code>, <pre>.
|
| A line with a number spliced into it ("Auto-refreshes in 5s") has no exact
| key, so the pieces between the numbers are looked up one by one.
*/

const normalise = (text) => String(text ?? '').replace(/\s+/g, ' ').trim().toLowerCase();

const DICTIONARY = new Map(Object.entries(content.km || {}).map(([en, km]) => [normalise(en), km]));

const ATTRIBUTES = ['placeholder', 'title', 'aria-label', 'alt'];
const SKIP_TAGS = new Set(['SCRIPT', 'STYLE', 'CODE', 'PRE', 'TEXTAREA', 'NOSCRIPT', 'SVG']);

/** Numbers, money, times and the punctuation around them: kept as they are. */
const SPLIT = /(\s*(?:[$៛]\s?)?[-+−]?\d[\d,.:/]*\s*(?:%|kWh|KHR|USD)?\s*|\s*[()·•:|—–→←↗/]\s*)/u;

/** Text node -> { en: the English Vue wrote, km: what was put in its place } */
const textState = new WeakMap();
/** Element -> { [attribute]: { en, km } } */
const attrState = new WeakMap();
const touched = new Set();

export function translate(text) {
    if (!text || !/[A-Za-z]/.test(text)) return null;

    const exact = DICTIONARY.get(normalise(text));
    if (exact !== undefined) return keepSpacing(text, exact);

    // Piece by piece: "Beds (3)" -> "គ្រែ (3)", "Step 1 of 3" -> pieces.
    const parts = text.split(SPLIT);
    if (parts.length < 2) return null;

    let changed = false;
    const out = parts.map((part, i) => {
        if (i % 2 === 1 || !/[A-Za-z]/.test(part)) return part;
        const hit = DICTIONARY.get(normalise(part));
        if (hit === undefined) return part;
        changed = true;
        return keepSpacing(part, hit);
    });

    return changed ? out.join('') : null;
}

function keepSpacing(original, replacement) {
    const lead = original.match(/^\s*/)[0];
    const trail = original.match(/\s*$/)[0];
    return lead + replacement + trail;
}

function skipped(element) {
    for (let node = element; node && node.nodeType === 1; node = node.parentElement) {
        if (SKIP_TAGS.has(node.tagName.toUpperCase())) return true;
        if (node.isContentEditable) return true;
        if (node.getAttribute('translate') === 'no' || node.hasAttribute('data-no-translate')) return true;
    }
    return false;
}

function translateTextNode(node) {
    const current = node.nodeValue;
    const state = textState.get(node);

    // Vue wrote something new since we last looked: that is the English now.
    const english = state && current === state.km ? state.en : current;
    const khmer = translate(english);

    if (khmer === null || khmer === english) {
        if (state && current === state.km) node.nodeValue = state.en;
        textState.delete(node);
        return;
    }

    textState.set(node, { en: english, km: khmer });
    touched.add(node);
    if (current !== khmer) node.nodeValue = khmer;
}

function translateAttributes(element) {
    let states = attrState.get(element);

    for (const name of ATTRIBUTES) {
        if (!element.hasAttribute(name)) continue;

        const current = element.getAttribute(name);
        const state = states?.[name];
        const english = state && current === state.km ? state.en : current;
        const khmer = translate(english);

        if (khmer === null || khmer === english) {
            if (state) delete states[name];
            continue;
        }

        states = states || {};
        states[name] = { en: english, km: khmer };
        attrState.set(element, states);
        touched.add(element);
        if (current !== khmer) element.setAttribute(name, khmer);
    }
}

function walk(root) {
    if (root.nodeType === 3) {
        if (root.parentElement && !skipped(root.parentElement)) translateTextNode(root);
        return;
    }
    if (root.nodeType !== 1 || skipped(root)) return;

    translateAttributes(root);

    const walker = document.createTreeWalker(root, NodeFilter.SHOW_ELEMENT | NodeFilter.SHOW_TEXT, {
        acceptNode(node) {
            if (node.nodeType === 1) {
                return skipped(node) ? NodeFilter.FILTER_REJECT : NodeFilter.FILTER_ACCEPT;
            }
            return NodeFilter.FILTER_ACCEPT;
        },
    });

    for (let node = walker.nextNode(); node; node = walker.nextNode()) {
        if (node.nodeType === 3) translateTextNode(node);
        else translateAttributes(node);
    }
}

/** Every swapped string back to the English it came from. */
function restore() {
    for (const node of touched) {
        if (node.nodeType === 3) {
            const state = textState.get(node);
            if (state && node.nodeValue === state.km) node.nodeValue = state.en;
            textState.delete(node);
        } else {
            const states = attrState.get(node) || {};
            for (const [name, state] of Object.entries(states)) {
                if (node.getAttribute(name) === state.km) node.setAttribute(name, state.en);
            }
            attrState.delete(node);
        }
    }
    touched.clear();
}

/**
 * Start following the locale. `locale` is the ref useLocale() hands out.
 */
export function installDomTranslation(locale) {
    if (typeof window === 'undefined' || typeof MutationObserver === 'undefined') return;

    let pending = new Set();
    let scheduled = false;

    const flush = () => {
        scheduled = false;
        const roots = pending;
        pending = new Set();
        observer.disconnect();
        for (const root of roots) if (root.isConnected) walk(root);
        observe();
    };

    const observer = new MutationObserver((records) => {
        for (const record of records) {
            if (record.type === 'characterData') pending.add(record.target);
            else if (record.type === 'attributes') pending.add(record.target);
            else record.addedNodes.forEach((node) => pending.add(node));
        }
        if (!scheduled && pending.size) {
            scheduled = true;
            requestAnimationFrame(flush);
        }
    });

    const observe = () =>
        observer.observe(document.body, {
            subtree: true,
            childList: true,
            characterData: true,
            attributes: true,
            attributeFilter: ATTRIBUTES,
        });

    watch(
        locale,
        (code) => {
            observer.disconnect();
            if (code === 'km') {
                walk(document.body);
                observe();
            } else {
                restore();
            }
        },
        { immediate: true },
    );
}
