<script setup>
import AppButton from '@/Components/AppButton.vue';
import MarketingLayout from '@/Layouts/MarketingLayout.vue';
import { useLang } from '@/Composables/useLang';
import { Head } from '@inertiajs/vue3';

defineProps({
    graduate: Object,
    canLogin: Boolean,
    canRegister: Boolean,
});

const { t } = useLang();
</script>

<template>
    <Head :title="graduate.name">
        <meta name="robots" content="noindex, nofollow" />
    </Head>

    <MarketingLayout :can-login="canLogin" :can-register="canRegister">
        <section class="vx-grid-bg border-b border-vx-line/20 py-16 sm:py-20">
            <div class="section-shell max-w-4xl">
                <AppButton :href="route('graduates.index')" variant="outline" size="sm">
                    {{ t('graduates.back') }}
                </AppButton>

                <div class="mt-10">
                    <p class="eyebrow">{{ t('graduates.profile_eyebrow') }}</p>
                    <h1 class="mt-2 font-display text-4xl font-medium tracking-tight text-vx-ink sm:text-5xl">
                        {{ graduate.name }}
                    </h1>
                </div>
            </div>
        </section>
    </MarketingLayout>
</template>
