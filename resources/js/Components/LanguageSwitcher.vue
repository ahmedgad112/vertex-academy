<script setup>
import { computed } from 'vue';
import { useLang } from '@/Composables/useLang';

defineProps({
    solid: {
        type: Boolean,
        default: true,
    },
    compact: {
        type: Boolean,
        default: false,
    },
});

const { locale, locales, setLocale, t } = useLang();

const otherLocales = computed(() => locales.value.filter((item) => item.code !== locale.value));
</script>

<template>
    <div class="inline-flex items-center gap-1.5" :aria-label="t('nav.language')">
        <button
            v-for="option in otherLocales"
            :key="option.code"
            type="button"
            class="inline-flex h-9 items-center gap-2 rounded-md border border-vx-line/30 px-3 text-xs font-semibold text-vx-ink transition hover:border-vx-accent hover:text-vx-accent"
            :aria-label="option.native_label"
            @click="setLocale(option.code)"
        >
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="12" cy="12" r="9" stroke-width="1.6" />
                <path stroke-width="1.6" d="M3 12h18M12 3c2.5 2.7 3.8 5.7 3.8 9s-1.3 6.3-3.8 9c-2.5-2.7-3.8-5.7-3.8-9S9.5 5.7 12 3z" />
            </svg>
            <span>{{ option.native_label }}</span>
        </button>
    </div>
</template>
