<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { useLang } from '@/Composables/useLang';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    status: {
        type: String,
    },
});

const { t } = useLang();

const portals = ['student', 'instructor'];
</script>

<template>
    <GuestLayout>
        <Head :title="t('auth.chooser.title')" />

        <div class="mb-6">
            <p class="vx-mono-label">{{ t('auth.chooser.eyebrow') }}</p>
            <h1 class="mt-2 font-display text-3xl font-semibold text-vx-ink">{{ t('auth.chooser.heading') }}</h1>
            <p class="mt-2 text-base text-vx-muted">{{ t('auth.chooser.lead') }}</p>
        </div>

        <div v-if="status" class="mb-4 text-sm font-medium text-vx-accent">
            {{ status }}
        </div>

        <div class="space-y-3">
            <Link
                v-for="portal in portals"
                :key="portal"
                :href="route(`${portal}.login`)"
                class="vx-card vx-card-hover block border-vx-line/40 p-6"
            >
                <p class="font-display text-2xl font-semibold text-vx-ink">{{ t(`portal.${portal}`) }}</p>
                <p class="mt-2 text-base leading-relaxed text-vx-muted">{{ t(`auth.chooser.${portal}`) }}</p>
                <p class="mt-4 text-sm font-semibold text-vx-accent">
                    {{ t('auth.chooser.continue') }}
                    <span aria-hidden="true" class="inline-block rtl:rotate-180">→</span>
                </p>
            </Link>
        </div>

        <div class="mt-6 border-t border-vx-line/30 pt-6">
            <Link :href="route('admin.login')" class="vx-btn vx-btn-outline w-full">
                {{ t('auth.chooser.staff') }}
                <span aria-hidden="true" class="inline-block rtl:rotate-180">→</span>
            </Link>
        </div>
    </GuestLayout>
</template>
