<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useLang } from '@/Composables/useLang';
import { useStudentLinks } from '@/Composables/usePortalLinks';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    course: Object,
    previews: {
        type: Array,
        default: () => [],
    },
});

const { t } = useLang();
const { links } = useStudentLinks();

const form = useForm({});

const enroll = () => {
    form.post(route('student.courses.enroll', props.course.slug));
};
</script>

<template>
    <Head :title="course.title" />

    <PortalLayout portal="student" :title="t('portal.learner')" :links="links">
        <template #header>
            <div>
                <Link :href="route('student.courses.index')" class="vx-mono-label">
                    <span aria-hidden="true" class="inline-block rtl:rotate-180">←</span>
                    {{ t('student.show.back') }}
                </Link>
                <h2 class="mt-2 font-display text-3xl font-semibold text-vx-ink">{{ course.title }}</h2>
            </div>
        </template>

        <div class="px-4 py-8 sm:px-6 lg:px-8">
            <div class="grid gap-6 lg:grid-cols-[1.3fr_0.7fr]">
                <div class="space-y-6">
                <section class="vx-card p-6">
                    <div class="flex flex-wrap gap-2">
                        <span class="rounded-sm bg-vx-accent/10 px-2 py-1 text-xs font-semibold text-vx-accent">{{ course.type_label }}</span>
                        <span v-if="course.level" class="rounded-sm border border-vx-line/30 px-2 py-1 text-xs text-vx-ink">{{ course.level }}</span>
                        <span v-if="course.duration_hours" class="rounded-sm border border-vx-line/30 px-2 py-1 text-xs text-vx-ink">
                            {{ t('course.card.hours', { hours: course.duration_hours }) }}
                        </span>
                    </div>
                    <p v-if="course.summary" class="mt-4 text-vx-muted">{{ course.summary }}</p>
                    <p v-if="course.description" class="mt-4 whitespace-pre-line text-sm leading-relaxed text-vx-ink">{{ course.description }}</p>
                    <p class="mt-6 text-sm text-vx-muted">
                        {{ t('student.show.instructor') }} · {{ course.instructor?.name || t('course.card.faculty') }}
                    </p>
                </section>

                <section v-if="previews.length" class="vx-card p-6">
                    <p class="vx-mono-label">{{ t('student.show.preview_title') }}</p>
                    <p class="mt-2 text-sm text-vx-muted">{{ t('student.show.preview_hint') }}</p>

                    <div v-for="lecture in previews" :key="lecture.id" class="mt-5">
                        <h3 class="font-display text-xl font-semibold text-vx-ink">{{ lecture.title }}</h3>
                        <p v-if="lecture.description" class="mt-1 whitespace-pre-line text-sm text-vx-muted">{{ lecture.description }}</p>

                        <template v-for="material in lecture.materials" :key="material.id">
                            <video
                                v-if="material.type === 'video'"
                                class="mt-3 aspect-video w-full rounded-lg bg-black"
                                controls
                                controlslist="nodownload"
                                preload="metadata"
                                :src="material.url"
                            />
                            <div v-else class="mt-3 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-vx-line/30 px-4 py-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-vx-ink">{{ material.title }}</p>
                                    <p class="text-xs text-vx-muted">{{ material.type_label }} · {{ material.size_label }}</p>
                                </div>
                                <a :href="material.url" target="_blank" rel="noopener" class="vx-btn vx-btn-outline">{{ t('student.learn.open') }}</a>
                            </div>
                        </template>
                    </div>
                </section>
                </div>

                <aside class="vx-card h-fit p-6">
                    <p class="vx-mono-label">{{ t('student.show.access') }}</p>
                    <p class="mt-3 font-display text-4xl font-semibold text-vx-ink">{{ course.price_label }}</p>
                    <p class="mt-2 text-sm text-vx-muted">
                        {{ course.requires_payment ? t('student.show.paid_note') : t('student.show.free_note') }}
                    </p>

                    <div class="mt-6">
                        <Link v-if="course.enrollment?.unlocked" :href="route('student.courses.learn', course.slug)" class="vx-btn vx-btn-primary w-full">
                            {{ t('student.learn.start') }}
                        </Link>
                        <button
                            v-else
                            type="button"
                            class="vx-btn vx-btn-primary w-full"
                            :class="{ 'opacity-50': form.processing }"
                            :disabled="form.processing"
                            @click="enroll"
                        >
                            {{
                                course.enrollment?.status === 'pending_payment'
                                    ? t('student.show.complete_payment')
                                    : course.requires_payment
                                      ? t('student.show.enroll_paid')
                                      : t('student.show.enroll_free')
                            }}
                        </button>
                    </div>
                </aside>
            </div>
        </div>
    </PortalLayout>
</template>
