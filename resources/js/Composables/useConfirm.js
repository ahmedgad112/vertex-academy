import { reactive } from 'vue';

/**
 * One in-site confirmation dialog for the whole app (shown by ConfirmDialog in PortalLayout),
 * used instead of the browser's own confirm() box.
 */
export const confirmState = reactive({
    open: false,
    title: '',
    message: '',
    confirmLabel: '',
    tone: 'danger',
    hideCancel: false,
    resolve: null,
});

/**
 * Ask the user to confirm. Resolves true when they confirm, false when they cancel.
 *
 * @param {string} message
 * @param {{ title?: string, confirmLabel?: string, tone?: 'danger'|'primary'|'warning', hideCancel?: boolean }} [options]
 * @returns {Promise<boolean>}
 */
export function askConfirm(message, options = {}) {
    confirmState.resolve?.(false);

    return new Promise((resolve) => {
        Object.assign(confirmState, {
            open: true,
            message,
            title: options.title ?? '',
            confirmLabel: options.confirmLabel ?? '',
            tone: options.tone ?? 'danger',
            hideCancel: options.hideCancel ?? false,
            resolve,
        });
    });
}

export function answerConfirm(answer) {
    const resolve = confirmState.resolve;
    confirmState.open = false;
    confirmState.resolve = null;
    resolve?.(answer);
}
