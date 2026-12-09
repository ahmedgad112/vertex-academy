<script setup>
import MarketingLayout from '@/Layouts/MarketingLayout.vue';
import PageBanner from '@/Components/PageBanner.vue';
import { useLang } from '@/Composables/useLang';
import { photo } from '@/Composables/sitePhotos';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
    site: { type: Object, required: true },
});

const { t } = useLang();

const x = computed(() => props.site.texts);

const disciplines = computed(() =>
    t('home.hero.disciplines')
        .split('·')
        .map((name) => name.trim())
        .filter(Boolean),
);

/**
 * Outline icon paths for the core objectives, in order:
 * learning pathways (map), practice-based learning (beaker),
 * mentorship (group), professional excellence (trophy).
 */
const objectiveIcons = [
    'M9 6.75V15m6-6v8.25m.503 3.498l4.875-2.437c.381-.19.622-.58.622-1.006V4.82c0-.836-.88-1.38-1.628-1.006l-3.869 1.934c-.317.159-.69.159-1.006 0L9.503 3.252a1.125 1.125 0 00-1.006 0L3.622 5.689C3.24 5.88 3 6.27 3 6.695V19.18c0 .836.88 1.38 1.628 1.006l3.869-1.934c.317-.159.69-.159 1.006 0l4.994 2.497c.317.158.69.158 1.006 0z',
    'M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19.8 15.3M14.25 3.104c.251.023.501.05.75.082M19.8 15.3l-1.57.393A9.065 9.065 0 0112 15a9.065 9.065 0 00-6.23-.693L5 14.5m14.8.8l1.402 1.402c1.232 1.232.65 3.318-1.067 3.611A48.309 48.309 0 0112 21c-2.773 0-5.491-.235-8.135-.687-1.718-.293-2.3-2.379-1.067-3.61L5 14.5',
    'M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z',
    'M16.5 18.75h-9m9 0a3 3 0 013 3h-15a3 3 0 013-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497m5.007 0a7.454 7.454 0 01-.982-3.172M9.497 14.25a7.454 7.454 0 00.981-3.172M5.25 4.236c-.982.143-1.954.317-2.916.52A6.003 6.003 0 007.73 9.728M5.25 4.236V4.5c0 2.108.966 3.99 2.48 5.228M5.25 4.236V2.721C7.456 2.41 9.71 2.25 12 2.25c2.291 0 4.545.16 6.75.47v1.516M7.73 9.728a6.726 6.726 0 002.748 1.35m8.272-6.842V4.5c0 2.108-.966 3.99-2.48 5.228m2.48-5.492a46.32 46.32 0 012.916.52 6.003 6.003 0 01-5.395 4.972m0 0a6.726 6.726 0 01-2.749 1.35m0 0a6.67 6.67 0 01-.982.4',
];

const aboutParagraphs = computed(() => [x.value['about.p1'], x.value['about.p2'], x.value['about.p3'], x.value['about.p4']]);
</script>

<template>
    <Head :title="t('nav.about')" />

    <MarketingLayout :can-login="canLogin" :can-register="canRegister">
        <PageBanner :image="photo('about_banner')">
            <div class="max-w-3xl">
                <p class="eyebrow">{{ x['about.eyebrow'] }}</p>
                <h1 class="mt-4 font-display text-4xl font-medium tracking-tight text-vx-ink sm:text-6xl">
                    {{ t('nav.about') }}
                </h1>
                <p class="mt-5 max-w-2xl body-copy">{{ x['about.tagline'] }}</p>
            </div>
        </PageBanner>

        <!-- About -->
        <section id="about" class="py-20 sm:py-24">
            <div class="section-shell">
                <div class="grid items-center gap-12 lg:grid-cols-[0.9fr_1.1fr] lg:gap-16">
                    <div class="relative">
                        <div class="absolute -bottom-4 -start-4 h-full w-full rounded-2xl border-2 border-vx-accent/60" aria-hidden="true" />
                        <img
                            :src="photo('about_story')"
                            :alt="x['about.title']"
                            loading="lazy"
                            class="relative aspect-[4/3] w-full rounded-2xl object-cover shadow-xl lg:aspect-[4/5]"
                        />
                        <div
                            class="absolute -end-3 top-8 rounded-xl bg-vx-primary px-5 py-4 text-vx-primary-ink shadow-lg sm:-end-6"
                        >
                            <p class="font-display text-3xl font-semibold leading-none">{{ disciplines.length }}+</p>
                            <p class="mt-1 text-xs font-semibold uppercase tracking-[0.14em] rtl:tracking-normal">
                                {{ t('home.tracks.badge') }}
                            </p>
                        </div>
                    </div>

                    <div>
                        <h2 class="display-title">{{ x['about.title'] }}</h2>

                        <div class="mt-8 space-y-5">
                            <p
                                v-for="(paragraph, index) in aboutParagraphs"
                                :key="index"
                                class="text-base leading-relaxed text-vx-muted"
                                :class="index === 0 ? 'text-lg text-vx-ink' : ''"
                            >
                                {{ paragraph }}
                            </p>
                        </div>
                    </div>
                </div>

                <blockquote class="vx-card mt-12 border-s-4 border-s-vx-accent p-6 sm:p-8">
                    <p class="font-display text-2xl font-medium leading-snug text-vx-ink sm:text-3xl">
                        {{ x['about.closing'] }}
                    </p>
                    <footer class="vx-mono-label mt-4">{{ x['about.tagline'] }}</footer>
                </blockquote>
            </div>
        </section>
        <!-- Core objectives -->
        <section v-if="site.objectives.length" id="objectives" class="border-y border-vx-line/20 bg-vx-band py-20 sm:py-24">
            <div class="section-shell">
                <p class="eyebrow">{{ x['objectives.eyebrow'] }}</p>
                <h2 class="mt-4 max-w-3xl display-title">{{ x['objectives.title'] }}</h2>

                <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    <article
                        v-for="(item, index) in site.objectives"
                        :key="item.id"
                        class="vx-card vx-card-hover group flex flex-col items-center px-6 pb-7 pt-8 text-center"
                    >
                        <span
                            class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-full border-2 border-vx-accent/60 bg-vx-accent/10 text-vx-accent transition group-hover:bg-vx-accent group-hover:text-vx-accent-ink"
                        >
                            <img v-if="item.image_url" :src="item.image_url" :alt="item.title" class="h-full w-full object-cover" />
                            <svg
                                v-else
                                class="h-10 w-10"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.5"
                                viewBox="0 0 24 24"
                                aria-hidden="true"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" :d="objectiveIcons[index % objectiveIcons.length]" />
                            </svg>
                        </span>
                        <p class="mt-5 font-mono text-[0.68rem] text-vx-accent">0{{ index + 1 }}</p>
                        <h3 class="mt-2 font-display text-xl font-medium leading-snug text-vx-ink">{{ item.title }}</h3>
                        <p class="mt-3 text-sm leading-relaxed text-vx-muted">{{ item.body }}</p>
                    </article>
                </div>
            </div>
        </section>
        <!-- Mission & vision -->
        <section id="mission" class="border-b border-vx-line/20">
            <div class="grid lg:grid-cols-2">
                <div class="vx-on-dark flex items-center bg-vx-band px-6 py-16 sm:px-12 lg:px-16 lg:py-20">
                    <div class="max-w-xl">
                        <h2 class="font-display text-3xl font-medium text-vx-accent sm:text-4xl">{{ x['vision.title'] }}</h2>
                        <p class="mt-6 font-display text-xl font-medium leading-relaxed text-vx-ink sm:text-2xl">
                            “{{ x['vision.text'] }}”
                        </p>
                        <Link :href="route('contact')" class="vx-btn vx-btn-primary mt-8">
                            {{ t('nav.contact') }}
                        </Link>
                    </div>
                </div>
                <div class="relative min-h-[18rem]">
                    <img :src="photo('about_mission')" alt="" loading="lazy" class="absolute inset-0 h-full w-full object-cover" />
                </div>

                <div class="relative order-last min-h-[18rem] lg:order-none">
                    <img :src="photo('about_vision')" alt="" loading="lazy" class="absolute inset-0 h-full w-full object-cover" />
                </div>
                <div class="flex items-center bg-vx-surface px-6 py-16 sm:px-12 lg:px-16 lg:py-20">
                    <div class="max-w-xl">
                        <h2 class="font-display text-3xl font-medium text-vx-ink sm:text-4xl">{{ x['mission.title'] }}</h2>
                        <ul class="mt-6 space-y-4">
                            <li
                                v-for="point in site.missionPoints"
                                :key="point.id"
                                class="flex gap-3 text-base leading-relaxed text-vx-muted"
                            >
                                <span class="mt-2 h-2 w-2 shrink-0 rotate-45 bg-vx-accent" aria-hidden="true" />
                                <span>{{ point.title }}</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>
        <!-- International recognition -->
        <section v-if="site.recognitions.length" id="recognition" class="border-y border-vx-line/20 bg-vx-band py-20 sm:py-24">
            <div class="section-shell">
                <p class="eyebrow">{{ x['recognition.eyebrow'] }}</p>
                <h2 class="mt-4 max-w-3xl display-title">{{ x['recognition.title'] }}</h2>

                <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <component
                        :is="item.link_url ? 'a' : 'article'"
                        v-for="item in site.recognitions"
                        :key="item.id"
                        :href="item.link_url || undefined"
                        :target="item.link_url ? '_blank' : undefined"
                        rel="noopener"
                        class="vx-card vx-card-hover flex flex-col items-center p-6 text-center"
                    >
                        <div class="flex h-28 w-full items-center justify-center rounded-lg vx-logo-tile p-4">
                            <img v-if="item.image_url" :src="item.image_url" :alt="item.title" class="h-full max-w-full object-contain" />
                            <span v-else class="font-display text-3xl text-navy">{{ item.title }}</span>
                        </div>
                        <h3 class="mt-4 font-display text-xl font-medium text-vx-ink">{{ item.title }}</h3>
                        <p class="mt-1 text-xs leading-relaxed text-vx-muted">{{ item.subtitle }}</p>
                    </component>
                </div>
            </div>
        </section>
        <!-- Success partners -->
        <section v-if="site.partners.length" id="partners" class="py-20 sm:py-24">
            <div class="section-shell">
                <p class="eyebrow">{{ x['partners.eyebrow'] }}</p>
                <h2 class="mt-4 max-w-3xl display-title">{{ x['partners.title'] }}</h2>

                <div class="mt-10 grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-5">
                    <component
                        :is="partner.link_url ? 'a' : 'article'"
                        v-for="partner in site.partners"
                        :key="partner.id"
                        :href="partner.link_url || undefined"
                        :target="partner.link_url ? '_blank' : undefined"
                        rel="noopener"
                        class="vx-card vx-card-hover flex flex-col items-center p-4 text-center"
                    >
                        <div class="flex h-24 w-full items-center justify-center rounded-lg vx-logo-tile p-3">
                            <img
                                v-if="partner.image_url"
                                :src="partner.image_url"
                                :alt="partner.title"
                                class="h-full max-w-full object-contain"
                            />
                        </div>
                        <h3 class="mt-3 text-xs font-semibold leading-snug text-vx-ink">{{ partner.title }}</h3>
                    </component>
                </div>
            </div>
        </section>
    </MarketingLayout>
</template>
