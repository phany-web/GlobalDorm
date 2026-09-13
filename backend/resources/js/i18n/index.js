import { ref } from 'vue';
import en from './en';
import km from './km';

const messages = { en, km };

const STORAGE_KEY = 'dormpay_locale';

export const LOCALES = [
  { value: 'en', label: 'English', short: 'EN' },
  { value: 'km', label: 'khmer', short: 'KH' },
];

function initialLocale() {
  try {
    const saved = localStorage.getItem(STORAGE_KEY);
    if (saved && messages[saved]) return saved;
  } catch (e) {
    /* storage unavailable */
  }
  // fall back to the browser language
  return String(navigator.language || 'en').toLowerCase().startsWith('km') ? 'km' : 'en';
}

export const locale = ref(initialLocale());

function lookup(dict, key) {
  return key
    .split('.')
    .reduce((acc, part) => (acc === null || acc === undefined ? undefined : acc[part]), dict);
}

/**
 * Translate a key such as `nav.students`.
 * Falls back to English, then to `fallback`, then to the key itself.
 */
export function t(key, fallback) {
  // Reading the ref registers a dependency, so templates re-render on switch.
  const current = locale.value;

  const value = lookup(messages[current], key);
  if (value !== undefined && value !== null) return value;

  const english = lookup(messages.en, key);
  if (english !== undefined && english !== null) return english;

  return fallback === undefined ? key : fallback;
}

export function setLocale(value) {
  if (!messages[value]) return;
  locale.value = value;
  try {
    localStorage.setItem(STORAGE_KEY, value);
  } catch (e) {
    /* storage unavailable */
  }
  document.documentElement.setAttribute('lang', value);
}

export function useI18n() {
  return { locale, locales: LOCALES, t, setLocale };
}

export default {
  install(app) {
    // Global $t - lets any template write {{ $t('nav.students') }}
    app.config.globalProperties.$t = t;
    app.config.globalProperties.$setLocale = setLocale;
    app.config.globalProperties.$locale = locale;
    setLocale(locale.value);
  },
};
