<script setup>
import AppButton from '@/Components/AppButton.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import ViewModeToggle from '@/Components/ViewModeToggle.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { useListViewMode } from '@/Composables/useListViewMode';
import { Head, router } from '@inertiajs/vue3';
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

const clearSearch = () => {
    search.value = '';
};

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
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <AppButton :href="route('admin.users.applicants')" variant="outline" size="sm">
                        {{ t('applicants.back_to_courses') }}
                    </AppButton>
                    <div class="mt-3">
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted rtl:tracking-normal">
                            {{ t('applicants.eyebrow') }}
                        </p>
                        <h2 class="mt-1 font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">
                            {{ course.title }}
                        </h2>
                        <p class="mt-2 max-w-2xl text-sm leading-relaxed text-navy-muted">{{ t('applicants.course_applicants_intro') }}</p>
                    </div>
                </div>
            </div>
        </template>

        <div class="space-y-5 px-4 py-8 sm:px-6 lg:px-8">
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="vx-card px-5 py-4">
                    <p class="text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">{{ t('applicants.active_count') }}</p>
                    <p class="mt-2 font-display text-2xl font-semibold text-navy">
                        <span dir="ltr">{{ course.active_count }}</span>
                    </p>
                </div>
                <div class="vx-card px-5 py-4">
                    <p class="text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">{{ t('applicants.completed_count') }}</p>
                    <p class="mt-2 font-display text-2xl font-semibold text-navy">
                        <span dir="ltr">{{ course.completed_count }}</span>
                    </p>
                </div>
                <div class="vx-card px-5 py-4">
                    <p class="text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">{{ t('applicants.pending_count') }}</p>
                    <p class="mt-2 font-display text-2xl font-semibold text-navy">
                        <span dir="ltr">{{ course.pending_count }}</span>
                    </p>
                </div>
            </div>

            <div class="vx-card p-4 sm:p-5">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="inline-flex items-center rounded-full bg-navy/[0.06] px-3 py-1 text-xs font-semibold text-navy">
                            {{ t('applicants.showing_count', { count: applicants.total }) }}
                        </span>
                        <span class="inline-flex items-center rounded-full bg-navy/[0.06] px-3 py-1 text-[0.65rem] font-semibold uppercase tracking-[0.12em] text-navy-muted">
                            {{ course.status_label }}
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

                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                        <select
                            v-model="batchFilter"
                            class="rounded-xl border-navy/10 text-sm shadow-sm focus:border-teal/40 focus:ring-2 focus:ring-teal/20"
                            @change="applyFilters({ batch: batchFilter || undefined })"
                        >
                            <option value="">{{ t('applicants.all_batches') }}</option>
                            <option v-for="batch in batches" :key="batch.id" :value="batch.id">
                                {{ batch.name }} ({{ batch.students_count }})
                            </option>
                        </select>

                        <label class="relative block w-full sm:w-64">
                            <span class="sr-only">{{ t('applicants.search') }}</span>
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
                                :placeholder="t('applicants.search')"
                                class="w-full rounded-xl border-navy/10 bg-ivory/70 py-2.5 pe-10 ps-10 text-sm text-navy placeholder:text-navy-muted/80 shadow-sm transition focus:border-teal/40 focus:bg-white focus:ring-2 focus:ring-teal/20"
                                :aria-label="t('applicants.search')"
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
            </div>

            <div
                v-if="!applicants.data?.length"
                class="vx-card px-6 py-14 text-center text-sm text-navy-muted"
            >
                {{ t('applicants.empty') }}
            </div>

            <div v-else-if="viewMode === 'cards'" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <button
                    v-for="applicant in applicants.data"
                    :key="applicant.id"
                    type="button"
                    class="vx-card vx-card-hover flex flex-col p-5 text-start"
                    @click="openApplicant(applicant)"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate font-display text-lg font-semibold text-navy">{{ applicant.name }}</p>
                            <p class="mt-0.5 truncate text-sm text-navy-muted">
                                <span dir="ltr">{{ applicant.email }}</span>
                            </p>
                        </div>
                        <span
                            class="shrink-0 rounded-full px-2.5 py-1 text-[0.65rem] font-semibold uppercase tracking-[0.12em]"
                            :class="statusTone(statusValue(applicant))"
                        >
                            {{ statusLabel(applicant) }}
                        </span>
                    </div>

                    <dl class="mt-4 space-y-2.5 text-sm">
                        <div class="flex justify-between gap-3 text-start">
                            <dt class="text-navy-muted">{{ t('applicants.phone') }}</dt>
                            <dd class="text-navy"><span dir="ltr">{{ applicant.phone || '—' }}</span></dd>
                        </div>
                        <div class="flex justify-between gap-3 text-start">
                            <dt class="text-navy-muted">{{ t('applicants.batch') }}</dt>
                            <dd class="text-navy">{{ applicant.batch || '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-3 text-start">
                            <dt class="text-navy-muted">{{ t('applicants.applied_at') }}</dt>
                            <dd class="text-navy"><span dir="ltr">{{ applicant.applied_at || '—' }}</span></dd>
                        </div>
                    </dl>

                    <div class="mt-auto border-t border-navy/8 pt-4">
                        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-teal">
                            {{ t('applicants.view_details') }}
                        </p>
                    </div>
                </button>
            </div>

            <div v-else class="vx-card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-start text-sm">
                        <thead class="border-b border-navy/10 bg-ivory/90">
                            <tr>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('applicants.applicant') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('applicants.phone') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('applicants.batch') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('applicants.latest_status') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('applicants.applied_at') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('applicants.action') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-navy/8">
                            <tr
                                v-for="applicant in applicants.data"
                                :key="applicant.id"
                                class="transition hover:bg-teal-mist/30"
                            >
                                <td class="px-5 py-4 text-start">
                                    <p class="font-medium text-navy">{{ applicant.name }}</p>
                                    <p class="mt-0.5 text-xs text-navy-muted">
                                        <span dir="ltr">{{ applicant.email }}</span>
                                    </p>
                                </td>
                                <td class="px-5 py-4 text-start text-navy-muted">
                                    <span dir="ltr">{{ applicant.phone || '—' }}</span>
                                </td>
                                <td class="px-5 py-4 text-start text-navy-muted">{{ applicant.batch || '—' }}</td>
                                <td class="px-5 py-4 text-start">
                                    <span
                                        class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold"
                                        :class="statusTone(statusValue(applicant))"
                                    >
                                        {{ statusLabel(applicant) }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-start text-navy-muted">
                                    <span dir="ltr">{{ applicant.applied_at || '—' }}</span>
                                </td>
                                <td class="px-5 py-4 text-start">
                                    <AppButton variant="soft" size="sm" @click="openApplicant(applicant)">
                                        {{ t('applicants.view_details') }}
                                    </AppButton>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div v-if="selected" class="fixed inset-0 z-40 flex justify-end bg-black/40" @click.self="closeApplicant">
            <aside class="flex h-full w-full max-w-xl flex-col border-s border-navy/10 bg-vx-bg shadow-xl">
                <div class="flex items-start justify-between gap-3 border-b border-navy/10 bg-vx-surface px-5 py-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-gold-muted rtl:tracking-normal">
                            {{ t('applicants.detail_title') }}
                        </p>
                        <h3 class="mt-1 font-display text-2xl font-semibold text-navy">{{ selected.name }}</h3>
                        <p class="text-sm text-navy-muted">
                            <span dir="ltr">{{ selected.email }}</span>
                        </p>
                    </div>
                    <AppButton variant="outline" size="sm" @click="closeApplicant">{{ t('applicants.close') }}</AppButton>
                </div>

                <div class="flex-1 space-y-4 overflow-y-auto px-5 py-5">
                    <section class="vx-card overflow-hidden">
                        <div class="border-b border-navy/8 px-5 py-3">
                            <h4 class="text-xs font-semibold uppercase tracking-[0.14em] text-teal">{{ t('applicants.profile') }}</h4>
                        </div>
                        <dl class="grid gap-px bg-navy/5 sm:grid-cols-2">
                            <div class="bg-white px-5 py-3.5">
                                <dt class="text-xs text-navy-muted">{{ t('applicants.phone') }}</dt>
                                <dd class="mt-1 text-sm text-navy"><span dir="ltr">{{ selected.phone || '—' }}</span></dd>
                            </div>
                            <div class="bg-white px-5 py-3.5">
                                <dt class="text-xs text-navy-muted">{{ t('applicants.id_passport') }}</dt>
                                <dd class="mt-1 font-mono text-sm text-navy"><span dir="ltr">{{ selected.id_passport || '—' }}</span></dd>
                            </div>
                            <div class="bg-white px-5 py-3.5">
                                <dt class="text-xs text-navy-muted">{{ t('applicants.affiliation') }}</dt>
                                <dd class="mt-1 text-sm text-navy">{{ selected.affiliation || '—' }}</dd>
                            </div>
                            <div class="bg-white px-5 py-3.5">
                                <dt class="text-xs text-navy-muted">{{ t('applicants.country') }}</dt>
                                <dd class="mt-1 text-sm text-navy">{{ selected.country || '—' }}</dd>
                            </div>
                            <div class="bg-white px-5 py-3.5">
                                <dt class="text-xs text-navy-muted">{{ t('applicants.batch') }}</dt>
                                <dd class="mt-1 text-sm text-navy">{{ selected.batch || '—' }}</dd>
                            </div>
                            <div class="bg-white px-5 py-3.5">
                                <dt class="text-xs text-navy-muted">{{ t('applicants.account_status') }}</dt>
                                <dd class="mt-1 text-sm">
                                    <span
                                        class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                        :class="selected.is_active ? 'bg-teal-mist text-teal-dark' : 'bg-red-50 text-red-700'"
                                    >
                                        {{ selected.is_active ? t('applicants.active') : t('applicants.inactive') }}
                                    </span>
                                </dd>
                            </div>
                        </dl>
                    </section>

                    <section v-if="selected.course_application" class="vx-card overflow-hidden">
                        <div class="border-b border-navy/8 px-5 py-3">
                            <h4 class="text-xs font-semibold uppercase tracking-[0.14em] text-teal">{{ t('applicants.this_course_application') }}</h4>
                        </div>
                        <dl class="grid gap-px bg-navy/5 sm:grid-cols-2">
                            <div class="bg-white px-5 py-3.5">
                                <dt class="text-xs text-navy-muted">{{ t('applicants.latest_status') }}</dt>
                                <dd class="mt-1 text-sm">
                                    <span
                                        class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                        :class="statusTone(selected.course_application.status)"
                                    >
                                        {{ selected.course_application.status_label }}
                                    </span>
                                </dd>
                            </div>
                            <div class="bg-white px-5 py-3.5">
                                <dt class="text-xs text-navy-muted">{{ t('applicants.applied_at') }}</dt>
                                <dd class="mt-1 text-sm text-navy"><span dir="ltr">{{ selected.course_application.applied_at || '—' }}</span></dd>
                            </div>
                            <div class="bg-white px-5 py-3.5">
                                <dt class="text-xs text-navy-muted">{{ t('applicants.paid_at') }}</dt>
                                <dd class="mt-1 text-sm text-navy"><span dir="ltr">{{ selected.course_application.paid_at || '—' }}</span></dd>
                            </div>
                            <div class="bg-white px-5 py-3.5">
                                <dt class="text-xs text-navy-muted">{{ t('applicants.amount_paid') }}</dt>
                                <dd class="mt-1 text-sm text-navy"><span dir="ltr">{{ selected.course_application.amount_paid || '—' }}</span></dd>
                            </div>
                            <div class="bg-white px-5 py-3.5">
                                <dt class="text-xs text-navy-muted">{{ t('applicants.progress') }}</dt>
                                <dd class="mt-1 text-sm text-navy"><span dir="ltr">{{ selected.course_application.progress_percent }}%</span></dd>
                            </div>
                            <div class="bg-white px-5 py-3.5 sm:col-span-2">
                                <dt class="text-xs text-navy-muted">{{ t('applicants.payment_reference') }}</dt>
                                <dd class="mt-1 font-mono text-sm text-navy"><span dir="ltr">{{ selected.course_application.payment_reference || '—' }}</span></dd>
                            </div>
                        </dl>
                    </section>

                    <section class="vx-card overflow-hidden">
                        <div class="flex items-center justify-between border-b border-navy/8 px-5 py-3">
                            <h4 class="text-xs font-semibold uppercase tracking-[0.14em] text-teal">{{ t('applicants.applications_list') }}</h4>
                            <span class="rounded-full bg-navy/[0.06] px-2.5 py-1 text-xs font-semibold text-navy">
                                {{ selected.applications_count }}
                            </span>
                        </div>

                        <div class="divide-y divide-navy/8">
                            <article
                                v-for="application in selected.applications"
                                :key="application.id"
                                class="px-5 py-4"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <p class="font-medium text-navy">{{ application.course || '—' }}</p>
                                    <span
                                        class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                        :class="statusTone(application.status)"
                                    >
                                        {{ application.status_label }}
                                    </span>
                                </div>
                                <dl class="mt-3 grid gap-2 text-sm sm:grid-cols-2">
                                    <div>
                                        <dt class="text-xs text-navy-muted">{{ t('applicants.applied_at') }}</dt>
                                        <dd class="text-navy"><span dir="ltr">{{ application.applied_at || '—' }}</span></dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs text-navy-muted">{{ t('applicants.progress') }}</dt>
                                        <dd class="text-navy"><span dir="ltr">{{ application.progress_percent }}%</span></dd>
                                    </div>
                                </dl>
                            </article>
                        </div>
                    </section>
                </div>

                <div class="border-t border-navy/10 bg-vx-surface px-5 py-4">
                    <AppButton :href="route('admin.users.edit', selected.id)" variant="solid" size="sm">
                        {{ t('applicants.open_user') }}
                    </AppButton>
                </div>
            </aside>
        </div>
    </PortalLayout>
</template>
