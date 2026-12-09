<script setup>
import MarketingLayout from '@/Layouts/MarketingLayout.vue';
import PageBanner from '@/Components/PageBanner.vue';
import { photo } from '@/Composables/sitePhotos';
import { useLang } from '@/Composables/useLang';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    courseGroups: { type: Array, default: () => [] },
    canLogin: Boolean,
    canRegister: Boolean,
});

const { t } = useLang();

const initials = (name) => {
    const parts = String(name || '')
        .trim()
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2);

    if (!parts.length) {
        return '?';
    }

    return parts.map((part) => part.charAt(0).toUpperCase()).join('');
};
</script>

<template>
    <Head :title="t('graduates.title')" />

    <MarketingLayout :can-login="canLogin" :can-register="canRegister">
        <!-- Hero -->
        <PageBanner :image="photo('graduates_banner')">
            <div>
                <p class="eyebrow">{{ t('graduates.eyebrow') }}</p>
                <h1 class="mt-4 max-w-4xl font-display text-4xl font-medium tracking-tight text-vx-ink sm:text-6xl">
                    {{ t('graduates.title') }}
                </h1>
                <p class="mt-5 max-w-2xl body-copy">{{ t('graduates.lead') }}</p>
            </div>
        </PageBanner>

        <!-- Graduate groups -->
        <section class="py-16 sm:py-20">
            <div class="section-shell">
                <div
                    v-if="!courseGroups.length"
                    class="vx-card px-6 py-14 text-center text-sm text-vx-muted"
                >
                    {{ t('graduates.empty') }}
                </div>

                <div v-else class="space-y-16">
                    <section v-for="group in courseGroups" :key="group.course_id">
                        <!-- Course section header -->
                        <div class="flex flex-wrap items-baseline justify-between gap-3 border-b border-vx-line/20 pb-4">
                            <div class="min-w-0">
                                <p class="eyebrow">{{ t('graduates.course_section_eyebrow') }}</p>
                                <h2 class="mt-2 font-display text-2xl font-semibold text-vx-ink sm:text-3xl">
                                    {{ group.course_title }}
                                </h2>
                            </div>
                            <span class="inline-flex items-center rounded-full bg-vx-elevated px-3 py-1 text-xs font-semibold uppercase tracking-[0.12em] text-vx-muted rtl:tracking-normal">
                                {{ t('graduates.course_count', { count: group.graduates.length }) }}
                            </span>
                        </div>

                        <!-- Graduate cards -->
                        <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                            <Link
                                v-for="graduate in group.graduates"
                                :key="graduate.token"
                                :href="graduate.profile_url"
                                class="vx-card vx-card-hover flex flex-col items-center p-6 text-center"
                            >
                                <!-- Avatar -->
                                <div class="h-20 w-20 overflow-hidden rounded-full ring-2 ring-vx-line/30">
                                    <img
                                        v-if="graduate.photo_url"
                                        :src="graduate.photo_url"
                                        :alt="graduate.name"
                                        class="h-full w-full object-cover"
                                    />
                                    <div
                                        v-else
                                        class="flex h-full w-full items-center justify-center bg-vx-elevated font-display text-xl font-semibold text-vx-muted"
                                        aria-hidden="true"
                                    >
                                        {{ initials(graduate.name) }}
                                    </div>
                                </div>

                                <p class="mt-3 font-display text-base font-semibold leading-snug text-vx-ink">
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
