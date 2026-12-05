<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { Head, Link, useForm } from '@inertiajs/vue3';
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
            <div>
                <Link
                    :href="route('admin.batches.index')"
                    class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted rtl:tracking-normal"
                >
                    ← {{ t('admin.batches.title') }}
                </Link>
                <h2 class="mt-1 font-display text-3xl font-semibold text-navy">
                    {{ isEdit ? t('admin.batches.edit_title') : t('admin.batches.create_title') }}
                </h2>
                <p v-if="isEdit" class="mt-1 text-sm text-navy-muted">
                    {{ t('admin.batches.number_label', { number: batch.number }) }}
                </p>
            </div>
        </template>

        <div class="px-4 py-8 sm:px-6 lg:px-8">
            <form class="max-w-2xl space-y-6 border border-navy/10 bg-white p-6" @submit.prevent="submit">
                <div>
                    <InputLabel for="name" :value="t('admin.batches.name_optional')" />
                    <TextInput
                        id="name"
                        v-model="form.name"
                        type="text"
                        class="mt-1 block w-full"
                        :placeholder="t('admin.batches.name_fallback')"
                    />
                    <InputError class="mt-2" :message="form.errors.name" />
                </div>

                <fieldset>
                    <legend class="text-sm font-medium text-navy">{{ t('admin.batches.courses') }}</legend>
                    <p class="mt-1 text-sm text-navy-muted">{{ t('admin.batches.select_courses') }}</p>
                    <div class="mt-3 space-y-2">
                        <label
                            v-for="course in courses"
                            :key="course.id"
                            class="flex items-center gap-3 border border-navy/10 px-3 py-2 text-sm text-navy"
                        >
                            <input
                                type="checkbox"
                                class="rounded border-navy/30 text-navy focus:ring-navy"
                                :checked="form.course_ids.map(Number).includes(Number(course.id))"
                                @change="toggleCourse(course.id)"
                            />
                            <span>{{ course.title }}</span>
                        </label>
                    </div>
                    <InputError class="mt-2" :message="form.errors.course_ids" />
                </fieldset>

                <div class="flex flex-wrap gap-3">
                    <PrimaryButton :disabled="form.processing || !form.course_ids.length">
                        {{ isEdit ? t('admin.batches.save') : t('admin.batches.create') }}
                    </PrimaryButton>
                    <Link :href="route('admin.batches.index')" class="vx-btn vx-btn-soft">
                        {{ t('admin.batches.cancel') }}
                    </Link>
                </div>
            </form>
        </div>
    </PortalLayout>
</template>
