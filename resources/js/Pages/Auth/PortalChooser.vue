<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { useLang } from '@/Composables/useLang';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    status: {
        type: String,
    },
    canRegister: {
        type: Boolean,
        default: false,
    },
});

const { t } = useLang();

const portals = [
    { key: 'student', mark: 'S' },
    { key: 'instructor', mark: 'I' },
];
</script>

<template>
    <GuestLayout>
        <Head :title="t('auth.chooser.title')" />

        <div class="space-y-2">
            <p class="vx-mono-label">{{ t('auth.chooser.eyebrow') }}</p>
            <h1 class="font-display text-2xl font-semibold leading-tight text-vx-ink sm:text-3xl">
                {{ t('auth.chooser.heading') }}
            </h1>
            <p class="max-w-md text-sm leading-relaxed text-vx-muted sm:text-base">
                {{ t('auth.chooser.lead') }}
            </p>
        </div>

        <div
            v-if="status"
            class="mt-5 rounded-lg border border-vx-accent/25 bg-vx-accent/10 px-3.5 py-2.5 text-sm font-medium text-vx-accent"
        >
            {{ status }}
        </div>

        <div class="mt-7 space-y-3">
            <Link
                v-for="portal in portals"
                :key="portal.key"
                :href="route(`${portal.key}.login`)"
                class="group flex items-start gap-4 rounded-xl border border-vx-line/30 bg-vx-bg/40 p-4 transition duration-200 hover:border-vx-accent/40 hover:bg-vx-elevated sm:p-5"
            >
                <span
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-vx-accent/12 font-display text-lg font-semibold text-vx-accent ring-1 ring-vx-accent/20"
                >
                    {{ portal.mark }}
                </span>
                <div class="min-w-0 flex-1">
                    <p class="font-display text-xl font-semibold text-vx-ink">
                        {{ t(`portal.${portal.key}`) }}
                    </p>
                    <p class="mt-1 text-sm leading-relaxed text-vx-muted">
                        {{ t(`auth.chooser.${portal.key}`) }}
                    </p>
                    <p
                        class="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold text-vx-accent transition group-hover:gap-2"
                    >
                        {{ t('auth.chooser.continue') }}
                        <span aria-hidden="true" class="inline-block transition group-hover:translate-x-0.5 rtl:rotate-180 rtl:group-hover:-translate-x-0.5">
                            →
                        </span>
                    </p>
                </div>
            </Link>
        </div>

        <div
            v-if="canRegister"
            class="mt-6 flex flex-col items-stretch gap-3 rounded-xl border border-vx-line/25 bg-vx-surface/70 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5"
        >
            <p class="text-sm text-vx-muted">{{ t('auth.login.no_account') }}</p>
            <Link :href="route('register')" class="vx-btn vx-btn-sm vx-btn-primary shrink-0">
                {{ t('auth.login.enroll') }}
            </Link>
        </div>

        <div class="mt-6 border-t border-vx-line/25 pt-5">
            <Link
                :href="route('admin.login')"
                class="vx-btn vx-btn-outline w-full text-vx-muted hover:text-vx-ink"
            >
                {{ t('auth.chooser.staff') }}
                <span aria-hidden="true" class="inline-block rtl:rotate-180">→</span>
            </Link>
        </div>
    </GuestLayout>
</template>
