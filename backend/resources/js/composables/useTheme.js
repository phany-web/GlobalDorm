import { computed, ref } from 'vue';

/**
 * Dark / light / system theme.
 *
 * Adds (or removes) the `dark` class on <html>; Tailwind is configured for
 * class based dark mode in resources/css/app.css.
 */

const STORAGE_KEY = 'dormpay_theme';
const MODES = ['light', 'dark', 'system'];

function storedTheme() {
  try {
    const saved = localStorage.getItem(STORAGE_KEY);
    return MODES.includes(saved) ? saved : 'system';
  } catch (e) {
    return 'system';
  }
}

export const theme = ref(storedTheme());

const media = window.matchMedia('(prefers-color-scheme: dark)');
const systemPrefersDark = ref(media.matches);

media.addEventListener('change', (event) => {
  systemPrefersDark.value = event.matches;
  applyTheme();
});

export const isDark = computed(
  () => theme.value === 'dark' || (theme.value === 'system' && systemPrefersDark.value)
);

function applyTheme() {
  document.documentElement.classList.toggle('dark', isDark.value);
}

export function setTheme(mode) {
  if (!MODES.includes(mode)) return;
  theme.value = mode;
  try {
    localStorage.setItem(STORAGE_KEY, mode);
  } catch (e) {
    /* storage unavailable */
  }
  applyTheme();
}

export function toggleTheme() {
  setTheme(isDark.value ? 'light' : 'dark');
}

/** light -> dark -> system -> light ... */
export function cycleTheme() {
  const order = ['light', 'dark', 'system'];
  setTheme(order[(order.indexOf(theme.value) + 1) % order.length]);
}

export function useTheme() {
  return { theme, isDark, setTheme, toggleTheme, cycleTheme, modes: MODES };
}

// Apply as soon as this module is loaded.
applyTheme();
