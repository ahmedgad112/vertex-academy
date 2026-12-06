<script setup>
import CourseCard from '@/Components/CourseCard.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useLang } from '@/Composables/useLang';
import { useStudentLinks } from '@/Composables/usePortalLinks';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    student: Object,
    stats: Object,
    recent: Array,
    finished: { type: Array, default: () => [] },
    featured: Array,
});

const { t } = useLang();
const { links } = useStudentLinks();
</script>

<template>
    <Head :title="t('portal.learner')" />

    <PortalLayout portal="student" :title="t('portal.learner')" :links="links">
        <template #header>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="vx-mono-label">{{ t('student.dashboard.welcome') }}</p>
                    <h2 class="mt-1 font-display text-3xl font-semibold text-vx-ink">{{ student.name }}</h2>
                </div>
                <Link :href="route('courses.index')" class="vx-btn vx-btn-primary">
                    {{ t('student.dashboard.browse') }}
                </Link>
            </div>
        </template>

        <div class="space-y-10 px-4 py-8 sm:px-6 lg:px-8">
            <div class="grid gap-4 md:grid-cols-3">
                <Link :href="route('student.library')" class="vx-card vx-card-hover p-5">
                    <p class="vx-mono-label">{{ t('student.dashboard.library') }}</p>
                    <p class="mt-3 font-display text-4xl text-vx-ink">{{ stats.library }}</p>
                    <p class="mt-2 text-sm text-vx-muted">{{ t('student.dashboard.unlocked') }}</p>
                </Link>
                <Link :href="route('student.library')" class="vx-card vx-card-hover p-5">
                    <p class="vx-mono-label">{{ t('student.dashboard.pending') }}</p>
                    <p class="mt-3 font-display text-4xl text-vx-ink">{{ stats.pending }}</p>
                    <p class="mt-2 text-sm text-vx-muted">{{ t('student.dashboard.awaiting') }}</p>
                </Link>
                <Link :href="route('courses.index')" class="vx-card vx-card-hover p-5">
                    <p class="vx-mono-label">{{ t('student.dashboard.catalog') }}</p>
                    <p class="mt-3 font-display text-4xl text-vx-ink">{{ stats.available }}</p>
                    <p class="mt-2 text-sm text-vx-muted">{{ t('student.dashboard.published') }}</p>
                </Link>
            </div>

            <section>
                <div class="flex items-center justify-between">
                    <h3 class="font-display text-2xl font-semibold text-vx-ink">{{ t('student.dashboard.continue') }}</h3>
                    <Link v-if="recent.length" :href="route('student.library')" class="text-xs font-semibold uppercase tracking-[0.12em] text-vx-accent rtl:tracking-normal">
                        {{ t('student.dashboard.view_all') }}
                    </Link>
                </div>

                <div v-if="recent.length" class="mt-4 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    <Link
                        v-for="course in recent"
                        :key="course.id"
                        :href="route('student.courses.learn', course.slug)"
                        class="vx-card vx-card-hover block p-5"
                    >
                        <p class="vx-mono-label">{{ course.type_label }}</p>
                        <h4 class="mt-2 font-display text-xl font-semibold text-vx-ink">{{ course.title }}</h4>
                        <div class="mt-4">
                            <div class="flex justify-between text-xs text-vx-muted">
                                <span>{{ t('student.library.progress') }}</span>
                                <span>{{ course.enrollment?.progress_percent || 0 }}%</span>
                            </div>
                            <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-vx-elevated">
                                <div class="h-full rounded-full bg-vx-accent" :style="{ width: `${course.enrollment?.progress_percent || 0}%` }" />
                            </div>
                        </div>
                        <p class="mt-4 text-xs font-semibold uppercase tracking-[0.12em] text-vx-accent rtl:tracking-normal">
                            {{ t('student.library.continue') }}
                        </p>
                    </Link>
                </div>
                <div v-else class="vx-card mt-4 space-y-4 p-6 text-sm text-vx-muted">
                    <p>{{ t('student.dashboard.empty') }}</p>
                    <Link :href="route('courses.index')" class="vx-btn vx-btn-solid inline-flex">
                        {{ t('student.dashboard.browse') }}
                    </Link>
                </div>
            </section>

            <section v-if="finished.length">
                <div class="flex items-center justify-between">
                    <h3 class="font-display text-2xl font-semibold text-vx-ink">{{ t('student.dashboard.finished') }}</h3>
                    <Link :href="route('student.library')" class="text-xs font-semibold uppercase tracking-[0.12em] text-vx-accent rtl:tracking-normal">
                        {{ t('student.dashboard.view_all') }}
                    </Link>
                </div>

                <div class="mt-4 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    <Link
                        v-for="course in finished"
                        :key="course.id"
                        :href="route('student.courses.learn', course.slug)"
                        class="vx-card vx-card-hover block p-5"
                    >
                        <p class="vx-mono-label">{{ course.type_label }}</p>
                        <h4 class="mt-2 font-display text-xl font-semibold text-vx-ink">{{ course.title }}</h4>
                        <div class="mt-4">
                            <div class="flex justify-between text-xs text-vx-muted">
                                <span>{{ t('student.library.progress') }}</span>
                                <span>100%</span>
                            </div>
                            <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-vx-elevated">
                                <div class="h-full w-full rounded-full bg-vx-accent" />
                            </div>
                        </div>
                        <p class="mt-4 text-xs font-semibold uppercase tracking-[0.12em] text-vx-accent rtl:tracking-normal">
                            {{ t('student.dashboard.finished_open') }}
                        </p>
                    </Link>
                </div>
            </section>

            <section v-if="featured.length">
                <h3 class="font-display text-2xl font-semibold text-vx-ink">{{ t('student.dashboard.featured') }}</h3>
                <div class="mt-4 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    <CourseCard v-for="course in featured" :key="course.id" :course="course" />
                </div>
            </section>
        </div>
    </PortalLayout>
</template>
