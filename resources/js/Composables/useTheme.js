import { computed, ref } from 'vue';

const STORAGE_KEY = 'vertex-theme';

const systemDark = () =>
    typeof window !== 'undefined' && window.matchMedia('(prefers-color-scheme: dark)').matches;

const resolveTheme = (nextPreference) => {
    if (nextPreference === 'auto') {
        return systemDark() ? 'dark' : 'light';
    }

    return nextPreference === 'light' ? 'light' : 'dark';
};

const readInitialPreference = () => {
    if (typeof document === 'undefined') {
        return 'dark';
    }

    try {
        const stored = localStorage.getItem(STORAGE_KEY);

        if (stored === 'light' || stored === 'dark' || stored === 'auto') {
            return stored;
        }
    } catch (error) {
        // Storage can be unavailable (private mode).
    }

    return document.documentElement.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
};

const preference = ref(readInitialPreference());
const theme = ref(resolveTheme(preference.value));

const applyResolvedTheme = (nextTheme) => {
    theme.value = nextTheme;

    if (typeof document !== 'undefined') {
        document.documentElement.setAttribute('data-theme', nextTheme);
    }
};

const applyPreference = (nextPreference) => {
    preference.value = nextPreference;

    try {
        localStorage.setItem(STORAGE_KEY, nextPreference);
    } catch (error) {
        // Storage can be unavailable (private mode); the choice just won't persist.
    }

    applyResolvedTheme(resolveTheme(nextPreference));
};

if (typeof window !== 'undefined') {
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
        if (preference.value === 'auto') {
            applyResolvedTheme(resolveTheme('auto'));
        }
    });
}

export function useTheme() {
    const isDark = computed(() => theme.value === 'dark');

    const setPreference = (next) => {
        if (!['light', 'dark', 'auto'].includes(next)) {
            return;
        }

        applyPreference(next);
    };

    const toggleTheme = () => setPreference(isDark.value ? 'light' : 'dark');

    return {
        theme,
        preference,
        isDark,
        setPreference,
        toggleTheme,
        applyTheme: setPreference,
    };
}
