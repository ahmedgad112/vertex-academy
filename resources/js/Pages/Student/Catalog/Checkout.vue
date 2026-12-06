<script setup>
import FlashMessage from '@/Components/FlashMessage.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useLang } from '@/Composables/useLang';
import { useStudentLinks } from '@/Composables/usePortalLinks';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    course: Object,
});

const { t } = useLang();
const { links } = useStudentLinks();

const form = useForm({});

const pay = () => {
    form.post(route('student.courses.pay', props.course.slug));
};
</script>

<template>
    <Head :title="t('student.checkout.title')" />

    <PortalLayout portal="student" :title="t('portal.learner')" :links="links">
        <template #header>
            <h2 class="font-display text-3xl font-semibold text-vx-ink">{{ t('student.checkout.title') }}</h2>
        </template>

        <div class="px-4 py-8 sm:px-6 lg:px-8">
            <FlashMessage />

            <div class="vx-card mx-auto max-w-xl p-6">
                <p class="vx-mono-label">{{ course.type_label }}</p>
                <h3 class="mt-2 font-display text-3xl font-semibold text-vx-ink">{{ course.title }}</h3>
                <p v-if="course.summary" class="mt-3 text-sm text-vx-muted">{{ course.summary }}</p>

                <div class="mt-6 flex items-center justify-between border-t border-vx-line/20 pt-4">
                    <span class="text-vx-muted">{{ t('student.checkout.total') }}</span>
                    <span class="font-display text-3xl font-semibold text-vx-ink">{{ course.price_label }}</span>
                </div>

                <p class="mt-4 text-xs text-vx-muted">{{ t('student.checkout.note') }}</p>

                <div class="mt-6 flex items-center justify-between gap-3">
                    <Link :href="route('student.courses.show', course.slug)" class="text-sm text-vx-muted underline transition hover:text-vx-accent">
                        {{ t('student.checkout.back') }}
                    </Link>
                    <button type="button" class="vx-btn vx-btn-primary" :class="{ 'opacity-50': form.processing }" :disabled="form.processing" @click="pay">
                        {{ t('student.checkout.pay') }}
                    </button>
                </div>
            </div>
        </div>
    </PortalLayout>
</template>
