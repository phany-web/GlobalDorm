import { STORAGE } from '~/utils/constants';

/*
|--------------------------------------------------------------------------
| Light / dark / system
|--------------------------------------------------------------------------
| The chosen mode is kept in localStorage under the same key the inline script
| in nuxt.config.ts reads, so the class is already on <html> by the time the
| first pixel is painted - no white flash for a dark-mode visitor.
|
| `system` follows the operating system and keeps following it: the media query
| listener below re-applies the theme when the visitor's machine switches.
*/
const MODES = ['light', 'dark', 'system'];

function readStoredMode() {
    if (!import.meta.client) return 'system';
    try {
        const saved = localStorage.getItem(STORAGE.theme);
        return MODES.includes(saved) ? saved : 'system';
    } catch (error) {
        return 'system';
    }
}

export function useTheme() {
    const mode = useState('dormpay-theme-mode', readStoredMode);
    const systemPrefersDark = useState('dormpay-theme-system-dark', () => false);

    const isDark = computed(
        () => mode.value === 'dark' || (mode.value === 'system' && systemPrefersDark.value),
    );

    function apply() {
        if (!import.meta.client) return;
        const root = document.documentElement;
        root.classList.toggle('dark', isDark.value);
        root.style.colorScheme = isDark.value ? 'dark' : 'light';
    }

    function setMode(next) {
        if (!MODES.includes(next)) return;
        mode.value = next;
        try {
            localStorage.setItem(STORAGE.theme, next);
        } catch (error) {
            /* storage unavailable */
        }
        apply();
    }

    /** light -> dark -> system -> light ... */
    function cycle() {
        setMode(MODES[(MODES.indexOf(mode.value) + 1) % MODES.length]);
    }

    /** light <-> dark, whichever of the two is showing now. */
    function toggle() {
        setMode(isDark.value ? 'light' : 'dark');
    }

    // Start following the operating system, and keep following it.
    function watchSystem() {
        if (!import.meta.client || typeof window.matchMedia !== 'function') return;
        const media = window.matchMedia('(prefers-color-scheme: dark)');
        systemPrefersDark.value = media.matches;
        apply();
        media.addEventListener('change', (event) => {
            systemPrefersDark.value = event.matches;
            apply();
        });
    }

    return { mode, isDark, modes: MODES, setMode, toggle, cycle, apply, watchSystem };
}
