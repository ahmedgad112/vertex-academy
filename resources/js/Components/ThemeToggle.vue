<script setup>
import { useLang } from '@/Composables/useLang';
import { useTheme } from '@/Composables/useTheme';

const { t } = useLang();
const { isDark, toggleTheme } = useTheme();
</script>

<template>
    <button
        type="button"
        class="inline-flex h-9 w-9 items-center justify-center rounded-md border border-vx-line/30 text-vx-accent transition hover:border-vx-accent hover:bg-vx-accent/10"
        :aria-label="isDark ? t('nav.theme.switch_light') : t('nav.theme.switch_dark')"
        @click="toggleTheme"
    >
        <svg v-if="isDark" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <circle cx="12" cy="12" r="4" stroke-width="1.7" />
            <path
                stroke-width="1.7"
                stroke-linecap="round"
                d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"
            />
        </svg>
        <svg v-else class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-width="1.7" stroke-linejoin="round" d="M21 12.8A9 9 0 1111.2 3a7 7 0 009.8 9.8z" />
        </svg>
    </button>
</template>
