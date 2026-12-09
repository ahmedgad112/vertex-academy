<script setup>
import { fallbackPhoto } from '@/Composables/sitePhotos';
import { useLang } from '@/Composables/useLang';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    course: { type: Object, required: true },
    index: { type: Number, default: 0 },
});

const { t } = useLang();

const href = computed(() => route('courses.show', props.course.slug));
const blurb = computed(() => props.course.summary || props.course.description || '');
</script>

<template>
    <article class="vx-card vx-card-hover group flex flex-col overflow-hidden border-t-4 border-t-vx-primary">
        <Link :href="href" class="block aspect-[16/10] overflow-hidden bg-vx-elevated" tabindex="-1">
            <img
                :src="course.image_url || fallbackPhoto(index)"
                :alt="course.title"
                loading="lazy"
                class="h-full w-full object-cover transition duration-500 group-hover:scale-105"
            />
        </Link>

        <div class="flex flex-1 flex-col p-5">
            <div class="flex flex-wrap gap-1.5">
                <span
                    v-if="course.school"
                    class="rounded px-2 py-0.5 text-[0.62rem] font-bold uppercase tracking-[0.1em] bg-vx-primary text-vx-primary-ink rtl:tracking-normal"
                >
                    {{ course.school.title }}
                </span>
                <span
                    class="rounded bg-vx-accent/15 px-2 py-0.5 text-[0.62rem] font-bold uppercase tracking-[0.1em] text-vx-accent rtl:tracking-normal"
                >
                    {{ course.program?.title || t('courses.card.general') }}
                </span>
            </div>

            <h3 class="mt-3 line-clamp-2 font-display text-xl font-medium leading-snug text-vx-ink">
                <Link :href="href" class="transition hover:text-vx-accent">{{ course.title }}</Link>
            </h3>

            <p class="mt-2 line-clamp-3 flex-1 text-sm leading-relaxed text-vx-muted" dir="auto">{{ blurb }}</p>

            <p class="mt-4 text-sm font-semibold text-vx-ink">
                {{ t('courses.card.director') }}:
                <span class="font-normal text-vx-muted">{{ course.instructor?.name || t('course.card.faculty') }}</span>
            </p>

            <dl class="mt-3 grid grid-cols-2 gap-3 text-xs">
                <div>
                    <dt class="font-semibold text-vx-ink">{{ t('courses.card.from') }}</dt>
                    <dd class="mt-0.5 text-vx-muted"><span dir="ltr">{{ course.starts_at || t('courses.card.not_set') }}</span></dd>
                </div>
                <div>
                    <dt class="font-semibold text-vx-ink">{{ t('courses.card.to') }}</dt>
                    <dd class="mt-0.5 text-vx-muted"><span dir="ltr">{{ course.ends_at || t('courses.card.not_set') }}</span></dd>
                </div>
            </dl>

            <div class="mt-5 flex items-center justify-between gap-3 border-t border-vx-line/20 pt-4">
                <p class="text-sm font-semibold text-vx-ink">{{ course.price_label }}</p>
                <Link :href="href" class="vx-btn vx-btn-sm vx-btn-primary">
                    <span aria-hidden="true" class="inline-block rtl:rotate-180">→</span>
                    {{ t('courses.card.learn_more') }}
                </Link>
            </div>
        </div>
    </article>
</template>
