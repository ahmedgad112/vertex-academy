<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import ViewModeToggle from '@/Components/ViewModeToggle.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { useListViewMode } from '@/Composables/useListViewMode';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    course: Object,
    applicants: Object,
    batches: Array,
    filters: Object,
    statuses: Array,
});

const { links } = useAdminLinks();
const { t } = useLang();

const search = ref(props.filters.search || '');
const { viewMode } = useListViewMode('admin.course-applicants');
const selectedId = ref(null);
const batchFilter = ref(props.filters.batch || '');

const selected = computed(() => props.applicants.data.find((applicant) => applicant.id === selectedId.value) || null);

const statusLabel = (applicant) =>
    applicant?.application_status_label
    || applicant?.course_application?.status_label
    || (applicant?.application_status ? t(`enrollment.status.${applicant.application_status}`) : null)
    || '—';

const statusValue = (applicant) =>
    applicant?.application_status
    || applicant?.course_application?.status
    || null;

const applyFilters = (extra = {}) => {
    router.get(
        route('admin.users.applicants.course', props.course.id),
        {
            search: search.value || undefined,
            status: props.filters.status || undefined,
            batch: batchFilter.value || undefined,
            ...extra,
        },
        { preserveState: true, replace: true },
    );
};

watch(search, (value, oldValue) => {
    if (value === oldValue) {
        return;
    }

    clearTimeout(window.__courseApplicantSearchTimer);
    window.__courseApplicantSearchTimer = setTimeout(() => applyFilters(), 350);
});

const openApplicant = (applicant) => {
    selectedId.value = applicant.id;
};

const closeApplicant = () => {
    selectedId.value = null;
};

const statusTone = (status) => {
    if (status === 'active' || status === 'completed') {
        return 'bg-teal-mist text-teal-dark';
    }

    if (status === 'pending_payment') {
        return 'bg-gold/15 text-gold-muted';
    }

    if (status === 'cancelled') {
        return 'bg-red-50 text-red-700';
    }

    return 'bg-navy/5 text-navy-muted';
};
</script>

<template>
    <Head :title="`${course.title} · ${t('applicants.title')} · Admin`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted rtl:tracking-normal">
                    {{ t('applicants.eyebrow') }}
                </p>
                <h2 class="mt-1 font-display text-3xl font-semibold text-navy">{{ course.title }}</h2>
                <p class="mt-1 text-sm text-navy-muted">{{ t('applicants.course_applicants_intro') }}</p>
            </div>
        </template>

        <div class="px-4 py-8 sm:px-6 lg:px-8">
            <div class="mb-5 flex flex-wrap items-center gap-3">
                <Link
                    :href="route('admin.users.applicants')"
                    class="vx-btn vx-btn-sm vx-btn-tab"
                >
                    {{ t('applicants.back_to_courses') }}
                </Link>
                <span class="rounded-sm bg-navy/5 px-2 py-1 text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                    {{ course.status_label }}
                </span>
                <span class="rounded-sm bg-teal-mist px-2 py-1 text-xs font-semibold text-teal-dark">
                    {{ t('applicants.showing_count', { count: applicants.total }) }}
                </span>
            </div>

            <div class="mb-5 grid gap-3 sm:grid-cols-3">
                <div class="rounded-xl border border-navy/10 bg-white px-4 py-3">
                    <p class="text-xs uppercase tracking-[0.12em] text-navy-muted">{{ t('applicants.active_count') }}</p>
                    <p class="mt-1 font-display text-2xl font-semibold text-navy">{{ course.active_count }}</p>
                </div>
                <div class="rounded-xl border border-navy/10 bg-white px-4 py-3">
                    <p class="text-xs uppercase tracking-[0.12em] text-navy-muted">{{ t('applicants.completed_count') }}</p>
                    <p class="mt-1 font-display text-2xl font-semibold text-navy">{{ course.completed_count }}</p>
                </div>
                <div class="rounded-xl border border-navy/10 bg-white px-4 py-3">
                    <p class="text-xs uppercase tracking-[0.12em] text-navy-muted">{{ t('applicants.pending_count') }}</p>
                    <p class="mt-1 font-display text-2xl font-semibold text-navy">{{ course.pending_count }}</p>
                </div>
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
                    <select
                        v-model="batchFilter"
                        class="rounded-md border-navy/15 text-sm"
                        @change="applyFilters({ batch: batchFilter || undefined })"
                    >
                        <option value="">{{ t('applicants.all_batches') }}</option>
                        <option v-for="batch in batches" :key="batch.id" :value="batch.id">
                            {{ batch.name }} ({{ batch.students_count }})
                        </option>
                    </select>

                    <ViewModeToggle v-model="viewMode" />

                    <input
                        v-model="search"
                        type="search"
                        :placeholder="t('applicants.search')"
                        class="w-full rounded-sm border-navy/15 text-sm sm:w-64"
                    />
                </div>
            </div>

            <div v-if="viewMode === 'cards'" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <button
                    v-for="applicant in applicants.data"
                    :key="applicant.id"
                    type="button"
                    class="border border-navy/10 bg-white p-5 text-start transition hover:border-teal/40 hover:shadow-sm"
                    @click="openApplicant(applicant)"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate font-display text-xl font-semibold text-navy">{{ applicant.name }}</p>
                            <p class="mt-1 truncate text-sm text-navy-muted">{{ applicant.email }}</p>
                        </div>
                        <span class="shrink-0 rounded-sm px-2 py-1 text-[0.65rem] font-semibold uppercase tracking-[0.12em]" :class="statusTone(statusValue(applicant))">
                            {{ statusLabel(applicant) }}
                        </span>
                    </div>

                    <dl class="mt-4 space-y-2 text-sm">
                        <div class="flex justify-between gap-3">
                            <dt class="text-navy-muted">{{ t('applicants.phone') }}</dt>
                            <dd class="text-navy">{{ applicant.phone || '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-navy-muted">{{ t('applicants.batch') }}</dt>
                            <dd class="text-navy">{{ applicant.batch || '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-navy-muted">{{ t('applicants.applied_at') }}</dt>
                            <dd class="text-navy">{{ applicant.applied_at || '—' }}</dd>
                        </div>
                    </dl>

                    <p class="mt-4 text-xs font-semibold uppercase tracking-[0.14em] text-teal">
                        {{ t('applicants.view_details') }}
                    </p>
                </button>
            </div>

            <div v-else class="overflow-x-auto border border-navy/10 bg-white">
                <table class="min-w-full divide-y divide-navy/10 text-start text-sm">
                    <thead class="bg-ivory">
                        <tr>
                            <th class="px-4 py-3 font-semibold text-navy">{{ t('applicants.applicant') }}</th>
                            <th class="px-4 py-3 font-semibold text-navy">{{ t('applicants.phone') }}</th>
                            <th class="px-4 py-3 font-semibold text-navy">{{ t('applicants.batch') }}</th>
                            <th class="px-4 py-3 font-semibold text-navy">{{ t('applicants.latest_status') }}</th>
                            <th class="px-4 py-3 font-semibold text-navy">{{ t('applicants.applied_at') }}</th>
                            <th class="px-4 py-3 font-semibold text-navy">{{ t('applicants.action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-navy/10">
                        <tr v-for="applicant in applicants.data" :key="applicant.id">
                            <td class="px-4 py-3">
                                <p class="font-medium text-navy">{{ applicant.name }}</p>
                                <p class="text-xs text-navy-muted">{{ applicant.email }}</p>
                            </td>
                            <td class="px-4 py-3 text-navy-muted">{{ applicant.phone || '—' }}</td>
                            <td class="px-4 py-3 text-navy-muted">{{ applicant.batch || '—' }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-sm px-2 py-0.5 text-xs font-semibold" :class="statusTone(statusValue(applicant))">
                                    {{ statusLabel(applicant) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-navy-muted">{{ applicant.applied_at || '—' }}</td>
                            <td class="px-4 py-3">
                                <button
                                    type="button"
                                    class="text-xs font-semibold uppercase tracking-[0.12em] text-teal hover:text-navy"
                                    @click="openApplicant(applicant)"
                                >
                                    {{ t('applicants.view_details') }}
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <p v-if="!applicants.data.length" class="mt-6 text-sm text-navy-muted">{{ t('applicants.empty') }}</p>
        </div>

        <div v-if="selected" class="fixed inset-0 z-40 flex justify-end bg-black/40" @click.self="closeApplicant">
            <aside class="flex h-full w-full max-w-xl flex-col border-s border-navy/10 bg-vx-bg shadow-xl">
                <div class="flex items-start justify-between gap-3 border-b border-navy/10 bg-vx-surface px-5 py-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-gold-muted rtl:tracking-normal">
                            {{ t('applicants.detail_title') }}
                        </p>
                        <h3 class="mt-1 font-display text-2xl font-semibold text-navy">{{ selected.name }}</h3>
                        <p class="text-sm text-navy-muted">{{ selected.email }}</p>
                    </div>
                    <button type="button" class="rounded-md border border-navy/15 px-3 py-1.5 text-sm text-navy" @click="closeApplicant">
                        {{ t('applicants.close') }}
                    </button>
                </div>

                <div class="flex-1 space-y-6 overflow-y-auto px-5 py-5">
                    <section class="border border-navy/10 bg-white p-4">
                        <h4 class="text-xs font-semibold uppercase tracking-[0.14em] text-teal">{{ t('applicants.profile') }}</h4>
                        <dl class="mt-3 grid gap-3 sm:grid-cols-2">
                            <div>
                                <dt class="text-xs text-navy-muted">{{ t('applicants.phone') }}</dt>
                                <dd class="text-sm text-navy">{{ selected.phone || '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-navy-muted">{{ t('applicants.id_passport') }}</dt>
                                <dd class="font-mono text-sm text-navy">{{ selected.id_passport || '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-navy-muted">{{ t('applicants.affiliation') }}</dt>
                                <dd class="text-sm text-navy">{{ selected.affiliation || '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-navy-muted">{{ t('applicants.country') }}</dt>
                                <dd class="text-sm text-navy">{{ selected.country || '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-navy-muted">{{ t('applicants.batch') }}</dt>
                                <dd class="text-sm text-navy">{{ selected.batch || '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-navy-muted">{{ t('applicants.account_status') }}</dt>
                                <dd class="text-sm">
                                    <span
                                        class="rounded-sm px-2 py-0.5 text-xs font-semibold"
                                        :class="selected.is_active ? 'bg-teal-mist text-teal-dark' : 'bg-red-50 text-red-700'"
                                    >
                                        {{ selected.is_active ? t('applicants.active') : t('applicants.inactive') }}
                                    </span>
                                </dd>
                            </div>
                        </dl>
                    </section>

                    <section v-if="selected.course_application" class="border border-navy/10 bg-white p-4">
                        <h4 class="text-xs font-semibold uppercase tracking-[0.14em] text-teal">{{ t('applicants.this_course_application') }}</h4>
                        <dl class="mt-3 grid gap-3 sm:grid-cols-2">
                            <div>
                                <dt class="text-xs text-navy-muted">{{ t('applicants.latest_status') }}</dt>
                                <dd class="text-sm">
                                    <span class="rounded-sm px-2 py-0.5 text-xs font-semibold" :class="statusTone(selected.course_application.status)">
                                        {{ selected.course_application.status_label }}
                                    </span>
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs text-navy-muted">{{ t('applicants.applied_at') }}</dt>
                                <dd class="text-sm text-navy">{{ selected.course_application.applied_at || '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-navy-muted">{{ t('applicants.paid_at') }}</dt>
                                <dd class="text-sm text-navy">{{ selected.course_application.paid_at || '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-navy-muted">{{ t('applicants.amount_paid') }}</dt>
                                <dd class="text-sm text-navy">{{ selected.course_application.amount_paid || '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-navy-muted">{{ t('applicants.progress') }}</dt>
                                <dd class="text-sm text-navy">{{ selected.course_application.progress_percent }}%</dd>
                            </div>
                            <div class="sm:col-span-2">
                                <dt class="text-xs text-navy-muted">{{ t('applicants.payment_reference') }}</dt>
                                <dd class="text-sm text-navy">{{ selected.course_application.payment_reference || '—' }}</dd>
                            </div>
                        </dl>
                    </section>

                    <section class="border border-navy/10 bg-white p-4">
                        <div class="flex items-center justify-between gap-3">
                            <h4 class="text-xs font-semibold uppercase tracking-[0.14em] text-teal">{{ t('applicants.applications_list') }}</h4>
                            <span class="text-xs text-navy-muted">{{ selected.applications_count }}</span>
                        </div>

                        <div class="mt-3 space-y-3">
                            <article
                                v-for="application in selected.applications"
                                :key="application.id"
                                class="border border-navy/10 p-3"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <p class="font-medium text-navy">{{ application.course || '—' }}</p>
                                    <span class="rounded-sm px-2 py-0.5 text-xs font-semibold" :class="statusTone(application.status)">
                                        {{ application.status_label }}
                                    </span>
                                </div>
                                <dl class="mt-3 grid gap-2 text-sm sm:grid-cols-2">
                                    <div>
                                        <dt class="text-xs text-navy-muted">{{ t('applicants.applied_at') }}</dt>
                                        <dd class="text-navy">{{ application.applied_at || '—' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs text-navy-muted">{{ t('applicants.progress') }}</dt>
                                        <dd class="text-navy">{{ application.progress_percent }}%</dd>
                                    </div>
                                </dl>
                            </article>
                        </div>
                    </section>
                </div>

                <div class="border-t border-navy/10 bg-vx-surface px-5 py-4">
                    <Link
                        :href="route('admin.users.edit', selected.id)"
                        class="vx-btn vx-btn-sm vx-btn-solid"
                    >
                        {{ t('applicants.open_user') }}
                    </Link>
                </div>
            </aside>
        </div>
    </PortalLayout>
</template>
