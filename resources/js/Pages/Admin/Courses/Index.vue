<script setup>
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

const destroyCourse = (course) => {
    if (! confirm(`Delete "${course.title}"?`)) return;
    router.delete(route('admin.courses.destroy', course.id));
};
</script>

<template>
    <Head title="Courses · Admin" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted rtl:tracking-normal">Catalog</p>
                    <h2 class="mt-1 font-display text-3xl font-semibold text-navy">Courses</h2>
                </div>
                <AppButton :href="route('admin.courses.create')" size="sm">Add course</AppButton>
            </div>
        </template>

        <div class="px-4 py-8 sm:px-6 lg:px-8">
            <div v-if="page.props.flash?.success" class="mb-5 border border-teal/30 bg-teal-mist px-4 py-3 text-sm text-teal-dark">
                {{ page.props.flash.success }}
            </div>

            <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-wrap gap-2">
                    <AppButton variant="tab" :active="!filters.type" @click="filterType(null)">All</AppButton>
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

            <div v-if="viewMode === 'cards'" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <article
                    v-for="course in courses.data"
                    :key="course.id"
                    class="border border-navy/10 bg-white p-5"
                >
                    <div class="flex items-start justify-between gap-3">
                        <span class="rounded-sm bg-teal-mist px-2 py-1 text-[0.65rem] font-semibold uppercase tracking-[0.12em] text-teal-dark">
                            {{ course.type_label }}
                        </span>
                        <span class="text-xs text-navy-muted">{{ course.status_label }}</span>
                    </div>
                    <h3 class="mt-3 font-display text-2xl font-semibold text-navy">{{ course.title }}</h3>
                    <p class="mt-2 text-sm text-navy-muted">{{ course.summary }}</p>
                    <div class="mt-4 flex items-center justify-between text-sm">
                        <span class="font-semibold text-navy">{{ course.price_label }}</span>
                        <span class="text-navy-muted">{{ course.students_count || 0 }} students</span>
                    </div>
                    <div class="mt-4 grid grid-cols-3 gap-2">
                        <AppButton :href="route('admin.courses.edit', course.id)" variant="soft" size="sm" class="w-full">
                            Edit
                        </AppButton>
                        <AppButton variant="danger-ghost" size="sm" class="w-full" @click="destroyCourse(course)">
                            Delete
                        </AppButton>
                        <AppButton :href="route('admin.courses.show', course.id)" size="sm" class="w-full">
                            Open
                        </AppButton>
                    </div>
                </article>
            </div>

            <div v-else class="overflow-x-auto border border-navy/10 bg-white">
                <table class="min-w-full divide-y divide-navy/10 text-start text-sm">
                    <thead class="bg-ivory">
                        <tr>
                            <th class="px-4 py-3 font-semibold text-navy">{{ t('applicants.course') }}</th>
                            <th class="px-4 py-3 font-semibold text-navy">Type</th>
                            <th class="px-4 py-3 font-semibold text-navy">{{ t('applicants.course_status') }}</th>
                            <th class="px-4 py-3 font-semibold text-navy">Price</th>
                            <th class="px-4 py-3 font-semibold text-navy">Students</th>
                            <th class="px-4 py-3 font-semibold text-navy">{{ t('applicants.action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-navy/10">
                        <tr v-for="course in courses.data" :key="course.id">
                            <td class="px-4 py-3">
                                <p class="font-medium text-navy">{{ course.title }}</p>
                                <p class="text-xs text-navy-muted line-clamp-1">{{ course.summary }}</p>
                            </td>
                            <td class="px-4 py-3 text-navy-muted">{{ course.type_label }}</td>
                            <td class="px-4 py-3 text-navy-muted">{{ course.status_label }}</td>
                            <td class="px-4 py-3 text-navy-muted">{{ course.price_label }}</td>
                            <td class="px-4 py-3 text-navy-muted">{{ course.students_count || 0 }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-2">
                                    <AppButton :href="route('admin.courses.show', course.id)" variant="ghost" size="sm">Open</AppButton>
                                    <AppButton :href="route('admin.courses.edit', course.id)" variant="soft" size="sm">Edit</AppButton>
                                    <AppButton variant="danger-ghost" size="sm" @click="destroyCourse(course)">Delete</AppButton>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </PortalLayout>
</template>
