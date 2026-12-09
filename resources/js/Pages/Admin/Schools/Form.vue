<script setup>
import { askConfirm } from '@/Composables/useConfirm';
import AppButton from '@/Components/AppButton.vue';
import BilingualField from '@/Components/Admin/BilingualField.vue';
import ImageUploadField from '@/Components/Admin/ImageUploadField.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    school: { type: Object, default: null },
    programs: { type: Array, default: () => [] },
    kinds: { type: Array, default: () => [] },
});

const page = usePage();
const { t } = useLang();
const { links } = useAdminLinks();

const isEditing = computed(() => !!props.school);

const form = useForm({
    name_en: props.school?.name_en ?? '',
    name_ar: props.school?.name_ar ?? '',
    description_en: props.school?.description_en ?? '',
    description_ar: props.school?.description_ar ?? '',
    is_published: props.school?.is_published ?? true,
    image: null,
    remove_image: false,
});

const submit = () => {
    if (isEditing.value) {
        form.transform((data) => ({ ...data, _method: 'put' })).post(route('admin.schools.update', props.school.id), { forceFormData: true, preserveScroll: true });
        return;
    }
    form.post(route('admin.schools.store'), { forceFormData: true });
};

const toggleProgram = (program) => router.patch(route('admin.programs.toggle', program.id), {}, { preserveScroll: true });
const moveProgram = (program, direction) => router.patch(route('admin.programs.move', program.id), { direction }, { preserveScroll: true });
const destroyProgram = async (program) => {
    if (await askConfirm(t('admin.schools.delete_program_confirm', { title: program.title }))) {
        router.delete(route('admin.programs.destroy', program.id), { preserveScroll: true });
    }
};
</script>

<template>
    <Head :title="`${isEditing ? school.title : t('admin.schools.add')} · ${t('portal.admin')}`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <Link :href="route('admin.schools.index')" class="inline-flex items-center gap-1 text-xs font-semibold uppercase tracking-[0.14em] text-gold-muted transition hover:text-navy rtl:tracking-normal">
                        <span aria-hidden="true" class="inline-block rtl:rotate-180">←</span>
                        {{ t('admin.schools.title') }}
                    </Link>
                    <h2 class="mt-1 font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">
                        {{ isEditing ? school.title : t('admin.schools.add') }}
                    </h2>
                </div>
                <a v-if="isEditing" :href="school.public_url" target="_blank" rel="noopener" class="inline-flex shrink-0 items-center gap-1 rounded-xl border border-navy/15 px-4 py-2.5 text-sm font-semibold text-navy transition hover:border-teal/40 hover:text-teal-dark">
                    {{ t('admin.site.view_on_site') }} ↗
                </a>
            </div>
        </template>

        <div class="space-y-8 px-4 py-8 sm:px-6 lg:px-8">
            <div v-if="page.props.flash?.success" class="rounded-xl border border-teal/30 bg-teal-mist px-4 py-3 text-sm text-teal-dark">
                {{ page.props.flash.success }}
            </div>

            <form class="vx-card max-w-5xl overflow-hidden" @submit.prevent="submit">
                <div class="grid gap-6 p-5 sm:p-6 lg:grid-cols-[1fr_20rem]">
                    <div class="space-y-6">
                        <BilingualField v-model:en="form.name_en" v-model:ar="form.name_ar" :label="t('admin.schools.name')" :error-en="form.errors.name_en" :error-ar="form.errors.name_ar" />
                        <BilingualField
                            v-model:en="form.description_en"
                            v-model:ar="form.description_ar"
                            :label="t('admin.schools.description')"
                            multiline
                            :rows="7"
                            :error-en="form.errors.description_en"
                            :error-ar="form.errors.description_ar"
                        />
                        <label class="flex cursor-pointer items-center gap-3 text-sm font-medium text-navy">
                            <input v-model="form.is_published" type="checkbox" class="h-4 w-4 rounded border-navy/20 text-teal focus:ring-teal/30" />
                            {{ t('admin.site.show_on_website') }}
                        </label>
                    </div>
                    <ImageUploadField
                        v-model:file="form.image"
                        v-model:remove="form.remove_image"
                        :label="t('admin.schools.image')"
                        :current-url="school?.image_url"
                        :error="form.errors.image"
                        aspect="aspect-[4/3]"
                    />
                </div>
                <div class="flex items-center justify-between border-t border-navy/8 bg-ivory/50 px-5 py-4 sm:px-6">
                    <AppButton :href="route('admin.schools.index')" variant="outline" size="sm">{{ t('admin.site.cancel') }}</AppButton>
                    <AppButton type="submit" :disabled="form.processing">{{ isEditing ? t('admin.site.save_item') : t('admin.schools.create_submit') }}</AppButton>
                </div>
            </form>

            <!-- Specialties inside this school -->
            <section v-if="isEditing" class="max-w-5xl">
                <div class="mb-3 flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h3 class="font-display text-2xl font-semibold text-navy">{{ t('admin.schools.programs_title') }}</h3>
                        <p class="mt-1 text-sm text-navy-muted">{{ t('admin.schools.programs_lead') }}</p>
                    </div>
                    <AppButton :href="route('admin.programs.create', school.id)" size="sm">+ {{ t('admin.schools.add_program') }}</AppButton>
                </div>

                <div v-if="!programs.length" class="vx-card px-5 py-10 text-center text-sm text-navy-muted">{{ t('admin.schools.programs_empty') }}</div>

                <ul v-else class="vx-card divide-y divide-navy/8 overflow-hidden">
                    <li
                        v-for="(program, index) in programs"
                        :key="program.id"
                        class="flex flex-wrap items-center gap-4 p-4 sm:flex-nowrap sm:p-5"
                        :class="program.is_published ? '' : 'opacity-60'"
                    >
                        <div class="flex shrink-0 flex-col gap-1">
                            <button type="button" class="flex h-7 w-7 items-center justify-center rounded-md border border-navy/10 text-navy-muted transition hover:text-navy disabled:opacity-30" :disabled="index === 0" :aria-label="t('admin.site.move_up')" @click="moveProgram(program, 'up')">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18 15l-6-6-6 6" /></svg>
                            </button>
                            <button type="button" class="flex h-7 w-7 items-center justify-center rounded-md border border-navy/10 text-navy-muted transition hover:text-navy disabled:opacity-30" :disabled="index === programs.length - 1" :aria-label="t('admin.site.move_down')" @click="moveProgram(program, 'down')">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" /></svg>
                            </button>
                        </div>
                        <div class="h-14 w-20 shrink-0 overflow-hidden rounded-lg bg-navy/[0.05]">
                            <img v-if="program.image_url" :src="program.image_url" alt="" class="h-full w-full object-cover" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-display text-base font-semibold text-navy">{{ program.title }}</p>
                            <p v-if="program.title_ar" class="truncate text-sm text-navy-muted" dir="rtl">{{ program.title_ar }}</p>
                            <p class="mt-1 flex flex-wrap gap-2 text-xs text-navy-muted">
                                <span class="rounded-full bg-gold/15 px-2 py-0.5 text-gold-muted">{{ program.kind_label }}</span>
                                <span>{{ t('admin.schools.courses_count', { count: program.courses_count }) }}</span>
                            </p>
                        </div>
                        <div class="flex shrink-0 gap-2">
                            <AppButton :variant="program.is_published ? 'outline' : 'primary'" size="sm" @click="toggleProgram(program)">
                                {{ program.is_published ? t('admin.site.hide') : t('admin.site.show') }}
                            </AppButton>
                            <AppButton :href="route('admin.programs.edit', program.id)" variant="soft" size="sm">{{ t('admin.dashboard.edit') }}</AppButton>
                            <AppButton variant="danger" size="sm" @click="destroyProgram(program)">{{ t('admin.courses.delete') }}</AppButton>
                        </div>
                    </li>
                </ul>
            </section>
        </div>
    </PortalLayout>
</template>
