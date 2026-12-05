<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useLang } from '@/Composables/useLang';
import { useInstructorLinks } from '@/Composables/usePortalLinks';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    instructor: Object,
    stats: Object,
    courses: Array,
});

const { t } = useLang();
const { links } = useInstructorLinks();
</script>

<template>
    <Head :title="t('portal.instructor')" />

    <PortalLayout portal="instructor" :title="t('portal.instructor')" :links="links">
        <template #header>
            <div>
                <p class="vx-mono-label">{{ t('instructor.dashboard.eyebrow') }}</p>
                <h2 class="mt-1 font-display text-3xl font-semibold text-vx-ink">{{ instructor.name }}</h2>
            </div>
        </template>

        <div class="space-y-8 px-4 py-8 sm:px-6 lg:px-8">
            <div class="grid gap-4 md:grid-cols-3">
                <article class="vx-card p-5">
                    <p class="vx-mono-label">{{ t('instructor.dashboard.courses') }}</p>
                    <p class="mt-3 font-display text-4xl text-vx-ink">{{ stats.courses }}</p>
                </article>
                <article class="vx-card p-5">
                    <p class="vx-mono-label">{{ t('instructor.dashboard.published') }}</p>
                    <p class="mt-3 font-display text-4xl text-vx-ink">{{ stats.published }}</p>
                </article>
                <article class="vx-card p-5">
                    <p class="vx-mono-label">{{ t('instructor.dashboard.students') }}</p>
                    <p class="mt-3 font-display text-4xl text-vx-ink">{{ stats.students }}</p>
                </article>
            </div>

            <section class="vx-card p-6">
                <div class="flex items-center justify-between">
                    <h3 class="font-display text-2xl font-semibold text-vx-ink">{{ t('instructor.dashboard.your_courses') }}</h3>
                    <Link :href="route('instructor.courses.index')" class="text-xs font-semibold uppercase tracking-[0.12em] text-vx-accent rtl:tracking-normal">
                        {{ t('student.dashboard.view_all') }}
                    </Link>
                </div>

                <div v-if="courses.length" class="mt-4 divide-y divide-vx-line/20">
                    <div v-for="course in courses" :key="course.id" class="flex items-center justify-between gap-4 py-3">
                        <div class="min-w-0">
                            <p class="truncate font-medium text-vx-ink">{{ course.title }}</p>
                            <p class="text-xs text-vx-muted">
                                {{ course.type_label }} · {{ course.status_label }} ·
                                {{ t('instructor.courses.students', { count: course.students_count || 0 }) }}
                            </p>
                        </div>
                        <Link
                            :href="route('instructor.courses.show', course.id)"
                            class="shrink-0 text-xs font-semibold uppercase tracking-[0.12em] text-vx-accent rtl:tracking-normal"
                        >
                            {{ t('instructor.courses.manage') }}
                        </Link>
                    </div>
                </div>
                <p v-else class="mt-3 text-sm text-vx-muted">{{ t('instructor.dashboard.empty') }}</p>
            </section>
        </div>
    </PortalLayout>
</template>
