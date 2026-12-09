<script setup>
import MarketingLayout from '@/Layouts/MarketingLayout.vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import PublicCourseCard from '@/Components/PublicCourseCard.vue';
import { useLang } from '@/Composables/useLang';
import { fallbackPhoto, photo, trackPhoto } from '@/Composables/sitePhotos';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const FEATURED_COURSES = 3;

const props = defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
    site: { type: Object, required: true },
    courses: { type: Array, default: () => [] },
});

const { t } = useLang();

const x = computed(() => props.site.texts);

const newsLoop = computed(() => {
    const items = props.site.news;
    if (!items.length) {
        return [];
    }
    const repeats = Math.max(1, Math.ceil(6 / items.length));
    return Array.from({ length: repeats }, () => items).flat();
});

const disciplines = computed(() =>
    t('home.hero.disciplines')
        .split('·')
        .map((name) => name.trim())
        .filter(Boolean),
);

const featuredCourses = computed(() => props.courses.slice(0, FEATURED_COURSES));
</script>

<template>
    <Head :title="t('home.title')" />

    <MarketingLayout :can-login="canLogin" :can-register="canRegister">
        <!-- Hero -->
        <section id="top" class="vx-on-dark vx-hero relative overflow-hidden border-b border-vx-line/20 bg-vx-bg">
            <!-- Photo half (full-bleed on large screens) -->
            <div
                class="relative h-72 sm:h-96 lg:absolute lg:inset-y-0 lg:end-0 lg:h-auto lg:w-[48%] lg:[clip-path:polygon(18%_0,100%_0,100%_100%,0_100%)] lg:rtl:[clip-path:polygon(0_0,82%_0,100%_100%,0_100%)]"
            >
                <img :src="photo('home_hero')" alt="" class="absolute inset-0 h-full w-full object-cover" />
                <div class="absolute inset-0 bg-gradient-to-t from-vx-bg/70 to-transparent lg:hidden" aria-hidden="true" />
            </div>
            <span
                class="pointer-events-none absolute -bottom-10 -top-10 end-[45%] hidden w-6 -skew-x-[10deg] bg-vx-accent lg:block rtl:skew-x-[10deg]"
                aria-hidden="true"
            />
            <span
                class="pointer-events-none absolute -bottom-10 -top-10 end-[42.5%] hidden w-2.5 -skew-x-[10deg] bg-vx-ink/30 lg:block rtl:skew-x-[10deg]"
                aria-hidden="true"
            />

            <div class="section-shell relative py-14 sm:py-16 lg:py-24">
                <div class="animate-rise lg:max-w-[50%]">
                    <div class="flex items-center gap-3">
                        <span class="h-12 w-12 shrink-0 overflow-hidden rounded-full ring-2 ring-vx-accent/60">
                            <ApplicationLogo />
                        </span>
                        <p class="eyebrow">{{ x['hero.eyebrow'] }}</p>
                    </div>

                    <h1
                        class="mt-6 font-display text-5xl font-medium leading-[1.05] tracking-tight text-vx-ink sm:text-6xl lg:text-7xl"
                    >
                        <span class="block">{{ x['hero.title_a'] }}</span>
                        <span class="block italic text-vx-accent">{{ x['hero.title_b'] }}</span>
                    </h1>

                    <p class="mt-7 max-w-xl text-base leading-relaxed text-vx-muted sm:text-lg">
                        {{ x['hero.lead'] }}
                    </p>

                    <div class="mt-9 flex flex-wrap items-center gap-3">
                        <Link :href="route('schools.index')" class="vx-btn vx-btn-primary">
                            {{ t('home.hero.cta_schools') }}
                            <span aria-hidden="true" class="inline-block rtl:rotate-180">→</span>
                        </Link>
                        <Link :href="route('about')" class="vx-btn vx-btn-outline">
                            {{ t('home.hero.cta_about') }}
                        </Link>
                    </div>
                </div>
            </div>
        </section>
        <!-- Latest news (rolling bar) -->
        <section
            v-if="newsLoop.length"
            id="news"
            class="vertex-marquee-wrapper flex items-stretch overflow-hidden border-b border-vx-line/20 bg-vx-band"
        >
            <div class="vx-mono-label z-10 flex shrink-0 items-center bg-vx-accent px-5 !text-vx-accent-ink sm:px-8">
                {{ x['news.label'] }}
            </div>
            <div class="min-w-0 flex-1 overflow-hidden py-4">
                <div class="vertex-marquee-track" dir="ltr">
                    <div v-for="copy in 2" :key="copy" class="flex shrink-0 items-center">
                        <template v-for="(item, index) in newsLoop" :key="`${copy}-${index}`">
                            <component
                                :is="item.link_url ? 'a' : 'span'"
                                :href="item.link_url || undefined"
                                :target="item.link_url ? '_blank' : undefined"
                                rel="noopener"
                                class="flex items-center gap-3 px-8 font-display text-lg font-medium text-vx-ink"
                                dir="auto"
                            >
                                <img
                                    v-if="item.image_url"
                                    :src="item.image_url"
                                    alt=""
                                    class="h-9 w-9 rounded-full object-cover ring-1 ring-vx-line/40"
                                />
                                {{ item.title }}
                                <span class="text-vx-accent" aria-hidden="true">◆</span>
                            </component>
                        </template>
                    </div>
                </div>
            </div>
        </section>
        <!-- Learning tracks (disciplines) -->
        <section id="tracks" class="vx-grid-bg py-20 sm:py-24">
            <div class="section-shell">
                <div class="mx-auto max-w-3xl text-center">
                    <p class="inline-flex rounded-full bg-vx-accent/15 px-4 py-1.5 text-[0.7rem] font-semibold uppercase tracking-[0.18em] text-vx-accent rtl:tracking-normal">
                        {{ t('home.tracks.eyebrow', { count: disciplines.length }) }}
                    </p>
                    <h2 class="mt-5 display-title">{{ t('home.tracks.title') }}</h2>
                    <p class="mx-auto mt-4 max-w-2xl body-copy">{{ t('home.tracks.lead') }}</p>
                </div>

                <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <article
                        v-for="(discipline, index) in disciplines"
                        :key="discipline"
                        class="vx-card vx-card-hover group overflow-hidden"
                    >
                        <div class="relative h-48 overflow-hidden">
                            <img
                                :src="trackPhoto(index)"
                                :alt="discipline"
                                loading="lazy"
                                class="h-full w-full object-cover transition duration-500 group-hover:scale-105"
                            />
                            <div class="absolute inset-0 bg-gradient-to-t from-vx-bg/60 to-transparent" aria-hidden="true" />
                        </div>
                        <div class="relative px-6 pb-6 pt-10">
                            <span
                                class="absolute -top-7 start-6 flex h-14 w-14 items-center justify-center rounded-full bg-vx-primary font-display text-lg font-semibold text-vx-primary-ink ring-4 ring-vx-surface"
                            >
                                0{{ index + 1 }}
                            </span>
                            <h3 class="font-display text-xl font-medium text-vx-ink">{{ discipline }}</h3>
                        </div>
                    </article>
                </div>
            </div>
        </section>
        <!-- About -->
        <section id="about" class="border-t border-vx-line/20 py-20 sm:py-24">
            <div class="section-shell">
                <div class="grid items-center gap-12 lg:grid-cols-[0.9fr_1.1fr] lg:gap-16">
                    <div class="relative">
                        <div class="absolute -bottom-4 -start-4 h-full w-full rounded-2xl border-2 border-vx-accent/60" aria-hidden="true" />
                        <img
                            :src="photo('home_about')"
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
                        <p class="eyebrow">{{ x['about.eyebrow'] }}</p>
                        <h2 class="mt-4 display-title">{{ x['about.title'] }}</h2>

                        <div class="mt-8 space-y-5">
                            <p class="text-lg leading-relaxed text-vx-ink">{{ x['about.p1'] }}</p>
                            <p class="text-base leading-relaxed text-vx-muted">{{ x['about.p2'] }}</p>
                        </div>

                        <Link :href="route('about')" class="vx-btn vx-btn-primary mt-8">
                            {{ t('site.read_more') }}
                            <span aria-hidden="true" class="inline-block rtl:rotate-180">→</span>
                        </Link>
                    </div>
                </div>
            </div>
        </section>
        <!-- Published academy courses -->
        <section v-if="courses.length" id="courses" class="border-y border-vx-line/20 bg-vx-band/40 py-20 sm:py-24">
            <div class="section-shell">
                <p class="eyebrow">{{ t('home.courses.eyebrow') }}</p>
                <h2 class="mt-4 max-w-3xl display-title">{{ t('home.courses.title') }}</h2>
                <div class="mt-3 flex flex-wrap items-end justify-between gap-3">
                    <p class="max-w-2xl body-copy">{{ t('home.courses.lead') }}</p>
                    <Link :href="route('courses.index')" class="text-xs font-semibold uppercase tracking-[0.14em] text-vx-accent rtl:tracking-normal">
                        {{ t('home.courses.view_all') }} →
                    </Link>
                </div>

                <div class="mt-10 grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                    <PublicCourseCard v-for="(course, index) in featuredCourses" :key="course.id" :course="course" :index="index" />
                </div>
            </div>
        </section>
        <!-- Schools -->
        <section v-if="site.schools.length" id="schools" class="border-y border-vx-line/20 bg-vx-band py-20 sm:py-24">
            <div class="section-shell">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="eyebrow">{{ x['programs.eyebrow'] }}</p>
                        <h2 class="mt-4 max-w-3xl display-title">{{ x['programs.schools_title'] }}</h2>
                    </div>
                    <Link
                        :href="route('schools.index')"
                        class="text-xs font-semibold uppercase tracking-[0.14em] text-vx-accent transition hover:text-vx-accent-hover rtl:tracking-normal"
                    >
                        {{ t('home.schools.view_all') }}
                    </Link>
                </div>

                <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <Link
                        v-for="(school, index) in site.schools"
                        :key="school.id"
                        :href="route('schools.show', school.slug)"
                        class="vx-card vx-card-hover group flex flex-col overflow-hidden"
                    >
                        <div class="h-36 overflow-hidden">
                            <img
                                :src="school.image_url || fallbackPhoto(index)"
                                :alt="school.title"
                                loading="lazy"
                                class="h-full w-full object-cover transition duration-500 group-hover:scale-105"
                            />
                        </div>
                        <div class="p-5">
                            <p class="font-mono text-[0.68rem] text-vx-accent">0{{ index + 1 }}</p>
                            <h3 class="mt-3 font-display text-xl font-medium leading-snug text-vx-ink">{{ school.title }}</h3>
                            <p class="mt-3 text-xs leading-relaxed text-vx-muted">{{ school.body }}</p>
                        </div>
                    </Link>
                </div>
            </div>
        </section>
        <!-- Contact call to action -->
        <section class="vx-on-dark relative isolate overflow-hidden bg-vx-band py-20 sm:py-24">
            <img :src="photo('home_contact')" alt="" loading="lazy" class="absolute inset-0 -z-20 h-full w-full object-cover" />
            <div class="absolute inset-0 -z-10 bg-vx-band/80" aria-hidden="true" />
            <div class="section-shell flex flex-col items-start gap-6 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <p class="eyebrow">{{ x['contact.eyebrow'] }}</p>
                    <h2 class="mt-4 display-title">{{ x['contact.title'] }}</h2>
                    <p class="mt-4 max-w-xl body-copy">{{ x['contact.text'] }}</p>
                </div>
                <Link :href="route('contact')" class="vx-btn vx-btn-primary vx-btn-lg shrink-0">
                    {{ t('nav.contact') }}
                    <span aria-hidden="true" class="inline-block rtl:rotate-180">→</span>
                </Link>
            </div>
        </section>
    </MarketingLayout>
</template>
