<script setup>
import { askConfirm } from '@/Composables/useConfirm';
import AppButton from '@/Components/AppButton.vue';
import ViewModeToggle from '@/Components/ViewModeToggle.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useListViewMode } from '@/Composables/useListViewMode';
import { useLang } from '@/Composables/useLang';
import { Head, router, usePage } from '@inertiajs/vue3';

const props = defineProps({
    courses: Object,
    filters: Object,
    types: Array,
});

const page = usePage();
const { links } = useAdminLinks();
const { t } = useLang();
const { viewMode } = useListViewMode('admin.courses');

const filterType = (type) => {
    router.get(route('admin.courses.index'), { type: type || undefined }, { preserveState: true, replace: true });
};

const destroyCourse = async (course) => {
    if (! await askConfirm(t('admin.courses.delete_confirm', { title: course.title }))) return;
    router.delete(route('admin.courses.destroy', course.id));
};
</script>

<template>
    <Head :title="t('admin.courses.head')" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted rtl:tracking-normal">{{ t('admin.courses.catalog') }}</p>
                    <h2 class="mt-1 font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">{{ t('portal.courses') }}</h2>
                </div>
                <AppButton :href="route('admin.courses.create')" size="sm" class="shrink-0">{{ t('admin.courses.add') }}</AppButton>
            </div>
        </template>

        <div class="space-y-5 px-4 py-8 sm:px-6 lg:px-8">
            <div
                v-if="page.props.flash?.success"
                class="rounded-xl border border-teal/30 bg-teal-mist px-4 py-3 text-sm text-teal-dark"
            >
                {{ page.props.flash.success }}
            </div>

            <!-- Toolbar: type tabs + view toggle -->
            <div class="vx-card p-4 sm:p-5">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex flex-wrap items-center gap-2">
                        <AppButton variant="tab" :active="!filters.type" @click="filterType(null)">{{ t('admin.all') }}</AppButton>
                        <AppButton
                            v-for="type in types"
                            :key="type.value"
                            variant="tab"
                            :active="filters.type === type.value"
                            @click="filterType(type.value)"
                        >
                            {{ type.label }}
                        </AppButton>
                    </div>

                    <ViewModeToggle v-model="viewMode" />
                </div>
            </div>

            <!-- Cards view -->
            <div v-if="viewMode === 'cards'" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <article
                    v-for="course in courses.data"
                    :key="course.id"
                    class="vx-card vx-card-hover flex flex-col p-5 text-start"
                >
                    <div class="flex items-start justify-between gap-3">
                        <span class="inline-flex rounded-full bg-teal-mist px-2.5 py-1 text-[0.65rem] font-semibold uppercase tracking-[0.12em] text-teal-dark">
                            {{ course.type_label }}
                        </span>
                        <span class="shrink-0 text-xs text-navy-muted">{{ course.status_label }}</span>
                    </div>
                    <h3 class="mt-3 font-display text-xl font-semibold tracking-tight text-navy">{{ course.title }}</h3>
                    <p class="mt-2 line-clamp-2 flex-1 text-sm text-navy-muted">{{ course.summary }}</p>
                    <div class="mt-4 rounded-lg bg-ivory/80 px-3 py-2.5">
                        <div class="flex items-center justify-between gap-3 text-sm">
                            <span class="font-semibold text-navy"><span dir="ltr">{{ course.price_label }}</span></span>
                            <span class="text-navy-muted"><span dir="ltr">{{ t('admin.courses.learners_label', { count: course.students_count || 0 }) }}</span></span>
                        </div>
                    </div>
                    <div class="mt-4 flex flex-wrap gap-2 border-t border-navy/8 pt-4">
                        <AppButton :href="route('admin.courses.show', course.id)" size="sm">
                            {{ t('admin.courses.open') }}
                        </AppButton>
                        <AppButton :href="route('admin.courses.edit', course.id)" variant="soft" size="sm">
                            {{ t('admin.dashboard.edit') }}
                        </AppButton>
                        <AppButton variant="danger" size="sm" @click="destroyCourse(course)">
                            {{ t('admin.courses.delete') }}
                        </AppButton>
                    </div>
                </article>
            </div>

            <!-- Table view -->
            <div v-else class="vx-card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-start text-sm">
                        <thead class="border-b border-navy/10 bg-ivory/90">
                            <tr>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">{{ t('applicants.course') }}</th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">{{ t('admin.courses.type') }}</th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">{{ t('applicants.course_status') }}</th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">{{ t('admin.courses.price') }}</th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">{{ t('admin.batches.learners') }}</th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">{{ t('applicants.action') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-navy/8">
                            <tr v-for="course in courses.data" :key="course.id" class="transition hover:bg-teal-mist/30">
                                <td class="px-5 py-4 text-start">
                                    <p class="font-medium text-navy">{{ course.title }}</p>
                                    <p class="mt-0.5 line-clamp-1 text-xs text-navy-muted">{{ course.summary }}</p>
                                </td>
                                <td class="px-5 py-4 text-start text-navy-muted">{{ course.type_label }}</td>
                                <td class="px-5 py-4 text-start text-navy-muted">{{ course.status_label }}</td>
                                <td class="px-5 py-4 text-start text-navy-muted"><span dir="ltr">{{ course.price_label }}</span></td>
                                <td class="px-5 py-4 text-start text-navy-muted"><span dir="ltr">{{ course.students_count || 0 }}</span></td>
                                <td class="px-5 py-4 text-start">
                                    <div class="flex flex-wrap gap-2">
                                        <AppButton :href="route('admin.courses.show', course.id)" variant="soft" size="sm">{{ t('admin.courses.open') }}</AppButton>
                                        <AppButton :href="route('admin.courses.edit', course.id)" variant="soft" size="sm">{{ t('admin.dashboard.edit') }}</AppButton>
                                        <AppButton variant="danger" size="sm" @click="destroyCourse(course)">{{ t('admin.courses.delete') }}</AppButton>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </PortalLayout>
</template>
