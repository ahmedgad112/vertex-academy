<script setup>
import AppButton from '@/Components/AppButton.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import ViewModeToggle from '@/Components/ViewModeToggle.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { useListViewMode } from '@/Composables/useListViewMode';
import { Head, router, usePage } from '@inertiajs/vue3';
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

const clearSearch = () => {
    search.value = '';
};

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
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted rtl:tracking-normal">
                        {{ t('applicants.eyebrow') }}
                    </p>
                    <h2 class="mt-1 font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">
                        {{ t('applicants.title') }}
                    </h2>
                    <p class="mt-2 max-w-2xl text-sm leading-relaxed text-navy-muted">{{ t('applicants.courses_intro') }}</p>
                </div>
            </div>
        </template>

        <div class="space-y-5 px-4 py-8 sm:px-6 lg:px-8">
            <div
                v-if="page.props.flash?.success"
                class="rounded-xl border border-teal/30 bg-teal-mist px-4 py-3 text-sm text-teal-dark"
            >
                {{ page.props.flash.success }}
            </div>

            <div class="vx-card p-4 sm:p-5">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex flex-wrap items-center gap-3">
                        <span
                            class="inline-flex items-center rounded-full bg-navy/[0.06] px-3 py-1 text-xs font-semibold text-navy"
                        >
                            {{ t('admin.learners.count', { count: courses.total || courses.data?.length || 0 }) }}
                        </span>
                        <ViewModeToggle v-model="viewMode" />
                        <div class="flex flex-wrap gap-1.5">
                            <AppButton
                                variant="tab"
                                :active="!filters.status"
                                @click="applyFilters({ status: undefined })"
                            >
                                {{ t('applicants.all_statuses') }}
                            </AppButton>
                            <AppButton
                                v-for="status in statuses"
                                :key="status.value"
                                variant="tab"
                                :active="filters.status === status.value"
                                @click="applyFilters({ status: status.value })"
                            >
                                {{ status.label }}
                            </AppButton>
                        </div>
                    </div>

                    <label class="relative block w-full lg:max-w-md">
                        <span class="sr-only">{{ t('applicants.search_courses') }}</span>
                        <span class="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-3 text-navy-muted">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                <path
                                    d="M8.5 3a5.5 5.5 0 1 1 0 11 5.5 5.5 0 0 1 0-11Z"
                                    stroke="currentColor"
                                    stroke-width="1.6"
                                />
                                <path
                                    d="M13.2 13.2 17 17"
                                    stroke="currentColor"
                                    stroke-width="1.6"
                                    stroke-linecap="round"
                                />
                            </svg>
                        </span>
                        <input
                            v-model="search"
                            type="search"
                            :placeholder="t('applicants.search_courses')"
                            class="w-full rounded-xl border-navy/10 bg-ivory/70 py-2.5 pe-10 ps-10 text-sm text-navy placeholder:text-navy-muted/80 shadow-sm transition focus:border-teal/40 focus:bg-white focus:ring-2 focus:ring-teal/20"
                            :aria-label="t('applicants.search_courses')"
                        />
                        <button
                            v-if="search"
                            type="button"
                            class="absolute inset-y-0 end-0 flex items-center pe-3 text-navy-muted transition hover:text-navy"
                            :aria-label="t('admin.learners.search_clear')"
                            @click="clearSearch"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                <path d="M6 6l8 8M14 6l-8 8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
                            </svg>
                        </button>
                    </label>
                </div>
            </div>

            <div
                v-if="!courses.data?.length"
                class="vx-card px-6 py-14 text-center text-sm text-navy-muted"
            >
                {{ t('applicants.empty_courses') }}
            </div>

            <div v-else-if="viewMode === 'cards'" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <article
                    v-for="course in courses.data"
                    :key="course.id"
                    class="vx-card vx-card-hover flex flex-col p-5 text-start"
                >
                    <div class="flex items-start justify-between gap-3">
                        <p class="font-display text-lg font-semibold text-navy">{{ course.title }}</p>
                        <span class="shrink-0 rounded-full bg-navy/[0.06] px-2.5 py-1 text-[0.65rem] font-semibold uppercase tracking-[0.12em] text-navy-muted">
                            {{ course.status_label }}
                        </span>
                    </div>

                    <dl class="mt-4 space-y-2.5 text-sm">
                        <div class="flex justify-between gap-3 text-start">
                            <dt class="text-navy-muted">{{ t('applicants.applicants_count') }}</dt>
                            <dd class="font-semibold text-navy"><span dir="ltr">{{ course.applicants_count }}</span></dd>
                        </div>
                        <div class="flex justify-between gap-3 text-start">
                            <dt class="text-navy-muted">{{ t('applicants.pending_count') }}</dt>
                            <dd class="text-navy"><span dir="ltr">{{ course.pending_count }}</span></dd>
                        </div>
                        <div class="flex justify-between gap-3 text-start">
                            <dt class="text-navy-muted">{{ t('applicants.active_count') }}</dt>
                            <dd class="text-navy"><span dir="ltr">{{ course.active_count }}</span></dd>
                        </div>
                        <div class="flex justify-between gap-3 text-start">
                            <dt class="text-navy-muted">{{ t('applicants.completed_count') }}</dt>
                            <dd class="text-navy"><span dir="ltr">{{ course.completed_count }}</span></dd>
                        </div>
                        <div class="flex justify-between gap-3 text-start">
                            <dt class="text-navy-muted">{{ t('applicants.latest_application') }}</dt>
                            <dd class="text-navy"><span dir="ltr">{{ course.latest_applied_at || '—' }}</span></dd>
                        </div>
                    </dl>

                    <div class="mt-4 space-y-2">
                        <label class="block text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                            {{ t('applicants.filter_batch') }}
                        </label>
                        <select
                            class="w-full rounded-xl border-navy/10 text-sm shadow-sm focus:border-teal/40 focus:ring-2 focus:ring-teal/20"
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

                    <div class="mt-auto border-t border-navy/8 pt-4">
                        <AppButton
                            variant="soft"
                            size="sm"
                            @click="openCourse(course, batchChoice[course.id] || null)"
                        >
                            {{ t('applicants.open_course') }}
                        </AppButton>
                    </div>
                </article>
            </div>

            <div v-else class="vx-card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-start text-sm">
                        <thead class="border-b border-navy/10 bg-ivory/90">
                            <tr>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('applicants.course') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('applicants.filter_batch') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('applicants.applicants_count') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('applicants.active_count') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('applicants.completed_count') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('applicants.latest_application') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('applicants.action') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-navy/8">
                            <tr
                                v-for="course in courses.data"
                                :key="course.id"
                                class="transition hover:bg-teal-mist/30"
                            >
                                <td class="px-5 py-4 text-start font-medium text-navy">{{ course.title }}</td>
                                <td class="px-5 py-4 text-start">
                                    <select
                                        class="w-full min-w-40 rounded-xl border-navy/10 text-sm shadow-sm focus:border-teal/40 focus:ring-2 focus:ring-teal/20"
                                        :value="batchChoice[course.id] || ''"
                                        @change="onBatchChange(course, $event)"
                                    >
                                        <option value="">{{ t('applicants.all_batches') }}</option>
                                        <option v-for="batch in course.batches" :key="batch.id" :value="batch.id">
                                            {{ batch.name }} ({{ batch.students_count }})
                                        </option>
                                    </select>
                                </td>
                                <td class="px-5 py-4 text-start text-navy-muted">
                                    <span dir="ltr">{{ course.applicants_count }}</span>
                                </td>
                                <td class="px-5 py-4 text-start text-navy-muted">
                                    <span dir="ltr">{{ course.active_count }}</span>
                                </td>
                                <td class="px-5 py-4 text-start text-navy-muted">
                                    <span dir="ltr">{{ course.completed_count }}</span>
                                </td>
                                <td class="px-5 py-4 text-start text-navy-muted">
                                    <span dir="ltr">{{ course.latest_applied_at || '—' }}</span>
                                </td>
                                <td class="px-5 py-4 text-start">
                                    <AppButton
                                        variant="soft"
                                        size="sm"
                                        @click="openCourse(course, batchChoice[course.id] || null)"
                                    >
                                        {{ t('applicants.open_course') }}
                                    </AppButton>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </PortalLayout>
</template>
