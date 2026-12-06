<script setup>
import AppButton from '@/Components/AppButton.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { Head, router } from '@inertiajs/vue3';
import { reactive, watch } from 'vue';

const props = defineProps({
    courses: { type: Array, default: () => [] },
    summary: { type: Object, required: true },
    courseOptions: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    statuses: { type: Array, default: () => [] },
});

const { t } = useLang();
const { links } = useAdminLinks();

const form = reactive({
    course_id: props.filters.course_id ? String(props.filters.course_id) : '',
    student: props.filters.student || '',
    id: props.filters.id || '',
    status: props.filters.status || '',
});

let searchTimer = null;

const applyFilters = (overrides = {}) => {
    const next = {
        course_id: form.course_id || undefined,
        student: form.student.trim() || undefined,
        id: form.id.trim() || undefined,
        status: form.status || undefined,
        ...overrides,
    };

    router.get(route('admin.finances.index'), next, {
        preserveState: true,
        replace: true,
    });
};

const filterStatus = (status) => {
    form.status = status || '';
    applyFilters({ status: status || undefined });
};

const clearFilters = () => {
    form.course_id = '';
    form.student = '';
    form.id = '';
    form.status = '';
    applyFilters({
        course_id: undefined,
        student: undefined,
        id: undefined,
        status: undefined,
    });
};

watch(
    () => [form.student, form.id],
    () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => applyFilters(), 350);
    },
);
</script>

<template>
    <Head :title="`${t('admin.finances.title')} · ${t('portal.admin')}`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted rtl:tracking-normal">
                    {{ t('admin.finances.eyebrow') }}
                </p>
                <h2 class="mt-1 font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">{{ t('admin.finances.title') }}</h2>
                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-navy-muted">{{ t('admin.finances.lead') }}</p>
                <p class="mt-1.5 text-sm font-semibold text-navy">
                    {{ t('admin.finances.currency_name') }}
                    <span class="text-navy-muted">({{ t('admin.finances.currency_symbol') }})</span>
                </p>
            </div>
        </template>

        <div class="space-y-6 px-4 py-8 sm:px-6 lg:px-8">
            <!-- Summary Tiles -->
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <article class="vx-card p-5">
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-navy-muted">{{ t('admin.finances.summary.courses') }}</p>
                    <p class="mt-3 font-display text-3xl font-semibold tracking-tight text-navy" dir="ltr">{{ summary.courses_count }}</p>
                </article>
                <article class="vx-card p-5">
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-navy-muted">{{ t('admin.finances.summary.enrollments') }}</p>
                    <p class="mt-3 font-display text-3xl font-semibold tracking-tight text-navy" dir="ltr">{{ summary.enrollments_count }}</p>
                </article>
                <article class="vx-card p-5">
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-navy-muted">{{ t('admin.finances.summary.pending') }}</p>
                    <p class="mt-3 font-display text-3xl font-semibold tracking-tight text-navy" dir="ltr">{{ summary.pending_count }}</p>
                </article>
                <article class="vx-card p-5">
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-navy-muted">{{ t('admin.finances.summary.revenue') }}</p>
                    <p class="mt-3 font-display text-3xl font-semibold tracking-tight text-navy" dir="ltr">{{ summary.revenue_label }}</p>
                </article>
            </div>

            <!-- Filter Panel -->
            <div class="vx-card p-4 sm:p-5">
                <form class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" @submit.prevent="applyFilters()">
                    <label class="block text-sm">
                        <span class="mb-1.5 block text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                            {{ t('admin.finances.filter.course') }}
                        </span>
                        <select
                            v-model="form.course_id"
                            class="w-full rounded-xl border-navy/10 bg-ivory/70 py-2.5 text-sm text-navy shadow-sm transition focus:border-teal/40 focus:bg-white focus:ring-2 focus:ring-teal/20"
                            @change="applyFilters()"
                        >
                            <option value="">{{ t('admin.finances.filter.course_all') }}</option>
                            <option v-for="course in courseOptions" :key="course.id" :value="String(course.id)">
                                {{ course.title }}
                            </option>
                        </select>
                    </label>

                    <label class="block text-sm">
                        <span class="mb-1.5 block text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                            {{ t('admin.finances.filter.learner') }}
                        </span>
                        <input
                            v-model="form.student"
                            type="search"
                            class="w-full rounded-xl border-navy/10 bg-ivory/70 py-2.5 text-sm text-navy placeholder:text-navy-muted/80 shadow-sm transition focus:border-teal/40 focus:bg-white focus:ring-2 focus:ring-teal/20"
                            :placeholder="t('admin.finances.filter.learner_ph')"
                        />
                    </label>

                    <label class="block text-sm">
                        <span class="mb-1.5 block text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                            {{ t('admin.finances.filter.id') }}
                        </span>
                        <input
                            v-model="form.id"
                            type="search"
                            class="w-full rounded-xl border-navy/10 bg-ivory/70 py-2.5 text-sm text-navy placeholder:text-navy-muted/80 shadow-sm transition focus:border-teal/40 focus:bg-white focus:ring-2 focus:ring-teal/20"
                            :placeholder="t('admin.finances.filter.id_ph')"
                        />
                    </label>

                    <div class="flex items-end gap-2">
                        <AppButton type="submit" size="sm" class="w-full sm:w-auto">
                            {{ t('admin.finances.filter.apply') }}
                        </AppButton>
                        <AppButton type="button" variant="outline" size="sm" class="w-full sm:w-auto" @click="clearFilters">
                            {{ t('admin.finances.filter.clear') }}
                        </AppButton>
                    </div>
                </form>

                <div class="mt-4 flex flex-wrap gap-2 border-t border-navy/8 pt-4">
                    <AppButton variant="tab" :active="!filters.status" @click="filterStatus(null)">
                        {{ t('admin.all') }}
                    </AppButton>
                    <AppButton
                        v-for="status in statuses"
                        :key="status.value"
                        variant="tab"
                        :active="filters.status === status.value"
                        @click="filterStatus(status.value)"
                    >
                        {{ status.label }}
                    </AppButton>
                </div>
            </div>

            <div v-if="!courses.length" class="vx-card px-6 py-12 text-center text-sm text-navy-muted">
                {{ t('admin.finances.empty') }}
            </div>

            <section
                v-for="course in courses"
                :key="course.id"
                class="vx-card overflow-hidden"
            >
                <div class="flex flex-col gap-3 border-b border-navy/8 bg-gradient-to-br from-ivory via-white to-teal-mist/30 px-5 py-5 sm:flex-row sm:items-end sm:justify-between sm:px-6">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-gold-muted">{{ course.type_label }}</p>
                        <h3 class="mt-1 font-display text-2xl font-semibold tracking-tight text-navy">{{ course.title }}</h3>
                        <p class="mt-1 text-sm text-navy-muted">
                            {{ t('admin.finances.course_price') }}: {{ course.price_label }}
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <span class="rounded-full bg-navy/[0.06] px-3 py-1 text-xs font-semibold text-navy-muted">
                            {{ t('admin.finances.course_enrollments', { count: course.enrollments_count }) }}
                        </span>
                        <span class="rounded-full bg-navy/[0.06] px-3 py-1 text-xs font-semibold text-navy-muted">
                            {{ t('admin.finances.course_pending', { count: course.pending_count }) }}
                        </span>
                        <span class="rounded-full bg-teal-mist px-3 py-1 text-xs font-semibold text-teal-dark">
                            {{ t('admin.finances.course_total') }}: {{ course.revenue_label }}
                        </span>
                    </div>
                </div>

                <div v-if="!course.enrollments.length" class="px-5 py-10 text-sm text-navy-muted sm:px-6">
                    {{ t('admin.finances.course_empty') }}
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="min-w-full text-start text-sm">
                        <thead class="border-b border-navy/10 bg-ivory/90">
                            <tr>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">{{ t('admin.finances.col.learner') }}</th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">{{ t('admin.finances.col.course') }}</th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">{{ t('admin.finances.col.enrolled_at') }}</th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">{{ t('admin.finances.col.status') }}</th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">{{ t('admin.finances.col.amount') }}</th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">{{ t('admin.finances.col.paid_at') }}</th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">{{ t('admin.finances.col.reference') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-navy/8">
                            <tr v-for="enrollment in course.enrollments" :key="enrollment.id" class="transition hover:bg-teal-mist/30">
                                <td class="px-5 py-4 text-start">
                                    <p class="font-medium text-navy">{{ enrollment.student_name }}</p>
                                    <p class="mt-0.5 text-xs text-navy-muted">
                                        <span dir="ltr">#{{ enrollment.student_id }}</span>
                                        <span v-if="enrollment.student_email"> · <span dir="ltr">{{ enrollment.student_email }}</span></span>
                                    </p>
                                    <p class="mt-0.5 text-xs text-navy-muted">{{ t('admin.finances.enrollment_id', { id: enrollment.id }) }}</p>
                                </td>
                                <td class="px-5 py-4 text-start text-navy-muted">{{ enrollment.course_name }}</td>
                                <td class="px-5 py-4 text-start font-mono text-xs text-navy-muted"><span dir="ltr">{{ enrollment.enrolled_at_human || '—' }}</span></td>
                                <td class="px-5 py-4 text-start">
                                    <span
                                        class="inline-flex rounded-full px-2.5 py-1 text-[0.65rem] font-semibold uppercase tracking-[0.1em]"
                                        :class="enrollment.is_paid ? 'bg-teal-mist text-teal-dark' : 'bg-navy/5 text-navy-muted'"
                                    >
                                        {{ enrollment.status_label }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-start font-semibold text-navy"><span dir="ltr">{{ enrollment.amount_paid_label }}</span></td>
                                <td class="px-5 py-4 text-start font-mono text-xs text-navy-muted"><span dir="ltr">{{ enrollment.paid_at_human || '—' }}</span></td>
                                <td class="px-5 py-4 text-start font-mono text-xs text-navy-muted"><span dir="ltr">{{ enrollment.payment_reference || '—' }}</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </PortalLayout>
</template>
