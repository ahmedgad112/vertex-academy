<script setup>
import { useLang } from '@/Composables/useLang';
import { useTheme } from '@/Composables/useTheme';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const { t, locale, locales, setLocale } = useLang();
const { preference, setPreference } = useTheme();

const languageOptions = computed(() =>
    (locales.value || []).map((item) => ({
        code: item.code,
        label:
            item.code === 'en'
                ? t('nav.lang.english')
                : item.code === 'ar'
                  ? t('nav.lang.arabic')
                  : item.native_label || item.label || item.code,
    })),
);

const appearanceOptions = [
    {
        value: 'light',
        labelKey: 'nav.theme.light',
        icon: 'M12 2.5v1.5M12 20v1.5M4.9 4.9l1.1 1.1M18 18l1.1 1.1M2.5 12H4M20 12h1.5M4.9 19.1l1.1-1.1M18 6l1.1-1.1M12 7a5 5 0 100 10 5 5 0 000-10z',
    },
    {
        value: 'dark',
        labelKey: 'nav.theme.dark',
        icon: 'M17.3 13.2A7.5 7.5 0 018.8 4.7 7 7 0 1017.3 13.2z',
    },
    {
        value: 'auto',
        labelKey: 'nav.theme.auto',
        icon: 'M4 5.5A1.5 1.5 0 015.5 4h9A1.5 1.5 0 0116 5.5V12H4V5.5zM4 13.5h12V15a1.5 1.5 0 01-1.5 1.5h-9A1.5 1.5 0 014 15v-1.5zM8 17.5h4',
    },
];

const logoutIcon =
    'M3 4.25A2.25 2.25 0 015.25 2h5.5A2.25 2.25 0 0113 4.25v2a.75.75 0 01-1.5 0v-2a.75.75 0 00-.75-.75h-5.5a.75.75 0 00-.75.75v11.5c0 .414.336.75.75.75h5.5a.75.75 0 00.75-.75v-2a.75.75 0 011.5 0v2A2.25 2.25 0 0110.75 18h-5.5A2.25 2.25 0 013 15.75V4.25zm12.53 4.22a.75.75 0 010 1.06l-2.25 2.25a.75.75 0 11-1.06-1.06l.97-.97H8.75a.75.75 0 010-1.5h4.44l-.97-.97a.75.75 0 011.06-1.06l2.25 2.25z';

const segmentClass = (active) =>
    active
        ? 'bg-white text-navy shadow-sm'
        : 'text-vx-muted hover:text-vx-ink';
</script>

<template>
    <div class="space-y-2">
        <div class="flex items-center gap-2">
            <div class="flex min-w-0 flex-1 rounded-full bg-vx-elevated/70 p-1" role="group" :aria-label="t('nav.language')">
                <button
                    v-for="option in languageOptions"
                    :key="option.code"
                    type="button"
                    class="min-w-0 flex-1 truncate rounded-full px-2 py-1.5 text-xs font-semibold transition"
                    :class="segmentClass(locale === option.code)"
                    :aria-pressed="locale === option.code"
                    @click="setLocale(option.code)"
                >
                    {{ option.label }}
                </button>
            </div>

            <div class="flex shrink-0 rounded-full bg-vx-elevated/70 p-1" role="group" :aria-label="t('nav.appearance')">
                <button
                    v-for="option in appearanceOptions"
                    :key="option.value"
                    type="button"
                    class="inline-flex h-7 w-7 items-center justify-center rounded-full transition"
                    :class="segmentClass(preference === option.value)"
                    :title="t(option.labelKey)"
                    :aria-pressed="preference === option.value"
                    @click="setPreference(option.value)"
                >
                    <span class="sr-only">{{ t(option.labelKey) }}</span>
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" :d="option.icon" />
                    </svg>
                </button>
            </div>
        </div>

        <Link
            :href="route('logout')"
            method="post"
            as="button"
            class="inline-flex w-full items-center justify-center gap-2 rounded-xl px-2 py-2 text-center text-sm text-vx-muted transition hover:bg-rose-600/15 hover:text-rose-600"
        >
            <svg viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4 shrink-0" aria-hidden="true">
                <path fill-rule="evenodd" clip-rule="evenodd" :d="logoutIcon" />
            </svg>
            <span>{{ t('nav.logout') }}</span>
        </Link>
    </div>
</template>
