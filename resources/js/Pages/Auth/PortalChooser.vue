<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import RolePicker from '@/Components/RolePicker.vue';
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

</script>

<template>
    <GuestLayout>
        <Head :title="t('auth.chooser.title')" />

        <div class="space-y-2">
            <p class="eyebrow">{{ t('auth.chooser.eyebrow') }}</p>
            <h1 class="font-display text-3xl font-semibold leading-tight text-vx-ink sm:text-4xl">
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

        <div class="mt-7">
            <RolePicker large />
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
    </GuestLayout>
</template>
