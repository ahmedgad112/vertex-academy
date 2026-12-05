<script setup>
import MarketingLayout from '@/Layouts/MarketingLayout.vue';
import { useLang } from '@/Composables/useLang';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    courseGroups: { type: Array, default: () => [] },
    canLogin: Boolean,
    canRegister: Boolean,
});

const { t } = useLang();
</script>

<template>
    <Head :title="t('graduates.title')" />

    <MarketingLayout :can-login="canLogin" :can-register="canRegister">
        <section class="vx-grid-bg border-b border-vx-line/20 py-16 sm:py-20">
            <div class="section-shell">
                <p class="eyebrow">{{ t('graduates.eyebrow') }}</p>
                <h1 class="mt-4 max-w-4xl font-display text-4xl font-medium tracking-tight text-vx-ink sm:text-6xl">
                    {{ t('graduates.title') }}
                </h1>
                <p class="mt-5 max-w-2xl body-copy">{{ t('graduates.lead') }}</p>
            </div>
        </section>

        <section class="py-16 sm:py-20">
            <div class="section-shell">
                <p
                    v-if="!courseGroups.length"
                    class="vx-card p-8 text-sm text-vx-muted"
                >
                    {{ t('graduates.empty') }}
                </p>

                <div v-else class="space-y-16">
                    <section v-for="group in courseGroups" :key="group.course_id">
                        <div class="flex flex-wrap items-baseline justify-between gap-2 border-b border-vx-line/20 pb-3">
                            <div>
                                <p class="eyebrow">{{ t('graduates.course_section_eyebrow') }}</p>
                                <h2 class="mt-2 font-display text-2xl font-semibold text-vx-ink sm:text-3xl">
                                    {{ group.course_title }}
                                </h2>
                            </div>
                            <p class="text-xs uppercase tracking-[0.12em] text-vx-muted rtl:tracking-normal">
                                {{ t('graduates.course_count', { count: group.graduates.length }) }}
                            </p>
                        </div>

                        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                            <Link
                                v-for="graduate in group.graduates"
                                :key="graduate.token"
                                :href="graduate.profile_url"
                                class="vx-card vx-card-hover flex flex-col items-center p-5 text-center"
                            >
                                <div class="h-24 w-24 overflow-hidden rounded-full ring-1 ring-vx-line/30">
                                    <img
                                        v-if="graduate.photo_url"
                                        :src="graduate.photo_url"
                                        :alt="graduate.name"
                                        class="h-full w-full object-cover"
                                    />
                                    <div
                                        v-else
                                        class="flex h-full w-full items-center justify-center bg-vx-elevated font-display text-2xl text-vx-muted"
                                        aria-hidden="true"
                                    >
                                        {{ graduate.name.charAt(0) }}
                                    </div>
                                </div>
                                <p class="mt-3 font-display text-lg font-semibold text-vx-ink">
                                    {{ graduate.name }}
                                </p>
                                <p v-if="graduate.affiliation" class="mt-1 text-sm text-vx-muted">
                                    {{ graduate.affiliation }}
                                </p>
                                <p v-else class="mt-1 text-sm text-vx-muted">
                                    {{ t('graduates.no_affiliation') }}
                                </p>
                            </Link>
                        </div>
                    </section>
                </div>
            </div>
        </section>
    </MarketingLayout>
</template>
