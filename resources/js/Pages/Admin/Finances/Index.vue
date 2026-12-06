<script setup>
import AppButton from '@/Components/AppButton.vue';
import Modal from '@/Components/Modal.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, reactive, ref, watch } from 'vue';

const props = defineProps({
    view: { type: String, default: 'landing' },
    courses: { type: Array, default: () => [] },
    selectedCourse: { type: Object, default: null },
    summary: { type: Object, required: true },
    courseOptions: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    statuses: { type: Array, default: () => [] },
});

const { t } = useLang();
const { links } = useAdminLinks();

const isDetail = computed(() => props.view === 'detail' && !!props.selectedCourse);

const form = reactive({
    course_id: props.filters.course_id ? String(props.filters.course_id) : '',
    student: props.filters.student || '',
    id: props.filters.id || '',
    status: props.filters.status || '',
});

const markPaidEnrollment = ref(null);
const revokePaidEnrollment = ref(null);

const markPaidForm = useForm({
    amount: '',
    paid_at: '',
    payment_reference: '',
});

const revokePaidForm = useForm({
    note: '',
});

let searchTimer = null;

const openCourse = (courseId) => {
    router.get(
        route('admin.finances.index'),
        { course_id: courseId },
        { preserveState: true, replace: true },
    );
};

const backToCourses = () => {
    form.student = '';
    form.id = '';
    form.status = '';
    form.course_id = '';
    router.get(route('admin.finances.index'), {}, { preserveState: true, replace: true });
};

const applyDetailFilters = (overrides = {}) => {
    if (!props.selectedCourse) {
        return;
    }

    router.get(
        route('admin.finances.index'),
        {
            course_id: props.selectedCourse.id,
            student: form.student.trim() || undefined,
            id: form.id.trim() || undefined,
            status: form.status || undefined,
            ...overrides,
        },
        { preserveState: true, replace: true },
    );
};

const filterStatus = (status) => {
    form.status = status || '';
    applyDetailFilters({ status: status || undefined });
};

const clearDetailFilters = () => {
    form.student = '';
    form.id = '';
    form.status = '';
    applyDetailFilters({
        student: undefined,
        id: undefined,
        status: undefined,
    });
};

watch(
    () => [form.student, form.id],
    () => {
        if (!isDetail.value) {
            return;
        }

        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => applyDetailFilters(), 350);
    },
);

const openMarkPaid = (enrollment) => {
    revokePaidEnrollment.value = null;
    markPaidEnrollment.value = enrollment;
    markPaidForm.amount = enrollment.suggested_amount ?? '';
    markPaidForm.paid_at = new Date().toISOString().slice(0, 16);
    markPaidForm.payment_reference = '';
    markPaidForm.clearErrors();
};

const closeMarkPaid = () => {
    markPaidEnrollment.value = null;
    markPaidForm.reset();
    markPaidForm.clearErrors();
};

const submitMarkPaid = () => {
    if (!markPaidEnrollment.value) {
        return;
    }

    markPaidForm.post(route('admin.enrollments.mark-paid', markPaidEnrollment.value.id), {
        preserveScroll: true,
        onSuccess: () => closeMarkPaid(),
    });
};

const openRevokePaid = (enrollment) => {
    markPaidEnrollment.value = null;
    revokePaidEnrollment.value = enrollment;
    revokePaidForm.note = '';
    revokePaidForm.clearErrors();
};

const closeRevokePaid = () => {
    revokePaidEnrollment.value = null;
    revokePaidForm.reset();
    revokePaidForm.clearErrors();
};

const submitRevokePaid = () => {
    if (!revokePaidEnrollment.value) {
        return;
    }

    revokePaidForm.post(route('admin.enrollments.revoke-paid', revokePaidEnrollment.value.id), {
        preserveScroll: true,
        onSuccess: () => closeRevokePaid(),
    });
};
</script>

<template>
    <Head :title="`${t('admin.finances.title')} · ${t('portal.admin')}`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted rtl:tracking-normal">
                    {{ t('admin.finances.eyebrow') }}
                </p>
                <h2 class="mt-1 font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">
                    {{ isDetail ? selectedCourse.title : t('admin.finances.title') }}
                </h2>
                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-navy-muted">
                    {{ isDetail ? t('admin.finances.detail_lead') : t('admin.finances.lead') }}
                </p>
                <p class="mt-1.5 text-sm font-semibold text-navy">
                    {{ t('admin.finances.currency_name') }}
                    <span class="text-navy-muted">({{ t('admin.finances.currency_symbol') }})</span>
                </p>
            </div>
        </template>

        <div class="space-y-6 px-4 py-8 sm:px-6 lg:px-8">
            <!-- Summary -->
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <article class="vx-card p-5">
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-navy-muted">
                        {{ t('admin.finances.summary.revenue') }}
                    </p>
                    <p class="mt-3 font-display text-3xl font-semibold tracking-tight text-navy" dir="ltr">
                        {{ summary.revenue_label }}
                    </p>
                </article>
                <article class="vx-card p-5">
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-navy-muted">
                        {{ t('admin.finances.summary.paid') }}
                    </p>
                    <p class="mt-3 font-display text-3xl font-semibold tracking-tight text-navy" dir="ltr">
                        {{ summary.paid_count }}
                    </p>
                </article>
                <article class="vx-card p-5">
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-navy-muted">
                        {{ t('admin.finances.summary.unpaid') }}
                    </p>
                    <p class="mt-3 font-display text-3xl font-semibold tracking-tight text-navy" dir="ltr">
                        {{ summary.unpaid_count }}
                    </p>
                </article>
                <article class="vx-card p-5">
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-navy-muted">
                        {{ t('admin.finances.summary.courses_with_paid') }}
                    </p>
                    <p class="mt-3 font-display text-3xl font-semibold tracking-tight text-navy" dir="ltr">
                        {{ summary.courses_with_paid_count }}
                    </p>
                </article>
            </div>

            <!-- Landing: course cards -->
            <template v-if="!isDetail">
                <div v-if="!courses.length" class="vx-card px-6 py-12 text-center text-sm text-navy-muted">
                    {{ t('admin.finances.empty') }}
                </div>

                <div v-else class="grid gap-4 lg:grid-cols-2">
                    <button
                        v-for="course in courses"
                        :key="course.id"
                        type="button"
                        class="vx-card group p-5 text-start transition hover:border-teal/30 hover:shadow-md"
                        @click="openCourse(course.id)"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-gold-muted">
                                    {{ course.type_label }}
                                </p>
                                <h3 class="mt-1 font-display text-xl font-semibold tracking-tight text-navy group-hover:text-teal-dark">
                                    {{ course.title }}
                                </h3>
                                <p class="mt-1 text-sm text-navy-muted">
                                    {{ t('admin.finances.course_price') }}: {{ course.price_label }}
                                </p>
                            </div>
                            <span class="rounded-full bg-teal-mist px-3 py-1 text-xs font-semibold text-teal-dark">
                                {{ course.revenue_label }}
                            </span>
                        </div>

                        <div class="mt-4 flex flex-wrap gap-2">
                            <span class="rounded-full bg-navy/[0.06] px-3 py-1 text-xs font-semibold text-navy-muted">
                                {{ t('admin.finances.course_enrollments', { count: course.enrollments_count }) }}
                            </span>
                            <span class="rounded-full bg-teal-mist/70 px-3 py-1 text-xs font-semibold text-teal-dark">
                                {{ t('admin.finances.course_paid', { count: course.paid_count }) }}
                            </span>
                            <span class="rounded-full bg-navy/[0.06] px-3 py-1 text-xs font-semibold text-navy-muted">
                                {{ t('admin.finances.course_unpaid', { count: course.unpaid_count }) }}
                            </span>
                        </div>
                    </button>
                </div>
            </template>

            <!-- Detail: selected course enrollments -->
            <template v-else>
                <div class="flex flex-wrap items-center gap-3">
                    <AppButton type="button" variant="outline" size="sm" @click="backToCourses">
                        {{ t('admin.finances.back_courses') }}
                    </AppButton>
                    <span class="rounded-full bg-navy/[0.06] px-3 py-1 text-xs font-semibold text-navy-muted">
                        {{ selectedCourse.type_label }}
                    </span>
                    <span class="rounded-full bg-teal-mist px-3 py-1 text-xs font-semibold text-teal-dark">
                        {{ t('admin.finances.course_total') }}: {{ selectedCourse.revenue_label }}
                    </span>
                </div>

                <div class="vx-card p-4 sm:p-5">
                    <form class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" @submit.prevent="applyDetailFilters()">
                        <label class="block text-sm sm:col-span-2">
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
                            <AppButton type="button" variant="outline" size="sm" class="w-full sm:w-auto" @click="clearDetailFilters">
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

                <section class="vx-card overflow-hidden">
                    <div class="flex flex-col gap-3 border-b border-navy/8 bg-gradient-to-br from-ivory via-white to-teal-mist/30 px-5 py-5 sm:flex-row sm:items-end sm:justify-between sm:px-6">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.14em] text-gold-muted">
                                {{ selectedCourse.type_label }}
                            </p>
                            <h3 class="mt-1 font-display text-2xl font-semibold tracking-tight text-navy">
                                {{ selectedCourse.title }}
                            </h3>
                            <p class="mt-1 text-sm text-navy-muted">
                                {{ t('admin.finances.course_price') }}: {{ selectedCourse.price_label }}
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-3">
                            <span class="rounded-full bg-navy/[0.06] px-3 py-1 text-xs font-semibold text-navy-muted">
                                {{ t('admin.finances.course_enrollments', { count: selectedCourse.enrollments?.length || 0 }) }}
                            </span>
                            <span class="rounded-full bg-teal-mist/70 px-3 py-1 text-xs font-semibold text-teal-dark">
                                {{ t('admin.finances.course_paid', { count: selectedCourse.paid_count }) }}
                            </span>
                            <span class="rounded-full bg-navy/[0.06] px-3 py-1 text-xs font-semibold text-navy-muted">
                                {{ t('admin.finances.course_unpaid', { count: selectedCourse.unpaid_count }) }}
                            </span>
                        </div>
                    </div>

                    <div v-if="!(selectedCourse.enrollments || []).length" class="px-5 py-10 text-sm text-navy-muted sm:px-6">
                        {{ t('admin.finances.course_empty') }}
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full text-start text-sm">
                            <thead class="border-b border-navy/10 bg-ivory/90">
                                <tr>
                                    <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                        {{ t('admin.finances.col.learner') }}
                                    </th>
                                    <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                        {{ t('admin.finances.col.enrolled_at') }}
                                    </th>
                                    <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                        {{ t('admin.finances.col.status') }}
                                    </th>
                                    <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                        {{ t('admin.finances.col.amount') }}
                                    </th>
                                    <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                        {{ t('admin.finances.col.paid_at') }}
                                    </th>
                                    <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                        {{ t('admin.finances.col.reference') }}
                                    </th>
                                    <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                        {{ t('admin.finances.col.actions') }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-navy/8">
                                <tr
                                    v-for="enrollment in selectedCourse.enrollments"
                                    :key="enrollment.id"
                                    class="transition hover:bg-teal-mist/30"
                                >
                                    <td class="px-5 py-4 text-start">
                                        <p class="font-medium text-navy">{{ enrollment.student_name }}</p>
                                        <p class="mt-0.5 text-xs text-navy-muted">
                                            <span dir="ltr">#{{ enrollment.student_id }}</span>
                                            <span v-if="enrollment.student_email">
                                                · <span dir="ltr">{{ enrollment.student_email }}</span>
                                            </span>
                                        </p>
                                        <p
                                            v-if="enrollment.payment_revocation_note"
                                            class="mt-1 text-xs text-navy-muted"
                                        >
                                            {{ t('admin.finances.revoke_paid.last_note') }}:
                                            {{ enrollment.payment_revocation_note }}
                                        </p>
                                    </td>
                                    <td class="px-5 py-4 font-mono text-xs text-navy-muted">
                                        <span dir="ltr">{{ enrollment.enrolled_at_human || '—' }}</span>
                                    </td>
                                    <td class="px-5 py-4">
                                        <span
                                            class="inline-flex rounded-full px-2.5 py-1 text-[0.65rem] font-semibold uppercase tracking-[0.1em]"
                                            :class="enrollment.is_paid ? 'bg-teal-mist text-teal-dark' : 'bg-navy/5 text-navy-muted'"
                                        >
                                            {{ enrollment.is_paid ? t('admin.learners.payment_paid') : t('admin.learners.payment_unpaid') }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 font-semibold text-navy">
                                        <span dir="ltr">{{ enrollment.amount_paid_label }}</span>
                                    </td>
                                    <td class="px-5 py-4 font-mono text-xs text-navy-muted">
                                        <span dir="ltr">{{ enrollment.paid_at_human || '—' }}</span>
                                    </td>
                                    <td class="px-5 py-4 font-mono text-xs text-navy-muted">
                                        <span dir="ltr">{{ enrollment.payment_reference || '—' }}</span>
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="flex flex-wrap gap-2">
                                            <AppButton
                                                v-if="enrollment.can_mark_paid"
                                                type="button"
                                                size="sm"
                                                @click="openMarkPaid(enrollment)"
                                            >
                                                {{ t('admin.finances.mark_paid.action') }}
                                            </AppButton>
                                            <AppButton
                                                v-if="enrollment.can_revoke_paid"
                                                type="button"
                                                variant="danger"
                                                size="sm"
                                                @click="openRevokePaid(enrollment)"
                                            >
                                                {{ t('admin.finances.revoke_paid.action') }}
                                            </AppButton>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </template>
        </div>

        <Modal :show="!!markPaidEnrollment" max-width="lg" @close="closeMarkPaid">
            <form class="space-y-5 p-6" @submit.prevent="submitMarkPaid">
                <div>
                    <h2 class="font-display text-xl font-semibold text-navy">{{ t('admin.finances.mark_paid.title') }}</h2>
                    <p v-if="markPaidEnrollment" class="mt-1 text-sm text-navy-muted">
                        {{ markPaidEnrollment.student_name }} · {{ markPaidEnrollment.course_name }}
                    </p>
                </div>

                <label class="block text-sm">
                    <span class="mb-1.5 block text-xs font-semibold text-navy-muted">{{ t('admin.finances.mark_paid.amount') }}</span>
                    <input
                        v-model="markPaidForm.amount"
                        type="number"
                        min="0.01"
                        step="0.01"
                        class="w-full rounded-xl border-navy/10 bg-ivory/70 py-2.5 text-sm text-navy shadow-sm"
                        dir="ltr"
                        required
                    />
                    <p v-if="markPaidForm.errors.amount" class="mt-1 text-xs text-red-600">{{ markPaidForm.errors.amount }}</p>
                </label>

                <label class="block text-sm">
                    <span class="mb-1.5 block text-xs font-semibold text-navy-muted">{{ t('admin.finances.mark_paid.paid_at') }}</span>
                    <input
                        v-model="markPaidForm.paid_at"
                        type="datetime-local"
                        class="w-full rounded-xl border-navy/10 bg-ivory/70 py-2.5 text-sm text-navy shadow-sm"
                        dir="ltr"
                    />
                </label>

                <label class="block text-sm">
                    <span class="mb-1.5 block text-xs font-semibold text-navy-muted">{{ t('admin.finances.mark_paid.reference') }}</span>
                    <input
                        v-model="markPaidForm.payment_reference"
                        type="text"
                        class="w-full rounded-xl border-navy/10 bg-ivory/70 py-2.5 text-sm text-navy shadow-sm"
                        dir="ltr"
                    />
                </label>

                <p v-if="markPaidForm.errors.enrollment" class="text-xs text-red-600">{{ markPaidForm.errors.enrollment }}</p>

                <div class="flex flex-wrap justify-end gap-2 border-t border-navy/8 pt-4">
                    <AppButton type="button" variant="outline" size="sm" @click="closeMarkPaid">
                        {{ t('admin.finances.mark_paid.cancel') }}
                    </AppButton>
                    <AppButton type="submit" size="sm" :disabled="markPaidForm.processing">
                        {{ t('admin.finances.mark_paid.confirm') }}
                    </AppButton>
                </div>
            </form>
        </Modal>

        <Modal :show="!!revokePaidEnrollment" max-width="lg" @close="closeRevokePaid">
            <form class="space-y-5 p-6" @submit.prevent="submitRevokePaid">
                <div>
                    <h2 class="font-display text-xl font-semibold text-navy">{{ t('admin.finances.revoke_paid.title') }}</h2>
                    <p v-if="revokePaidEnrollment" class="mt-1 text-sm text-navy-muted">
                        {{ revokePaidEnrollment.student_name }} · {{ revokePaidEnrollment.course_name }}
                    </p>
                    <p class="mt-2 text-sm text-navy-muted">{{ t('admin.finances.revoke_paid.lead') }}</p>
                </div>

                <label class="block text-sm">
                    <span class="mb-1.5 block text-xs font-semibold text-navy-muted">{{ t('admin.finances.revoke_paid.note') }}</span>
                    <textarea
                        v-model="revokePaidForm.note"
                        rows="3"
                        class="w-full rounded-xl border-navy/10 bg-ivory/70 py-2.5 text-sm text-navy shadow-sm"
                        :placeholder="t('admin.finances.revoke_paid.note_ph')"
                        required
                    />
                    <p v-if="revokePaidForm.errors.note" class="mt-1 text-xs text-red-600">{{ revokePaidForm.errors.note }}</p>
                </label>

                <p v-if="revokePaidForm.errors.enrollment" class="text-xs text-red-600">{{ revokePaidForm.errors.enrollment }}</p>

                <div class="flex flex-wrap justify-end gap-2 border-t border-navy/8 pt-4">
                    <AppButton type="button" variant="outline" size="sm" @click="closeRevokePaid">
                        {{ t('admin.finances.revoke_paid.cancel') }}
                    </AppButton>
                    <AppButton type="submit" variant="danger" size="sm" :disabled="revokePaidForm.processing">
                        {{ t('admin.finances.revoke_paid.confirm') }}
                    </AppButton>
                </div>
            </form>
        </Modal>
    </PortalLayout>
</template>
