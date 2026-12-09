<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { useLang } from '@/Composables/useLang';
import { Head } from '@inertiajs/vue3';

defineProps({
    student: Object,
    count: Number,
    certificates: Array,
});

const { t } = useLang();
</script>

<template>
    <Head :title="t('public.certificates.title')">
        <meta name="robots" content="noindex, nofollow" />
    </Head>

    <GuestLayout wide>
        <p class="vx-mono-label">{{ t('public.certificates.title') }}</p>
        <h1 class="mt-3 font-display text-3xl font-semibold text-vx-ink">{{ student.name }}</h1>

        <div class="mt-6 border border-vx-line/30 px-5 py-4">
            <p class="vx-mono-label">{{ t('public.certificates.count') }}</p>
            <p class="mt-1 font-display text-5xl font-semibold text-vx-ink" data-testid="certificate-count">{{ count }}</p>
        </div>

        <p v-if="!certificates.length" class="mt-6 text-sm text-vx-ink/70">{{ t('public.certificates.none') }}</p>

        <ul v-else class="mt-6 divide-y divide-vx-line/30">
            <li v-for="certificate in certificates" :key="certificate.id" class="py-4">
                <p class="font-semibold text-vx-ink">{{ certificate.course || '—' }}</p>
                <p class="mt-1 text-sm text-vx-ink/70">
                    {{ t('public.certificates.serial') }}:
                    <span class="font-mono">{{ certificate.serial }}</span>
                </p>
                <p class="text-sm text-vx-ink/70">{{ t('public.certificates.issued') }}: {{ certificate.issued_at }}</p>
            </li>
        </ul>
    </GuestLayout>
</template>
