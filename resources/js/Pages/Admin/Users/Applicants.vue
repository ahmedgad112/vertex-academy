<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import ViewModeToggle from '@/Components/ViewModeToggle.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { useListViewMode } from '@/Composables/useListViewMode';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({
    courses: Object,
    filters: Object,
    statuses: Array,
});

const page = usePage();
const { links } = useAdminLinks();
const { t } = useLang();

const search = ref(props.filters.search || '');
const { viewMode } = useListViewMode('admin.applicants');
const batchChoice = ref({});

const applyFilters = (extra = {}) => {
    router.get(
        route('admin.users.applicants'),
        {
            search: search.value || undefined,
            status: props.filters.status || undefined,
            ...extra,
        },
        { preserveState: true, replace: true },
    );
};

watch(search, (value, oldValue) => {
    if (value === oldValue) {
        return;
    }

    clearTimeout(window.__applicantCourseSearchTimer);
    window.__applicantCourseSearchTimer = setTimeout(() => applyFilters(), 350);
});

const openCourse = (course, batchId = null) => {
    router.get(
        route('admin.users.applicants.course', course.id),
        {
            batch: batchId || undefined,
            status: props.filters.status || undefined,
        },
        { preserveState: false },
    );
};

const onBatchChange = (course, event) => {
    const batchId = event.target.value ? Number(event.target.value) : null;
    batchChoice.value = { ...batchChoice.value, [course.id]: batchId };
    openCourse(course, batchId);
};
</script>

<template>
    <Head :title="`${t('applicants.title')} · Admin`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted rtl:tracking-normal">
                    {{ t('applicants.eyebrow') }}
                </p>
                <h2 class="mt-1 font-display text-3xl font-semibold text-navy">{{ t('applicants.title') }}</h2>
                <p class="mt-1 text-sm text-navy-muted">{{ t('applicants.courses_intro') }}</p>
            </div>
        </template>

        <div class="px-4 py-8 sm:px-6 lg:px-8">
            <div v-if="page.props.flash?.success" class="mb-5 border border-teal/30 bg-teal-mist px-4 py-3 text-sm text-teal-dark">
                {{ page.props.flash.success }}
            </div>

            <div class="mb-5 flex flex-wrap gap-2">
                <Link :href="route('admin.users.index')" class="vx-btn vx-btn-sm vx-btn-tab">
                    {{ t('applicants.nav.users') }}
                </Link>
                <Link :href="route('admin.users.applicants')" class="vx-btn vx-btn-sm vx-btn-tab vx-btn-tab-active">
                    {{ t('applicants.nav.applicants') }}
                </Link>
                <Link :href="route('admin.users.roles.index')" class="vx-btn vx-btn-sm vx-btn-tab">
                    {{ t('applicants.nav.roles') }}
                </Link>
            </div>

            <div class="mb-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-wrap gap-2">
                    <button
                        type="button"
                        class="rounded-sm px-3 py-1.5 text-xs font-semibold uppercase tracking-[0.14em]"
                        :class="!filters.status ? 'bg-navy text-ivory' : 'border border-navy/15 text-navy'"
                        @click="applyFilters({ status: undefined })"
                    >
                        {{ t('applicants.all_statuses') }}
                    </button>
                    <button
                        v-for="status in statuses"
                        :key="status.value"
                        type="button"
                        class="rounded-sm px-3 py-1.5 text-xs font-semibold uppercase tracking-[0.14em]"
                        :class="filters.status === status.value ? 'bg-navy text-ivory' : 'border border-navy/15 text-navy'"
                        @click="applyFilters({ status: status.value })"
                    >
                        {{ status.label }}
                    </button>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <ViewModeToggle v-model="viewMode" />

                    <input
                        v-model="search"
                        type="search"
                        :placeholder="t('applicants.search_courses')"
                        class="w-full rounded-sm border-navy/15 text-sm sm:w-64"
                    />
                </div>
            </div>

            <div v-if="viewMode === 'cards'" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <article
                    v-for="course in courses.data"
                    :key="course.id"
                    class="border border-navy/10 bg-white p-5 text-start"
                >
                    <div class="flex items-start justify-between gap-3">
                        <p class="font-display text-xl font-semibold text-navy">{{ course.title }}</p>
                        <span class="shrink-0 rounded-sm bg-navy/5 px-2 py-1 text-[0.65rem] font-semibold uppercase tracking-[0.12em] text-navy-muted">
                            {{ course.status_label }}
                        </span>
                    </div>

                    <dl class="mt-4 space-y-2 text-sm">
                        <div class="flex justify-between gap-3">
                            <dt class="text-navy-muted">{{ t('applicants.applicants_count') }}</dt>
                            <dd class="font-semibold text-navy">{{ course.applicants_count }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-navy-muted">{{ t('applicants.pending_count') }}</dt>
                            <dd class="text-navy">{{ course.pending_count }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-navy-muted">{{ t('applicants.active_count') }}</dt>
                            <dd class="text-navy">{{ course.active_count }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-navy-muted">{{ t('applicants.completed_count') }}</dt>
                            <dd class="text-navy">{{ course.completed_count }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-navy-muted">{{ t('applicants.latest_application') }}</dt>
                            <dd class="text-navy">{{ course.latest_applied_at || '—' }}</dd>
                        </div>
                    </dl>

                    <div class="mt-4 space-y-2">
                        <label class="block text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                            {{ t('applicants.filter_batch') }}
                        </label>
                        <select
                            class="w-full rounded-md border-navy/15 text-sm"
                            :value="batchChoice[course.id] || ''"
                            @click.stop
                            @change="onBatchChange(course, $event)"
                        >
                            <option value="">{{ t('applicants.all_batches') }}</option>
                            <option v-for="batch in course.batches" :key="batch.id" :value="batch.id">
                                {{ batch.name }} ({{ batch.students_count }})
                            </option>
                        </select>
                    </div>

                    <button
                        type="button"
                        class="mt-4 text-xs font-semibold uppercase tracking-[0.14em] text-teal hover:text-navy"
                        @click="openCourse(course, batchChoice[course.id] || null)"
                    >
                        {{ t('applicants.open_course') }}
                    </button>
                </article>
            </div>

            <div v-else class="overflow-x-auto border border-navy/10 bg-white">
                <table class="min-w-full divide-y divide-navy/10 text-start text-sm">
                    <thead class="bg-ivory">
                        <tr>
                            <th class="px-4 py-3 font-semibold text-navy">{{ t('applicants.course') }}</th>
                            <th class="px-4 py-3 font-semibold text-navy">{{ t('applicants.filter_batch') }}</th>
                            <th class="px-4 py-3 font-semibold text-navy">{{ t('applicants.applicants_count') }}</th>
                            <th class="px-4 py-3 font-semibold text-navy">{{ t('applicants.active_count') }}</th>
                            <th class="px-4 py-3 font-semibold text-navy">{{ t('applicants.completed_count') }}</th>
                            <th class="px-4 py-3 font-semibold text-navy">{{ t('applicants.latest_application') }}</th>
                            <th class="px-4 py-3 font-semibold text-navy">{{ t('applicants.action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-navy/10">
                        <tr v-for="course in courses.data" :key="course.id">
                            <td class="px-4 py-3 font-medium text-navy">{{ course.title }}</td>
                            <td class="px-4 py-3">
                                <select
                                    class="w-full min-w-40 rounded-md border-navy/15 text-sm"
                                    :value="batchChoice[course.id] || ''"
                                    @change="onBatchChange(course, $event)"
                                >
                                    <option value="">{{ t('applicants.all_batches') }}</option>
                                    <option v-for="batch in course.batches" :key="batch.id" :value="batch.id">
                                        {{ batch.name }} ({{ batch.students_count }})
                                    </option>
                                </select>
                            </td>
                            <td class="px-4 py-3 text-navy-muted">{{ course.applicants_count }}</td>
                            <td class="px-4 py-3 text-navy-muted">{{ course.active_count }}</td>
                            <td class="px-4 py-3 text-navy-muted">{{ course.completed_count }}</td>
                            <td class="px-4 py-3 text-navy-muted">{{ course.latest_applied_at || '—' }}</td>
                            <td class="px-4 py-3">
                                <button
                                    type="button"
                                    class="text-xs font-semibold uppercase tracking-[0.12em] text-teal hover:text-navy"
                                    @click="openCourse(course, batchChoice[course.id] || null)"
                                >
                                    {{ t('applicants.open_course') }}
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <p v-if="!courses.data.length" class="mt-6 text-sm text-navy-muted">{{ t('applicants.empty_courses') }}</p>
        </div>
    </PortalLayout>
</template>
