<script setup>
import MarketingLayout from '@/Layouts/MarketingLayout.vue';
import { useLang } from '@/Composables/useLang';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    course: { type: Object, required: true },
    canLogin: Boolean,
    canRegister: Boolean,
    catalogHref: { type: String, required: true },
});

const { t } = useLang();
</script>

<template>
    <Head :title="course.title" />

    <MarketingLayout :can-login="canLogin" :can-register="canRegister">
        <section class="vx-grid-bg border-b border-vx-line/20 py-16 sm:py-20">
            <div class="section-shell max-w-4xl">
                <Link :href="route('courses.index')" class="eyebrow transition hover:text-vx-accent-hover">
                    <span aria-hidden="true" class="inline-block rtl:rotate-180">←</span>
                    {{ t('home.courses.eyebrow') }}
                </Link>

                <div class="mt-5 flex flex-wrap items-center gap-2">
                    <span class="rounded-full border border-vx-line/40 px-3 py-1 text-xs font-semibold uppercase tracking-[0.12em] text-vx-muted rtl:tracking-normal">
                        {{ course.status_label }}
                    </span>
                    <span class="rounded-full bg-vx-accent/15 px-3 py-1 text-xs font-semibold text-vx-accent">
                        {{ course.type_label }}
                    </span>
                </div>

                <h1 class="mt-5 font-display text-4xl font-medium tracking-tight text-vx-ink sm:text-5xl">
                    {{ course.title }}
                </h1>
                <p v-if="course.summary" class="mt-5 max-w-2xl body-copy">{{ course.summary }}</p>

                <div v-if="course.image_url" class="mt-8 overflow-hidden rounded-xl ring-1 ring-vx-line/30">
                    <img :src="course.image_url" :alt="course.title" class="max-h-[28rem] w-full object-cover" />
                </div>

                <div class="mt-8 flex flex-wrap items-end justify-between gap-4 border-y border-vx-line/20 py-5">
                    <div>
                        <p class="text-xs uppercase tracking-[0.14em] text-vx-muted rtl:tracking-normal">{{ t('home.courses.price') }}</p>
                        <p class="mt-1 font-display text-3xl font-semibold text-vx-ink">{{ course.price_label }}</p>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <Link :href="catalogHref" class="vx-btn vx-btn-primary">
                            {{ t('home.courses.enroll_cta') }}
                        </Link>
                        <Link :href="route('courses.index')" class="vx-btn vx-btn-outline">
                            {{ t('home.courses.back') }}
                        </Link>
                    </div>
                </div>
            </div>
        </section>

        <section class="py-16 sm:py-20">
            <div class="section-shell max-w-4xl">
                <p class="eyebrow">{{ t('home.courses.about') }}</p>
                <div class="gold-rule mt-6" />
                <div class="mt-8 space-y-4 text-sm leading-relaxed text-vx-muted">
                    <p v-for="(paragraph, index) in String(course.description || course.summary || '').split(/\n+/).filter(Boolean)" :key="index">
                        {{ paragraph }}
                    </p>
                    <p v-if="!course.description && !course.summary">{{ t('home.courses.no_description') }}</p>
                </div>

                <dl class="mt-10 grid gap-4 sm:grid-cols-2">
                    <div v-if="course.instructor" class="vx-card p-5">
                        <dt class="text-xs uppercase tracking-[0.12em] text-vx-muted rtl:tracking-normal">{{ t('home.courses.instructor') }}</dt>
                        <dd class="mt-2 font-display text-lg text-vx-ink">{{ course.instructor.name }}</dd>
                    </div>
                    <div v-if="course.duration_hours" class="vx-card p-5">
                        <dt class="text-xs uppercase tracking-[0.12em] text-vx-muted rtl:tracking-normal">{{ t('home.courses.duration') }}</dt>
                        <dd class="mt-2 font-display text-lg text-vx-ink">{{ t('home.courses.hours', { count: course.duration_hours }) }}</dd>
                    </div>
                    <div v-if="course.level" class="vx-card p-5">
                        <dt class="text-xs uppercase tracking-[0.12em] text-vx-muted rtl:tracking-normal">{{ t('home.courses.level') }}</dt>
                        <dd class="mt-2 font-display text-lg text-vx-ink">{{ course.level }}</dd>
                    </div>
                    <div v-if="course.starts_at" class="vx-card p-5">
                        <dt class="text-xs uppercase tracking-[0.12em] text-vx-muted rtl:tracking-normal">{{ t('home.courses.starts') }}</dt>
                        <dd class="mt-2 font-display text-lg text-vx-ink">{{ course.starts_at }}</dd>
                    </div>
                </dl>
            </div>
        </section>
    </MarketingLayout>
</template>
