<script setup>
import FlashMessage from '@/Components/FlashMessage.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useLang } from '@/Composables/useLang';
import { useInstructorLinks } from '@/Composables/usePortalLinks';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    course: Object,
    batches: Array,
});

const { t } = useLang();
const { links } = useInstructorLinks();
</script>

<template>
    <Head :title="t('attendance.instructor.title')" />

    <PortalLayout portal="instructor" :title="t('portal.instructor')" :links="links">
        <template #header>
            <div>
                <Link :href="route('instructor.courses.index')" class="vx-mono-label">
                    ← {{ t('portal.my_courses') }}
                </Link>
                <h2 class="mt-1 font-display text-3xl font-semibold text-vx-ink">
                    {{ t('attendance.instructor.title') }}
                </h2>
                <p class="mt-1 text-sm text-vx-muted">{{ course.title }}</p>
            </div>
        </template>

        <div class="px-4 py-8 sm:px-6 lg:px-8">
            <FlashMessage />

            <div v-if="batches.length" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <article v-for="batch in batches" :key="batch.id" class="vx-card flex flex-col p-5">
                    <p class="vx-mono-label">{{ t('attendance.batch_number', { number: batch.number }) }}</p>
                    <h3 class="mt-2 font-display text-xl font-semibold text-vx-ink">{{ batch.name }}</h3>
                    <p class="mt-2 text-sm text-vx-muted">
                        {{ t('attendance.students_count', { count: batch.students_count }) }}
                    </p>
                    <Link
                        :href="route('instructor.attendance.show', batch.id)"
                        class="vx-btn vx-btn-primary mt-4"
                    >
                        {{ t('attendance.instructor.open_register') }}
                    </Link>
                </article>
            </div>
            <p v-else class="vx-card p-6 text-sm text-vx-muted">{{ t('attendance.instructor.no_batches') }}</p>
        </div>
    </PortalLayout>
</template>
