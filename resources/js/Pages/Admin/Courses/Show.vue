<script setup>
import AppButton from '@/Components/AppButton.vue';
import InputError from '@/Components/InputError.vue';
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { useLang } from '@/Composables/useLang';
import AddWeekDialog from './Partials/AddWeekDialog.vue';
import WeekFolder from './Partials/WeekFolder.vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    course: Object,
    students: Array,
    availableStudents: { type: Array, default: () => [] },
    batches: Array,
    courseCertificates: { type: Array, default: () => [] },
    weeks: Array,
    maxUpload: String,
    can: Object,
});

const page = usePage();
const { links } = useAdminLinks();

const form = useForm({});

const enrollForm = useForm({
    user_id: '',
    batch_id: '',
});

const selectionForm = useForm({
    user_ids: [],
});

const { t } = useLang();

const showAddWeek = ref(false);
const enrollOpen = ref(false);
const certificatesOpen = ref(false);
const studentsOpen = ref(true);

const publishedCertificates = computed(() =>
    props.courseCertificates.filter((certificate) => certificate.published),
);

const publishedCount = computed(() => publishedCertificates.value.length);

const allSelected = computed(
    () =>
        props.courseCertificates.length > 0 &&
        props.courseCertificates.every((certificate) => selectionForm.user_ids.includes(certificate.user_id)),
);

const generate = () => {
    form.post(route('admin.courses.certificates.generate', props.course.id), {
        preserveScroll: true,
        onSuccess: () => {
            certificatesOpen.value = true;
        },
    });
};

const toggleSelectAll = () => {
    if (allSelected.value) {
        selectionForm.user_ids = [];
        return;
    }

    selectionForm.user_ids = props.courseCertificates.map((certificate) => certificate.user_id);
};

const toggleUser = (userId) => {
    if (selectionForm.user_ids.includes(userId)) {
        selectionForm.user_ids = selectionForm.user_ids.filter((id) => id !== userId);
        return;
    }

    selectionForm.user_ids = [...selectionForm.user_ids, userId];
};

const clearSelection = () => {
    selectionForm.reset();
    selectionForm.user_ids = [];
};

const publishSelected = () => {
    if (!selectionForm.user_ids.length) {
        return;
    }

    if (!window.confirm(t('admin.certificates.publish.confirm', { count: selectionForm.user_ids.length }))) {
        return;
    }

    selectionForm.post(route('admin.courses.certificates.publish', props.course.id), {
        preserveScroll: true,
        onSuccess: clearSelection,
    });
};

const unpublishSelected = () => {
    if (!selectionForm.user_ids.length) {
        return;
    }

    if (!window.confirm(t('admin.certificates.unpublish.confirm', { count: selectionForm.user_ids.length }))) {
        return;
    }

    selectionForm.post(route('admin.courses.certificates.unpublish', props.course.id), {
        preserveScroll: true,
        onSuccess: clearSelection,
    });
};

const toggleGraduatesVisibility = (certificate) => {
    router.post(
        route('admin.courses.certificates.graduates', props.course.id),
        {
            user_ids: [certificate.user_id],
            show_on_graduates: !certificate.show_on_graduates,
        },
        { preserveScroll: true },
    );
};

const enrollStudent = () => {
    enrollForm
        .transform((data) => ({
            user_id: data.user_id === '' ? null : Number(data.user_id),
            batch_id: data.batch_id === '' ? null : Number(data.batch_id),
        }))
        .post(route('admin.courses.enroll', props.course.id), {
            preserveScroll: true,
            onSuccess: () => {
                enrollForm.reset();
                enrollOpen.value = false;
            },
        });
};

const issuedCount = computed(() => props.students.filter((student) => student.certificate_serial).length);

const details = computed(() => [
    { label: t('admin.courses.type'), value: props.course.type_label },
    { label: t('admin.courses.status'), value: props.course.status_label },
    { label: t('admin.courses.price'), value: props.course.price_label },
    {
        label: t('admin.courses.duration'),
        value: props.course.duration_hours
            ? t('admin.courses.hours', { count: props.course.duration_hours })
            : '—',
    },
    { label: t('admin.courses.starts_at'), value: props.course.starts_at || '—' },
    { label: t('admin.courses.ends_at'), value: props.course.ends_at || '—' },
    { label: t('admin.courses.seats'), value: props.course.capacity ?? t('admin.courses.unlimited') },
    { label: t('admin.courses.instructor'), value: props.course.instructor?.name || '—' },
]);
</script>

<template>
    <Head :title="`${course.title} · ${t('portal.admin')}`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <AppButton :href="route('admin.courses.index')" variant="outline" size="sm">
                        {{ t('admin.courses.back') }}
                    </AppButton>
                    <h2 class="mt-3 font-display text-3xl font-semibold tracking-tight text-navy sm:text-4xl">{{ course.title }}</h2>
                </div>
                <AppButton :href="route('admin.courses.edit', course.id)" variant="outline" size="sm" class="shrink-0">{{ t('admin.courses.edit') }}</AppButton>
            </div>
        </template>

        <div class="space-y-5 px-4 py-8 sm:px-6 lg:px-8">
            <div
                v-if="page.props.flash?.success"
                class="rounded-xl border border-teal/30 bg-teal-mist px-4 py-3 text-sm text-teal-dark"
            >
                {{ page.props.flash.success }}
            </div>

            <!-- Course hero details -->
            <section class="vx-card overflow-hidden">
                <div class="border-b border-navy/8 bg-gradient-to-br from-ivory via-white to-teal-mist/40 px-6 py-6 sm:px-8">
                    <p v-if="course.summary" class="max-w-3xl whitespace-pre-line text-sm leading-relaxed text-navy-muted">{{ course.summary }}</p>
                </div>

                <dl class="grid gap-px bg-navy/5 sm:grid-cols-2 lg:grid-cols-4">
                    <div v-for="detail in details" :key="detail.label" class="bg-white px-6 py-5">
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-gold-muted">{{ detail.label }}</dt>
                        <dd class="mt-2 font-semibold text-navy">{{ detail.value }}</dd>
                    </div>
                </dl>
            </section>

            <!-- Certificates section -->
            <section v-if="can.generateCertificates" class="vx-card overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-navy/8 px-5 py-5 sm:px-6">
                    <div class="min-w-0">
                        <h3 class="font-display text-xl font-semibold text-navy">{{ t('admin.certificates.section_title') }}</h3>
                        <p class="mt-1 text-sm text-navy-muted">
                            {{ t('admin.certificates.section_lead', { issued: issuedCount, published: publishedCount, students: students.length }) }}
                        </p>
                        <ul v-if="batches.length" class="mt-2 space-y-1 text-sm text-navy-muted">
                            <li v-for="batch in batches" :key="batch.id">
                                {{ batch.name }} · {{ t('admin.courses.learners_label', { count: batch.students }) }} ·
                                {{ t('admin.certificates.batch_counts', { total: batch.certificates, published: batch.published_certificates }) }}
                                <AppButton
                                    v-if="batch.certificates"
                                    :href="route('admin.certificates.index', { batch: batch.id })"
                                    variant="soft"
                                    size="sm"
                                    class="ms-2"
                                >
                                    {{ t('admin.certificates.view') }}
                                </AppButton>
                            </li>
                        </ul>
                        <p v-else class="mt-2 text-sm text-red-700">{{ t('admin.certificates.no_batch') }}</p>
                    </div>

                    <form @submit.prevent="generate">
                        <AppButton :disabled="form.processing || !batches.length">
                            {{ t('admin.certificates.generate') }}
                        </AppButton>
                        <InputError class="mt-2" :message="page.props.errors?.certificates" />
                    </form>
                </div>

                <div v-if="courseCertificates.length">
                    <button
                        type="button"
                        class="flex w-full items-center gap-4 px-5 py-5 text-start transition hover:bg-ivory/80 sm:px-6"
                        :aria-expanded="certificatesOpen"
                        @click="certificatesOpen = !certificatesOpen"
                    >
                        <span class="min-w-0 flex-1">
                            <span class="block font-display text-lg font-semibold text-navy">
                                {{ t('admin.certificates.publish.title') }}
                            </span>
                            <span class="mt-0.5 block text-sm text-navy-muted">
                                {{ t('admin.certificates.publish.lead') }}
                                · {{ t('admin.certificates.publish.list_count', { count: courseCertificates.length }) }}
                            </span>
                        </span>
                        <svg
                            class="h-5 w-5 shrink-0 text-navy-muted transition-transform"
                            :class="{ 'rotate-180': certificatesOpen }"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            aria-hidden="true"
                        >
                            <path d="M6 9l6 6 6-6" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </button>

                    <div v-if="certificatesOpen" class="space-y-4 border-t border-navy/8 px-5 py-5 sm:px-6">
                        <div class="flex flex-wrap items-center gap-3">
                            <AppButton
                                type="button"
                                :disabled="selectionForm.processing || !selectionForm.user_ids.length"
                                @click="publishSelected"
                            >
                                {{ t('admin.certificates.publish.submit', { count: selectionForm.user_ids.length }) }}
                            </AppButton>
                            <AppButton
                                type="button"
                                variant="danger"
                                :disabled="selectionForm.processing || !selectionForm.user_ids.length"
                                @click="unpublishSelected"
                            >
                                {{ t('admin.certificates.unpublish.submit', { count: selectionForm.user_ids.length }) }}
                            </AppButton>
                        </div>
                        <InputError :message="selectionForm.errors.user_ids || page.props.errors?.user_ids" />

                        <div class="overflow-x-auto rounded-xl border border-navy/10">
                            <table class="min-w-full text-start text-sm">
                                <thead class="border-b border-navy/10 bg-ivory/90">
                                    <tr>
                                        <th class="px-4 py-3.5">
                                            <label class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">
                                                <input
                                                    type="checkbox"
                                                    class="rounded border-navy/30"
                                                    :disabled="!courseCertificates.length"
                                                    :checked="allSelected"
                                                    @change="toggleSelectAll"
                                                />
                                                {{ t('admin.certificates.publish.select_all') }}
                                            </label>
                                        </th>
                                        <th class="px-4 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">{{ t('admin.certificates.publish.learner') }}</th>
                                        <th class="px-4 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">{{ t('admin.certificates.publish.batch') }}</th>
                                        <th class="px-4 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">{{ t('admin.certificates.publish.status') }}</th>
                                        <th class="px-4 py-3.5 text-start text-xs font-semibold uppercase tracking-[0.12em] text-navy-muted">{{ t('admin.certificates.graduates.column') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-navy/8">
                                    <tr v-for="certificate in courseCertificates" :key="certificate.id" class="transition hover:bg-teal-mist/30">
                                        <td class="px-4 py-4">
                                            <input
                                                type="checkbox"
                                                class="rounded border-navy/30"
                                                :checked="selectionForm.user_ids.includes(certificate.user_id)"
                                                @change="toggleUser(certificate.user_id)"
                                            />
                                        </td>
                                        <td class="px-4 py-4 text-start">
                                            <p class="font-medium text-navy">{{ certificate.name }}</p>
                                            <p class="mt-0.5 text-xs text-navy-muted"><span dir="ltr">{{ certificate.email }}</span></p>
                                        </td>
                                        <td class="px-4 py-4 text-start text-navy-muted">{{ certificate.batch || '—' }}</td>
                                        <td class="px-4 py-4 text-start">
                                            <span
                                                class="inline-flex rounded-full px-2.5 py-1 text-[0.65rem] font-semibold uppercase tracking-[0.1em]"
                                                :class="
                                                    certificate.published
                                                        ? 'bg-teal-mist text-teal-dark'
                                                        : 'bg-navy/[0.06] text-navy-muted'
                                                "
                                            >
                                                {{
                                                    certificate.published
                                                        ? t('admin.certificates.publish.published')
                                                        : t('admin.certificates.publish.draft')
                                                }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-4 text-start">
                                            <label
                                                v-if="certificate.published"
                                                class="inline-flex items-center gap-2 text-xs font-semibold text-navy"
                                            >
                                                <input
                                                    type="checkbox"
                                                    class="rounded border-navy/30"
                                                    :checked="certificate.show_on_graduates"
                                                    @change="toggleGraduatesVisibility(certificate)"
                                                />
                                                {{ t('admin.certificates.graduates.toggle') }}
                                            </label>
                                            <span v-else class="text-xs text-navy-muted">—</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Course content / weeks -->
            <section class="vx-card overflow-hidden">
                <div class="border-b border-navy/8 px-5 py-5 sm:px-6">
                    <h3 class="font-display text-xl font-semibold text-navy">{{ t('admin.courses.content') }}</h3>
                    <p class="mt-1 text-sm text-navy-muted">{{ t('admin.courses.content_lead') }}</p>
                </div>

                <div class="space-y-4 p-5 sm:p-6">
                    <AppButton
                        type="button"
                        variant="outline"
                        class="w-full"
                        @click="showAddWeek = true"
                    >
                        <span aria-hidden="true">+</span>
                        {{ t('instructor.content.add_week') }}
                    </AppButton>

                    <WeekFolder v-for="(week, index) in weeks" :key="week.id" :week="week" :index="index + 1" :max-upload="maxUpload" />

                    <p v-if="!weeks.length" class="rounded-xl bg-ivory/60 p-6 text-sm text-navy-muted">{{ t('instructor.content.empty') }}</p>
                </div>

                <AddWeekDialog
                    :show="showAddWeek"
                    :course-id="course.id"
                    :suggested-title="t('admin.courses.week_n', { n: weeks.length + 1 })"
                    @close="showAddWeek = false"
                />
            </section>

            <!-- Enroll learner -->
            <section class="vx-card overflow-hidden">
                <button
                    type="button"
                    class="flex w-full items-center gap-4 px-5 py-5 text-start transition hover:bg-ivory/80 sm:px-6"
                    :aria-expanded="enrollOpen"
                    @click="enrollOpen = !enrollOpen"
                >
                    <span class="min-w-0 flex-1">
                        <span class="block font-display text-xl font-semibold text-navy">
                            {{ t('admin.courses.enroll.title') }}
                        </span>
                        <span class="mt-0.5 block text-sm text-navy-muted">
                            {{ t('admin.courses.enroll.lead') }}
                        </span>
                    </span>
                    <svg
                        class="h-5 w-5 shrink-0 text-navy-muted transition-transform"
                        :class="{ 'rotate-180': enrollOpen }"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        aria-hidden="true"
                    >
                        <path d="M6 9l6 6 6-6" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </button>

                <div v-if="enrollOpen" class="space-y-4 border-t border-navy/8 px-5 py-5 sm:px-6">
                    <p v-if="!availableStudents.length" class="text-sm text-navy-muted">
                        {{ t('admin.courses.enroll.empty') }}
                    </p>

                    <form v-else class="flex flex-col gap-4 lg:flex-row lg:items-end" @submit.prevent="enrollStudent">
                        <div class="min-w-0 flex-1">
                            <label class="text-xs font-semibold uppercase tracking-[0.14em] text-gold-muted" for="enroll_user_id">
                                {{ t('admin.courses.enroll.learner') }}
                            </label>
                            <select
                                id="enroll_user_id"
                                v-model="enrollForm.user_id"
                                class="mt-2 block w-full rounded-xl border-navy/10 bg-ivory/70 py-2.5 text-sm text-navy shadow-sm transition focus:border-teal/40 focus:bg-white focus:ring-2 focus:ring-teal/20"
                                required
                            >
                                <option disabled value="">{{ t('admin.courses.enroll.learner_ph') }}</option>
                                <option v-for="student in availableStudents" :key="student.id" :value="student.id">
                                    {{ student.name }} · {{ student.email }}
                                </option>
                            </select>
                            <InputError class="mt-1" :message="enrollForm.errors.user_id || page.props.errors?.user_id" />
                        </div>

                        <div class="w-full lg:w-56">
                            <label class="text-xs font-semibold uppercase tracking-[0.14em] text-gold-muted" for="enroll_batch_id">
                                {{ t('admin.courses.enroll.batch') }}
                            </label>
                            <select
                                id="enroll_batch_id"
                                v-model="enrollForm.batch_id"
                                class="mt-2 block w-full rounded-xl border-navy/10 bg-ivory/70 py-2.5 text-sm text-navy shadow-sm transition focus:border-teal/40 focus:bg-white focus:ring-2 focus:ring-teal/20"
                            >
                                <option value="">{{ t('admin.courses.enroll.batch_none') }}</option>
                                <option v-for="batch in batches" :key="batch.id" :value="batch.id">
                                    {{ batch.name }}
                                </option>
                            </select>
                            <InputError class="mt-1" :message="enrollForm.errors.batch_id || page.props.errors?.batch_id" />
                        </div>

                        <AppButton type="submit" :disabled="enrollForm.processing || !enrollForm.user_id">
                            {{ t('admin.courses.enroll.submit') }}
                        </AppButton>
                    </form>
                    <InputError :message="page.props.errors?.course" />
                </div>
            </section>

            <!-- Enrolled learners -->
            <section class="vx-card overflow-hidden">
                <button
                    type="button"
                    class="flex w-full items-center gap-4 px-5 py-5 text-start transition hover:bg-ivory/80 sm:px-6"
                    :aria-expanded="studentsOpen"
                    @click="studentsOpen = !studentsOpen"
                >
                    <span class="min-w-0 flex-1">
                        <span class="block font-display text-xl font-semibold text-navy">
                            {{ t('admin.courses.enrolled.title', { count: students.length }) }}
                        </span>
                        <span class="mt-0.5 block text-sm text-navy-muted">
                            {{ t('admin.courses.enrolled.lead') }}
                        </span>
                    </span>
                    <svg
                        class="h-5 w-5 shrink-0 text-navy-muted transition-transform"
                        :class="{ 'rotate-180': studentsOpen }"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        aria-hidden="true"
                    >
                        <path d="M6 9l6 6 6-6" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </button>

                <div v-if="studentsOpen" class="border-t border-navy/8 px-5 py-5 sm:px-6">
                    <p v-if="!students.length" class="text-sm text-navy-muted">
                        {{ t('admin.courses.enrolled.empty') }}
                    </p>

                    <div v-else class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
                        <article v-for="student in students" :key="student.id" class="vx-card vx-card-hover p-4 text-start">
                            <div class="flex items-start justify-between gap-2">
                                <h4 class="min-w-0 break-words font-semibold text-navy">{{ student.name }}</h4>
                                <span class="shrink-0 rounded-full bg-teal-mist px-2.5 py-1 text-[0.65rem] font-semibold uppercase tracking-[0.1em] text-teal-dark">
                                    {{ student.status_label }}
                                </span>
                            </div>
                            <p class="mt-1 truncate text-xs text-navy-muted" :title="student.email">
                                <span dir="ltr">{{ student.email }}</span>
                            </p>
                            <dl class="mt-3 space-y-1.5 text-xs">
                                <div class="flex justify-between gap-2 text-start">
                                    <dt class="text-navy-muted">{{ t('applicants.id_passport') }}</dt>
                                    <dd class="font-mono font-medium tracking-tight text-navy">
                                        <span dir="ltr">{{ student.id_passport || '—' }}</span>
                                    </dd>
                                </div>
                                <div class="flex justify-between gap-2 text-start">
                                    <dt class="text-navy-muted">{{ t('admin.courses.enrolled.batch') }}</dt>
                                    <dd class="font-medium text-navy">{{ student.batch || '—' }}</dd>
                                </div>
                                <div class="flex justify-between gap-2 text-start">
                                    <dt class="text-navy-muted">{{ t('admin.courses.enrolled.certificate') }}</dt>
                                    <dd class="font-mono font-medium text-navy">
                                        <span dir="ltr">{{ student.certificate_serial || '—' }}</span>
                                    </dd>
                                </div>
                                <div v-if="student.certificate_serial" class="flex justify-between gap-2 text-start">
                                    <dt class="text-navy-muted">{{ t('admin.certificates.publish.status') }}</dt>
                                    <dd class="font-medium text-navy">
                                        {{
                                            student.certificate_published
                                                ? t('admin.certificates.publish.published')
                                                : t('admin.certificates.publish.draft')
                                        }}
                                    </dd>
                                </div>
                            </dl>
                        </article>
                    </div>
                </div>
            </section>
        </div>
    </PortalLayout>
</template>
