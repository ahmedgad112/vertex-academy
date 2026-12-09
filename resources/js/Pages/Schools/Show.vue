<script setup>
import MarketingLayout from '@/Layouts/MarketingLayout.vue';
import { photo } from '@/Composables/sitePhotos';
import { useLang } from '@/Composables/useLang';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    school: { type: Object, required: true },
    texts: { type: Object, required: true },
    canLogin: Boolean,
    canRegister: Boolean,
});

const { t } = useLang();
</script>

<template>
    <Head :title="`${t('schools.prefix')} ${school.title}`" />

    <MarketingLayout :can-login="canLogin" :can-register="canRegister">
        <section class="vx-grid-bg border-b border-vx-line/20 py-16 sm:py-20">
            <div class="section-shell grid items-center gap-10 lg:grid-cols-[1.2fr_0.8fr]">
                <div>
                    <Link :href="route('schools.index')" class="eyebrow transition hover:text-vx-accent-hover">
                        <span aria-hidden="true" class="inline-block rtl:rotate-180">←</span> {{ t('schools.all') }}
                    </Link>
                    <h1 class="mt-5 max-w-4xl font-display text-4xl font-medium tracking-tight text-vx-ink sm:text-6xl">
                        {{ t('schools.prefix') }} <span class="italic text-vx-accent">{{ school.title }}</span>
                    </h1>
                    <p class="mt-5 max-w-2xl body-copy">{{ school.body }}</p>
                </div>
                <img
                    :src="school.image_url || photo('school_default')"
                    :alt="school.title"
                    class="h-64 w-full rounded-xl object-cover ring-1 ring-vx-line/30"
                />
            </div>
        </section>

        <section class="py-16 sm:py-20">
            <div class="section-shell">
                <p class="eyebrow">{{ texts['programs.divisions_title'] }}</p>
                <div class="gold-rule mt-6" />

                <p v-if="!school.divisions.length" class="vx-card mt-8 p-6 text-sm text-vx-muted">
                    {{ texts['programs.divisions_empty'] }}
                </p>

                <div v-else class="mt-8 grid gap-5 lg:grid-cols-2">
                    <article v-for="(division, index) in school.divisions" :key="division.id" class="vx-card p-6 sm:p-7">
                        <p class="font-mono text-[0.68rem] text-vx-accent">0{{ index + 1 }}</p>
                        <h2 class="mt-2 font-display text-2xl font-medium leading-snug text-vx-ink">{{ division.title }}</h2>

                        <dl class="mt-5 divide-y divide-vx-line/20 border-y border-vx-line/20 text-sm">
                            <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between sm:gap-6">
                                <dt class="font-medium text-vx-ink">{{ texts['programs.director'] }}</dt>
                                <dd class="text-vx-muted sm:text-end">{{ division.subtitle || texts['advisory.placeholder'] }}</dd>
                            </div>
                            <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between sm:gap-6">
                                <dt class="font-medium text-vx-ink">{{ texts['programs.board'] }}</dt>
                                <dd class="text-vx-muted sm:text-end">{{ texts['advisory.placeholder'] }}</dd>
                            </div>
                            <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between sm:gap-6">
                                <dt class="font-medium text-vx-ink">{{ texts['programs.online'] }}</dt>
                                <dd class="text-vx-muted sm:text-end">{{ texts['advisory.placeholder'] }}</dd>
                            </div>
                            <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between sm:gap-6">
                                <dt class="font-medium text-vx-ink">{{ texts['programs.live'] }}</dt>
                                <dd class="text-vx-muted sm:text-end">{{ texts['advisory.placeholder'] }}</dd>
                            </div>
                        </dl>

                        <div class="mt-5">
                            <h3 class="vx-mono-label">{{ texts['programs.diplomas'] }}</h3>
                            <ul v-if="division.diplomas.length" class="mt-3 space-y-2">
                                <li v-for="diploma in division.diplomas" :key="diploma" class="flex gap-3 text-sm leading-relaxed text-vx-ink">
                                    <span class="mt-2 h-1.5 w-1.5 shrink-0 rotate-45 bg-vx-accent" aria-hidden="true" />
                                    {{ diploma }}
                                </li>
                            </ul>
                            <p v-else class="mt-3 text-sm text-vx-muted">{{ texts['advisory.placeholder'] }}</p>
                        </div>
                    </article>
                </div>
            </div>
        </section>
    </MarketingLayout>
</template>
