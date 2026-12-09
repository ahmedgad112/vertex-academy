<script setup>
import { useLang } from '@/Composables/useLang';
import { Link } from '@inertiajs/vue3';

/**
 * Student / Instructor / Admin switch for the sign-in pages. Each role links to its own
 * sign-in route; preserve-state keeps whatever was typed in the form.
 */
defineProps({
    active: { type: String, default: null },
    large: { type: Boolean, default: false },
});

const { t } = useLang();

const ROLES = [
    { key: 'student', icon: 'M4.26 10.15A50.6 50.6 0 001.64 9.4c3-2.2 6.43-3.8 10.36-4.65 3.93.85 7.36 2.45 10.36 4.65-.89.26-1.76.5-2.62.75M4.26 10.15a50.7 50.7 0 0115.48 0M4.26 10.15v6.1M19.74 10.15v6.1M12 21v-5.6' },
    { key: 'instructor', icon: 'M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.12a7.5 7.5 0 0115 0A17.9 17.9 0 0112 21.75c-2.68 0-5.22-.58-7.5-1.63z' },
    { key: 'admin', icon: 'M9 12.75L11.25 15 15 9.75m-3-7.04A11.96 11.96 0 013.6 6 12 12 0 003 9.75c0 5.59 3.82 10.29 9 11.62 5.18-1.33 9-6.03 9-11.62 0-1.31-.21-2.57-.6-3.75h-.15c-3.2 0-6.1-1.25-8.25-3.29z' },
];
</script>

<template>
    <!-- Large cards (the "choose your portal" page) -->
    <div v-if="large" class="space-y-3">
        <Link
            v-for="role in ROLES"
            :key="role.key"
            :href="route(`${role.key}.login`)"
            class="group flex items-center gap-4 rounded-2xl border border-vx-line/30 bg-vx-surface/60 p-4 transition duration-200 hover:-translate-y-0.5 hover:border-vx-accent/50 hover:bg-vx-elevated hover:shadow-lg sm:p-5"
        >
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-vx-primary text-vx-primary-ink transition group-hover:scale-105">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" :d="role.icon" /></svg>
            </span>
            <span class="min-w-0 flex-1">
                <span class="block font-display text-xl font-semibold text-vx-ink">{{ t(`auth.role.${role.key}`) }}</span>
                <span class="mt-0.5 block text-sm leading-relaxed text-vx-muted">{{ t(`auth.role.${role.key}_desc`) }}</span>
            </span>
            <span aria-hidden="true" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-vx-line/40 text-vx-muted transition group-hover:border-vx-accent group-hover:bg-vx-accent group-hover:text-white rtl:rotate-180">→</span>
        </Link>
    </div>

    <!-- Compact segmented switch (on each sign-in form) -->
    <div v-else role="tablist" class="grid grid-cols-3 gap-1 rounded-2xl border border-vx-line/30 bg-vx-surface/70 p-1">
        <Link
            v-for="role in ROLES"
            :key="role.key"
            :href="route(`${role.key}.login`)"
            role="tab"
            :aria-selected="active === role.key"
            preserve-state
            replace
            class="flex flex-col items-center gap-1 rounded-xl px-2 py-2.5 text-xs font-semibold transition sm:flex-row sm:justify-center sm:gap-2 sm:text-sm"
            :class="active === role.key ? 'bg-vx-primary text-vx-primary-ink shadow-md' : 'text-vx-muted hover:bg-vx-elevated hover:text-vx-ink'"
        >
            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" :d="role.icon" /></svg>
            {{ t(`auth.role.${role.key}`) }}
        </Link>
    </div>
</template>
