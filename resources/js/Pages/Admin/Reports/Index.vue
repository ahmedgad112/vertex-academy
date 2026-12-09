<script setup>
import AppButton from '@/Components/AppButton.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { Head, router } from '@inertiajs/vue3';
import { computed, reactive } from 'vue';


const props = defineProps({
    summary: { type: Object, required: true },
    learnersPerBatch: { type: Array, default: () => [] },
    people: { type: Object, default: () => ({ nationalities: [], job_titles: [], unknown_nationality: 0 }) },
    enrollmentsPerCourse: { type: Array, default: () => [] },
    certificates: { type: Object, required: true },
    attendance: { type: Object, required: true },
    batchOptions: { type: Array, default: () => [] },
    courseOptions: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const { links } = useAdminLinks();
const { t } = useLang();

const form = reactive({
    from: props.filters.from || '',
    to: props.filters.to || '',
    batch_id: props.filters.batch_id ? String(props.filters.batch_id) : '',
    course_id: props.filters.course_id ? String(props.filters.course_id) : '',
});

const applyFilters = () => {
    router.get(
        route('admin.reports.index'),
        {
            from: form.from || undefined,
            to: form.to || undefined,
            batch_id: form.batch_id || undefined,
            course_id: form.course_id || undefined,
        },
        { preserveState: true, replace: true },
    );
};

const clearFilters = () => {
    form.from = '';
    form.to = '';
    form.batch_id = '';
    form.course_id = '';
    applyFilters();
};

const maxLearners = computed(() =>
    Math.max(1, ...props.learnersPerBatch.map((row) => Number(row.learners) || 0)),
);

const maxEnrollments = computed(() =>
    Math.max(1, ...props.enrollmentsPerCourse.map((row) => Number(row.enrollments) || 0)),
);

const attendanceTotal = computed(() => Math.max(1, Number(props.attendance.total) || 0));

/** Exact share for stacked bars (no minimum width, so zero stays empty). */
const stackWidth = (value, rows) => `${(Number(value) / Math.max(1, ...rows.map((row) => row.total))) * 100}%`;

const barWidth = (value, max) => `${Math.max(4, Math.round((Number(value) / max) * 100))}%`;

const detailHref = (section, extra = {}) => {
    const params = {};
    if (form.from) { params.from = form.from; }
    if (form.to) { params.to = form.to; }
    if (form.batch_id) { params.batch_id = form.batch_id; }
    if (form.course_id) { params.course_id = form.course_id; }
    Object.assign(params, extra);

    return route('admin.reports.show', { section, ...params });
};
</script>

<template>
    <Head :title="`${t('admin.reports.title')} · ${t('portal.admin')}`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted rtl:tracking-normal">
                    {{ t('portal.section.reports') }}
                </p>
                <h2 class="mt-1 font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">
                    {{ t('admin.reports.title') }}
                </h2>
                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-navy-muted">
                    {{ t('admin.reports.lead') }}
                </p>
            </div>
        </template>

        <div class="space-y-5 px-4 py-8 sm:px-6 lg:px-8">
            <form class="vx-card p-4 sm:p-5" @submit.prevent="applyFilters">
                <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-5">
                    <label class="block text-sm">
                        <span class="mb-1 block text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                            {{ t('admin.reports.filter.from') }}
                        </span>
                        <input
                            v-model="form.from"
                            type="date"
                            class="w-full rounded-xl border-navy/10 bg-ivory/70 text-sm text-navy shadow-sm focus:border-teal/40 focus:bg-white focus:ring-2 focus:ring-teal/20"
                        />
                    </label>
                    <label class="block text-sm">
                        <span class="mb-1 block text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                            {{ t('admin.reports.filter.to') }}
                        </span>
                        <input
                            v-model="form.to"
                            type="date"
                            class="w-full rounded-xl border-navy/10 bg-ivory/70 text-sm text-navy shadow-sm focus:border-teal/40 focus:bg-white focus:ring-2 focus:ring-teal/20"
                        />
                    </label>
                    <label class="block text-sm">
                        <span class="mb-1 block text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                            {{ t('admin.reports.filter.batch') }}
                        </span>
                        <select
                            v-model="form.batch_id"
                            class="w-full rounded-xl border-navy/10 bg-ivory/70 text-sm text-navy shadow-sm focus:border-teal/40 focus:bg-white focus:ring-2 focus:ring-teal/20"
                        >
                            <option value="">{{ t('admin.reports.filter.batch_all') }}</option>
                            <option v-for="batch in batchOptions" :key="batch.id" :value="String(batch.id)">
                                {{ batch.name }}
                            </option>
                        </select>
                    </label>
                    <label class="block text-sm">
                        <span class="mb-1 block text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                            {{ t('admin.reports.filter.course') }}
                        </span>
                        <select
                            v-model="form.course_id"
                            class="w-full rounded-xl border-navy/10 bg-ivory/70 text-sm text-navy shadow-sm focus:border-teal/40 focus:bg-white focus:ring-2 focus:ring-teal/20"
                        >
                            <option value="">{{ t('admin.reports.filter.course_all') }}</option>
                            <option v-for="course in courseOptions" :key="course.id" :value="String(course.id)">
                                {{ course.title }}
                            </option>
                        </select>
                    </label>
                    <div class="flex items-end gap-2">
                        <AppButton type="submit" size="sm">{{ t('admin.reports.filter.apply') }}</AppButton>
                        <AppButton type="button" variant="outline" size="sm" @click="clearFilters">
                            {{ t('admin.reports.filter.clear') }}
                        </AppButton>
                    </div>
                </div>
            </form>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <AppButton :href="detailHref('revenue')" variant="soft" class="vx-card block h-auto p-5 text-start hover:bg-teal-mist/40">
                    <p class="text-xs uppercase tracking-[0.14em] text-navy-muted">{{ t('admin.reports.summary.revenue') }}</p>
                    <p class="mt-2 font-display text-3xl font-semibold tracking-tight text-navy" dir="ltr">
                        {{ summary.revenue_label }}
                    </p>
                </AppButton>
                <AppButton :href="detailHref('paid-enrollments')" variant="soft" class="vx-card block h-auto p-5 text-start hover:bg-teal-mist/40">
                    <p class="text-xs uppercase tracking-[0.14em] text-navy-muted">{{ t('admin.reports.summary.paid_enrollments') }}</p>
                    <p class="mt-2 font-display text-3xl font-semibold tracking-tight text-navy" dir="ltr">
                        {{ summary.paid_enrollments }}
                    </p>
                </AppButton>
                <AppButton :href="detailHref('learners')" variant="soft" class="vx-card block h-auto p-5 text-start hover:bg-teal-mist/40">
                    <p class="text-xs uppercase tracking-[0.14em] text-navy-muted">{{ t('admin.reports.summary.learners') }}</p>
                    <p class="mt-2 font-display text-3xl font-semibold tracking-tight text-navy" dir="ltr">
                        {{ summary.learners_total }}
                    </p>
                </AppButton>
                <AppButton :href="detailHref('active-enrollments')" variant="soft" class="vx-card block h-auto p-5 text-start hover:bg-teal-mist/40">
                    <p class="text-xs uppercase tracking-[0.14em] text-navy-muted">{{ t('admin.reports.summary.active_enrollments') }}</p>
                    <p class="mt-2 font-display text-3xl font-semibold tracking-tight text-navy" dir="ltr">
                        {{ summary.active_enrollments }}
                    </p>
                </AppButton>
                <AppButton :href="detailHref('pending-payments')" variant="soft" class="vx-card block h-auto p-5 text-start hover:bg-teal-mist/40">
                    <p class="text-xs uppercase tracking-[0.14em] text-navy-muted">{{ t('admin.reports.summary.pending') }}</p>
                    <p class="mt-2 font-display text-3xl font-semibold tracking-tight text-navy" dir="ltr">
                        {{ summary.pending_payments }}
                    </p>
                </AppButton>
                <AppButton :href="detailHref('certificates', { status: 'published' })" variant="soft" class="vx-card block h-auto p-5 text-start hover:bg-teal-mist/40">
                    <p class="text-xs uppercase tracking-[0.14em] text-navy-muted">{{ t('admin.reports.summary.certificates') }}</p>
                    <p class="mt-2 font-display text-3xl font-semibold tracking-tight text-navy" dir="ltr">
                        {{ summary.certificates_published }}
                    </p>
                </AppButton>
                <AppButton :href="detailHref('courses')" variant="soft" class="vx-card block h-auto p-5 text-start hover:bg-teal-mist/40">
                    <p class="text-xs uppercase tracking-[0.14em] text-navy-muted">{{ t('admin.reports.summary.courses') }}</p>
                    <p class="mt-2 font-display text-3xl font-semibold tracking-tight text-navy" dir="ltr">
                        {{ summary.courses_total }}
                    </p>
                </AppButton>
                <AppButton :href="detailHref('batches')" variant="soft" class="vx-card block h-auto p-5 text-start hover:bg-teal-mist/40">
                    <p class="text-xs uppercase tracking-[0.14em] text-navy-muted">{{ t('admin.reports.summary.batches') }}</p>
                    <p class="mt-2 font-display text-3xl font-semibold tracking-tight text-navy" dir="ltr">
                        {{ summary.batches_total }}
                    </p>
                </AppButton>
            </div>

            <!-- Who our people are: nationality and job title -->
            <div class="grid gap-5 xl:grid-cols-2">
                <section v-for="block in [
                    { key: 'nationalities', title: t('admin.reports.people.nationalities'), rows: people.nationalities },
                    { key: 'job_titles', title: t('admin.reports.people.job_titles'), rows: people.job_titles },
                ]" :key="block.key" class="vx-card overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-navy/8 px-5 py-4 sm:px-6">
                        <h3 class="font-display text-xl font-semibold text-navy">{{ block.title }}</h3>
                        <div class="flex items-center gap-3 text-xs text-navy-muted">
                            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-teal" />{{ t('admin.reports.people.learners') }}</span>
                            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-gold" />{{ t('admin.reports.people.instructors') }}</span>
                        </div>
                    </div>
                    <p v-if="!block.rows.length" class="px-5 py-10 text-sm text-navy-muted sm:px-6">{{ t('admin.reports.people.empty') }}</p>
                    <ul v-else class="max-h-[26rem] divide-y divide-navy/8 overflow-y-auto">
                        <li v-for="row in block.rows" :key="row.key" class="px-5 py-3 sm:px-6">
                            <div class="flex items-center justify-between gap-3 text-sm">
                                <span class="truncate font-medium text-navy">{{ row.label }}</span>
                                <span class="shrink-0 font-mono text-navy" dir="ltr">{{ row.total }}</span>
                            </div>
                            <div class="mt-2 flex h-2 overflow-hidden rounded-full bg-navy/[0.06]">
                                <div class="h-full bg-teal" :style="{ width: stackWidth(row.learners, block.rows) }" />
                                <div class="h-full bg-gold" :style="{ width: stackWidth(row.instructors, block.rows) }" />
                            </div>
                            <p class="mt-1 text-[0.7rem] text-navy-muted">
                                {{ t('admin.reports.people.split', { learners: row.learners, instructors: row.instructors }) }}
                            </p>
                        </li>
                    </ul>
                    <p v-if="block.key === 'nationalities' && people.unknown_nationality" class="border-t border-navy/8 px-5 py-3 text-xs text-navy-muted sm:px-6">
                        {{ t('admin.reports.people.unknown', { count: people.unknown_nationality }) }}
                    </p>
                </section>
            </div>

            <div class="grid gap-5 xl:grid-cols-2">
                <section class="vx-card overflow-hidden">
                    <div class="border-b border-navy/8 px-5 py-4 sm:px-6">
                        <h3 class="font-display text-xl font-semibold text-navy">{{ t('admin.reports.learners_per_batch') }}</h3>
                    </div>
                    <div v-if="!learnersPerBatch.length" class="px-5 py-10 text-sm text-navy-muted sm:px-6">
                        {{ t('admin.reports.empty.batches') }}
                    </div>
                    <ul v-else class="divide-y divide-navy/8">
                        <li
                            v-for="row in learnersPerBatch"
                            :key="row.id"
                            class="flex items-center gap-4 px-5 py-3.5 transition hover:bg-teal-mist/30 sm:px-6"
                        >
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-3 text-sm">
                                    <AppButton :href="detailHref('batch-learners', { batch_id: row.id })" variant="ghost" size="sm" class="truncate font-medium text-navy hover:text-teal-dark">
                                        {{ row.name }}
                                    </AppButton>
                                    <span class="shrink-0 font-mono text-navy" dir="ltr">{{ row.learners }}</span>
                                </div>
                                <div class="mt-2 h-2 overflow-hidden rounded-full bg-navy/[0.06]">
                                    <div
                                        class="h-full rounded-full bg-teal"
                                        :style="{ width: barWidth(row.learners, maxLearners) }"
                                    />
                                </div>
                            </div>
                        </li>
                    </ul>
                </section>

                <section class="vx-card overflow-hidden">
                    <div class="border-b border-navy/8 px-5 py-4 sm:px-6">
                        <h3 class="font-display text-xl font-semibold text-navy">{{ t('admin.reports.enrollments_per_course') }}</h3>
                    </div>
                    <div v-if="!enrollmentsPerCourse.length" class="px-5 py-10 text-sm text-navy-muted sm:px-6">
                        {{ t('admin.reports.empty.courses') }}
                    </div>
                    <ul v-else class="divide-y divide-navy/8">
                        <li
                            v-for="row in enrollmentsPerCourse"
                            :key="row.id"
                            class="flex items-center gap-4 px-5 py-3.5 transition hover:bg-teal-mist/30 sm:px-6"
                        >
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-3 text-sm">
                                    <AppButton :href="detailHref('course-enrollments', { course_id: row.id })" variant="ghost" size="sm" class="truncate font-medium text-navy hover:text-teal-dark">
                                        {{ row.title }}
                                    </AppButton>
                                    <span class="shrink-0 font-mono text-navy" dir="ltr">{{ row.enrollments }}</span>
                                </div>
                                <div class="mt-2 h-2 overflow-hidden rounded-full bg-navy/[0.06]">
                                    <div
                                        class="h-full rounded-full bg-gold"
                                        :style="{ width: barWidth(row.enrollments, maxEnrollments) }"
                                    />
                                </div>
                            </div>
                        </li>
                    </ul>
                </section>
            </div>

            <div class="grid gap-5 xl:grid-cols-2">
                <section class="vx-card overflow-hidden">
                    <div class="border-b border-navy/8 px-5 py-4 sm:px-6">
                        <h3 class="font-display text-xl font-semibold text-navy">{{ t('admin.reports.certificates_title') }}</h3>
                    </div>
                    <dl class="grid gap-px bg-navy/5 sm:grid-cols-3">
                        <AppButton :href="detailHref('certificates', { status: 'published' })" variant="ghost" class="block h-auto bg-white px-5 py-5 text-start hover:bg-teal-mist/40">
                            <dt class="text-xs uppercase tracking-[0.12em] text-navy-muted">{{ t('admin.reports.certificates.published') }}</dt>
                            <dd class="mt-2 font-display text-2xl font-semibold text-navy" dir="ltr">{{ certificates.published }}</dd>
                        </AppButton>
                        <AppButton :href="detailHref('certificates', { status: 'unpublished' })" variant="ghost" class="block h-auto bg-white px-5 py-5 text-start hover:bg-teal-mist/40">
                            <dt class="text-xs uppercase tracking-[0.12em] text-navy-muted">{{ t('admin.reports.certificates.unpublished') }}</dt>
                            <dd class="mt-2 font-display text-2xl font-semibold text-navy" dir="ltr">{{ certificates.unpublished }}</dd>
                        </AppButton>
                        <AppButton :href="detailHref('certificates', { status: 'all' })" variant="ghost" class="block h-auto bg-white px-5 py-5 text-start hover:bg-teal-mist/40">
                            <dt class="text-xs uppercase tracking-[0.12em] text-navy-muted">{{ t('admin.reports.certificates.total') }}</dt>
                            <dd class="mt-2 font-display text-2xl font-semibold text-navy" dir="ltr">{{ certificates.total }}</dd>
                        </AppButton>
                    </dl>
                </section>

                <section class="vx-card overflow-hidden">
                    <div class="flex items-center justify-between border-b border-navy/8 px-5 py-4 sm:px-6">
                        <h3 class="font-display text-xl font-semibold text-navy">{{ t('admin.reports.attendance_title') }}</h3>
                        <AppButton :href="detailHref('attendance')" variant="outline" size="sm">
                            {{ t('admin.reports.detail.view_all') }}
                        </AppButton>
                    </div>
                    <div class="space-y-4 px-5 py-5 sm:px-6">
                        <div>
                            <div class="mb-1 flex justify-between text-sm">
                                <AppButton :href="detailHref('attendance', { status: 'present' })" variant="ghost" size="sm" class="text-navy-muted hover:text-teal-dark">
                                    {{ t('attendance.status.present') }}
                                </AppButton>
                                <span class="font-mono text-navy" dir="ltr">{{ attendance.present }}</span>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-navy/[0.06]">
                                <div class="h-full rounded-full bg-teal" :style="{ width: barWidth(attendance.present, attendanceTotal) }" />
                            </div>
                        </div>
                        <div>
                            <div class="mb-1 flex justify-between text-sm">
                                <AppButton :href="detailHref('attendance', { status: 'late' })" variant="ghost" size="sm" class="text-navy-muted hover:text-teal-dark">
                                    {{ t('attendance.status.late') }}
                                </AppButton>
                                <span class="font-mono text-navy" dir="ltr">{{ attendance.late }}</span>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-navy/[0.06]">
                                <div class="h-full rounded-full bg-gold" :style="{ width: barWidth(attendance.late, attendanceTotal) }" />
                            </div>
                        </div>
                        <div>
                            <div class="mb-1 flex justify-between text-sm">
                                <AppButton :href="detailHref('attendance', { status: 'absent' })" variant="ghost" size="sm" class="text-navy-muted hover:text-teal-dark">
                                    {{ t('attendance.status.absent') }}
                                </AppButton>
                                <span class="font-mono text-navy" dir="ltr">{{ attendance.absent }}</span>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-navy/[0.06]">
                                <div class="h-full rounded-full bg-rose-400" :style="{ width: barWidth(attendance.absent, attendanceTotal) }" />
                            </div>
                        </div>
                        <div>
                            <div class="mb-1 flex justify-between text-sm">
                                <AppButton :href="detailHref('attendance', { status: 'attended' })" variant="ghost" size="sm" class="text-navy-muted hover:text-teal-dark">
                                    {{ t('admin.reports.attendance_attended', { count: '' }).trim() }}
                                </AppButton>
                                <span class="font-mono text-navy" dir="ltr">{{ attendance.attended }}</span>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </PortalLayout>
</template>
