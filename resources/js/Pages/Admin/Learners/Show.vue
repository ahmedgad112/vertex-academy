<script setup>
import AppButton from '@/Components/AppButton.vue';
import Modal from '@/Components/Modal.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    learner: { type: Object, required: true },
    enrollments: { type: Array, default: () => [] },
    attendance: { type: Array, default: () => [] },
    certificates: { type: Array, default: () => [] },
    activityLogs: { type: Array, default: () => [] },
    can: { type: Object, default: () => ({}) },
});

const { t } = useLang();
const { links } = useAdminLinks();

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

const initials = (name) => {
    const parts = String(name || '')
        .trim()
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2);

    if (!parts.length) {
        return '—';
    }

    return parts.map((part) => part.charAt(0).toUpperCase()).join('');
};

const statusClass = (status) => {
    if (status === 'present') {
        return 'bg-teal-mist text-teal-dark';
    }
    if (status === 'late') {
        return 'bg-amber-50 text-amber-800';
    }
    if (status === 'absent') {
        return 'bg-red-50 text-red-700';
    }

    return 'bg-navy/[0.06] text-navy';
};
</script>

<template>
    <Head :title="`${learner.name} · ${t('admin.learners.profile_title')}`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <AppButton :href="route('admin.learners.index')" variant="outline" size="sm">
                        {{ t('admin.learners.back') }}
                    </AppButton>
                    <div class="mt-3 flex items-start gap-3">
                        <div
                            class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-navy/[0.06] font-display text-base font-semibold text-navy"
                            aria-hidden="true"
                        >
                            <img
                                v-if="learner.photo_url"
                                :src="learner.photo_url"
                                :alt="learner.name"
                                class="h-full w-full object-cover"
                            />
                            <span v-else>{{ initials(learner.name) }}</span>
                        </div>
                        <div class="min-w-0">
                            <h2 class="font-display text-3xl font-semibold tracking-tight text-navy">{{ learner.name }}</h2>
                            <p class="mt-1 text-sm text-navy-muted">{{ t('admin.learners.profile_lead') }}</p>
                        </div>
                    </div>
                </div>
                <AppButton v-if="can.update" :href="route('admin.learners.edit', learner.id)" size="sm" class="shrink-0">
                    {{ t('admin.learners.edit') }}
                </AppButton>
            </div>
        </template>

        <div class="space-y-5 px-4 py-8 sm:px-6 lg:px-8">
            <section class="vx-card overflow-hidden">
                <div class="border-b border-navy/8 bg-gradient-to-br from-ivory via-white to-teal-mist/40 px-6 py-6 sm:px-8">
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-gold-muted">
                        {{ t('admin.learners.col.academic_id') }}
                    </p>
                    <p class="mt-3 font-mono text-3xl font-semibold tracking-wide text-navy sm:text-4xl" dir="ltr">
                        {{ learner.academic_id || '—' }}
                    </p>
                </div>

                <div class="border-b border-navy/8 px-5 py-4 sm:px-6">
                    <h3 class="font-display text-lg font-semibold text-navy">{{ t('admin.learners.section.personal') }}</h3>
                </div>

                <dl class="grid gap-px bg-navy/5 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="bg-white px-6 py-5">
                        <dt class="text-xs uppercase tracking-[0.12em] text-navy-muted">{{ t('admin.learners.col.name') }}</dt>
                        <dd class="mt-2 font-semibold text-navy">{{ learner.name }}</dd>
                    </div>
                    <div class="bg-white px-6 py-5">
                        <dt class="text-xs uppercase tracking-[0.12em] text-navy-muted">{{ t('admin.learners.col.email') }}</dt>
                        <dd class="mt-2 text-navy"><span dir="ltr">{{ learner.email }}</span></dd>
                    </div>
                    <div class="bg-white px-6 py-5">
                        <dt class="text-xs uppercase tracking-[0.12em] text-navy-muted">{{ t('applicants.phone') }}</dt>
                        <dd class="mt-2 text-navy"><span dir="ltr">{{ learner.phone || '—' }}</span></dd>
                    </div>
                    <div class="bg-white px-6 py-5">
                        <dt class="text-xs uppercase tracking-[0.12em] text-navy-muted">{{ t('admin.learners.col.governorate') }}</dt>
                        <dd class="mt-2 text-navy">{{ learner.governorate || '—' }}</dd>
                    </div>
                    <div class="bg-white px-6 py-5">
                        <dt class="text-xs uppercase tracking-[0.12em] text-navy-muted">{{ t('applicants.country') }}</dt>
                        <dd class="mt-2 text-navy">{{ learner.country || '—' }}</dd>
                    </div>
                    <div class="bg-white px-6 py-5">
                        <dt class="text-xs uppercase tracking-[0.12em] text-navy-muted">{{ t('admin.learners.col.date_of_birth') }}</dt>
                        <dd class="mt-2 text-navy"><span dir="ltr">{{ learner.date_of_birth_human || '—' }}</span></dd>
                    </div>
                    <div class="bg-white px-6 py-5">
                        <dt class="text-xs uppercase tracking-[0.12em] text-navy-muted">{{ t('auth.enrol.nationality') }}</dt>
                        <dd class="mt-2 text-navy">{{ learner.nationality || '—' }}</dd>
                    </div>
                    <div class="bg-white px-6 py-5">
                        <dt class="text-xs uppercase tracking-[0.12em] text-navy-muted">{{ t('auth.enrol.job_title') }}</dt>
                        <dd class="mt-2 text-navy">{{ learner.job_title || '—' }}</dd>
                    </div>
                    <div class="bg-white px-6 py-5">
                        <dt class="text-xs uppercase tracking-[0.12em] text-navy-muted">{{ t('auth.enrol.section_documents') }}</dt>
                        <dd class="mt-2 flex flex-wrap gap-3 text-sm">
                            <a v-if="learner.id_document_url" :href="learner.id_document_url" target="_blank" rel="noopener" class="font-semibold text-teal hover:underline">{{ t('auth.enrol.id_document') }} ↗</a>
                            <a v-if="learner.certificate_url" :href="learner.certificate_url" target="_blank" rel="noopener" class="font-semibold text-teal hover:underline">{{ t('auth.enrol.certificate') }} ↗</a>
                            <span v-if="!learner.id_document_url && !learner.certificate_url" class="text-navy-muted">—</span>
                        </dd>
                    </div>
                    <div class="bg-white px-6 py-5">
                        <dt class="text-xs uppercase tracking-[0.12em] text-navy-muted">{{ t('applicants.affiliation') }}</dt>
                        <dd class="mt-2 text-navy">{{ learner.affiliation || '—' }}</dd>
                    </div>
                    <div class="bg-white px-6 py-5">
                        <dt class="text-xs uppercase tracking-[0.12em] text-navy-muted">{{ t('applicants.id_passport') }}</dt>
                        <dd class="mt-2 font-mono text-navy"><span dir="ltr">{{ learner.id_passport || '—' }}</span></dd>
                    </div>
                    <div class="bg-white px-6 py-5">
                        <dt class="text-xs uppercase tracking-[0.12em] text-navy-muted">{{ t('applicants.batch') }}</dt>
                        <dd class="mt-2 text-navy">{{ learner.batch_name || '—' }}</dd>
                    </div>
                </dl>
            </section>

            <section class="vx-card overflow-hidden">
                <div class="flex items-center justify-between border-b border-navy/8 px-5 py-4 sm:px-6">
                    <h3 class="font-display text-xl font-semibold text-navy">{{ t('admin.learners.section.attendance') }}</h3>
                    <span class="rounded-full bg-navy/[0.06] px-2.5 py-1 text-xs font-semibold text-navy" dir="ltr">
                        {{ attendance.length }}
                    </span>
                </div>

                <div v-if="!attendance.length" class="px-5 py-10 text-sm text-navy-muted sm:px-6">
                    {{ t('admin.learners.attendance_empty') }}
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="min-w-full text-start text-sm">
                        <thead class="border-b border-navy/10 bg-ivory/90">
                            <tr>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.learners.col.session_date') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.learners.col.batch') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.learners.col.course') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.learners.col.status') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-navy/8">
                            <tr
                                v-for="row in attendance"
                                :key="row.id"
                                class="transition hover:bg-teal-mist/30"
                            >
                                <td class="px-5 py-4 font-mono text-navy">
                                    <span dir="ltr">{{ row.session_date || '—' }}</span>
                                </td>
                                <td class="px-5 py-4 text-navy">{{ row.batch_name || '—' }}</td>
                                <td class="px-5 py-4 text-navy-muted">{{ row.course_titles || '—' }}</td>
                                <td class="px-5 py-4">
                                    <span
                                        class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold"
                                        :class="statusClass(row.status)"
                                    >
                                        {{ row.status_label }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="vx-card overflow-hidden">
                <div class="flex items-center justify-between border-b border-navy/8 px-5 py-4 sm:px-6">
                    <h3 class="font-display text-xl font-semibold text-navy">{{ t('admin.learners.enrollments_title') }}</h3>
                    <span class="rounded-full bg-navy/[0.06] px-2.5 py-1 text-xs font-semibold text-navy" dir="ltr">
                        {{ enrollments.length }}
                    </span>
                </div>

                <div v-if="!enrollments.length" class="px-5 py-10 text-sm text-navy-muted sm:px-6">
                    {{ t('admin.learners.enrollments_empty') }}
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="min-w-full text-start text-sm">
                        <thead class="border-b border-navy/10 bg-ivory/90">
                            <tr>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.finances.col.course') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.learners.col.batch') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.finances.col.status') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.learners.col.payment') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.finances.col.enrolled_at') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.finances.col.paid_at') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.finances.col.actions') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-navy/8">
                            <tr
                                v-for="enrollment in enrollments"
                                :key="enrollment.id"
                                class="transition hover:bg-teal-mist/30"
                            >
                                <td class="px-5 py-4 font-medium text-navy">
                                    {{ enrollment.course_title }}
                                    <p
                                        v-if="enrollment.payment_revocation_note"
                                        class="mt-1 text-xs font-normal text-navy-muted"
                                    >
                                        {{ t('admin.finances.revoke_paid.last_note') }}:
                                        {{ enrollment.payment_revocation_note }}
                                        <span v-if="enrollment.payment_revoked_at_human" dir="ltr">
                                            ({{ enrollment.payment_revoked_at_human }})
                                        </span>
                                    </p>
                                </td>
                                <td class="px-5 py-4 text-navy-muted">{{ enrollment.batch_name || '—' }}</td>
                                <td class="px-5 py-4 text-navy-muted">{{ enrollment.status_label }}</td>
                                <td class="px-5 py-4 text-navy">
                                    <span dir="ltr">{{ enrollment.amount_paid_label }}</span>
                                    <span class="ms-2 text-xs text-navy-muted">
                                        {{ enrollment.is_paid ? t('admin.learners.payment_paid') : t('admin.learners.payment_unpaid') }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 font-mono text-xs text-navy-muted">
                                    <span dir="ltr">{{ enrollment.enrolled_at_human || '—' }}</span>
                                </td>
                                <td class="px-5 py-4 font-mono text-xs text-navy-muted">
                                    <span dir="ltr">{{ enrollment.paid_at_human || '—' }}</span>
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

            <section class="vx-card overflow-hidden">
                <div class="flex items-center justify-between border-b border-navy/8 px-5 py-4 sm:px-6">
                    <h3 class="font-display text-xl font-semibold text-navy">{{ t('admin.learners.section.certificates') }}</h3>
                    <span class="rounded-full bg-navy/[0.06] px-2.5 py-1 text-xs font-semibold text-navy" dir="ltr">
                        {{ certificates.length }}
                    </span>
                </div>

                <div v-if="!certificates.length" class="px-5 py-10 text-sm text-navy-muted sm:px-6">
                    {{ t('admin.learners.certificates_empty') }}
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="min-w-full text-start text-sm">
                        <thead class="border-b border-navy/10 bg-ivory/90">
                            <tr>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.learners.col.certificate_serial') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.learners.col.course') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.learners.col.batch') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.learners.col.publish_status') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.learners.col.issued_at') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-navy/8">
                            <tr
                                v-for="certificate in certificates"
                                :key="certificate.id"
                                class="transition hover:bg-teal-mist/30"
                            >
                                <td class="px-5 py-4 font-mono text-navy">
                                    <span dir="ltr">{{ certificate.serial || '—' }}</span>
                                </td>
                                <td class="px-5 py-4 text-navy">{{ certificate.course_title || '—' }}</td>
                                <td class="px-5 py-4 text-navy-muted">{{ certificate.batch_name || '—' }}</td>
                                <td class="px-5 py-4">
                                    <span
                                        class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold"
                                        :class="certificate.is_published ? 'bg-teal-mist text-teal-dark' : 'bg-navy/[0.06] text-navy'"
                                    >
                                        {{ certificate.is_published ? t('admin.learners.published') : t('admin.learners.unpublished') }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 font-mono text-xs text-navy-muted">
                                    <span dir="ltr">{{ certificate.issued_at_human || '—' }}</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="vx-card overflow-hidden">
                <div class="flex items-center justify-between border-b border-navy/8 px-5 py-4 sm:px-6">
                    <h3 class="font-display text-xl font-semibold text-navy">{{ t('admin.learners.section.activity') }}</h3>
                    <span class="rounded-full bg-navy/[0.06] px-2.5 py-1 text-xs font-semibold text-navy" dir="ltr">
                        {{ activityLogs.length }}
                    </span>
                </div>

                <div v-if="!activityLogs.length" class="px-5 py-10 text-sm text-navy-muted sm:px-6">
                    {{ t('admin.learners.activity_empty') }}
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="min-w-full text-start text-sm">
                        <thead class="border-b border-navy/10 bg-ivory/90">
                            <tr>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.activity.col.action') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.activity.col.actor') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.activity.col.time') }}
                                </th>
                                <th class="px-5 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                    {{ t('admin.activity.col.ip') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-navy/8">
                            <tr
                                v-for="log in activityLogs"
                                :key="log.id"
                                class="transition hover:bg-teal-mist/30"
                            >
                                <td class="px-5 py-4">
                                    <p class="font-medium text-navy">{{ log.action_label }}</p>
                                    <p v-if="log.target_label" class="mt-1 text-xs text-navy-muted">{{ log.target_label }}</p>
                                </td>
                                <td class="px-5 py-4 text-navy">{{ log.actor }}</td>
                                <td class="px-5 py-4 font-mono text-xs text-navy-muted">
                                    <span dir="ltr">{{ log.created_at_human || '—' }}</span>
                                </td>
                                <td class="px-5 py-4 font-mono text-xs text-navy-muted">
                                    <span dir="ltr">{{ log.ip_address || '—' }}</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <Modal :show="!!markPaidEnrollment" max-width="lg" @close="closeMarkPaid">
            <form class="space-y-5 p-6" @submit.prevent="submitMarkPaid">
                <div>
                    <h2 class="font-display text-xl font-semibold text-navy">{{ t('admin.finances.mark_paid.title') }}</h2>
                    <p v-if="markPaidEnrollment" class="mt-1 text-sm text-navy-muted">
                        {{ props.learner.name }} · {{ markPaidEnrollment.course_title }}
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
                        {{ props.learner.name }} · {{ revokePaidEnrollment.course_title }}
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
