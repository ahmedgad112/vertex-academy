<script setup>
import { useLang } from '@/Composables/useLang';
import { Link } from '@inertiajs/vue3';

defineProps({
    course: {
        type: Object,
        required: true,
    },
});

const { t } = useLang();
</script>

<template>
    <article class="vx-card vx-card-hover flex flex-col p-5">
        <div class="flex items-center justify-between gap-2">
            <span class="rounded-sm bg-vx-accent/10 px-2 py-1 text-[0.65rem] font-semibold uppercase tracking-[0.12em] text-vx-accent rtl:tracking-normal">
                {{ course.type_label }}
            </span>
            <span class="text-sm font-semibold text-vx-ink">{{ course.price_label }}</span>
        </div>

        <h3 class="mt-3 font-display text-xl font-semibold text-vx-ink">{{ course.title }}</h3>
        <p v-if="course.summary" class="mt-2 flex-1 text-sm text-vx-muted">{{ course.summary }}</p>
        <div v-else class="flex-1" />

        <p class="mt-3 text-xs text-vx-muted">
            {{ t('course.card.by', { name: course.instructor?.name || t('course.card.faculty') }) }}
            <template v-if="course.duration_hours"> · {{ t('course.card.hours', { hours: course.duration_hours }) }}</template>
        </p>

        <div class="mt-4 flex items-center justify-between gap-2">
            <Link
                :href="route('student.courses.show', course.slug)"
                class="text-xs font-semibold uppercase tracking-[0.12em] text-vx-accent transition hover:text-vx-accent-hover rtl:tracking-normal"
            >
                {{ t('course.card.view') }}
            </Link>
            <span v-if="course.enrollment?.unlocked" class="text-xs font-semibold text-vx-accent">
                {{ t('course.card.in_library') }}
            </span>
            <span v-else-if="course.enrollment?.status === 'pending_payment'" class="text-xs font-semibold text-vx-gold">
                {{ t('course.card.pending') }}
            </span>
        </div>
    </article>
</template>
