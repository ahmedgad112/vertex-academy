<script setup>
import FlashMessage from '@/Components/FlashMessage.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useLang } from '@/Composables/useLang';
import { useInstructorLinks } from '@/Composables/usePortalLinks';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    courses: Object,
});

const { t } = useLang();
const { links } = useInstructorLinks();
</script>

<template>
    <Head :title="t('portal.my_courses')" />

    <PortalLayout portal="instructor" :title="t('portal.instructor')" :links="links">
        <template #header>
            <div>
                <p class="vx-mono-label">{{ t('instructor.courses.assigned') }}</p>
                <h2 class="mt-1 font-display text-3xl font-semibold text-vx-ink">{{ t('portal.my_courses') }}</h2>
            </div>
        </template>

        <div class="px-4 py-8 sm:px-6 lg:px-8">
            <FlashMessage />

            <div v-if="courses.data.length" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <article v-for="course in courses.data" :key="course.id" class="vx-card flex flex-col p-5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="vx-mono-label">{{ course.type_label }}</span>
                        <span
                            class="rounded-sm px-2 py-1 text-xs font-semibold"
                            :class="course.status === 'published' ? 'bg-vx-accent/10 text-vx-accent' : 'bg-vx-elevated text-vx-muted'"
                        >
                            {{ course.status_label }}
                        </span>
                    </div>
                    <h3 class="mt-3 font-display text-xl font-semibold text-vx-ink">{{ course.title }}</h3>
                    <p v-if="course.summary" class="mt-2 flex-1 text-sm text-vx-muted">{{ course.summary }}</p>
                    <div v-else class="flex-1" />
                    <div class="mt-4 flex items-center justify-between text-sm text-vx-muted">
                        <span>{{ t('instructor.courses.weeks_count', { count: course.weeks_count || 0 }) }}</span>
                        <span>{{ t('instructor.courses.students', { count: course.students_count || 0 }) }}</span>
                    </div>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <Link :href="route('instructor.courses.show', course.id)" class="vx-btn vx-btn-primary">
                            {{ t('instructor.courses.manage') }}
                        </Link>
                        <Link :href="route('instructor.attendance.index', course.id)" class="vx-btn vx-btn-outline">
                            {{ t('attendance.instructor.title') }}
                        </Link>
                    </div>
                </article>
            </div>
            <p v-else class="vx-card p-6 text-sm text-vx-muted">{{ t('instructor.dashboard.empty') }}</p>

            <nav v-if="courses.last_page > 1" class="mt-8 flex items-center justify-between text-sm">
                <Link v-if="courses.prev_page_url" :href="courses.prev_page_url" class="vx-btn vx-btn-outline" preserve-scroll>
                    {{ t('student.catalog.previous') }}
                </Link>
                <span v-else />
                <span class="text-vx-muted">{{ courses.current_page }} / {{ courses.last_page }}</span>
                <Link v-if="courses.next_page_url" :href="courses.next_page_url" class="vx-btn vx-btn-outline" preserve-scroll>
                    {{ t('student.catalog.next') }}
                </Link>
                <span v-else />
            </nav>
        </div>
    </PortalLayout>
</template>
