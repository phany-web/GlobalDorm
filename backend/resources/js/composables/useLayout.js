/*
|--------------------------------------------------------------------------
| The dashboard's furniture
|--------------------------------------------------------------------------
| Which panel is open: the sidebar drawer on a phone, the command palette on
| a desktop. The top bar opens them, the sidebar and the palette close them,
| and both watch the route so a page change tidies up after itself.
|
| `useState` (not a plain ref) so the state belongs to the request: two
| visitors never share one drawer.
|
| `sidebarCollapsed` - desktop-only toggle that shrinks the sidebar to icon-
| only mode. Persisted in localStorage so the preference survives refreshes.
*/
export function useLayout() {
    const sidebarOpen = useState('dormpay-sidebar-open', () => false);
    const paletteOpen = useState('dormpay-palette-open', () => false);

    // Desktop collapse - persisted in localStorage
    const sidebarCollapsed = useState('dormpay-sidebar-collapsed', () => {
        if (typeof window !== 'undefined') {
            return localStorage.getItem('dormpay_sidebar_collapsed') === 'true';
        }
        return false;
    });

    function openSidebar() {
        sidebarOpen.value = true;
    }

    function closeSidebar() {
        sidebarOpen.value = false;
    }

    function toggleSidebar() {
        sidebarOpen.value = !sidebarOpen.value;
    }

    function toggleCollapsed() {
        sidebarCollapsed.value = !sidebarCollapsed.value;
        if (typeof window !== 'undefined') {
            localStorage.setItem('dormpay_sidebar_collapsed', sidebarCollapsed.value);
        }
    }

    function openPalette() {
        paletteOpen.value = true;
        sidebarOpen.value = false;
    }

    function closePalette() {
        paletteOpen.value = false;
    }

    function togglePalette() {
        paletteOpen.value = !paletteOpen.value;
    }

    /** Close everything: called on every navigation. */
    function closeAll() {
        sidebarOpen.value = false;
        paletteOpen.value = false;
    }

    return {
        sidebarOpen,
        paletteOpen,
        sidebarCollapsed,
        openSidebar,
        closeSidebar,
        toggleSidebar,
        toggleCollapsed,
        openPalette,
        closePalette,
        togglePalette,
        closeAll,
    };
}
