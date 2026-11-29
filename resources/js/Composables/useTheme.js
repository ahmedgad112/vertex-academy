import { computed, ref } from 'vue';

const STORAGE_KEY = 'vertex-theme';

const readInitialTheme = () => {
    if (typeof document === 'undefined') {
        return 'dark';
    }

    return document.documentElement.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
};

const theme = ref(readInitialTheme());

export function useTheme() {
    const isDark = computed(() => theme.value === 'dark');

    const applyTheme = (next) => {
        theme.value = next;
        document.documentElement.setAttribute('data-theme', next);

        try {
            localStorage.setItem(STORAGE_KEY, next);
        } catch (error) {
            // Storage can be unavailable (private mode); the choice just won't persist.
        }
    };

    const toggleTheme = () => applyTheme(isDark.value ? 'light' : 'dark');

    return { theme, isDark, toggleTheme };
}
