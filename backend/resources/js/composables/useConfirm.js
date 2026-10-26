/*
|--------------------------------------------------------------------------
| Confirmations
|--------------------------------------------------------------------------
| One dialog, asked for from anywhere, answered with a promise:
|
|   const confirmed = await useConfirm().ask({
|       title: 'Delete this invoice?',
|       message: 'Bill 2026-0004 and its payments will be removed.',
|       confirmLabel: 'Delete',
|       tone: 'danger',
|   });
|   if (!confirmed) return;
|
| The dialog itself (AppConfirmDialog) is mounted once per layout and reads
| this state, so a page never has to carry its own copy of the markup.
*/
export function useConfirm() {
    const state = useState('dormpay-confirm', () => ({
        open: false,
        title: '',
        message: '',
        confirmLabel: 'Confirm',
        cancelLabel: 'Cancel',
        tone: 'primary',
        resolve: null,
    }));

    function ask(options = {}) {
        return new Promise((resolve) => {
            // A second ask while one is open replaces it: the first is answered
            // "no" rather than being left hanging.
            if (typeof state.value.resolve === 'function') state.value.resolve(false);

            state.value = {
                open: true,
                title: options.title ?? 'Are you sure?',
                message: options.message ?? '',
                confirmLabel: options.confirmLabel ?? options.confirmText ?? 'Confirm',
                cancelLabel: options.cancelLabel ?? options.cancelText ?? 'Cancel',
                tone: (options.tone === 'danger' || options.danger === true) ? 'danger' : 'primary',
                resolve,
            };
        });
    }

    /** The dialog calls this with true (confirmed) or false (cancelled). */
    function answer(confirmed) {
        const resolve = state.value.resolve;
        state.value = { ...state.value, open: false, resolve: null };
        if (typeof resolve === 'function') resolve(confirmed);
    }

    function confirmCallable(options = {}) {
        return ask(options);
    }
    confirmCallable.state = state;
    confirmCallable.ask = ask;
    confirmCallable.answer = answer;

    return confirmCallable;
}
