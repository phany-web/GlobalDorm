import { STORAGE } from '~/utils/constants';
import en from '~/i18n/en.js';
import km from '~/i18n/km.js';

/*
|--------------------------------------------------------------------------
| Khmer / English
|--------------------------------------------------------------------------
| The console is read in two languages: English, and Khmer for the office
| staff who use it every day. The choice is the visitor's own - remembered in
| localStorage under the same kind of key as the theme and the currency, so it
| survives a reload and a sign-out - and it is applied to <html lang>, which is
| what app.css was already waiting for: `:lang(km) body` gives Khmer the extra
| line height it needs, and the browser picks the right font fallback and the
| right spelling dictionary for the language it is actually reading.
|
| `t('system.tabs.users')` walks the dotted key into i18n/en.js or i18n/km.js
| and comes back with the sentence. A key that has not been translated yet
| falls through to English, and a key that exists nowhere comes back as the key
| itself rather than as an empty screen - a missing translation should look odd
| in one place, not blank a page.
|
| {placeholders} are substituted from the second argument:
|
|   t('system.tabs.threats', { count: 3 })   ->  '3 THREATS' / '3 គ្រោះថ្នាក់'
|
| scripts/check-i18n.mjs (npm run check:i18n) refuses to ship a km.js whose
| keys, placeholders or characters have drifted from en.js.
*/
const MESSAGES = { en, km };

/** What the switch offers, in the order it offers it. */
export const LOCALES = [
    { code: 'en', short: 'EN', name: 'English' },
    { code: 'km', short: 'ខ្មែរ', name: 'Khmer' },
];

function readStoredLocale() {
    if (!import.meta.client) return 'en';

    try {
        const saved = localStorage.getItem(STORAGE.locale);

        return MESSAGES[saved] ? saved : 'en';
    } catch (error) {
        return 'en';
    }
}

/** `system.tabs.users` -> the string under system > tabs > users. */
function lookup(messages, key) {
    return key.split('.').reduce((node, part) => (node && typeof node === 'object' ? node[part] : undefined), messages);
}

export function useLocale() {
    const locale = useState('dormpay-locale', readStoredLocale);

    const messages = computed(() => MESSAGES[locale.value] || en);

    /**
     * A sentence in the visitor's language. Reading `messages` here is what
     * makes every `{{ t('…') }}` on screen re-render when the switch is used.
     */
    function t(key, params) {
        const message = lookup(messages.value, key) ?? lookup(en, key);
        if (typeof message !== 'string') return key;
        if (!params) return message;

        return message.replace(/\{(\w+)\}/g, (match, name) => (name in params ? String(params[name]) : match));
    }

    function apply() {
        if (!import.meta.client) return;

        document.documentElement.lang = locale.value;
    }

    function setLocale(next) {
        if (!MESSAGES[next]) return;

        locale.value = next;

        try {
            localStorage.setItem(STORAGE.locale, next);
        } catch (error) {
            /* storage unavailable */
        }

        apply();
    }

    /** EN <-> ខ្មែរ, for the one-button switch. */
    function toggle() {
        setLocale(locale.value === 'km' ? 'en' : 'km');
    }

    return { locale, locales: LOCALES, messages, t, setLocale, toggle, apply };
}
