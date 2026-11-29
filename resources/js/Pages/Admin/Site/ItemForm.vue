<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref } from 'vue';

const props = defineProps({
    section: Object,
    item: Object,
    parents: Array,
});

const { t } = useLang();
const { links } = useAdminLinks();

const isEditing = computed(() => !!props.item);
const hasField = (field) => Object.prototype.hasOwnProperty.call(props.section.fields, field);

const form = useForm({
    title_en: props.item?.title_en ?? '',
    title_ar: props.item?.title_ar ?? '',
    subtitle_en: props.item?.subtitle_en ?? '',
    subtitle_ar: props.item?.subtitle_ar ?? '',
    body_en: props.item?.body_en ?? '',
    body_ar: props.item?.body_ar ?? '',
    link_url: props.item?.link_url ?? '',
    video_url: props.item?.video_url ?? '',
    parent_id: props.item?.parent_id ?? props.parents?.[0]?.id ?? '',
    sort_order: props.item?.sort_order ?? '',
    is_published: props.item?.is_published ?? true,
    image: null,
    remove_image: false,
    video_file: null,
    remove_video_file: false,
});

const previewUrl = ref(null);
const currentImage = computed(() => (form.remove_image ? null : previewUrl.value || props.item?.image_url || null));

const onImageChange = (event) => {
    const file = event.target.files?.[0] ?? null;
    form.image = file;
    form.remove_image = false;

    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
    }
    previewUrl.value = file ? URL.createObjectURL(file) : null;
};

const videoPreviewUrl = ref(null);
const currentVideo = computed(() => (form.remove_video_file ? null : videoPreviewUrl.value || props.item?.video_file_url || null));

const onVideoChange = (event) => {
    const file = event.target.files?.[0] ?? null;
    form.video_file = file;
    form.remove_video_file = false;

    if (videoPreviewUrl.value) {
        URL.revokeObjectURL(videoPreviewUrl.value);
    }
    videoPreviewUrl.value = file ? URL.createObjectURL(file) : null;
};

const removeVideo = () => {
    form.video_file = null;
    form.remove_video_file = true;
    if (videoPreviewUrl.value) {
        URL.revokeObjectURL(videoPreviewUrl.value);
        videoPreviewUrl.value = null;
    }
};

const removeImage = () => {
    form.image = null;
    form.remove_image = true;
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
        previewUrl.value = null;
    }
};

onBeforeUnmount(() => {
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
    }
    if (videoPreviewUrl.value) {
        URL.revokeObjectURL(videoPreviewUrl.value);
    }
});

const submit = () => {
    if (isEditing.value) {
        form.transform((data) => ({ ...data, _method: 'put' })).post(route('admin.site.items.update', props.item.id), {
            forceFormData: true,
        });
        return;
    }

    form.post(route('admin.site.items.store', props.section.value), { forceFormData: true });
};
</script>

<template>
    <Head :title="`${isEditing ? 'Edit' : 'Add'} · ${section.label}`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <Link :href="route('admin.site.items.index', section.value)" class="eyebrow">
                <span aria-hidden="true" class="inline-block rtl:rotate-180">←</span> {{ section.label }}
            </Link>
            <h2 class="mt-1 font-display text-3xl font-semibold text-vx-ink">
                {{ isEditing ? 'Edit item' : 'Add new item' }}
            </h2>
        </template>

        <div class="px-4 py-8 sm:px-6 lg:px-8">
            <form class="vx-card max-w-4xl space-y-6 p-6" @submit.prevent="submit">
                <div v-if="section.parent">
                    <label class="vx-mono-label" for="parent_id">{{ section.parent_label }}</label>
                    <select id="parent_id" v-model="form.parent_id" class="vx-input mt-2" required>
                        <option v-for="parent in parents" :key="parent.id" :value="parent.id">{{ parent.title }}</option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.parent_id" />
                </div>

                <div v-for="field in ['title', 'subtitle']" :key="field">
                    <template v-if="hasField(field)">
                        <p class="vx-mono-label">{{ section.fields[field] }}</p>
                        <div class="mt-2 grid gap-3 md:grid-cols-2">
                            <div>
                                <input v-model="form[`${field}_en`]" type="text" class="vx-input" placeholder="English" />
                                <InputError class="mt-1" :message="form.errors[`${field}_en`]" />
                            </div>
                            <div>
                                <input v-model="form[`${field}_ar`]" type="text" dir="rtl" class="vx-input" placeholder="العربية" />
                                <InputError class="mt-1" :message="form.errors[`${field}_ar`]" />
                            </div>
                        </div>
                    </template>
                </div>

                <div v-if="hasField('body')">
                    <p class="vx-mono-label">{{ section.fields.body }}</p>
                    <div class="mt-2 grid gap-3 md:grid-cols-2">
                        <div>
                            <textarea v-model="form.body_en" rows="6" class="vx-input" placeholder="English" />
                            <InputError class="mt-1" :message="form.errors.body_en" />
                        </div>
                        <div>
                            <textarea v-model="form.body_ar" rows="6" dir="rtl" class="vx-input" placeholder="العربية" />
                            <InputError class="mt-1" :message="form.errors.body_ar" />
                        </div>
                    </div>
                </div>

                <div v-if="hasField('image')">
                    <p class="vx-mono-label">{{ section.fields.image }}</p>
                    <div class="mt-2 flex flex-col gap-4 sm:flex-row sm:items-center">
                        <div class="flex h-28 w-28 shrink-0 items-center justify-center overflow-hidden rounded-lg vx-logo-tile ring-1 ring-vx-line/30">
                            <img v-if="currentImage" :src="currentImage" alt="" class="h-full w-full object-contain" />
                            <span v-else class="font-mono text-[0.65rem] text-vx-muted">No image</span>
                        </div>
                        <div class="space-y-2">
                            <input type="file" accept="image/*" class="block text-sm text-vx-muted" @change="onImageChange" />
                            <button
                                v-if="currentImage"
                                type="button"
                                class="text-xs font-semibold uppercase tracking-[0.12em] text-red-500"
                                @click="removeImage"
                            >
                                Remove image
                            </button>
                            <p class="text-xs text-vx-muted">JPG, PNG, WebP or GIF — up to 10 MB.</p>
                        </div>
                    </div>
                    <InputError class="mt-2" :message="form.errors.image" />
                </div>

                <div v-if="hasField('link')">
                    <label class="vx-mono-label" for="link_url">{{ section.fields.link }}</label>
                    <input id="link_url" v-model="form.link_url" type="url" dir="ltr" class="vx-input mt-2" placeholder="https://" />
                    <InputError class="mt-1" :message="form.errors.link_url" />
                </div>

                <div v-if="hasField('video')" class="space-y-3">
                    <p class="vx-mono-label">Video file (MP4, WebM or MOV — up to 200 MB)</p>
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
                        <video
                            v-if="currentVideo"
                            :key="currentVideo"
                            :src="currentVideo"
                            controls
                            preload="metadata"
                            class="h-28 w-48 shrink-0 rounded-lg bg-black object-contain"
                        />
                        <div v-else class="flex h-28 w-48 shrink-0 items-center justify-center rounded-lg border border-dashed border-vx-line/40 font-mono text-[0.65rem] text-vx-muted">
                            No video file
                        </div>
                        <div class="space-y-2">
                            <input type="file" accept="video/mp4,video/webm,video/quicktime,video/ogg" class="block text-sm text-vx-muted" @change="onVideoChange" />
                            <button
                                v-if="currentVideo"
                                type="button"
                                class="block text-xs font-semibold uppercase tracking-[0.12em] text-red-500"
                                @click="removeVideo"
                            >
                                Remove video file
                            </button>
                            <InputError class="mt-1" :message="form.errors.video_file" />
                        </div>
                    </div>

                    <div>
                        <label class="vx-mono-label" for="video_url_input">{{ section.fields.video }} (optional, if no file is uploaded)</label>
                        <input id="video_url_input" v-model="form.video_url" type="url" dir="ltr" class="vx-input mt-2" placeholder="https://" />
                        <InputError class="mt-1" :message="form.errors.video_url" />
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="vx-mono-label" for="sort_order">Display order</label>
                        <input id="sort_order" v-model="form.sort_order" type="number" min="0" class="vx-input mt-2" placeholder="Auto (last)" />
                        <InputError class="mt-1" :message="form.errors.sort_order" />
                    </div>
                    <label class="flex items-center gap-3 self-end pb-2 text-sm text-vx-ink">
                        <input v-model="form.is_published" type="checkbox" class="h-4 w-4 rounded border-vx-line text-vx-accent focus:ring-vx-accent" />
                        Show on the website
                    </label>
                </div>

                <div class="flex items-center justify-between border-t border-vx-line/20 pt-5">
                    <Link :href="route('admin.site.items.index', section.value)" class="text-sm text-vx-muted underline">Cancel</Link>
                    <PrimaryButton :disabled="form.processing">{{ isEditing ? 'Save changes' : 'Add item' }}</PrimaryButton>
                </div>
            </form>
        </div>
    </PortalLayout>
</template>
