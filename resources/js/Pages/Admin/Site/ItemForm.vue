<script setup>
import AppButton from '@/Components/AppButton.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import InputError from '@/Components/InputError.vue';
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
            <div class="min-w-0">
                <Link
                    :href="route('admin.site.items.index', section.value)"
                    class="inline-flex items-center gap-1 text-xs font-semibold uppercase tracking-[0.14em] text-gold-muted transition hover:text-navy rtl:tracking-normal"
                >
                    <span aria-hidden="true" class="inline-block rtl:rotate-180">←</span>
                    {{ section.label }}
                </Link>
                <h2 class="mt-1 font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">
                    {{ isEditing ? t('admin.site.edit_item') : t('admin.site.add_item') }}
                </h2>
            </div>
        </template>

        <div class="px-4 py-8 sm:px-6 lg:px-8">
            <form class="vx-card max-w-4xl overflow-hidden" @submit.prevent="submit">
                <div class="space-y-6 p-5 sm:p-6">
                    <!-- Parent selector -->
                    <div v-if="section.parent">
                        <label class="text-xs font-semibold uppercase tracking-[0.14em] text-navy-muted rtl:tracking-normal" for="parent_id">
                            {{ section.parent_label }}
                        </label>
                        <select id="parent_id" v-model="form.parent_id" class="vx-input mt-2" required>
                            <option v-for="parent in parents" :key="parent.id" :value="parent.id">{{ parent.title }}</option>
                        </select>
                        <InputError class="mt-2" :message="form.errors.parent_id" />
                    </div>

                    <!-- Title / Subtitle fields -->
                    <div v-for="field in ['title', 'subtitle']" :key="field">
                        <template v-if="hasField(field)">
                            <p class="text-xs font-semibold uppercase tracking-[0.14em] text-navy-muted rtl:tracking-normal">
                                {{ section.fields[field] }}
                            </p>
                            <div class="mt-2.5 grid gap-3 md:grid-cols-2">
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

                    <!-- Body field -->
                    <div v-if="hasField('body')">
                        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-navy-muted rtl:tracking-normal">
                            {{ section.fields.body }}
                        </p>
                        <div class="mt-2.5 grid gap-3 md:grid-cols-2">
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

                    <!-- Image field -->
                    <div v-if="hasField('image')">
                        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-navy-muted rtl:tracking-normal">
                            {{ section.fields.image }}
                        </p>
                        <div class="mt-2.5 flex flex-col gap-4 sm:flex-row sm:items-center">
                            <div class="flex h-28 w-28 shrink-0 items-center justify-center overflow-hidden rounded-xl vx-logo-tile ring-1 ring-navy/10">
                                <img v-if="currentImage" :src="currentImage" alt="" class="h-full w-full object-contain" />
                                <span v-else class="font-mono text-[0.65rem] text-navy-muted">{{ t('admin.site.no_image') }}</span>
                            </div>
                            <div class="space-y-2">
                                <input type="file" accept="image/*" class="block text-sm text-navy-muted" @change="onImageChange" />
                                <AppButton v-if="currentImage" variant="danger" size="sm" @click="removeImage">
                                    Remove image
                                </AppButton>
                                <p class="text-xs text-navy-muted">JPG, PNG, WebP or GIF — up to 10 MB.</p>
                            </div>
                        </div>
                        <InputError class="mt-2" :message="form.errors.image" />
                    </div>

                    <!-- Link field -->
                    <div v-if="hasField('link')">
                        <label class="text-xs font-semibold uppercase tracking-[0.14em] text-navy-muted rtl:tracking-normal" for="link_url">
                            {{ section.fields.link }}
                        </label>
                        <input id="link_url" v-model="form.link_url" type="url" dir="ltr" class="vx-input mt-2" placeholder="https://" />
                        <InputError class="mt-1" :message="form.errors.link_url" />
                    </div>

                    <!-- Video field -->
                    <div v-if="hasField('video')" class="space-y-4">
                        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-navy-muted rtl:tracking-normal">
                            Video file (MP4, WebM or MOV — up to 200 MB)
                        </p>
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
                            <video
                                v-if="currentVideo"
                                :key="currentVideo"
                                :src="currentVideo"
                                controls
                                preload="metadata"
                                class="h-28 w-48 shrink-0 rounded-xl bg-black object-contain"
                            />
                            <div
                                v-else
                                class="flex h-28 w-48 shrink-0 items-center justify-center rounded-xl border border-dashed border-navy/20 font-mono text-[0.65rem] text-navy-muted"
                            >
                                No video file
                            </div>
                            <div class="space-y-2">
                                <input
                                    type="file"
                                    accept="video/mp4,video/webm,video/quicktime,video/ogg"
                                    class="block text-sm text-navy-muted"
                                    @change="onVideoChange"
                                />
                                <AppButton v-if="currentVideo" variant="danger" size="sm" @click="removeVideo">
                                    Remove video file
                                </AppButton>
                                <InputError class="mt-1" :message="form.errors.video_file" />
                            </div>
                        </div>

                        <div>
                            <label
                                class="text-xs font-semibold uppercase tracking-[0.14em] text-navy-muted rtl:tracking-normal"
                                for="video_url_input"
                            >
                                {{ section.fields.video }} (optional, if no file is uploaded)
                            </label>
                            <input
                                id="video_url_input"
                                v-model="form.video_url"
                                type="url"
                                dir="ltr"
                                class="vx-input mt-2"
                                placeholder="https://"
                            />
                            <InputError class="mt-1" :message="form.errors.video_url" />
                        </div>
                    </div>

                    <!-- Order + publish -->
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label
                                class="text-xs font-semibold uppercase tracking-[0.14em] text-navy-muted rtl:tracking-normal"
                                for="sort_order"
                            >
                                {{ t('admin.site.display_order') }}
                            </label>
                            <input
                                id="sort_order"
                                v-model="form.sort_order"
                                type="number"
                                min="0"
                                class="vx-input mt-2"
                                :placeholder="t('admin.site.sort_auto')"
                            />
                            <InputError class="mt-1" :message="form.errors.sort_order" />
                        </div>
                        <label class="flex cursor-pointer items-center gap-3 self-end pb-2 text-sm font-medium text-navy">
                            <input
                                v-model="form.is_published"
                                type="checkbox"
                                class="h-4 w-4 rounded border-navy/20 text-teal focus:ring-teal/30"
                            />
                            {{ t('admin.site.show_on_website') }}
                        </label>
                    </div>
                </div>

                <!-- Form actions -->
                <div class="flex items-center justify-between border-t border-navy/8 bg-ivory/50 px-5 py-4 sm:px-6">
                    <AppButton :href="route('admin.site.items.index', section.value)" variant="outline" size="sm">
                        {{ t('admin.site.cancel') }}
                    </AppButton>
                    <AppButton type="submit" :disabled="form.processing">
                        {{ isEditing ? t('admin.site.save_item') : t('admin.site.add_item_submit') }}
                    </AppButton>
                </div>
            </form>
        </div>
    </PortalLayout>
</template>
