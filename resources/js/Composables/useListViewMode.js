import { ref, watch } from 'vue';

/**
 * Cards/table view preference, persisted per page key in localStorage.
 *
 * @param {string} storageKey Unique key, e.g. "admin.users"
 * @param {'cards'|'table'} [defaultMode='cards']
 */
export function useListViewMode(storageKey, defaultMode = 'cards') {
    const key = `vx.listView.${storageKey}`;

    const read = () => {
        try {
            const stored = localStorage.getItem(key);

            if (stored === 'cards' || stored === 'table') {
                return stored;
            }
        } catch {
            // Ignore private-mode / unavailable storage.
        }

        return defaultMode;
    };

    const viewMode = ref(read());

    watch(viewMode, (mode) => {
        try {
            localStorage.setItem(key, mode);
        } catch {
            // Ignore write failures.
        }
    });

    const isCards = () => viewMode.value === 'cards';
    const isTable = () => viewMode.value === 'table';

    return {
        viewMode,
        isCards,
        isTable,
    };
}
