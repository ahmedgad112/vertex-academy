<script setup>
import MarketingLayout from '@/Layouts/MarketingLayout.vue';
import { useLang } from '@/Composables/useLang';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    site: { type: Object, required: true },
    canLogin: Boolean,
    canRegister: Boolean,
});

const { t } = useLang();

const x = computed(() => props.site.texts);
</script>

<template>
    <Head :title="x['programs.title']" />

    <MarketingLayout :can-login="canLogin" :can-register="canRegister">
        <section class="vx-grid-bg border-b border-vx-line/20 py-16 sm:py-20">
            <div class="section-shell">
                <p class="eyebrow">{{ x['programs.eyebrow'] }}</p>
                <h1 class="mt-4 max-w-4xl font-display text-4xl font-medium tracking-tight text-vx-ink sm:text-6xl">
                    {{ x['programs.title'] }}
                </h1>
                <p class="mt-5 max-w-2xl body-copy">{{ x['programs.lead'] }}</p>
            </div>
        </section>

        <section class="py-16 sm:py-20">
            <div class="section-shell">
                <h2 class="display-title">{{ x['programs.schools_title'] }}</h2>

                <div class="mt-8 grid gap-5 md:grid-cols-2">
                    <Link
                        v-for="(school, index) in site.schools"
                        :key="school.id"
                        :href="route('schools.show', school.slug)"
                        class="vx-card vx-card-hover block overflow-hidden"
                    >
                        <img v-if="school.image_url" :src="school.image_url" :alt="school.title" class="h-44 w-full object-cover" />
                        <div class="p-6 sm:p-8">
                            <p class="vx-mono-label">0{{ index + 1 }}</p>
                            <h3 class="mt-4 font-display text-2xl font-medium leading-snug text-vx-ink sm:text-3xl">
                                {{ t('schools.prefix') }} {{ school.title }}
                            </h3>
                            <p class="mt-3 text-sm leading-relaxed text-vx-muted">{{ school.body }}</p>
                            <p v-if="school.divisions.length" class="mt-4 font-mono text-[0.68rem] text-vx-accent">
                                {{ school.divisions.length }} · {{ x['programs.divisions_title'] }}
                            </p>
                        </div>
                    </Link>
                </div>
            </div>
        </section>

        <section class="border-y border-vx-line/20 bg-vx-band py-16 sm:py-20">
            <div class="section-shell">
                <h2 class="display-title">{{ x['programs.short_courses_title'] }}</h2>

                <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <article v-for="(course, index) in site.shortCourses" :key="course.id" class="vx-card vx-card-hover overflow-hidden">
                        <img v-if="course.image_url" :src="course.image_url" :alt="course.title" class="h-36 w-full object-cover" />
                        <div class="p-5">
                            <p class="font-mono text-[0.68rem] text-vx-accent">0{{ index + 1 }}</p>
                            <h3 class="mt-2 font-display text-lg font-medium leading-snug text-vx-ink">{{ course.title }}</h3>
                            <p v-if="course.body" class="mt-2 text-xs leading-relaxed text-vx-muted">{{ course.body }}</p>
                            <a
                                v-if="course.link_url"
                                :href="course.link_url"
                                target="_blank"
                                rel="noopener"
                                class="mt-4 inline-block text-xs font-semibold text-vx-accent"
                            >
                                →
                            </a>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <section class="py-16 sm:py-20">
            <div class="section-shell">
                <h2 class="display-title">{{ x['programs.webinars_title'] }}</h2>

                <div v-if="site.webinars.length" class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <article v-for="webinar in site.webinars" :key="webinar.id" class="vx-card vx-card-hover overflow-hidden">
                        <img v-if="webinar.image_url" :src="webinar.image_url" :alt="webinar.title" class="h-40 w-full object-cover" />
                        <div class="p-5">
                            <h3 class="font-display text-lg font-medium leading-snug text-vx-ink">{{ webinar.title }}</h3>
                            <p v-if="webinar.subtitle" class="mt-1 text-xs font-medium text-vx-accent">{{ webinar.subtitle }}</p>
                            <p v-if="webinar.body" class="mt-2 text-xs leading-relaxed text-vx-muted">{{ webinar.body }}</p>
                            <a
                                v-if="webinar.link_url"
                                :href="webinar.link_url"
                                target="_blank"
                                rel="noopener"
                                class="vx-btn-outline mt-4 !px-4 !py-2 !text-xs"
                            >
                                {{ t('schools.register') }}
                            </a>
                        </div>
                    </article>
                </div>
                <p v-else class="vx-card mt-8 p-6 text-sm text-vx-muted">{{ x['programs.webinars_empty'] }}</p>
            </div>
        </section>
    </MarketingLayout>
</template>
