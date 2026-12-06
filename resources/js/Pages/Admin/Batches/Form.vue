<script setup>
import AppButton from '@/Components/AppButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { Head, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    batch: { type: Object, default: null },
    courses: { type: Array, default: () => [] },
});

const { links } = useAdminLinks();
const { t } = useLang();

const isEdit = computed(() => Boolean(props.batch?.id));

const form = useForm({
    name: props.batch?.name ?? '',
    course_ids: [...(props.batch?.course_ids ?? [])],
});

const toggleCourse = (courseId) => {
    const id = Number(courseId);
    const current = form.course_ids.map(Number);

    if (current.includes(id)) {
        form.course_ids = current.filter((value) => value !== id);
        return;
    }

    form.course_ids = [...current, id];
};

const submit = () => {
    if (isEdit.value) {
        form.put(route('admin.batches.update', props.batch.id));
        return;
    }

    form.post(route('admin.batches.store'));
};
</script>

<template>
    <Head :title="isEdit ? t('admin.batches.edit_title') : t('admin.batches.create_title')" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="min-w-0">
                <AppButton :href="route('admin.batches.index')" variant="outline" size="sm">
                    {{ t('admin.batches.back') }}
                </AppButton>
                <h2 class="mt-3 font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">
                    {{ isEdit ? t('admin.batches.edit_title') : t('admin.batches.create_title') }}
                </h2>
                <p v-if="isEdit" class="mt-1 text-sm text-navy-muted">
                    {{ t('admin.batches.number_label', { number: batch.number }) }}
                </p>
            </div>
        </template>

        <div class="px-4 py-8 sm:px-6 lg:px-8">
            <form class="vx-card max-w-2xl space-y-6 p-6 sm:p-8" @submit.prevent="submit">
                <div>
                    <InputLabel for="name" :value="t('admin.batches.name_optional')" />
                    <TextInput
                        id="name"
                        v-model="form.name"
                        type="text"
                        class="mt-1 block w-full rounded-xl border-navy/10 bg-ivory/70 shadow-sm focus:border-teal/40 focus:bg-white focus:ring-2 focus:ring-teal/20"
                        :placeholder="t('admin.batches.name_fallback')"
                    />
                    <InputError class="mt-2" :message="form.errors.name" />
                </div>

                <fieldset>
                    <legend class="text-sm font-semibold text-navy">{{ t('admin.batches.courses') }}</legend>
                    <p class="mt-1 text-sm text-navy-muted">{{ t('admin.batches.select_courses') }}</p>
                    <div class="mt-3 space-y-2">
                        <label
                            v-for="course in courses"
                            :key="course.id"
                            class="flex items-center gap-3 rounded-xl border border-navy/10 bg-white px-3 py-2.5 text-sm text-navy transition hover:border-teal/30"
                        >
                            <input
                                type="checkbox"
                                class="rounded border-navy/30 text-teal focus:ring-teal/30"
                                :checked="form.course_ids.map(Number).includes(Number(course.id))"
                                @change="toggleCourse(course.id)"
                            />
                            <span>{{ course.title }}</span>
                        </label>
                    </div>
                    <InputError class="mt-2" :message="form.errors.course_ids" />
                </fieldset>

                <div class="flex flex-wrap gap-3 border-t border-navy/8 pt-5">
                    <AppButton type="submit" :disabled="form.processing || !form.course_ids.length">
                        {{ isEdit ? t('admin.batches.save') : t('admin.batches.create') }}
                    </AppButton>
                    <AppButton :href="route('admin.batches.index')" variant="outline">
                        {{ t('admin.batches.cancel') }}
                    </AppButton>
                </div>
            </form>
        </div>
    </PortalLayout>
</template>
