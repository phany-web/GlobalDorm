import { useState } from '~/composables/useNuxtCompat';
import { apiErrorMessage } from '~/composables/useApi';

/*
|--------------------------------------------------------------------------
| Toasts
|--------------------------------------------------------------------------
| A small, quiet stack of messages in the top-right corner of the screen:
| something was saved, something failed, something is worth knowing.
| Automatically dismisses after 2 seconds (2000ms).
*/
let nextId = 0;

export function useToast() {
    const items = useState('dormpay-toasts', () => []);

    /** Remove one toast by id. */
    function dismiss(id) {
        items.value = items.value.filter((item) => item.id !== id);
    }

    /**
     * Show a toast. Automatically closes after 2 seconds (2000ms) by default.
     */
    function push(toast) {
        const id = ++nextId;
        const timeout = toast.timeout ?? 2000;
        const item = {
            id,
            title: String(toast.title ?? ''),
            message: toast.message ?? '',
            type: toast.type ?? 'info',
            timeout,
        };

        items.value = [...items.value, item];

        // Keep stack short: maximum 5 messages
        if (items.value.length > 5) items.value = items.value.slice(-5);

        // Auto dismiss after timeout (default 2 seconds)
        if (timeout > 0 && typeof window !== 'undefined') {
            setTimeout(() => {
                dismiss(id);
            }, timeout);
        }

        return id;
    }

    return {
        items,
        push,
        dismiss,
        dismissAll: () => {
            items.value = [];
        },
        success: (title, message, options) =>
            push({ ...options, title, message, type: 'success', timeout: options?.timeout ?? 2000 }),
        error: (title, message, options) =>
            push({ ...options, title, message, type: 'error', timeout: options?.timeout ?? 2000 }),
        info: (title, message, options) =>
            push({ ...options, title, message, type: 'info', timeout: options?.timeout ?? 2000 }),
        warning: (title, message, options) =>
            push({ ...options, title, message, type: 'warning', timeout: options?.timeout ?? 2000 }),
        /** Report a failed request in one line. */
        fromError: (error, title = 'That did not work') =>
            push({ title, message: apiErrorMessage(error), type: 'error', timeout: 2000 }),
    };
}
