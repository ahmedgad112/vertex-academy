<script setup>
import AppButton from '@/Components/AppButton.vue';
import BilingualField from '@/Components/Admin/BilingualField.vue';
import ImageUploadField from '@/Components/Admin/ImageUploadField.vue';
import InputError from '@/Components/InputError.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    school: { type: Object, default: null },
    program: { type: Object, default: null },
    kinds: { type: Array, default: () => [] },
});

const { t } = useLang();
const { links } = useAdminLinks();

const isEditing = computed(() => !!props.program);
const backHref = computed(() => (props.school ? route('admin.schools.edit', props.school.id) : route('admin.schools.index')));

const form = useForm({
    kind: props.program?.kind ?? props.kinds[0]?.value ?? 'certification',
    name_en: props.program?.name_en ?? '',
    name_ar: props.program?.name_ar ?? '',
    subtitle_en: props.program?.subtitle_en ?? '',
    subtitle_ar: props.program?.subtitle_ar ?? '',
    description_en: props.program?.description_en ?? '',
    description_ar: props.program?.description_ar ?? '',
    link_url: props.program?.link_url ?? '',
    video_url: props.program?.video_url ?? '',
    is_published: props.program?.is_published ?? true,
    image: null,
    remove_image: false,
});

const submit = () => {
    if (isEditing.value) {
        form.transform((data) => ({ ...data, _method: 'put' })).post(route('admin.programs.update', props.program.id), { forceFormData: true });
        return;
    }
    form.post(route('admin.programs.store', props.school.id), { forceFormData: true });
};
</script>

<template>
    <Head :title="`${isEditing ? t('admin.schools.edit_program') : t('admin.schools.add_program')} · ${t('portal.admin')}`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="min-w-0">
                <Link :href="backHref" class="inline-flex items-center gap-1 text-xs font-semibold uppercase tracking-[0.14em] text-gold-muted transition hover:text-navy rtl:tracking-normal">
                    <span aria-hidden="true" class="inline-block rtl:rotate-180">←</span>
                    {{ school?.title || t('admin.schools.title') }}
                </Link>
                <h2 class="mt-1 font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">
                    {{ isEditing ? t('admin.schools.edit_program') : t('admin.schools.add_program') }}
                </h2>
            </div>
        </template>

        <div class="px-4 py-8 sm:px-6 lg:px-8">
            <form class="vx-card max-w-5xl overflow-hidden" @submit.prevent="submit">
                <div class="grid gap-6 p-5 sm:p-6 lg:grid-cols-[1fr_20rem]">
                    <div class="space-y-6">
                        <div>
                            <label for="kind" class="text-xs font-semibold uppercase tracking-[0.14em] text-navy-muted rtl:tracking-normal">{{ t('admin.schools.kind') }}</label>
                            <select id="kind" v-model="form.kind" class="vx-input mt-2">
                                <option v-for="kind in kinds" :key="kind.value" :value="kind.value">{{ kind.label }}</option>
                            </select>
                            <InputError class="mt-1" :message="form.errors.kind" />
                        </div>
                        <BilingualField v-model:en="form.name_en" v-model:ar="form.name_ar" :label="t('admin.schools.program_name')" :error-en="form.errors.name_en" :error-ar="form.errors.name_ar" />
                        <BilingualField v-model:en="form.subtitle_en" v-model:ar="form.subtitle_ar" :label="t('admin.schools.program_subtitle')" :error-en="form.errors.subtitle_en" :error-ar="form.errors.subtitle_ar" />
                        <BilingualField
                            v-model:en="form.description_en"
                            v-model:ar="form.description_ar"
                            :label="t('admin.schools.description')"
                            multiline
                            :rows="6"
                            :error-en="form.errors.description_en"
                            :error-ar="form.errors.description_ar"
                        />
                        <div class="grid gap-4 md:grid-cols-2">
                            <div>
                                <label for="link_url" class="text-xs font-semibold uppercase tracking-[0.14em] text-navy-muted rtl:tracking-normal">{{ t('admin.schools.link') }}</label>
                                <input id="link_url" v-model="form.link_url" type="url" dir="ltr" class="vx-input mt-2" placeholder="https://" />
                                <InputError class="mt-1" :message="form.errors.link_url" />
                            </div>
                            <div>
                                <label for="video_url" class="text-xs font-semibold uppercase tracking-[0.14em] text-navy-muted rtl:tracking-normal">{{ t('admin.schools.video') }}</label>
                                <input id="video_url" v-model="form.video_url" type="url" dir="ltr" class="vx-input mt-2" placeholder="https://" />
                                <InputError class="mt-1" :message="form.errors.video_url" />
                            </div>
                        </div>
                        <label class="flex cursor-pointer items-center gap-3 text-sm font-medium text-navy">
                            <input v-model="form.is_published" type="checkbox" class="h-4 w-4 rounded border-navy/20 text-teal focus:ring-teal/30" />
                            {{ t('admin.site.show_on_website') }}
                        </label>
                    </div>
                    <ImageUploadField
                        v-model:file="form.image"
                        v-model:remove="form.remove_image"
                        :label="t('admin.schools.image')"
                        :current-url="program?.image_url"
                        :error="form.errors.image"
                        aspect="aspect-[4/3]"
                    />
                </div>
                <div class="flex items-center justify-between border-t border-navy/8 bg-ivory/50 px-5 py-4 sm:px-6">
                    <AppButton :href="backHref" variant="outline" size="sm">{{ t('admin.site.cancel') }}</AppButton>
                    <AppButton type="submit" :disabled="form.processing">{{ isEditing ? t('admin.site.save_item') : t('admin.schools.add_program') }}</AppButton>
                </div>
            </form>
        </div>
    </PortalLayout>
</template>
