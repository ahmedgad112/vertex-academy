<script setup>
import FlashMessage from '@/Components/FlashMessage.vue';
import InputError from '@/Components/InputError.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useLang } from '@/Composables/useLang';
import { useInstructorLinks } from '@/Composables/usePortalLinks';
import { Head, Link, useForm } from '@inertiajs/vue3';
import WeekCard from './Partials/WeekCard.vue';

const props = defineProps({
    course: Object,
    weeks: Array,
    maxUpload: String,
});

const { t } = useLang();
const { links } = useInstructorLinks();

const weekForm = useForm({
    title: '',
});

const addWeek = () => {
    weekForm.post(route('instructor.weeks.store', props.course.id), {
        preserveScroll: true,
        onSuccess: () => weekForm.reset(),
    });
};
</script>

<template>
    <Head :title="course.title" />

    <PortalLayout portal="instructor" :title="t('portal.instructor')" :links="links">
        <template #header>
            <div>
                <Link :href="route('instructor.courses.index')" class="vx-mono-label">
                    <span aria-hidden="true" class="inline-block rtl:rotate-180">←</span>
                    {{ t('instructor.content.back') }}
                </Link>
                <div class="mt-2 flex flex-wrap items-center gap-3">
                    <h2 class="font-display text-3xl font-semibold text-vx-ink">{{ course.title }}</h2>
                    <span
                        class="rounded-sm px-2 py-1 text-xs font-semibold"
                        :class="course.status === 'published' ? 'bg-vx-accent/10 text-vx-accent' : 'bg-vx-elevated text-vx-muted'"
                    >
                        {{ course.status_label }}
                    </span>
                </div>
            </div>
        </template>

        <div class="max-w-4xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
            <FlashMessage />

            <p class="text-sm text-vx-muted">{{ t('instructor.content.assigned_note') }}</p>

            <form class="vx-card flex flex-wrap items-start gap-3 p-5" @submit.prevent="addWeek">
                <div class="min-w-[16rem] flex-1">
                    <input v-model="weekForm.title" type="text" class="vx-input" required :placeholder="t('instructor.content.week_title_ph')" />
                    <InputError class="mt-1" :message="weekForm.errors.title" />
                </div>
                <button type="submit" class="vx-btn vx-btn-primary" :disabled="weekForm.processing">
                    + {{ t('instructor.content.add_week') }}
                </button>
            </form>

            <WeekCard
                v-for="(week, index) in weeks"
                :key="week.id"
                :week="week"
                :index="index + 1"
                :max-upload="maxUpload"
            />

            <p v-if="!weeks.length" class="vx-card p-6 text-sm text-vx-muted">{{ t('instructor.content.empty') }}</p>
        </div>
    </PortalLayout>
</template>
