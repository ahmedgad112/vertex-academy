<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useLang } from '@/Composables/useLang';
import { useStudentLinks } from '@/Composables/usePortalLinks';
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    course: Object,
    certificateUrl: { type: String, default: null },
    weeks: Array,
});

const { t } = useLang();
const { links } = useStudentLinks();

const allLectures = computed(() => props.weeks.flatMap((week) => week.lectures));

const activeLectureId = ref(allLectures.value[0]?.id ?? null);

const activeLecture = computed(() => allLectures.value.find((lecture) => lecture.id === activeLectureId.value) ?? null);

const videos = computed(() => activeLecture.value?.materials.filter((material) => material.type === 'video') ?? []);
const documents = computed(() => activeLecture.value?.materials.filter((material) => material.type === 'pdf') ?? []);
</script>

<template>
    <Head :title="course.title" />

    <PortalLayout portal="student" :title="t('portal.student')" :links="links">
        <template #header>
            <div>
                <Link :href="route('student.library')" class="vx-mono-label">
                    <span aria-hidden="true" class="inline-block rtl:rotate-180">←</span>
                    {{ t('student.learn.back') }}
                </Link>
                <h2 class="mt-2 font-display text-3xl font-semibold text-vx-ink">{{ course.title }}</h2>
                <Link v-if="certificateUrl" :href="certificateUrl" class="vx-btn vx-btn-primary mt-4 inline-flex">
                    {{ t('student.certificate.show') }}
                </Link>
            </div>
        </template>

        <div class="px-4 py-8 sm:px-6 lg:px-8">
            <p v-if="!allLectures.length" class="vx-card p-6 text-sm text-vx-muted">{{ t('student.learn.empty') }}</p>

            <div v-else class="grid gap-6 lg:grid-cols-[320px_1fr]">
                <aside class="vx-card h-fit p-4">
                    <div v-for="week in weeks" :key="week.id" class="mb-4 last:mb-0">
                        <p class="vx-mono-label mb-2">{{ week.title }}</p>
                        <ul class="space-y-1">
                            <li v-for="lecture in week.lectures" :key="lecture.id">
                                <button
                                    type="button"
                                    class="w-full rounded-md px-3 py-2 text-start text-sm transition"
                                    :class="
                                        lecture.id === activeLectureId
                                            ? 'bg-vx-accent/15 font-semibold text-vx-accent'
                                            : 'text-vx-ink hover:bg-vx-elevated'
                                    "
                                    @click="activeLectureId = lecture.id"
                                >
                                    {{ lecture.title }}
                                </button>
                            </li>
                            <li v-if="!week.lectures.length" class="px-3 text-xs text-vx-muted">{{ t('instructor.content.no_lectures') }}</li>
                        </ul>
                    </div>
                </aside>

                <section v-if="activeLecture" class="min-w-0 space-y-5">
                    <div>
                        <h3 class="font-display text-2xl font-semibold text-vx-ink">{{ activeLecture.title }}</h3>
                        <p v-if="activeLecture.description" class="mt-2 whitespace-pre-line text-vx-muted">{{ activeLecture.description }}</p>
                    </div>

                    <div v-for="video in videos" :key="video.id" class="vx-card overflow-hidden">
                        <video
                            :key="video.id"
                            class="aspect-video w-full bg-black"
                            controls
                            controlslist="nodownload"
                            preload="metadata"
                            :src="video.url"
                        />
                        <p class="px-4 py-3 text-sm text-vx-ink">{{ video.title }}</p>
                    </div>

                    <div v-if="documents.length" class="vx-card divide-y divide-vx-line/20">
                        <div v-for="doc in documents" :key="doc.id" class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-vx-ink">{{ doc.title }}</p>
                                <p class="text-xs text-vx-muted">{{ doc.type_label }} · {{ doc.size_label }}</p>
                            </div>
                            <div class="flex gap-3">
                                <a :href="doc.url" target="_blank" rel="noopener" class="vx-btn vx-btn-primary">{{ t('student.learn.open') }}</a>
                                <a :href="doc.download_url" class="vx-btn vx-btn-outline">{{ t('student.learn.download') }}</a>
                            </div>
                        </div>
                    </div>

                    <p v-if="!videos.length && !documents.length" class="vx-card p-6 text-sm text-vx-muted">
                        {{ t('student.learn.no_materials') }}
                    </p>
                </section>
            </div>
        </div>
    </PortalLayout>
</template>
