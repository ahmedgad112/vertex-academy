<script setup>
import { askConfirm } from '@/Composables/useConfirm';
import AppButton from '@/Components/AppButton.vue';
import InputError from '@/Components/InputError.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({
    jobTitles: { type: Array, default: () => [] },
});

const page = usePage();
const { t } = useLang();
const { links } = useAdminLinks();

const addForm = useForm({ name_en: '', name_ar: '' });
const add = () => addForm.post(route('admin.job-titles.store'), { preserveScroll: true, onSuccess: () => addForm.reset() });

const editingId = ref(null);
const editForm = useForm({ name_en: '', name_ar: '' });
const startEdit = (title) => {
    editingId.value = title.id;
    editForm.name_en = title.name_en;
    editForm.name_ar = title.name_ar ?? '';
    editForm.clearErrors();
};
const saveEdit = (title) =>
    editForm.put(route('admin.job-titles.update', title.id), { preserveScroll: true, onSuccess: () => (editingId.value = null) });

const toggle = (title) => router.patch(route('admin.job-titles.toggle', title.id), {}, { preserveScroll: true });
const move = (title, direction) => router.patch(route('admin.job-titles.move', title.id), { direction }, { preserveScroll: true });
const destroy = async (title) => {
    if (await askConfirm(t('admin.job_titles.delete_confirm', { title: title.name_en }))) {
        router.delete(route('admin.job-titles.destroy', title.id), { preserveScroll: true });
    }
};
</script>

<template>
    <Head :title="`${t('admin.job_titles.title')} · ${t('portal.admin')}`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <h2 class="font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">{{ t('admin.job_titles.title') }}</h2>
            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-navy-muted">{{ t('admin.job_titles.lead') }}</p>
        </template>

        <div class="max-w-4xl space-y-5 px-4 py-8 sm:px-6 lg:px-8">
            <div v-if="page.props.flash?.success" class="rounded-xl border border-teal/30 bg-teal-mist px-4 py-3 text-sm text-teal-dark">
                {{ page.props.flash.success }}
            </div>

            <form class="vx-card grid gap-3 p-4 sm:grid-cols-[1fr_1fr_auto] sm:items-start sm:p-5" @submit.prevent="add">
                <div>
                    <input v-model="addForm.name_en" type="text" dir="ltr" class="vx-input" :placeholder="t('admin.job_titles.name_en')" required />
                    <InputError class="mt-1" :message="addForm.errors.name_en" />
                </div>
                <div>
                    <input v-model="addForm.name_ar" type="text" dir="rtl" class="vx-input" :placeholder="t('admin.job_titles.name_ar')" />
                    <InputError class="mt-1" :message="addForm.errors.name_ar" />
                </div>
                <AppButton type="submit" :disabled="addForm.processing" class="justify-center">+ {{ t('admin.job_titles.add') }}</AppButton>
            </form>

            <p v-if="!jobTitles.length" class="vx-card px-5 py-10 text-center text-sm text-navy-muted">{{ t('admin.job_titles.empty') }}</p>

            <ul v-else class="vx-card divide-y divide-navy/8 overflow-hidden">
                <li v-for="(title, index) in jobTitles" :key="title.id" class="flex flex-wrap items-center gap-3 p-3 sm:flex-nowrap sm:p-4" :class="title.is_active ? '' : 'opacity-60'">
                    <div class="flex shrink-0 gap-1">
                        <button type="button" class="flex h-8 w-8 items-center justify-center rounded-md border border-navy/10 text-navy-muted transition hover:text-navy disabled:opacity-30" :disabled="index === 0" :aria-label="t('admin.site.move_up')" @click="move(title, 'up')">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18 15l-6-6-6 6" /></svg>
                        </button>
                        <button type="button" class="flex h-8 w-8 items-center justify-center rounded-md border border-navy/10 text-navy-muted transition hover:text-navy disabled:opacity-30" :disabled="index === jobTitles.length - 1" :aria-label="t('admin.site.move_down')" @click="move(title, 'down')">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" /></svg>
                        </button>
                    </div>

                    <form v-if="editingId === title.id" class="grid min-w-0 flex-1 gap-2 sm:grid-cols-2" @submit.prevent="saveEdit(title)">
                        <div>
                            <input v-model="editForm.name_en" type="text" dir="ltr" class="vx-input" required />
                            <InputError class="mt-1" :message="editForm.errors.name_en" />
                        </div>
                        <input v-model="editForm.name_ar" type="text" dir="rtl" class="vx-input" />
                        <div class="flex gap-2 sm:col-span-2">
                            <AppButton type="submit" size="sm" :disabled="editForm.processing">{{ t('admin.site.save_item') }}</AppButton>
                            <AppButton size="sm" variant="outline" @click="editingId = null">{{ t('admin.site.cancel') }}</AppButton>
                        </div>
                    </form>

                    <template v-else>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold text-navy">{{ title.name_en }}</p>
                            <p class="truncate text-sm text-navy-muted" dir="rtl">{{ title.name_ar || '—' }}</p>
                        </div>
                        <span class="shrink-0 rounded-full bg-navy/[0.05] px-2.5 py-1 text-xs font-semibold text-navy-muted">
                            {{ t('admin.job_titles.people', { count: title.people_count }) }}
                        </span>
                        <div class="flex shrink-0 gap-2">
                            <AppButton :variant="title.is_active ? 'outline' : 'primary'" size="sm" @click="toggle(title)">
                                {{ title.is_active ? t('admin.site.hide') : t('admin.site.show') }}
                            </AppButton>
                            <AppButton variant="soft" size="sm" @click="startEdit(title)">{{ t('admin.dashboard.edit') }}</AppButton>
                            <AppButton variant="danger" size="sm" @click="destroy(title)">{{ t('admin.courses.delete') }}</AppButton>
                        </div>
                    </template>
                </li>
            </ul>
        </div>
    </PortalLayout>
</template>
