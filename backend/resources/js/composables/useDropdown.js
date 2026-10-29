/*
|--------------------------------------------------------------------------
| The behaviour behind a small popover menu
|--------------------------------------------------------------------------
| AppThemeSelect (light / dark / system) and AppLocaleSwitch (English / Khmer)
| are the same control with different contents: a button that opens a short
| list of rows, one of which is the one in force, and that answers a keyboard
| and shuts itself when the focus goes elsewhere.
|
| The templates differ - an icon button against a flag and a word - so the
| markup stays in the two components and only the behaviour lives here. Both
| use the pattern AppUserMenu already used: focusout on the wrapper and real
| focus on the rows, so nothing has to listen on document and nothing has to
| guess where a click landed.
|
| The rows are found by role, not by ref, because they are written in the
| component's own template - a v-for of buttons that the component decides.
*/
export function useDropdown() {
    const open = ref(false);
    const triggerRef = ref(null);
    const panelRef = ref(null);

    /** Tabbing past the last row closes the menu, the way the user menu does. */
    function onFocusOut(event) {
        if (!event.currentTarget.contains(event.relatedTarget)) open.value = false;
    }

    function close(refocus = false) {
        open.value = false;

        if (refocus) triggerRef.value?.focus();
    }

    const rows = () => [...(panelRef.value?.querySelectorAll('[role="option"]') || [])];

    function focusRow(index) {
        const list = rows();
        if (!list.length) return;

        list[index < 0 ? list.length - 1 : index % list.length]?.focus();
    }

    /** Up / Down walk the rows without closing the menu. */
    function moveFocus(step) {
        const list = rows();
        if (!list.length) return;

        const at = list.indexOf(document.activeElement);
        if (at < 0) return focusRow(step > 0 ? 0 : -1);

        return focusRow(at + step);
    }

    /** Opened from the keyboard: land on the row in force, so Enter re-picks it. */
    async function openAt(step) {
        open.value = true;
        await nextTick();

        const list = rows();
        const chosen = list.findIndex((row) => row.getAttribute('aria-selected') === 'true');

        (list[chosen] || list[step > 0 ? 0 : list.length - 1])?.focus();
    }

    return { open, triggerRef, panelRef, onFocusOut, close, focusRow, moveFocus, openAt };
}
