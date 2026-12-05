<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { useLang } from '@/Composables/useLang';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    course: Object,
    types: Array,
    statuses: Array,
    instructors: Array,
});

const { t } = useLang();
const isEditing = computed(() => !!props.course);
const coverPreview = ref(props.course?.image_url || null);

const form = useForm({
    title: props.course?.title || '',
    summary: props.course?.summary || '',
    description: props.course?.description || '',
    type: props.course?.type || 'paid',
    status: props.course?.status || 'published',
    price: props.course?.price ?? 0,
    currency: props.course?.currency || 'USD',
    duration_hours: props.course?.duration_hours || '',
    capacity: props.course?.capacity || '',
    starts_at: props.course?.starts_at || '',
    ends_at: props.course?.ends_at || '',
    level: props.course?.level || 'Beginner',
    instructor_ids: props.course?.instructor_ids?.length
        ? [...props.course.instructor_ids]
        : props.instructors?.[0]
          ? [props.instructors[0].id]
          : [],
    cover: null,
    remove_cover: false,
});

watch(
    () => form.type,
    (type) => {
        if (type === 'free') form.price = 0;
    },
);

const { links } = useAdminLinks();

const onCoverChange = (event) => {
    const file = event.target.files?.[0] || null;
    form.cover = file;
    form.remove_cover = false;

    if (file) {
        coverPreview.value = URL.createObjectURL(file);
        return;
    }

    coverPreview.value = props.course?.image_url || null;
};

const clearCover = () => {
    form.cover = null;
    form.remove_cover = true;
    coverPreview.value = null;
};

const submit = () => {
    if (isEditing.value) {
        form
            .transform((data) => ({ ...data, _method: 'put' }))
            .post(route('admin.courses.update', props.course.id), {
                forceFormData: true,
            });
        return;
    }

    form.post(route('admin.courses.store'), { forceFormData: true });
};
</script>

<template>
    <Head :title="isEditing ? 'Edit Course' : 'Create Course'" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <h2 class="font-display text-3xl font-semibold text-navy">
                {{ isEditing ? 'Edit course' : 'Create course' }}
            </h2>
        </template>

        <div class="px-4 py-8 sm:px-6 lg:px-8">
            <form class="max-w-3xl space-y-4 border border-navy/10 bg-white p-6" @submit.prevent="submit">
                <div>
                    <InputLabel for="title" value="Title" />
                    <TextInput id="title" v-model="form.title" class="mt-1 block w-full" required />
                    <InputError class="mt-2" :message="form.errors.title" />
                </div>

                <div>
                    <InputLabel for="summary" value="Summary" />
                    <TextInput id="summary" v-model="form.summary" class="mt-1 block w-full" />
                </div>

                <div>
                    <InputLabel for="description" value="Description" />
                    <textarea id="description" v-model="form.description" rows="5" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-navy focus:ring-navy" />
                </div>

                <div>
                    <InputLabel for="cover" :value="t('course.cover.label')" />
                    <input
                        id="cover"
                        type="file"
                        accept="image/jpeg,image/png,image/webp,image/heic,image/heif,.jpg,.jpeg,.png,.webp,.heic,.heif"
                        class="mt-1 block w-full text-sm text-navy file:me-3 file:rounded-sm file:border-0 file:bg-navy file:px-4 file:py-2 file:text-xs file:font-semibold file:uppercase file:tracking-[0.14em] file:text-ivory"
                        @change="onCoverChange"
                    />
                    <p class="mt-1 text-xs text-navy-muted">{{ t('course.cover.hint') }}</p>
                    <InputError class="mt-2" :message="form.errors.cover" />

                    <div v-if="coverPreview" class="mt-3 overflow-hidden rounded-md border border-navy/10">
                        <img :src="coverPreview" :alt="t('course.cover.label')" class="h-40 w-full object-cover" />
                        <button
                            type="button"
                            class="w-full border-t border-navy/10 px-3 py-2 text-xs font-semibold uppercase tracking-[0.12em] text-red-700"
                            @click="clearCover"
                        >
                            {{ t('course.cover.remove') }}
                        </button>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <InputLabel for="type" value="Course type" />
                        <select id="type" v-model="form.type" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-navy focus:ring-navy">
                            <option v-for="type in types" :key="type.value" :value="type.value">{{ type.label }}</option>
                        </select>
                    </div>
                    <div>
                        <InputLabel for="status" value="Status" />
                        <select id="status" v-model="form.status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-navy focus:ring-navy">
                            <option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }}</option>
                        </select>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <InputLabel for="price" value="Price" />
                        <TextInput id="price" type="number" step="0.01" min="0" v-model="form.price" class="mt-1 block w-full" :disabled="form.type === 'free'" />
                    </div>
                    <div>
                        <InputLabel for="currency" value="Currency" />
                        <TextInput id="currency" v-model="form.currency" class="mt-1 block w-full" maxlength="3" />
                    </div>
                    <div>
                        <InputLabel for="duration_hours" value="Duration (hours)" />
                        <TextInput id="duration_hours" type="number" min="1" v-model="form.duration_hours" class="mt-1 block w-full" />
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <InputLabel for="capacity" value="Capacity (seats)" />
                        <TextInput id="capacity" type="number" min="1" v-model="form.capacity" class="mt-1 block w-full" />
                        <InputError class="mt-2" :message="form.errors.capacity" />
                    </div>
                    <div>
                        <InputLabel for="starts_at" value="Start date" />
                        <TextInput id="starts_at" type="date" v-model="form.starts_at" class="mt-1 block w-full" />
                        <InputError class="mt-2" :message="form.errors.starts_at" />
                    </div>
                    <div>
                        <InputLabel for="ends_at" value="End date" />
                        <TextInput id="ends_at" type="date" v-model="form.ends_at" class="mt-1 block w-full" />
                        <InputError class="mt-2" :message="form.errors.ends_at" />
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <InputLabel for="level" value="Level" />
                        <TextInput id="level" v-model="form.level" class="mt-1 block w-full" />
                    </div>
                    <div>
                        <InputLabel value="Instructors" />
                        <div class="mt-1 max-h-40 space-y-1 overflow-y-auto rounded-md border border-gray-300 p-2">
                            <label v-for="instructor in instructors" :key="instructor.id" class="flex items-center gap-2 text-sm">
                                <input v-model="form.instructor_ids" type="checkbox" :value="instructor.id" class="rounded border-gray-300 text-navy focus:ring-navy" />
                                {{ instructor.name }}
                            </label>
                        </div>
                        <p class="mt-1 text-xs text-gray-500">The first one selected is the lead. Each instructor only sees the weeks he created himself.</p>
                        <InputError class="mt-2" :message="form.errors.instructor_ids" />
                    </div>
                </div>

                <div class="flex items-center justify-between pt-2">
                    <Link :href="route('admin.courses.index')" class="text-sm text-navy-muted underline">Cancel</Link>
                    <PrimaryButton :disabled="form.processing">
                        {{ isEditing ? 'Save course' : 'Create course' }}
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </PortalLayout>
</template>
