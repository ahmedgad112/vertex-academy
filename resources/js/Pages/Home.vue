<script setup>
import MarketingLayout from '@/Layouts/MarketingLayout.vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { useLang } from '@/Composables/useLang';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
    site: { type: Object, required: true },
    courses: { type: Array, default: () => [] },
});

const { t } = useLang();

const x = computed(() => props.site.texts);

const MIN_ADVISORY_SLOTS = 5;
const MAX_ADVISORY_SLOTS = 7;

const paragraphs = (text) =>
    String(text ?? '')
        .split(/\r?\n/)
        .map((line) => line.trim())
        .filter(Boolean);

const initials = (name) =>
    String(name ?? '')
        .replace(/^(prof\.?|dr\.?|أ\.د\.|د\.)\s*/gi, '')
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((word) => word[0])
        .join('')
        .toUpperCase();

const newsLoop = computed(() => {
    const items = props.site.news;
    if (!items.length) {
        return [];
    }
    const repeats = Math.max(1, Math.ceil(6 / items.length));
    return Array.from({ length: repeats }, () => items).flat();
});

const aboutParagraphs = computed(() => [x.value['about.p1'], x.value['about.p2'], x.value['about.p3'], x.value['about.p4']]);

const advisorySlots = computed(() => {
    const members = props.site.advisors.slice(0, MAX_ADVISORY_SLOTS);
    const empty = Math.max(0, MIN_ADVISORY_SLOTS - members.length);
    return [...members, ...Array.from({ length: empty }, () => null)];
});

const waveHref = (wave) => wave.link_url || wave.video_url || wave.video_file_url || null;

const leaderLabel = (index) => {
    if (index === 0) {
        return x.value['leadership.founder_label'];
    }
    if (index === 1) {
        return x.value['leadership.ceo_label'];
    }
    return null;
};
</script>

<template>
    <Head :title="t('home.title')" />

    <MarketingLayout :can-login="canLogin" :can-register="canRegister">
        <!-- Hero -->
        <section id="top" class="vx-on-dark vx-hero vx-grid-bg relative overflow-hidden border-b border-vx-line/20">
            <div
                class="pointer-events-none absolute inset-0"
                style="background: radial-gradient(ellipse 60% 50% at 75% 40%, rgb(var(--vx-accent) / 0.12), transparent 65%);"
            />

            <div
                class="section-shell relative grid items-center gap-12 py-16 sm:py-20 lg:grid-cols-[1.05fr_0.95fr] lg:gap-16 lg:py-24"
            >
                <div class="animate-rise">
                    <p class="eyebrow">{{ x['hero.eyebrow'] }}</p>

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
                        <a href="#about" class="vx-btn vx-btn-outline">
                            {{ t('home.hero.cta_about') }}
                        </a>
                    </div>
                </div>

                <div class="vx-card overflow-hidden shadow-[0_30px_80px_-40px_rgb(var(--vx-accent)/0.35)]">
                    <div
                        class="flex items-center justify-between border-b border-vx-line/20 px-5 py-3 font-mono text-[0.62rem] uppercase tracking-[0.16em] text-vx-muted rtl:tracking-normal"
                    >
                        <span>{{ t('home.crest.label') }}</span>
                        <span>{{ t('home.crest.est') }}</span>
                    </div>

                    <div class="relative flex items-center justify-center bg-vx-bg/60 px-6 py-12 sm:py-16">
                        <svg
                            class="pointer-events-none absolute inset-0 m-auto h-full max-h-[26rem] w-full max-w-[26rem]"
                            viewBox="0 0 400 400"
                            fill="none"
                            aria-hidden="true"
                        >
                            <circle class="anim-orbit-cw" cx="200" cy="200" r="190" stroke="rgb(var(--vx-accent))" stroke-opacity="0.35" stroke-dasharray="2 8" />
                            <circle class="anim-orbit-ccw" cx="200" cy="200" r="168" stroke="rgb(var(--vx-accent))" stroke-opacity="0.25" />
                            <circle cx="200" cy="200" r="146" stroke="rgb(var(--vx-accent))" stroke-opacity="0.18" />
                            <circle class="anim-orbit-cw" cx="200" cy="10" r="3" fill="rgb(var(--vx-accent))" />
                            <circle class="anim-orbit-ccw" cx="368" cy="200" r="2.5" fill="rgb(var(--vx-accent))" />
                        </svg>

                        <div
                            class="anim-float relative h-52 w-52 overflow-hidden rounded-full ring-2 ring-vx-accent/60 ring-offset-8 ring-offset-vx-bg sm:h-60 sm:w-60"
                        >
                            <ApplicationLogo />
                        </div>
                    </div>

                    <div class="flex items-center justify-between border-t border-vx-line/20 px-5 py-4">
                        <span class="font-display text-base font-medium text-vx-ink">{{ t('brand.full') }}</span>
                        <span class="vx-mono-label !text-[0.6rem]">{{ x['about.tagline'] }}</span>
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

        <!-- About -->
        <section id="about" class="py-20 sm:py-24">
            <div class="section-shell">
                <p class="eyebrow">{{ x['about.eyebrow'] }}</p>
                <h2 class="mt-4 max-w-3xl display-title">{{ x['about.title'] }}</h2>

                <div class="mt-10 grid gap-x-12 gap-y-6 lg:grid-cols-2">
                    <p
                        v-for="(paragraph, index) in aboutParagraphs"
                        :key="index"
                        class="text-base leading-relaxed text-vx-muted"
                        :class="index === 0 ? 'lg:col-span-2 text-lg text-vx-ink' : ''"
                    >
                        {{ paragraph }}
                    </p>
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

                <div class="mt-12 grid gap-5 md:grid-cols-2">
                    <article
                        v-for="(item, index) in site.objectives"
                        :key="item.id"
                        class="vx-card vx-card-hover flex flex-col overflow-hidden sm:flex-row"
                    >
                        <div class="h-44 shrink-0 bg-vx-elevated sm:h-auto sm:w-2/5">
                            <img v-if="item.image_url" :src="item.image_url" :alt="item.title" class="h-full w-full object-cover" />
                            <div v-else class="flex h-full items-center justify-center font-display text-5xl text-vx-accent/60">
                                0{{ index + 1 }}
                            </div>
                        </div>
                        <div class="p-6">
                            <p class="font-mono text-[0.68rem] text-vx-accent">0{{ index + 1 }}</p>
                            <h3 class="mt-2 font-display text-xl font-medium leading-snug text-vx-ink">{{ item.title }}</h3>
                            <p class="mt-3 text-sm leading-relaxed text-vx-muted">{{ item.body }}</p>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <!-- Mission & vision -->
        <section id="mission" class="py-20 sm:py-24">
            <div class="section-shell grid gap-5 lg:grid-cols-2">
                <div class="vx-card p-6 sm:p-8">
                    <h2 class="border-b border-vx-line/20 pb-5 font-display text-3xl font-medium text-vx-ink">
                        {{ x['mission.title'] }}
                    </h2>
                    <ul class="mt-6 space-y-4">
                        <li v-for="point in site.missionPoints" :key="point.id" class="flex gap-3 text-sm leading-relaxed text-vx-muted">
                            <span class="mt-1.5 h-2 w-2 shrink-0 rotate-45 bg-vx-accent" aria-hidden="true" />
                            <span>{{ point.title }}</span>
                        </li>
                    </ul>
                </div>

                <div class="vx-card p-6 sm:p-8">
                    <h2 class="border-b border-vx-line/20 pb-5 font-display text-3xl font-medium text-vx-ink">
                        {{ x['vision.title'] }}
                    </h2>
                    <p class="mt-6 font-display text-xl font-medium leading-relaxed text-vx-ink">
                        “{{ x['vision.text'] }}”
                    </p>
                </div>
            </div>
        </section>

        <!-- Leadership -->
        <section v-if="site.leaders.length" id="leadership" class="pb-20 sm:pb-24">
            <div class="section-shell grid gap-5 lg:grid-cols-2">
                <article v-for="(leader, index) in site.leaders" :key="leader.id" class="vx-card p-6 sm:p-8">
                    <p v-if="leaderLabel(index)" class="vx-mono-label">{{ leaderLabel(index) }}</p>

                    <div class="mt-6 flex items-center gap-4">
                        <img
                            v-if="leader.image_url"
                            :src="leader.image_url"
                            :alt="leader.title"
                            class="h-20 w-20 shrink-0 rounded-full object-cover ring-2 ring-vx-accent/50"
                        />
                        <span
                            v-else
                            class="flex h-20 w-20 shrink-0 items-center justify-center rounded-full border border-vx-line/50 bg-vx-elevated font-display text-2xl text-vx-accent"
                        >
                            {{ initials(leader.title) }}
                        </span>
                        <div>
                            <h3 class="font-display text-2xl font-medium text-vx-ink">{{ leader.title }}</h3>
                            <p class="mt-1 text-xs font-medium text-vx-accent">{{ leader.subtitle }}</p>
                        </div>
                    </div>

                    <div class="mt-6 space-y-3 border-s border-vx-line/40 ps-4 text-sm leading-relaxed text-vx-muted">
                        <p v-for="(line, lineIndex) in paragraphs(leader.body)" :key="lineIndex">{{ line }}</p>
                    </div>

                    <video
                        v-if="leader.video_file_url"
                        :src="leader.video_file_url"
                        controls
                        preload="metadata"
                        class="mt-6 w-full rounded-lg bg-black"
                    />

                    <a
                        v-if="leader.video_url"
                        :href="leader.video_url"
                        target="_blank"
                        rel="noopener"
                        class="vx-btn vx-btn-outline mt-6"
                    >
                        <span aria-hidden="true">▶</span>
                        {{ x['leadership.watch_video'] }}
                    </a>
                </article>
            </div>
        </section>

        <!-- Advisory board -->
        <section id="advisory" class="border-y border-vx-line/20 bg-vx-band py-20 sm:py-24">
            <div class="section-shell">
                <p class="eyebrow">{{ x['advisory.eyebrow'] }}</p>
                <h2 class="mt-4 max-w-3xl display-title">{{ x['advisory.title'] }}</h2>

                <div class="mt-10 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                    <component
                        :is="member?.link_url ? 'a' : 'article'"
                        v-for="(member, index) in advisorySlots"
                        :key="member ? member.id : `empty-${index}`"
                        :href="member?.link_url || undefined"
                        :target="member?.link_url ? '_blank' : undefined"
                        rel="noopener"
                        class="vx-card vx-card-hover flex flex-col items-center p-5 text-center"
                    >
                        <img
                            v-if="member?.image_url"
                            :src="member.image_url"
                            :alt="member.title"
                            class="h-24 w-24 rounded-full object-cover ring-2 ring-vx-accent/40"
                        />
                        <span
                            v-else
                            class="flex h-24 w-24 items-center justify-center rounded-full border border-dashed border-vx-line/50 bg-vx-bg/50 text-vx-muted"
                        >
                            <svg class="h-9 w-9" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" d="M15.75 7.5a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.1a7.5 7.5 0 0115 0" />
                            </svg>
                        </span>
                        <h3 class="mt-4 font-display text-lg font-medium leading-snug text-vx-ink">
                            {{ member ? member.title : x['advisory.placeholder'] }}
                        </h3>
                        <p v-if="member?.subtitle" class="mt-1 text-xs leading-relaxed text-vx-muted">{{ member.subtitle }}</p>
                    </component>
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
                    <article
                        v-for="(course, index) in courses"
                        :key="course.id"
                        class="vx-card vx-card-hover flex flex-col overflow-hidden"
                    >
                        <div v-if="course.image_url" class="aspect-[16/10] overflow-hidden bg-vx-elevated">
                            <img :src="course.image_url" :alt="course.title" class="h-full w-full object-cover" />
                        </div>
                        <div class="flex flex-1 flex-col p-6">
                            <div class="flex items-start justify-between gap-3">
                                <p class="font-mono text-[0.68rem] text-vx-accent">C.{{ index + 1 }}</p>
                                <span class="rounded-full border border-vx-line/40 px-2.5 py-0.5 text-[0.65rem] font-semibold uppercase tracking-[0.12em] text-vx-muted rtl:tracking-normal">
                                    {{ course.status_label }}
                                </span>
                            </div>
                            <h3 class="mt-3 font-display text-xl font-medium leading-snug text-vx-ink">{{ course.title }}</h3>
                            <p class="mt-3 flex-1 text-sm leading-relaxed text-vx-muted">
                                {{ course.summary || course.description }}
                            </p>
                            <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-vx-line/20 pt-4">
                                <div>
                                    <p class="text-sm font-semibold text-vx-ink">{{ course.price_label }}</p>
                                    <p class="mt-0.5 text-xs text-vx-muted">{{ course.type_label }}</p>
                                </div>
                                <Link
                                    :href="route('courses.show', course.slug)"
                                    class="text-xs font-semibold uppercase tracking-[0.14em] text-vx-accent transition hover:text-vx-accent-hover rtl:tracking-normal"
                                >
                                    {{ t('home.courses.view') }} →
                                </Link>
                            </div>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <!-- Previous experiences -->
        <section id="programs" class="py-20 sm:py-24">
            <div class="section-shell">
                <p class="eyebrow">{{ x['experience.eyebrow'] }}</p>
                <h2 class="mt-4 max-w-3xl display-title">{{ x['experience.title'] }}</h2>

                <div v-if="site.certifications.length" class="mt-12">
                    <h3 class="vx-mono-label">{{ x['experience.certifications'] }}</h3>

                    <div class="mt-5 grid gap-5 lg:grid-cols-2">
                        <article
                            v-for="(program, index) in site.certifications"
                            :key="program.id"
                            class="vx-card flex flex-col overflow-hidden"
                        >
                            <div v-if="program.image_url" class="flex h-48 items-center justify-center vx-logo-tile p-4">
                                <img :src="program.image_url" :alt="program.title" class="h-full w-full object-contain" />
                            </div>
                            <div class="flex flex-1 flex-col p-6">
                                <p class="font-mono text-[0.68rem] text-vx-accent">A.{{ index + 1 }}</p>
                                <h4 class="mt-2 font-display text-xl font-medium leading-snug text-vx-ink">{{ program.title }}</h4>
                                <p v-if="program.subtitle" class="mt-2 text-xs font-medium text-vx-accent">{{ program.subtitle }}</p>
                                <p v-if="program.body" class="mt-3 text-sm leading-relaxed text-vx-muted">{{ program.body }}</p>

                                <video
                                    v-if="program.video_file_url"
                                    :src="program.video_file_url"
                                    controls
                                    preload="metadata"
                                    class="mt-5 w-full rounded-lg bg-black"
                                />
                                <a
                                    v-else-if="program.video_url"
                                    :href="program.video_url"
                                    target="_blank"
                                    rel="noopener"
                                    class="vx-btn vx-btn-sm vx-btn-outline mt-5"
                                >
                                    ▶ {{ x['leadership.watch_video'] }}
                                </a>

                                <div v-if="program.waves.length" class="mt-5 flex flex-wrap gap-2">
                                    <component
                                        :is="waveHref(wave) ? 'a' : 'span'"
                                        v-for="wave in program.waves"
                                        :key="wave.id"
                                        :href="waveHref(wave) || undefined"
                                        :target="waveHref(wave) ? '_blank' : undefined"
                                        rel="noopener"
                                        class="rounded-full border border-vx-line/40 px-3 py-1 text-xs font-medium text-vx-ink transition"
                                        :class="waveHref(wave) ? 'hover:border-vx-accent hover:text-vx-accent' : ''"
                                    >
                                        {{ wave.title }}
                                    </component>
                                </div>

                                <a
                                    v-if="program.link_url"
                                    :href="program.link_url"
                                    target="_blank"
                                    rel="noopener"
                                    class="mt-auto pt-6 text-xs font-semibold uppercase tracking-[0.14em] text-vx-accent rtl:tracking-normal"
                                >
                                    {{ x['experience.visit'] }} →
                                </a>
                            </div>
                        </article>
                    </div>
                </div>

                <div v-if="site.trainings.length" class="mt-14">
                    <h3 class="vx-mono-label">{{ x['experience.training'] }}</h3>

                    <div class="mt-5 grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                        <article
                            v-for="(program, index) in site.trainings"
                            :key="program.id"
                            class="vx-card vx-card-hover flex flex-col overflow-hidden"
                        >
                            <div v-if="program.image_url" class="aspect-[4/3] vx-logo-tile">
                                <img :src="program.image_url" :alt="program.title" class="h-full w-full object-contain" />
                            </div>
                            <div class="flex flex-1 flex-col p-5">
                                <p class="font-mono text-[0.68rem] text-vx-accent">B.{{ index + 1 }}</p>
                                <h4 class="mt-2 font-display text-lg font-medium leading-snug text-vx-ink">{{ program.title }}</h4>
                                <p v-if="program.body" class="mt-2 text-xs leading-relaxed text-vx-muted">{{ program.body }}</p>
                                <a
                                    v-if="program.link_url"
                                    :href="program.link_url"
                                    target="_blank"
                                    rel="noopener"
                                    class="vx-btn vx-btn-sm vx-btn-primary mt-auto"
                                >
                                    {{ x['experience.reserve'] }}
                                </a>
                            </div>
                        </article>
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
                        class="vx-card vx-card-hover group flex flex-col p-5"
                    >
                        <p class="font-mono text-[0.68rem] text-vx-accent">0{{ index + 1 }}</p>
                        <h3 class="mt-3 font-display text-xl font-medium leading-snug text-vx-ink">{{ school.title }}</h3>
                        <p class="mt-3 text-xs leading-relaxed text-vx-muted">{{ school.body }}</p>
                    </Link>
                </div>
            </div>
        </section>

        <!-- Contact -->
        <section id="contact" class="vx-on-dark border-t border-vx-line/20 bg-vx-band py-20 sm:py-24">
            <div class="section-shell grid gap-10 lg:grid-cols-[1fr_1.05fr] lg:gap-14">
                <div>
                    <p class="eyebrow">{{ x['contact.eyebrow'] }}</p>
                    <h2 class="mt-4 display-title">{{ x['contact.title'] }}</h2>
                    <p class="mt-5 max-w-md body-copy">{{ x['contact.text'] }}</p>
                    <div class="mt-7 space-y-2 font-mono text-xs text-vx-muted" dir="ltr">
                        <p>{{ x['contact.email_1'] }}</p>
                        <p>{{ x['contact.email_2'] }}</p>
                    </div>
                    <Link v-if="canRegister" :href="route('register')" class="vx-btn vx-btn-primary mt-8">
                        {{ t('home.contact.create_account') }}
                    </Link>
                </div>

                <form class="vx-card grid gap-4 p-6 sm:grid-cols-2 sm:p-8" @submit.prevent>
                    <label class="block">
                        <span class="vx-mono-label !text-vx-muted">{{ t('home.contact.name') }}</span>
                        <input type="text" class="vx-input mt-2" :placeholder="t('home.contact.name_ph')" />
                    </label>
                    <label class="block">
                        <span class="vx-mono-label !text-vx-muted">{{ t('home.contact.email') }}</span>
                        <input type="email" class="vx-input mt-2" :placeholder="t('home.contact.email_ph')" />
                    </label>
                    <label class="block sm:col-span-2">
                        <span class="vx-mono-label !text-vx-muted">{{ t('home.contact.message') }}</span>
                        <textarea rows="4" class="vx-input mt-2" :placeholder="t('home.contact.message_ph')" />
                    </label>
                    <div class="sm:col-span-2">
                        <button type="submit" class="vx-btn vx-btn-primary">
                            {{ t('home.contact.send') }}
                        </button>
                    </div>
                </form>
            </div>
        </section>
    </MarketingLayout>
</template>
